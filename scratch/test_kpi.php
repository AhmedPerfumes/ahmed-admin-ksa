<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$start = now()->subDays(7);
$end = now();

$t0 = microtime(true);
$res = Illuminate\Support\Facades\DB::table('tracker_events')
    ->whereBetween('created_at', [$start, $end])
    ->selectRaw("
        COALESCE(SUM(CASE WHEN event_name = 'purchase' THEN revenue ELSE 0 END), 0) as total_revenue,
        COUNT(DISTINCT visitor_id) as unique_visitors,
        COUNT(DISTINCT CASE WHEN customer_id IS NOT NULL THEN customer_id END) as unique_customers,
        COUNT(DISTINCT CASE WHEN event_name = 'purchase' THEN visitor_id END) as purchase_visitors,
        COUNT(DISTINCT CASE WHEN event_name = 'add_to_cart' THEN visitor_id END) as add_to_cart_visitors
    ")
    ->first();
$elapsed = round((microtime(true) - $t0) * 1000, 2);

echo "Query completed in {$elapsed} ms\n";
echo "KPI Results: " . json_encode($res, JSON_PRETTY_PRINT) . "\n";
