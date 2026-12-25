<?php

/**
 * Revenue Comparison Script: Tracker Purchase Events vs EC Orders
 * Date Range: 01/10/2026 to 27/10/2026
 */

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

$startDate = '2026-10-01 00:00:00';
$endDate   = '2026-10-27 23:59:59';

echo "\n" . str_repeat('=', 70) . "\n";
echo "  REVENUE AUDIT & COMPARISON SCRIPT\n";
echo "  Date Range: 01/10/2026 00:00:00 -> 27/10/2026 23:59:59\n";
echo str_repeat('=', 70) . "\n\n";

// ============================================================================
// 1. TRACKER EVENTS (Purchase Events)
// ============================================================================
echo "1. Fetching 'purchase' events from `tracker_events`...\n";

$trackerStats = DB::table('tracker_events')
    ->where('event_name', 'purchase')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->selectRaw('
        COUNT(*) as total_events,
        COUNT(DISTINCT session_id) as unique_sessions,
        COUNT(DISTINCT visitor_id) as unique_visitors,
        COALESCE(SUM(revenue), 0) as sql_total_revenue
    ')
    ->first();

// Also scan event_data payloads to capture any orders where revenue was stored in JSON
$purchaseEvents = DB::table('tracker_events')
    ->where('event_name', 'purchase')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->select('id', 'revenue', 'event_data', 'created_at')
    ->get();

$jsonRevenueTotal = 0;
foreach ($purchaseEvents as $pe) {
    $val = floatval($pe->revenue);
    if ($val <= 0 && !empty($pe->event_data)) {
        $d = json_decode($pe->event_data, true);
        $val = floatval($d['total'] ?? $d['revenue'] ?? $d['amount'] ?? 0);
    }
    $jsonRevenueTotal += $val;
}

$trackerRevenue = $jsonRevenueTotal > 0 ? $jsonRevenueTotal : floatval($trackerStats->sql_total_revenue);
$trackerCount   = intval($trackerStats->total_events);
$trackerAOV     = $trackerCount > 0 ? ($trackerRevenue / $trackerCount) : 0;

echo "   [✓] Total Purchase Events : " . number_format($trackerCount) . "\n";
echo "   [✓] Unique Sessions       : " . number_format($trackerStats->unique_sessions) . "\n";
echo "   [✓] Unique Visitors       : " . number_format($trackerStats->unique_visitors) . "\n";
echo "   [✓] Total Revenue         : " . number_format($trackerRevenue, 2) . " SAR\n";
echo "   [✓] Average Order Value   : " . number_format($trackerAOV, 2) . " SAR\n\n";


// ============================================================================
// 2. EC_ORDERS (Where status != 'trash')
// ============================================================================
echo "2. Fetching orders from `ec_orders` (excluding status = 'trash')...\n";

$ordersStats = DB::table('ec_orders')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->where(function ($q) {
        $q->whereNull('status')
          ->orWhere('status', '!=', 'trash');
    })
    ->selectRaw('
        COUNT(*) as total_orders,
        COALESCE(SUM(amount), 0) as total_revenue,
        COALESCE(SUM(sub_total), 0) as total_subtotal,
        COALESCE(SUM(tax_amount), 0) as total_tax,
        COALESCE(SUM(shipping_amount), 0) as total_shipping,
        COALESCE(SUM(discount_amount), 0) as total_discounts
    ')
    ->first();

$ordersCount   = intval($ordersStats->total_orders);
$ordersRevenue = floatval($ordersStats->total_revenue);
$ordersAOV     = $ordersCount > 0 ? ($ordersRevenue / $ordersCount) : 0;

echo "   [✓] Total Non-Trash Orders: " . number_format($ordersCount) . "\n";
echo "   [✓] Total Amount (Revenue): " . number_format($ordersRevenue, 2) . " SAR\n";
echo "   [✓] Subtotal              : " . number_format($ordersStats->total_subtotal, 2) . " SAR\n";
echo "   [✓] Tax Amount            : " . number_format($ordersStats->total_tax, 2) . " SAR\n";
echo "   [✓] Shipping Amount       : " . number_format($ordersStats->total_shipping, 2) . " SAR\n";
echo "   [✓] Discount Amount       : " . number_format($ordersStats->total_discounts, 2) . " SAR\n";
echo "   [✓] Average Order Value   : " . number_format($ordersAOV, 2) . " SAR\n\n";

// Status Breakdown
echo "   Order Breakdown by Status:\n";
$statusBreakdown = DB::table('ec_orders')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->select('status', DB::raw('COUNT(*) as count'), DB::raw('COALESCE(SUM(amount), 0) as sum_amount'))
    ->groupBy('status')
    ->orderByDesc('count')
    ->get();

foreach ($statusBreakdown as $sb) {
    $isTrash = strtolower($sb->status ?? '') === 'trash';
    $label = $sb->status ?: '(null)';
    $marker = $isTrash ? ' [EXCLUDED]' : '';
    printf("     - %-15s : %5s orders | %12s SAR%s\n", 
        $label, 
        number_format($sb->count), 
        number_format($sb->sum_amount, 2),
        $marker
    );
}

// ============================================================================
// 3. COMPARISON SUMMARY
// ============================================================================
$revDiff   = $ordersRevenue - $trackerRevenue;
$countDiff = $ordersCount - $trackerCount;
$coveragePct = $ordersRevenue > 0 ? ($trackerRevenue / $ordersRevenue) * 100 : 0;

echo "\n" . str_repeat('-', 70) . "\n";
echo "  SUMMARY COMPARISON\n";
echo str_repeat('-', 70) . "\n";
printf("  %-30s | %-16s | %-16s\n", "Metric", "tracker_events", "ec_orders (active)");
echo str_repeat('-', 70) . "\n";
printf("  %-30s | %16s | %16s\n", "Total Count", number_format($trackerCount), number_format($ordersCount));
printf("  %-30s | %16s | %16s\n", "Total Revenue (SAR)", number_format($trackerRevenue, 2), number_format($ordersRevenue, 2));
printf("  %-30s | %16s | %16s\n", "Average Order Value (SAR)", number_format($trackerAOV, 2), number_format($ordersAOV, 2));
echo str_repeat('-', 70) . "\n";
printf("  Difference (ec_orders - tracker) : %s SAR (%s orders)\n", number_format($revDiff, 2), number_format($countDiff));
printf("  Tracker vs DB Revenue Coverage   : %.2f%%\n", $coveragePct);
echo str_repeat('=', 70) . "\n\n";
