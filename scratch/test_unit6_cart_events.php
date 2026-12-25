<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$startDate = now()->subDays(30)->startOfDay()->toDateTimeString();
$endDate = now()->endOfDay()->toDateTimeString();

echo "=============================================\n";
echo "ANALYZING CART RECOVERY DATA & PERFORMANCE\n";
echo "=============================================\n";

$t0 = microtime(true);

// 1. Check what event names exist related to carts and checkouts
$cartEventNames = DB::table('tracker_events')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->whereIn('event_name', ['add_to_cart', 'begin_checkout', 'checkout_step', 'checkout_progress', 'purchase', 'recovery_email_sent', 'recovery_sms_sent'])
    ->select('event_name', DB::raw('COUNT(*) as cnt'))
    ->groupBy('event_name')
    ->get();

echo "Event counts in 30 days:\n";
foreach ($cartEventNames as $en) {
    echo "  - {$en->event_name}: {$en->cnt}\n";
}

// 2. Inspect sample add_to_cart events
$sampleCarts = DB::table('tracker_events')
    ->where('event_name', 'add_to_cart')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->orderByDesc('id')
    ->limit(5)
    ->get();

echo "\nSample add_to_cart rows:\n";
foreach ($sampleCarts as $sc) {
    echo "  ID: {$sc->id} | Session: {$sc->session_id} | Visitor: {$sc->visitor_id} | Created: {$sc->created_at}\n";
    echo "  event_data: " . substr($sc->event_data, 0, 150) . "...\n";
}

// 3. Inspect sample checkout events (where customer email/phone might be stored)
$sampleCheckouts = DB::table('tracker_events')
    ->whereIn('event_name', ['begin_checkout', 'checkout_step', 'checkout_progress'])
    ->whereBetween('created_at', [$startDate, $endDate])
    ->orderByDesc('id')
    ->limit(5)
    ->get();

echo "\nSample checkout rows:\n";
foreach ($sampleCheckouts as $chk) {
    echo "  ID: {$chk->id} | Event: {$chk->event_name} | Session: {$chk->session_id} | Data: " . substr($chk->event_data, 0, 150) . "\n";
}

// 4. Check sessions that completed purchases in 30 days
$purchasedSessions = DB::table('tracker_events')
    ->where('event_name', 'purchase')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->pluck('session_id')
    ->filter()
    ->unique()
    ->toArray();

echo "\nPurchased unique sessions: " . count($purchasedSessions) . "\n";
$t1 = microtime(true);
echo "Analysis done in " . round(($t1 - $t0) * 1000, 2) . " ms\n";
