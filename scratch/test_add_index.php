<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "Adding idx_event_date_traffic covering index...\n";
$t0 = microtime(true);
DB::statement("ALTER TABLE tracker_events ADD INDEX idx_event_date_traffic (event_name, created_at, device_type, city, country)");
$t1 = microtime(true);
echo "Index created in " . round(($t1 - $t0) * 1000, 2) . " ms\n";
