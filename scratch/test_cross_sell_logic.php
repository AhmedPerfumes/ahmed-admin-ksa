<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$startDate = now()->subDays(30)->startOfDay()->toDateTimeString();
$endDate = now()->endOfDay()->toDateTimeString();

$purchases = DB::table('tracker_events')
    ->where('event_name', 'purchase')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->whereNotNull('event_data')
    ->select('event_data', 'revenue')
    ->get();

$productOrderCounts = [];
$productAffinityMap = [];
$productPrices = [];

foreach ($purchases as $p) {
    $data = is_array($p->event_data) ? $p->event_data : (json_decode($p->event_data, true) ?? []);
    $items = $data['items'] ?? [];
    $orderProductNames = [];

    foreach ($items as $item) {
        $name = trim($item['product_name'] ?? 'Product #' . ($item['product_id'] ?? ''));
        $price = floatval($item['price'] ?? 0);
        if ($name && $name !== 'Product #') {
            $orderProductNames[] = $name;
            if ($price > 0 && !isset($productPrices[$name])) {
                $productPrices[$name] = $price;
            }
        }
    }

    $uniqueOrderItems = array_values(array_unique($orderProductNames));
    foreach ($uniqueOrderItems as $uItem) {
        $productOrderCounts[$uItem] = ($productOrderCounts[$uItem] ?? 0) + 1;
    }

    if (count($uniqueOrderItems) >= 2) {
        foreach ($uniqueOrderItems as $itemA) {
            foreach ($uniqueOrderItems as $itemB) {
                if ($itemA !== $itemB) {
                    $productAffinityMap[$itemA][$itemB] = ($productAffinityMap[$itemA][$itemB] ?? 0) + 1;
                }
            }
        }
    }
}

echo "Cross-Sell Affinity Test Results:\n";
foreach (['Marj', 'Oud & Roses', 'Kaaf', 'Bin Shaikh'] as $testProd) {
    echo "\n=== Target Product: $testProd (Total Orders: " . ($productOrderCounts[$testProd] ?? 0) . ") ===\n";
    $comps = $productAffinityMap[$testProd] ?? [];
    arsort($comps);
    $prodOrders = $productOrderCounts[$testProd] ?? 1;
    foreach ($comps as $cName => $cnt) {
        $rate = round(($cnt / $prodOrders) * 100, 1);
        echo "  - Companion: $cName | Co-Orders: $cnt | Attach Rate: $rate%\n";
    }
}
