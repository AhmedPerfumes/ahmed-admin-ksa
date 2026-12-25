<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "--- add_to_cart samples ---\n";
$cartEvents = DB::table('tracker_events')
    ->where('event_name', 'add_to_cart')
    ->latest('id')
    ->limit(3)
    ->get();
foreach ($cartEvents as $e) {
    echo "ID: {$e->id} | Data: {$e->event_data}\n";
}

echo "\n--- purchase samples ---\n";
$purchaseEvents = DB::table('tracker_events')
    ->where('event_name', 'purchase')
    ->latest('id')
    ->limit(3)
    ->get();
foreach ($purchaseEvents as $e) {
    echo "ID: {$e->id} | Rev: {$e->revenue} | Data: {$e->event_data}\n";
}
