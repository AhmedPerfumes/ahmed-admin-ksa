<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Declarative SQL-Driven Analytics Reports Engine.
 *
 * HOW TO ADD A NEW REPORT IN THE FUTURE (ZERO FRONTEND CODE REQUIRED):
 * --------------------------------------------------------------------
 * Add a new entry to the array returned by `definitions()` below with:
 *   - id           (string)  Unique slug (e.g. 'my_custom_report')
 *   - title        (string)  Card header title
 *   - subtitle     (string)  Short description / data source note
 *   - category     (string)  Filter pill group: 'overview' | 'orders' | 'otp' | 'payments' | 'tabby' | 'traffic' | 'custom'
 *   - icon         (string)  FontAwesome icon class (e.g. 'fa-database')
 *   - accent       (string)  Hex accent color (e.g. '#38bdf8')
 *   - col_class    (string)  Bootstrap grid class ('col-12', 'col-lg-6', 'col-lg-7', 'col-lg-5', etc.)
 *   - default_view (string)  'kpi' | 'table' | 'chart' | 'both'
 *   - sql          (string)  Read-only SELECT / WITH SQL query. Use :start_date and :end_date placeholders as needed.
 *   - chart        (array|null) Optional Chart.js config (type, label_col, datasets, stacked, horizontal).
 *                               Omit or set null for table-only reports.
 *   - columns      (array)   Optional column labels & formatters ('text'|'number'|'currency'|'percent'|'badge'|'date').
 *                            If omitted, columns are auto-inferred from SQL result aliases!
 *   - kpi_cards    (array)   Optional KPI card mappings when default_view === 'kpi'.
 *
 * The Analytics Dashboard "SQL Insights" tab automatically renders charts, sortable/searchable tables,
 * view-mode toggles (Split / Chart / Table), SQL preview, execution timing, and 1-click CSV export!
 */
class AnalyticsSqlReports
{
    /**
     * Default start date for SQL Insights tab: 1st November of current year (or previous year if before Nov).
     */
    public static function defaultDateRange(): array
    {
        $now = Carbon::now('Asia/Riyadh');
        $nov1 = Carbon::create($now->year, 11, 1, 0, 0, 0, 'Asia/Riyadh');
        if ($now->lt($nov1)) {
            $nov1->subYear();
        }

        return [
            'start_date' => $nov1->format('Y-m-d'),
            'end_date'   => $now->format('Y-m-d'),
        ];
    }

