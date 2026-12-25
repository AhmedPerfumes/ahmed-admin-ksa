<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$startDate = now()->subDays(30)->startOfDay()->toDateTimeString();
$endDate = now()->endOfDay()->toDateTimeString();

echo "Testing fast product aggregation...\n";

// 1. Total Views & Carts (Index hits)
$t0 = microtime(true);
$totalViews = DB::table('tracker_events')->where('event_name', 'view_item')->whereBetween('created_at', [$startDate, $endDate])->count();
$totalCarts = DB::table('tracker_events')->where('event_name', 'add_to_cart')->whereBetween('created_at', [$startDate, $endDate])->count();
$t1 = microtime(true);
echo "1. Total Views ($totalViews) and Carts ($totalCarts) in: " . round(($t1 - $t0) * 1000, 2) . " ms\n";

// 2. Purchases & Bundles (under 300 rows)
$t2 = microtime(true);
$purchases = DB::table('tracker_events')->where('event_name', 'purchase')->whereBetween('created_at', [$startDate, $endDate])->select('event_data')->get();
$t3 = microtime(true);
echo "2. Purchases (" . count($purchases) . " orders) in: " . round(($t3 - $t2) * 1000, 2) . " ms\n";

// 3. Add to cart product distribution (under 9k rows)
$t4 = microtime(true);
$cartRows = DB::table('tracker_events')->where('event_name', 'add_to_cart')->whereBetween('created_at', [$startDate, $endDate])->select('event_data')->get();
$cartCounts = [];
foreach ($cartRows as $cr) {
    $d = is_array($cr->event_data) ? $cr->event_data : json_decode($cr->event_data, true);
    $pname = trim($d['product_name'] ?? '');
    if ($pname) {
        $cartCounts[$pname] = ($cartCounts[$pname] ?? 0) + 1;
    }
}
$t5 = microtime(true);
echo "3. Add to cart product distribution (" . count($cartRows) . " rows parsed in PHP) in: " . round(($t5 - $t4) * 1000, 2) . " ms\n";
