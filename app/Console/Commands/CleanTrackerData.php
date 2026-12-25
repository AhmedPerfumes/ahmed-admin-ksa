<?php

namespace App\Console\Commands;

use App\Http\Controllers\Api\TrackerController;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class CleanTrackerData extends Command
{
    protected $signature = 'tracker:clean
        {--from=2026-11-01 : Start date (YYYY-MM-DD, KSA time)}
        {--to=2026-11-30 : End date (YYYY-MM-DD, KSA time)}
        {--dry-run : Preview what would change without modifying the database}
        {--skip-geo : Skip re-resolving Local/empty country on public IPs}
        {--skip-payments : Skip backfilling mislabeled card payment_type on purchase events}
        {--delete-non-ksa : Also delete non-SA traffic for visitors with zero cart/checkout/purchase events}';

    protected $description = 'Clean and backfill tracker_events (fix Local geo on public IPs, backfill purchase payment_type, always delete bot UA rows, and optionally prune non-KSA non-shopper traffic).';

    public function handle(): int
    {
        $from = Carbon::parse($this->option('from'), 'Asia/Riyadh')->startOfDay();
        $to   = Carbon::parse($this->option('to'), 'Asia/Riyadh')->endOfDay();
        $dryRun = (bool) $this->option('dry-run');

        $this->info(sprintf(
            '[%s] Cleaning tracker_events from %s to %s',
            $dryRun ? 'DRY RUN' : 'LIVE',
            $from->toDateTimeString(),
            $to->toDateTimeString()
        ));

        if (!$this->option('skip-geo')) {
            $this->fixLocalGeo($from, $to, $dryRun);
        }

        if (!$this->option('skip-payments')) {
            $this->fixPurchasePaymentTypes($from, $to, $dryRun);
        }

        // Always delete known bot/crawler User-Agent rows
        $this->deleteBotTraffic($from, $to, $dryRun);

        if ($this->option('delete-non-ksa')) {
            $this->deleteNonKsaNonShoppers($from, $to, $dryRun);
        } else {
            $this->line('Skipping non-KSA deletion (pass --delete-non-ksa to prune non-SA non-shopper rows).');
        }

        $this->info('Done.');
        return self::SUCCESS;
    }

    /**
     * Step 1: Re-resolve public IPs erroneously tagged as 'Local' or empty due to ip-api.com rate limits.
     */
    private function fixLocalGeo(Carbon $from, Carbon $to, bool $dryRun): void
    {
        $this->newLine();
        $this->info('Step 1: Fixing Local/empty country on public IPs...');

        // Single scan to collect row IDs grouped by public IP (updates then hit PRIMARY KEY)
        $badRows = DB::table('tracker_events')
            ->whereBetween('created_at', [$from, $to])
            ->where(function ($q) {
                $q->where('country', 'Local')
                  ->orWhere('country', '')
                  ->orWhereNull('country');
            })
            ->whereNotNull('ip_address')
            ->select('id', 'ip_address')
            ->get();

        $idsByIp = [];
        foreach ($badRows as $row) {
            $ip = trim((string) $row->ip_address);
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                $idsByIp[$ip][] = $row->id;
            }
        }

        $distinctIps = array_keys($idsByIp);
        $this->line('  Found ' . count($distinctIps) . ' distinct public IPs across ' . array_sum(array_map('count', $idsByIp)) . ' rows tagged as Local/empty.');
        if (empty($distinctIps)) {
            return;
        }

        $totalUpdated = 0;
        foreach (array_chunk($distinctIps, 100) as $idx => $chunk) {
            if ($idx > 0) {
                // Respect ip-api.com batch rate limit (15 req/min)
                sleep(4);
            }

            try {
                $response = Http::timeout(10)->post(
                    'http://ip-api.com/batch?fields=status,query,countryCode,city',
                    $chunk
                );
            } catch (\Throwable $e) {
                $this->warn('  ip-api.com batch request failed: ' . $e->getMessage());
                continue;
            }

            if (!$response->ok() || !is_array($response->json())) {
                $this->warn('  ip-api.com returned HTTP ' . $response->status());
                continue;
            }

            foreach ($response->json() as $item) {
                if (($item['status'] ?? '') !== 'success' || empty($item['query']) || empty($item['countryCode'])) {
                    continue;
                }

                $ip = $item['query'];
                $ids = $idsByIp[$ip] ?? [];
                if (empty($ids)) {
                    continue;
                }

                $country = strtoupper(substr($item['countryCode'], 0, 10));
                $city = !empty($item['city']) ? substr($item['city'], 0, 100) : 'Unknown';

                if ($dryRun) {
                    $cnt = count($ids);
                    $totalUpdated += $cnt;
                    $this->line("  [DRY RUN] {$ip} -> {$country} / {$city} ({$cnt} rows)");
                } else {
                    $cnt = 0;
                    foreach (array_chunk($ids, 1000) as $idChunk) {
                        $cnt += DB::table('tracker_events')
                            ->whereIn('id', $idChunk)
                            ->update(['country' => $country, 'city' => $city]);
                    }
                    $totalUpdated += $cnt;
                    $this->line("  Updated {$ip} -> {$country} / {$city} ({$cnt} rows)");
                }
            }
        }

        $this->info('  Step 1 total rows ' . ($dryRun ? 'would update' : 'updated') . ": {$totalUpdated}");
    }

    /**
     * Step 2: Unwrap double-encoded JSON and backfill accurate payment_type on purchase events from ec_orders + payments.
     */
    private function fixPurchasePaymentTypes(Carbon $from, Carbon $to, bool $dryRun): void
    {
        $this->newLine();
        $this->info('Step 2: Backfilling purchase payment_type from ec_orders + payments...');

        $purchases = DB::table('tracker_events')
            ->where('event_name', 'purchase')
            ->whereBetween('created_at', [$from, $to])
            ->whereNotNull('event_data')
            ->select('id', 'event_data')
            ->get();

        $this->line('  Scanned ' . $purchases->count() . ' purchase events.');
        if ($purchases->isEmpty()) {
            return;
        }

        $parsed = [];
        $orderCodes = [];

        foreach ($purchases as $row) {
            $raw = $row->event_data;
            $data = json_decode($raw, true);
            $wasDoubleEncoded = false;
            if (is_string($data)) {
                $data = json_decode($data, true);
                $wasDoubleEncoded = true;
            }
            if (!is_array($data)) {
                continue;
            }

            $orderId = isset($data['order_id']) ? trim((string) $data['order_id']) : '';
            if ($orderId !== '') {
                $orderCodes[$orderId] = true;
                $orderCodes['#' . ltrim($orderId, '#')] = true;
            }

            $parsed[] = [
                'id'               => $row->id,
                'data'             => $data,
                'order_id'         => $orderId,
                'double_encoded'   => $wasDoubleEncoded,
            ];
        }

        $channelMap = [];
        if (!empty($orderCodes)) {
            foreach (array_chunk(array_keys($orderCodes), 500) as $codeChunk) {
                $rows = DB::table('ec_orders as o')
                    ->join('payments as p', 'p.id', '=', 'o.payment_id')
                    ->whereIn('o.code', $codeChunk)
                    ->whereNotNull('p.payment_channel')
                    ->where('p.payment_channel', '!=', '')
                    ->select('o.code', 'p.payment_channel')
                    ->get();

                foreach ($rows as $r) {
                    $ch = strtolower(trim((string) $r->payment_channel));
                    $channelMap[$r->code] = $ch;
                    $channelMap[ltrim($r->code, '#')] = $ch;
                }
            }
        }

        $updatedCount = 0;
        $byChannel = [];

        foreach ($parsed as $item) {
            $data = $item['data'];
            $currentType = strtolower(trim((string) ($data['payment_type'] ?? '')));
            $orderId = $item['order_id'];
            $trueChannel = $orderId !== ''
                ? ($channelMap[$orderId] ?? $channelMap['#' . ltrim($orderId, '#')] ?? $channelMap[ltrim($orderId, '#')] ?? null)
                : null;

            $needsPaymentFix = $trueChannel !== null && in_array($currentType, ['', 'card', 'unknown'], true) && $trueChannel !== $currentType;
            if (!$needsPaymentFix && !$item['double_encoded']) {
                continue;
            }

            if ($needsPaymentFix) {
                $data['payment_type'] = $trueChannel;
                $byChannel[$trueChannel] = ($byChannel[$trueChannel] ?? 0) + 1;
            }

            if (!$dryRun) {
                DB::table('tracker_events')
                    ->where('id', $item['id'])
                    ->update(['event_data' => json_encode($data, JSON_UNESCAPED_UNICODE)]);
            }
            $updatedCount++;
        }

        foreach ($byChannel as $ch => $cnt) {
            $this->line("  " . ($dryRun ? '[DRY RUN] ' : '') . "payment_type -> {$ch}: {$cnt} events");
        }
        $this->info('  Step 2 total purchase rows ' . ($dryRun ? 'would update' : 'updated') . ": {$updatedCount}");
    }

    /**
     * Resolve MIN(id) and MAX(id) for a date window so chunked scans never read rows outside the window.
     */
    private function getIdBounds(Carbon $from, Carbon $to): array
    {
        $minId = DB::table('tracker_events')
            ->where('created_at', '>=', $from)
            ->orderBy('created_at', 'asc')
            ->value('id');

        $maxId = DB::table('tracker_events')
            ->where('created_at', '<=', $to)
            ->orderBy('created_at', 'desc')
            ->value('id');

        return [$minId ? (int) $minId : 0, $maxId ? (int) $maxId : 0];
    }

    /**
     * Step 3 (Always on): Delete rows matching known bot/crawler User-Agents across all countries.
     * Protects purchase events so real orders are never touched.
     */
    private function deleteBotTraffic(Carbon $from, Carbon $to, bool $dryRun): void
    {
        $this->newLine();
        $this->info('Step 3: Deleting known bot/crawler User-Agent rows...');

        [$minId, $maxId] = $this->getIdBounds($from, $to);
        if ($minId === 0 || $maxId === 0 || $minId > $maxId) {
            $this->info('  Step 3 total bot rows ' . ($dryRun ? 'would delete' : 'deleted') . ': 0');
            return;
        }

        $totalDeleted = 0;
        $cursor = $minId;
        $sliceSize = 10000;

        while ($cursor <= $maxId) {
            $sliceEnd = min($cursor + $sliceSize - 1, $maxId);
            $rows = DB::table('tracker_events')
                ->whereBetween('id', [$cursor, $sliceEnd])
                ->whereBetween('created_at', [$from, $to])
                ->where('event_name', '!=', 'purchase')
                ->whereNotNull('user_agent')
                ->get(['id', 'user_agent']);

            $cursor = $sliceEnd + 1;

            $idsToDelete = [];
            foreach ($rows as $r) {
                if (TrackerController::isBotUserAgent($r->user_agent)) {
                    $idsToDelete[] = $r->id;
                }
            }

            if (!empty($idsToDelete)) {
                if ($dryRun) {
                    $totalDeleted += count($idsToDelete);
                } else {
                    foreach (array_chunk($idsToDelete, 1000) as $delChunk) {
                        $totalDeleted += DB::table('tracker_events')->whereIn('id', $delChunk)->delete();
                    }
                    usleep(50000); // 50ms pause to keep InnoDB responsive
                }
            }
        }

        $this->info('  Step 3 total bot rows ' . ($dryRun ? 'would delete' : 'deleted') . ": {$totalDeleted}");
    }

    /**
     * Step 4 (Opt-in): Delete non-SA events ONLY for visitors with zero shopping/checkout activity.
     * Protects real KSA shoppers using iCloud Private Relay or VPNs.
     */
    private function deleteNonKsaNonShoppers(Carbon $from, Carbon $to, bool $dryRun): void
    {
        $this->newLine();
        $this->info('Step 4: Pruning non-SA traffic for visitors with ZERO cart/checkout/purchase events...');

        [$minId, $maxId] = $this->getIdBounds($from, $to);
        if ($minId === 0 || $maxId === 0 || $minId > $maxId) {
            $this->info('  Step 4 total non-SA non-shopper rows ' . ($dryRun ? 'would delete' : 'deleted') . ': 0');
            return;
        }

        $protectedVisitors = DB::table('tracker_events')
            ->whereIn('event_name', ['add_to_cart', 'begin_checkout', 'add_payment_info', 'verify_otp', 'purchase'])
            ->whereBetween('created_at', [$from, $to])
            ->distinct()
            ->pluck('visitor_id')
            ->all();

        $protectedMap = array_flip($protectedVisitors);
        $this->line('  Protected active shopper visitors (will NEVER be deleted): ' . count($protectedVisitors));

        $totalDeleted = 0;
        $cursor = $minId;
        $sliceSize = 10000;

        while ($cursor <= $maxId) {
            $sliceEnd = min($cursor + $sliceSize - 1, $maxId);
            $rows = DB::table('tracker_events')
                ->whereBetween('id', [$cursor, $sliceEnd])
                ->whereBetween('created_at', [$from, $to])
                ->whereNotNull('country')
                ->whereNotIn('country', ['', 'SA', 'Local'])
                ->get(['id', 'visitor_id']);

            $cursor = $sliceEnd + 1;

            $idsToDelete = [];
            foreach ($rows as $r) {
                if (!isset($protectedMap[$r->visitor_id])) {
                    $idsToDelete[] = $r->id;
                }
            }

            if (!empty($idsToDelete)) {
                if ($dryRun) {
                    $totalDeleted += count($idsToDelete);
                } else {
                    foreach (array_chunk($idsToDelete, 1000) as $delChunk) {
                        $totalDeleted += DB::table('tracker_events')->whereIn('id', $delChunk)->delete();
                    }
                    usleep(50000); // 50ms pause to keep InnoDB responsive
                }
            }
        }

        $this->info('  Step 4 total non-SA non-shopper rows ' . ($dryRun ? 'would delete' : 'deleted') . ": {$totalDeleted}");
    }
}
