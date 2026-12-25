<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$start = now()->subDays(20)->startOfDay();
$end = now()->endOfDay();

$distribution = DB::table('tracker_events')
    ->whereBetween('created_at', [$start, $end])
    ->select('event_name', DB::raw('COUNT(*) as total_rows'), DB::raw('COUNT(DISTINCT visitor_id) as distinct_visitors'))
    ->groupBy('event_name')
    ->orderByDesc('total_rows')
    ->get();

foreach ($distribution as $d) {
    echo sprintf("%-25s | Rows: %-8d | Visitors: %d\n", $d->event_name, $d->total_rows, $d->distinct_visitors);
}
