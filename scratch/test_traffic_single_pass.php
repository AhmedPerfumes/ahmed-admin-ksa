<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$startDate = now()->subDays(20)->startOfDay();
$endDate = now()->endOfDay();

$t0 = microtime(true);

// 1 SINGLE PASS for all 3 metrics (Traffic, Devices, Locations)
$sessionRows = DB::table('tracker_events')
    ->where('event_name', 'session_start')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->select('referrer', 'device_type', 'city', 'country')
    ->get();

$tFetch = microtime(true);

$trafficSourcesMap = [];
$deviceMap = [];
$locationMap = [];
$totalSessions = count($sessionRows);

foreach ($sessionRows as $row) {
    // A. Referrer normalization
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
    $trafficSourcesMap[$sourceName] = ($trafficSourcesMap[$sourceName] ?? 0) + 1;

    // B. Device
    $dev = $row->device_type ?: 'desktop';
    $deviceMap[$dev] = ($deviceMap[$dev] ?? 0) + 1;

    // C. Location
    if (!empty($row->city)) {
        $locKey = trim($row->city) . ', ' . ($row->country ?: 'SA');
        $locationMap[$locKey] = ($locationMap[$locKey] ?? 0) + 1;
    }
}

arsort($trafficSourcesMap);
arsort($deviceMap);
arsort($locationMap);

$topTrafficSources = array_slice($trafficSourcesMap, 0, 7, true);
$topLocations = array_slice($locationMap, 0, 7, true);

$tProcess = microtime(true);

// 2. Payment methods from purchase events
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

$tEnd = microtime(true);

echo "Single-Pass Total Time: " . round(($tEnd - $t0) * 1000, 2) . " ms\n";
echo "  - DB Fetch Time: " . round(($tFetch - $t0) * 1000, 2) . " ms\n";
echo "  - In-Memory Aggregation: " . round(($tProcess - $tFetch) * 1000, 2) . " ms\n";
echo "  - Payment Types Query: " . round(($tEnd - $tProcess) * 1000, 2) . " ms\n";
echo "Total Sessions processed: $totalSessions\n";
