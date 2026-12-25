<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$startDate = now()->subDays(30)->startOfDay()->toDateTimeString();
$endDate = now()->endOfDay()->toDateTimeString();

echo "=============================================\n";
echo "BENCHMARKING FAST UNIT 5 (CAMPAIGNS & ATTRIBUTION)\n";
echo "=============================================\n";

$t0 = microtime(true);

// 1. Total Sessions count
$totalSessions = DB::table('tracker_events')->where('event_name', 'session_start')->whereBetween('created_at', [$startDate, $endDate])->count();

// 2. UTM Source level grouping (Directly from idx_event_utm_all)
$sourceRows = DB::select("
    SELECT 
        COALESCE(NULLIF(utm_source, ''), 'Direct / Organic') as source,
        COUNT(*) as sessions
    FROM tracker_events FORCE INDEX (idx_event_utm_all)
    WHERE event_name = 'session_start'
      AND created_at BETWEEN ? AND ?
    GROUP BY source
    ORDER BY sessions DESC
", [$startDate, $endDate]);

// 3. Detailed UTM Campaigns list (only for rows where utm_campaign is populated)
$campaignRows = DB::select("
    SELECT 
        COALESCE(NULLIF(utm_source, ''), 'Direct / Organic') as source,
        COALESCE(NULLIF(utm_medium, ''), '-') as medium,
        COALESCE(NULLIF(utm_campaign, ''), 'None') as campaign,
        COUNT(*) as sessions
    FROM tracker_events FORCE INDEX (idx_event_utm_all)
    WHERE event_name = 'session_start'
      AND created_at BETWEEN ? AND ?
      AND utm_campaign IS NOT NULL AND utm_campaign != ''
    GROUP BY source, medium, campaign
    ORDER BY sessions DESC
    LIMIT 20
", [$startDate, $endDate]);

// 4. Completed Purchases & Direct Attribution (under 400 rows)
$purchases = DB::table('tracker_events')
    ->where('event_name', 'purchase')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->select('utm_source', 'utm_medium', 'utm_campaign', 'revenue', 'visitor_id')
    ->get();

$t1 = microtime(true);

echo "Unit 5 Fast Aggregation completed in: " . round(($t1 - $t0) * 1000, 2) . " ms\n";
echo "Total Sessions: $totalSessions\n";
echo "Source Groups: " . count($sourceRows) . "\n";
echo "Active Campaigns: " . count($campaignRows) . "\n";
echo "Purchases Tracked: " . count($purchases) . "\n";

foreach (array_slice($campaignRows, 0, 5) as $c) {
    echo "  - [{$c->source}] / [{$c->medium}] / [{$c->campaign}]: {$c->sessions} sessions\n";
}
