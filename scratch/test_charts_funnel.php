<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$startDate = now()->subDays(20)->startOfDay();
$endDate = now()->endOfDay();

$daysDiff = $startDate->diffInDays($endDate);
$dateFormat = ($daysDiff <= 1) ? '%H:00' : '%Y-%m-%d';

$t0 = microtime(true);

// 1. Revenue Trend (Hourly or Daily)
$revenueTrend = DB::table('tracker_events')
    ->where('event_name', 'purchase')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->select(
        DB::raw("DATE_FORMAT(created_at, '{$dateFormat}') as date_key"),
        DB::raw("COALESCE(SUM(revenue), 0) as total")
    )
    ->groupBy('date_key')
    ->orderBy('date_key', 'ASC')
    ->pluck('total', 'date_key')
    ->toArray();

$t1 = microtime(true);

// 2. Conversion Funnel (Targeted 5 events)
$funnelRows = DB::table('tracker_events')
    ->whereIn('event_name', ['page_view', 'view_item', 'add_to_cart', 'begin_checkout', 'purchase'])
    ->whereBetween('created_at', [$startDate, $endDate])
    ->select(
        'event_name',
        DB::raw('COUNT(DISTINCT visitor_id) as count')
    )
    ->groupBy('event_name')
    ->pluck('count', 'event_name')
    ->toArray();

$t2 = microtime(true);

$trendMs = round(($t1 - $t0) * 1000, 2);
$funnelMs = round(($t2 - $t1) * 1000, 2);
$totalMs = round(($t2 - $t0) * 1000, 2);

echo "Revenue Trend Query ({$trendMs} ms): " . count($revenueTrend) . " data points\n";
print_r($revenueTrend);

echo "\nFunnel Query ({$funnelMs} ms):\n";
print_r($funnelRows);

echo "\nTotal execution time: {$totalMs} ms\n";
