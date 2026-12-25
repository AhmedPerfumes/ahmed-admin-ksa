<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$minMax = DB::table('tracker_events')
    ->selectRaw('MIN(created_at) as min_date, MAX(created_at) as max_date, COUNT(*) as total')
    ->first();

print_r($minMax);

$startDate = Carbon\Carbon::parse($minMax->max_date)->subDays(30)->startOfDay();
$endDate = Carbon\Carbon::parse($minMax->max_date)->endOfDay();

echo "Running query with date range: $startDate to $endDate\n";
$t0 = microtime(true);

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
echo "Completed in " . round(($t1 - $t0) * 1000, 2) . " ms. Found " . $results->count() . " heatmap cells.\n";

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

echo "Hourly summary:\n";
foreach ($hourlyPeak as $h) {
    echo sprintf("Hour %02d:00 -> %d sessions\n", $h->hour_of_day, $h->session_count);
}
