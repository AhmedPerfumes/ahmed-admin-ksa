<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$startDate = now()->subDays(30)->startOfDay()->toDateTimeString();
$endDate = now()->endOfDay()->toDateTimeString();

$pdo = DB::connection()->getPdo();

echo "=============================================\n";
echo "BENCHMARKING RAW PDO STREAMING CURSOR\n";
echo "=============================================\n";

$t0 = microtime(true);

// Use unbuffered query / streaming cursor directly through PDO
$stmt = $pdo->prepare("
    SELECT referrer, device_type, city, country
    FROM tracker_events
    WHERE event_name = 'session_start'
      AND created_at BETWEEN :start AND :end
");
$stmt->execute(['start' => $startDate, 'end' => $endDate]);

$trafficSourcesMap = [];
$deviceMap = ['mobile' => 0, 'desktop' => 0, 'tablet' => 0];
$locationMap = [];
$totalSessions = 0;

while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
    $ref = $row[0];
    $dev = $row[1] ? strtolower($row[1]) : 'desktop';
    $city = $row[2];
    $country = $row[3];

    $totalSessions++;

    // A. Referrer
    $sourceName = 'Direct';
    if (!empty($ref)) {
        $host = parse_url($ref, PHP_URL_HOST);
        if ($host && !str_contains($host, 'localhost') && !str_contains($host, '127.0.0.1') && !str_contains($host, 'ahmedalmaghribi.com')) {
            $cleanHost = preg_replace('/^www\./i', '', $host);
            if (str_contains($cleanHost, 'instagram.')) $cleanHost = 'Instagram';
            elseif (str_contains($cleanHost, 'facebook.')) $cleanHost = 'Facebook';
            elseif (str_contains($cleanHost, 'google.')) $cleanHost = 'Google';
            elseif (str_contains($cleanHost, 'tiktok.')) $cleanHost = 'TikTok';
            elseif (str_contains($cleanHost, 'snapchat.')) $cleanHost = 'Snapchat';
            elseif (str_contains($cleanHost, 't.co') || str_contains($cleanHost, 'twitter.')) $cleanHost = 'Twitter / X';
            else $cleanHost = ucfirst($cleanHost);

            $sourceName = $cleanHost;
        }
    }
    $trafficSourcesMap[$sourceName] = ($trafficSourcesMap[$sourceName] ?? 0) + 1;

    // B. Device
    if (!isset($deviceMap[$dev])) {
        $deviceMap[$dev] = 0;
    }
    $deviceMap[$dev]++;

    // C. Location
    if (!empty($city)) {
        $locKey = trim($city) . ', ' . ($country ?: 'SA');
        $locationMap[$locKey] = ($locationMap[$locKey] ?? 0) + 1;
    }
}

$t1 = microtime(true);

echo "Streaming Cursor Processed $totalSessions sessions in " . round(($t1 - $t0) * 1000, 2) . " ms\n";
echo "Memory Used: " . round(memory_get_peak_usage(true) / 1024 / 1024, 2) . " MB\n";
