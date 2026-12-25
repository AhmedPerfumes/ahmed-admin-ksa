<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$start = now()->subDays(20)->startOfDay();
$end = now()->endOfDay();

echo "Benchmarking 20 days range: $start to $end\n";

// Total row count in 20 days
$totalRows = DB::table('tracker_events')->whereBetween('created_at', [$start, $end])->count();
echo "Total Rows in 20-day range: $totalRows\n\n";

// Test Strategy 1: Current single pass with 5 conditional counts
$t0 = microtime(true);
$res1 = DB::table('tracker_events')
    ->whereBetween('created_at', [$start, $end])
    ->selectRaw("
        COALESCE(SUM(CASE WHEN event_name = 'purchase' THEN revenue ELSE 0 END), 0) as total_revenue,
        COUNT(DISTINCT visitor_id) as unique_visitors,
        COUNT(DISTINCT CASE WHEN customer_id IS NOT NULL THEN customer_id END) as unique_customers,
        COUNT(DISTINCT CASE WHEN event_name = 'purchase' THEN visitor_id END) as purchase_visitors,
        COUNT(DISTINCT CASE WHEN event_name = 'add_to_cart' THEN visitor_id END) as add_to_cart_visitors
    ")
    ->first();
$ms1 = round((microtime(true) - $t0) * 1000, 2);
echo "Strategy 1 (Single multi-CASE query): {$ms1} ms\n";
var_dump($res1);

// Test Strategy 2: Targeted Index-Hit Queries (Using exact event_name index lookup)
// In InnoDB, `WHERE event_name = 'purchase' AND created_at BETWEEN ...` uses idx_event_date_revenue instantly!
// And `COUNT(DISTINCT visitor_id)` on small subsets (purchases, add_to_cart) touches only ~1-2% of rows!
$t0 = microtime(true);

// 2a. Purchases (Touches ~0.1% of table -> Instant idx_event_date_revenue hit)
$purchases = DB::table('tracker_events')
    ->where('event_name', 'purchase')
    ->whereBetween('created_at', [$start, $end])
    ->selectRaw("COALESCE(SUM(revenue), 0) as total_revenue, COUNT(DISTINCT visitor_id) as purchase_visitors")
    ->first();

// 2b. Add to cart visitors (Touches only add_to_cart rows -> Fast idx_event_date_visitor hit)
$cartVisitors = DB::table('tracker_events')
    ->where('event_name', 'add_to_cart')
    ->whereBetween('created_at', [$start, $end])
    ->count(DB::raw('DISTINCT visitor_id'));

// 2c. Logged in customers (Touches only customer_id NOT NULL -> Fast customer_id index hit)
$loggedCustomers = DB::table('tracker_events')
    ->whereNotNull('customer_id')
    ->whereBetween('created_at', [$start, $end])
    ->count(DB::raw('DISTINCT customer_id'));

// 2d. Unique visitors
// Notice: visitor_id on session_start / page_view OR full range
$uniqueVisitors = DB::table('tracker_events')
    ->whereBetween('created_at', [$start, $end])
    ->count(DB::raw('DISTINCT visitor_id'));

$ms2 = round((microtime(true) - $t0) * 1000, 2);
echo "\nStrategy 2 (Targeted indexed sub-queries): {$ms2} ms\n";
echo "Revenue: {$purchases->total_revenue}, Visitors: {$uniqueVisitors}, Customers: {$loggedCustomers}, Purchasers: {$purchases->purchase_visitors}, Cart: {$cartVisitors}\n";