    /**
     * Master registry of SQL-powered reports.
     * Add any future SQL query here to immediately render it as KPIs, Charts, and/or Tables.
     */
    public function definitions(): array
    {
        return [
            /* Temporarily disabled: all 9 SQL Insights reports
            // =================================================================
            // 1. EXECUTIVE KPI SUMMARY (Orders, OTP, Tabby, KSA Traffic)
            // =================================================================
            [
                'id'           => 'executive_kpis',
                'title'        => 'Operational Audit Summary (KSA)',
                'subtitle'     => 'Cross-table accuracy: ec_orders, payments, ec_mobile_verification & KSA-filtered tracker_events',
                'category'     => 'overview',
                'icon'         => 'fa-tachometer-alt',
                'accent'       => '#38bdf8',
                'col_class'    => 'col-12',
                'default_view' => 'kpi',
                'sql'          => "
                    SELECT
                        orders_stats.completed_orders,
                        orders_stats.completed_revenue_sar,
                        orders_stats.failed_orders,
                        orders_stats.cancelled_orders,
                        otp_stats.otps_sent,
                        otp_stats.otps_verified,
                        ROUND(otp_stats.otps_verified * 100.0 / NULLIF(otp_stats.otps_sent, 0), 1) AS otp_verify_rate_pct,
                        tabby_stats.tabby_completed_orders,
                        tabby_stats.tabby_completed_revenue_sar,
                        tabby_stats.tabby_failed_orders,
                        traffic_stats.ksa_sessions,
                        traffic_stats.non_ksa_sessions,
                        ROUND(traffic_stats.non_ksa_sessions * 100.0 / NULLIF(traffic_stats.ksa_sessions + traffic_stats.non_ksa_sessions, 0), 1) AS non_ksa_filtered_pct
                    FROM (
                        SELECT
                            COUNT(DISTINCT CASE
                                WHEN o.status IN ('completed', 'processing', 'shipped')
                                     OR (p.status = 'completed' AND o.status NOT IN ('trash', 'cancelled', 'draft', 'returned'))
                                THEN o.id END) AS completed_orders,
                            ROUND(COALESCE(SUM(CASE
                                WHEN o.status IN ('completed', 'processing', 'shipped')
                                     OR (p.status = 'completed' AND o.status NOT IN ('trash', 'cancelled', 'draft', 'returned'))
                                THEN o.amount ELSE 0 END), 0), 2) AS completed_revenue_sar,
                            COUNT(DISTINCT CASE
                                WHEN p.status = 'failed' OR o.status IN ('trash', 'draft')
                                THEN o.id END) AS failed_orders,
                            COUNT(DISTINCT CASE WHEN o.status = 'cancelled' THEN o.id END) AS cancelled_orders
                        FROM ec_orders o
                        LEFT JOIN payments p ON p.id = o.payment_id
                        WHERE o.created_at BETWEEN :start_date AND :end_date
                    ) orders_stats
                    CROSS JOIN (
                        SELECT
                            COUNT(*) AS otps_sent,
                            COALESCE(SUM(CASE WHEN otp = 0 THEN 1 ELSE 0 END), 0) AS otps_verified
                        FROM ec_mobile_verification
                        WHERE created_at BETWEEN :start_date AND :end_date
                    ) otp_stats
                    CROSS JOIN (
                        SELECT
                            COUNT(DISTINCT CASE
                                WHEN o.status IN ('completed', 'processing', 'shipped')
                                     OR (p.status = 'completed' AND o.status NOT IN ('trash', 'cancelled', 'draft', 'returned'))
                                THEN o.id END) AS tabby_completed_orders,
                            ROUND(COALESCE(SUM(CASE
                                WHEN o.status IN ('completed', 'processing', 'shipped')
                                     OR (p.status = 'completed' AND o.status NOT IN ('trash', 'cancelled', 'draft', 'returned'))
                                THEN o.amount ELSE 0 END), 0), 2) AS tabby_completed_revenue_sar,
                            COUNT(DISTINCT CASE
                                WHEN p.status = 'failed' OR o.status IN ('trash', 'draft')
                                THEN o.id END) AS tabby_failed_orders
                        FROM ec_orders o
                        INNER JOIN payments p ON p.id = o.payment_id
                        WHERE LOWER(p.payment_channel) LIKE '%tabby%'
                          AND o.created_at BETWEEN :start_date AND :end_date
                    ) tabby_stats
                    CROSS JOIN (
                        SELECT
                            COALESCE(SUM(CASE WHEN country = 'SA' THEN 1 ELSE 0 END), 0) AS ksa_sessions,
                            COALESCE(SUM(CASE WHEN country IS NULL OR country != 'SA' THEN 1 ELSE 0 END), 0) AS non_ksa_sessions
                        FROM tracker_events FORCE INDEX (idx_event_date_traffic)
                        WHERE event_name = 'session_start'
                          AND created_at BETWEEN :start_date AND :end_date
                    ) traffic_stats
                ",
                'kpi_cards'    => [
                    [
                        'col'       => 'completed_orders',
                        'label'     => 'Total Orders Completed',
                        'format'    => 'number',
                        'sub_col'   => 'completed_revenue_sar',
                        'sub_label' => 'Revenue (SAR)',
                        'sub_fmt'   => 'currency',
                        'icon'      => 'fa-check-circle',
                        'color'     => '#10b981',
                    ],
                    [
                        'col'       => 'failed_orders',
                        'label'     => 'Total Orders Failed',
                        'format'    => 'number',
                        'sub_col'   => 'cancelled_orders',
                        'sub_label' => 'Cancelled',
                        'sub_fmt'   => 'number',
                        'icon'      => 'fa-times-circle',
                        'color'     => '#ef4444',
                    ],
                    [
                        'col'       => 'otps_verified',
                        'label'     => 'OTPs Verified',
                        'format'    => 'number',
                        'sub_col'   => 'otps_sent',
                        'sub_label' => 'Sent',
                        'sub_fmt'   => 'number',
                        'badge_col' => 'otp_verify_rate_pct',
                        'badge_sfx' => '% verified',
                        'icon'      => 'fa-sms',
                        'color'     => '#38bdf8',
                    ],
                    [
                        'col'       => 'tabby_completed_orders',
                        'label'     => 'Tabby Completed Orders',
                        'format'    => 'number',
                        'sub_col'   => 'tabby_failed_orders',
                        'sub_label' => 'Tabby Failed',
                        'sub_fmt'   => 'number',
                        'badge_col' => 'tabby_completed_revenue_sar',
                        'badge_sfx' => ' SAR',
                        'icon'      => 'fa-credit-card',
                        'color'     => '#a855f7',
                    ],
                    [
                        'col'       => 'ksa_sessions',
                        'label'     => 'KSA Sessions (Clean)',
                        'format'    => 'number',
                        'sub_col'   => 'non_ksa_sessions',
                        'sub_label' => 'Filtered Non-KSA',
                        'sub_fmt'   => 'number',
                        'badge_col' => 'non_ksa_filtered_pct',
                        'badge_sfx' => '% filtered',
                        'icon'      => 'fa-shield-alt',
                        'color'     => '#f59e0b',
                    ],
                ],
            ],

            // =================================================================
            // 2. ORDERS COMPLETED VS FAILED (DAILY)
            // =================================================================
            [
                'id'           => 'orders_completed_vs_failed',
                'title'        => 'Orders Completed vs Failed (Daily)',
                'subtitle'     => 'Source: ec_orders LEFT JOIN payments — separates completed, failed/trashed, and cancelled orders',
                'category'     => 'orders',
                'icon'         => 'fa-shopping-bag',
                'accent'       => '#10b981',
                'col_class'    => 'col-lg-7',
                'default_view' => 'both',
                'sql'          => "
                    SELECT
                        DATE(o.created_at) AS order_date,
                        COUNT(DISTINCT CASE
                            WHEN o.status IN ('completed', 'processing', 'shipped')
                                 OR (p.status = 'completed' AND o.status NOT IN ('trash', 'cancelled', 'draft', 'returned'))
                            THEN o.id END) AS completed_orders,
                        COUNT(DISTINCT CASE
                            WHEN p.status = 'failed'
                            THEN o.id END) AS payment_failed_orders,
                        COUNT(DISTINCT CASE
                            WHEN (p.status IS NULL OR p.status != 'failed') AND o.status IN ('trash', 'draft')
                            THEN o.id END) AS unpaid_trash_orders,
                        COUNT(DISTINCT CASE WHEN o.status = 'cancelled' THEN o.id END) AS cancelled_orders,
                        ROUND(COALESCE(SUM(CASE
                            WHEN o.status IN ('completed', 'processing', 'shipped')
                                 OR (p.status = 'completed' AND o.status NOT IN ('trash', 'cancelled', 'draft', 'returned'))
                            THEN o.amount ELSE 0 END), 0), 2) AS completed_revenue_sar,
                        ROUND(
                            COUNT(DISTINCT CASE
                                WHEN o.status IN ('completed', 'processing', 'shipped')
                                     OR (p.status = 'completed' AND o.status NOT IN ('trash', 'cancelled', 'draft', 'returned'))
                                THEN o.id END) * 100.0 /
                            NULLIF(COUNT(DISTINCT o.id), 0),
                            1
                        ) AS completion_rate_pct
                    FROM ec_orders o
                    LEFT JOIN payments p ON p.id = o.payment_id
                    WHERE o.created_at BETWEEN :start_date AND :end_date
                    GROUP BY DATE(o.created_at)
                    ORDER BY order_date ASC
                ",
                'chart'        => [
                    'type'      => 'bar',
                    'label_col' => 'order_date',
                    'datasets'  => [
                        ['col' => 'completed_orders',      'label' => 'Completed',       'color' => '#10b981'],
                        ['col' => 'payment_failed_orders', 'label' => 'Payment Failed',  'color' => '#ef4444'],
                        ['col' => 'unpaid_trash_orders',   'label' => 'Unpaid / Trash',  'color' => '#f59e0b'],
                        ['col' => 'cancelled_orders',      'label' => 'Cancelled',       'color' => '#64748b'],
                    ],
                ],
                'columns'      => [
                    'order_date'            => ['label' => 'Date',           'format' => 'text'],
                    'completed_orders'      => ['label' => 'Completed',      'format' => 'number',   'color' => 'success'],
                    'payment_failed_orders' => ['label' => 'Payment Failed', 'format' => 'number',   'color' => 'danger'],
                    'unpaid_trash_orders'   => ['label' => 'Unpaid/Trash',   'format' => 'number',   'color' => 'warning'],
                    'cancelled_orders'      => ['label' => 'Cancelled',      'format' => 'number'],
                    'completed_revenue_sar' => ['label' => 'Revenue (SAR)',  'format' => 'currency'],
                    'completion_rate_pct'   => ['label' => 'Completion %',   'format' => 'percent'],
                ],
            ],

            // =================================================================
            // 3. OTP SENT VS VERIFIED (DAILY)
            // =================================================================
            [
                'id'           => 'otp_sent_vs_verified',
                'title'        => 'OTPs Sent vs Verified (Daily)',
                'subtitle'     => 'Source: ec_mobile_verification (otp = 0 marks verified; otp > 0 marks unverified)',
                'category'     => 'otp',
                'icon'         => 'fa-sms',
                'accent'       => '#38bdf8',
                'col_class'    => 'col-lg-5',
                'default_view' => 'both',
                'sql'          => "
                    SELECT
                        DATE(created_at) AS otp_date,
                        COUNT(*) AS otps_sent,
                        SUM(CASE WHEN otp = 0 THEN 1 ELSE 0 END) AS otps_verified,
                        SUM(CASE WHEN otp != 0 OR otp IS NULL THEN 1 ELSE 0 END) AS otps_unverified,
                        COUNT(DISTINCT phone) AS unique_phones,
                        ROUND(SUM(CASE WHEN otp = 0 THEN 1 ELSE 0 END) * 100.0 / NULLIF(COUNT(*), 0), 1) AS verification_rate_pct
                    FROM ec_mobile_verification
                    WHERE created_at BETWEEN :start_date AND :end_date
                    GROUP BY DATE(created_at)
                    ORDER BY otp_date ASC
                ",
                'chart'        => [
                    'type'      => 'bar',
                    'label_col' => 'otp_date',
                    'datasets'  => [
                        ['col' => 'otps_sent',       'label' => 'OTPs Sent',     'color' => '#38bdf8'],
                        ['col' => 'otps_verified',   'label' => 'OTPs Verified', 'color' => '#10b981'],
                        ['col' => 'otps_unverified', 'label' => 'Unverified',    'color' => '#f59e0b'],
                    ],
                ],
                'columns'      => [
                    'otp_date'              => ['label' => 'Date',          'format' => 'text'],
                    'otps_sent'             => ['label' => 'OTPs Sent',     'format' => 'number', 'color' => 'info'],
                    'otps_verified'         => ['label' => 'Verified',      'format' => 'number', 'color' => 'success'],
                    'otps_unverified'       => ['label' => 'Unverified',    'format' => 'number', 'color' => 'warning'],
                    'unique_phones'         => ['label' => 'Unique Phones', 'format' => 'number'],
                    'verification_rate_pct' => ['label' => 'Verify Rate',   'format' => 'percent'],
                ],
            ],

            // =================================================================
            // 4. RAW EVENT STREAM: PAYMENT SELECTION VS COMPLETION (KSA ONLY)
            // =================================================================
            [
                'id'           => 'payment_stream_daily_ksa',
                'title'        => 'Payment Chosen vs Completed — Raw Event Stream (KSA Only)',
                'subtitle'     => 'Source: tracker_events (country = SA) — distinct customers firing add_payment_info vs purchase per day',
                'category'     => 'payments',
                'icon'         => 'fa-funnel-dollar',
                'accent'       => '#ec4899',
                'col_class'    => 'col-lg-7',
                'default_view' => 'both',
                'sql'          => "
                    SELECT
                        DATE(created_at) AS event_date,
                        COUNT(DISTINCT CASE WHEN event_name = 'add_payment_info' THEN visitor_id END) AS chose_payment_customers,
                        COUNT(DISTINCT CASE WHEN event_name = 'purchase' THEN visitor_id END) AS completed_customers,
                        GREATEST(0,
                            COUNT(DISTINCT CASE WHEN event_name = 'add_payment_info' THEN visitor_id END) -
                            COUNT(DISTINCT CASE WHEN event_name = 'purchase' THEN visitor_id END)
                        ) AS dropped_customers,
                        ROUND(
                            COUNT(DISTINCT CASE WHEN event_name = 'purchase' THEN visitor_id END) * 100.0 /
                            NULLIF(COUNT(DISTINCT CASE WHEN event_name = 'add_payment_info' THEN visitor_id END), 0),
                            1
                        ) AS completion_rate_pct
                    FROM tracker_events USE INDEX (idx_event_date_visitor)
                    WHERE event_name IN ('add_payment_info', 'purchase')
                      AND country = 'SA'
                      AND created_at BETWEEN :start_date AND :end_date
                    GROUP BY DATE(created_at)
                    ORDER BY event_date ASC
                ",
                'chart'        => [
                    'type'      => 'bar',
                    'label_col' => 'event_date',
                    'datasets'  => [
                        ['col' => 'chose_payment_customers', 'label' => 'Chose Payment Method', 'color' => '#38bdf8'],
                        ['col' => 'completed_customers',     'label' => 'Completed Purchase',   'color' => '#10b981'],
                        ['col' => 'dropped_customers',       'label' => 'Dropped / Declined',   'color' => '#ef4444'],
                    ],
                ],
                'columns'      => [
                    'event_date'              => ['label' => 'Date',           'format' => 'text'],
                    'chose_payment_customers' => ['label' => 'Chose Payment',  'format' => 'number', 'color' => 'info'],
                    'completed_customers'     => ['label' => 'Completed',      'format' => 'number', 'color' => 'success'],
                    'dropped_customers'       => ['label' => 'Dropped',        'format' => 'number', 'color' => 'danger'],
                    'completion_rate_pct'     => ['label' => 'Completion %',   'format' => 'percent'],
                ],
            ],

            // =================================================================
            // 5. PAYMENT METHOD FUNNEL BY GATEWAY (KSA RAW STREAM)
            // =================================================================
            [
                'id'           => 'payment_method_funnel_ksa',
                'title'        => 'Payment Method Completion & Drop-Off (KSA Raw Stream)',
                'subtitle'     => 'Source: tracker_events (country = SA) — compares PayTabs, Tabby, Tamara, COD & Apple Pay drop-offs',
                'category'     => 'payments',
                'icon'         => 'fa-credit-card',
                'accent'       => '#f59e0b',
                'col_class'    => 'col-lg-5',
                'default_view' => 'both',
                'sql'          => "
                    SELECT
                        payment_method,
                        COUNT(DISTINCT CASE WHEN event_name = 'add_payment_info' THEN visitor_id END) AS customers_selected,
                        COUNT(DISTINCT CASE WHEN event_name = 'purchase' THEN visitor_id END) AS customers_completed,
                        GREATEST(0,
                            COUNT(DISTINCT CASE WHEN event_name = 'add_payment_info' THEN visitor_id END) -
                            COUNT(DISTINCT CASE WHEN event_name = 'purchase' THEN visitor_id END)
                        ) AS customers_dropped,
                        ROUND(
                            COUNT(DISTINCT CASE WHEN event_name = 'purchase' THEN visitor_id END) * 100.0 /
                            NULLIF(COUNT(DISTINCT CASE WHEN event_name = 'add_payment_info' THEN visitor_id END), 0),
                            1
                        ) AS completion_rate_pct
                    FROM (
                        SELECT
                            event_name,
                            visitor_id,
                            LOWER(COALESCE(
                                NULLIF(JSON_UNQUOTE(JSON_EXTRACT(event_data, '$.payment_type')), 'null'),
                                NULLIF(JSON_UNQUOTE(JSON_EXTRACT(JSON_UNQUOTE(event_data), '$.payment_type')), 'null'),
                                NULLIF(JSON_UNQUOTE(JSON_EXTRACT(event_data, '$.payment_method')), 'null'),
                                'unknown'
                            )) AS payment_method
                        FROM tracker_events USE INDEX (idx_event_date_visitor)
                        WHERE event_name IN ('add_payment_info', 'purchase')
                          AND country = 'SA'
                          AND created_at BETWEEN :start_date AND :end_date
                    ) t
                    GROUP BY payment_method
                    ORDER BY customers_selected DESC
                ",
                'chart'        => [
                    'type'      => 'bar',
                    'label_col' => 'payment_method',
                    'datasets'  => [
                        ['col' => 'customers_selected',  'label' => 'Selected',  'color' => '#38bdf8'],
                        ['col' => 'customers_completed', 'label' => 'Completed', 'color' => '#10b981'],
                        ['col' => 'customers_dropped',   'label' => 'Dropped',   'color' => '#ef4444'],
                    ],
                ],
                'columns'      => [
                    'payment_method'      => ['label' => 'Payment Method', 'format' => 'badge'],
                    'customers_selected'  => ['label' => 'Selected',       'format' => 'number', 'color' => 'info'],
                    'customers_completed' => ['label' => 'Completed',      'format' => 'number', 'color' => 'success'],
                    'customers_dropped'   => ['label' => 'Dropped',        'format' => 'number', 'color' => 'danger'],
                    'completion_rate_pct' => ['label' => 'Completion %',   'format' => 'percent'],
                ],
            ],

            // =================================================================
            // 6. PAYMENT METHOD SWITCHING & DECLINE PATHS (KSA RAW STREAM)
            // =================================================================
            [
                'id'           => 'payment_method_switching_ksa',
                'title'        => 'Payment Method Switching & Multi-Attempt Paths (KSA)',
                'subtitle'     => 'Tracks shoppers who tried one gateway then switched (e.g. tabby -> tamara) and whether they completed or stopped',
                'category'     => 'payments',
                'icon'         => 'fa-random',
                'accent'       => '#a855f7',
                'col_class'    => 'col-lg-12',
                'default_view' => 'both',
                'sql'          => "
                    SELECT
                        method_sequence,
                        CASE WHEN method_count > 1 THEN 'Switched Gateway' ELSE 'Single Method' END AS path_type,
                        COUNT(*) AS customer_sessions,
                        SUM(completed_flag) AS completed_sessions,
                        SUM(CASE WHEN completed_flag = 0 THEN 1 ELSE 0 END) AS stopped_sessions,
                        ROUND(SUM(completed_flag) * 100.0 / NULLIF(COUNT(*), 0), 1) AS completion_rate_pct
                    FROM (
                        SELECT
                            visitor_id,
                            DATE(created_at) AS event_date,
                            GROUP_CONCAT(
                                DISTINCT CASE WHEN event_name = 'add_payment_info' THEN
                                    LOWER(COALESCE(
                                        NULLIF(JSON_UNQUOTE(JSON_EXTRACT(event_data, '$.payment_type')), 'null'),
                                        NULLIF(JSON_UNQUOTE(JSON_EXTRACT(JSON_UNQUOTE(event_data), '$.payment_type')), 'null'),
                                        NULLIF(JSON_UNQUOTE(JSON_EXTRACT(event_data, '$.payment_method')), 'null'),
                                        'unknown'
                                    ))
                                END
                                ORDER BY created_at ASC
                                SEPARATOR ' -> '
                            ) AS method_sequence,
                            COUNT(DISTINCT CASE WHEN event_name = 'add_payment_info' THEN
                                LOWER(COALESCE(
                                    NULLIF(JSON_UNQUOTE(JSON_EXTRACT(event_data, '$.payment_type')), 'null'),
                                    NULLIF(JSON_UNQUOTE(JSON_EXTRACT(JSON_UNQUOTE(event_data), '$.payment_type')), 'null'),
                                    NULLIF(JSON_UNQUOTE(JSON_EXTRACT(event_data, '$.payment_method')), 'null'),
                                    'unknown'
                                ))
                            END) AS method_count,
                            MAX(CASE WHEN event_name = 'purchase' THEN 1 ELSE 0 END) AS completed_flag
                        FROM tracker_events USE INDEX (idx_event_date_visitor)
                        WHERE event_name IN ('add_payment_info', 'purchase')
                          AND country = 'SA'
                          AND created_at BETWEEN :start_date AND :end_date
                        GROUP BY visitor_id, DATE(created_at)
                        HAVING method_sequence IS NOT NULL AND method_sequence != ''
                    ) s
                    GROUP BY method_sequence, path_type
                    ORDER BY (path_type = 'Switched Gateway') DESC, stopped_sessions DESC, customer_sessions DESC
                    LIMIT 25
                ",
                'chart'        => [
                    'type'       => 'bar',
                    'horizontal' => true,
                    'label_col'  => 'method_sequence',
                    'datasets'   => [
                        ['col' => 'completed_sessions', 'label' => 'Completed',       'color' => '#10b981'],
                        ['col' => 'stopped_sessions',   'label' => 'Stopped/Dropped', 'color' => '#ef4444'],
                    ],
                    'stacked'    => true,
                ],
                'columns'      => [
                    'method_sequence'     => ['label' => 'Payment Sequence Tried', 'format' => 'text'],
                    'path_type'           => ['label' => 'Behavior',               'format' => 'badge'],
                    'customer_sessions'   => ['label' => 'Customers',              'format' => 'number', 'color' => 'info'],
                    'completed_sessions'  => ['label' => 'Completed',              'format' => 'number', 'color' => 'success'],
                    'stopped_sessions'    => ['label' => 'Stopped',                'format' => 'number', 'color' => 'danger'],
                    'completion_rate_pct' => ['label' => 'Completion %',           'format' => 'percent'],
                ],
            ],

            // =================================================================
            // 7. TABBY ORDERS AUDIT (ALL ORDER x PAYMENT STATUSES)
            // =================================================================
            [
                'id'           => 'tabby_orders_status_audit',
                'title'        => 'Tabby Orders Audit — All Status Combinations',
                'subtitle'     => 'Source: ec_orders JOIN payments (payment_channel LIKE %tabby%) — catches blank payment statuses & declines',
                'category'     => 'tabby',
                'icon'         => 'fa-search-dollar',
                'accent'       => '#10b981',
                'col_class'    => 'col-lg-5',
                'default_view' => 'both',
                'sql'          => "
                    SELECT
                        CONCAT(o.status, ' / ', COALESCE(NULLIF(p.status, ''), 'blank')) AS status_pair,
                        o.status AS order_status,
                        COALESCE(NULLIF(p.status, ''), '(blank)') AS payment_status,
                        COUNT(DISTINCT o.id) AS orders_count,
                        ROUND(COALESCE(SUM(o.amount), 0), 2) AS total_amount_sar
                    FROM ec_orders o
                    INNER JOIN payments p ON p.id = o.payment_id
                    WHERE LOWER(p.payment_channel) LIKE '%tabby%'
                      AND o.created_at BETWEEN :start_date AND :end_date
                    GROUP BY status_pair, o.status, payment_status
                    ORDER BY orders_count DESC
                ",
                'chart'        => [
                    'type'      => 'doughnut',
                    'label_col' => 'status_pair',
                    'datasets'  => [
                        ['col' => 'orders_count', 'label' => 'Tabby Orders', 'color' => '#10b981'],
                    ],
                ],
                'columns'      => [
                    'order_status'     => ['label' => 'Order Status',   'format' => 'badge'],
                    'payment_status'   => ['label' => 'Payment Status', 'format' => 'badge'],
                    'orders_count'     => ['label' => 'Orders',         'format' => 'number', 'color' => 'info'],
                    'total_amount_sar' => ['label' => 'Amount (SAR)',   'format' => 'currency'],
                ],
            ],

            // =================================================================
            // 8. TABBY COMPLETED ORDERS — DETAILED LIST
            // =================================================================
            [
                'id'           => 'tabby_completed_orders_list',
                'title'        => 'Completed Orders via Tabby (Exact Order List)',
                'subtitle'     => 'Source: ec_orders JOIN payments — every completed/processing/shipped Tabby order in selected period',
                'category'     => 'tabby',
                'icon'         => 'fa-receipt',
                'accent'       => '#34d399',
                'col_class'    => 'col-lg-7',
                'default_view' => 'table',
                'sql'          => "
                    SELECT
                        o.code AS order_code,
                        DATE_FORMAT(o.created_at, '%Y-%m-%d %H:%i') AS order_date,
                        o.status AS order_status,
                        COALESCE(NULLIF(p.status, ''), '(blank)') AS payment_status,
                        ROUND(o.amount, 2) AS amount_sar,
                        COALESCE(p.charge_id, '-') AS tabby_charge_id,
                        COALESCE(oa.phone, '-') AS customer_phone
                    FROM ec_orders o
                    INNER JOIN payments p ON p.id = o.payment_id
                    LEFT JOIN ec_order_addresses oa ON oa.order_id = o.id
                    WHERE LOWER(p.payment_channel) LIKE '%tabby%'
                      AND (
                          o.status IN ('completed', 'processing', 'shipped')
                          OR (p.status = 'completed' AND o.status NOT IN ('trash', 'cancelled', 'draft', 'returned'))
                      )
                      AND o.created_at BETWEEN :start_date AND :end_date
                    GROUP BY o.id, o.code, o.created_at, o.status, p.status, o.amount, p.charge_id, oa.phone
                    ORDER BY o.created_at DESC
                    LIMIT 200
                ",
                'columns'      => [
                    'order_code'      => ['label' => 'Order #',        'format' => 'text'],
                    'order_date'      => ['label' => 'Date (KSA)',     'format' => 'text'],
                    'order_status'    => ['label' => 'Order Status',   'format' => 'badge'],
                    'payment_status'  => ['label' => 'Payment Status', 'format' => 'badge'],
                    'amount_sar'      => ['label' => 'Amount (SAR)',   'format' => 'currency'],
                    'tabby_charge_id' => ['label' => 'Charge ID',      'format' => 'text'],
                    'customer_phone'  => ['label' => 'Phone',          'format' => 'text'],
                ],
            ],

            // =================================================================
            // 9. TRAFFIC GEO & BOT FILTER AUDIT (KSA VS NON-KSA)
            // =================================================================
            [
                'id'           => 'traffic_geo_bot_filter',
                'title'        => 'Traffic Geo Filter — KSA vs Excluded Non-KSA / Bot Sessions',
                'subtitle'     => 'Source: tracker_events (session_start, covering index) — verifies US bot & non-KSA traffic excluded from analytics',
                'category'     => 'traffic',
                'icon'         => 'fa-globe-asia',
                'accent'       => '#f59e0b',
                'col_class'    => 'col-lg-12',
                'default_view' => 'both',
                'sql'          => "
                    SELECT
                        COALESCE(NULLIF(country, ''), 'Unknown') AS country_code,
                        CASE WHEN country = 'SA' THEN 'Included (KSA)' ELSE 'Filtered Out (Non-KSA)' END AS filter_status,
                        COUNT(*) AS sessions,
                        ROUND(COUNT(*) * 100.0 / NULLIF(SUM(COUNT(*)) OVER (), 0), 2) AS share_pct
                    FROM tracker_events FORCE INDEX (idx_event_date_traffic)
                    WHERE event_name = 'session_start'
                      AND created_at BETWEEN :start_date AND :end_date
                    GROUP BY country_code, filter_status
                    ORDER BY sessions DESC
                    LIMIT 15
                ",
                'chart'        => [
                    'type'      => 'bar',
                    'label_col' => 'country_code',
                    'datasets'  => [
                        ['col' => 'sessions', 'label' => 'Sessions', 'color' => '#38bdf8'],
                    ],
                ],
                'columns'      => [
                    'country_code'  => ['label' => 'Country',       'format' => 'badge'],
                    'filter_status' => ['label' => 'Filter Action', 'format' => 'badge'],
                    'sessions'      => ['label' => 'Sessions',      'format' => 'number', 'color' => 'info'],
                    'share_pct'     => ['label' => 'Traffic Share', 'format' => 'percent'],
                ],
            ],
            */
        ];
    }

