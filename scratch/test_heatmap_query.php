<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$startDate = now()->subDays(30)->startOfDay();
$endDate = now()->endOfDay();

echo "Testing Day-Hour Heatmap Query...\n";
$t0 = microtime(true);

// Using session_start or page_view with event_name index
// Since idx_event_utm_source covers (event_name, created_at, utm_source) or idx_event_date_traffic covers (event_name, created_at, device_type, city)
$results = DB::table('tracker_events')
    ->selectRaw('
        DAYOFWEEK(created_at) as day_of_week,
        HOUR(created_at) as hour_of_day,
        COUNT(DISTINCT session_id) as session_count
    ')
    ->where('event_name', 'session_start')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->groupByRaw('DAYOFWEEK(created_at), HOUR(created_at)')
    ->get();

$t1 = microtime(true);
echo "Completed Day-Hour heatmap query in " . round(($t1 - $t0) * 1000, 2) . " ms\n";
echo "Total cells returned: " . $results->count() . "\n";

// Let's also check an hourly aggregate (0 to 23)
$hourlyPeak = DB::table('tracker_events')
    ->selectRaw('
        HOUR(created_at) as hour_of_day,
        COUNT(DISTINCT session_id) as session_count
    ')
    ->where('event_name', 'session_start')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->groupByRaw('HOUR(created_at)')
    ->orderBy('hour_of_day')
    ->get();

$t2 = microtime(true);
echo "Completed Hourly peak query in " . round(($t2 - $t1) * 1000, 2) . " ms\n";

print_r($hourlyPeak->toArray());
