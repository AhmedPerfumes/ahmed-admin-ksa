<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$startDate = now()->subDays(30)->startOfDay()->toDateTimeString();
$endDate = now()->endOfDay()->toDateTimeString();

echo "=============================================\n";
echo "EXPLORING UTM & ATTRIBUTION DATA (30 DAYS)\n";
echo "=============================================\n";

$t0 = microtime(true);

// 1. Grouped Campaigns (utm_source, utm_medium, utm_campaign)
$campaignSessions = DB::select("
    SELECT 
        COALESCE(NULLIF(utm_source, ''), 'Direct / Organic') as source,
        COALESCE(NULLIF(utm_medium, ''), '-') as medium,
        COALESCE(NULLIF(utm_campaign, ''), '-') as campaign,
        COUNT(*) as sessions,
        COUNT(DISTINCT visitor_id) as unique_visitors
    FROM tracker_events FORCE INDEX (idx_event_utm_source)
    WHERE event_name = 'session_start'
      AND created_at BETWEEN ? AND ?
    GROUP BY source, medium, campaign
    ORDER BY sessions DESC
    LIMIT 25
", [$startDate, $endDate]);

$t1 = microtime(true);
echo "1. Campaign Sessions Query in " . round(($t1 - $t0) * 1000, 2) . " ms. Found " . count($campaignSessions) . " campaign combinations.\n";
foreach (array_slice($campaignSessions, 0, 8) as $cs) {
    echo "  - [{$cs->source}] / [{$cs->medium}] / [{$cs->campaign}]: {$cs->sessions} sessions ({$cs->unique_visitors} visitors)\n";
}

// 2. Purchases with UTMs (Last-Touch Attribution directly on purchase row or session)
$t2 = microtime(true);
$purchaseUtms = DB::select("
    SELECT 
        COALESCE(NULLIF(utm_source, ''), 'Direct / Organic') as source,
        COALESCE(NULLIF(utm_campaign, ''), '-') as campaign,
        COUNT(*) as orders,
        SUM(COALESCE(revenue, 0)) as total_revenue
    FROM tracker_events
    WHERE event_name = 'purchase'
      AND created_at BETWEEN ? AND ?
    GROUP BY source, campaign
    ORDER BY total_revenue DESC
", [$startDate, $endDate]);
$t3 = microtime(true);
echo "\n2. Purchase Last-Touch Attribution in " . round(($t3 - $t2) * 1000, 2) . " ms. Found " . count($purchaseUtms) . " purchase sources.\n";
foreach ($purchaseUtms as $pu) {
    echo "  - [{$pu->source}] / [{$pu->campaign}]: {$pu->orders} orders, " . number_format($pu->total_revenue, 2) . " SAR\n";
}

// 3. First-Click vs Last-Touch Attribution
// For buyers, what was their first recorded session_start UTM vs their purchase UTM?
$t4 = microtime(true);
$purchaserVisitors = DB::table('tracker_events')
    ->where('event_name', 'purchase')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->whereNotNull('visitor_id')
    ->where('visitor_id', '!=', '')
    ->select('visitor_id', 'utm_source as last_source', 'revenue', 'created_at as purchase_time')
    ->get();

$firstClickMap = [];
$lastTouchMap = [];
$totalAttributedRevenue = 0;

foreach ($purchaserVisitors as $pv) {
    $vId = $pv->visitor_id;
    $rev = floatval($pv->revenue);
    $lastSrc = $pv->last_source ? trim($pv->last_source) : 'Direct / Organic';
    $totalAttributedRevenue += $rev;

    // Last touch
    if (!isset($lastTouchMap[$lastSrc])) {
        $lastTouchMap[$lastSrc] = ['orders' => 0, 'revenue' => 0];
    }
    $lastTouchMap[$lastSrc]['orders']++;
    $lastTouchMap[$lastSrc]['revenue'] += $rev;

    // First touch (earliest session_start for this visitor)
    $firstSession = DB::table('tracker_events')
        ->where('visitor_id', $vId)
        ->where('event_name', 'session_start')
        ->orderBy('id', 'asc')
        ->select('utm_source')
        ->first();

    $firstSrc = ($firstSession && $firstSession->utm_source) ? trim($firstSession->utm_source) : $lastSrc;
    if (!isset($firstClickMap[$firstSrc])) {
        $firstClickMap[$firstSrc] = ['orders' => 0, 'revenue' => 0];
    }
    $firstClickMap[$firstSrc]['orders']++;
    $firstClickMap[$firstSrc]['revenue'] += $rev;
}
$t5 = microtime(true);
echo "\n3. First-Click vs Last-Touch computed for " . count($purchaserVisitors) . " orders in " . round(($t5 - $t4) * 1000, 2) . " ms\n";
echo "Top First-Touch Sources:\n";
arsort($firstClickMap);
foreach (array_slice($firstClickMap, 0, 5) as $src => $data) {
    echo "  - First Touch [{$src}]: {$data['orders']} orders, " . number_format($data['revenue'], 2) . " SAR\n";
}
echo "Top Last-Touch Sources:\n";
arsort($lastTouchMap);
foreach (array_slice($lastTouchMap, 0, 5) as $src => $data) {
    echo "  - Last Touch [{$src}]: {$data['orders']} orders, " . number_format($data['revenue'], 2) . " SAR\n";
}
