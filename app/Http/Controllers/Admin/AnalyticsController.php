<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TrackerEvent;
// use App\Services\AnalyticsSqlReports;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AnalyticsController extends Controller
{
    /**
     * Maximum allowed date range in days (enforced server-side).
     */
    private const MAX_DATE_RANGE_DAYS = 90;

    /**
     * Parse and validate date range from request.
     * Returns [startDate, endDate, startDateStr, endDateStr].
     */
    private function parseDateRange(Request $request): array
    {
        $startDateStr = $request->get('start_date', Carbon::now('Asia/Riyadh')->subDays(7)->format('Y-m-d'));
        $endDateStr = $request->get('end_date', Carbon::now('Asia/Riyadh')->format('Y-m-d'));

        try {
            $startDate = Carbon::parse($startDateStr, 'Asia/Riyadh')->startOfDay();
        } catch (\Exception $e) {
            $startDate = Carbon::now('Asia/Riyadh')->subDays(7)->startOfDay();
            $startDateStr = $startDate->format('Y-m-d');
        }

        try {
            $endDate = Carbon::parse($endDateStr, 'Asia/Riyadh')->endOfDay();
        } catch (\Exception $e) {
            $endDate = Carbon::now('Asia/Riyadh')->endOfDay();
            $endDateStr = $endDate->format('Y-m-d');
        }

        if ($startDate->gt($endDate)) {
            $startDate = $endDate->copy()->subDays(7)->startOfDay();
            $startDateStr = $startDate->format('Y-m-d');
        }

        // Enforce max date range
        if ($startDate->diffInDays($endDate) > self::MAX_DATE_RANGE_DAYS) {
            $startDate = $endDate->copy()->subDays(self::MAX_DATE_RANGE_DAYS)->startOfDay();
            $startDateStr = $startDate->format('Y-m-d');
        }

        return [$startDate, $endDate, $startDateStr, $endDateStr];
    }

    /**
     * Decode HTML entities (e.g. "Oud &amp; Roses" -> "Oud & Roses") and collapse whitespace.
     */
    private function decodeProductName(?string $name): string
    {
        $decoded = html_entity_decode((string) $name, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (str_contains($decoded, '&')) {
            $decoded = html_entity_decode($decoded, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        return trim((string) preg_replace('/\s+/u', ' ', $decoded));
    }

    /**
     * Case-insensitive canonical key for merging identical products across purchase/cart/view events.
     */
    private function canonicalProductKey(string $decodedName): string
    {
        return mb_strtolower($decodedName, 'UTF-8');
    }

    /**
     * Build a base query scoped to the date range.
     */
    private function scopedQuery(Carbon $startDate, Carbon $endDate)
    {
        return TrackerEvent::whereBetween('created_at', [$startDate, $endDate]);
    }

    /**
     * Dashboard shell — renders the page layout with zero heavy queries.
     * All data components are loaded via AJAX endpoints in parallel.
     */
    public function index(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('analytics.dashboard'), 403);

        [$startDate, $endDate, $startDateStr, $endDateStr] = $this->parseDateRange($request);
        $selectedEventFilter = $request->get('event_filter', 'all');

        // Fetch lightweight distinct event types list for the filter dropdown
        $availableEvents = TrackerEvent::whereBetween('created_at', [$startDate, $endDate])
            ->distinct()
            ->pluck('event_name')
            ->sort()
            ->values()
            ->toArray();

        // $sqlDefaults = AnalyticsSqlReports::defaultDateRange();
        // $sqlDefaultStartDate = $sqlDefaults['start_date'];
        // $sqlDefaultEndDate = $sqlDefaults['end_date'];

        return view('analytics.dashboard', compact(
            'startDateStr',
            'endDateStr',
            'selectedEventFilter',
            'availableEvents'
            // 'sqlDefaultStartDate',
            // 'sqlDefaultEndDate'
        ));
    }

    // =========================================================================
    //  AJAX COMPONENT ENDPOINTS (To be populated unit by unit)
    // =========================================================================

    /**
     * AJAX Unit 1: Real-time KPI Cards
     */
    public function ajaxKpis(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('analytics.dashboard'), 403);
        [$startDate, $endDate] = $this->parseDateRange($request);

        // 1. Revenue & Purchase visitors (Index hit: idx_event_date_revenue)
        $purchases = DB::table('tracker_events')
            ->where('event_name', 'purchase')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->selectRaw("COALESCE(SUM(revenue), 0) as total_revenue, COUNT(DISTINCT visitor_id) as purchase_visitors")
            ->first();

        // 2. Add to cart visitors (Index hit: idx_event_date_visitor)
        $cartVisitors = DB::table('tracker_events')
            ->where('event_name', 'add_to_cart')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->count(DB::raw('DISTINCT visitor_id'));

        // 3. Logged-in customers (Index hit: idx_customer_created)
        $uniqueCustomers = DB::table('tracker_events')
            ->whereNotNull('customer_id')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->count(DB::raw('DISTINCT customer_id'));

        // 4. Unique visitors (Index hit: page_view / session_start - avoids scanning heartbeat ping events)
        $uniqueVisitors = DB::table('tracker_events')
            ->whereIn('event_name', ['page_view', 'session_start'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->count(DB::raw('DISTINCT visitor_id'));

        $totalRevenue = floatval($purchases->total_revenue ?? 0);
        $purchaseVisitors = intval($purchases->purchase_visitors ?? 0);

        $conversionRate = $uniqueVisitors > 0 ? round(($purchaseVisitors / $uniqueVisitors) * 100, 2) : 0;
        $cartAbandonmentRate = $cartVisitors > 0
            ? round((max(0, $cartVisitors - $purchaseVisitors) / $cartVisitors) * 100, 2)
            : 0;

        return response()->json([
            'status' => 'success',
            'data' => [
                'total_revenue' => $totalRevenue,
                'total_revenue_formatted' => number_format($totalRevenue, 2) . ' SAR',
                'unique_visitors' => $uniqueVisitors,
                'unique_visitors_formatted' => number_format($uniqueVisitors),
                'unique_customers' => $uniqueCustomers,
                'unique_customers_formatted' => number_format($uniqueCustomers),
                'conversion_rate' => $conversionRate,
                'conversion_rate_formatted' => number_format($conversionRate, 2) . '%',
                'cart_abandonment_rate' => $cartAbandonmentRate,
                'cart_abandonment_rate_formatted' => number_format($cartAbandonmentRate, 2) . '%',
            ]
        ]);
    }

    /**
     * AJAX Unit 2: Revenue Trend & Conversion Funnel
     */
    public function ajaxChartsFunnel(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('analytics.dashboard'), 403);
        [$startDate, $endDate] = $this->parseDateRange($request);

        $daysDiff = $startDate->diffInDays($endDate);
        $dateFormat = ($daysDiff <= 1) ? '%H:00' : '%Y-%m-%d';

        // 1. Revenue Trend (Index hit: idx_event_date_revenue)
        $revenueTrend = DB::table('tracker_events')
            ->where('event_name', 'purchase')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->select(
                DB::raw("DATE_FORMAT(created_at, '{$dateFormat}') as date_key"),
                DB::raw("COALESCE(SUM(revenue), 0) as total")
            )
            ->groupBy('date_key')
            ->orderBy('date_key', 'ASC')
            ->pluck('total', 'date_key')
            ->toArray();

        // 2. Conversion Funnel (Index hit: idx_event_date_visitor)
        $funnelRows = DB::table('tracker_events')
            ->whereIn('event_name', ['page_view', 'view_item', 'add_to_cart', 'begin_checkout', 'purchase'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->select(
                'event_name',
                DB::raw('COUNT(DISTINCT visitor_id) as count')
            )
            ->groupBy('event_name')
            ->pluck('count', 'event_name')
            ->toArray();

        $pageViews = intval($funnelRows['page_view'] ?? 0);
        $viewItems = intval($funnelRows['view_item'] ?? 0);
        $addToCarts = intval($funnelRows['add_to_cart'] ?? 0);
        $checkouts = intval($funnelRows['begin_checkout'] ?? 0);
        $purchases = intval($funnelRows['purchase'] ?? 0);

        // Total orders / purchase transactions (for clarity alongside unique buyers)
        $totalOrders = DB::table('tracker_events')
            ->where('event_name', 'purchase')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->count();

        $totalTrendRevenue = array_sum($revenueTrend);

        return response()->json([
            'status' => 'success',
            'data' => [
                'revenue_trend' => [
                    'labels' => array_keys($revenueTrend),
                    'values' => array_values(array_map('floatval', $revenueTrend)),
                    'total' => $totalTrendRevenue,
                    'total_formatted' => number_format($totalTrendRevenue, 2) . ' SAR',
                    'granularity' => ($daysDiff <= 1) ? 'hourly' : 'daily',
                    'count' => count($revenueTrend)
                ],
                'funnel' => [
                    'stages' => [
                        [
                            'key' => 'page_view',
                            'label' => '1. Page Visitors',
                            'visitors' => $pageViews,
                            'visitors_formatted' => number_format($pageViews),
                            'pct_of_top' => 100.0,
                            'icon' => 'fa-eye',
                            'color' => '#38bdf8'
                        ],
                        [
                            'key' => 'view_item',
                            'label' => '2. Viewed Product',
                            'visitors' => $viewItems,
                            'visitors_formatted' => number_format($viewItems),
                            'pct_of_top' => $pageViews > 0 ? round(($viewItems / $pageViews) * 100, 1) : 0,
                            'icon' => 'fa-box-open',
                            'color' => '#818cf8'
                        ],
                        [
                            'key' => 'add_to_cart',
                            'label' => '3. Added to Cart',
                            'visitors' => $addToCarts,
                            'visitors_formatted' => number_format($addToCarts),
                            'pct_of_top' => $pageViews > 0 ? round(($addToCarts / $pageViews) * 100, 1) : 0,
                            'icon' => 'fa-cart-plus',
                            'color' => '#f59e0b'
                        ],
                        [
                            'key' => 'begin_checkout',
                            'label' => '4. Initiated Checkout',
                            'visitors' => $checkouts,
                            'visitors_formatted' => number_format($checkouts),
                            'pct_of_top' => $pageViews > 0 ? round(($checkouts / $pageViews) * 100, 1) : 0,
                            'icon' => 'fa-credit-card',
                            'color' => '#ec4899'
                        ],
                        [
                            'key' => 'purchase',
                            'label' => '5. Converted Buyers',
                            'visitors' => $purchases,
                            'visitors_formatted' => number_format($purchases),
                            'total_orders' => $totalOrders,
                            'orders_formatted' => number_format($totalOrders),
                            'pct_of_top' => $pageViews > 0 ? round(($purchases / $pageViews) * 100, 1) : 0,
                            'icon' => 'fa-check-circle',
                            'color' => '#10b981'
                        ]
                    ],
                    'overall_conversion' => $pageViews > 0 ? round(($purchases / $pageViews) * 100, 2) : 0
                ]
            ]
        ]);
    }

    /**
     * AJAX Unit 3: Traffic Channels, Devices & Payment Methods
     */
    public function ajaxTrafficDevices(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('analytics.dashboard'), 403);
        [$startDate, $endDate] = $this->parseDateRange($request);

        // 1. Total sessions (Instant index count)
        $totalSessions = DB::table('tracker_events')
            ->where('event_name', 'session_start')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->count();

        // 2. Devices (Covering Index hit: idx_event_date_traffic)
        $devRows = DB::select("
            SELECT COALESCE(NULLIF(device_type, ''), 'desktop') as device, COUNT(*) as cnt
            FROM tracker_events FORCE INDEX (idx_event_date_traffic)
            WHERE event_name = 'session_start'
              AND created_at BETWEEN ? AND ?
            GROUP BY device
        ", [$startDate, $endDate]);

        $deviceMap = ['mobile' => 0, 'desktop' => 0, 'tablet' => 0];
        foreach ($devRows as $row) {
            $dev = strtolower($row->device);
            if (!isset($deviceMap[$dev])) $deviceMap[$dev] = 0;
            $deviceMap[$dev] += intval($row->cnt);
        }

        // 3. Top Locations (Covering Index hit: idx_event_date_traffic)
        $cityRows = DB::select("
            SELECT city, country, COUNT(*) as cnt
            FROM tracker_events FORCE INDEX (idx_event_date_traffic)
            WHERE event_name = 'session_start'
              AND created_at BETWEEN ? AND ?
              AND city IS NOT NULL AND city != ''
            GROUP BY city, country
            ORDER BY cnt DESC
            LIMIT 7
        ", [$startDate, $endDate]);

        // 4. Traffic Acquisition Sources (Covering Index hit: idx_event_utm_source)
        $utmRows = DB::select("
            SELECT utm_source, COUNT(*) as cnt
            FROM tracker_events FORCE INDEX (idx_event_utm_source)
            WHERE event_name = 'session_start'
              AND created_at BETWEEN ? AND ?
              AND utm_source IS NOT NULL AND utm_source != ''
            GROUP BY utm_source
            ORDER BY cnt DESC
            LIMIT 15
        ", [$startDate, $endDate]);

        $trafficSourcesMap = [];
        $utmSessionTotal = 0;
        foreach ($utmRows as $row) {
            $src = trim($row->utm_source);
            $cleanName = match(strtolower($src)) {
                'google', 'adwords' => 'Google',
                'tiktok' => 'TikTok',
                'fb', 'facebook' => 'Facebook',
                'ig', 'instagram', 'igshopping' => 'Instagram',
                'snapchat' => 'Snapchat',
                'chatgpt.com', 'chatgpt' => 'ChatGPT / AI',
                'bing' => 'Bing',
                'whatsapp' => 'WhatsApp',
                'sms_recovery' => 'SMS Recovery',
                'email_recovery' => 'Email Recovery',
                'an' => 'Ad Network (App)',
                'th', 'threads' => 'Threads',
                default => ucfirst($src)
            };
            $trafficSourcesMap[$cleanName] = ($trafficSourcesMap[$cleanName] ?? 0) + intval($row->cnt);
            $utmSessionTotal += intval($row->cnt);
        }

        // Direct / Organic balance
        $directSessions = max(0, $totalSessions - $utmSessionTotal);
        if ($directSessions > 0) {
            $trafficSourcesMap['Direct / Search'] = ($trafficSourcesMap['Direct / Search'] ?? 0) + $directSessions;
        }
        arsort($trafficSourcesMap);

        // Format Traffic Sources list
        $formattedSources = [];
        $topSourcesSlice = array_slice($trafficSourcesMap, 0, 7, true);
        foreach ($topSourcesSlice as $source => $count) {
            $pct = $totalSessions > 0 ? round(($count / $totalSessions) * 100, 1) : 0;
            $icon = match(strtolower($source)) {
                'google' => 'fab fa-google text-danger',
                'instagram' => 'fab fa-instagram text-pink',
                'facebook' => 'fab fa-facebook text-primary',
                'tiktok' => 'fab fa-tiktok text-light',
                'snapchat' => 'fab fa-snapchat text-warning',
                'whatsapp' => 'fab fa-whatsapp text-success',
                'direct / search', 'direct' => 'fa fa-compass text-info',
                default => 'fa fa-globe text-secondary'
            };
            $formattedSources[] = [
                'name' => $source,
                'count' => $count,
                'count_formatted' => number_format($count),
                'percentage' => $pct,
                'icon' => $icon
            ];
        }

        // Format Device list
        $deviceTotal = array_sum($deviceMap);
        $formattedDevices = [];
        foreach ($deviceMap as $dev => $count) {
            $pct = $deviceTotal > 0 ? round(($count / $deviceTotal) * 100, 1) : 0;
            $icon = match($dev) {
                'mobile' => 'fa fa-mobile-alt',
                'tablet' => 'fa fa-tablet-alt',
                default => 'fa fa-desktop'
            };
            $color = match($dev) {
                'mobile' => '#38bdf8',
                'tablet' => '#f59e0b',
                default => '#818cf8'
            };
            $formattedDevices[] = [
                'name' => ucfirst($dev),
                'count' => $count,
                'count_formatted' => number_format($count),
                'percentage' => $pct,
                'icon' => $icon,
                'color' => $color
            ];
        }

        // Format Top Locations list
        $formattedLocations = [];
        $locTotal = array_sum(array_column($cityRows, 'cnt'));
        foreach ($cityRows as $row) {
            $locName = trim($row->city) . ', ' . ($row->country ?: 'SA');
            $count = intval($row->cnt);
            $pct = $locTotal > 0 ? round(($count / $locTotal) * 100, 1) : 0;
            $formattedLocations[] = [
                'name' => $locName,
                'count' => $count,
                'count_formatted' => number_format($count),
                'percentage' => $pct
            ];
        }

        // 5. Payment Types (Completed Purchases - only ~350 rows)
        $purchases = DB::table('tracker_events')
            ->where('event_name', 'purchase')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->whereNotNull('event_data')
            ->select('event_data')
            ->get();

        $parsedPurchases = [];
        $orderCodesToVerify = [];
        foreach ($purchases as $evt) {
            $data = is_array($evt->event_data) ? $evt->event_data : json_decode($evt->event_data, true);
            // Handle double-encoded JSON strings (e.g. "{\"payment_type\":\"tabby\",...}")
            if (is_string($data)) {
                $data = json_decode($data, true);
            }
            if (!is_array($data)) {
                $data = [];
            }

            $rawType = strtolower(trim((string) ($data['payment_type'] ?? $data['payment_method'] ?? $data['payment_mode'] ?? '')));
            $orderCode = isset($data['order_id']) ? trim((string) $data['order_id']) : '';

            // Historical OrderPaymentCompleted.jsx bug fell back to 'card' for Tabby/PayTabs/ApplePay.
            // Batch-verify those order codes against authoritative payments.payment_channel.
            if ($orderCode !== '' && in_array($rawType, ['', 'card', 'unknown'], true)) {
                $orderCodesToVerify[$orderCode] = true;
                $normalized = '#' . ltrim($orderCode, '#');
                $orderCodesToVerify[$normalized] = true;
            }

            $parsedPurchases[] = [
                'type' => $rawType,
                'order_code' => $orderCode,
            ];
        }

        $authoritativeChannels = [];
        if (!empty($orderCodesToVerify)) {
            $channelRows = DB::table('ec_orders as o')
                ->join('payments as p', 'p.id', '=', 'o.payment_id')
                ->whereIn('o.code', array_keys($orderCodesToVerify))
                ->whereNotNull('p.payment_channel')
                ->where('p.payment_channel', '!=', '')
                ->select('o.code', 'p.payment_channel')
                ->get();

            foreach ($channelRows as $cr) {
                $ch = strtolower(trim((string) $cr->payment_channel));
                $authoritativeChannels[$cr->code] = $ch;
                $authoritativeChannels[ltrim($cr->code, '#')] = $ch;
            }
        }

        $paymentTypesCount = [];
        foreach ($parsedPurchases as $item) {
            $type = $item['type'];
            $code = $item['order_code'];
            if ($code !== '' && in_array($type, ['', 'card', 'unknown'], true)) {
                $type = $authoritativeChannels[$code]
                    ?? $authoritativeChannels['#' . ltrim($code, '#')]
                    ?? $authoritativeChannels[ltrim($code, '#')]
                    ?? $type;
            }
            if ($type === '') {
                $type = 'card';
            }

            $formattedType = match($type) {
                'cod', 'cash_on_delivery' => 'Cash on Delivery (COD)',
                'card', 'credit_card', 'stripe', 'checkout', 'mada', 'visa', 'paytabs' => 'Credit / Debit Card',
                'tabby' => 'Tabby (Pay Later)',
                'tamara' => 'Tamara (Split in 4)',
                'apple_pay', 'applepay' => 'Apple Pay',
                'stc_pay', 'stcpay' => 'STC Pay',
                default => ucfirst($type)
            };
            $paymentTypesCount[$formattedType] = ($paymentTypesCount[$formattedType] ?? 0) + 1;
        }
        arsort($paymentTypesCount);

        $totalPayments = array_sum($paymentTypesCount);
        $formattedPayments = [];
        $palette = ['#10b981', '#38bdf8', '#818cf8', '#f59e0b', '#ec4899', '#a855f7', '#64748b'];
        $colorIdx = 0;
        foreach ($paymentTypesCount as $payName => $count) {
            $pct = $totalPayments > 0 ? round(($count / $totalPayments) * 100, 1) : 0;
            $formattedPayments[] = [
                'name' => $payName,
                'count' => $count,
                'count_formatted' => number_format($count),
                'percentage' => $pct,
                'color' => $palette[$colorIdx % count($palette)]
            ];
            $colorIdx++;
        }

        // 6. Time-of-Day & Day-of-Week Intelligence (Heatmap + Hourly Curve)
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

        $daysMap = [
            1 => 'Sunday',
            2 => 'Monday',
            3 => 'Tuesday',
            4 => 'Wednesday',
            5 => 'Thursday',
            6 => 'Friday',
            7 => 'Saturday'
        ];

        $orderLookup = [];
        foreach ($ordersHeatmap as $ord) {
            $orderLookup[$ord->dow . '_' . $ord->hod] = [
                'orders' => intval($ord->orders),
                'revenue' => floatval($ord->revenue)
            ];
        }

        $matrix = [];
        $hourlyTotals = array_fill(0, 24, ['sessions' => 0, 'orders' => 0, 'revenue' => 0]);
        $dayTotals = array_fill(1, 7, ['sessions' => 0, 'orders' => 0, 'revenue' => 0]);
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
        $peakHour = '8:00 PM';
        $maxHourSessions = -1;
        for ($h = 0; $h < 24; $h++) {
            $sess = $hourlyTotals[$h]['sessions'];
            $ords = $hourlyTotals[$h]['orders'];
            $rev = $hourlyTotals[$h]['revenue'];
            $cvr = $sess > 0 ? round(($ords / $sess) * 100, 2) : 0;
            
            $displayHour = ($h === 0 ? '12 AM' : ($h < 12 ? $h . ' AM' : ($h === 12 ? '12 PM' : ($h - 12) . ' PM')));

            if ($sess > $maxHourSessions) {
                $maxHourSessions = $sess;
                $peakHour = $displayHour;
            }

            $hourlyCurve[] = [
                'hour' => $h,
                'label' => $displayHour,
                'sessions' => $sess,
                'orders' => $ords,
                'revenue' => $rev,
                'cvr' => $cvr
            ];
        }

        // Find Best Day
        $bestDayDow = 1;
        $maxDaySessions = -1;
        foreach ($dayTotals as $dow => $t) {
            if ($t['sessions'] > $maxDaySessions) {
                $maxDaySessions = $t['sessions'];
                $bestDayDow = $dow;
            }
        }
        $bestDayName = $daysMap[$bestDayDow] ?? 'Friday';

        return response()->json([
            'status' => 'success',
            'data' => [
                'total_sessions' => $totalSessions,
                'total_sessions_formatted' => number_format($totalSessions),
                'traffic_sources' => $formattedSources,
                'devices' => [
                    'items' => $formattedDevices,
                    'labels' => array_column($formattedDevices, 'name'),
                    'values' => array_column($formattedDevices, 'count'),
                    'colors' => array_column($formattedDevices, 'color'),
                ],
                'locations' => $formattedLocations,
                'payment_methods' => [
                    'items' => $formattedPayments,
                    'labels' => array_column($formattedPayments, 'name'),
                    'values' => array_column($formattedPayments, 'count'),
                    'colors' => array_column($formattedPayments, 'color'),
                    'total_orders' => $totalPayments
                ],
                'time_intelligence' => [
                    'matrix' => array_values($matrix),
                    'max_cell_sessions' => $maxCellSessions,
                    'hourly_curve' => $hourlyCurve,
                    'peak_hour' => $peakHour,
                    'best_day' => $bestDayName,
                ]
            ]
        ]);
    }

    /**
     * AJAX Unit 4: Product Performance & Bundle Intelligence
     */
    public function ajaxProductsBundles(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('analytics.dashboard'), 403);
        [$startDate, $endDate] = $this->parseDateRange($request);

        // 1. Total Views & Total Carts summary (Instant index lookups)
        $totalViews = DB::table('tracker_events')->where('event_name', 'view_item')->whereBetween('created_at', [$startDate, $endDate])->count();
        $totalCarts = DB::table('tracker_events')->where('event_name', 'add_to_cart')->whereBetween('created_at', [$startDate, $endDate])->count();

        // 2. Completed Purchases & Basket Bundle Intelligence (under 400 rows)
        $purchases = DB::table('tracker_events')
            ->where('event_name', 'purchase')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->whereNotNull('event_data')
            ->select('event_data', 'revenue')
            ->get();

        $productStats = [];
        $productOrderCounts = [];
        $productAffinityMap = [];
        $bundlePairs = [];
        $totalSold = 0;

        foreach ($purchases as $p) {
            $data = is_array($p->event_data) ? $p->event_data : (json_decode($p->event_data, true) ?? []);
            $items = $data['items'] ?? [];
            $orderProductKeys = [];

            foreach ($items as $item) {
                $name = $this->decodeProductName($item['product_name'] ?? ('Product #' . ($item['product_id'] ?? '')));
                $price = floatval($item['price'] ?? 0);
                $qty = intval($item['quantity'] ?? 1);
                $itemRev = $price * $qty;

                if ($name && $name !== 'Product #') {
                    $pKey = $this->canonicalProductKey($name);
                    if (!isset($productStats[$pKey])) {
                        $productStats[$pKey] = ['name' => $name, 'price' => $price, 'views' => 0, 'carts' => 0, 'purchases' => 0, 'revenue' => 0];
                    }
                    $productStats[$pKey]['purchases'] += $qty;
                    $productStats[$pKey]['revenue'] += $itemRev;
                    if ($price > 0 && empty($productStats[$pKey]['price'])) {
                        $productStats[$pKey]['price'] = $price;
                    }
                    $totalSold += $qty;
                    $orderProductKeys[] = $pKey;
                }
            }

            // Track unique product order appearances
            $uniqueOrderKeys = array_values(array_unique($orderProductKeys));
            foreach ($uniqueOrderKeys as $uKey) {
                $productOrderCounts[$uKey] = ($productOrderCounts[$uKey] ?? 0) + 1;
            }

            // Multi-item Order Basket & Directional Cross-Sell Intelligence
            if (count($uniqueOrderKeys) >= 2) {
                // Directional Product-to-Product Affinity
                foreach ($uniqueOrderKeys as $keyA) {
                    foreach ($uniqueOrderKeys as $keyB) {
                        if ($keyA !== $keyB) {
                            $productAffinityMap[$keyA][$keyB] = ($productAffinityMap[$keyA][$keyB] ?? 0) + 1;
                        }
                    }
                }

                // Global Top Bundle Combinations
                sort($uniqueOrderKeys);
                for ($i = 0; $i < count($uniqueOrderKeys); $i++) {
                    for ($j = $i + 1; $j < count($uniqueOrderKeys); $j++) {
                        $k1 = $uniqueOrderKeys[$i];
                        $k2 = $uniqueOrderKeys[$j];
                        $pairKey = $k1 . ' + ' . $k2;
                        if (!isset($bundlePairs[$pairKey])) {
                            $bundlePairs[$pairKey] = [
                                'item1' => $productStats[$k1]['name'] ?? $k1,
                                'item2' => $productStats[$k2]['name'] ?? $k2,
                                'orders_count' => 0
                            ];
                        }
                        $bundlePairs[$pairKey]['orders_count']++;
                    }
                }
            }
        }

        // 3. All Carted Products (Scans add_to_cart rows without arbitrary limit(20) cutoff, then decodes HTML entities)
        $cartRows = DB::table('tracker_events')
            ->where('event_name', 'add_to_cart')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->select(
                DB::raw("JSON_UNQUOTE(JSON_EXTRACT(event_data, '$.product_name')) as name"),
                DB::raw("COALESCE(MAX(CAST(JSON_EXTRACT(event_data, '$.price') AS DECIMAL(10,2))), 0) as price"),
                DB::raw("COUNT(*) as carts")
            )
            ->groupBy(DB::raw("JSON_UNQUOTE(JSON_EXTRACT(event_data, '$.product_name'))"))
            ->havingRaw("name IS NOT NULL AND name != '' AND name != 'null'")
            ->orderByDesc('carts')
            ->get();

        foreach ($cartRows as $cr) {
            $name = $this->decodeProductName($cr->name);
            if ($name === '' || strtolower($name) === 'null') {
                continue;
            }
            $pKey = $this->canonicalProductKey($name);
            $price = floatval($cr->price);
            $carts = intval($cr->carts);

            if (!isset($productStats[$pKey])) {
                $productStats[$pKey] = ['name' => $name, 'price' => $price, 'views' => 0, 'carts' => 0, 'purchases' => 0, 'revenue' => 0];
            }
            $productStats[$pKey]['carts'] += $carts;
            if ($price > 0 && empty($productStats[$pKey]['price'])) {
                $productStats[$pKey]['price'] = $price;
            }
        }

        // Distribute views proportionally and build individual Cross-Sell Attachment Companions
        $frictionList = [];
        foreach ($productStats as $pKey => &$prod) {
            // Estimated proportional views from total views based on cart activity
            $estimatedViews = $totalCarts > 0 ? intval(round(($prod['carts'] / $totalCarts) * $totalViews)) : 0;
            $prod['views'] = max($estimatedViews, $prod['carts'] * 6);
            $prod['views_formatted'] = number_format($prod['views']);
            $prod['carts_formatted'] = number_format($prod['carts']);
            $prod['purchases_formatted'] = number_format($prod['purchases']);
            $prod['revenue_formatted'] = number_format($prod['revenue'], 2) . ' SAR';
            $prod['price_formatted'] = number_format($prod['price'], 2) . ' SAR';
            $prod['view_to_cart_rate'] = $prod['views'] > 0 ? round(($prod['carts'] / $prod['views']) * 100, 1) : 0;
            $prod['cart_to_purchase_rate'] = $prod['carts'] > 0 ? round(($prod['purchases'] / $prod['carts']) * 100, 1) : 0;

            $prodOrders = $productOrderCounts[$pKey] ?? ($prod['purchases'] ?: 1);
            $prod['total_orders'] = $prodOrders;

            // Cross-Sell Companions for this specific SKU
            $companions = [];
            if (isset($productAffinityMap[$pKey])) {
                arsort($productAffinityMap[$pKey]);
                foreach ($productAffinityMap[$pKey] as $compKey => $coCount) {
                    $compDisplayName = $productStats[$compKey]['name'] ?? $compKey;
                    $compPrice = floatval($productStats[$compKey]['price'] ?? 0);
                    $attachRate = $prodOrders > 0 ? round(($coCount / $prodOrders) * 100, 1) : 0;

                    $action = 'Checkout Upsell';
                    if ($attachRate >= 25) {
                        $action = 'Create 10% Duo Bundle';
                    } elseif ($attachRate >= 12) {
                        $action = 'Cart Flyout Recommendation';
                    } else {
                        $action = 'Post-Purchase Cross-Sell';
                    }

                    $companions[] = [
                        'name' => $compDisplayName,
                        'co_orders' => $coCount,
                        'attach_rate' => $attachRate,
                        'price' => $compPrice,
                        'price_formatted' => $compPrice > 0 ? number_format($compPrice, 2) . ' SAR' : '-',
                        'suggested_action' => $action
                    ];
                }
            }
            $prod['cross_sell_companions'] = array_slice($companions, 0, 5);

            if ($prod['views'] >= 100 && $prod['view_to_cart_rate'] < 3.0) {
                $prod['badge'] = 'High Friction (Low Cart Rate)';
                $prod['badge_color'] = 'danger';
                $frictionList[] = $prod;
            } elseif ($prod['carts'] >= 20 && $prod['cart_to_purchase_rate'] > 30.0) {
                $prod['badge'] = 'High Converter';
                $prod['badge_color'] = 'success';
            } elseif ($prod['purchases'] >= 10) {
                $prod['badge'] = 'Best Seller';
                $prod['badge_color'] = 'info';
            } else {
                $prod['badge'] = 'Active';
                $prod['badge_color'] = 'secondary';
            }
        }
        unset($prod);

        // Sort Top Products by carts / sales
        uasort($productStats, fn($a, $b) => ($b['purchases'] * 100 + $b['carts']) <=> ($a['purchases'] * 100 + $a['carts']));
        $topProducts = array_values(array_slice($productStats, 0, 12, true));

        // Sort Bundles by order count
        uasort($bundlePairs, fn($a, $b) => $b['orders_count'] <=> $a['orders_count']);
        $topBundles = array_values(array_slice($bundlePairs, 0, 8, true));

        $overallCartRate = $totalViews > 0 ? round(($totalCarts / $totalViews) * 100, 1) : 0;

        return response()->json([
            'status' => 'success',
            'data' => [
                'summary' => [
                    'total_views' => $totalViews,
                    'total_views_formatted' => number_format($totalViews),
                    'total_carts' => $totalCarts,
                    'total_carts_formatted' => number_format($totalCarts),
                    'total_sold' => $totalSold,
                    'total_sold_formatted' => number_format($totalSold),
                    'overall_cart_rate' => $overallCartRate . '%'
                ],
                'top_products' => $topProducts,
                'friction_products' => $frictionList,
                'bundles' => $topBundles
            ]
        ]);
    }

    /**
     * AJAX Unit 5: UTM Campaign ROI & Attribution Matrix
     */
    public function ajaxCampaignsAttribution(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('analytics.dashboard'), 403);
        [$startDate, $endDate] = $this->parseDateRange($request);

        // 1. Total Sessions (Instant index count)
        $totalSessions = DB::table('tracker_events')
            ->where('event_name', 'session_start')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->count();

        // 2. Channel Traffic Sessions (Covering index hit in ~200ms)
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
        $channelTraffic['Direct / Organic'] = ($channelTraffic['Direct / Organic'] ?? 0) + $directSessions;

        // 3. Channel Cart Additions
        $cartRows = DB::table('tracker_events')
            ->where('event_name', 'add_to_cart')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->select('utm_source', DB::raw('COUNT(*) as carts'))
            ->groupBy('utm_source')
            ->get();

        $channelCarts = [];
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
                'chatgpt.com', 'chatgpt' => 'ChatGPT / AI Discovery',
                'bing' => 'Bing Search',
                default => ucfirst($src)
            };
            $channelCarts[$cleanSource] = ($channelCarts[$cleanSource] ?? 0) + intval($cr->carts);
        }

        // 4. Completed Purchases & Revenue Attribution (Scans only purchase events in ~15ms)
        $purchases = DB::table('tracker_events')
            ->where('event_name', 'purchase')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->select('utm_source', 'utm_medium', 'utm_campaign', 'revenue')
            ->get();

        $channelSales = [];
        $totalAttributedRev = 0;
        $totalAttributedOrders = 0;
        $totalStoreRevenue = 0;

        foreach ($purchases as $p) {
            $src = trim($p->utm_source ?? '');
            $rev = floatval($p->revenue);
            $totalStoreRevenue += $rev;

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
                'chatgpt.com', 'chatgpt' => 'ChatGPT / AI Discovery',
                'bing' => 'Bing Search',
                default => ucfirst($src)
            };

            if (!isset($channelSales[$cleanSource])) {
                $channelSales[$cleanSource] = ['orders' => 0, 'revenue' => 0];
            }
            $channelSales[$cleanSource]['orders']++;
            $channelSales[$cleanSource]['revenue'] += $rev;

            if ($cleanSource !== 'Direct / Organic') {
                $totalAttributedRev += $rev;
                $totalAttributedOrders++;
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
                'ChatGPT / AI Discovery' => 'fa fa-robot text-teal',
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

        // Top Marketing Channel
        $topChannelName = 'None';
        $topChannelRev = '0 SAR';
        foreach ($campaignMatrix as $m) {
            if ($m['name'] !== 'Direct / Organic') {
                $topChannelName = $m['name'];
                $topChannelRev = $m['revenue_formatted'];
                break;
            }
        }

        $overallAdCvr = $totalUtmSessions > 0 ? round(($totalAttributedOrders / $totalUtmSessions) * 100, 2) : 0;
        $directRev = $channelSales['Direct / Organic']['revenue'] ?? 0;

        // Prepare Attribution Doughnut chart items
        $palette = ['#38bdf8', '#818cf8', '#10b981', '#f59e0b', '#ec4899', '#a855f7', '#06b6d4', '#64748b'];
        $chartLabels = [];
        $chartValues = [];
        $chartColors = [];
        $colorIdx = 0;
        foreach (array_slice($campaignMatrix, 0, 7) as $cm) {
            if ($cm['revenue'] > 0) {
                $chartLabels[] = $cm['name'];
                $chartValues[] = round($cm['revenue'], 2);
                $chartColors[] = $palette[$colorIdx % count($palette)];
                $colorIdx++;
            }
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'summary' => [
                    'attributed_revenue' => $totalAttributedRev,
                    'attributed_revenue_formatted' => number_format($totalAttributedRev, 2) . ' SAR',
                    'attributed_orders' => $totalAttributedOrders,
                    'attributed_orders_formatted' => number_format($totalAttributedOrders),
                    'campaign_conversion_rate' => $overallAdCvr . '%',
                    'top_channel_name' => $topChannelName,
                    'top_channel_rev' => $topChannelRev,
                    'direct_revenue_formatted' => number_format($directRev, 2) . ' SAR',
                    'total_store_revenue_formatted' => number_format($totalStoreRevenue, 2) . ' SAR'
                ],
                'matrix' => $campaignMatrix,
                'chart' => [
                    'labels' => $chartLabels,
                    'values' => $chartValues,
                    'colors' => $chartColors
                ]
            ]
        ]);
    }

    /**
     * AJAX Unit 6: Active Carts & Abandoned Cart Recovery
     */
    public function ajaxCartRecovery(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('analytics.dashboard'), 403);
        [$startDate, $endDate] = $this->parseDateRange($request);
        $valueFilter = $request->get('value_filter', 'all');

        // 1. Gather all purchased sessions & phones to exclude
        $purchasedRows = DB::table('tracker_events')
            ->where('event_name', 'purchase')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->select('session_id', 'customer_phone')
            ->get();

        $purchasedSessions = [];
        $purchasedPhones = [];
        foreach ($purchasedRows as $pr) {
            if (!empty($pr->session_id)) $purchasedSessions[$pr->session_id] = true;
            if (!empty($pr->customer_phone)) $purchasedPhones[$pr->customer_phone] = true;
        }

        // 2. Fetch checkout funnel events (begin_checkout & verify_otp) within the date range
        $checkoutEvents = DB::table('tracker_events')
            ->whereIn('event_name', ['begin_checkout', 'verify_otp'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->select('id', 'session_id', 'visitor_id', 'event_name', 'customer_phone', 'event_data', 'created_at', 'city', 'device_type', 'utm_source')
            ->orderByDesc('id')
            ->limit(1000)
            ->get();

        // 3. Sent recovery messages mapping from tracker_recovery_logs (email & sms)
        $recoverySent = array_flip(DB::table('tracker_recovery_logs')
            ->where('status', 'sent')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->pluck('session_id')
            ->toArray());

        $recoveredCarts = [];
        $totalRecoverableRevenue = 0;
        $abandonedProducts = [];

        foreach ($checkoutEvents as $ev) {
            $sid = $ev->session_id ?: $ev->visitor_id;
            if (!$sid || isset($purchasedSessions[$sid])) continue;

            $d = json_decode($ev->event_data, true) ?: [];
            $phone = $ev->customer_phone ?: ($d['phone'] ?? $d['customer_phone'] ?? null);
            if ($phone) {
                $phone = preg_replace('/[^\d]/', '', $phone);
                if (isset($purchasedPhones[$phone])) continue;
            }

            $email = $d['email'] ?? $d['customer_email'] ?? null;
            $name = $d['customer_name'] ?? $d['name'] ?? null;

            // Enforce requirement: MUST have contact info (phone or email)
            if (empty($phone) && empty($email)) continue;

            $tot = floatval($d['total'] ?? 0);
            $items = $d['items'] ?? [];

            if (!isset($recoveredCarts[$sid])) {
                $stage = $ev->event_name === 'verify_otp' ? 'Verified OTP' : 'Initiated Checkout';
                $recoveredCarts[$sid] = [
                    'session_id' => $sid,
                    'visitor_id' => $ev->visitor_id ?: $sid,
                    'email' => $email,
                    'phone' => $phone,
                    'customer_name' => $name ?: 'Valued Customer',
                    'stage' => $stage,
                    'items' => $items,
                    'total_value' => round($tot, 2),
                    'total_value_formatted' => number_format($tot, 2) . ' SAR',
                    'items_count' => count($items) ?: intval($d['items_count'] ?? 1),
                    'city' => $ev->city ?: 'KSA',
                    'device_type' => $ev->device_type ?: 'mobile',
                    'utm_source' => $ev->utm_source ?: 'Direct / Organic',
                    'last_active' => $ev->created_at,
                    'last_active_human' => Carbon::parse($ev->created_at)->timezone('Asia/Riyadh')->diffForHumans(),
                    'recovery_sent' => isset($recoverySent[$sid])
                ];
                $totalRecoverableRevenue += $tot;

                foreach ($items as $it) {
                    $pName = $this->decodeProductName($it['product_name'] ?? $it['name'] ?? 'Fragrance Product');
                    $pKey = $this->canonicalProductKey($pName);
                    $pPrice = floatval($it['price'] ?? 0);
                    $pQty = intval($it['quantity'] ?? $it['qty'] ?? 1);
                    if (!isset($abandonedProducts[$pKey])) {
                        $abandonedProducts[$pKey] = [
                            'name' => $pName,
                            'price' => $pPrice,
                            'price_formatted' => number_format($pPrice, 2) . ' SAR',
                            'abandoned_count' => 0,
                            'abandoned_value' => 0,
                            'abandoned_value_formatted' => '0.00 SAR'
                        ];
                    }
                    $abandonedProducts[$pKey]['abandoned_count'] += $pQty;
                    $abandonedProducts[$pKey]['abandoned_value'] += ($pPrice * $pQty);
                    $abandonedProducts[$pKey]['abandoned_value_formatted'] = number_format($abandonedProducts[$pKey]['abandoned_value'], 2) . ' SAR';
                }
            } else {
                if ($phone && empty($recoveredCarts[$sid]['phone'])) $recoveredCarts[$sid]['phone'] = $phone;
                if ($email && empty($recoveredCarts[$sid]['email'])) $recoveredCarts[$sid]['email'] = $email;
                if ($name && $recoveredCarts[$sid]['customer_name'] === 'Valued Customer') $recoveredCarts[$sid]['customer_name'] = $name;
                if ($ev->event_name === 'verify_otp') $recoveredCarts[$sid]['stage'] = 'Verified OTP';
                if (empty($recoveredCarts[$sid]['items']) && !empty($items)) {
                    $recoveredCarts[$sid]['items'] = $items;
                    $recoveredCarts[$sid]['items_count'] = count($items);
                }
                if ($recoveredCarts[$sid]['total_value'] == 0 && $tot > 0) {
                    $totalRecoverableRevenue += $tot;
                    $recoveredCarts[$sid]['total_value'] = round($tot, 2);
                    $recoveredCarts[$sid]['total_value_formatted'] = number_format($tot, 2) . ' SAR';
                }
            }
        }

        uasort($abandonedProducts, fn($a, $b) => $b['abandoned_count'] <=> $a['abandoned_count']);
        $topAbandonedProducts = array_values(array_slice($abandonedProducts, 0, 6));

        // Recovery revenue tracked via UTM recovery tags
        $recoveryPurchases = DB::table('tracker_events')
            ->where('event_name', 'purchase')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->whereIn('utm_source', ['email_recovery', 'sms_recovery'])
            ->select(DB::raw('COUNT(*) as orders'), DB::raw('SUM(revenue) as revenue'))
            ->first();

        $recoveredOrders = intval($recoveryPurchases->orders ?? 0);
        $recoveredRev = floatval($recoveryPurchases->revenue ?? 0);

        // Apply Value / Stage filtering on the actionable list
        $allCartsList = array_values($recoveredCarts);
        $filteredCarts = array_values(array_filter($allCartsList, function($c) use ($valueFilter) {
            if ($valueFilter === 'high_value') {
                return $c['total_value'] >= 300;
            } elseif ($valueFilter === 'vip') {
                return $c['total_value'] >= 500;
            } elseif ($valueFilter === 'otp_verified') {
                return $c['stage'] === 'Verified OTP';
            } elseif ($valueFilter === 'checkout') {
                return $c['stage'] === 'Initiated Checkout';
            }
            return true;
        }));

        $totalActionableCount = count($recoveredCarts);
        $avgCartVal = $totalActionableCount > 0 ? round($totalRecoverableRevenue / $totalActionableCount, 2) : 0;

        return response()->json([
            'status' => 'success',
            'data' => [
                'summary' => [
                    'total_abandoned_revenue' => $totalRecoverableRevenue,
                    'total_abandoned_revenue_formatted' => number_format($totalRecoverableRevenue, 2) . ' SAR',
                    'total_abandoned_carts' => $totalActionableCount,
                    'total_abandoned_carts_formatted' => number_format($totalActionableCount),
                    'avg_cart_value_formatted' => number_format($avgCartVal, 2) . ' SAR',
                    'recovered_orders' => $recoveredOrders,
                    'recovered_revenue_formatted' => number_format($recoveredRev, 2) . ' SAR',
                    'inactivity_threshold' => 'Checkout Drop-off (With Contact)'
                ],
                'carts' => array_slice($filteredCarts, 0, 80),
                'total_actionable' => count($filteredCarts),
                'top_abandoned_products' => $topAbandonedProducts,
                'active_filter' => $valueFilter
            ]
        ]);
    }

    /**
     * AJAX Unit 7: Live Event Stream Feed
     */
    public function ajaxLiveEvents(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('analytics.dashboard'), 403);
        
        $eventFilter = trim((string) $request->get('event_filter', 'all')) ?: 'all';
        $sourceFilter = trim((string) $request->get('source_filter', 'all')) ?: 'all';
        $limit = min(100, max(20, intval($request->get('limit', 50))));

        $maxId = (int) (DB::table('tracker_events')->max('id') ?? 0);

        $query = DB::table('tracker_events')
            ->select('id', 'event_name', 'page_url', 'event_data', 'visitor_id', 'session_id', 'device_type', 'city', 'country', 'utm_source', 'created_at')
            ->limit($limit);

        if ($eventFilter !== 'all') {
            // Leverage idx_event_date_visitor (event_name, created_at, visitor_id) over last 7 days
            $query->where('event_name', $eventFilter)
                  ->where('created_at', '>=', Carbon::now()->subDays(7))
                  ->orderByDesc('created_at')
                  ->orderByDesc('id');
        } else {
            // Exclude noise heartbeat events from the live stream
            $query->whereNotIn('event_name', ['ping', 'heartbeat', 'scroll_depth'])
                  ->orderByDesc('id');

            // Bound unindexed source scans to recent clustered PK window (~24h) to avoid 14M-row scans
            if ($sourceFilter !== 'all' && $maxId > 0) {
                $query->where('id', '>=', max(1, $maxId - 100000));
            }
        }

        if ($sourceFilter !== 'all') {
            match (strtolower($sourceFilter)) {
                'direct'         => $query->where(function ($q) {
                    $q->whereNull('utm_source')->orWhere('utm_source', '');
                }),
                'utm_any'        => $query->whereNotNull('utm_source')->where('utm_source', '!=', ''),
                'google'         => $query->whereIn('utm_source', ['google', 'adwords', 'Google']),
                'tiktok'         => $query->whereIn('utm_source', ['tiktok', 'TikTok']),
                'instagram'      => $query->whereIn('utm_source', ['ig', 'instagram', 'igshopping', 'Instagram']),
                'facebook'       => $query->whereIn('utm_source', ['fb', 'facebook', 'Facebook']),
                'snapchat'       => $query->whereIn('utm_source', ['snapchat', 'Snapchat']),
                'sms_recovery'   => $query->where('utm_source', 'sms_recovery'),
                'email_recovery' => $query->where('utm_source', 'email_recovery'),
                'whatsapp'       => $query->whereIn('utm_source', ['whatsapp', 'WhatsApp']),
                'bing'           => $query->whereIn('utm_source', ['bing', 'Bing']),
                'chatgpt'        => $query->whereIn('utm_source', ['chatgpt', 'chatgpt.com']),
                default          => $query->where('utm_source', $sourceFilter),
            };
        }

        $events = $query->get();

        // Discover any custom active UTM sources from the latest 5,000 events (~2ms on hot PK pages)
        $knownRawSources = [
            'google', 'adwords', 'tiktok', 'ig', 'instagram', 'igshopping',
            'fb', 'facebook', 'snapchat', 'sms_recovery', 'email_recovery',
            'whatsapp', 'bing', 'chatgpt', 'chatgpt.com',
        ];
        $customSources = [];
        if ($maxId > 0) {
            $recentRawSources = DB::table('tracker_events')
                ->where('id', '>=', max(1, $maxId - 5000))
                ->whereNotNull('utm_source')
                ->where('utm_source', '!=', '')
                ->distinct()
                ->limit(25)
                ->pluck('utm_source');

            foreach ($recentRawSources as $rawSrc) {
                $trimmed = trim((string) $rawSrc);
                if ($trimmed !== '' && !in_array(strtolower($trimmed), $knownRawSources, true)) {
                    $customSources[] = $trimmed;
                }
            }
        }

        $formatted = [];
        $countsByEvent = [];

        foreach ($events as $e) {
            $countsByEvent[$e->event_name] = ($countsByEvent[$e->event_name] ?? 0) + 1;

            $data = is_array($e->event_data) ? $e->event_data : (json_decode($e->event_data, true) ?: []);
            
            $eventLabels = [
                'purchase' => 'Purchase',
                'add_to_cart' => 'Add to Cart',
                'remove_from_cart' => 'Remove Cart',
                'begin_checkout' => 'Checkout',
                'add_payment_info' => 'Payment Info',
                'page_view' => 'Page View',
                'session_start' => 'Session Start',
                'view_item' => 'Product View',
                'view_cart' => 'View Cart',
                'time_on_page' => 'Reading',
                'search' => 'Search',
                'recovery_email_sent' => 'Email Sent',
                'recovery_sms_sent' => 'SMS Sent'
            ];

            $detail = match($e->event_name) {
                'page_view' => 'Viewed ' . (parse_url($e->page_url, PHP_URL_PATH) ?: '/'),
                'session_start' => 'Session Started from ' . ($e->city ?: 'KSA'),
                'view_item' => 'Viewed Perfume: ' . $this->decodeProductName($data['product_name'] ?? $data['name'] ?? 'Product'),
                'add_to_cart' => 'Added to Cart: ' . $this->decodeProductName($data['product_name'] ?? $data['name'] ?? 'Item') . ' (Qty: ' . ($data['quantity'] ?? 1) . ')',
                'remove_from_cart' => 'Removed from Cart: ' . $this->decodeProductName($data['product_name'] ?? $data['name'] ?? 'Item'),
                'begin_checkout' => 'Started Checkout Process',
                'add_payment_info' => 'Entered Payment Details',
                'purchase' => 'Completed Purchase (' . number_format(floatval($data['total'] ?? 0), 2) . ' SAR)',
                'recovery_email_sent' => 'Automated Recovery Email Dispatched',
                'recovery_sms_sent' => 'Automated Recovery SMS Dispatched',
                'search' => 'Searched Catalog: "' . ($data['query'] ?? 'Fragrance') . '"',
                default => ucfirst(str_replace('_', ' ', $e->event_name))
            };

            $icon = match($e->event_name) {
                'page_view' => 'fa-eye',
                'session_start' => 'fa-globe',
                'view_item' => 'fa-cube',
                'add_to_cart' => 'fa-shopping-cart',
                'remove_from_cart' => 'fa-trash-alt',
                'view_cart' => 'fa-shopping-basket',
                'begin_checkout' => 'fa-credit-card',
                'add_payment_info' => 'fa-lock',
                'purchase' => 'fa-check-circle',
                'recovery_email_sent' => 'fa-envelope',
                'recovery_sms_sent' => 'fa-comment-dots',
                'search' => 'fa-search',
                'time_on_page' => 'fa-clock',
                default => 'fa-bolt'
            };

            $badgeColor = match($e->event_name) {
                'purchase' => 'success',
                'add_to_cart' => 'info',
                'begin_checkout' => 'warning',
                'add_payment_info' => 'warning',
                'remove_from_cart' => 'danger',
                'page_view' => 'secondary',
                default => 'secondary'
            };

            $formatted[] = [
                'id' => $e->id,
                'event_name' => $e->event_name,
                'event_label' => $eventLabels[$e->event_name] ?? ucfirst(str_replace('_', ' ', $e->event_name)),
                'detail' => $detail,
                'icon' => $icon,
                'badge_color' => $badgeColor,
                'city' => $e->city ?: 'Unknown',
                'country' => $e->country ?: 'SA',
                'device_type' => $e->device_type ?: 'mobile',
                'utm_source' => $e->utm_source ?: 'Direct',
                'visitor_id' => $e->visitor_id ?: $e->session_id,
                'created_at_human' => \Carbon\Carbon::parse($e->created_at)->timezone('Asia/Riyadh')->diffForHumans(),
                'time' => \Carbon\Carbon::parse($e->created_at)->timezone('Asia/Riyadh')->format('H:i:s'),
                'date' => \Carbon\Carbon::parse($e->created_at)->timezone('Asia/Riyadh')->format('Y-m-d')
            ];
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'events' => $formatted,
                'counts' => $countsByEvent,
                'total' => count($formatted),
                'active_filter' => $eventFilter,
                'active_source_filter' => $sourceFilter,
                'custom_sources' => array_values(array_unique($customSources)),
            ]
        ]);
    }

    /**
     * Create a pre-configured PHPMailer instance (optionally with SMTPKeepAlive for bulk batches)
     */
    private function createConfiguredPhpMailer(bool $keepAlive = false): \PHPMailer\PHPMailer\PHPMailer
    {
        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        $mail->CharSet = 'UTF-8';
        $mail->SMTPDebug = 0;
        $mail->isSMTP();
        $mail->SMTPKeepAlive = $keepAlive;
        $mail->Timeout = 15;
        $mail->Host = env('MAIL_HOST', config('mail.mailers.smtp.host'));
        $mail->SMTPAuth = true;
        $mail->Username = env('MAIL_USERNAME', config('mail.mailers.smtp.username'));
        $mail->Password = env('MAIL_PASSWORD', config('mail.mailers.smtp.password'));

        $encryption = env('MAIL_ENCRYPTION', config('mail.mailers.smtp.encryption'));
        if ($encryption) {
            $mail->SMTPSecure = $encryption;
        }
        $mail->Port = intval(env('MAIL_PORT', config('mail.mailers.smtp.port', 587)));

        $fromAddress = config('mail.from.address') ?: env('MAIL_FROM_ADDRESS', 'info@ahmedalmaghribi.com');
        $fromName = config('mail.from.name') ?: env('MAIL_FROM_NAME', 'Ahmed Al Maghribi Perfumes');
        $mail->setFrom($fromAddress, $fromName);
        $mail->isHTML(true);

        return $mail;
    }

    /**
     * Send Abandoned Cart Recovery Email
     */
    public function sendRecoveryEmail(Request $request, ?\PHPMailer\PHPMailer\PHPMailer $sharedMailer = null)
    {
        abort_unless(auth()->user()->hasPermission('analytics.recovery') || auth()->user()->hasPermission('analytics.dashboard'), 403);

        $request->validate([
            'email' => 'required|email',
            'session_id' => 'required|string',
            'items' => 'required|array',
        ]);

        $email = $request->get('email');
        $sessionId = $request->get('session_id');
        $items = $request->get('items');
        $customerName = $request->get('customer_name', 'Valued Customer');
        $cartValue = number_format(floatval($request->get('cart_value', 0)), 2);
        // $couponCode = $request->get('coupon_code', null);

        // $discountMessage = $couponCode ? "Use exclusive voucher code <strong style='color:#b9a16b; font-size: 16px; letter-spacing: 1px;'>" . htmlspecialchars($couponCode) . "</strong> at checkout for a special VIP discount on your order!" : null;

        try {
            $lastEvent = TrackerEvent::where('session_id', $sessionId)->orderByDesc('created_at')->first();
            $isEnglish = $lastEvent ? str_contains(strtolower($lastEvent->page_url ?? ''), '/en') : true;
            $langCode  = $isEnglish ? 'en' : 'ar';

            $itemsHtml = '';
            foreach ($items as $item) {
                $rawName = $this->decodeProductName($item['product_name'] ?? $item['name'] ?? ($isEnglish ? 'Perfume' : 'عطر'));
                $name = htmlspecialchars($rawName, ENT_QUOTES, 'UTF-8', false);
                $qty = intval($item['quantity'] ?? $item['qty'] ?? 1);
                $price = number_format(floatval($item['price'] ?? 0), 2);
                $priceAlign = $isEnglish ? 'right' : 'left';
                $currencyLabel = $isEnglish ? 'SAR' : 'ر.س';
                $itemsHtml .= "
                    <tr>
                        <td style='padding: 12px; border-bottom: 1px solid #334155; color: #f8fafc;'>{$name}</td>
                        <td style='padding: 12px; border-bottom: 1px solid #334155; color: #cbd5e1; text-align: center;'>{$qty}</td>
                        <td style='padding: 12px; border-bottom: 1px solid #334155; color: #38bdf8; text-align: {$priceAlign};'>{$price} {$currencyLabel}</td>
                    </tr>";
            }

            $checkoutUrl = "https://ksa.ahmedalmaghribi.com/{$langCode}/shop-cart?utm_source=email_recovery&utm_medium=email&utm_campaign=cart_recovery&recovery_session_id=" . urlencode($sessionId); // . ($couponCode ? "&coupon=" . urlencode($couponCode) : "");

            if ($isEnglish) {
                $displayCustomerName = htmlspecialchars($customerName ?: 'Valued Customer', ENT_QUOTES, 'UTF-8', false);
                $subject = 'Your taste in perfumes is unforgettable! ✨ Complete your order';
                $htmlContent = "
                <!DOCTYPE html>
                <html lang='en' dir='ltr'>
                <head>
                    <meta charset='utf-8'>
                    <title>Your Taste in Perfumes is Unforgettable - Ahmed Al Maghribi Perfumes</title>
                </head>
                <body style='font-family: Arial, sans-serif; background-color: #0f172a; color: #f8fafc; margin: 0; padding: 20px;'>
                    <div style='max-width: 600px; margin: 0 auto; background-color: #1e293b; border-radius: 12px; padding: 30px; border: 1px solid #334155;'>
                        <div style='text-align: center; margin-bottom: 25px;'>
                            <h2 style='color: #b9a16b; margin: 0; font-size: 24px;'>AHMED AL MAGHRIBI PERFUMES</h2>
                            <p style='color: #94a3b8; font-size: 14px; margin-top: 5px;'>KSA Official Store</p>
                        </div>

                        <h3 style='color: #ffffff; margin-bottom: 8px;'>Hello {$displayCustomerName},</h3>
                        <p style='color: #b9a16b; font-size: 18px; font-weight: bold; margin: 0 0 12px 0;'>Your taste in perfumes is unforgettable! ✨</p>
                        <p style='color: #cbd5e1; line-height: 1.6;'>The fragrances you selected from Ahmed Al Maghribi are still waiting for you in your cart. Return to your picks and complete your order below:</p>

                        " . /* ($discountMessage ? "<div style='background: rgba(185, 161, 107, 0.15); border: 1px solid #b9a16b; padding: 14px; border-radius: 8px; text-align: center; margin: 20px 0;'>{$discountMessage}</div>" : "") . */ "

                        <table style='width: 100%; border-collapse: collapse; margin: 20px 0;'>
                            <thead>
                                <tr style='background-color: #0f172a;'>
                                    <th style='padding: 10px; text-align: left; color: #94a3b8; font-size: 12px; text-transform: uppercase;'>Item</th>
                                    <th style='padding: 10px; text-align: center; color: #94a3b8; font-size: 12px; text-transform: uppercase;'>Qty</th>
                                    <th style='padding: 10px; text-align: right; color: #94a3b8; font-size: 12px; text-transform: uppercase;'>Price</th>
                                </tr>
                            </thead>
                            <tbody>
                                {$itemsHtml}
                            </tbody>
                        </table>

                        <div style='text-align: right; font-size: 16px; margin-bottom: 25px;'>
                            <strong>Total Cart Value: <span style='color: #10b981;'>{$cartValue} SAR</span></strong>
                        </div>

                        <div style='text-align: center; margin-top: 30px;'>
                            <a href='{$checkoutUrl}' style='background-color: #b9a16b; color: #ffffff; text-decoration: none; padding: 14px 32px; border-radius: 8px; font-weight: bold; font-size: 16px; display: inline-block;'>Return to Your Picks &amp; Complete Order</a>
                        </div>

                        <div style='margin-top: 40px; border-top: 1px solid #334155; padding-top: 20px; text-align: center; font-size: 12px; color: #64748b;'>
                            <p>© " . date('Y') . " Ahmed Al Maghribi Perfumes KSA. All rights reserved.</p>
                        </div>
                    </div>
                </body>
                </html>";
            } else {
                $arName = (!$customerName || $customerName === 'Valued Customer') ? 'عميلنا العزيز' : htmlspecialchars($customerName, ENT_QUOTES, 'UTF-8', false);
                $subject = 'ذوقك بالعطور ما ينسى! ✨ كمل طلبك من أحمد المغربي';
                $htmlContent = "
                <!DOCTYPE html>
                <html lang='ar' dir='rtl'>
                <head>
                    <meta charset='utf-8'>
                    <title>ذوقك بالعطور ما ينسى - أحمد المغربي للعطور</title>
                </head>
                <body dir='rtl' style='font-family: Tahoma, Arial, sans-serif; background-color: #0f172a; color: #f8fafc; margin: 0; padding: 20px; text-align: right;'>
                    <div style='max-width: 600px; margin: 0 auto; background-color: #1e293b; border-radius: 12px; padding: 30px; border: 1px solid #334155;'>
                        <div style='text-align: center; margin-bottom: 25px;'>
                            <h2 style='color: #b9a16b; margin: 0; font-size: 24px;'>أحمد المغربي للعطور</h2>
                            <p style='color: #94a3b8; font-size: 14px; margin-top: 5px;'>المتجر الرسمي - المملكة العربية السعودية</p>
                        </div>

                        <h3 style='color: #ffffff; margin-bottom: 8px;'>مرحباً {$arName}،</h3>
                        <p style='color: #b9a16b; font-size: 18px; font-weight: bold; margin: 0 0 12px 0;'>ذوقك بالعطور ما ينسى! ✨</p>
                        <p style='color: #cbd5e1; line-height: 1.8;'>العطور اللي اخترتها من أحمد المغربي للحين تنتظرك في السلة. ارجع لاختياراتك وكمل طلبك من هنا:</p>

                        " . /* ($discountMessage ? "<div style='background: rgba(185, 161, 107, 0.15); border: 1px solid #b9a16b; padding: 14px; border-radius: 8px; text-align: center; margin: 20px 0;'>{$discountMessage}</div>" : "") . */ "

                        <table dir='rtl' style='width: 100%; border-collapse: collapse; margin: 20px 0;'>
                            <thead>
                                <tr style='background-color: #0f172a;'>
                                    <th style='padding: 10px; text-align: right; color: #94a3b8; font-size: 12px;'>العطر</th>
                                    <th style='padding: 10px; text-align: center; color: #94a3b8; font-size: 12px;'>الكمية</th>
                                    <th style='padding: 10px; text-align: left; color: #94a3b8; font-size: 12px;'>السعر</th>
                                </tr>
                            </thead>
                            <tbody>
                                {$itemsHtml}
                            </tbody>
                        </table>

                        <div style='text-align: left; font-size: 16px; margin-bottom: 25px;'>
                            <strong>إجمالي السلة: <span style='color: #10b981;'>{$cartValue} ر.س</span></strong>
                        </div>

                        <div style='text-align: center; margin-top: 30px;'>
                            <a href='{$checkoutUrl}' style='background-color: #b9a16b; color: #ffffff; text-decoration: none; padding: 14px 32px; border-radius: 8px; font-weight: bold; font-size: 16px; display: inline-block;'>ارجع لاختياراتك وكمل طلبك</a>
                        </div>

                        <div style='margin-top: 40px; border-top: 1px solid #334155; padding-top: 20px; text-align: center; font-size: 12px; color: #64748b;'>
                            <p>© " . date('Y') . " أحمد المغربي للعطور - السعودية. جميع الحقوق محفوظة.</p>
                        </div>
                    </div>
                </body>
                </html>";
            }

            $mail = $sharedMailer ?? $this->createConfiguredPhpMailer(false);
            $mail->clearAllRecipients();
            $mail->clearReplyTos();
            $mail->addAddress($email);
            $mail->Subject = $subject;
            $mail->Body = $htmlContent;

            $mail->send();

            \App\Models\TrackerRecoveryLog::create([
                'session_id'      => $sessionId,
                'phone'           => null,
                'email'           => $email,
                'channel'         => 'email',
                'status'          => 'sent',
                'message_content' => $subject . "\n" . ($checkoutUrl ?? ''),
                'api_response'    => 'SMTP sent successfully to ' . $email,
                'created_at'      => Carbon::now(),
            ]);

            return response()->json(['status' => 'success', 'message' => 'Recovery email sent successfully to ' . $email]);
        } catch (\Exception $e) {
            try {
                \App\Models\TrackerRecoveryLog::create([
                    'session_id'      => $sessionId,
                    'phone'           => null,
                    'email'           => $email,
                    'channel'         => 'email',
                    'status'          => 'failed',
                    'message_content' => ($subject ?? 'Cart Recovery Email') . "\n" . ($checkoutUrl ?? ''),
                    'api_response'    => substr($e->getMessage(), 0, 1000),
                    'created_at'      => Carbon::now(),
                ]);
            } catch (\Throwable $logException) {
                \Log::error('Failed logging email recovery error: ' . $logException->getMessage());
            }

            return response()->json(['status' => 'error', 'message' => 'Failed to send email: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Send Manual Abandoned Cart Recovery SMS
     */
    public function sendRecoverySms(Request $request, \App\Services\MyInboxMediaRecoveryService $recoveryService)
    {
        abort_unless(auth()->user()->hasPermission('analytics.recovery') || auth()->user()->hasPermission('analytics.dashboard'), 403);

        $request->validate([
            'phone' => 'required|string',
            'session_id' => 'required|string',
        ]);

        $phone = $request->get('phone');
        $sessionId = $request->get('session_id');
        // $couponCode = $request->get('coupon_code', null);

        $lastEvent = TrackerEvent::where('session_id', $sessionId)->orderByDesc('created_at')->first();
        $isEnglish = str_contains(strtolower($lastEvent->page_url ?? ''), '/en');
        $langCode  = $isEnglish ? 'en' : 'ar';
        $checkoutUrl = "https://ksa.ahmedalmaghribi.com/{$langCode}/shop-cart?utm_source=sms_recovery&utm_medium=sms&utm_campaign=cart_abandonment&recovery_session_id={$sessionId}"; // . ($couponCode ? "&coupon=" . urlencode($couponCode) : "");

        if ($isEnglish) {
            // $couponText = $couponCode ? " Use code {$couponCode} for special discount!" : "";
            $message = "Your taste in perfumes is unforgettable! ✨\n\nThe fragrances you selected from Ahmed Al Maghribi are still waiting for you in your cart.\n\nReturn to your picks and complete your order here:\n{$checkoutUrl}";
        } else {
            // $couponText = $couponCode ? " استخدم كود الخصم: {$couponCode}" : "";
            $message = "ذوقك بالعطور ما ينسى! ✨\n\nالعطور اللي اخترتها من أحمد المغربي للحين تنتظرك في السلة.\n\nارجع لاختياراتك وكمل طلبك من هنا:\n{$checkoutUrl}";
        }

        $result = $recoveryService->sendRecoverySMS($phone, $message);

        \App\Models\TrackerRecoveryLog::create([
            'session_id'     => $sessionId,
            'phone'          => $phone,
            'channel'        => 'sms',
            'status'         => $result['success'] ? 'sent' : 'failed',
            'message_content'=> $message,
            'api_response'   => substr($result['response'] ?? '', 0, 1000),
            'created_at'     => Carbon::now(),
        ]);

        if ($result['success']) {
            return response()->json(['status' => 'success', 'message' => 'Recovery SMS sent successfully to ' . $phone]);
        }

        return response()->json(['status' => 'error', 'message' => 'Failed to send SMS: ' . ($result['response'] ?? 'Unknown error')], 500);
    }

    /**
     * Send Bulk Recovery Messages (Email / SMS) to Selected Carts
     */
    public function sendBulkRecovery(Request $request, \App\Services\MyInboxMediaRecoveryService $smsService)
    {
        abort_unless(auth()->user()->hasPermission('analytics.recovery') || auth()->user()->hasPermission('analytics.dashboard'), 403);

        $request->validate([
            'channel' => 'required|in:email,sms,both',
            'carts' => 'required|array|min:1',
        ]);

        $channel = $request->get('channel');
        $carts = $request->get('carts');
        // $couponCode = $request->get('coupon_code', null);

        @set_time_limit(0);

        $sentCount = 0;
        $failedCount = 0;
        $emailAttempts = 0;
        $smsAttempts = 0;
        $details = [];

        $sharedMailer = in_array($channel, ['email', 'both']) ? $this->createConfiguredPhpMailer(true) : null;

        try {
            foreach ($carts as $cart) {
                $sessionId = $cart['session_id'] ?? null;
                if (!$sessionId) continue;

                $email = $cart['email'] ?? null;
                $phone = $cart['phone'] ?? null;
                $customerName = $cart['customer_name'] ?? 'Valued Customer';
                $items = $cart['items'] ?? [];
                $cartValue = floatval($cart['cart_value'] ?? $cart['total_value'] ?? 0);

                $emailSuccess = false;
                $smsSuccess = false;

                // 1. Dispatch Email if requested & email is present (2.1s pacing <= ~28/min for Office 365 30/min limit)
                if (in_array($channel, ['email', 'both']) && !empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    if ($emailAttempts > 0) {
                        usleep(2100000);
                    }
                    $emailAttempts++;

                    try {
                        $emailReq = new Request([
                            'email' => $email,
                            'session_id' => $sessionId,
                            'items' => $items,
                            'customer_name' => $customerName,
                            'cart_value' => $cartValue,
                            // 'coupon_code' => $couponCode,
                            'visitor_id' => $cart['visitor_id'] ?? $sessionId,
                        ]);
                        $resp = $this->sendRecoveryEmail($emailReq, $sharedMailer);
                        if ($resp->getStatusCode() === 200) {
                            $emailSuccess = true;
                        }
                    } catch (\Exception $e) {
                        \Log::error("Bulk recovery email failed for session {$sessionId}: " . $e->getMessage());
                    }
                }

                // 2. Dispatch SMS if requested & phone is present (350ms pacing ~2.8 SMS/sec)
                if (in_array($channel, ['sms', 'both']) && !empty($phone)) {
                    if ($smsAttempts > 0) {
                        usleep(350000);
                    }
                    $smsAttempts++;

                    try {
                        $smsReq = new Request([
                            'phone' => $phone,
                            'session_id' => $sessionId,
                            // 'coupon_code' => $couponCode,
                        ]);
                        $resp = $this->sendRecoverySms($smsReq, $smsService);
                        if ($resp->getStatusCode() === 200) {
                            $smsSuccess = true;
                        }
                    } catch (\Exception $e) {
                        \Log::error("Bulk recovery SMS failed for session {$sessionId}: " . $e->getMessage());
                    }
                }

                if ($emailSuccess || $smsSuccess) {
                    $sentCount++;
                    $details[] = ['session_id' => $sessionId, 'status' => 'sent', 'channel' => $channel];
                } else {
                    $failedCount++;
                    $details[] = ['session_id' => $sessionId, 'status' => 'skipped_or_failed', 'channel' => $channel];
                }
            }
        } finally {
            if ($sharedMailer) {
                try {
                    $sharedMailer->smtpClose();
                } catch (\Throwable $e) {
                    // Ignore close error
                }
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => "Bulk recovery dispatched: {$sentCount} succeeded, {$failedCount} skipped or failed.",
            'sent_count' => $sentCount,
            'failed_count' => $failedCount,
            'details' => $details
        ]);
    }

    /**
     * Get Visitor Clickstream Journey Timeline (Paginated)
     */
    public function visitorJourney(Request $request, $visitorId)
    {
        abort_unless(auth()->user()->hasPermission('analytics.visitor-journey') || auth()->user()->hasPermission('analytics.dashboard'), 403);

        $page = max(1, intval($request->get('page', 1)));
        $perPage = min(100, max(5, intval($request->get('per_page', 25))));

        $selectCols = [
            'id', 'event_name', 'event_data', 'session_id', 'visitor_id', 'customer_id',
            'page_url', 'referrer', 'device_type', 'browser', 'os',
            'country', 'city', 'ip_address', 'revenue', 'created_at',
        ];

        // 1. Fast index-driven resolution of target identifier
        // First try visitor_id (uses idx_visitor_date_id in <1ms)
        $anchorEvent = TrackerEvent::select($selectCols)
            ->where('visitor_id', $visitorId)
            ->orderBy('created_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->first();

        $queryKey = 'visitor_id';
        $queryVal = $visitorId;

        if (!$anchorEvent) {
            // Check by session_id — MUST use DESC so MySQL walks newest rows first on idx_date_event_session
            // (ASC scanned from row #1 across 14M+ rows taking 41s when idx_session_date_id is absent)
            $anchorEvent = TrackerEvent::select($selectCols)
                ->where('session_id', $visitorId)
                ->orderBy('created_at', 'DESC')
                ->orderBy('id', 'DESC')
                ->first();

            if ($anchorEvent) {
                if (!empty($anchorEvent->visitor_id)) {
                    $queryKey = 'visitor_id';
                    $queryVal = $anchorEvent->visitor_id;
                } else {
                    $queryKey = 'session_id';
                    $queryVal = $visitorId;
                }
            } elseif (ctype_digit((string) $visitorId)) {
                // Only query bigint customer_id when identifier is numeric (prevents UUID -> 0 cast scan)
                $anchorEvent = TrackerEvent::select($selectCols)
                    ->where('customer_id', (int) $visitorId)
                    ->orderBy('created_at', 'DESC')
                    ->first();
                if ($anchorEvent) {
                    $queryKey = 'customer_id';
                    $queryVal = (int) $visitorId;
                }
            }
        }

        if (!$anchorEvent) {
            return response()->json(['error' => 'No session events found for this customer session.'], 404);
        }

        // 2. Single-pass summary aggregation (replaces 5 separate count/min/max/sum queries)
        $stats = DB::table('tracker_events')
            ->where($queryKey, $queryVal)
            ->selectRaw("
                COUNT(*) as total_events,
                MIN(created_at) as first_seen,
                MAX(created_at) as last_seen,
                COALESCE(SUM(CASE WHEN event_name = 'purchase' THEN revenue ELSE 0 END), 0) as total_purchased,
                SUM(CASE WHEN event_name = 'purchase' THEN 1 ELSE 0 END) as purchase_count
            ")
            ->first();

        $totalEvents = intval($stats->total_events ?? 0);
        $totalPages = (int) max(1, ceil($totalEvents / $perPage));
        $totalPurchased = floatval($stats->total_purchased ?? 0);
        $hasPurchased = intval($stats->purchase_count ?? 0) > 0;
        $firstSeenFormatted = !empty($stats->first_seen)
            ? Carbon::parse($stats->first_seen)->timezone('Asia/Riyadh')->format('Y-m-d H:i:s')
            : '-';
        $lastSeenFormatted = !empty($stats->last_seen)
            ? Carbon::parse($stats->last_seen)->timezone('Asia/Riyadh')->format('Y-m-d H:i:s')
            : '-';

        // 3. Latest events first (DESC) paginated slice with slim column projection
        $events = TrackerEvent::select($selectCols)
            ->where($queryKey, $queryVal)
            ->orderBy('created_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->forPage($page, $perPage)
            ->get();

        $eventLabels = [
            'session_start' => 'Session Start',
            'page_view' => 'Page View',
            'view_item' => 'Product View',
            'add_to_cart' => 'Add to Cart',
            'remove_from_cart' => 'Remove Cart',
            'view_cart' => 'View Cart',
            'begin_checkout' => 'Checkout',
            'verify_otp' => 'Verified OTP',
            'add_payment_info' => 'Payment Info',
            'purchase' => 'Purchase',
            'time_on_page' => 'Reading',
            'scroll_depth' => 'Scroll',
            'recovery_email_sent' => 'Email Sent',
            'recovery_sms_sent' => 'SMS Sent',
            'search' => 'Search',
        ];

        $offsetBase = ($page - 1) * $perPage;

        $formattedEvents = $events->values()->map(function ($event, $idx) use ($eventLabels, $offsetBase) {
            $data = is_array($event->event_data) ? $event->event_data : (json_decode($event->event_data, true) ?? []);
            
            $detail = null;
            $icon = 'fa-bolt';
            $badgeColor = 'secondary';

            switch ($event->event_name) {
                case 'session_start':
                    $icon = 'fa-globe';
                    $badgeColor = 'info';
                    $ref = $event->referrer ? parse_url($event->referrer, PHP_URL_HOST) : 'Direct Traffic';
                    $location = ($event->city ? $event->city . ', ' : '') . ($event->country ?? 'KSA');
                    $detail = "Session started via " . ($ref ?: 'Direct') . " (" . $location . ")";
                    break;
                case 'page_view':
                    $icon = 'fa-eye';
                    $badgeColor = 'primary';
                    $path = parse_url($event->page_url, PHP_URL_PATH) ?? $event->page_url;
                    $detail = "Viewed page: " . ($path ?: '/');
                    break;
                case 'view_item':
                    $icon = 'fa-cube';
                    $badgeColor = 'primary';
                    $name = !empty($data['product_name']) ? html_entity_decode($data['product_name']) : 'Product';
                    $detail = "Viewed product: " . $name;
                    break;
                case 'time_on_page':
                    $icon = 'fa-clock';
                    $badgeColor = 'warning';
                    $sec = intval($data['duration_seconds'] ?? $data['duration'] ?? $data['seconds'] ?? $data['time_seconds'] ?? $data['time'] ?? 0);
                    $duration = $sec >= 60 ? floor($sec / 60) . 'm ' . ($sec % 60) . 's' : $sec . 's';
                    $path = parse_url($event->page_url, PHP_URL_PATH) ?? $event->page_url;
                    $detail = "Spent " . $duration . " on " . ($path ?: 'page');
                    break;
                case 'scroll_depth':
                    $icon = 'fa-arrow-down';
                    $badgeColor = 'secondary';
                    $depth = $data['depth'] ?? $data['percent'] ?? '0';
                    $detail = "Scrolled " . $depth . "% of page";
                    break;
                case 'add_to_cart':
                    $icon = 'fa-shopping-cart';
                    $badgeColor = 'success';
                    $name = !empty($data['product_name']) ? html_entity_decode($data['product_name']) : 'Item';
                    $qty = $data['quantity'] ?? $data['qty'] ?? 1;
                    $detail = "Added to Cart: " . $name . " (Qty: " . $qty . ")";
                    break;
                case 'remove_from_cart':
                    $icon = 'fa-trash-alt';
                    $badgeColor = 'danger';
                    $name = !empty($data['product_name']) ? html_entity_decode($data['product_name']) : 'Item';
                    $detail = "Removed from Cart: " . $name;
                    break;
                case 'view_cart':
                    $icon = 'fa-shopping-basket';
                    $badgeColor = 'info';
                    $detail = "Viewed Shopping Cart";
                    break;
                case 'begin_checkout':
                    $icon = 'fa-credit-card';
                    $badgeColor = 'warning';
                    $detail = "Started Checkout Process";
                    break;
                case 'verify_otp':
                    $icon = 'fa-shield-alt';
                    $badgeColor = 'success';
                    $detail = "Verified Phone OTP (Ready to Pay)";
                    break;
                case 'add_payment_info':
                    $icon = 'fa-lock';
                    $badgeColor = 'warning';
                    $detail = "Entered Payment Information";
                    break;
                case 'purchase':
                    $icon = 'fa-check-circle';
                    $badgeColor = 'success';
                    $orderId = $data['order_id'] ?? 'Order';
                    $total = number_format(floatval($data['total'] ?? $event->revenue), 2);
                    $payType = strtoupper($data['payment_type'] ?? 'CARD');
                    $detail = "Completed Purchase " . $orderId . " (" . $total . " SAR via " . $payType . ")";
                    break;
                case 'recovery_email_sent':
                    $icon = 'fa-envelope';
                    $badgeColor = 'info';
                    $detail = "Automated Recovery Email Dispatched";
                    break;
                case 'recovery_sms_sent':
                    $icon = 'fa-comment-dots';
                    $badgeColor = 'success';
                    $detail = "Automated Recovery SMS Dispatched";
                    break;
                case 'search':
                    $icon = 'fa-search';
                    $badgeColor = 'primary';
                    $detail = 'Searched Catalog: "' . ($data['query'] ?? 'Fragrance') . '"';
                    break;
                default:
                    $detail = ucfirst(str_replace('_', ' ', $event->event_name));
            }

            return [
                'id' => $event->id,
                'seq' => $offsetBase + $idx + 1,
                'event_name' => $event->event_name,
                'event_label' => $eventLabels[$event->event_name] ?? ucfirst(str_replace('_', ' ', $event->event_name)),
                'detail' => $detail,
                'icon' => $icon,
                'badge_color' => $badgeColor,
                'time_formatted' => $event->created_at ? $event->created_at->timezone('Asia/Riyadh')->format('H:i:s') : '-',
                'date_formatted' => $event->created_at ? $event->created_at->timezone('Asia/Riyadh')->format('Y-m-d') : '-',
                'created_at_human' => $event->created_at ? $event->created_at->timezone('Asia/Riyadh')->diffForHumans() : '-',
                'page_url' => $event->page_url,
                'payload' => $data,
            ];
        });

        return response()->json([
            'visitor_id' => $anchorEvent->visitor_id ?: $visitorId,
            'session_id' => $anchorEvent->session_id ?: $visitorId,
            'customer_id' => $anchorEvent->customer_id,
            'device_type' => $anchorEvent->device_type ?? 'desktop',
            'os' => $anchorEvent->os ?? 'OS',
            'browser' => $anchorEvent->browser ?? 'Browser',
            'country' => $anchorEvent->country ?? 'SA',
            'city' => $anchorEvent->city ?? 'Riyadh',
            'ip_address' => $anchorEvent->ip_address,
            'first_seen' => $firstSeenFormatted,
            'last_seen' => $lastSeenFormatted,
            'total_events' => $totalEvents,
            'total_spent' => number_format($totalPurchased, 2),
            'has_purchased' => $hasPurchased,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total_pages' => $totalPages,
                'total_events' => $totalEvents,
                'has_more' => $page < $totalPages,
                'next_page' => ($page < $totalPages) ? ($page + 1) : null,
                'from' => $totalEvents > 0 ? (($page - 1) * $perPage + 1) : 0,
                'to' => min($page * $perPage, $totalEvents),
            ],
            'timeline' => $formattedEvents,
        ]);
    }

    /**
     * Load More Events for Live Event Stream Table (Pagination AJAX)
     */
    public function loadMoreEvents(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('analytics.dashboard'), 403);

        $startDateStr = $request->get('start_date');
        $endDateStr = $request->get('end_date');
        $selectedEventFilter = $request->get('event_filter', 'all');
        $offset = intval($request->get('offset', 50));
        $limit = intval($request->get('limit', 50));

        $eventsQuery = TrackerEvent::query();

        if ($startDateStr && $endDateStr) {
            try {
                $startDate = Carbon::parse($startDateStr)->startOfDay();
                $endDate = Carbon::parse($endDateStr)->endOfDay();
                $eventsQuery->whereBetween('created_at', [$startDate, $endDate]);
            } catch (\Exception $e) {}
        }

        if ($selectedEventFilter && $selectedEventFilter !== 'all') {
            $eventsQuery->where('event_name', $selectedEventFilter);
        }

        $events = $eventsQuery->orderBy('created_at', 'DESC')
            ->skip($offset)
            ->take($limit)
            ->get();

        $formatted = $events->map(function ($event) {
            $badgeClass = match($event->event_name) {
                'purchase' => 'badge-event-purchase',
                'begin_checkout' => 'badge-event-begin_checkout',
                'add_payment_info' => 'badge-event-add_payment_info',
                'add_to_cart' => 'badge-event-add_to_cart',
                'remove_from_cart' => 'badge-event-remove_from_cart',
                'view_cart' => 'badge-event-view_cart',
                'view_item' => 'badge-event-view_item',
                'page_view' => 'badge-event-page_view',
                'time_on_page' => 'badge-event-time_on_page',
                'scroll_depth' => 'badge-event-scroll_depth',
                'session_start' => 'badge-event-session_start',
                default => 'badge-event-default'
            };

            $parsedUrl = parse_url($event->page_url, PHP_URL_PATH) ?? $event->page_url;
            $data = is_array($event->event_data) ? $event->event_data : (json_decode($event->event_data, true) ?? []);
            $eventDetail = null;

            if ($event->event_name === 'time_on_page') {
                $sec = intval($data['duration_seconds'] ?? $data['duration'] ?? $data['seconds'] ?? $data['time_seconds'] ?? $data['time'] ?? 0);
                $eventDetail = $sec >= 60 ? floor($sec / 60) . 'm ' . ($sec % 60) . 's' : $sec . 's';
            } elseif ($event->event_name === 'scroll_depth' && (isset($data['depth']) || isset($data['percent']))) {
                $eventDetail = ($data['depth'] ?? $data['percent']) . '%';
            } elseif (in_array($event->event_name, ['view_item', 'add_to_cart', 'remove_from_cart']) && !empty($data['product_name'])) {
                $eventDetail = $this->decodeProductName($data['product_name']);
            } elseif ($event->event_name === 'purchase' && !empty($data['order_id'])) {
                $eventDetail = $data['order_id'];
            }

            return [
                'id' => $event->id,
                'event_name' => $event->event_name,
                'badge_class' => $badgeClass,
                'event_detail' => $eventDetail,
                'page_url' => $event->page_url,
                'page_path' => $parsedUrl ?: '/',
                'visitor_id' => $event->visitor_id,
                'visitor_id_short' => substr($event->visitor_id, 0, 14),
                'customer_id' => $event->customer_id,
                'utm_source' => $event->utm_source,
                'utm_medium' => $event->utm_medium,
                'utm_campaign' => $event->utm_campaign,
                'city' => $event->city,
                'country' => $event->country ?? 'KSA',
                'device_type' => $event->device_type ?? 'desktop',
                'os' => $event->os ?? 'OS',
                'revenue' => floatval($event->revenue),
                'created_at_human' => $event->created_at ? $event->created_at->diffForHumans() : '-',
                'created_at_str' => $event->created_at ? $event->created_at->format('Y-m-d H:i:s') : '-',
            ];
        });

        return response()->json([
            'status' => 'success',
            'count' => $formatted->count(),
            'events' => $formatted,
            'next_offset' => $offset + $formatted->count(),
        ]);
    }

    // =========================================================================
    //  CUSTOMER RETENTION, UNIVERSAL CUSTOMER SEARCH & PAST ORDERS HISTORY
    // =========================================================================

    /**
     * Normalize payment channel slug into human-readable label.
     */
    private function formatPaymentChannelLabel(?string $channel): string
    {
        $ch = strtolower(trim((string) $channel));
        return match ($ch) {
            'cod', 'cash_on_delivery' => 'Cash on Delivery (COD)',
            'tabby', 'tabby_installments' => 'Tabby',
            'tamara' => 'Tamara',
            'payfort', 'aps' => 'Card (PayFort)',
            'paytabs' => 'Card (PayTabs)',
            'apple_pay', 'applepay' => 'Apple Pay',
            'stc_pay', 'stcpay' => 'STC Pay',
            'card', 'credit_card', 'stripe', 'mada', 'visa' => 'Credit / Debit Card',
            '' => 'Unassigned / Pending',
            default => ucfirst(str_replace('_', ' ', $ch)),
        };
    }

    /**
     * Determine whether an ec_orders + payments record represents a valid revenue order.
     * Excludes trash, cancelled, draft, and returned orders.
     */
    private function isValidRetentionOrder(?string $orderStatus, ?string $paymentStatus): bool
    {
        $os = strtolower(trim((string) $orderStatus));
        $ps = strtolower(trim((string) $paymentStatus));

        if (in_array($os, ['trash', 'cancelled', 'draft', 'returned'], true)) {
            return false;
        }

        return in_array($os, ['completed', 'processing', 'shipped', 'delivering', 'delivered'], true)
            || $ps === 'completed';
    }

    /**
     * Core aggregation engine shared by ajaxCustomerRetention and CSV export.
     */
    private function buildCustomerRetentionDataset(string $scope, Carbon $startDate, Carbon $endDate, int $minOrders = 2, int $topLimit = 150): array
    {
        $isPeriod = ($scope === 'period');
        $startTs = $startDate->timestamp;
        $endTs = $endDate->timestamp;

        // Fetch non-trash/non-draft orders with primary-key payment join (hits index)
        $rawOrders = DB::table('ec_orders as o')
            ->leftJoin('payments as p', 'p.id', '=', 'o.payment_id')
            ->whereNotIn('o.status', ['trash', 'draft'])
            ->select(
                'o.id',
                'o.user_id',
                'o.amount',
                'o.status as order_status',
                'o.created_at',
                'p.payment_channel',
                'p.status as payment_status'
            )
            ->orderBy('o.created_at', 'ASC')
            ->orderBy('o.id', 'ASC')
            ->get();

        $customers = [];
        $validOrderEvents = [];

        foreach ($rawOrders as $row) {
            $uid = intval($row->user_id);
            $cKey = $uid > 0 ? (string) $uid : ('order:' . $row->id);

            if (!isset($customers[$cKey])) {
                $customers[$cKey] = [
                    'key' => $cKey,
                    'user_id' => $uid,
                    'lifetime_orders' => 0,
                    'lifetime_spend' => 0.0,
                    'period_orders' => 0,
                    'period_spend' => 0.0,
                    'cancelled_orders' => 0,
                    'returned_orders' => 0,
                    'first_order_ts' => null,
                    'last_order_ts' => null,
                    'first_order_at' => null,
                    'last_order_at' => null,
                    'last_order_id' => intval($row->id),
                    'payment_counts' => [],
                ];
            }

            $os = strtolower(trim((string) $row->order_status));
            if ($os === 'cancelled') {
                $customers[$cKey]['cancelled_orders']++;
                continue;
            }
            if ($os === 'returned') {
                $customers[$cKey]['returned_orders']++;
                continue;
            }

            if (!$this->isValidRetentionOrder($os, $row->payment_status)) {
                continue;
            }

            $amt = floatval($row->amount);
            $ts = $row->created_at ? strtotime($row->created_at) : null;
            $isFirstEverForCustomer = ($customers[$cKey]['lifetime_orders'] === 0);

            $customers[$cKey]['lifetime_orders']++;
            $customers[$cKey]['lifetime_spend'] += $amt;
            $customers[$cKey]['last_order_id'] = intval($row->id);

            if ($ts) {
                if ($customers[$cKey]['first_order_ts'] === null || $ts < $customers[$cKey]['first_order_ts']) {
                    $customers[$cKey]['first_order_ts'] = $ts;
                    $customers[$cKey]['first_order_at'] = $row->created_at;
                }
                if ($customers[$cKey]['last_order_ts'] === null || $ts >= $customers[$cKey]['last_order_ts']) {
                    $customers[$cKey]['last_order_ts'] = $ts;
                    $customers[$cKey]['last_order_at'] = $row->created_at;
                }
            }

            $paySlug = strtolower(trim((string) ($row->payment_channel ?: 'cod')));
            $customers[$cKey]['payment_counts'][$paySlug] = ($customers[$cKey]['payment_counts'][$paySlug] ?? 0) + 1;

            $inPeriod = ($ts !== null && $ts >= $startTs && $ts <= $endTs);
            if ($inPeriod) {
                $customers[$cKey]['period_orders']++;
                $customers[$cKey]['period_spend'] += $amt;
            }

            if (!$isPeriod || $inPeriod) {
                $validOrderEvents[] = [
                    'cKey' => $cKey,
                    'amount' => $amt,
                    'ts' => $ts,
                    'is_first_ever' => $isFirstEverForCustomer,
                    'pay_slug' => $paySlug,
                ];
            }
        }

        // Compute KPIs, Frequency Buckets, Repeat Payment Preferences & Qualifying Repeat Customers
        $totalBuyers = 0;
        $repeatBuyers = 0;
        $vipBuyers = 0; // 3+ lifetime orders
        $totalValidOrders = 0;
        $repeatBuyerOrders = 0;
        $oneTimeBuyerOrders = 0;
        $totalRevenue = 0.0;
        $repeatRevenue = 0.0;
        $oneTimeRevenue = 0.0;
        $vipRevenue = 0.0;
        $repeatLifetimeLtvSum = 0.0;

        $repurchaseIntervals = [];
        $maxOrdersBySingle = 0;

        $freqBuckets = [
            '1 Order (One-Time)' => ['count' => 0, 'revenue' => 0.0],
            '2 Orders' => ['count' => 0, 'revenue' => 0.0],
            '3 Orders' => ['count' => 0, 'revenue' => 0.0],
            '4-5 Orders' => ['count' => 0, 'revenue' => 0.0],
            '6+ Orders (VIP)' => ['count' => 0, 'revenue' => 0.0],
        ];

        $qualifyingRepeatCustomers = [];

        foreach ($customers as $cKey => $c) {
            if ($c['lifetime_orders'] <= 0) {
                continue;
            }

            if ($isPeriod && $c['period_orders'] <= 0) {
                continue;
            }

            $activeOrders = $isPeriod ? $c['period_orders'] : $c['lifetime_orders'];
            $activeSpend = $isPeriod ? $c['period_spend'] : $c['lifetime_spend'];
            $lifeOrders = $c['lifetime_orders'];
            $lifeSpend = $c['lifetime_spend'];

            $totalBuyers++;
            $totalValidOrders += $activeOrders;
            $totalRevenue += $activeSpend;

            if ($lifeOrders > $maxOrdersBySingle) {
                $maxOrdersBySingle = $lifeOrders;
            }

            $isRepeatBuyer = ($lifeOrders >= 2);
            if ($isRepeatBuyer) {
                $repeatBuyers++;
                $repeatBuyerOrders += $activeOrders;
                $repeatRevenue += $activeSpend;
                $repeatLifetimeLtvSum += $lifeSpend;

                if ($c['first_order_ts'] && $c['last_order_ts'] && $lifeOrders > 1) {
                    $spanDays = max(0, ($c['last_order_ts'] - $c['first_order_ts']) / 86400.0);
                    $repurchaseIntervals[] = $spanDays / ($lifeOrders - 1);
                }
            } else {
                $oneTimeBuyerOrders += $activeOrders;
                $oneTimeRevenue += $activeSpend;
            }

            if ($lifeOrders >= 3) {
                $vipBuyers++;
                $vipRevenue += $activeSpend;
            }

            // Frequency distribution based on customer's lifetime order tier
            if ($lifeOrders === 1) {
                $freqBuckets['1 Order (One-Time)']['count']++;
                $freqBuckets['1 Order (One-Time)']['revenue'] += $activeSpend;
            } elseif ($lifeOrders === 2) {
                $freqBuckets['2 Orders']['count']++;
                $freqBuckets['2 Orders']['revenue'] += $activeSpend;
            } elseif ($lifeOrders === 3) {
                $freqBuckets['3 Orders']['count']++;
                $freqBuckets['3 Orders']['revenue'] += $activeSpend;
            } elseif ($lifeOrders <= 5) {
                $freqBuckets['4-5 Orders']['count']++;
                $freqBuckets['4-5 Orders']['revenue'] += $activeSpend;
            } else {
                $freqBuckets['6+ Orders (VIP)']['count']++;
                $freqBuckets['6+ Orders (VIP)']['revenue'] += $activeSpend;
            }

            if ($lifeOrders >= $minOrders) {
                $qualifyingRepeatCustomers[] = $c;
            }
        }

        // Trend & Repeat Payment Channel Breakdown
        $trendMap = [];
        $repeatPayCounts = [];
        $daysDiff = $startDate->diffInDays($endDate);

        foreach ($validOrderEvents as $ev) {
            $c = $customers[$ev['cKey']];
            $isRepeatOrder = !$ev['is_first_ever'];

            if ($ev['ts']) {
                if ($isPeriod) {
                    $tKey = ($daysDiff <= 1)
                        ? Carbon::createFromTimestamp($ev['ts'], 'Asia/Riyadh')->format('H:00')
                        : Carbon::createFromTimestamp($ev['ts'], 'Asia/Riyadh')->format('Y-m-d');
                } else {
                    $tKey = Carbon::createFromTimestamp($ev['ts'], 'Asia/Riyadh')->format('Y-m');
                }

                if (!isset($trendMap[$tKey])) {
                    $trendMap[$tKey] = [
                        'new_orders' => 0,
                        'returning_orders' => 0,
                        'new_revenue' => 0.0,
                        'returning_revenue' => 0.0,
                    ];
                }

                if ($isRepeatOrder) {
                    $trendMap[$tKey]['returning_orders']++;
                    $trendMap[$tKey]['returning_revenue'] += $ev['amount'];
                } else {
                    $trendMap[$tKey]['new_orders']++;
                    $trendMap[$tKey]['new_revenue'] += $ev['amount'];
                }
            }

            if ($c['lifetime_orders'] >= 2) {
                $label = $this->formatPaymentChannelLabel($ev['pay_slug']);
                $repeatPayCounts[$label] = ($repeatPayCounts[$label] ?? 0) + 1;
            }
        }

        ksort($trendMap);
        if (!$isPeriod && count($trendMap) > 18) {
            $trendMap = array_slice($trendMap, -18, 18, true);
        }
        arsort($repeatPayCounts);

        // Sort qualifying repeat buyers by Lifetime Spend (LTV) DESC, then Lifetime Orders DESC
        usort($qualifyingRepeatCustomers, function ($a, $b) use ($isPeriod) {
            if ($isPeriod) {
                if ($b['period_spend'] !== $a['period_spend']) {
                    return $b['period_spend'] <=> $a['period_spend'];
                }
            }
            if ($b['lifetime_spend'] !== $a['lifetime_spend']) {
                return $b['lifetime_spend'] <=> $a['lifetime_spend'];
            }
            return $b['lifetime_orders'] <=> $a['lifetime_orders'];
        });

        $totalMatchingRepeat = count($qualifyingRepeatCustomers);
        $slicedCustomers = $topLimit > 0 ? array_slice($qualifyingRepeatCustomers, 0, $topLimit) : $qualifyingRepeatCustomers;

        // Batch-fetch customer profiles & latest order addresses without row duplication
        $userIds = [];
        $lastOrderIds = [];
        foreach ($slicedCustomers as $sc) {
            if ($sc['user_id'] > 0) {
                $userIds[] = $sc['user_id'];
            }
            if ($sc['last_order_id'] > 0) {
                $lastOrderIds[] = $sc['last_order_id'];
            }
        }

        $customerProfiles = [];
        if (!empty($userIds)) {
            $rows = DB::table('ec_customers')
                ->whereIn('id', array_unique($userIds))
                ->select('id', 'name', 'email', 'phone', 'created_at')
                ->get();
            foreach ($rows as $r) {
                $customerProfiles[intval($r->id)] = $r;
            }
        }

        $addressByOrder = [];
        if (!empty($lastOrderIds)) {
            $addrRows = DB::table('ec_order_addresses')
                ->whereIn('order_id', array_unique($lastOrderIds))
                ->select('order_id', 'name', 'phone', 'email', 'city', 'type')
                ->get();
            foreach ($addrRows as $ar) {
                $oid = intval($ar->order_id);
                // Prefer shipping_address if present, otherwise billing_address
                if (!isset($addressByOrder[$oid]) || $ar->type === 'shipping_address') {
                    $addressByOrder[$oid] = $ar;
                }
            }
        }

        $nowTs = Carbon::now('Asia/Riyadh')->timestamp;
        $formattedTopCustomers = [];
        foreach ($slicedCustomers as $idx => $sc) {
            $prof = $sc['user_id'] > 0 ? ($customerProfiles[$sc['user_id']] ?? null) : null;
            $addr = $addressByOrder[$sc['last_order_id']] ?? null;

            $name = trim((string) ($prof->name ?? $addr->name ?? 'Guest Customer'));
            $phone = trim((string) ($prof->phone ?? $addr->phone ?? ''));
            $email = trim((string) ($prof->email ?? $addr->email ?? ''));
            $city = trim((string) ($addr->city ?? 'KSA'));

            $payCounts = $sc['payment_counts'];
            arsort($payCounts);
            $topPaySlug = array_key_first($payCounts) ?: 'cod';
            $preferredPayment = $this->formatPaymentChannelLabel($topPaySlug);

            $ltvSpend = round($sc['lifetime_spend'], 2);
            $lifeOrders = $sc['lifetime_orders'];
            $aov = $lifeOrders > 0 ? round($ltvSpend / $lifeOrders, 2) : 0.0;

            $avgCycleDays = null;
            if ($sc['first_order_ts'] && $sc['last_order_ts'] && $lifeOrders > 1) {
                $avgCycleDays = round(max(0, ($sc['last_order_ts'] - $sc['first_order_ts']) / 86400.0) / ($lifeOrders - 1), 1);
            }

            $daysSinceLast = $sc['last_order_ts']
                ? intval(floor(max(0, ($nowTs - $sc['last_order_ts']) / 86400.0)))
                : null;

            if ($lifeOrders >= 5) {
                $tier = 'VIP (5+)';
                $tierClass = 'best-seller';
            } elseif ($daysSinceLast !== null && $daysSinceLast > 120) {
                $tier = 'Inactive >120d';
                $tierClass = 'recovery-flow';
            } elseif ($lifeOrders >= 3) {
                $tier = 'Loyal (3-4)';
                $tierClass = 'high-converter';
            } else {
                $tier = 'Repeat (2)';
                $tierClass = 'active';
            }

            $formattedTopCustomers[] = [
                'rank' => $idx + 1,
                'customer_key' => $sc['key'],
                'customer_id' => $sc['user_id'] > 0 ? $sc['user_id'] : null,
                'name' => $name ?: 'Customer',
                'phone' => $phone ?: '-',
                'email' => $email ?: '-',
                'city' => $city ?: 'KSA',
                'lifetime_orders' => $lifeOrders,
                'ltv_spend' => $ltvSpend,
                'ltv_spend_formatted' => number_format($ltvSpend, 2) . ' SAR',
                'aov' => $aov,
                'aov_formatted' => number_format($aov, 2) . ' SAR',
                'period_orders' => $sc['period_orders'],
                'period_spend' => round($sc['period_spend'], 2),
                'period_spend_formatted' => number_format($sc['period_spend'], 2) . ' SAR',
                'cancelled_orders' => $sc['cancelled_orders'],
                'returned_orders' => $sc['returned_orders'],
                'preferred_payment' => $preferredPayment,
                'first_order_date' => $sc['first_order_at'] ? Carbon::parse($sc['first_order_at'])->timezone('Asia/Riyadh')->format('Y-m-d') : '-',
                'last_order_date' => $sc['last_order_at'] ? Carbon::parse($sc['last_order_at'])->timezone('Asia/Riyadh')->format('Y-m-d') : '-',
                'days_since_last' => $daysSinceLast,
                'avg_cycle_days' => $avgCycleDays,
                'tier' => $tier,
                'tier_class' => $tierClass,
            ];
        }

        $repeatRatePct = $totalBuyers > 0 ? round(($repeatBuyers / $totalBuyers) * 100, 1) : 0.0;
        $repeatOrderSharePct = $totalValidOrders > 0 ? round(($repeatBuyerOrders / $totalValidOrders) * 100, 1) : 0.0;
        $repeatRevSharePct = $totalRevenue > 0 ? round(($repeatRevenue / $totalRevenue) * 100, 1) : 0.0;
        $vipRevSharePct = $totalRevenue > 0 ? round(($vipRevenue / $totalRevenue) * 100, 1) : 0.0;

        $repeatAov = $repeatBuyerOrders > 0 ? round($repeatRevenue / $repeatBuyerOrders, 2) : 0.0;
        $firstTimeAov = $oneTimeBuyerOrders > 0 ? round($oneTimeRevenue / $oneTimeBuyerOrders, 2) : 0.0;
        $storeAvgLtv = $totalBuyers > 0 ? round($totalRevenue / $totalBuyers, 2) : 0.0;
        $repeatAvgLtv = $repeatBuyers > 0 ? round($repeatLifetimeLtvSum / $repeatBuyers, 2) : 0.0;
        $avgRepurchaseDays = !empty($repurchaseIntervals)
            ? round(array_sum($repurchaseIntervals) / count($repurchaseIntervals), 1)
            : 0.0;

        // Format Repeat Payment Gateways list
        $totalRepeatPayEvents = array_sum($repeatPayCounts);
        $palette = ['#10b981', '#38bdf8', '#818cf8', '#f59e0b', '#ec4899', '#a855f7', '#64748b'];
        $formattedRepeatPayments = [];
        $cIdx = 0;
        foreach ($repeatPayCounts as $pName => $cnt) {
            $formattedRepeatPayments[] = [
                'name' => $pName,
                'count' => $cnt,
                'percentage' => $totalRepeatPayEvents > 0 ? round(($cnt / $totalRepeatPayEvents) * 100, 1) : 0,
                'color' => $palette[$cIdx % count($palette)],
            ];
            $cIdx++;
        }

        // Format Frequency Buckets
        $formattedFreq = [];
        foreach ($freqBuckets as $bLabel => $bData) {
            $formattedFreq[] = [
                'label' => $bLabel,
                'buyers' => $bData['count'],
                'buyer_pct' => $totalBuyers > 0 ? round(($bData['count'] / $totalBuyers) * 100, 1) : 0,
                'revenue' => round($bData['revenue'], 2),
                'revenue_formatted' => number_format($bData['revenue'], 2) . ' SAR',
                'revenue_pct' => $totalRevenue > 0 ? round(($bData['revenue'] / $totalRevenue) * 100, 1) : 0,
            ];
        }

        return [
            'scope' => $isPeriod ? 'period' : 'lifetime',
            'min_orders' => $minOrders,
            'date_range' => [
                'start' => $startDate->format('Y-m-d'),
                'end' => $endDate->format('Y-m-d'),
            ],
            'kpis' => [
                'total_buyers' => $totalBuyers,
                'total_buyers_formatted' => number_format($totalBuyers),
                'repeat_buyers' => $repeatBuyers,
                'repeat_buyers_formatted' => number_format($repeatBuyers),
                'one_time_buyers' => max(0, $totalBuyers - $repeatBuyers),
                'one_time_buyers_formatted' => number_format(max(0, $totalBuyers - $repeatBuyers)),
                'repeat_rate_pct' => $repeatRatePct,
                'total_valid_orders' => $totalValidOrders,
                'total_valid_orders_formatted' => number_format($totalValidOrders),
                'repeat_buyer_orders' => $repeatBuyerOrders,
                'repeat_buyer_orders_formatted' => number_format($repeatBuyerOrders),
                'one_time_buyer_orders' => $oneTimeBuyerOrders,
                'one_time_buyer_orders_formatted' => number_format($oneTimeBuyerOrders),
                'repeat_order_share_pct' => $repeatOrderSharePct,
                'total_revenue' => round($totalRevenue, 2),
                'total_revenue_formatted' => number_format($totalRevenue, 2) . ' SAR',
                'repeat_revenue' => round($repeatRevenue, 2),
                'repeat_revenue_formatted' => number_format($repeatRevenue, 2) . ' SAR',
                'one_time_revenue' => round($oneTimeRevenue, 2),
                'one_time_revenue_formatted' => number_format($oneTimeRevenue, 2) . ' SAR',
                'repeat_revenue_share_pct' => $repeatRevSharePct,
                'repeat_aov' => $repeatAov,
                'repeat_aov_formatted' => number_format($repeatAov, 2) . ' SAR',
                'first_time_aov' => $firstTimeAov,
                'first_time_aov_formatted' => number_format($firstTimeAov, 2) . ' SAR',
                'store_avg_ltv' => $storeAvgLtv,
                'store_avg_ltv_formatted' => number_format($storeAvgLtv, 2) . ' SAR',
                'repeat_avg_ltv' => $repeatAvgLtv,
                'repeat_avg_ltv_formatted' => number_format($repeatAvgLtv, 2) . ' SAR',
                'avg_repurchase_days' => $avgRepurchaseDays,
                'vip_buyers' => $vipBuyers,
                'vip_buyers_formatted' => number_format($vipBuyers),
                'vip_revenue' => round($vipRevenue, 2),
                'vip_revenue_formatted' => number_format($vipRevenue, 2) . ' SAR',
                'vip_revenue_share_pct' => $vipRevSharePct,
                'max_orders_single_buyer' => $maxOrdersBySingle,
            ],
            'trend' => [
                'granularity' => $isPeriod ? ($daysDiff <= 1 ? 'hourly' : 'daily') : 'monthly',
                'labels' => array_keys($trendMap),
                'new_orders' => array_column($trendMap, 'new_orders'),
                'returning_orders' => array_column($trendMap, 'returning_orders'),
                'new_revenue' => array_map(fn ($v) => round($v, 2), array_column($trendMap, 'new_revenue')),
                'returning_revenue' => array_map(fn ($v) => round($v, 2), array_column($trendMap, 'returning_revenue')),
            ],
            'frequency_buckets' => $formattedFreq,
            'repeat_payment_methods' => $formattedRepeatPayments,
            'total_matching_repeat_customers' => $totalMatchingRepeat,
            'top_customers' => $formattedTopCustomers,
        ];
    }

    /**
     * AJAX Unit 8: Customer Retention & Repeat Buyers Tab (Defaults to Lifetime)
     */
    public function ajaxCustomerRetention(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('analytics.dashboard'), 403);

        [$startDate, $endDate] = $this->parseDateRange($request);
        $scope = $request->get('scope', 'lifetime') === 'period' ? 'period' : 'lifetime';
        $minOrders = max(2, min(20, intval($request->get('min_orders', 2))));

        $data = $this->buildCustomerRetentionDataset($scope, $startDate, $endDate, $minOrders, 150);

        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }

    /**
     * Universal Customer Search: Finds ANY customer (repeat, 1-time, cancelled, or 0-order)
     * by Name, Phone (05... / 9665... / +9665...), Email, Customer ID, or Order Code.
     */
    public function ajaxCustomerSearch(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('analytics.dashboard'), 403);

        $q = trim((string) $request->get('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json([
                'status' => 'success',
                'query' => $q,
                'results' => [],
            ]);
        }

        $cleanCode = ltrim($q, '#');
        $digits = preg_replace('/[^\d]/', '', $q);
        // Normalized trailing Saudi mobile digits (e.g. 5XXXXXXXX)
        $phoneTail = (strlen($digits) >= 7) ? substr($digits, -9) : $digits;

        $matchedUserIds = [];
        $guestOrderIds = [];

        // 1. Search registered customers in ec_customers
        $custQuery = DB::table('ec_customers')
            ->select('id')
            ->where(function ($sub) use ($q, $digits, $phoneTail) {
                $sub->where('name', 'LIKE', '%' . $q . '%')
                    ->orWhere('email', 'LIKE', '%' . $q . '%')
                    ->orWhere('phone', 'LIKE', '%' . $q . '%');

                if ($phoneTail !== '' && strlen($phoneTail) >= 4) {
                    $sub->orWhere('phone', 'LIKE', '%' . $phoneTail . '%');
                }
                if ($digits !== '' && ctype_digit($q)) {
                    $sub->orWhere('id', intval($q));
                }
            })
            ->limit(30)
            ->pluck('id')
            ->toArray();

        foreach ($custQuery as $cid) {
            $matchedUserIds[intval($cid)] = true;
        }

        // 2. Search by Order Code in ec_orders
        $orderMatches = DB::table('ec_orders')
            ->whereNotIn('status', ['trash', 'draft'])
            ->where(function ($sub) use ($q, $cleanCode) {
                $sub->where('code', 'LIKE', '%' . $q . '%')
                    ->orWhere('code', 'LIKE', '%' . $cleanCode . '%');
                if (ctype_digit($cleanCode)) {
                    $sub->orWhere('id', intval($cleanCode));
                }
            })
            ->select('id', 'user_id')
            ->limit(20)
            ->get();

        foreach ($orderMatches as $om) {
            if (intval($om->user_id) > 0) {
                $matchedUserIds[intval($om->user_id)] = true;
            } else {
                $guestOrderIds[intval($om->id)] = true;
            }
        }

        // 3. Search shipping/billing recipient name, phone, or email in ec_order_addresses
        if (count($matchedUserIds) < 25) {
            $addrOrderIds = DB::table('ec_order_addresses')
                ->where(function ($sub) use ($q, $phoneTail) {
                    $sub->where('name', 'LIKE', '%' . $q . '%')
                        ->orWhere('phone', 'LIKE', '%' . $q . '%')
                        ->orWhere('email', 'LIKE', '%' . $q . '%');
                    if ($phoneTail !== '' && strlen($phoneTail) >= 5) {
                        $sub->orWhere('phone', 'LIKE', '%' . $phoneTail . '%');
                    }
                })
                ->orderByDesc('id')
                ->limit(30)
                ->pluck('order_id')
                ->toArray();

            if (!empty($addrOrderIds)) {
                $linkedOrders = DB::table('ec_orders')
                    ->whereIn('id', array_unique($addrOrderIds))
                    ->whereNotIn('status', ['trash', 'draft'])
                    ->select('id', 'user_id')
                    ->get();
                foreach ($linkedOrders as $lo) {
                    if (intval($lo->user_id) > 0) {
                        $matchedUserIds[intval($lo->user_id)] = true;
                    } else {
                        $guestOrderIds[intval($lo->id)] = true;
                    }
                }
            }
        }

        $userIds = array_slice(array_keys($matchedUserIds), 0, 25);
        $gOrderIds = array_slice(array_keys($guestOrderIds), 0, 10);

        if (empty($userIds) && empty($gOrderIds)) {
            return response()->json([
                'status' => 'success',
                'query' => $q,
                'results' => [],
            ]);
        }

        // Fetch profiles
        $profiles = [];
        if (!empty($userIds)) {
            $pRows = DB::table('ec_customers')
                ->whereIn('id', $userIds)
                ->select('id', 'name', 'email', 'phone', 'created_at')
                ->get();
            foreach ($pRows as $pr) {
                $profiles[intval($pr->id)] = $pr;
            }
        }

        // Fetch all orders for matched customers/guests
        $ordersQuery = DB::table('ec_orders as o')
            ->leftJoin('payments as p', 'p.id', '=', 'o.payment_id')
            ->whereNotIn('o.status', ['trash', 'draft'])
            ->select(
                'o.id',
                'o.code',
                'o.user_id',
                'o.amount',
                'o.status as order_status',
                'o.created_at',
                'p.payment_channel',
                'p.status as payment_status'
            )
            ->where(function ($w) use ($userIds, $gOrderIds) {
                if (!empty($userIds)) {
                    $w->whereIn('o.user_id', $userIds);
                }
                if (!empty($gOrderIds)) {
                    $w->orWhereIn('o.id', $gOrderIds);
                }
            })
            ->orderByDesc('o.id')
            ->get();

        $statsByKey = [];
        foreach ($userIds as $uid) {
            $pr = $profiles[$uid] ?? null;
            $statsByKey[(string) $uid] = [
                'customer_key' => (string) $uid,
                'customer_id' => $uid,
                'name' => $pr->name ?? 'Customer #' . $uid,
                'phone' => $pr->phone ?: '-',
                'email' => $pr->email ?: '-',
                'registered_at' => $pr && $pr->created_at ? Carbon::parse($pr->created_at)->timezone('Asia/Riyadh')->format('Y-m-d') : '-',
                'valid_orders' => 0,
                'total_records' => 0,
                'cancelled_orders' => 0,
                'returned_orders' => 0,
                'failed_orders' => 0,
                'ltv_spend' => 0.0,
                'last_order_id' => null,
                'last_order_date' => '-',
                'last_order_code' => null,
            ];
        }

        $latestOrderIds = [];
        foreach ($ordersQuery as $ord) {
            $uid = intval($ord->user_id);
            $k = $uid > 0 ? (string) $uid : ('order:' . $ord->id);

            if (!isset($statsByKey[$k])) {
                $statsByKey[$k] = [
                    'customer_key' => $k,
                    'customer_id' => $uid > 0 ? $uid : null,
                    'name' => 'Guest Customer',
                    'phone' => '-',
                    'email' => '-',
                    'registered_at' => '-',
                    'valid_orders' => 0,
                    'total_records' => 0,
                    'cancelled_orders' => 0,
                    'returned_orders' => 0,
                    'failed_orders' => 0,
                    'ltv_spend' => 0.0,
                    'last_order_id' => null,
                    'last_order_date' => '-',
                    'last_order_code' => null,
                ];
            }

            $statsByKey[$k]['total_records']++;
            if ($statsByKey[$k]['last_order_id'] === null) {
                $statsByKey[$k]['last_order_id'] = intval($ord->id);
                $statsByKey[$k]['last_order_code'] = $ord->code ?: ('#' . $ord->id);
                $statsByKey[$k]['last_order_date'] = $ord->created_at
                    ? Carbon::parse($ord->created_at)->timezone('Asia/Riyadh')->format('Y-m-d')
                    : '-';
                $latestOrderIds[] = intval($ord->id);
            }

            $os = strtolower(trim((string) $ord->order_status));
            if ($os === 'cancelled') {
                $statsByKey[$k]['cancelled_orders']++;
            } elseif ($os === 'returned') {
                $statsByKey[$k]['returned_orders']++;
            } elseif ($this->isValidRetentionOrder($os, $ord->payment_status)) {
                $statsByKey[$k]['valid_orders']++;
                $statsByKey[$k]['ltv_spend'] += floatval($ord->amount);
            } else {
                $statsByKey[$k]['failed_orders']++;
            }
        }

        // Enrich city / guest contact details from latest order address
        $addrMap = [];
        if (!empty($latestOrderIds)) {
            $aRows = DB::table('ec_order_addresses')
                ->whereIn('order_id', array_unique($latestOrderIds))
                ->select('order_id', 'name', 'phone', 'email', 'city', 'type')
                ->get();
            foreach ($aRows as $ar) {
                $oid = intval($ar->order_id);
                if (!isset($addrMap[$oid]) || $ar->type === 'shipping_address') {
                    $addrMap[$oid] = $ar;
                }
            }
        }

        $results = [];
        foreach ($statsByKey as $item) {
            $addr = $item['last_order_id'] ? ($addrMap[$item['last_order_id']] ?? null) : null;
            if (($item['name'] === 'Guest Customer' || $item['name'] === '') && $addr && !empty($addr->name)) {
                $item['name'] = $addr->name;
            }
            if ($item['phone'] === '-' && $addr && !empty($addr->phone)) {
                $item['phone'] = $addr->phone;
            }
            if ($item['email'] === '-' && $addr && !empty($addr->email)) {
                $item['email'] = $addr->email;
            }
            $item['city'] = ($addr && !empty($addr->city)) ? $addr->city : 'KSA';

            $ltv = round($item['ltv_spend'], 2);
            $aov = $item['valid_orders'] > 0 ? round($ltv / $item['valid_orders'], 2) : 0.0;
            $item['ltv_spend'] = $ltv;
            $item['ltv_spend_formatted'] = number_format($ltv, 2) . ' SAR';
            $item['aov'] = $aov;
            $item['aov_formatted'] = number_format($aov, 2) . ' SAR';

            $results[] = $item;
        }

        usort($results, function ($a, $b) {
            if ($b['valid_orders'] !== $a['valid_orders']) {
                return $b['valid_orders'] <=> $a['valid_orders'];
            }
            return $b['total_records'] <=> $a['total_records'];
        });

        return response()->json([
            'status' => 'success',
            'query' => $q,
            'count' => count($results),
            'results' => $results,
        ]);
    }

    /**
     * Fetch complete Past Orders & Line Items History for ANY Customer (repeat, 1-time, or guest).
     */
    public function ajaxCustomerOrders(Request $request, string $customerKey)
    {
        abort_unless(auth()->user()->hasPermission('analytics.dashboard'), 403);

        $isGuestOrder = str_starts_with($customerKey, 'order:');
        $customerProfile = null;

        if ($isGuestOrder) {
            $guestOrderId = intval(substr($customerKey, 6));
            $ordersRaw = DB::table('ec_orders as o')
                ->leftJoin('payments as p', 'p.id', '=', 'o.payment_id')
                ->where('o.id', $guestOrderId)
                ->whereNotIn('o.status', ['trash', 'draft'])
                ->select(
                    'o.id',
                    'o.code',
                    'o.user_id',
                    'o.amount',
                    'o.sub_total',
                    'o.tax_amount',
                    'o.shipping_amount',
                    'o.discount_amount',
                    'o.coupon_code',
                    'o.status as order_status',
                    'o.created_at',
                    'p.payment_channel',
                    'p.status as payment_status',
                    'p.charge_id',
                    'p.refunded_amount'
                )
                ->orderByDesc('o.id')
                ->get();
        } else {
            $customerId = intval($customerKey);
            $customerProfile = DB::table('ec_customers')
                ->where('id', $customerId)
                ->select('id', 'name', 'email', 'phone', 'status', 'created_at')
                ->first();

            $ordersRaw = DB::table('ec_orders as o')
                ->leftJoin('payments as p', 'p.id', '=', 'o.payment_id')
                ->where('o.user_id', $customerId)
                ->whereNotIn('o.status', ['trash', 'draft'])
                ->select(
                    'o.id',
                    'o.code',
                    'o.user_id',
                    'o.amount',
                    'o.sub_total',
                    'o.tax_amount',
                    'o.shipping_amount',
                    'o.discount_amount',
                    'o.coupon_code',
                    'o.status as order_status',
                    'o.created_at',
                    'p.payment_channel',
                    'p.status as payment_status',
                    'p.charge_id',
                    'p.refunded_amount'
                )
                ->orderByDesc('o.id')
                ->get();
        }

        if (!$customerProfile && $ordersRaw->isEmpty()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Customer not found.',
            ], 404);
        }

        $orderIds = $ordersRaw->pluck('id')->map(fn ($id) => intval($id))->toArray();

        // Batch-fetch line items from ec_order_product
        $itemsByOrder = [];
        if (!empty($orderIds)) {
            $prodRows = DB::table('ec_order_product')
                ->whereIn('order_id', $orderIds)
                ->select('order_id', 'product_id', 'product_name', 'qty', 'price', 'is_gift')
                ->get();
            foreach ($prodRows as $pr) {
                $oid = intval($pr->order_id);
                $itemsByOrder[$oid][] = [
                    'product_id' => $pr->product_id,
                    'name' => $this->decodeProductName($pr->product_name),
                    'qty' => intval($pr->qty),
                    'price' => floatval($pr->price),
                    'price_formatted' => number_format(floatval($pr->price), 2) . ' SAR',
                    'is_gift' => intval($pr->is_gift ?? 0) === 1,
                ];
            }
        }

        // Batch-fetch shipping/billing addresses from ec_order_addresses
        $addressesByOrder = [];
        if (!empty($orderIds)) {
            $addrRows = DB::table('ec_order_addresses')
                ->whereIn('order_id', $orderIds)
                ->select('order_id', 'name', 'phone', 'email', 'city', 'state', 'address', 'type')
                ->get();
            foreach ($addrRows as $ar) {
                $oid = intval($ar->order_id);
                if (!isset($addressesByOrder[$oid]) || $ar->type === 'shipping_address') {
                    $addressesByOrder[$oid] = $ar;
                }
            }
        }

        $validOrders = 0;
        $cancelledOrders = 0;
        $returnedOrders = 0;
        $failedAttempts = 0;
        $ltvSpend = 0.0;
        $payChannelCounts = [];
        $validTimestamps = [];

        $latestAddr = !empty($orderIds) ? ($addressesByOrder[$orderIds[0]] ?? reset($addressesByOrder)) : null;

        $formattedOrders = [];
        foreach ($ordersRaw as $ord) {
            $oid = intval($ord->id);
            $os = strtolower(trim((string) $ord->order_status));
            $ps = strtolower(trim((string) $ord->payment_status));
            $isValid = $this->isValidRetentionOrder($os, $ps);
            $amt = floatval($ord->amount);

            if ($isValid) {
                $validOrders++;
                $ltvSpend += $amt;
                $pSlug = strtolower(trim((string) ($ord->payment_channel ?: 'cod')));
                $payChannelCounts[$pSlug] = ($payChannelCounts[$pSlug] ?? 0) + 1;
                if ($ord->created_at) {
                    $validTimestamps[] = strtotime($ord->created_at);
                }
                $categoryBadge = 'valid';
            } elseif ($os === 'cancelled') {
                $cancelledOrders++;
                $categoryBadge = 'cancelled';
            } elseif ($os === 'returned') {
                $returnedOrders++;
                $categoryBadge = 'returned';
            } else {
                $failedAttempts++;
                $categoryBadge = 'failed';
            }

            $addr = $addressesByOrder[$oid] ?? null;
            $items = $itemsByOrder[$oid] ?? [];

            $formattedOrders[] = [
                'id' => $oid,
                'code' => $ord->code ?: ('#' . $oid),
                'admin_url' => url('/admin/ecommerce/orders/edit/' . $oid),
                'date_formatted' => $ord->created_at
                    ? Carbon::parse($ord->created_at)->timezone('Asia/Riyadh')->format('Y-m-d H:i')
                    : '-',
                'date_human' => $ord->created_at
                    ? Carbon::parse($ord->created_at)->timezone('Asia/Riyadh')->diffForHumans()
                    : '-',
                'amount' => round($amt, 2),
                'amount_formatted' => number_format($amt, 2) . ' SAR',
                'discount_amount' => floatval($ord->discount_amount ?? 0),
                'coupon_code' => $ord->coupon_code,
                'order_status' => $os ?: 'pending',
                'payment_channel' => $this->formatPaymentChannelLabel($ord->payment_channel),
                'payment_status' => $ps ?: 'N/A',
                'charge_id' => $ord->charge_id,
                'is_valid_revenue' => $isValid,
                'category' => $categoryBadge,
                'city' => ($addr && !empty($addr->city)) ? $addr->city : '-',
                'shipping_address' => ($addr && !empty($addr->address)) ? $addr->address : '-',
                'recipient_name' => ($addr && !empty($addr->name)) ? $addr->name : '-',
                'recipient_phone' => ($addr && !empty($addr->phone)) ? $addr->phone : '-',
                'items_count' => array_sum(array_column($items, 'qty')) ?: count($items),
                'items' => $items,
            ];
        }

        sort($validTimestamps);
        $firstValidDate = !empty($validTimestamps)
            ? Carbon::createFromTimestamp($validTimestamps[0], 'Asia/Riyadh')->format('Y-m-d')
            : '-';
        $lastValidDate = !empty($validTimestamps)
            ? Carbon::createFromTimestamp(end($validTimestamps), 'Asia/Riyadh')->format('Y-m-d')
            : '-';

        $avgCycleDays = null;
        if (count($validTimestamps) > 1) {
            $spanDays = max(0, (end($validTimestamps) - $validTimestamps[0]) / 86400.0);
            $avgCycleDays = round($spanDays / (count($validTimestamps) - 1), 1);
        }

        arsort($payChannelCounts);
        $topPay = !empty($payChannelCounts)
            ? $this->formatPaymentChannelLabel(array_key_first($payChannelCounts))
            : '-';

        $aov = $validOrders > 0 ? round($ltvSpend / $validOrders, 2) : 0.0;

        return response()->json([
            'status' => 'success',
            'customer' => [
                'customer_key' => $customerKey,
                'id' => $customerProfile->id ?? null,
                'name' => $customerProfile->name ?? ($latestAddr->name ?? 'Guest Customer'),
                'phone' => $customerProfile->phone ?: ($latestAddr->phone ?? '-'),
                'email' => $customerProfile->email ?: ($latestAddr->email ?? '-'),
                'city' => ($latestAddr && !empty($latestAddr->city)) ? $latestAddr->city : 'KSA',
                'registered_at' => ($customerProfile && $customerProfile->created_at)
                    ? Carbon::parse($customerProfile->created_at)->timezone('Asia/Riyadh')->format('Y-m-d')
                    : '-',
            ],
            'summary' => [
                'ltv_spend' => round($ltvSpend, 2),
                'ltv_spend_formatted' => number_format($ltvSpend, 2) . ' SAR',
                'aov' => $aov,
                'aov_formatted' => number_format($aov, 2) . ' SAR',
                'valid_orders' => $validOrders,
                'cancelled_orders' => $cancelledOrders,
                'returned_orders' => $returnedOrders,
                'failed_attempts' => $failedAttempts,
                'total_records' => count($formattedOrders),
                'preferred_payment' => $topPay,
                'first_order_date' => $firstValidDate,
                'last_order_date' => $lastValidDate,
                'avg_cycle_days' => $avgCycleDays,
            ],
            'orders' => $formattedOrders,
        ]);
    }

    /**
     * Export Analytics Data to Streaming CSV (UTF-8 BOM for Excel compatibility)
     */
    public function export(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('analytics.dashboard'), 403);

        [$startDate, $endDate, $startDateStr, $endDateStr] = $this->parseDateRange($request);
        $exportType = $request->get('type', 'abandoned_carts');
        $retentionScope = $request->get('scope', 'lifetime') === 'period' ? 'period' : 'lifetime';

        $filename = ($exportType === 'customer_retention' && $retentionScope === 'lifetime')
            ? sprintf('analytics_customer_retention_lifetime_%s.csv', Carbon::now('Asia/Riyadh')->format('Ymd'))
            : sprintf(
                'analytics_%s_%s_to_%s.csv',
                $exportType,
                $startDate->format('Ymd'),
                $endDate->format('Ymd')
            );

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->streamDownload(function () use ($exportType, $retentionScope, $startDate, $endDate, $request) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM so Microsoft Excel renders Arabic/special characters correctly
            fputs($handle, "\xEF\xBB\xBF");

            switch ($exportType) {
                case 'abandoned_carts':
                    $this->exportAbandonedCarts($handle, $startDate, $endDate);
                    break;
                case 'orders':
                    $this->exportOrdersRevenue($handle, $startDate, $endDate);
                    break;
                case 'marketing':
                    $this->exportMarketingAttribution($handle, $startDate, $endDate);
                    break;
                case 'products':
                    $this->exportProductsPerformance($handle, $startDate, $endDate);
                    break;
                case 'customer_retention':
                    $minOrders = max(2, intval($request->get('min_orders', 2)));
                    $this->exportCustomerRetention($handle, $retentionScope, $startDate, $endDate, $minOrders);
                    break;
                case 'events':
                    $this->exportRawEvents($handle, $startDate, $endDate, $request->get('event_filter', 'all'));
                    break;
                default:
                    fputcsv($handle, ['Error', 'Invalid export type requested']);
            }

            fclose($handle);
        }, $filename, $headers);
    }

    /**
     * Export Repeat Customers & Retention Leaderboard (All matching rows)
     */
    private function exportCustomerRetention($handle, string $scope, Carbon $startDate, Carbon $endDate, int $minOrders = 2): void
    {
        fputcsv($handle, [
            'Rank',
            'Customer ID',
            'Customer Name',
            'Phone',
            'Email',
            'City',
            'Loyalty Tier',
            'Valid Lifetime Orders',
            'Total Spend LTV (SAR)',
            'Avg Order Value AOV (SAR)',
            'Orders in Selected Date Range',
            'Spend in Selected Date Range (SAR)',
            'Preferred Payment Method',
            'First Order Date',
            'Last Order Date',
            'Avg Days Between Orders',
            'Days Since Last Order',
            'Cancelled Orders',
            'Returned Orders',
        ]);

        $dataset = $this->buildCustomerRetentionDataset($scope, $startDate, $endDate, $minOrders, 0);

        foreach ($dataset['top_customers'] as $row) {
            fputcsv($handle, [
                $row['rank'],
                $row['customer_id'] ?: 'Guest',
                $row['name'],
                $row['phone'] !== '-' ? ("\t" . $row['phone']) : '-',
                $row['email'],
                $row['city'],
                $row['tier'],
                $row['lifetime_orders'],
                number_format($row['ltv_spend'], 2, '.', ''),
                number_format($row['aov'], 2, '.', ''),
                $row['period_orders'],
                number_format($row['period_spend'], 2, '.', ''),
                $row['preferred_payment'],
                $row['first_order_date'],
                $row['last_order_date'],
                $row['avg_cycle_days'] !== null ? $row['avg_cycle_days'] : '-',
                $row['days_since_last'] !== null ? $row['days_since_last'] : '-',
                $row['cancelled_orders'],
                $row['returned_orders'],
            ]);
        }
    }

    /**
     * 1. Export Abandoned Carts / Leads
     */
    private function exportAbandonedCarts($handle, Carbon $startDate, Carbon $endDate): void
    {
        fputcsv($handle, [
            'Customer Name',
            'Phone',
            'Email',
            'Drop-off Stage',
            'Cart Value (SAR)',
            'Items Count',
            'Products in Cart',
            'City',
            'Device',
            'Traffic Source',
            'Recovery Sent',
            'Last Active Time (AST)',
            'Session ID',
            'Visitor ID'
        ]);

        // Find purchased sessions and phones
        $purchasedRows = DB::table('tracker_events')
            ->where('event_name', 'purchase')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->select('session_id', 'customer_phone')
            ->get();

        $purchasedSessions = [];
        $purchasedPhones = [];
        foreach ($purchasedRows as $pr) {
            if (!empty($pr->session_id)) $purchasedSessions[$pr->session_id] = true;
            if (!empty($pr->customer_phone)) $purchasedPhones[$pr->customer_phone] = true;
        }

        $recoverySent = array_flip(DB::table('tracker_recovery_logs')
            ->where('status', 'sent')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->pluck('session_id')
            ->toArray());

        $checkoutEvents = DB::table('tracker_events')
            ->whereIn('event_name', ['begin_checkout', 'verify_otp'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->select('session_id', 'visitor_id', 'event_name', 'customer_phone', 'event_data', 'created_at', 'city', 'device_type', 'utm_source')
            ->orderByDesc('id')
            ->get();

        $seenSessions = [];

        foreach ($checkoutEvents as $ev) {
            $sid = $ev->session_id ?: $ev->visitor_id;
            if (!$sid || isset($purchasedSessions[$sid]) || isset($seenSessions[$sid])) continue;

            $d = json_decode($ev->event_data, true) ?: [];
            $phone = $ev->customer_phone ?: ($d['phone'] ?? $d['customer_phone'] ?? null);
            if ($phone) {
                $phone = preg_replace('/[^\d]/', '', $phone);
                if (isset($purchasedPhones[$phone])) continue;
            }

            $email = $d['email'] ?? $d['customer_email'] ?? null;
            $name = $d['customer_name'] ?? $d['name'] ?? null;

            if (empty($phone) && empty($email)) continue;

            $seenSessions[$sid] = true;

            $tot = floatval($d['total'] ?? 0);
            $items = $d['items'] ?? [];
            $productNames = [];
            foreach ($items as $it) {
                $pName = $this->decodeProductName($it['product_name'] ?? $it['name'] ?? 'Product');
                $pQty = intval($it['quantity'] ?? $it['qty'] ?? 1);
                $productNames[] = $pName . ($pQty > 1 ? " (x{$pQty})" : '');
            }

            fputcsv($handle, [
                $name ?: 'Valued Customer',
                $phone ? ("\t" . $phone) : '-', // tab prefix prevents Excel scientific notation
                $email ?: '-',
                $ev->event_name === 'verify_otp' ? 'Verified OTP' : 'Initiated Checkout',
                number_format($tot, 2, '.', ''),
                count($items) ?: intval($d['items_count'] ?? 1),
                implode(' | ', $productNames),
                $ev->city ?: 'KSA',
                ucfirst($ev->device_type ?: 'mobile'),
                $ev->utm_source ?: 'Direct / Organic',
                isset($recoverySent[$sid]) ? 'Yes' : 'No',
                Carbon::parse($ev->created_at)->timezone('Asia/Riyadh')->format('Y-m-d H:i:s'),
                $sid,
                $ev->visitor_id ?: '-'
            ]);
        }
    }

    /**
     * 2. Export Orders & Revenue (with UTM attribution)
     */
    private function exportOrdersRevenue($handle, Carbon $startDate, Carbon $endDate): void
    {
        fputcsv($handle, [
            'Order Code',
            'Order ID',
            'Order Date (AST)',
            'Amount (SAR)',
            'Order Status',
            'Payment Gateway',
            'Payment Status',
            'Customer Name',
            'Customer Phone',
            'Customer City',
            'UTM Source',
            'UTM Medium',
            'UTM Campaign',
            'Device',
            'Browser'
        ]);

        // Fetch active orders from ec_orders
        $orders = DB::table('ec_orders')
            ->leftJoin('payments', 'payments.order_id', '=', 'ec_orders.id')
            ->leftJoin('ec_order_addresses', 'ec_order_addresses.order_id', '=', 'ec_orders.id')
            ->select(
                'ec_orders.id',
                'ec_orders.code',
                'ec_orders.amount',
                'ec_orders.status as order_status',
                'ec_orders.created_at',
                'payments.payment_channel',
                'payments.status as payment_status',
                'ec_order_addresses.name as customer_name',
                'ec_order_addresses.phone as customer_phone',
                'ec_order_addresses.city as customer_city'
            )
            ->where('ec_orders.status', '!=', 'trash')
            ->whereBetween('ec_orders.created_at', [$startDate, $endDate])
            ->orderByDesc('ec_orders.id')
            ->get();

        // Map tracked purchase events to join UTM & session device data
        $purchases = DB::table('tracker_events')
            ->where('event_name', 'purchase')
            ->whereBetween('created_at', [$startDate->copy()->subDays(2), $endDate->copy()->addDays(2)])
            ->select('event_data', 'utm_source', 'utm_medium', 'utm_campaign', 'device_type', 'browser')
            ->get();

        $trackerOrderMap = [];
        foreach ($purchases as $p) {
            $d = json_decode($p->event_data, true) ?: [];
            $oId = $d['order_id'] ?? $d['order_code'] ?? null;
            if ($oId) {
                $trackerOrderMap[$oId] = $p;
                $trackerOrderMap[ltrim($oId, '#')] = $p;
            }
        }

        foreach ($orders as $order) {
            $t = $trackerOrderMap[$order->code] ?? ($trackerOrderMap[(string)$order->id] ?? null);

            fputcsv($handle, [
                $order->code,
                $order->id,
                Carbon::parse($order->created_at)->timezone('Asia/Riyadh')->format('Y-m-d H:i:s'),
                number_format(floatval($order->amount), 2, '.', ''),
                $order->order_status,
                $order->payment_channel ?: 'COD',
                $order->payment_status ?: 'completed',
                $order->customer_name ?: '-',
                $order->customer_phone ? ("\t" . $order->customer_phone) : '-',
                $order->customer_city ?: '-',
                $t ? ($t->utm_source ?: 'Direct / Organic') : 'Direct / Organic',
                $t ? ($t->utm_medium ?: '-') : '-',
                $t ? ($t->utm_campaign ?: '-') : '-',
                $t ? ucfirst($t->device_type ?: 'mobile') : '-',
                $t ? ($t->browser ?: '-') : '-'
            ]);
        }
    }

    /**
     * 3. Export Marketing & Traffic Attribution
     */
    private function exportMarketingAttribution($handle, Carbon $startDate, Carbon $endDate): void
    {
        fputcsv($handle, [
            'Channel / Source',
            'Total Sessions',
            'Traffic Share (%)',
            'Add to Carts',
            'Cart Conversion (%)',
            'Completed Orders',
            'Conversion Rate (CVR %)',
            'Total Revenue (SAR)',
            'Average Order Value (SAR)'
        ]);

        $trafficRows = DB::select("
            SELECT COALESCE(NULLIF(TRIM(utm_source), ''), 'Direct / Organic') as source,
                   COUNT(DISTINCT session_id) as sessions
            FROM tracker_events
            WHERE created_at BETWEEN ? AND ?
            GROUP BY source
            ORDER BY sessions DESC
        ", [$startDate, $endDate]);

        $totalSessions = array_sum(array_column($trafficRows, 'sessions'));
        $channelTraffic = [];
        foreach ($trafficRows as $r) {
            $src = $r->source;
            $cleanSource = match(strtolower($src)) {
                'google', 'adwords' => 'Google Ads / Search',
                'tiktok' => 'TikTok Ads',
                'fb', 'facebook' => 'Facebook Ads',
                'ig', 'instagram', 'igshopping' => 'Instagram Ads',
                'snapchat' => 'Snapchat Ads',
                'sms_recovery' => 'SMS Recovery Campaign',
                'email_recovery' => 'Email Recovery Campaign',
                'whatsapp' => 'WhatsApp Broadcast',
                'chatgpt.com', 'chatgpt' => 'ChatGPT / AI Discovery',
                'bing' => 'Bing Search',
                default => ucfirst($src)
            };
            $channelTraffic[$cleanSource] = ($channelTraffic[$cleanSource] ?? 0) + intval($r->sessions);
        }

        $cartRows = DB::select("
            SELECT COALESCE(NULLIF(TRIM(utm_source), ''), 'Direct / Organic') as source,
                   COUNT(DISTINCT session_id) as carts
            FROM tracker_events
            WHERE event_name = 'add_to_cart'
              AND created_at BETWEEN ? AND ?
            GROUP BY source
        ", [$startDate, $endDate]);

        $channelCarts = [];
        foreach ($cartRows as $cr) {
            $src = $cr->source;
            $cleanSource = match(strtolower($src)) {
                'google', 'adwords' => 'Google Ads / Search',
                'tiktok' => 'TikTok Ads',
                'fb', 'facebook' => 'Facebook Ads',
                'ig', 'instagram', 'igshopping' => 'Instagram Ads',
                'snapchat' => 'Snapchat Ads',
                'sms_recovery' => 'SMS Recovery Campaign',
                'email_recovery' => 'Email Recovery Campaign',
                'whatsapp' => 'WhatsApp Broadcast',
                default => ucfirst($src)
            };
            $channelCarts[$cleanSource] = ($channelCarts[$cleanSource] ?? 0) + intval($cr->carts);
        }

        $purchases = DB::table('tracker_events')
            ->where('event_name', 'purchase')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->select('utm_source', 'revenue')
            ->get();

        $channelSales = [];
        foreach ($purchases as $p) {
            $src = trim($p->utm_source ?? '');
            $cleanSource = empty($src) ? 'Direct / Organic' : match(strtolower($src)) {
                'google', 'adwords' => 'Google Ads / Search',
                'tiktok' => 'TikTok Ads',
                'fb', 'facebook' => 'Facebook Ads',
                'ig', 'instagram', 'igshopping' => 'Instagram Ads',
                'snapchat' => 'Snapchat Ads',
                'sms_recovery' => 'SMS Recovery Campaign',
                'email_recovery' => 'Email Recovery Campaign',
                'whatsapp' => 'WhatsApp Broadcast',
                default => ucfirst($src)
            };

            if (!isset($channelSales[$cleanSource])) {
                $channelSales[$cleanSource] = ['orders' => 0, 'revenue' => 0];
            }
            $channelSales[$cleanSource]['orders']++;
            $channelSales[$cleanSource]['revenue'] += floatval($p->revenue);
        }

        $allChannels = array_unique(array_merge(array_keys($channelTraffic), array_keys($channelSales)));
        arsort($channelTraffic);

        foreach ($allChannels as $ch) {
            $sess = $channelTraffic[$ch] ?? 0;
            $carts = $channelCarts[$ch] ?? 0;
            $orders = $channelSales[$ch]['orders'] ?? 0;
            $rev = $channelSales[$ch]['revenue'] ?? 0;

            $trafficPct = $totalSessions > 0 ? round(($sess / $totalSessions) * 100, 1) : 0;
            $cartRate = $sess > 0 ? round(($carts / $sess) * 100, 1) : 0;
            $cvr = $sess > 0 ? round(($orders / $sess) * 100, 2) : ($orders > 0 ? 100.0 : 0);
            $aov = $orders > 0 ? round($rev / $orders, 2) : 0;

            fputcsv($handle, [
                $ch,
                $sess,
                $trafficPct . '%',
                $carts,
                $cartRate . '%',
                $orders,
                $cvr . '%',
                number_format($rev, 2, '.', ''),
                number_format($aov, 2, '.', '')
            ]);
        }
    }

    /**
     * 4. Export Products Performance
     */
    private function exportProductsPerformance($handle, Carbon $startDate, Carbon $endDate): void
    {
        fputcsv($handle, [
            'Product Name',
            'Product Views',
            'Adds to Cart',
            'Purchases Count',
            'Total Revenue (SAR)',
            'Cart-to-Detail (%)',
            'Conversion Rate (%)'
        ]);

        $purchases = DB::table('tracker_events')
            ->where('event_name', 'purchase')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->whereNotNull('event_data')
            ->select('event_data', 'revenue')
            ->get();

        $productStats = [];
        foreach ($purchases as $p) {
            $data = json_decode($p->event_data, true) ?: [];
            $items = $data['items'] ?? [];
            foreach ($items as $item) {
                $name = $this->decodeProductName($item['product_name'] ?? ('Product #' . ($item['product_id'] ?? '')));
                $price = floatval($item['price'] ?? 0);
                $qty = intval($item['quantity'] ?? 1);

                if ($name && $name !== 'Product #') {
                    $pKey = $this->canonicalProductKey($name);
                    if (!isset($productStats[$pKey])) {
                        $productStats[$pKey] = ['name' => $name, 'views' => 0, 'carts' => 0, 'purchases' => 0, 'revenue' => 0];
                    }
                    $productStats[$pKey]['purchases'] += $qty;
                    $productStats[$pKey]['revenue'] += ($price * $qty);
                }
            }
        }

        // Top Views
        $topViews = DB::table('tracker_events')
            ->where('event_name', 'view_item')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->whereNotNull('event_data')
            ->select('event_data')
            ->get();

        foreach ($topViews as $tv) {
            $d = json_decode($tv->event_data, true) ?: [];
            $name = $this->decodeProductName($d['product_name'] ?? '');
            if ($name) {
                $pKey = $this->canonicalProductKey($name);
                if (!isset($productStats[$pKey])) {
                    $productStats[$pKey] = ['name' => $name, 'views' => 0, 'carts' => 0, 'purchases' => 0, 'revenue' => 0];
                }
                $productStats[$pKey]['views']++;
            }
        }

        // Top Carts
        $topCarts = DB::table('tracker_events')
            ->where('event_name', 'add_to_cart')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->whereNotNull('event_data')
            ->select('event_data')
            ->get();

        foreach ($topCarts as $tc) {
            $d = json_decode($tc->event_data, true) ?: [];
            $name = $this->decodeProductName($d['product_name'] ?? '');
            if ($name) {
                $pKey = $this->canonicalProductKey($name);
                if (!isset($productStats[$pKey])) {
                    $productStats[$pKey] = ['name' => $name, 'views' => 0, 'carts' => 0, 'purchases' => 0, 'revenue' => 0];
                }
                $productStats[$pKey]['carts']++;
            }
        }

        // Sort by revenue desc
        uasort($productStats, fn($a, $b) => $b['revenue'] <=> $a['revenue']);

        foreach ($productStats as $ps) {
            $c2d = $ps['views'] > 0 ? round(($ps['carts'] / $ps['views']) * 100, 1) : 0;
            $cvr = $ps['views'] > 0 ? round(($ps['purchases'] / $ps['views']) * 100, 1) : ($ps['purchases'] > 0 ? 100 : 0);

            fputcsv($handle, [
                $ps['name'],
                $ps['views'],
                $ps['carts'],
                $ps['purchases'],
                number_format($ps['revenue'], 2, '.', ''),
                $c2d . '%',
                $cvr . '%'
            ]);
        }
    }

    /**
     * 5. Export Raw Event Stream
     */
    private function exportRawEvents($handle, Carbon $startDate, Carbon $endDate, string $eventFilter): void
    {
        fputcsv($handle, [
            'ID',
            'Event Name',
            'Timestamp (AST)',
            'Session ID',
            'Visitor ID',
            'Customer Phone',
            'Page URL',
            'Page Title',
            'City',
            'Device',
            'Browser',
            'OS',
            'UTM Source',
            'UTM Medium',
            'UTM Campaign',
            'Revenue (SAR)',
            'Event Payload (JSON)'
        ]);

        $query = DB::table('tracker_events')
            ->whereBetween('created_at', [$startDate, $endDate]);

        if ($eventFilter !== 'all') {
            $query->where('event_name', $eventFilter);
        }

        // Chunk through events to ensure zero memory exhaustion
        $query->orderBy('id', 'asc')->chunk(2000, function ($events) use ($handle) {
            foreach ($events as $e) {
                fputcsv($handle, [
                    $e->id,
                    $e->event_name,
                    Carbon::parse($e->created_at)->timezone('Asia/Riyadh')->format('Y-m-d H:i:s'),
                    $e->session_id,
                    $e->visitor_id,
                    $e->customer_phone ? ("\t" . $e->customer_phone) : '-',
                    $e->page_url,
                    $e->page_title ?: '-',
                    $e->city ?: 'KSA',
                    $e->device_type ?: 'mobile',
                    $e->browser ?: '-',
                    $e->os ?: '-',
                    $e->utm_source ?: '-',
                    $e->utm_medium ?: '-',
                    $e->utm_campaign ?: '-',
                    $e->revenue ? number_format(floatval($e->revenue), 2, '.', '') : '0.00',
                    $e->event_data ?: '-'
                ]);
            }
        });
    }

    // =========================================================================
    //  SQL-DRIVEN INSIGHTS TAB ENDPOINTS (Extensible Declarative Reports) - Temporarily disabled
    // =========================================================================

    /*
    private function parseSqlDateRange(Request $request): array
    {
        $defaults = AnalyticsSqlReports::defaultDateRange();
        $startStr = $request->get('start_date', $defaults['start_date']);
        $endStr = $request->get('end_date', $defaults['end_date']);

        try {
            $startDate = Carbon::parse($startStr, 'Asia/Riyadh')->startOfDay();
        } catch (\Exception $e) {
            $startDate = Carbon::parse($defaults['start_date'], 'Asia/Riyadh')->startOfDay();
        }

        try {
            $endDate = Carbon::parse($endStr, 'Asia/Riyadh')->endOfDay();
        } catch (\Exception $e) {
            $endDate = Carbon::parse($defaults['end_date'], 'Asia/Riyadh')->endOfDay();
        }

        if ($startDate->gt($endDate)) {
            $startDate = $endDate->copy()->subDays(30)->startOfDay();
        }

        if ($startDate->diffInDays($endDate) > 365) {
            $startDate = $endDate->copy()->subDays(365)->startOfDay();
        }

        return [$startDate, $endDate];
    }

    public function ajaxSqlReportsManifest(Request $request, AnalyticsSqlReports $reports)
    {
        abort_unless(auth()->user()->hasPermission('analytics.dashboard'), 403);

        return response()->json([
            'status'       => 'success',
            'default_range'=> AnalyticsSqlReports::defaultDateRange(),
            'reports'      => $reports->getManifest(),
        ]);
    }

    public function ajaxSqlReportRun(Request $request, string $reportId, AnalyticsSqlReports $reports)
    {
        abort_unless(auth()->user()->hasPermission('analytics.dashboard'), 403);

        [$startDate, $endDate] = $this->parseSqlDateRange($request);

        try {
            $result = $reports->execute($reportId, $startDate, $endDate);

            return response()->json([
                'status' => 'success',
                'data'   => $result,
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 404);
        } catch (\Throwable $e) {
            \Log::error("SQL Insight report [{$reportId}] failed: " . $e->getMessage());

            return response()->json([
                'status'  => 'error',
                'message' => 'Query execution failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function exportSqlReport(Request $request, string $reportId, AnalyticsSqlReports $reports)
    {
        abort_unless(auth()->user()->hasPermission('analytics.dashboard'), 403);

        [$startDate, $endDate] = $this->parseSqlDateRange($request);
        $result = $reports->execute($reportId, $startDate, $endDate);

        $filename = sprintf(
            'sql_insight_%s_%s_to_%s.csv',
            preg_replace('/[^a-zA-Z0-9_-]/', '_', $reportId),
            $startDate->format('Ymd'),
            $endDate->format('Ymd')
        );

        return response()->streamDownload(function () use ($result) {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF");

            $cols = $result['columns'];
            if (!empty($cols)) {
                fputcsv($handle, array_map(fn ($c) => $c['label'], $cols));
                foreach ($result['rows'] as $row) {
                    fputcsv($handle, array_map(fn ($c) => $row[$c['key']] ?? '', $cols));
                }
            } else {
                fputcsv($handle, ['No rows returned for selected date range']);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
    */
}
