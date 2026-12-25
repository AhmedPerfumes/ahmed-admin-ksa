<?php
/**
 * BACKFILL SCRIPT: Synchronize Historical Missing Purchases from ec_orders into tracker_events
 * Date Range: 2026-10-01 00:00:00 to 2026-10-27 23:59:59
 * 
 * Usage: php scratch/backfill_missing_purchases.php
 */

require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use App\Models\TrackerEvent;
use Illuminate\Support\Str;
use Carbon\Carbon;

$startDate = '2026-10-01 00:00:00';
$endDate   = '2026-10-27 23:59:59';

echo "\n======================================================================\n";
echo "  BACKFILL HISTORICAL PURCHASES INTO TRACKER_EVENTS\n";
echo "  Date Range: $startDate -> $endDate\n";
echo "======================================================================\n\n";

// 1. Fetch all active orders
$orders = DB::table('ec_orders')
    ->leftJoin('payments', 'payments.order_id', '=', 'ec_orders.id')
    ->leftJoin('ec_order_addresses', 'ec_order_addresses.order_id', '=', 'ec_orders.id')
    ->select(
        'ec_orders.id',
        'ec_orders.code',
        'ec_orders.amount',
        'ec_orders.status as order_status',
        'ec_orders.user_id',
        'payments.payment_channel',
        'payments.status as payment_status',
        'ec_orders.created_at',
        'ec_order_addresses.phone',
        'ec_order_addresses.email',
        'ec_order_addresses.city'
    )
    ->where('ec_orders.status', '!=', 'trash')
    ->whereBetween('ec_orders.created_at', [$startDate, $endDate])
    ->get();

// 2. Fetch existing purchase events
$purchaseEvents = DB::table('tracker_events')
    ->where('event_name', 'purchase')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->select('event_data')
    ->get();

$trackedOrders = [];
foreach ($purchaseEvents as $event) {
    $d = is_string($event->event_data) ? json_decode($event->event_data, true) : (array)$event->event_data;
    if (!empty($d['order_id'])) {
        $trackedOrders[(string)$d['order_id']] = true;
        $trackedOrders[ltrim((string)$d['order_id'], '#')] = true;
    }
}

$backfilled = 0;
foreach ($orders as $order) {
    $code = $order->code;
    $cleanId = ltrim($code, '#');

    if (isset($trackedOrders[$code]) || isset($trackedOrders[$cleanId]) || isset($trackedOrders[(string)$order->id])) {
        continue; // Already tracked
    }

    // Load order items
    $orderProducts = DB::table('ec_order_product')
        ->where('order_id', $order->id)
        ->get();

    $items = [];
    foreach ($orderProducts as $op) {
        $items[] = [
            'product_id'   => (string)$op->product_id,
            'product_name' => $op->product_name ?? '',
            'price'        => floatval($op->price),
            'quantity'     => intval($op->qty ?? 1),
        ];
    }

    $rawPhone = $order->phone;
    $cleanPhone = $rawPhone ? preg_replace('/[^\d]/', '', $rawPhone) : null;
    if ($cleanPhone && strlen($cleanPhone) > 20) {
        $cleanPhone = substr($cleanPhone, 0, 20);
    }

    // Try finding recent session attribution
    $recentSession = null;
    if ($cleanPhone) {
        $phoneSuffix = strlen($cleanPhone) > 9 ? substr($cleanPhone, -9) : $cleanPhone;
        $recentSession = TrackerEvent::where('created_at', '>=', Carbon::parse($order->created_at)->subHours(24))
            ->where('created_at', '<=', Carbon::parse($order->created_at)->addHours(2))
            ->where(function ($q) use ($cleanPhone, $phoneSuffix) {
                $q->where('customer_phone', $cleanPhone)
                  ->orWhere('customer_phone', 'LIKE', '%' . $phoneSuffix)
                  ->orWhere('event_data', 'LIKE', '%' . $phoneSuffix . '%');
            })
            ->orderBy('id', 'desc')
            ->first();
    }

    $eventData = [
        'order_id'       => $order->code,
        'total'          => floatval($order->amount),
        'revenue'        => floatval($order->amount),
        'payment_type'   => $order->payment_channel ?? 'online',
        'customer_phone' => $rawPhone,
        'customer_email' => $order->email,
        'items'          => $items,
        'source'         => 'server_backfill'
    ];

    TrackerEvent::create([
        'event_name'     => 'purchase',
        'event_data'     => $eventData,
        'session_id'     => $recentSession ? $recentSession->session_id : ('srv_' . Str::random(28)),
        'visitor_id'     => $recentSession ? $recentSession->visitor_id : ('srv_' . Str::random(28)),
        'customer_id'    => $order->user_id ? intval($order->user_id) : null,
        'customer_phone' => $cleanPhone,
        'page_url'       => $recentSession ? $recentSession->page_url : 'https://ksa.ahmedalmaghribi.com/shop-order-payment-complete',
        'referrer'       => $recentSession ? $recentSession->referrer : null,
        'utm_source'     => $recentSession ? $recentSession->utm_source : null,
        'utm_medium'     => $recentSession ? $recentSession->utm_medium : null,
        'utm_campaign'   => $recentSession ? $recentSession->utm_campaign : null,
        'utm_term'       => $recentSession ? $recentSession->utm_term : null,
        'utm_content'    => $recentSession ? $recentSession->utm_content : null,
        'device_type'    => $recentSession ? $recentSession->device_type : 'mobile',
        'browser'        => $recentSession ? $recentSession->browser : null,
        'os'             => $recentSession ? $recentSession->os : null,
        'country'        => 'SA',
        'city'           => $order->city ?? ($recentSession ? $recentSession->city : 'Riyadh'),
        'currency'       => 'SAR',
        'revenue'        => floatval($order->amount),
        'created_at'     => $order->created_at,
    ]);

    $backfilled++;
}

echo "   [✓] Backfill Complete! Synchronized $backfilled missing orders into `tracker_events`.\n";
echo "======================================================================\n\n";
