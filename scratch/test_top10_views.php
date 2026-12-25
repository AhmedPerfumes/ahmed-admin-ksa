<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$startDate = now()->subDays(30)->startOfDay()->toDateTimeString();
$endDate = now()->endOfDay()->toDateTimeString();

$topNames = ['Marj', 'Oud & Roses', 'Rose Noir', 'Kaaf', 'Bin Shaikh', 'Bidun Esam', 'Zayed', 'Nihlah', 'Hind', 'Leather'];

$t0 = microtime(true);
$viewsPerProduct = [];
foreach ($topNames as $name) {
    $viewsPerProduct[$name] = DB::table('tracker_events')
        ->where('event_name', 'view_item')
        ->whereBetween('created_at', [$startDate, $endDate])
        ->where('event_data', 'LIKE', '%"product_name":"' . $name . '"%')
        ->count();
}
$t1 = microtime(true);

echo "10 top products views fetched via targeted LIKE in: " . round(($t1 - $t0) * 1000, 2) . " ms\n";
print_r($viewsPerProduct);
