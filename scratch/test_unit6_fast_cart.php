<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$startDate = now()->subDays(30)->startOfDay()->toDateTimeString();
$endDate = now()->endOfDay()->toDateTimeString();

echo "=============================================\n";
echo "BENCHMARKING FAST UNIT 6 CART RECOVERY\n";
echo "=============================================\n";

$t0 = microtime(true);

// 1. All add_to_cart events in the range (Uses index: event_name, created_at)
$cartEvents = DB::table('tracker_events')
    ->where('event_name', 'add_to_cart')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->select('id', 'session_id', 'visitor_id', 'event_data', 'created_at', 'utm_source', 'device_type', 'city')
    ->orderByDesc('id')
    ->get();

$t1 = microtime(true);
echo "1. Retrieved " . count($cartEvents) . " add_to_cart events in " . round(($t1 - $t0) * 1000, 2) . " ms\n";

// 2. All purchase events in the range
$purchases = DB::table('tracker_events')
    ->where('event_name', 'purchase')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->select('session_id', 'visitor_id')
    ->get();

$purchasedSessions = [];
$purchasedVisitors = [];
foreach ($purchases as $p) {
    if (!empty($p->session_id)) $purchasedSessions[$p->session_id] = true;
    if (!empty($p->visitor_id)) $purchasedVisitors[$p->visitor_id] = true;
}

$t2 = microtime(true);
echo "2. Retrieved " . count($purchases) . " purchase events in " . round(($t2 - $t1) * 1000, 2) . " ms\n";

// 3. Check begin_checkout events (for checkout drop-off stage and captured contact info)
$checkoutEvents = DB::table('tracker_events')
    ->where('event_name', 'begin_checkout')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->select('session_id', 'visitor_id', 'event_data')
    ->get();

$checkoutSessions = [];
$capturedContacts = [];
foreach ($checkoutEvents as $chk) {
    if (!empty($chk->session_id)) {
        $checkoutSessions[$chk->session_id] = true;
    }
    if (!empty($chk->event_data)) {
        $data = json_decode($chk->event_data, true);
        if (is_array($data)) {
            $email = $data['email'] ?? $data['customer_email'] ?? null;
            $phone = $data['phone'] ?? $data['customer_phone'] ?? null;
            $name = $data['name'] ?? $data['customer_name'] ?? null;
            if ($email || $phone) {
                $capturedContacts[$chk->session_id] = [
                    'email' => $email,
                    'phone' => $phone,
                    'name' => $name
                ];
            }
        }
    }
}

$t3 = microtime(true);
echo "3. Retrieved " . count($checkoutEvents) . " begin_checkout events in " . round(($t3 - $t2) * 1000, 2) . " ms\n";

// 4. Group by session_id to identify unique Abandoned Carts
$activeCarts = [];
$abandonedProducts = [];
$totalAbandonedRevenue = 0;
$totalRecoveredCount = 0;

// Also check recovery events
$recoveryEvents = DB::table('tracker_events')
    ->whereIn('event_name', ['recovery_email_sent', 'recovery_sms_sent'])
    ->whereBetween('created_at', [$startDate, $endDate])
    ->pluck('session_id')
    ->toArray();
$recoveredSessionsMap = array_flip($recoveryEvents);

foreach ($cartEvents as $evt) {
    $sId = $evt->session_id ?: $evt->visitor_id;
    $vId = $evt->visitor_id ?: $sId;

    // If session or visitor already completed a purchase, it's NOT abandoned
    if (isset($purchasedSessions[$sId]) || isset($purchasedVisitors[$vId])) {
        continue;
    }

    $eventData = json_decode($evt->event_data, true) ?: [];
    $productName = $eventData['product_name'] ?? $eventData['name'] ?? $eventData['title'] ?? 'Fragrance Product';
    $productPrice = floatval($eventData['price'] ?? $eventData['product_price'] ?? 0);
    $qty = intval($eventData['quantity'] ?? 1);

    if (!isset($activeCarts[$sId])) {
        $stage = isset($checkoutSessions[$sId]) ? 'Initiated Checkout' : 'Added to Cart';
        $contact = $capturedContacts[$sId] ?? null;

        $activeCarts[$sId] = [
            'session_id' => $sId,
            'visitor_id' => $vId,
            'email' => $contact['email'] ?? null,
            'phone' => $contact['phone'] ?? null,
            'customer_name' => $contact['name'] ?? null,
            'city' => $evt->city ?: 'Unknown',
            'device_type' => $evt->device_type ?: 'mobile',
            'utm_source' => $evt->utm_source ?: 'Direct / Organic',
            'stage' => $stage,
            'items' => [],
            'total_value' => 0,
            'items_count' => 0,
            'last_active' => $evt->created_at,
            'is_recovered_sent' => isset($recoveredSessionsMap[$sId])
        ];
    }

    $activeCarts[$sId]['items'][] = [
        'name' => $productName,
        'price' => $productPrice,
        'qty' => $qty
    ];
    $activeCarts[$sId]['total_value'] += ($productPrice * $qty);
    $activeCarts[$sId]['items_count'] += $qty;

    // Track abandoned product
    if (!isset($abandonedProducts[$productName])) {
        $abandonedProducts[$productName] = [
            'name' => $productName,
            'price' => $productPrice,
            'abandoned_count' => 0,
            'abandoned_value' => 0
        ];
    }
    $abandonedProducts[$productName]['abandoned_count'] += $qty;
    $abandonedProducts[$productName]['abandoned_value'] += ($productPrice * $qty);
}

// Compute metrics
$totalAbandonedCarts = count($activeCarts);
foreach ($activeCarts as $c) {
    $totalAbandonedRevenue += $c['total_value'];
}
$avgAbandonedValue = $totalAbandonedCarts > 0 ? round($totalAbandonedRevenue / $totalAbandonedCarts, 2) : 0;

$t4 = microtime(true);
echo "\n=============================================\n";
echo "UNIT 6 SUMMARY:\n";
echo "Total Abandoned Carts: $totalAbandonedCarts\n";
echo "Total Abandoned Revenue: " . number_format($totalAbandonedRevenue, 2) . " SAR\n";
echo "Average Abandoned Order Value: " . number_format($avgAbandonedValue, 2) . " SAR\n";
echo "Calculation completed in " . round(($t4 - $t0) * 1000, 2) . " ms\n";
echo "=============================================\n";

uasort($abandonedProducts, fn($a, $b) => $b['abandoned_count'] <=> $a['abandoned_count']);
echo "Top Abandoned Products:\n";
foreach (array_slice($abandonedProducts, 0, 5) as $ap) {
    echo "  - {$ap['name']}: {$ap['abandoned_count']} times (" . number_format($ap['abandoned_value'], 2) . " SAR)\n";
}

echo "\nSample Abandoned Carts:\n";
foreach (array_slice(array_values($activeCarts), 0, 3) as $ac) {
    echo "  - Session: " . substr($ac['session_id'], 0, 15) . "... | Stage: {$ac['stage']} | Value: " . number_format($ac['total_value'], 2) . " SAR | Items: {$ac['items_count']} | Last Active: {$ac['last_active']}\n";
}
