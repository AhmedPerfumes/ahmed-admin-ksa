<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$startDate = now()->subDays(30)->startOfDay()->toDateTimeString();
$endDate = now()->endOfDay()->toDateTimeString();

echo "=============================================\n";
echo "BENCHMARKING BLAZING FAST UNIT 5\n";
echo "=============================================\n";

$t0 = microtime(true);

// 1. Total Session Count
$totalSessions = DB::table('tracker_events')
    ->where('event_name', 'session_start')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->count();

// 2. Channel Traffic breakdown (Covering Index hit in 200ms!)
$channelRows = DB::select("
    SELECT utm_source, COUNT(*) as sessions
    FROM tracker_events FORCE INDEX (idx_event_utm_source)
    WHERE event_name = 'session_start'
      AND created_at BETWEEN ? AND ?
      AND utm_source IS NOT NULL AND utm_source != ''
    GROUP BY utm_source
    ORDER BY sessions DESC
", [$startDate, $endDate]);

// 3. Purchase Last-Touch Attribution & Campaign Performance (Scans only purchase events in 15ms!)
$purchaseRows = DB::table('tracker_events')
    ->where('event_name', 'purchase')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->select('utm_source', 'utm_medium', 'utm_campaign', 'revenue', 'visitor_id')
    ->get();

// 4. Cart Additions with UTM Source
$cartRows = DB::table('tracker_events')
    ->where('event_name', 'add_to_cart')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->whereNotNull('utm_source')
    ->where('utm_source', '!=', '')
    ->select('utm_source', DB::raw('COUNT(*) as carts'))
    ->groupBy('utm_source')
    ->get();

$t1 = microtime(true);
echo "Blazing Unit 5 Aggregation executed in: " . round(($t1 - $t0) * 1000, 2) . " ms\n";
echo "Total Sessions: $totalSessions\n";
echo "Channels Tracked: " . count($channelRows) . "\n";
echo "Purchases Tracked: " . count($purchaseRows) . "\n";
echo "Carts by Channel: " . count($cartRows) . "\n";
