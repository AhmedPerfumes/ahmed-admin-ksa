<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$startDate = now()->subDays(30)->startOfDay()->toDateTimeString();
$endDate = now()->endOfDay()->toDateTimeString();

echo "Testing FORCE INDEX performance:\n";

// 1. Device Counts with FORCE INDEX
$t0 = microtime(true);
$devs = DB::select("
    SELECT device_type, COUNT(*) as cnt
    FROM tracker_events FORCE INDEX (idx_event_date_traffic)
    WHERE event_name = 'session_start'
      AND created_at BETWEEN '$startDate' AND '$endDate'
    GROUP BY device_type
");
$t1 = microtime(true);
echo "1. Device Counts (FORCE INDEX): " . round(($t1 - $t0) * 1000, 2) . " ms\n";
print_r($devs);

// 2. City Counts with FORCE INDEX
$t2 = microtime(true);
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
$t3 = microtime(true);
echo "\n2. City Counts (FORCE INDEX): " . round(($t3 - $t2) * 1000, 2) . " ms\n";
print_r($cities);
