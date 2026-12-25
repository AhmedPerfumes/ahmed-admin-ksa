<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$user = Botble\ACL\Models\User::first();
Auth::login($user);

$startDate = now()->subDays(7)->startOfDay();
$endDate = now()->endOfDay();
$abandonmentCutoff = \Carbon\Carbon::now('Asia/Riyadh')->subMinutes(30);

// Fetch all add_to_cart and remove_from_cart events ordered by id ASC (chronological)
$cartEvents = DB::table('tracker_events')
    ->whereIn('event_name', ['add_to_cart', 'remove_from_cart'])
    ->whereBetween('created_at', [$startDate, $endDate])
    ->where('created_at', '<=', $abandonmentCutoff)
    ->select('id', 'session_id', 'visitor_id', 'event_name', 'event_data', 'created_at', 'utm_source', 'device_type', 'city')
    ->orderBy('id', 'ASC')
    ->get();

echo "Total add/remove cart events: " . $cartEvents->count() . "\n";

$sessionCarts = [];
$sessionMeta = [];

foreach ($cartEvents as $evt) {
    $sId = $evt->session_id ?: $evt->visitor_id;
    if (!$sId) continue;

    $data = json_decode($evt->event_data, true) ?: [];
    $prodId = $data['product_id'] ?? ($data['product_name'] ?? 'unknown');
    $prodName = $data['product_name'] ?? $data['name'] ?? $data['title'] ?? 'Fragrance Product';
    $prodPrice = floatval($data['price'] ?? $data['product_price'] ?? 0);
    $qty = intval($data['quantity'] ?? $data['qty'] ?? 1);

    if (!isset($sessionCarts[$sId])) {
        $sessionCarts[$sId] = [];
        $sessionMeta[$sId] = [
            'session_id' => $sId,
            'visitor_id' => $evt->visitor_id ?: $sId,
            'city' => $evt->city ?: 'Unknown',
            'device_type' => $evt->device_type ?: 'mobile',
            'utm_source' => $evt->utm_source ?: 'Direct / Organic',
            'last_active' => $evt->created_at,
        ];
    }

    $sessionMeta[$sId]['last_active'] = $evt->created_at;

    if ($evt->event_name === 'add_to_cart') {
        if (!isset($sessionCarts[$sId][$prodId])) {
            $sessionCarts[$sId][$prodId] = [
                'name' => $prodName,
                'price' => $prodPrice,
                'qty' => 0
            ];
        }
        $sessionCarts[$sId][$prodId]['qty'] += $qty;
        if ($prodPrice > 0) {
            $sessionCarts[$sId][$prodId]['price'] = $prodPrice;
        }
    } elseif ($evt->event_name === 'remove_from_cart') {
        if (isset($sessionCarts[$sId][$prodId])) {
            $sessionCarts[$sId][$prodId]['qty'] -= $qty;
            if ($sessionCarts[$sId][$prodId]['qty'] <= 0) {
                unset($sessionCarts[$sId][$prodId]);
            }
        }
    }
}

$nonEmptyCarts = 0;
$emptyCarts = 0;
foreach ($sessionCarts as $sId => $items) {
    if (empty($items)) {
        $emptyCarts++;
    } else {
        $nonEmptyCarts++;
    }
}

echo "Sessions with remaining items: $nonEmptyCarts\n";
echo "Sessions where all items were removed (empty): $emptyCarts\n";
