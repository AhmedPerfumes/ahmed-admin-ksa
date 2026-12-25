<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$startDate = now()->subDays(30)->startOfDay()->toDateTimeString();
$endDate = now()->endOfDay()->toDateTimeString();

$t0 = microtime(true);

// 1. Paid & Tracked UTM Campaigns (Only scans rows where utm_source IS NOT NULL)
$campaigns = DB::select("
    SELECT 
        utm_source as source,
        COALESCE(NULLIF(utm_medium, ''), 'cpc') as medium,
        COALESCE(NULLIF(utm_campaign, ''), 'Direct Ad') as campaign,
        COUNT(*) as sessions
    FROM tracker_events FORCE INDEX (idx_event_utm_source)
    WHERE event_name = 'session_start'
      AND created_at BETWEEN ? AND ?
      AND utm_source IS NOT NULL AND utm_source != ''
    GROUP BY utm_source, utm_medium, utm_campaign
    ORDER BY sessions DESC
    LIMIT 25
", [$startDate, $endDate]);

// 2. Purchases with UTM Attribution & Revenue (only ~375 rows)
$purchases = DB::table('tracker_events')
    ->where('event_name', 'purchase')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->select('utm_source', 'utm_medium', 'utm_campaign', 'revenue', 'visitor_id')
    ->get();

$t1 = microtime(true);
echo "Optimal Unit 5 queries finished in: " . round(($t1 - $t0) * 1000, 2) . " ms\n";
echo "Found " . count($campaigns) . " campaigns and " . count($purchases) . " purchase orders.\n";
