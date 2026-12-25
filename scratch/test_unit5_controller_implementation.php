<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$startDate = now()->subDays(30)->startOfDay()->toDateTimeString();
$endDate = now()->endOfDay()->toDateTimeString();

echo "Testing complete Unit 5 Controller logic...\n";
$t0 = microtime(true);

// 1. Total Sessions (Instant index lookup)
$totalSessions = DB::table('tracker_events')
    ->where('event_name', 'session_start')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->count();

// 2. Channel Traffic Sessions (Index hit: idx_event_utm_source in ~200ms)
$channelRows = DB::select("
    SELECT utm_source, COUNT(*) as cnt
    FROM tracker_events FORCE INDEX (idx_event_utm_source)
    WHERE event_name = 'session_start'
      AND created_at BETWEEN ? AND ?
      AND utm_source IS NOT NULL AND utm_source != ''
    GROUP BY utm_source
    ORDER BY cnt DESC
", [$startDate, $endDate]);

$channelTraffic = [];
$totalUtmSessions = 0;
foreach ($channelRows as $row) {
    $src = trim($row->utm_source);
    $cleanSource = match(strtolower($src)) {
        'google', 'adwords' => 'Google Ads / Search',
        'tiktok' => 'TikTok Ads',
        'fb', 'facebook' => 'Facebook Ads',
        'ig', 'instagram', 'igshopping' => 'Instagram Ads',
        'snapchat' => 'Snapchat Ads',
        'sms_recovery' => 'SMS Recovery Campaign',
        'email_recovery' => 'Email Recovery Campaign',
        'whatsapp' => 'WhatsApp Broadcast',
        'an' => 'In-App Ad Network',
        'chatgpt.com', 'chatgpt' => 'ChatGPT / AI Discovery',
        'bing' => 'Bing Search',
        default => ucfirst($src)
    };
    $channelTraffic[$cleanSource] = ($channelTraffic[$cleanSource] ?? 0) + intval($row->cnt);
    $totalUtmSessions += intval($row->cnt);
}

$directSessions = max(0, $totalSessions - $totalUtmSessions);
$channelTraffic['Direct / Organic'] = $directSessions;

// 3. Channel Cart Adds (Scans add_to_cart rows)
$cartRows = DB::table('tracker_events')
    ->where('event_name', 'add_to_cart')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->select('utm_source', DB::raw('COUNT(*) as carts'))
    ->groupBy('utm_source')
    ->get();

$channelCarts = [];
$totalCarts = 0;
foreach ($cartRows as $cr) {
    $src = trim($cr->utm_source ?? '');
    $cleanSource = empty($src) ? 'Direct / Organic' : match(strtolower($src)) {
        'google', 'adwords' => 'Google Ads / Search',
        'tiktok' => 'TikTok Ads',
        'fb', 'facebook' => 'Facebook Ads',
        'ig', 'instagram', 'igshopping' => 'Instagram Ads',
        'snapchat' => 'Snapchat Ads',
        'sms_recovery' => 'SMS Recovery Campaign',
        'email_recovery' => 'Email Recovery Campaign',
        'whatsapp' => 'WhatsApp Broadcast',
        'an' => 'In-App Ad Network',
        default => ucfirst($src)
    };
    $channelCarts[$cleanSource] = ($channelCarts[$cleanSource] ?? 0) + intval($cr->carts);
    $totalCarts += intval($cr->carts);
}

// 4. Completed Purchases (Scans purchase rows in ~15ms)
$purchases = DB::table('tracker_events')
    ->where('event_name', 'purchase')
    ->whereBetween('created_at', [$startDate, $endDate])
    ->select('utm_source', 'utm_medium', 'utm_campaign', 'revenue')
    ->get();

$channelSales = [];
$totalAttributedRev = 0;
$totalOrders = count($purchases);
$totalRevenue = 0;

foreach ($purchases as $p) {
    $src = trim($p->utm_source ?? '');
    $rev = floatval($p->revenue);
    $totalRevenue += $rev;

    $cleanSource = empty($src) ? 'Direct / Organic' : match(strtolower($src)) {
        'google', 'adwords' => 'Google Ads / Search',
        'tiktok' => 'TikTok Ads',
        'fb', 'facebook' => 'Facebook Ads',
        'ig', 'instagram', 'igshopping' => 'Instagram Ads',
        'snapchat' => 'Snapchat Ads',
        'sms_recovery' => 'SMS Recovery Campaign',
        'email_recovery' => 'Email Recovery Campaign',
        'whatsapp' => 'WhatsApp Broadcast',
        'an' => 'In-App Ad Network',
        default => ucfirst($src)
    };

    if (!isset($channelSales[$cleanSource])) {
        $channelSales[$cleanSource] = ['orders' => 0, 'revenue' => 0];
    }
    $channelSales[$cleanSource]['orders']++;
    $channelSales[$cleanSource]['revenue'] += $rev;
    if ($cleanSource !== 'Direct / Organic') {
        $totalAttributedRev += $rev;
    }
}

// 5. Build Aggregated Attribution List
$allChannels = array_unique(array_merge(array_keys($channelTraffic), array_keys($channelSales)));
$campaignMatrix = [];

foreach ($allChannels as $chName) {
    $sessions = $channelTraffic[$chName] ?? 0;
    $carts = $channelCarts[$chName] ?? 0;
    $orders = $channelSales[$chName]['orders'] ?? 0;
    $rev = $channelSales[$chName]['revenue'] ?? 0;

    $trafficPct = $totalSessions > 0 ? round(($sessions / $totalSessions) * 100, 1) : 0;
    $cvr = $sessions > 0 ? round(($orders / $sessions) * 100, 2) : ($orders > 0 ? 100.0 : 0);
    $cartRate = $sessions > 0 ? round(($carts / $sessions) * 100, 1) : 0;

    $icon = match($chName) {
        'Google Ads / Search' => 'fab fa-google text-danger',
        'TikTok Ads' => 'fab fa-tiktok text-light',
        'Facebook Ads' => 'fab fa-facebook text-primary',
        'Instagram Ads' => 'fab fa-instagram text-pink',
        'Snapchat Ads' => 'fab fa-snapchat text-warning',
        'SMS Recovery Campaign' => 'fa fa-sms text-success',
        'Email Recovery Campaign' => 'fa fa-envelope text-info',
        'WhatsApp Broadcast' => 'fab fa-whatsapp text-success',
        'Direct / Organic' => 'fa fa-compass text-info',
        default => 'fa fa-bullhorn text-secondary'
    };

    $badge = 'Active';
    $badgeColor = 'secondary';
    if ($rev >= 10000 || $orders >= 30) {
        $badge = 'Top Performer';
        $badgeColor = 'success';
    } elseif ($cvr >= 0.8 && $orders >= 5) {
        $badge = 'High Converter';
        $badgeColor = 'info';
    } elseif (str_contains(strtolower($chName), 'recovery')) {
        $badge = 'Recovery Flow';
        $badgeColor = 'warning';
    } elseif ($sessions >= 5000 && $orders === 0) {
        $badge = 'High Traffic / Low CVR';
        $badgeColor = 'danger';
    }

    $campaignMatrix[] = [
        'name' => $chName,
        'sessions' => $sessions,
        'sessions_formatted' => number_format($sessions),
        'traffic_percentage' => $trafficPct,
        'carts' => $carts,
        'carts_formatted' => number_format($carts),
        'cart_rate' => $cartRate,
        'orders' => $orders,
        'orders_formatted' => number_format($orders),
        'revenue' => $rev,
        'revenue_formatted' => number_format($rev, 2) . ' SAR',
        'conversion_rate' => $cvr,
        'icon' => $icon,
        'badge' => $badge,
        'badge_color' => $badgeColor
    ];
}

// Sort by revenue descending, then orders, then sessions
usort($campaignMatrix, function($a, $b) {
    if ($b['revenue'] != $a['revenue']) return $b['revenue'] <=> $a['revenue'];
    if ($b['orders'] != $a['orders']) return $b['orders'] <=> $a['orders'];
    return $b['sessions'] <=> $a['sessions'];
});

$t1 = microtime(true);
echo "Matrix generated in " . round(($t1 - $t0) * 1000, 2) . " ms. Found " . count($campaignMatrix) . " channels.\n";
foreach (array_slice($campaignMatrix, 0, 8) as $m) {
    echo "  - [{$m['name']}]: {$m['sessions_formatted']} sess ({$m['traffic_percentage']}%) | {$m['orders']} orders | {$m['revenue_formatted']} | CVR: {$m['conversion_rate']}%\n";
}
