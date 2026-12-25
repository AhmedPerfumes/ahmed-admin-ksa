<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "Testing Live Events query...\n";
$t0 = microtime(true);

$query = DB::table('tracker_events')
    ->select('id', 'event_name', 'page_url', 'event_data', 'visitor_id', 'session_id', 'device_type', 'city', 'country', 'utm_source', 'created_at')
    ->orderByDesc('id')
    ->limit(50);

$events = $query->get();

$formatted = [];
foreach ($events as $e) {
    $data = json_decode($e->event_data, true) ?: [];
    $detail = match($e->event_name) {
        'page_view' => 'Viewed ' . (parse_url($e->page_url, PHP_URL_PATH) ?: '/'),
        'session_start' => 'Session Started from ' . ($e->city ?: 'KSA'),
        'view_item' => 'Viewed: ' . ($data['product_name'] ?? $data['name'] ?? 'Product'),
        'add_to_cart' => 'Added to Cart: ' . ($data['product_name'] ?? $data['name'] ?? 'Item') . ' (Qty: ' . ($data['quantity'] ?? 1) . ')',
        'begin_checkout' => 'Initiated Checkout Flow',
        'purchase' => 'Completed Purchase (' . number_format(floatval($data['total'] ?? 0), 2) . ' SAR)',
        default => $e->event_name
    };

    $icon = match($e->event_name) {
        'page_view' => 'fa-eye text-info',
        'session_start' => 'fa-globe text-primary',
        'view_item' => 'fa-box text-light',
        'add_to_cart' => 'fa-shopping-cart text-success',
        'begin_checkout' => 'fa-credit-card text-warning',
        'purchase' => 'fa-check-circle text-success',
        default => 'fa-circle-notch text-secondary'
    };

    $badgeColor = match($e->event_name) {
        'purchase' => 'success',
        'add_to_cart' => 'info',
        'begin_checkout' => 'warning',
        'page_view' => 'secondary',
        default => 'secondary'
    };

    $formatted[] = [
        'id' => $e->id,
        'event_name' => $e->event_name,
        'detail' => $detail,
        'icon' => $icon,
        'badge_color' => $badgeColor,
        'city' => $e->city ?: 'Unknown',
        'device_type' => $e->device_type ?: 'mobile',
        'utm_source' => $e->utm_source ?: 'Direct',
        'visitor_id' => $e->visitor_id ?: $e->session_id,
        'created_at_human' => \Carbon\Carbon::parse($e->created_at)->diffForHumans(),
        'time' => \Carbon\Carbon::parse($e->created_at)->format('H:i:s')
    ];
}

$t1 = microtime(true);
echo "Retrieved and formatted 50 live events in " . round(($t1 - $t0) * 1000, 2) . " ms\n";
echo "Sample live event: " . json_encode($formatted[0], JSON_PRETTY_PRINT) . "\n";
