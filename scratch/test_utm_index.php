<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "Adding idx_event_utm_source...\n";
$t0 = microtime(true);
DB::statement("ALTER TABLE tracker_events ADD INDEX idx_event_utm_source (event_name, created_at, utm_source)");
$t1 = microtime(true);
echo "Created in " . round(($t1 - $t0) * 1000, 2) . " ms\n";

$startDate = now()->subDays(30)->startOfDay()->toDateTimeString();
$endDate = now()->endOfDay()->toDateTimeString();

$t2 = microtime(true);
$utms = DB::select("
    SELECT utm_source, COUNT(*) as cnt
    FROM tracker_events FORCE INDEX (idx_event_utm_source)
    WHERE event_name = 'session_start'
      AND created_at BETWEEN '$startDate' AND '$endDate'
      AND utm_source IS NOT NULL AND utm_source != ''
    GROUP BY utm_source
    ORDER BY cnt DESC
");
$t3 = microtime(true);
echo "UTM source group by in " . round(($t3 - $t2) * 1000, 2) . " ms\n";
print_r($utms);
