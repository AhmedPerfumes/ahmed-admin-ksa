<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$start = now()->subDays(20)->startOfDay();
$end = now()->endOfDay();

echo "Benchmarking targeted visitor counting on 1.56M rows...\n";

// Timing 1: Full table COUNT(DISTINCT visitor_id)
$t0 = microtime(true);
$allVisitors = DB::table('tracker_events')
    ->whereBetween('created_at', [$start, $end])
    ->count(DB::raw('DISTINCT visitor_id'));
$tAll = round((microtime(true) - $t0) * 1000, 2);
echo "Full table count: $allVisitors in {$tAll} ms\n";

// Timing 2: page_view / session_start index lookup
$t0 = microtime(true);
$pageViewVisitors = DB::table('tracker_events')
    ->whereIn('event_name', ['page_view', 'session_start'])
    ->whereBetween('created_at', [$start, $end])
    ->count(DB::raw('DISTINCT visitor_id'));
$tPV = round((microtime(true) - $t0) * 1000, 2);
echo "page_view/session_start count: $pageViewVisitors in {$tPV} ms\n";

// Timing 3: Check purchases + revenue
$t0 = microtime(true);
$purchases = DB::table('tracker_events')
    ->where('event_name', 'purchase')
    ->whereBetween('created_at', [$start, $end])
    ->selectRaw("COALESCE(SUM(revenue), 0) as total_revenue, COUNT(DISTINCT visitor_id) as purchase_visitors")
    ->first();
$tPurch = round((microtime(true) - $t0) * 1000, 2);
echo "Purchases + Rev: {$purchases->total_revenue} in {$tPurch} ms\n";

// Timing 4: Add to cart
$t0 = microtime(true);
$cartVisitors = DB::table('tracker_events')
    ->where('event_name', 'add_to_cart')
    ->whereBetween('created_at', [$start, $end])
    ->count(DB::raw('DISTINCT visitor_id'));
$tCart = round((microtime(true) - $t0) * 1000, 2);
echo "Cart visitors: {$cartVisitors} in {$tCart} ms\n";

// Timing 5: Logged in customers
$t0 = microtime(true);
$loggedCustomers = DB::table('tracker_events')
    ->whereNotNull('customer_id')
    ->whereBetween('created_at', [$start, $end])
    ->count(DB::raw('DISTINCT customer_id'));
$tCust = round((microtime(true) - $t0) * 1000, 2);
echo "Logged in customers: {$loggedCustomers} in {$tCust} ms\n";
