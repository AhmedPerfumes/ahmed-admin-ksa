<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$startDate = now()->subDays(30)->startOfDay()->toDateTimeString();
$endDate = now()->endOfDay()->toDateTimeString();

echo "=============================================\n";
echo "BENCHMARKING OPTIMIZED UNIT 6 CART RECOVERY\n";
echo "=============================================\n";

$t0 = microtime(true);

// 1. Get all purchased sessions (under 400 rows, runs in 15ms)
$purchasedSessions = DB::table('tracker_events')
    ->where('event_name', 'purchase')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->pluck('session_id')
    ->filter()
    ->unique()
    ->toArray();
$purchasedMap = array_flip($purchasedSessions);

// 2. Fetch the latest 100 add_to_cart sessions for actionable recovery table
$recentCartEvents = DB::table('tracker_events')
    ->where('event_name', 'add_to_cart')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->select('id', 'session_id', 'visitor_id', 'event_data', 'created_at', 'utm_source', 'device_type', 'city')
    ->orderByDesc('id')
    ->limit(500)
    ->get();

// 3. Check begin_checkout sessions
$recentCheckoutEvents = DB::table('tracker_events')
    ->where('event_name', 'begin_checkout')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->select('session_id', 'visitor_id', 'event_data')
    ->orderByDesc('id')
    ->limit(300)
    ->get();

$checkoutMap = [];
$contactsMap = [];
foreach ($recentCheckoutEvents as $chk) {
    if (!empty($chk->session_id)) {
        $checkoutMap[$chk->session_id] = true;
        if (!empty($chk->event_data)) {
            $data = json_decode($chk->event_data, true);
            if (is_array($data)) {
                $email = $data['email'] ?? $data['customer_email'] ?? null;
                $phone = $data['phone'] ?? $data['customer_phone'] ?? null;
                $name = $data['name'] ?? $data['customer_name'] ?? null;
                if ($email || $phone) {
                    $contactsMap[$chk->session_id] = [
                        'email' => $email,
                        'phone' => $phone,
                        'name' => $name
                    ];
                }
            }
        }
    }
}

// 4. Recovery actions sent
$recoverySent = DB::table('tracker_events')
    ->whereIn('event_name', ['recovery_email_sent', 'recovery_sms_sent'])
    ->whereBetween('created_at', [$startDate, $endDate])
    ->pluck('session_id')
    ->toArray();
$recoveryMap = array_flip($recoverySent);

// 5. Build Cart List
$carts = [];
$abandonedProducts = [];

foreach ($recentCartEvents as $evt) {
    $sId = $evt->session_id ?: $evt->visitor_id;
    if (isset($purchasedMap[$sId])) {
        continue;
    }

    $eventData = json_decode($evt->event_data, true) ?: [];
    $productName = $eventData['product_name'] ?? $eventData['name'] ?? $eventData['title'] ?? 'Fragrance';
    $productPrice = floatval($eventData['price'] ?? $eventData['product_price'] ?? 0);
    $qty = intval($eventData['quantity'] ?? 1);

    if (!isset($carts[$sId])) {
        if (count($carts) >= 30) {
            // keep top 30 most recent abandoned carts for the table
            continue;
        }

        $stage = isset($checkoutMap[$sId]) ? 'Initiated Checkout' : 'Added to Cart';
        $contact = $contactsMap[$sId] ?? null;

        $carts[$sId] = [
            'session_id' => $sId,
            'visitor_id' => $evt->visitor_id ?: $sId,
            'email' => $contact['email'] ?? null,
            'phone' => $contact['phone'] ?? null,
            'customer_name' => $contact['name'] ?? 'Valued Customer',
            'city' => $evt->city ?: 'Unknown',
            'device_type' => $evt->device_type ?: 'mobile',
            'utm_source' => $evt->utm_source ?: 'Direct / Organic',
            'stage' => $stage,
            'items' => [],
            'total_value' => 0,
            'items_count' => 0,
            'last_active' => $evt->created_at,
            'last_active_human' => \Carbon\Carbon::parse($evt->created_at)->diffForHumans(),
            'recovery_sent' => isset($recoveryMap[$sId])
        ];
    }

    if (isset($carts[$sId])) {
        $carts[$sId]['items'][] = [
            'name' => $productName,
            'price' => $productPrice,
            'qty' => $qty
        ];
        $carts[$sId]['total_value'] += ($productPrice * $qty);
        $carts[$sId]['items_count'] += $qty;
    }

    // Top abandoned products counter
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

uasort($abandonedProducts, fn($a, $b) => $b['abandoned_count'] <=> $a['abandoned_count']);
$topAbandonedProducts = array_values(array_slice($abandonedProducts, 0, 6));

$t1 = microtime(true);
echo "Optimized Unit 6 executed in " . round(($t1 - $t0) * 1000, 2) . " ms\n";
echo "Actionable Carts loaded: " . count($carts) . "\n";
echo "Top Abandoned Products count: " . count($topAbandonedProducts) . "\n";
