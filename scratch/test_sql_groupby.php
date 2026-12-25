<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$startDate = now()->subDays(30)->startOfDay();
$endDate = now()->endOfDay();

echo "=============================================\n";
echo "BENCHMARKING 30-DAY OPTIMIZATIONS\n";
echo "=============================================\n";

// -----------------------------------------------------------------------------
// 1. Traffic & Devices: SQL Group By vs fetching all rows
// -----------------------------------------------------------------------------
$t0 = microtime(true);

// A. Device distribution (returns 3 rows)
$deviceCounts = DB::table('tracker_events')
    ->where('event_name', 'session_start')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->select(DB::raw("COALESCE(NULLIF(device_type, ''), 'desktop') as device, COUNT(*) as count"))
    ->groupBy('device')
    ->pluck('count', 'device')
    ->toArray();

// B. Top Cities (returns 7 rows)
$topCities = DB::table('tracker_events')
    ->where('event_name', 'session_start')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->whereNotNull('city')
    ->where('city', '!=', '')
    ->select('city', 'country', DB::raw('COUNT(*) as count'))
    ->groupBy('city', 'country')
    ->orderByDesc('count')
    ->limit(7)
    ->get();

// C. Top Referrers (returns ~30-50 grouped rows)
$topReferrers = DB::table('tracker_events')
    ->where('event_name', 'session_start')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->select('referrer', DB::raw('COUNT(*) as count'))
    ->groupBy('referrer')
    ->orderByDesc('count')
    ->limit(50)
    ->get();

// D. Total sessions (single scalar)
$totalSessions = DB::table('tracker_events')
    ->where('event_name', 'session_start')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->count();

// E. Purchases payments (only ~400 rows)
$purchases = DB::table('tracker_events')
    ->where('event_name', 'purchase')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->whereNotNull('event_data')
    ->select('event_data')
    ->get();

$t1 = microtime(true);
echo "1. Traffic & Devices (SQL Group By): " . round(($t1 - $t0) * 1000, 2) . " ms\n";
echo "   Total sessions: $totalSessions\n";
echo "   Devices found: " . count($deviceCounts) . "\n";
echo "   Cities found: " . count($topCities) . "\n";
echo "   Referrers grouped: " . count($topReferrers) . "\n\n";

// -----------------------------------------------------------------------------
// 2. Product Performance: SQL JSON Group By
// -----------------------------------------------------------------------------
$t2 = microtime(true);

// A. Top Viewed Products via SQL JSON group by (returns 15 rows)
$topViews = DB::table('tracker_events')
    ->where('event_name', 'view_item')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->select(
        DB::raw("JSON_UNQUOTE(JSON_EXTRACT(event_data, '$.product_name')) as name"),
        DB::raw("COALESCE(MAX(CAST(JSON_EXTRACT(event_data, '$.price') AS DECIMAL(10,2))), 0) as price"),
        DB::raw("COUNT(*) as views")
    )
    ->groupBy(DB::raw("JSON_UNQUOTE(JSON_EXTRACT(event_data, '$.product_name'))"))
    ->havingRaw("name IS NOT NULL AND name != '' AND name != 'null'")
    ->orderByDesc('views')
    ->limit(15)
    ->get();

// B. Top Added to Cart Products via SQL JSON group by
$topCarts = DB::table('tracker_events')
    ->where('event_name', 'add_to_cart')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->select(
        DB::raw("JSON_UNQUOTE(JSON_EXTRACT(event_data, '$.product_name')) as name"),
        DB::raw("COUNT(*) as carts")
    )
    ->groupBy(DB::raw("JSON_UNQUOTE(JSON_EXTRACT(event_data, '$.product_name'))"))
    ->havingRaw("name IS NOT NULL AND name != '' AND name != 'null'")
    ->pluck('carts', 'name')
    ->toArray();

// C. Total Views & Total Carts summary
$totalProductViews = DB::table('tracker_events')
    ->where('event_name', 'view_item')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->count();

$totalAddToCartCount = DB::table('tracker_events')
    ->where('event_name', 'add_to_cart')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->count();

$t3 = microtime(true);
echo "2. Products & Bundles (SQL JSON Group By): " . round(($t3 - $t2) * 1000, 2) . " ms\n";
echo "   Total Product Views: $totalProductViews\n";
echo "   Total Cart Adds: $totalAddToCartCount\n";
echo "   Top viewed products count: " . count($topViews) . "\n";
foreach (array_slice($topViews->toArray(), 0, 5) as $pv) {
    $cartCount = $topCarts[$pv->name] ?? 0;
    $v2c = $pv->views > 0 ? round(($cartCount / $pv->views) * 100, 1) : 0;
    echo "     - {$pv->name} (Price: {$pv->price} SAR): {$pv->views} views, {$cartCount} carts ({$v2c}%)\n";
}
