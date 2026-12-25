<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$startDate = now()->subDays(20)->startOfDay();
$endDate = now()->endOfDay();

$t0 = microtime(true);

// 1. Separate queries using idx_event_date_visitor & idx_event_date_revenue
$purchases = DB::table('tracker_events')
    ->where('event_name', 'purchase')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->select('event_data', 'revenue')
    ->get();

$carts = DB::table('tracker_events')
    ->where('event_name', 'add_to_cart')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->select('event_data')
    ->get();

$views = DB::table('tracker_events')
    ->where('event_name', 'view_item')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->select('event_data')
    ->get();

$t1 = microtime(true);

echo "3 targeted queries: " . round(($t1 - $t0) * 1000, 2) . " ms\n";
echo "  Purchases count: " . count($purchases) . "\n";
echo "  Carts count: " . count($carts) . "\n";
echo "  Views count: " . count($views) . "\n";
