<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$startDate = now()->subDays(30)->startOfDay()->toDateTimeString();
$endDate = now()->endOfDay()->toDateTimeString();

echo "Testing targeted channel queries...\n";
$t0 = microtime(true);

// 1. Direct (Empty referrer)
$directCount = DB::table('tracker_events')
    ->where('event_name', 'session_start')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->where(function($q) {
        $q->whereNull('referrer')->orWhere('referrer', '');
    })
    ->count();

// 2. Google
$googleCount = DB::table('tracker_events')
    ->where('event_name', 'session_start')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->where('referrer', 'LIKE', '%google.%')
    ->count();

// 3. Facebook
$fbCount = DB::table('tracker_events')
    ->where('event_name', 'session_start')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->where('referrer', 'LIKE', '%facebook.%')
    ->count();

// 4. TikTok
$tiktokCount = DB::table('tracker_events')
    ->where('event_name', 'session_start')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->where('referrer', 'LIKE', '%tiktok.%')
    ->count();

// 5. Instagram
$instaCount = DB::table('tracker_events')
    ->where('event_name', 'session_start')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->where('referrer', 'LIKE', '%instagram.%')
    ->count();

// 6. Snapchat
$snapCount = DB::table('tracker_events')
    ->where('event_name', 'session_start')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->where('referrer', 'LIKE', '%snapchat.%')
    ->count();

// 7. Pangle
$pangleCount = DB::table('tracker_events')
    ->where('event_name', 'session_start')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->where('referrer', 'LIKE', '%pangle%')
    ->count();

$t1 = microtime(true);
echo "Targeted Channel Counts in " . round(($t1 - $t0) * 1000, 2) . " ms:\n";
echo "  Google: $googleCount\n";
echo "  Direct: $directCount\n";
echo "  Facebook: $fbCount\n";
echo "  TikTok: $tiktokCount\n";
echo "  Instagram: $instaCount\n";
echo "  Snapchat: $snapCount\n";
echo "  Pangle: $pangleCount\n";