    /**
     * Return report metadata manifest (for frontend layout & parallel dispatching).
     */
    public function getManifest(): array
    {
        return array_map(function (array $def) {
            return [
                'id'           => $def['id'],
                'title'        => $def['title'],
                'subtitle'     => $def['subtitle'] ?? '',
                'category'     => $def['category'] ?? 'custom',
                'icon'         => $def['icon'] ?? 'fa-database',
                'accent'       => $def['accent'] ?? '#38bdf8',
                'col_class'    => $def['col_class'] ?? 'col-12',
                'default_view' => $def['default_view'] ?? (!empty($def['chart']) ? 'both' : 'table'),
                'has_chart'    => !empty($def['chart']),
                'chart'        => $def['chart'] ?? null,
                'columns'      => $def['columns'] ?? [],
                'kpi_cards'    => $def['kpi_cards'] ?? [],
                'sql_preview'  => trim(preg_replace('/^\s{20}/m', '', $def['sql'])),
            ];
        }, $this->definitions());
    }

    /**
     * Find a single report definition by ID.
     */
    public function find(string $reportId): ?array
    {
        foreach ($this->definitions() as $def) {
            if ($def['id'] === $reportId) {
                return $def;
            }
        }
        return null;
    }

    /**
     * Execute a registered SQL report safely with date-range bindings.
     */
    public function execute(string $reportId, Carbon $startDate, Carbon $endDate): array
    {
        $def = $this->find($reportId);
        if (!$def) {
            throw new InvalidArgumentException("Unknown SQL report ID: {$reportId}");
        }

        $sql = trim($def['sql']);
        $this->assertReadOnlySql($sql);

        // Convert named :start_date / :end_date placeholders to positional `?`
        // so queries can safely reuse them multiple times (CTEs, subqueries, UNIONs)
        // regardless of PDO ATTR_EMULATE_PREPARES setting.
        $paramMap = [
            'start_date' => $startDate->format('Y-m-d H:i:s'),
            'end_date'   => $endDate->format('Y-m-d H:i:s'),
        ];
        $bindings = [];
        $compiledSql = preg_replace_callback('/:(start_date|end_date)\b/', function ($m) use ($paramMap, &$bindings) {
            $bindings[] = $paramMap[$m[1]];
            return '?';
        }, $sql);

        $startedAt = microtime(true);
        $rawRows = DB::select($compiledSql, $bindings);
        $executionMs = round((microtime(true) - $startedAt) * 1000, 1);

        $rows = array_map(fn ($row) => (array) $row, $rawRows);

        // Infer columns automatically if not explicitly defined
        $columnsMeta = $def['columns'] ?? [];
        $resolvedColumns = [];

        if (!empty($columnsMeta)) {
            foreach ($columnsMeta as $key => $meta) {
                $resolvedColumns[] = array_merge([
                    'key'    => $key,
                    'label'  => $meta['label'] ?? $this->humanizeColumn($key),
                    'format' => $meta['format'] ?? 'text',
                    'color'  => $meta['color'] ?? null,
                ], $meta);
            }
        } elseif (!empty($rows)) {
            foreach (array_keys($rows[0]) as $key) {
                $resolvedColumns[] = [
                    'key'    => $key,
                    'label'  => $this->humanizeColumn($key),
                    'format' => $this->guessFormat($key, $rows[0][$key] ?? null),
                    'color'  => null,
                ];
            }
        }

        return [
            'report_id'    => $def['id'],
            'title'        => $def['title'],
            'default_view' => $def['default_view'] ?? (!empty($def['chart']) ? 'both' : 'table'),
            'columns'      => $resolvedColumns,
            'rows'         => $rows,
            'row_count'    => count($rows),
            'execution_ms' => $executionMs,
            'chart'        => $def['chart'] ?? null,
            'kpi_cards'    => $def['kpi_cards'] ?? [],
            'date_range'   => [
                'start_date' => $startDate->format('Y-m-d'),
                'end_date'   => $endDate->format('Y-m-d'),
            ],
        ];
    }

