<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$indexes = DB::select("SHOW INDEX FROM tracker_events");
foreach ($indexes as $idx) {
    echo "{$idx->Key_name} | {$idx->Column_name} (seq: {$idx->Seq_in_index})\n";
}
