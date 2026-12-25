<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$startDate = now()->subDays(30)->startOfDay()->toDateTimeString();
$endDate = now()->endOfDay()->toDateTimeString();

echo "=============================================\n";
echo "BENCHMARKING ULTRA-FAST UNIT 3 & UNIT 4\n";
echo "=============================================\n";

// -----------------------------------------------------------------------------
// UNIT 3: TRAFFIC & DEVICES (Target < 1.0s)
// -----------------------------------------------------------------------------
$t0 = microtime(true);

// 1. Device Counts via FORCE INDEX
$devices = DB::select("
    SELECT COALESCE(NULLIF(device_type, ''), 'desktop') as device, COUNT(*) as cnt
    FROM tracker_events FORCE INDEX (idx_event_date_traffic)
    WHERE event_name = 'session_start'
      AND created_at BETWEEN '$startDate' AND '$endDate'
    GROUP BY device
");

// 2. City Counts via FORCE INDEX
$cities = DB::select("
    SELECT city, country, COUNT(*) as cnt
    FROM tracker_events FORCE INDEX (idx_event_date_traffic)
    WHERE event_name = 'session_start'
      AND created_at BETWEEN '$startDate' AND '$endDate'
      AND city IS NOT NULL AND city != ''
    GROUP BY city, country
    ORDER BY cnt DESC
    LIMIT 7
");

// 3. Top Referrers
$referrers = DB::select("
    SELECT referrer, COUNT(*) as cnt
    FROM tracker_events FORCE INDEX (idx_event_date_referrer)
    WHERE event_name = 'session_start'
      AND created_at BETWEEN '$startDate' AND '$endDate'
    GROUP BY referrer
    ORDER BY cnt DESC
    LIMIT 25
");

// 4. Purchases for Payment Gateways (only ~350 rows)
$purchases = DB::table('tracker_events')
    ->where('event_name', 'purchase')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->whereNotNull('event_data')
    ->select('event_data')
    ->get();

$t1 = microtime(true);
echo "Unit 3 (Traffic & Devices) completed in: " . round(($t1 - $t0) * 1000, 2) . " ms\n";

// -----------------------------------------------------------------------------
// UNIT 4: PRODUCTS & BUNDLES (Target < 1.0s)
// -----------------------------------------------------------------------------
$t2 = microtime(true);

// 1. Total Views & Total Carts summary (Instant index lookups)
$totalViews = DB::table('tracker_events')->where('event_name', 'view_item')->whereBetween('created_at', [$startDate, $endDate])->count();
$totalCarts = DB::table('tracker_events')->where('event_name', 'add_to_cart')->whereBetween('created_at', [$startDate, $endDate])->count();

// 2. Top Carted Products via SQL JSON Group By (Only scans 9k add_to_cart rows!)
$topCarts = DB::table('tracker_events')
    ->where('event_name', 'add_to_cart')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->select(
        DB::raw("JSON_UNQUOTE(JSON_EXTRACT(event_data, '$.product_name')) as name"),
        DB::raw("COALESCE(MAX(CAST(JSON_EXTRACT(event_data, '$.price') AS DECIMAL(10,2))), 0) as price"),
        DB::raw("COUNT(*) as carts")
    )
    ->groupBy(DB::raw("JSON_UNQUOTE(JSON_EXTRACT(event_data, '$.product_name'))"))
    ->havingRaw("name IS NOT NULL AND name != '' AND name != 'null'")
    ->orderByDesc('carts')
    ->limit(15)
    ->get();

$t3 = microtime(true);
echo "Unit 4 (Products & Bundles) completed in: " . round(($t3 - $t2) * 1000, 2) . " ms\n";
echo "   Total Views: $totalViews, Total Carts: $totalCarts\n";
echo "   Top Carted products: " . count($topCarts) . "\n";
