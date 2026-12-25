<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$removes = App\Models\TrackerEvent::where('event_name', 'remove_from_cart')->latest('created_at')->limit(5)->get();
echo "Total remove_from_cart events count in DB: " . App\Models\TrackerEvent::where('event_name', 'remove_from_cart')->count() . "\n";
foreach ($removes as $r) {
    echo "ID: {$r->id} | session: {$r->session_id} | event_data: " . json_encode($r->event_data) . "\n";
}

$adds = App\Models\TrackerEvent::where('event_name', 'add_to_cart')->latest('created_at')->limit(5)->get();
echo "\nSample add_to_cart events:\n";
foreach ($adds as $a) {
    echo "ID: {$a->id} | session: {$a->session_id} | event_data: " . json_encode($a->event_data) . "\n";
}
