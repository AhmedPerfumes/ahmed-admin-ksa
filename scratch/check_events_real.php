<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$count = DB::table('tracker_events')->count();
echo "Total tracker events: " . number_format($count) . "\n";
if ($count > 0) {
    $row = DB::table('tracker_events')->orderByDesc('id')->first();
    echo "Latest event: " . $row->created_at . " (" . $row->event_name . ")\n";
    $first = DB::table('tracker_events')->orderBy('id')->first();
    echo "Earliest event: " . $first->created_at . " (" . $first->event_name . ")\n";
}
