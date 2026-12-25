<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$startDate = now()->subDays(30)->startOfDay()->toDateTimeString();
$endDate = now()->endOfDay()->toDateTimeString();

echo "=============================================\n";
echo "BENCHMARKING FINAL CONTROLLER METHODS (30 DAYS)\n";
echo "=============================================\n";

// UNIT 3:
$t0 = microtime(true);

$totalSessions = DB::table('tracker_events')
    ->where('event_name', 'session_start')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->count();

$devRows = DB::select("
    SELECT COALESCE(NULLIF(device_type, ''), 'desktop') as device, COUNT(*) as cnt
    FROM tracker_events FORCE INDEX (idx_event_date_traffic)
    WHERE event_name = 'session_start'
      AND created_at BETWEEN ? AND ?
    GROUP BY device
", [$startDate, $endDate]);

$cityRows = DB::select("
    SELECT city, country, COUNT(*) as cnt
    FROM tracker_events FORCE INDEX (idx_event_date_traffic)
    WHERE event_name = 'session_start'
      AND created_at BETWEEN ? AND ?
      AND city IS NOT NULL AND city != ''
    GROUP BY city, country
    ORDER BY cnt DESC
    LIMIT 7
", [$startDate, $endDate]);

$utmRows = DB::select("
    SELECT utm_source, COUNT(*) as cnt
    FROM tracker_events FORCE INDEX (idx_event_utm_source)
    WHERE event_name = 'session_start'
      AND created_at BETWEEN ? AND ?
      AND utm_source IS NOT NULL AND utm_source != ''
    GROUP BY utm_source
    ORDER BY cnt DESC
    LIMIT 15
", [$startDate, $endDate]);

$purchaseRows = DB::table('tracker_events')
    ->where('event_name', 'purchase')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->whereNotNull('event_data')
    ->select('event_data')
    ->get();

$t1 = microtime(true);
echo "Unit 3 (Traffic & Devices) Execution Time: " . round(($t1 - $t0) * 1000, 2) . " ms\n";

// UNIT 4:
$t2 = microtime(true);

$totalViews = DB::table('tracker_events')
    ->where('event_name', 'view_item')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->count();

$totalCarts = DB::table('tracker_events')
    ->where('event_name', 'add_to_cart')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->count();

$purchases = DB::table('tracker_events')
    ->where('event_name', 'purchase')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->whereNotNull('event_data')
    ->select('event_data')
    ->get();

$cartRows = DB::table('tracker_events')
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
    ->limit(20)
    ->get();

$t3 = microtime(true);
echo "Unit 4 (Products & Bundles) Execution Time: " . round(($t3 - $t2) * 1000, 2) . " ms\n";
