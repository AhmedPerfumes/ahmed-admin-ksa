<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$startDate = now()->subDays(30)->startOfDay()->toDateTimeString();
$endDate = now()->endOfDay()->toDateTimeString();

$t0 = microtime(true);
$pageViews = DB::table('tracker_events')
    ->where('event_name', 'view_item')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->select('page_url', 'page_title', DB::raw('COUNT(*) as views'))
    ->groupBy('page_url', 'page_title')
    ->orderByDesc('views')
    ->limit(15)
    ->get();
$t1 = microtime(true);

echo "GROUP BY page_url (" . count($pageViews) . " rows) in: " . round(($t1 - $t0) * 1000, 2) . " ms\n";
foreach ($pageViews as $pv) {
    echo "  - {$pv->page_title} ({$pv->page_url}): {$pv->views} views\n";
}
