<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$startDate = now()->subDays(30)->startOfDay()->toDateTimeString();
$endDate = now()->endOfDay()->toDateTimeString();

echo "Testing single CASE SQL query...\n";
$t0 = microtime(true);

$channels = DB::select("
    SELECT 
        CASE
            WHEN referrer IS NULL OR referrer = '' OR referrer LIKE '%ahmedalmaghribi.com%' THEN 'Direct'
            WHEN referrer LIKE '%google.%' THEN 'Google'
            WHEN referrer LIKE '%facebook.%' THEN 'Facebook'
            WHEN referrer LIKE '%instagram.%' THEN 'Instagram'
            WHEN referrer LIKE '%tiktok.%' THEN 'TikTok'
            WHEN referrer LIKE '%snapchat.%' THEN 'Snapchat'
            WHEN referrer LIKE '%pangle%' THEN 'Pangle'
            WHEN referrer LIKE '%twitter.%' OR referrer LIKE '%t.co%' THEN 'Twitter / X'
            ELSE 'Other Referral'
        END as channel,
        COUNT(*) as cnt
    FROM tracker_events
    WHERE event_name = 'session_start'
      AND created_at BETWEEN '$startDate' AND '$endDate'
    GROUP BY channel
    ORDER BY cnt DESC
");

$t1 = microtime(true);
echo "1 Single CASE Query (Traffic Channels) finished in: " . round(($t1 - $t0) * 1000, 2) . " ms\n";
print_r($channels);
