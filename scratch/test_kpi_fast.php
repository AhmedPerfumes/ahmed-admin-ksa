<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$start = now()->subDays(20)->startOfDay();
$end = now()->endOfDay();

$t0 = microtime(true);

// 1. Revenue & Purchase visitors (Index hit: idx_event_date_revenue - ~300 rows)
$purchases = DB::table('tracker_events')
    ->where('event_name', 'purchase')
    ->whereBetween('created_at', [$start, $end])
    ->selectRaw("COALESCE(SUM(revenue), 0) as total_revenue, COUNT(DISTINCT visitor_id) as purchase_visitors")
    ->first();

// 2. Add to cart visitors (Index hit: idx_event_date_visitor - ~11k rows)
$cartVisitors = DB::table('tracker_events')
    ->where('event_name', 'add_to_cart')
    ->whereBetween('created_at', [$start, $end])
    ->count(DB::raw('DISTINCT visitor_id'));

// 3. Logged-in customers (Index hit: idx_customer_created - only non-null customer_id rows)
$uniqueCustomers = DB::table('tracker_events')
    ->whereNotNull('customer_id')
    ->whereBetween('created_at', [$start, $end])
    ->count(DB::raw('DISTINCT customer_id'));

// 4. Unique visitors (Index hit: page_view / session_start)
$uniqueVisitors = DB::table('tracker_events')
    ->whereIn('event_name', ['page_view', 'session_start'])
    ->whereBetween('created_at', [$start, $end])
    ->count(DB::raw('DISTINCT visitor_id'));

$totalRevenue = floatval($purchases->total_revenue ?? 0);
$purchaseVisitors = intval($purchases->purchase_visitors ?? 0);

$conversionRate = $uniqueVisitors > 0 ? round(($purchaseVisitors / $uniqueVisitors) * 100, 2) : 0;
$cartAbandonmentRate = $cartVisitors > 0 ? round((max(0, $cartVisitors - $purchaseVisitors) / $cartVisitors) * 100, 2) : 0;

$elapsed = round((microtime(true) - $t0) * 1000, 2);

echo "Total Execution Time: {$elapsed} ms (compared to 20,310 ms)\n";
echo "KPI Results:\n";
echo "  - Total Revenue: {$totalRevenue} SAR\n";
echo "  - Unique Visitors: {$uniqueVisitors}\n";
echo "  - Logged-in Customers: {$uniqueCustomers}\n";
echo "  - Purchase Visitors: {$purchaseVisitors}\n";
echo "  - Add to Cart Visitors: {$cartVisitors}\n";
echo "  - Conversion Rate: {$conversionRate}%\n";
echo "  - Cart Abandonment: {$cartAbandonmentRate}%\n";
