<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "DB Connection: " . config('database.default') . "\n";
echo "DB Name: " . config('database.connections.' . config('database.default') . '.database') . "\n";
$start = '2026-08-01 00:00:00';
$end = '2026-10-27 23:59:59';

$purchasedRows = DB::table('tracker_events')
    ->where('event_name', 'purchase')
    ->whereBetween('created_at', [$start, $end])
    ->select('session_id', 'customer_phone')
    ->get();

$purchasedSessions = [];
$purchasedPhones = [];
foreach ($purchasedRows as $pr) {
    if (!empty($pr->session_id)) $purchasedSessions[$pr->session_id] = true;
    if (!empty($pr->customer_phone)) $purchasedPhones[$pr->customer_phone] = true;
}
echo "Purchased sessions: " . count($purchasedSessions) . " | Purchased phones: " . count($purchasedPhones) . "\n";
exit(0);

$recoveredCarts = [];
foreach ($checkoutEvents as $ev) {
    $sid = $ev->session_id ?: $ev->visitor_id;
    if (!$sid || isset($purchasedSessions[$sid])) continue;

    $d = json_decode($ev->event_data, true) ?: [];
    $phone = $ev->customer_phone ?: ($d['phone'] ?? $d['customer_phone'] ?? null);
    $email = $d['email'] ?? $d['customer_email'] ?? null;
    $name = $d['customer_name'] ?? $d['name'] ?? null;

    if (empty($phone) && empty($email)) continue;

    if (!isset($recoveredCarts[$sid])) {
        $recoveredCarts[$sid] = [
            'session_id' => $sid,
            'phone' => $phone,
            'email' => $email,
            'name' => $name ?: 'Customer',
            'stage' => $ev->event_name === 'verify_otp' ? 'Verified OTP (Ready to Pay)' : 'Initiated Checkout',
            'total_value' => floatval($d['total'] ?? 0),
            'city' => $ev->city ?: 'KSA',
            'device_type' => $ev->device_type ?: 'mobile',
            'utm_source' => $ev->utm_source ?: 'Direct / Organic',
            'items' => $d['items'] ?? [],
            'created_at' => $ev->created_at,
        ];
    } else {
        if ($phone && empty($recoveredCarts[$sid]['phone'])) $recoveredCarts[$sid]['phone'] = $phone;
        if ($email && empty($recoveredCarts[$sid]['email'])) $recoveredCarts[$sid]['email'] = $email;
        if ($name && $recoveredCarts[$sid]['name'] === 'Customer') $recoveredCarts[$sid]['name'] = $name;
        if (empty($recoveredCarts[$sid]['items']) && !empty($d['items'])) $recoveredCarts[$sid]['items'] = $d['items'];
        if ($recoveredCarts[$sid]['total_value'] == 0 && !empty($d['total'])) $recoveredCarts[$sid]['total_value'] = floatval($d['total']);
    }
}

$recoverySent = array_flip(DB::table('tracker_events')
    ->whereIn('event_name', ['recovery_email_sent', 'recovery_sms_sent'])
    ->whereBetween('created_at', [$start, $end])
    ->pluck('session_id')
    ->toArray());

$carts = [];
$totalVal = 0;
foreach ($recoveredCarts as $sid => $rc) {
    $carts[] = [
        'session_id' => $sid,
        'visitor_id' => $sid,
        'email' => $rc['email'],
        'phone' => $rc['phone'],
        'customer_name' => $rc['name'] ?: 'Valued Customer',
        'city' => $rc['city'],
        'device_type' => $rc['device_type'],
        'utm_source' => $rc['utm_source'],
        'stage' => $rc['stage'],
        'items' => $rc['items'],
        'total_value' => round($rc['total_value'], 2),
        'total_value_formatted' => number_format($rc['total_value'], 2) . ' SAR',
        'items_count' => count($rc['items']) ?: 1,
        'last_active' => $rc['created_at'],
        'last_active_human' => Carbon\Carbon::parse($rc['created_at'])->timezone('Asia/Riyadh')->diffForHumans(),
        'recovery_sent' => isset($recoverySent[$sid])
    ];
    $totalVal += $rc['total_value'];
}

echo "Total unpurchased checkout drop-off sessions with contact: " . count($carts) . "\n";
echo "Total value: " . number_format($totalVal, 2) . " SAR\n";
echo "First 3 entries:\n";
foreach (array_slice($carts, 0, 3) as $c) {
    echo "• [{$c['stage']}] {$c['customer_name']} | 📱 {$c['phone']} | ✉️ {$c['email']} | Total: {$c['total_value_formatted']} | Date: {$c['last_active']}\n";
}
exit(0);

echo "Fetched checkout events with contact: " . count($events) . "\n";
foreach ($events->take(5) as $ev) {
    echo "ID: {$ev->id} | {$ev->event_name} | Session: {$ev->session_id} | Phone: {$ev->customer_phone} | Data: " . substr($ev->event_data, 0, 100) . "\n";
}

$contacts = [];
foreach ($events as $ev) {
    $sid = $ev->session_id ?: $ev->visitor_id;
    if (isset($purchasedSessions[$sid])) continue;

    $data = json_decode($ev->event_data, true) ?: [];
    $phone = $ev->customer_phone ?: ($data['customer_phone'] ?? $data['phone'] ?? null);
    $email = $data['email'] ?? $data['customer_email'] ?? null;
    $name = $data['name'] ?? $data['customer_name'] ?? null;

    if ($phone || $email) {
        if (!isset($contacts[$sid])) {
            $contacts[$sid] = [
                'session_id' => $sid,
                'phone' => $phone,
                'email' => $email,
                'name' => $name,
                'last_event' => $ev->event_name,
                'created_at' => $ev->created_at,
                'items' => $data['items'] ?? [],
                'total' => $data['total'] ?? 0
            ];
        }
    }
}

echo "Found valid unpurchased contacts from checkout events: " . count($contacts) . "\n";
foreach (array_slice($contacts, 0, 5) as $c) {
    echo "Session: {$c['session_id']} | {$c['last_event']} | Phone: {$c['phone']} | Email: {$c['email']} | Total: {$c['total']} SAR\n";
}
