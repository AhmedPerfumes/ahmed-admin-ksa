<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$startDate = now()->subDays(30)->startOfDay();
$endDate = now()->endOfDay();

$t0 = microtime(true);

// 1. Heatmap query using session_start with dayofweek and hour
$sessionHeatmap = DB::table('tracker_events')
    ->selectRaw('
        DAYOFWEEK(created_at) as dow,
        HOUR(created_at) as hod,
        COUNT(DISTINCT session_id) as sessions
    ')
    ->where('event_name', 'session_start')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->groupByRaw('DAYOFWEEK(created_at), HOUR(created_at)')
    ->get();

// 2. Orders by day and hour (very small query on purchase events)
$ordersHeatmap = DB::table('tracker_events')
    ->selectRaw('
        DAYOFWEEK(created_at) as dow,
        HOUR(created_at) as hod,
        COUNT(DISTINCT session_id) as orders,
        SUM(COALESCE(revenue, 0)) as revenue
    ')
    ->where('event_name', 'purchase')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->groupByRaw('DAYOFWEEK(created_at), HOUR(created_at)')
    ->get();

$t1 = microtime(true);
echo "Heatmap & Order queries executed in " . round(($t1 - $t0) * 1000, 2) . " ms\n";

// Map day numbers (1=Sunday, 2=Monday, ..., 7=Saturday) to labels
$daysMap = [
    1 => 'Sunday',
    2 => 'Monday',
    3 => 'Tuesday',
    4 => 'Wednesday',
    5 => 'Thursday',
    6 => 'Friday',
    7 => 'Saturday'
];

$matrix = [];
$hourlyTotals = array_fill(0, 24, ['sessions' => 0, 'orders' => 0, 'revenue' => 0]);
$dayTotals = array_fill(1, 7, ['sessions' => 0, 'orders' => 0, 'revenue' => 0]);

// Build lookup for orders
$orderLookup = [];
foreach ($ordersHeatmap as $ord) {
    $orderLookup[$ord->dow . '_' . $ord->hod] = [
        'orders' => intval($ord->orders),
        'revenue' => floatval($ord->revenue)
    ];
}

$maxCellSessions = 1;

foreach ($daysMap as $dow => $dayName) {
    $matrix[$dow] = [
        'day_index' => $dow,
        'day_name' => $dayName,
        'short_name' => substr($dayName, 0, 3),
        'hours' => []
    ];
    for ($h = 0; $h < 24; $h++) {
        $matrix[$dow]['hours'][$h] = [
            'hour' => $h,
            'sessions' => 0,
            'orders' => 0,
            'revenue' => 0,
            'cvr' => 0
        ];
    }
}

foreach ($sessionHeatmap as $sh) {
    $dow = intval($sh->dow);
    $hod = intval($sh->hod);
    $sess = intval($sh->sessions);
    
    if (isset($matrix[$dow]['hours'][$hod])) {
        $ords = $orderLookup[$dow . '_' . $hod]['orders'] ?? 0;
        $rev = $orderLookup[$dow . '_' . $hod]['revenue'] ?? 0;
        $cvr = $sess > 0 ? round(($ords / $sess) * 100, 2) : 0;
        
        $matrix[$dow]['hours'][$hod]['sessions'] = $sess;
        $matrix[$dow]['hours'][$hod]['orders'] = $ords;
        $matrix[$dow]['hours'][$hod]['revenue'] = $rev;
        $matrix[$dow]['hours'][$hod]['cvr'] = $cvr;

        $hourlyTotals[$hod]['sessions'] += $sess;
        $hourlyTotals[$hod]['orders'] += $ords;
        $hourlyTotals[$hod]['revenue'] += $rev;

        $dayTotals[$dow]['sessions'] += $sess;
        $dayTotals[$dow]['orders'] += $ords;
        $dayTotals[$dow]['revenue'] += $rev;

        if ($sess > $maxCellSessions) {
            $maxCellSessions = $sess;
        }
    }
}

// 24 Hour Curve Data
$hourlyCurve = [];
for ($h = 0; $h < 24; $h++) {
    $sess = $hourlyTotals[$h]['sessions'];
    $ords = $hourlyTotals[$h]['orders'];
    $rev = $hourlyTotals[$h]['revenue'];
    $cvr = $sess > 0 ? round(($ords / $sess) * 100, 2) : 0;
    
    $displayHour = ($h === 0 ? '12 AM' : ($h < 12 ? $h . ' AM' : ($h === 12 ? '12 PM' : ($h - 12) . ' PM')));

    $hourlyCurve[] = [
        'hour' => $h,
        'label' => $displayHour,
        'sessions' => $sess,
        'orders' => $ords,
        'revenue' => $rev,
        'cvr' => $cvr
    ];
}

echo "Max cell sessions: $maxCellSessions\n";
echo "Hourly Curve 24 points generated successfully.\n";
