<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\TrackerEvent;
use App\Models\TrackerRecoveryLog;
use App\Services\MyInboxMediaRecoveryService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class SendCartRecoveryMessages extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'analytics:cart-recovery
                            {--session_id= : Specific session ID to recover}
                            {--dry-run : Preview eligible sessions and messages without sending SMS or logging}
                            {--hours=24 : Lookback window in hours (default: 24, minimum age: 2h)}
                            {--max-seconds=0 : Graceful execution time limit in seconds (0 = unlimited for CLI)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send automated SMS recovery messages for abandoned carts (2+ hours old)';

    /**
     * Execute the console command.
     */
    public function handle(MyInboxMediaRecoveryService $recoveryService)
    {
        @set_time_limit(0);
        $startedAt = microtime(true);

        $specificSession = $this->option('session_id');
        $isDryRun = (bool) $this->option('dry-run');
        $lookbackHours = max(3, intval($this->option('hours') ?: 24));
        $maxSeconds = max(0, intval($this->option('max-seconds') ?: 0));

        $query = TrackerEvent::whereIn('event_name', ['begin_checkout', 'verify_otp', 'add_payment_info'])
            ->select('id', 'session_id', 'visitor_id', 'customer_phone', 'event_data', 'page_url', 'created_at');

        if ($specificSession) {
            $query->where('session_id', $specificSession);
        } else {
            // Find abandoned carts created between 2 hours and $lookbackHours ago
            $query->whereBetween('created_at', [
                Carbon::now()->subHours($lookbackHours),
                Carbon::now()->subHours(2)
            ]);
        }

        $checkoutEvents = $query->orderBy('created_at', 'DESC')->get();

        if ($checkoutEvents->isEmpty()) {
            $this->info('No eligible abandoned checkout sessions found.');
            return 0;
        }

        // Preload purchases since earliest candidate checkout for fast O(1) lookup
        $minCreatedAt = Carbon::parse($checkoutEvents->min('created_at'))->subHour();
        $purchasedRows = TrackerEvent::where('event_name', 'purchase')
            ->where('created_at', '>=', $minCreatedAt)
            ->select('session_id', 'customer_phone')
            ->get();

        $purchasedSessions = [];
        $purchasedPhones = [];
        foreach ($purchasedRows as $pr) {
            if (!empty($pr->session_id)) {
                $purchasedSessions[$pr->session_id] = true;
            }
            if (!empty($pr->customer_phone)) {
                $cleanPrPhone = preg_replace('/[^\d]/', '', $pr->customer_phone);
                if (!empty($cleanPrPhone)) {
                    $purchasedPhones[$cleanPrPhone] = true;
                }
            }
        }

        // Preload sent SMS recovery logs from last 48 hours (channel-scoped so manual emails don't block SMS)
        $recentLogs = TrackerRecoveryLog::where('channel', 'sms')
            ->where('status', 'sent')
            ->where('created_at', '>=', Carbon::now()->subHours(48))
            ->select('session_id', 'phone')
            ->get();

        $recentlySentSessions = [];
        $recentlySentPhones = [];
        foreach ($recentLogs as $rl) {
            if (!empty($rl->session_id)) {
                $recentlySentSessions[$rl->session_id] = true;
            }
            if (!empty($rl->phone)) {
                $cleanLogPhone = preg_replace('/[^\d]/', '', $rl->phone);
                if (!empty($cleanLogPhone)) {
                    $recentlySentPhones[$cleanLogPhone] = true;
                }
            }
        }

        $processedSessions = [];
        $processedPhones = [];
        $sentCount = 0;
        $attemptCount = 0;
        $stoppedForTimeout = false;
        $samplePrinted = false;

        foreach ($checkoutEvents as $event) {
            if (!$isDryRun && $maxSeconds > 0 && (microtime(true) - $startedAt) >= $maxSeconds) {
                $stoppedForTimeout = true;
                $this->warn("Reached graceful execution limit ({$maxSeconds}s). Remaining carts will be processed on the next cron run.");
                break;
            }

            $sessionId = $event->session_id;
            $data = is_array($event->event_data) ? $event->event_data : (json_decode($event->event_data ?? '', true) ?: []);
            $rawPhone = $event->customer_phone ?: ($data['phone'] ?? $data['customer_phone'] ?? '');
            $phone = preg_replace('/[^\d]/', '', (string) $rawPhone);

            if (empty($sessionId) || empty($phone) || isset($processedSessions[$sessionId]) || isset($processedPhones[$phone])) {
                continue;
            }

            $processedSessions[$sessionId] = true;
            $processedPhones[$phone] = true;

            // 1. Skip if customer already completed a purchase for this session or phone
            if (isset($purchasedSessions[$sessionId]) || isset($purchasedPhones[$phone])) {
                continue;
            }

            // 2. Skip if already sent a recovery message for this session or phone in the last 48 hours
            if (isset($recentlySentSessions[$sessionId]) || isset($recentlySentPhones[$phone])) {
                continue;
            }

            // 3. Construct Localized Recovery Message based on session page URL language
            $isEnglish = str_contains(strtolower($event->page_url ?? ''), '/en');
            $langCode  = $isEnglish ? 'en' : 'ar';
            $checkoutUrl = "https://ksa.ahmedalmaghribi.com/{$langCode}/shop-cart?utm_source=sms_recovery&utm_medium=sms&utm_campaign=cart_abandonment&recovery_session_id={$sessionId}";

            if ($isEnglish) {
                $message = "Your taste in perfumes is unforgettable! ✨\n\nThe fragrances you selected from Ahmed Al Maghribi are still waiting for you in your cart.\n\nReturn to your picks and complete your order here:\n{$checkoutUrl}";
            } else {
                $message = "ذوقك بالعطور ما ينسى! ✨\n\nالعطور اللي اخترتها من أحمد المغربي للحين تنتظرك في السلة.\n\nارجع لاختياراتك وكمل طلبك من هنا:\n{$checkoutUrl}";
            }

            if ($isDryRun) {
                $sentCount++;
                $maskedPhone = substr($phone, 0, 4) . str_repeat('*', max(0, strlen($phone) - 7)) . substr($phone, -3);
                $this->info("[DRY RUN] Eligible #{$sentCount}: phone={$maskedPhone}, lang={$langCode}, session={$sessionId}");
                if (!$samplePrinted) {
                    $this->line("Sample SMS Preview:\n" . $message . "\n---");
                    $samplePrinted = true;
                }
                continue;
            }

            // 4. Pace SMS dispatches (350ms between live calls ~2.8 SMS/sec to avoid provider rate-limiting)
            if ($attemptCount > 0) {
                usleep(350000);
            }
            $attemptCount++;

            // 5. Send Recovery SMS
            $result = $recoveryService->sendRecoverySMS($phone, $message);

            // 6. Log Recovery Execution
            TrackerRecoveryLog::create([
                'session_id'     => $sessionId,
                'phone'          => $phone,
                'channel'        => 'sms',
                'status'         => $result['success'] ? 'sent' : 'failed',
                'message_content'=> $message,
                'api_response'   => substr($result['response'] ?? '', 0, 1000),
                'created_at'     => Carbon::now(),
            ]);

            if ($result['success']) {
                $sentCount++;
                $this->info("Recovery SMS successfully sent to phone {$phone} (Session: {$sessionId})");
            } else {
                $this->error("Failed sending SMS to phone {$phone}: " . ($result['response'] ?? 'Unknown error'));
            }
        }

        if ($isDryRun) {
            $this->info("[DRY RUN] Completed preview (window: 2h-{$lookbackHours}h). Would send: {$sentCount} SMS messages (0 actually sent).");
        } elseif ($stoppedForTimeout) {
            $this->info("Paused cart recovery cleanly after {$maxSeconds}s guard. Sent so far: {$sentCount} messages.");
        } else {
            $this->info("Completed cart recovery execution. Sent: {$sentCount} messages.");
        }
        return 0;
    }
}
