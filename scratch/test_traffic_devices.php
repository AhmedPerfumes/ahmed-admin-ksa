<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$startDate = now()->subDays(20)->startOfDay();
$endDate = now()->endOfDay();

$t0 = microtime(true);

// 1. Traffic Sources (Scoped to session_start / page_view for instant index lookup)
$rawSources = DB::table('tracker_events')
    ->whereIn('event_name', ['session_start', 'page_view'])
    ->whereBetween('created_at', [$startDate, $endDate])
    ->select('referrer', DB::raw('COUNT(DISTINCT session_id) as count'))
    ->groupBy('referrer')
    ->get();

$trafficSourcesMap = [];
$totalSessions = 0;
foreach ($rawSources as $row) {
    $ref = $row->referrer;
    $sourceName = 'Direct';

    if (!empty($ref)) {
        $host = parse_url($ref, PHP_URL_HOST);
        if ($host && !str_contains($host, 'localhost') && !str_contains($host, '127.0.0.1') && !str_contains($host, 'ahmedalmaghribi.com')) {
            $cleanHost = preg_replace('/^www\./i', '', $host);
            if (str_contains($cleanHost, 'instagram.')) $cleanHost = 'Instagram';
            elseif (str_contains($cleanHost, 'facebook.')) $cleanHost = 'Facebook';
            elseif (str_contains($cleanHost, 'google.')) $cleanHost = 'Google';
            elseif (str_contains($cleanHost, 'tiktok.')) $cleanHost = 'TikTok';
            elseif (str_contains($cleanHost, 'snapchat.')) $cleanHost = 'Snapchat';
            elseif (str_contains($cleanHost, 't.co') || str_contains($cleanHost, 'twitter.')) $cleanHost = 'Twitter / X';
            else $cleanHost = ucfirst($cleanHost);

            $sourceName = $cleanHost;
        }
    }

    $trafficSourcesMap[$sourceName] = ($trafficSourcesMap[$sourceName] ?? 0) + $row->count;
    $totalSessions += $row->count;
}
arsort($trafficSourcesMap);
$topTrafficSources = array_slice($trafficSourcesMap, 0, 7, true);

$t1 = microtime(true);

// 2. Device Breakdown
$deviceBreakdown = DB::table('tracker_events')
    ->whereIn('event_name', ['session_start', 'page_view'])
    ->whereBetween('created_at', [$startDate, $endDate])
    ->select(DB::raw("COALESCE(device_type, 'desktop') as device"), DB::raw('COUNT(DISTINCT session_id) as count'))
    ->groupBy('device')
    ->pluck('count', 'device')
    ->toArray();

$t2 = microtime(true);

// 3. Top Locations
$topLocations = DB::table('tracker_events')
    ->whereIn('event_name', ['session_start', 'page_view'])
    ->whereBetween('created_at', [$startDate, $endDate])
    ->whereNotNull('city')
    ->where('city', '!=', '')
    ->select('city', 'country', DB::raw('COUNT(DISTINCT session_id) as count'))
    ->groupBy('city', 'country')
    ->orderByDesc('count')
    ->limit(7)
    ->get();

$t3 = microtime(true);

// 4. Payment Types (Completed Purchases)
$purchases = DB::table('tracker_events')
    ->where('event_name', 'purchase')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->whereNotNull('event_data')
    ->select('event_data')
    ->get();

$paymentTypesCount = [];
foreach ($purchases as $evt) {
    $data = is_array($evt->event_data) ? $evt->event_data : (json_decode($evt->event_data, true) ?? []);
    $type = $data['payment_type'] ?? $data['payment_method'] ?? $data['payment_mode'] ?? 'Card';
    $formattedType = match(strtolower(trim($type))) {
        'cod', 'cash_on_delivery' => 'Cash on Delivery (COD)',
        'card', 'credit_card', 'stripe', 'checkout', 'mada', 'visa' => 'Credit / Debit Card',
        'tabby' => 'Tabby (Pay Later)',
        'tamara' => 'Tamara (Split in 4)',
        'apple_pay', 'applepay' => 'Apple Pay',
        'stc_pay', 'stcpay' => 'STC Pay',
        default => ucfirst($type)
    };
    $paymentTypesCount[$formattedType] = ($paymentTypesCount[$formattedType] ?? 0) + 1;
}
arsort($paymentTypesCount);

$t4 = microtime(true);

echo "Benchmark Results:\n";
echo "1. Traffic Sources: " . round(($t1 - $t0) * 1000, 2) . " ms\n";
print_r($topTrafficSources);

echo "\n2. Device Breakdown: " . round(($t2 - $t1) * 1000, 2) . " ms\n";
print_r($deviceBreakdown);

echo "\n3. Top Locations: " . round(($t3 - $t2) * 1000, 2) . " ms\n";
foreach ($topLocations as $loc) {
    echo "  - {$loc->city}, {$loc->country}: {$loc->count} sessions\n";
}

echo "\n4. Payment Methods: " . round(($t4 - $t3) * 1000, 2) . " ms\n";
print_r($paymentTypesCount);

echo "\nTotal Time: " . round(($t4 - $t0) * 1000, 2) . " ms\n";
