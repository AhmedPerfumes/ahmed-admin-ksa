<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$startDate = now()->subDays(20)->startOfDay();
$endDate = now()->endOfDay();

$t0 = microtime(true);

// 1. Fetch view_item, add_to_cart, purchase events
$events = DB::table('tracker_events')
    ->whereIn('event_name', ['view_item', 'add_to_cart', 'purchase'])
    ->whereBetween('created_at', [$startDate, $endDate])
    ->select('event_name', 'event_data', 'revenue')
    ->get();

$tFetch = microtime(true);

$productStats = [];
$bundlePairs = [];

foreach ($events as $e) {
    $data = is_array($e->event_data) ? $e->event_data : (json_decode($e->event_data, true) ?? []);

    if ($e->event_name === 'view_item') {
        $pId = $data['product_id'] ?? null;
        $name = trim($data['product_name'] ?? 'Product #' . $pId);
        $price = floatval($data['price'] ?? 0);
        if ($name && $name !== 'Product #') {
            if (!isset($productStats[$name])) {
                $productStats[$name] = ['name' => $name, 'price' => $price, 'views' => 0, 'carts' => 0, 'purchases' => 0, 'revenue' => 0];
            }
            $productStats[$name]['views']++;
            if ($price > 0 && empty($productStats[$name]['price'])) {
                $productStats[$name]['price'] = $price;
            }
        }
    } elseif ($e->event_name === 'add_to_cart') {
        $pId = $data['product_id'] ?? null;
        $name = trim($data['product_name'] ?? 'Product #' . $pId);
        $price = floatval($data['price'] ?? 0);
        if ($name && $name !== 'Product #') {
            if (!isset($productStats[$name])) {
                $productStats[$name] = ['name' => $name, 'price' => $price, 'views' => 0, 'carts' => 0, 'purchases' => 0, 'revenue' => 0];
            }
            $productStats[$name]['carts']++;
        }
    } elseif ($e->event_name === 'purchase') {
        $items = $data['items'] ?? [];
        $orderProductNames = [];

        foreach ($items as $item) {
            $name = trim($item['product_name'] ?? 'Product #' . ($item['product_id'] ?? ''));
            $price = floatval($item['price'] ?? 0);
            $qty = intval($item['quantity'] ?? 1);
            $itemRev = $price * $qty;

            if ($name && $name !== 'Product #') {
                if (!isset($productStats[$name])) {
                    $productStats[$name] = ['name' => $name, 'price' => $price, 'views' => 0, 'carts' => 0, 'purchases' => 0, 'revenue' => 0];
                }
                $productStats[$name]['purchases'] += $qty;
                $productStats[$name]['revenue'] += $itemRev;
                $orderProductNames[] = $name;
            }
        }

        // Bundle intelligence: Pairwise items in multi-item orders
        $uniqueOrderItems = array_values(array_unique($orderProductNames));
        if (count($uniqueOrderItems) >= 2) {
            sort($uniqueOrderItems);
            for ($i = 0; $i < count($uniqueOrderItems); $i++) {
                for ($j = $i + 1; $j < count($uniqueOrderItems); $j++) {
                    $pairKey = $uniqueOrderItems[$i] . ' + ' . $uniqueOrderItems[$j];
                    if (!isset($bundlePairs[$pairKey])) {
                        $bundlePairs[$pairKey] = [
                            'item1' => $uniqueOrderItems[$i],
                            'item2' => $uniqueOrderItems[$j],
                            'orders_count' => 0
                        ];
                    }
                    $bundlePairs[$pairKey]['orders_count']++;
                }
            }
        }
    }
}

// Calculate Drop-off & Conversion ratios
foreach ($productStats as $k => &$prod) {
    $prod['view_to_cart_rate'] = $prod['views'] > 0 ? round(($prod['carts'] / $prod['views']) * 100, 1) : 0;
    $prod['cart_to_purchase_rate'] = $prod['carts'] > 0 ? round(($prod['purchases'] / $prod['carts']) * 100, 1) : 0;
    
    // Status badges
    if ($prod['views'] >= 100 && $prod['view_to_cart_rate'] < 3.0) {
        $prod['badge'] = 'High Friction (Low Cart Rate)';
        $prod['badge_color'] = 'danger';
    } elseif ($prod['carts'] >= 20 && $prod['cart_to_purchase_rate'] > 40.0) {
        $prod['badge'] = 'High Converter';
        $prod['badge_color'] = 'success';
    } elseif ($prod['purchases'] >= 10) {
        $prod['badge'] = 'Best Seller';
        $prod['badge_color'] = 'info';
    } else {
        $prod['badge'] = 'Normal';
        $prod['badge_color'] = 'secondary';
    }
}
unset($prod);

// Sort Top Products by views
uasort($productStats, fn($a, $b) => $b['views'] <=> $a['views']);
$topViewed = array_slice($productStats, 0, 10, true);

// Sort Top Products by carts
$byCarts = $productStats;
uasort($byCarts, fn($a, $b) => $b['carts'] <=> $a['carts']);
$topCarted = array_slice($byCarts, 0, 10, true);

// Sort Top Products by revenue
$byRevenue = $productStats;
uasort($byRevenue, fn($a, $b) => $b['revenue'] <=> $a['revenue']);
$topRevenue = array_slice($byRevenue, 0, 10, true);

// Sort bundles by frequency
uasort($bundlePairs, fn($a, $b) => $b['orders_count'] <=> $a['orders_count']);
$topBundles = array_slice($bundlePairs, 0, 6, true);

$tEnd = microtime(true);

echo "Product & Bundle Benchmark:\n";
echo "Total events fetched: " . count($events) . " in " . round(($tFetch - $t0) * 1000, 2) . " ms\n";
echo "Total processing time: " . round(($tEnd - $tFetch) * 1000, 2) . " ms\n";
echo "Total Time: " . round(($tEnd - $t0) * 1000, 2) . " ms\n\n";

echo "Top 5 Viewed Products:\n";
foreach (array_slice($topViewed, 0, 5) as $p) {
    echo "  - {$p['name']}: {$p['views']} views, {$p['carts']} carts ({$p['view_to_cart_rate']}%), {$p['purchases']} sales, {$p['revenue']} SAR [{$p['badge']}]\n";
}

echo "\nTop 5 Bundles (Frequently Bought Together):\n";
foreach (array_slice($topBundles, 0, 5) as $b) {
    echo "  - {$b['item1']} + {$b['item2']}: {$b['orders_count']} orders\n";
}
