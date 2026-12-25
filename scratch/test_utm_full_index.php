<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "Adding idx_event_utm_all covering index...\n";
$t0 = microtime(true);
DB::statement("ALTER TABLE tracker_events ADD INDEX idx_event_utm_all (event_name, created_at, utm_source(50), utm_medium(50), utm_campaign(50))");
$t1 = microtime(true);
echo "Index created in " . round(($t1 - $t0) * 1000, 2) . " ms\n";
