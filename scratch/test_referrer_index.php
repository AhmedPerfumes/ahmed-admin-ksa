<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "Adding idx_event_date_referrer...\n";
$t0 = microtime(true);
DB::statement("ALTER TABLE tracker_events ADD INDEX idx_event_date_referrer (event_name, created_at, referrer(100))");
$t1 = microtime(true);
echo "Created in " . round(($t1 - $t0) * 1000, 2) . " ms\n";

$startDate = now()->subDays(30)->startOfDay()->toDateTimeString();
$endDate = now()->endOfDay()->toDateTimeString();

$t2 = microtime(true);
$referrers = DB::select("
    SELECT referrer, COUNT(*) as cnt
    FROM tracker_events FORCE INDEX (idx_event_date_referrer)
    WHERE event_name = 'session_start'
      AND created_at BETWEEN '$startDate' AND '$endDate'
    GROUP BY referrer
    ORDER BY cnt DESC
    LIMIT 30
");
$t3 = microtime(true);

echo "Referrers Query (FORCE INDEX): " . round(($t3 - $t2) * 1000, 2) . " ms\n";
print_r(array_slice($referrers, 0, 5));
