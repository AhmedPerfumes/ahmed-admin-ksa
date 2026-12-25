<?php
/**
 * AUDIT SCRIPT: Find Missing Orders & Reason for Tracking Gap
 * Compares `ec_orders` against `tracker_events` purchase events between Oct 1 and Oct 27, 2026.
 * Identifies payment gateways, order statuses, and potential tracking drop-offs.
 * 
 * Usage: php scratch/audit_missing_orders.php
 */

require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$startDate = '2026-10-01 00:00:00';
$endDate   = '2026-10-27 23:59:59';

echo "\n======================================================================\n";
echo "  AUDIT: INVESTIGATING 98 MISSING ORDERS (TRACKER VS EC_ORDERS)\n";
echo "  Date Range: $startDate -> $endDate\n";
echo "======================================================================\n\n";

// 1. Fetch all non-trash orders
echo "1. Loading active orders from `ec_orders`...\n";
$orders = DB::table('ec_orders')
    ->leftJoin('payments', 'payments.order_id', '=', 'ec_orders.id')
    ->select(
        'ec_orders.id',
        'ec_orders.code',
        'ec_orders.amount',
        'ec_orders.status as order_status',
        'ec_orders.payment_id',
        'payments.payment_channel',
        'payments.status as payment_status',
        'ec_orders.created_at'
    )
    ->where('ec_orders.status', '!=', 'trash')
    ->whereBetween('ec_orders.created_at', [$startDate, $endDate])
    ->get();

echo "   [✓] Found " . count($orders) . " active orders.\n\n";

// 2. Fetch purchase events
echo "2. Loading purchase events from `tracker_events`...\n";
$purchaseEvents = DB::table('tracker_events')
    ->where('event_name', 'purchase')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->select('id', 'session_id', 'event_data', 'created_at')
    ->get();

echo "   [✓] Found " . count($purchaseEvents) . " purchase events.\n\n";

// Build map of tracked order IDs and order codes
$trackedOrderIds = [];
$trackedOrderCodes = [];

foreach ($purchaseEvents as $event) {
    $data = is_string($event->event_data) ? json_decode($event->event_data, true) : (array)$event->event_data;
    if (!empty($data['order_id'])) {
        $trackedOrderIds[(string)$data['order_id']] = true;
    }
    if (!empty($data['order_code'])) {
        $trackedOrderCodes[(string)$data['order_code']] = true;
    }
}

// 3. Classify orders into Tracked vs Missing
$trackedCount = 0;
$missingCount = 0;
$missingOrders = [];

// Diagnostic aggregations for missing orders
$byPaymentChannel = [];
$byPaymentStatus = [];
$byOrderStatus = [];
$byDay = [];

foreach ($orders as $order) {
    $isFound = isset($trackedOrderIds[(string)$order->id]) 
            || isset($trackedOrderCodes[(string)$order->code])
            || isset($trackedOrderIds[(string)$order->code]);

    $channel = $order->payment_channel ?: 'Unknown/COD';
    $pStatus = $order->payment_status ?: 'null/none';
    $oStatus = $order->order_status ?: 'unknown';
    $day = substr($order->created_at, 0, 10);

    if ($isFound) {
        $trackedCount++;
    } else {
        $missingCount++;
        $missingOrders[] = $order;

        $byPaymentChannel[$channel] = ($byPaymentChannel[$channel] ?? 0) + 1;
        $byPaymentStatus[$pStatus] = ($byPaymentStatus[$pStatus] ?? 0) + 1;
        $byOrderStatus[$oStatus] = ($byOrderStatus[$oStatus] ?? 0) + 1;
        $byDay[$day] = ($byDay[$day] ?? 0) + 1;
    }
}

echo "----------------------------------------------------------------------\n";
echo "  AUDIT MATCH RESULTS\n";
echo "----------------------------------------------------------------------\n";
echo "  Total Orders In DB         : " . count($orders) . "\n";
echo "  Tracked Orders (in tracker): $trackedCount\n";
echo "  Missing Orders (UNTRACKED) : $missingCount\n";
echo "----------------------------------------------------------------------\n\n";

// 4. Breakdown by Payment Channel
echo "3. MISSING ORDERS BREAKDOWN BY PAYMENT CHANNEL / GATEWAY:\n";
arsort($byPaymentChannel);
foreach ($byPaymentChannel as $channel => $cnt) {
    $pct = round(($cnt / $missingCount) * 100, 1);
    printf("   - %-22s: %3d orders (%5.1f%%)\n", $channel, $cnt, $pct);
}
echo "\n";

// 5. Breakdown by Payment Status
echo "4. MISSING ORDERS BREAKDOWN BY `payments.status`:\n";
arsort($byPaymentStatus);
foreach ($byPaymentStatus as $status => $cnt) {
    $pct = round(($cnt / $missingCount) * 100, 1);
    printf("   - %-22s: %3d orders (%5.1f%%)\n", $status, $cnt, $pct);
}
echo "\n";

// 6. Breakdown by Order Status
echo "5. MISSING ORDERS BREAKDOWN BY `ec_orders.status`:\n";
arsort($byOrderStatus);
foreach ($byOrderStatus as $status => $cnt) {
    $pct = round(($cnt / $missingCount) * 100, 1);
    printf("   - %-22s: %3d orders (%5.1f%%)\n", $status, $cnt, $pct);
}
echo "\n";

// 7. Sample of Missing Orders
echo "6. SAMPLE MISSING ORDERS (FIRST 10):\n";
printf("   %-8s | %-12s | %-10s | %-12s | %-10s | %s\n", "ID", "Code", "Amount", "Channel", "PayStatus", "Created At");
echo "   " . str_repeat("-", 75) . "\n";
foreach (array_slice($missingOrders, 0, 10) as $mo) {
    printf(
        "   %-8s | %-12s | %-10.2f | %-12s | %-10s | %s\n",
        $mo->id,
        $mo->code,
        $mo->amount,
        substr($mo->payment_channel ?: 'COD', 0, 12),
        substr($mo->payment_status ?: 'null', 0, 10),
        $mo->created_at
    );
}
echo "\n======================================================================\n";
echo "  AUDIT COMPLETE\n";
echo "======================================================================\n\n";