    /**
     * Guardrail: ensure only read-only SELECT / WITH queries can ever be executed.
     */
    private function assertReadOnlySql(string $sql): void
    {
        $clean = ltrim(preg_replace('/--.*$|\/\*.*?\*\//ms', '', $sql));
        if (!preg_match('/^(SELECT|WITH)\b/i', $clean)) {
            throw new InvalidArgumentException('Only read-only SELECT or WITH SQL queries are allowed.');
        }

        $forbidden = ['INSERT', 'UPDATE', 'DELETE', 'DROP', 'ALTER', 'TRUNCATE', 'REPLACE', 'CREATE', 'GRANT', 'REVOKE'];
        foreach ($forbidden as $keyword) {
            if (preg_match('/\b' . $keyword . '\b/i', $clean)) {
                throw new InvalidArgumentException("Forbidden SQL keyword detected: {$keyword}");
            }
        }
    }

    /**
     * Turn snake_case SQL alias into Title Case label.
     */
    private function humanizeColumn(string $key): string
    {
        return ucwords(str_replace('_', ' ', $key));
    }

    /**
     * Auto-guess column display format when developer omits explicit column config.
     */
    private function guessFormat(string $key, mixed $sample): string
    {
        $lower = strtolower($key);
        if (str_ends_with($lower, '_pct') || str_contains($lower, 'rate') || str_contains($lower, 'percent')) {
            return 'percent';
        }
        if (str_ends_with($lower, '_sar') || str_contains($lower, 'revenue') || str_contains($lower, 'amount') || str_contains($lower, 'price')) {
            return 'currency';
        }
        if (is_numeric($sample) && !str_contains($lower, 'phone') && !str_contains($lower, 'code') && !str_contains($lower, 'id')) {
            return 'number';
        }
        return 'text';
    }
}
