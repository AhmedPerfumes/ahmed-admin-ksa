@extends($layout ?? BaseHelper::getAdminMasterLayoutTemplate())

@section('content')
<style>
    /* Analytics Dashboard Styling */
    .analytics-dashboard {
        color: #f8fafc;
    }
    .analytics-card {
        background-color: #1e293b !important;
        border: 1px solid rgba(255, 255, 255, 0.08) !important;
        border-radius: 10px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2) !important;
    }
    .analytics-card-header {
        background: rgba(255, 255, 255, 0.03) !important;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08) !important;
        padding: 0.85rem 1.25rem;
    }
    .analytics-card-title {
        color: #38bdf8 !important;
        font-weight: 700;
        font-size: 0.95rem;
    }
    .analytics-stat-title {
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 0.05em;
        text-transform: uppercase;
    }
    .analytics-stat-value {
        color: #f8fafc;
        font-weight: 800;
    }
    .analytics-table {
        color: #e2e8f0;
    }
    .analytics-table thead th {
        background-color: #0f172a !important;
        color: #94a3b8 !important;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1) !important;
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }
    .analytics-table tbody tr {
        border-bottom: 1px solid rgba(255, 255, 255, 0.05) !important;
    }
    .analytics-table tbody tr:hover {
        background-color: rgba(255, 255, 255, 0.04) !important;
    }

    /* Event Badges */
    .badge-event-purchase { background-color: #059669 !important; color: #ffffff !important; }
    .badge-event-begin_checkout, .badge-event-add_payment_info { background-color: #d97706 !important; color: #ffffff !important; }
    .badge-event-add_to_cart { background-color: #0891b2 !important; color: #ffffff !important; }
    .badge-event-remove_from_cart { background-color: #ea580c !important; color: #ffffff !important; }
    .badge-event-view_cart { background-color: #0d9488 !important; color: #ffffff !important; }
    .badge-event-view_item { background-color: #7c3aed !important; color: #ffffff !important; }
    .badge-event-page_view { background-color: #2563eb !important; color: #ffffff !important; }
    .badge-event-time_on_page { background-color: #9333ea !important; color: #ffffff !important; }
    .badge-event-scroll_depth { background-color: #db2777 !important; color: #ffffff !important; }
    .badge-event-session_start { background-color: #0284c7 !important; color: #ffffff !important; }
    .badge-event-default { background-color: #475569 !important; color: #ffffff !important; }

    .text-purple { color: #a855f7 !important; }
    .border-purple { border-color: #a855f7 !important; }
    .bg-purple { background-color: #a855f7 !important; }

    /* Skeleton Loading Animation */
    @keyframes skeleton-shimmer {
        0% { opacity: 0.4; }
        50% { opacity: 0.8; }
        100% { opacity: 0.4; }
    }
    .skeleton-loader {
        animation: skeleton-shimmer 1.5s infinite ease-in-out;
        background: rgba(255, 255, 255, 0.06);
        border-radius: 6px;
    }
    .skeleton-card {
        min-height: 100px;
    }
    .skeleton-chart {
        min-height: 280px;
    }
    .skeleton-table {
        min-height: 320px;
    }

    /* Scrollable Tables */
    .analytics-scrollable-table {
        max-height: 420px;
        overflow-y: auto;
    }
    .analytics-scrollable-table::-webkit-scrollbar {
        width: 6px;
    }
    .analytics-scrollable-table::-webkit-scrollbar-track {
        background: rgba(15, 23, 42, 0.6);
    }
    .analytics-scrollable-table::-webkit-scrollbar-thumb {
        background: rgba(148, 163, 184, 0.4);
        border-radius: 4px;
    }
    .analytics-scrollable-table thead th {
        position: sticky;
        top: 0;
        z-index: 10;
        background-color: #1e293b !important;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
    }

    /* Navigation Tabs */
    .custom-analytics-tabs .nav-link.analytics-tab-btn {
        background-color: rgba(30, 41, 59, 0.6) !important;
        color: #94a3b8 !important;
        border: 1px solid rgba(255, 255, 255, 0.08) !important;
        border-radius: 8px !important;
        padding: 0.55rem 1.1rem !important;
        font-weight: 600 !important;
        font-size: 0.84rem !important;
        transition: all 0.2s ease-in-out !important;
        display: flex;
        align-items: center;
    }
    .custom-analytics-tabs .nav-link.analytics-tab-btn:hover {
        color: #38bdf8 !important;
        border-color: rgba(56, 189, 248, 0.3) !important;
        background-color: rgba(56, 189, 248, 0.08) !important;
    }
    .custom-analytics-tabs .nav-link.analytics-tab-btn.active {
        background-color: #0284c7 !important;
        color: #ffffff !important;
        border-color: #38bdf8 !important;
        box-shadow: 0 4px 14px rgba(2, 132, 199, 0.35) !important;
    }

    /* Products & Bundles Unit Custom Styles */
    .product-stat-card {
        border-radius: 12px;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .product-stat-card:hover {
        transform: translateY(-2px);
    }
    .product-stat-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
    }
    .bundle-card-item {
        background: rgba(15, 23, 42, 0.65) !important;
        border: 1px solid rgba(255, 255, 255, 0.08) !important;
        border-radius: 10px;
        transition: all 0.2s ease-in-out;
    }
    .bundle-card-item:hover {
        border-color: rgba(56, 189, 248, 0.4) !important;
        background: rgba(15, 23, 42, 0.9) !important;
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.3);
    }
    .status-pill {
        display: inline-flex;
        align-items: center;
        font-size: 0.72rem;
        font-weight: 600;
        padding: 3px 10px;
        border-radius: 20px;
        letter-spacing: 0.3px;
        white-space: nowrap;
    }
    .status-pill.best-seller {
        background: rgba(16, 185, 129, 0.15) !important;
        color: #34d399 !important;
        border: 1px solid rgba(16, 185, 129, 0.35) !important;
    }
    .status-pill.high-converter {
        background: rgba(56, 189, 248, 0.15) !important;
        color: #38bdf8 !important;
        border: 1px solid rgba(56, 189, 248, 0.35) !important;
    }
    .status-pill.high-friction {
        background: rgba(239, 68, 68, 0.15) !important;
        color: #f87171 !important;
        border: 1px solid rgba(239, 68, 68, 0.35) !important;
    }
    .status-pill.active {
        background: rgba(148, 163, 184, 0.12) !important;
        color: #cbd5e1 !important;
        border: 1px solid rgba(148, 163, 184, 0.25) !important;
    }
    .status-pill.top-performer {
        background: rgba(16, 185, 129, 0.15) !important;
        color: #34d399 !important;
        border: 1px solid rgba(16, 185, 129, 0.35) !important;
    }
    .status-pill.recovery-flow {
        background: rgba(245, 158, 11, 0.15) !important;
        color: #fbbf24 !important;
        border: 1px solid rgba(245, 158, 11, 0.35) !important;
    }

    /* Customer Retention Unit — Clean Consistent Boxes, Badges & Filter Dropdown */
    .ret-kpi-card {
        position: relative;
        overflow: visible !important;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        min-height: 132px;
        transition: border-color 0.18s ease, box-shadow 0.18s ease;
    }
    .ret-kpi-card:hover {
        border-color: rgba(56, 189, 248, 0.45) !important;
        z-index: 40;
    }
    .ret-formula-popover {
        visibility: hidden;
        opacity: 0;
        pointer-events: none;
        position: absolute;
        top: calc(100% + 8px);
        left: 0;
        width: 340px;
        max-width: 90vw;
        background: #0f172a !important;
        border: 1px solid rgba(56, 189, 248, 0.4) !important;
        border-radius: 10px;
        padding: 12px 14px;
        box-shadow: 0 18px 40px rgba(0, 0, 0, 0.65);
        z-index: 1080;
        transform: translateY(4px);
        transition: opacity 0.16s ease, transform 0.16s ease, visibility 0.16s ease;
    }
    .ret-formula-popover.align-end {
        left: auto;
        right: 0;
    }
    .ret-kpi-card:hover .ret-formula-popover,
    .ret-kpi-card:focus-within .ret-formula-popover {
        visibility: visible;
        opacity: 1;
        pointer-events: auto;
        transform: translateY(0);
    }
    .ret-formula-block {
        padding-bottom: 8px;
        margin-bottom: 8px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.07);
    }
    .ret-formula-block:last-child {
        padding-bottom: 0;
        margin-bottom: 0;
        border-bottom: none;
    }
    .ret-formula-title {
        font-size: 0.72rem;
        font-weight: 700;
        color: #f8fafc;
        margin-bottom: 2px;
    }
    .ret-formula-eq {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.69rem;
        color: #38bdf8;
        background: rgba(30, 41, 59, 0.85);
        border: 1px solid rgba(255, 255, 255, 0.06);
        border-radius: 5px;
        padding: 4px 7px;
        margin: 3px 0;
        display: block;
    }
    .ret-formula-note {
        font-size: 0.69rem;
        color: #94a3b8;
        line-height: 1.35;
    }
    .ret-kpi-icon {
        width: 36px;
        height: 36px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.95rem;
        background: rgba(56, 189, 248, 0.1) !important;
        color: #38bdf8 !important;
        border: 1px solid rgba(56, 189, 248, 0.22) !important;
        flex-shrink: 0;
    }
    .ret-kpi-value {
        font-size: 1.45rem;
        font-weight: 700;
        color: #f8fafc;
        line-height: 1.2;
        letter-spacing: -0.01em;
    }
    .ret-kpi-sub {
        border-top: 1px solid rgba(255, 255, 255, 0.06);
        padding-top: 8px;
        margin-top: 10px;
        font-size: 0.74rem;
        color: #94a3b8;
        line-height: 1.4;
    }
    .ret-defs-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 10px;
    }
    .ret-def-item {
        background: rgba(15, 23, 42, 0.55);
        border: 1px solid rgba(255, 255, 255, 0.06);
        border-radius: 8px;
        padding: 9px 12px;
    }
    .ret-def-term {
        font-size: 0.74rem;
        font-weight: 700;
        color: #e2e8f0;
        margin-bottom: 2px;
    }
    .ret-def-desc {
        font-size: 0.72rem;
        color: #94a3b8;
        line-height: 1.35;
        margin: 0;
    }
    .ret-table-scroll {
        max-height: 480px;
        overflow-y: auto;
        overflow-x: auto;
    }
    .ret-table-scroll thead th {
        position: sticky;
        top: 0;
        z-index: 10;
        background-color: #0f172a !important;
        box-shadow: 0 1px 0 rgba(255, 255, 255, 0.1);
        white-space: nowrap;
    }
    .ret-compact-table td,
    .ret-compact-table th {
        padding: 0.6rem 0.75rem !important;
    }
    /* High-contrast status pills immune to Tabler/Bootstrap .bg-* overrides */
    .ret-badge {
        display: inline-flex;
        align-items: center;
        font-size: 0.70rem !important;
        font-weight: 600 !important;
        padding: 3px 9px !important;
        border-radius: 6px !important;
        letter-spacing: 0.03em;
        white-space: nowrap;
        line-height: 1.3;
    }
    .ret-badge-completed {
        background: rgba(16, 185, 129, 0.16) !important;
        color: #34d399 !important;
        border: 1px solid rgba(16, 185, 129, 0.4) !important;
    }
    .ret-badge-processing {
        background: rgba(56, 189, 248, 0.16) !important;
        color: #38bdf8 !important;
        border: 1px solid rgba(56, 189, 248, 0.4) !important;
    }
    .ret-badge-cancelled {
        background: rgba(245, 158, 11, 0.16) !important;
        color: #fbbf24 !important;
        border: 1px solid rgba(245, 158, 11, 0.4) !important;
    }
    .ret-badge-returned {
        background: rgba(168, 85, 247, 0.16) !important;
        color: #c084fc !important;
        border: 1px solid rgba(168, 85, 247, 0.4) !important;
    }
    .ret-badge-failed {
        background: rgba(239, 68, 68, 0.16) !important;
        color: #f87171 !important;
        border: 1px solid rgba(239, 68, 68, 0.4) !important;
    }
    .ret-badge-neutral {
        background: rgba(148, 163, 184, 0.14) !important;
        color: #cbd5e1 !important;
        border: 1px solid rgba(148, 163, 184, 0.28) !important;
    }
    /* Custom button-press filter dropdown */
    .ret-filter-dropdown-wrap {
        position: relative;
    }
    .ret-filter-menu {
        display: none;
        position: absolute;
        top: calc(100% + 6px);
        right: 0;
        z-index: 1050;
        width: 290px;
        background: #0f172a !important;
        border: 1px solid rgba(148, 163, 184, 0.28) !important;
        border-radius: 10px;
        padding: 14px;
        box-shadow: 0 16px 36px rgba(0, 0, 0, 0.55);
    }
    .ret-filter-menu.show {
        display: block;
    }
    .ret-filter-label {
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #94a3b8;
        margin-bottom: 6px;
        display: block;
    }
    .ret-filter-pill {
        background: rgba(30, 41, 59, 0.9) !important;
        color: #cbd5e1 !important;
        border: 1px solid rgba(148, 163, 184, 0.25) !important;
        border-radius: 6px !important;
        padding: 4px 10px !important;
        font-size: 0.74rem !important;
        font-weight: 600 !important;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .ret-filter-pill:hover {
        border-color: rgba(56, 189, 248, 0.5) !important;
        color: #f8fafc !important;
    }
    .ret-filter-pill.active {
        background: rgba(2, 132, 199, 0.28) !important;
        color: #38bdf8 !important;
        border-color: #38bdf8 !important;
    }
    .ret-modal-stat {
        background: rgba(15, 23, 42, 0.75) !important;
        border: 1px solid rgba(255, 255, 255, 0.08) !important;
        border-radius: 8px;
        padding: 12px 14px;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    /* Heatmap Styling */
    .heatmap-grid {
        display: grid;
        grid-template-columns: 46px repeat(24, 1fr);
        gap: 3px;
        align-items: center;
    }
    .heatmap-header-cell {
        font-size: 0.62rem;
        color: #94a3b8;
        text-align: center;
        font-family: monospace;
        padding-bottom: 2px;
    }
    .heatmap-day-label {
        font-size: 0.70rem;
        font-weight: 600;
        color: #cbd5e1;
        padding-right: 4px;
        text-align: right;
    }
    .heatmap-cell {
        height: 24px;
        border-radius: 4px;
        cursor: pointer;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        border: 1px solid rgba(255, 255, 255, 0.04);
    }
    .heatmap-cell:hover {
        transform: scale(1.25);
        z-index: 20;
        box-shadow: 0 0 12px rgba(56, 189, 248, 0.7);
        border: 1px solid #ffffff !important;
    }

    /* Floating Bulk Recovery Action Bar */
    .floating-bulk-bar {
        position: sticky;
        bottom: 15px;
        z-index: 100;
        background: rgba(15, 23, 42, 0.95);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(56, 189, 248, 0.4);
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.6), 0 0 15px rgba(56, 189, 248, 0.2);
        border-radius: 12px;
        padding: 10px 18px;
        animation: slideUpBulk 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    @keyframes slideUpBulk {
        from { transform: translateY(30px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }
    .cart-filter-btn {
        transition: all 0.2s ease-in-out;
        font-size: 0.76rem !important;
        font-weight: 600 !important;
        padding: 4px 12px !important;
        border-radius: 20px !important;
    }
    .cart-filter-btn.active {
        background: #0284c7 !important;
        color: #ffffff !important;
        border-color: #38bdf8 !important;
        box-shadow: 0 2px 8px rgba(2, 132, 199, 0.4) !important;
    }
</style>

<div class="container-fluid py-3 analytics-dashboard">
    <!-- Header & Date Filter -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 pb-3 border-bottom border-secondary border-opacity-25">
        <div>
            <h1 class="h3 mb-1 fw-bold text-white">
                <i class="fa fa-chart-line text-info me-2"></i> First-Party Ecommerce Analytics
            </h1>
            <p class="text-secondary small mb-0">High-performance real-time telemetry, revenue conversion metrics, and shopper journeys &bull; <span class="text-info font-monospace">KSA Time (AST / UTC+3)</span></p>
        </div>
        <div class="mt-3 mt-md-0">
            <form id="analyticsDateForm" class="d-flex align-items-center flex-wrap gap-2">
                <input type="hidden" name="event_filter" id="hiddenEventFilterInput" value="{{ $selectedEventFilter }}">
                <div class="d-flex align-items-center">
                    <span class="text-secondary fs-8 me-2 fw-semibold"><i class="fa fa-calendar-alt text-info me-1"></i> From:</span>
                    <input type="date" id="startDateInput" name="start_date" class="form-control form-control-sm bg-dark text-light border-secondary fs-8 py-1 px-2 rounded-2" value="{{ $startDateStr }}" required>
                </div>
                <div class="d-flex align-items-center ms-md-1">
                    <span class="text-secondary fs-8 me-2 fw-semibold">To:</span>
                    <input type="date" id="endDateInput" name="end_date" class="form-control form-control-sm bg-dark text-light border-secondary fs-8 py-1 px-2 rounded-2" value="{{ $endDateStr }}" required>
                </div>
                <button type="submit" id="btnFilterApply" class="btn btn-sm btn-primary fw-semibold px-3 py-1 shadow-sm fs-8 ms-md-1">
                    <i class="fa fa-filter me-1"></i> Apply Filter
                </button>
                <div class="dropdown ms-md-1">
                    <button class="btn btn-sm btn-outline-info dropdown-toggle fw-semibold px-3 py-1 shadow-sm fs-8 d-flex align-items-center" type="button" id="exportDropdownBtn" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fa fa-download me-1.5"></i> Export CSV
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end bg-dark border border-secondary shadow-lg py-1 fs-8" aria-labelledby="exportDropdownBtn" style="min-width: 250px;">
                        <li><h6 class="dropdown-header text-info text-uppercase fs-9 fw-bold">Select Export Dataset</h6></li>
                        <li>
                            <a class="dropdown-item text-light d-flex align-items-center py-2 px-3 btn-export-trigger" href="#" data-export-type="abandoned_carts">
                                <i class="fa fa-shopping-cart text-warning me-2" style="width: 16px;"></i>
                                <div>
                                    <div class="fw-semibold">Abandoned Carts (Leads)</div>
                                    <small class="text-secondary fs-9">Customer phones, cart values, drop-off step</small>
                                </div>
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item text-light d-flex align-items-center py-2 px-3 btn-export-trigger" href="#" data-export-type="orders">
                                <i class="fa fa-receipt text-success me-2" style="width: 16px;"></i>
                                <div>
                                    <div class="fw-semibold">Orders & Revenue</div>
                                    <small class="text-secondary fs-9">Orders with payment status & UTM source</small>
                                </div>
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item text-light d-flex align-items-center py-2 px-3 btn-export-trigger" href="#" data-export-type="marketing">
                                <i class="fa fa-bullhorn text-primary me-2" style="width: 16px;"></i>
                                <div>
                                    <div class="fw-semibold">Marketing Attribution</div>
                                    <small class="text-secondary fs-9">Sessions, CVR, AOV & revenue by channel</small>
                                </div>
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item text-light d-flex align-items-center py-2 px-3 btn-export-trigger" href="#" data-export-type="products">
                                <i class="fa fa-boxes text-info me-2" style="width: 16px;"></i>
                                <div>
                                    <div class="fw-semibold">Product Performance</div>
                                    <small class="text-secondary fs-9">Views, add-to-carts, sales & revenue</small>
                                </div>
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item text-light d-flex align-items-center py-2 px-3 btn-export-trigger" href="#" data-export-type="customer_retention">
                                <i class="fa fa-user-check me-2" style="width: 16px; color: #a855f7;"></i>
                                <div>
                                    <div class="fw-semibold">Customer Retention & VIPs</div>
                                    <small class="text-secondary fs-9">Repeat buyers, Total Spend (LTV) & AOV</small>
                                </div>
                            </a>
                        </li>
                        <li><hr class="dropdown-divider border-secondary opacity-50 my-1"></li>
                        <li>
                            <a class="dropdown-item text-light d-flex align-items-center py-2 px-3 btn-export-trigger" href="#" data-export-type="events">
                                <i class="fa fa-stream text-danger me-2" style="width: 16px;"></i>
                                <div>
                                    <div class="fw-semibold">Raw Events Stream</div>
                                    <small class="text-secondary fs-9">Complete event logs for current filter</small>
                                </div>
                            </a>
                        </li>
                    </ul>
                </div>
            </form>
        </div>
    </div>

    <!-- Unit 1: Real-time KPI Cards Container (Persistent across all tabs) -->
    <div id="unit-kpis" class="mb-4">
        <div class="row g-3">
            @for ($i = 0; $i < 5; $i++)
            <div class="col-xl col-md-4 col-sm-6">
                <div class="card analytics-card h-100 p-3 skeleton-loader skeleton-card">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="w-75">
                            <div class="skeleton-loader mb-2" style="height: 12px; width: 60%;"></div>
                            <div class="skeleton-loader" style="height: 24px; width: 80%;"></div>
                        </div>
                        <div class="skeleton-loader rounded-circle" style="width: 40px; height: 40px;"></div>
                    </div>
                </div>
            </div>
            @endfor
        </div>
    </div>

    <!-- Dashboard Navigation Tabs -->
    <ul class="nav nav-pills custom-analytics-tabs mb-4 gap-2 border-bottom border-secondary border-opacity-25 pb-3" id="analyticsTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link analytics-tab-btn active" id="tab-btn-overview" data-bs-toggle="pill" data-bs-target="#tab-overview" type="button" role="tab" aria-controls="tab-overview" aria-selected="true">
                <i class="fa fa-chart-pie me-1.5 text-info"></i> Overview & Traffic
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link analytics-tab-btn" id="tab-btn-products" data-bs-toggle="pill" data-bs-target="#tab-products" type="button" role="tab" aria-controls="tab-products" aria-selected="false">
                <i class="fa fa-boxes me-1.5 text-warning"></i> Products & Bundles
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link analytics-tab-btn" id="tab-btn-marketing" data-bs-toggle="pill" data-bs-target="#tab-marketing" type="button" role="tab" aria-controls="tab-marketing" aria-selected="false">
                <i class="fa fa-bullhorn me-1.5 text-primary"></i> Marketing & Attribution
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link analytics-tab-btn" id="tab-btn-recovery" data-bs-toggle="pill" data-bs-target="#tab-recovery" type="button" role="tab" aria-controls="tab-recovery" aria-selected="false">
                <i class="fa fa-shopping-cart me-1.5 text-success"></i> Cart Recovery & Active Carts
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link analytics-tab-btn" id="tab-btn-retention" data-bs-toggle="pill" data-bs-target="#tab-retention" type="button" role="tab" aria-controls="tab-retention" aria-selected="false">
                <i class="fa fa-user-check me-1.5" style="color: #a855f7;"></i> Customer Retention
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link analytics-tab-btn" id="tab-btn-live" data-bs-toggle="pill" data-bs-target="#tab-live" type="button" role="tab" aria-controls="tab-live" aria-selected="false">
                <i class="fa fa-stream me-1.5 text-danger"></i> Live Stream & Journey
            </button>
        </li>
        {{-- Temporarily disabled: SQL Insights & Audit tab
        <li class="nav-item" role="presentation">
            <button class="nav-link analytics-tab-btn" id="tab-btn-sql-insights" data-bs-toggle="pill" data-bs-target="#tab-sql-insights" type="button" role="tab" aria-controls="tab-sql-insights" aria-selected="false">
                <i class="fa fa-database me-1.5 text-info"></i> SQL Insights & Audit
                <span class="badge ms-1.5" style="background: rgba(56, 189, 248, 0.2); color: #38bdf8; font-size: 0.65rem;">KSA</span>
            </button>
        </li>
        --}}
    </ul>

    <!-- Tab Content Panels -->
    <div class="tab-content" id="analyticsTabsContent">
        <!-- Tab 1: Overview & Traffic -->
        <div class="tab-pane fade show active" id="tab-overview" role="tabpanel" aria-labelledby="tab-btn-overview">
            <!-- Unit 2: Revenue Trend & Conversion Funnel Charts Container -->
            <div id="unit-charts-funnel" class="mb-4">
                <div class="row g-3">
                    <div class="col-lg-7">
                        <div class="card analytics-card h-100 skeleton-loader skeleton-chart p-3">
                            <div class="skeleton-loader mb-3" style="height: 18px; width: 30%;"></div>
                            <div class="skeleton-loader" style="height: 220px; width: 100%;"></div>
                        </div>
                    </div>
                    <div class="col-lg-5">
                        <div class="card analytics-card h-100 skeleton-loader skeleton-chart p-3">
                            <div class="skeleton-loader mb-3" style="height: 18px; width: 30%;"></div>
                            <div class="skeleton-loader" style="height: 220px; width: 100%;"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Unit 3: Traffic Channels, Devices & Payment Methods Container -->
            <div id="unit-traffic-devices" class="mb-4">
                <div class="row g-3">
                    <div class="col-lg-4">
                        <div class="card analytics-card h-100 skeleton-loader skeleton-table p-3">
                            <div class="skeleton-loader mb-3" style="height: 18px; width: 40%;"></div>
                            <div class="skeleton-loader" style="height: 220px; width: 100%;"></div>
                        </div>
                    </div>
                    <div class="col-lg-3">
                        <div class="card analytics-card h-100 skeleton-loader skeleton-table p-3">
                            <div class="skeleton-loader mb-3" style="height: 18px; width: 40%;"></div>
                            <div class="skeleton-loader" style="height: 220px; width: 100%;"></div>
                        </div>
                    </div>
                    <div class="col-lg-2">
                        <div class="card analytics-card h-100 skeleton-loader skeleton-chart p-3">
                            <div class="skeleton-loader mb-3" style="height: 18px; width: 50%;"></div>
                            <div class="skeleton-loader" style="height: 220px; width: 100%;"></div>
                        </div>
                    </div>
                    <div class="col-lg-3">
                        <div class="card analytics-card h-100 skeleton-loader skeleton-chart p-3">
                            <div class="skeleton-loader mb-3" style="height: 18px; width: 50%;"></div>
                            <div class="skeleton-loader" style="height: 220px; width: 100%;"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tab 2: Products & Bundles -->
        <div class="tab-pane fade" id="tab-products" role="tabpanel" aria-labelledby="tab-btn-products">
            <!-- Unit 4: Product Performance & Bundle Intelligence Container -->
            <div id="unit-products-bundles" class="mb-4">
                <div class="row g-3">
                    <div class="col-lg-7">
                        <div class="card analytics-card h-100 skeleton-loader skeleton-table p-3">
                            <div class="skeleton-loader mb-3" style="height: 18px; width: 40%;"></div>
                            <div class="skeleton-loader" style="height: 260px; width: 100%;"></div>
                        </div>
                    </div>
                    <div class="col-lg-5">
                        <div class="card analytics-card h-100 skeleton-loader skeleton-table p-3">
                            <div class="skeleton-loader mb-3" style="height: 18px; width: 40%;"></div>
                            <div class="skeleton-loader" style="height: 260px; width: 100%;"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tab 3: Marketing & Attribution -->
        <div class="tab-pane fade" id="tab-marketing" role="tabpanel" aria-labelledby="tab-btn-marketing">
            <!-- Unit 5: UTM Campaign ROI & Attribution Matrix Container -->
            <div id="unit-campaigns-attribution" class="mb-4">
                <div class="row g-3">
                    <div class="col-lg-8">
                        <div class="card analytics-card h-100 skeleton-loader skeleton-table p-3">
                            <div class="skeleton-loader mb-3" style="height: 18px; width: 35%;"></div>
                            <div class="skeleton-loader" style="height: 260px; width: 100%;"></div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="card analytics-card h-100 skeleton-loader skeleton-table p-3">
                            <div class="skeleton-loader mb-3" style="height: 18px; width: 45%;"></div>
                            <div class="skeleton-loader" style="height: 260px; width: 100%;"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tab 4: Cart Recovery & Active Carts -->
        <div class="tab-pane fade" id="tab-recovery" role="tabpanel" aria-labelledby="tab-btn-recovery">
            <!-- Unit 6: Active & Abandoned Cart Recovery Container -->
            <div id="unit-cart-recovery" class="mb-4">
                <div class="card analytics-card skeleton-loader skeleton-table p-3 mb-3">
                    <div class="skeleton-loader mb-3" style="height: 18px; width: 30%;"></div>
                    <div class="skeleton-loader" style="height: 320px; width: 100%;"></div>
                </div>
                <div class="row g-3">
                    <div class="col-lg-6">
                        <div class="card analytics-card skeleton-loader skeleton-table p-3">
                            <div class="skeleton-loader mb-3" style="height: 18px; width: 40%;"></div>
                            <div class="skeleton-loader" style="height: 180px; width: 100%;"></div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="card analytics-card skeleton-loader skeleton-table p-3">
                            <div class="skeleton-loader mb-3" style="height: 18px; width: 40%;"></div>
                            <div class="skeleton-loader" style="height: 180px; width: 100%;"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tab 5: Live Stream & Journey -->
        <div class="tab-pane fade" id="tab-live" role="tabpanel" aria-labelledby="tab-btn-live">
            <!-- Unit 7: Live Event Stream Feed Container -->
            <div id="unit-live-events" class="mb-4">
                <div class="card analytics-card skeleton-loader skeleton-table p-3">
                    <div class="skeleton-loader mb-3" style="height: 18px; width: 25%;"></div>
                    <div class="skeleton-loader" style="height: 320px; width: 100%;"></div>
                </div>
            </div>
        </div>

        <!-- Tab 6: Customer Retention, Repeat Buyers & Universal Customer Lookup -->
        <div class="tab-pane fade" id="tab-retention" role="tabpanel" aria-labelledby="tab-btn-retention">
            <!-- Unit 8: Live Ecommerce Customer Retention Container -->
            <div id="unit-customer-retention" class="mb-4">
                <div class="card analytics-card skeleton-loader skeleton-table p-3 mb-3">
                    <div class="skeleton-loader mb-2" style="height: 18px; width: 35%;"></div>
                    <div class="skeleton-loader" style="height: 42px; width: 100%;"></div>
                </div>
                <div class="row g-3 mb-3">
                    @for ($i = 0; $i < 4; $i++)
                    <div class="col-md-3 col-sm-6">
                        <div class="card analytics-card p-3 skeleton-loader skeleton-card">
                            <div class="skeleton-loader mb-2" style="height: 12px; width: 55%;"></div>
                            <div class="skeleton-loader" style="height: 24px; width: 75%;"></div>
                        </div>
                    </div>
                    @endfor
                </div>
                <div class="card analytics-card skeleton-loader skeleton-table p-3">
                    <div class="skeleton-loader mb-3" style="height: 18px; width: 30%;"></div>
                    <div class="skeleton-loader" style="height: 300px; width: 100%;"></div>
                </div>
            </div>
        </div>

        {{-- Temporarily disabled: Tab 6: Extensible SQL Insights & Operational Audit (KSA Only)
        <div class="tab-pane fade" id="tab-sql-insights" role="tabpanel" aria-labelledby="tab-btn-sql-insights">
            <div id="unit-sql-insights" class="mb-4">
                <!-- SQL Insights Control Bar -->
                <div class="card analytics-card mb-3 p-3">
                    <div class="d-flex flex-column flex-xl-row justify-content-between align-items-xl-center gap-3">
                        <div>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <h5 class="mb-0 fw-bold text-white fs-6">
                                    <i class="fa fa-database text-info me-1.5"></i> SQL-Driven Operational Audit & Insights
                                </h5>
                                <span class="badge font-monospace" style="background: rgba(16, 185, 129, 0.16); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.35); font-size: 0.7rem;">
                                    <i class="fa fa-shield-alt me-1"></i>KSA Traffic Only (country = SA)
                                </span>
                            </div>
                            <p class="text-secondary small mb-0 mt-1">
                                Powered by declarative SQL queries in <code class="text-info">app/Services/AnalyticsSqlReports.php</code> &bull; Add any SQL query in backend to auto-render charts, tables &amp; CSV exports.
                            </p>
                        </div>

                        <div class="d-flex align-items-center flex-wrap gap-2">
                            <div class="d-flex align-items-center">
                                <span class="text-secondary fs-8 me-1.5 fw-semibold">From:</span>
                                <input type="date" id="sqlStartDateInput" class="form-control form-control-sm bg-dark text-light border-secondary fs-8 py-1 px-2 rounded-2" value="{{ $sqlDefaultStartDate ?? '2026-11-01' }}">
                            </div>
                            <div class="d-flex align-items-center">
                                <span class="text-secondary fs-8 me-1.5 fw-semibold">To:</span>
                                <input type="date" id="sqlEndDateInput" class="form-control form-control-sm bg-dark text-light border-secondary fs-8 py-1 px-2 rounded-2" value="{{ $sqlDefaultEndDate ?? now('Asia/Riyadh')->format('Y-m-d') }}">
                            </div>
                            <button type="button" id="btnSqlRunAll" class="btn btn-sm btn-info text-dark fw-bold px-3 py-1 fs-8">
                                <i class="fa fa-play me-1"></i> Run Queries
                            </button>
                            <div class="btn-group btn-group-sm" role="group" aria-label="Quick Ranges">
                                <button type="button" class="btn btn-outline-secondary text-light fs-9 sql-preset-btn" data-preset="nov1">Nov 1 &rarr; Now</button>
                                <button type="button" class="btn btn-outline-secondary text-light fs-9 sql-preset-btn" data-preset="7d">7D</button>
                                <button type="button" class="btn btn-outline-secondary text-light fs-9 sql-preset-btn" data-preset="30d">30D</button>
                                <button type="button" class="btn btn-outline-secondary text-light fs-9 sql-preset-btn" data-preset="sync">Sync Top</button>
                            </div>
                        </div>
                    </div>

                    <!-- Dynamic Category Filter Pills -->
                    <div id="sqlInsightsCategories" class="d-flex align-items-center flex-wrap gap-2 mt-3 pt-2 border-top border-secondary border-opacity-25">
                        <span class="text-secondary fs-9 text-uppercase fw-bold me-1"><i class="fa fa-layer-group me-1"></i> Filter:</span>
                        <button type="button" class="btn btn-sm btn-outline-secondary cart-filter-btn active" data-sql-cat="all">All Reports</button>
                    </div>
                </div>

                <!-- Dynamic SQL Report Cards Grid -->
                <div id="sqlInsightsGrid" class="row g-3">
                    <div class="col-12">
                        <div class="card analytics-card p-4 text-center">
                            <i class="fa fa-spinner fa-spin fa-2x text-info mb-2"></i>
                            <div class="text-secondary fs-8">Initializing SQL Insights Engine...</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        --}}
    </div>
</div>

<!-- Visitor Journey Modal -->
<div class="modal fade" id="visitorJourneyModal" tabindex="-1" aria-labelledby="visitorJourneyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content analytics-card border border-secondary border-opacity-25 shadow-lg" style="background: #1e293b; color: #f8fafc;">
            <div class="modal-header border-bottom border-secondary border-opacity-25 py-3 px-4" style="background: rgba(15, 23, 42, 0.8);">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 42px; height: 42px; background: rgba(56, 189, 248, 0.15); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.3);">
                        <i class="fa fa-route fa-lg"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-white mb-0" id="visitorJourneyModalLabel">Customer Session Clickstream Journey</h5>
                        <span class="text-secondary fs-9" id="visitorJourneySubTitle">Full end-to-end navigational timeline & interaction history</span>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="visitorJourneyModalBody">
                <div class="text-center py-5">
                    <i class="fa fa-spinner fa-spin fa-2x text-info"></i>
                    <p class="mt-2 text-secondary fs-8">Loading customer session journey timeline...</p>
                </div>
            </div>
            <div class="modal-footer border-top border-secondary border-opacity-25 py-2.5 px-4" style="background: rgba(15, 23, 42, 0.6);">
                <span class="text-secondary fs-9 me-auto">
                    <i class="fa fa-clock text-info me-1"></i> Recorded in KSA Local Time (Asia/Riyadh)
                </span>
                <button type="button" class="btn btn-sm btn-secondary px-3" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Product Cross-Sell Attachment Modal -->
<div class="modal fade" id="productAffinityModal" tabindex="-1" aria-labelledby="productAffinityModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content analytics-card border border-secondary border-opacity-25 shadow-lg" style="background: #1e293b; color: #f8fafc;">
            <div class="modal-header border-bottom border-secondary border-opacity-25 py-3 px-4" style="background: rgba(15, 23, 42, 0.8);">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 42px; height: 42px; background: rgba(56, 189, 248, 0.15); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.3);">
                        <i class="fa fa-layer-group fa-lg"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-white mb-0" id="productAffinityModalLabel">Product Cross-Sell & Basket Intelligence</h5>
                        <span class="text-secondary fs-9" id="productAffinitySubTitle">Analysis based on multi-item completed orders</span>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="productAffinityModalBody">
                <div class="text-center py-5">
                    <i class="fa fa-spinner fa-spin fa-2x text-info"></i>
                    <p class="mt-2 text-secondary fs-8">Loading product cross-sell analytics...</p>
                </div>
            </div>
            <div class="modal-footer border-top border-secondary border-opacity-25 py-2.5 px-4" style="background: rgba(15, 23, 42, 0.6);">
                <span class="text-secondary fs-9 me-auto">
                    <i class="fa fa-info-circle text-info me-1"></i> Attachment Rate = (Co-purchased Orders / Total Product Orders) × 100%
                </span>
                <button type="button" class="btn btn-sm btn-secondary px-3" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Cart Recovery Dispatch Modal -->
<div class="modal fade" id="cartRecoveryModal" tabindex="-1" aria-labelledby="cartRecoveryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content analytics-card border border-secondary border-opacity-25 shadow-lg" style="background: #1e293b; color: #f8fafc;">
            <div class="modal-header border-bottom border-secondary border-opacity-25 py-3 px-4" style="background: rgba(15, 23, 42, 0.8);">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 42px; height: 42px; background: rgba(245, 158, 11, 0.15); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.3);">
                        <i class="fa fa-shopping-cart fa-lg"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-white mb-0" id="cartRecoveryModalLabel">Dispatch Cart Recovery</h5>
                        <span class="text-secondary fs-9" id="cartRecoverySubTitle">Re-engage high-intent shopper with 1-click cart restoration</span>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="cartRecoveryModalBody">
                <div class="text-center py-5">
                    <i class="fa fa-spinner fa-spin fa-2x text-warning"></i>
                    <p class="mt-2 text-secondary fs-8">Loading cart recovery details...</p>
                </div>
            </div>
            <div class="modal-footer border-top border-secondary border-opacity-25 py-2.5 px-4" style="background: rgba(15, 23, 42, 0.6);">
                <span class="text-secondary fs-9 me-auto">
                    <i class="fa fa-shield-alt text-success me-1"></i> Pre-configured tracking link<!-- with automatic coupon insertion -->
                </span>
                <button type="button" class="btn btn-sm btn-secondary px-3" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Bulk Cart Recovery Modal -->
<div class="modal fade" id="bulkRecoveryModal" tabindex="-1" aria-labelledby="bulkRecoveryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content analytics-card border border-secondary border-opacity-25 shadow-lg" style="background: #1e293b; color: #f8fafc;">
            <div class="modal-header border-bottom border-secondary border-opacity-25 py-3 px-4" style="background: rgba(15, 23, 42, 0.8);">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 42px; height: 42px; background: rgba(16, 185, 129, 0.15); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.3);">
                        <i class="fa fa-paper-plane fa-lg"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-white mb-0" id="bulkRecoveryModalLabel">Dispatch Bulk Cart Recovery</h5>
                        <span class="text-secondary fs-9" id="bulkRecoverySubTitle">Send batch recovery messages to selected high-intent carts</span>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="bulkRecoveryModalBody">
                <!-- Injected via JS -->
            </div>
            <div class="modal-footer border-top border-secondary border-opacity-25 py-2.5 px-4" style="background: rgba(15, 23, 42, 0.6);">
                <span class="text-secondary fs-9 me-auto">
                    <i class="fa fa-shield-alt text-success me-1"></i> Respects customer opt-out and logs recovery events
                </span>
                <button type="button" class="btn btn-sm btn-secondary px-3" data-bs-dismiss="modal">Cancel</button>
            </div>
        </div>
    </div>
</div>

<!-- Customer Past Orders & Profile Modal (Any Customer) -->
<div class="modal fade" id="customerOrdersModal" tabindex="-1" aria-labelledby="customerOrdersModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
        <div class="modal-content analytics-card border border-secondary border-opacity-25 shadow-lg" style="background: #1e293b; color: #f8fafc;">
            <div class="modal-header border-bottom border-secondary border-opacity-25 py-3 px-4" style="background: rgba(15, 23, 42, 0.85);">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 42px; height: 42px; background: rgba(168, 85, 247, 0.15); color: #c084fc; border: 1px solid rgba(168, 85, 247, 0.35);">
                        <i class="fa fa-user-clock fa-lg"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-white mb-0" id="customerOrdersModalLabel">Customer Order History</h5>
                        <span class="text-secondary fs-9" id="customerOrdersSubTitle">Live records from ec_customers, ec_orders & payments</span>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="customerOrdersModalBody">
                <div class="text-center py-5">
                    <i class="fa fa-spinner fa-spin fa-2x text-info"></i>
                    <p class="mt-2 text-secondary fs-8">Loading customer profile & past orders...</p>
                </div>
            </div>
            <div class="modal-footer border-top border-secondary border-opacity-25 py-2.5 px-4" style="background: rgba(15, 23, 42, 0.6);">
                <span class="text-secondary fs-9 me-auto">
                    <i class="fa fa-database text-info me-1"></i> LTV & AOV exclude cancelled, returned, draft, and unpaid trash attempts
                </span>
                <button type="button" class="btn btn-sm btn-secondary px-3" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

<!-- Core Analytics AJAX Engine Script -->
<script>
(function() {
function initAnalyticsDashboard() {
    const endpoints = {
        'kpis': "{{ route('analytics.ajax.kpis') }}",
        'charts-funnel': "{{ route('analytics.ajax.charts-funnel') }}",
        'traffic-devices': "{{ route('analytics.ajax.traffic-devices') }}",
        'products-bundles': "{{ route('analytics.ajax.products-bundles') }}",
        'campaigns-attribution': "{{ route('analytics.ajax.campaigns-attribution') }}",
        'cart-recovery': "{{ route('analytics.ajax.cart-recovery') }}",
        'live-events': "{{ route('analytics.ajax.live-events') }}",
        'customer-retention': "{{ route('analytics.ajax.customer-retention') }}",
        'customer-search': "{{ route('analytics.ajax.customer-search') }}",
        'customer-orders-base': "{{ url('/admin/analytics/ajax/customer-orders') }}",
        {{-- 'sql-manifest': "{{ route('analytics.ajax.sql-reports.manifest') }}", --}}
        {{-- 'sql-run-base': "{{ url('/admin/analytics/ajax/sql-reports/run') }}", --}}
        {{-- 'sql-export-base': "{{ url('/admin/analytics/ajax/sql-reports/export') }}", --}}
        'send-recovery-email': "{{ route('analytics.send-recovery-email') }}",
        'send-recovery-sms': "{{ route('analytics.send-recovery-sms') }}",
        'send-bulk-recovery': "{{ route('analytics.send-bulk-recovery') }}"
    };

    function getDateParams() {
        const startDate = document.getElementById('startDateInput')?.value || '';
        const endDate = document.getElementById('endDateInput')?.value || '';
        const eventFilter = document.getElementById('hiddenEventFilterInput')?.value || 'all';
        return new URLSearchParams({
            start_date: startDate,
            end_date: endDate,
            event_filter: eventFilter
        });
    }

    // Skeletons Registry
    const skeletonTemplates = {
        kpis: `
            <div class="row g-3">
                ${Array(5).fill(0).map(() => `
                    <div class="col-xl col-md-4 col-sm-6">
                        <div class="card analytics-card h-100 p-3 skeleton-loader skeleton-card">
                            <div class="d-flex align-items-center justify-content-between">
                                <div class="w-75">
                                    <div class="skeleton-loader mb-2" style="height: 12px; width: 60%;"></div>
                                    <div class="skeleton-loader" style="height: 24px; width: 80%;"></div>
                                </div>
                                <div class="skeleton-loader rounded-circle" style="width: 40px; height: 40px;"></div>
                            </div>
                        </div>
                    </div>
                `).join('')}
            </div>
        `,
        'charts-funnel': `
            <div class="row g-3">
                <div class="col-lg-7">
                    <div class="card analytics-card h-100 skeleton-loader skeleton-chart p-3">
                        <div class="skeleton-loader mb-3" style="height: 18px; width: 30%;"></div>
                        <div class="skeleton-loader" style="height: 220px; width: 100%;"></div>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="card analytics-card h-100 skeleton-loader skeleton-chart p-3">
                        <div class="skeleton-loader mb-3" style="height: 18px; width: 30%;"></div>
                        <div class="skeleton-loader" style="height: 220px; width: 100%;"></div>
                    </div>
                </div>
            </div>
        `,
        'traffic-devices': `
            <div class="row g-3">
                <div class="col-lg-4">
                    <div class="card analytics-card h-100 skeleton-loader skeleton-table p-3">
                        <div class="skeleton-loader mb-3" style="height: 18px; width: 40%;"></div>
                        <div class="skeleton-loader" style="height: 220px; width: 100%;"></div>
                    </div>
                </div>
                <div class="col-lg-3">
                    <div class="card analytics-card h-100 skeleton-loader skeleton-table p-3">
                        <div class="skeleton-loader mb-3" style="height: 18px; width: 40%;"></div>
                        <div class="skeleton-loader" style="height: 220px; width: 100%;"></div>
                    </div>
                </div>
                <div class="col-lg-2">
                    <div class="card analytics-card h-100 skeleton-loader skeleton-chart p-3">
                        <div class="skeleton-loader mb-3" style="height: 18px; width: 50%;"></div>
                        <div class="skeleton-loader" style="height: 220px; width: 100%;"></div>
                    </div>
                </div>
                <div class="col-lg-3">
                    <div class="card analytics-card h-100 skeleton-loader skeleton-chart p-3">
                        <div class="skeleton-loader mb-3" style="height: 18px; width: 50%;"></div>
                        <div class="skeleton-loader" style="height: 220px; width: 100%;"></div>
                    </div>
                </div>
            </div>
            <!-- Row 2: Heatmap & Curve Skeleton Loaders -->
            <div class="row g-3 mt-1">
                <!-- Heatmap Grid Skeleton -->
                <div class="col-lg-7">
                    <div class="card analytics-card h-100 p-3">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="skeleton-loader" style="height: 18px; width: 45%;"></div>
                            <div class="skeleton-loader" style="height: 20px; width: 25%;"></div>
                        </div>
                        <div class="skeleton-loader mb-3" style="height: 12px; width: 60%;"></div>
                        <div class="skeleton-loader" style="height: 200px; width: 100%;"></div>
                    </div>
                </div>

                <!-- 24-Hour Activity Curve Skeleton -->
                <div class="col-lg-5">
                    <div class="card analytics-card h-100 p-3">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="skeleton-loader" style="height: 18px; width: 50%;"></div>
                            <div class="skeleton-loader" style="height: 20px; width: 30%;"></div>
                        </div>
                        <div class="skeleton-loader mb-3" style="height: 160px; width: 100%;"></div>
                        <div class="row g-2">
                            <div class="col-6">
                                <div class="skeleton-loader" style="height: 40px; width: 100%;"></div>
                            </div>
                            <div class="col-6">
                                <div class="skeleton-loader" style="height: 40px; width: 100%;"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `,
        'products-bundles': `
            <div class="row g-3 mb-3">
                ${Array(4).fill(0).map(() => `
                    <div class="col-md-3">
                        <div class="card analytics-card p-3 skeleton-loader skeleton-card">
                            <div class="skeleton-loader mb-2" style="height: 12px; width: 50%;"></div>
                            <div class="skeleton-loader" style="height: 22px; width: 70%;"></div>
                        </div>
                    </div>
                `).join('')}
            </div>
            <div class="row g-3">
                <div class="col-lg-8">
                    <div class="card analytics-card h-100 skeleton-loader skeleton-table p-3">
                        <div class="skeleton-loader mb-3" style="height: 18px; width: 40%;"></div>
                        <div class="skeleton-loader" style="height: 260px; width: 100%;"></div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="card analytics-card h-100 skeleton-loader skeleton-table p-3">
                        <div class="skeleton-loader mb-3" style="height: 18px; width: 40%;"></div>
                        <div class="skeleton-loader" style="height: 260px; width: 100%;"></div>
                    </div>
                </div>
            </div>
        `,
        'campaigns-attribution': `
            <div class="row g-3 mb-3">
                ${Array(4).fill(0).map(() => `
                    <div class="col-md-3 col-sm-6">
                        <div class="card analytics-card p-3 skeleton-loader skeleton-card">
                            <div class="skeleton-loader mb-2" style="height: 12px; width: 50%;"></div>
                            <div class="skeleton-loader" style="height: 22px; width: 70%;"></div>
                        </div>
                    </div>
                `).join('')}
            </div>
            <div class="row g-3">
                <div class="col-lg-8">
                    <div class="card analytics-card h-100 skeleton-loader skeleton-table p-3">
                        <div class="skeleton-loader mb-3" style="height: 18px; width: 40%;"></div>
                        <div class="skeleton-loader" style="height: 260px; width: 100%;"></div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="card analytics-card h-100 skeleton-loader skeleton-chart p-3">
                        <div class="skeleton-loader mb-3" style="height: 18px; width: 50%;"></div>
                        <div class="skeleton-loader" style="height: 260px; width: 100%;"></div>
                    </div>
                </div>
            </div>
        `,
        'cart-recovery': `
            <div class="row g-3 mb-3">
                ${Array(4).fill(0).map(() => `
                    <div class="col-md-3 col-sm-6">
                        <div class="card analytics-card p-3 skeleton-loader skeleton-card">
                            <div class="skeleton-loader mb-2" style="height: 12px; width: 50%;"></div>
                            <div class="skeleton-loader" style="height: 22px; width: 70%;"></div>
                        </div>
                    </div>
                `).join('')}
            </div>
            <div class="row g-3">
                <div class="col-12">
                    <div class="card analytics-card skeleton-loader skeleton-table p-3 mb-3">
                        <div class="skeleton-loader mb-3" style="height: 18px; width: 30%;"></div>
                        <div class="skeleton-loader" style="height: 320px; width: 100%;"></div>
                    </div>
                </div>
            </div>
            <div class="row g-3">
                <div class="col-lg-6">
                    <div class="card analytics-card h-100 skeleton-loader skeleton-table p-3">
                        <div class="skeleton-loader mb-3" style="height: 18px; width: 40%;"></div>
                        <div class="skeleton-loader" style="height: 180px; width: 100%;"></div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="card analytics-card h-100 skeleton-loader skeleton-table p-3">
                        <div class="skeleton-loader mb-3" style="height: 18px; width: 40%;"></div>
                        <div class="skeleton-loader" style="height: 180px; width: 100%;"></div>
                    </div>
                </div>
            </div>
        `,
        'live-events': `
            <div class="card analytics-card skeleton-loader skeleton-table p-3 mb-4">
                <div class="d-flex justify-content-between mb-3">
                    <div class="skeleton-loader" style="height: 20px; width: 30%;"></div>
                    <div class="skeleton-loader" style="height: 20px; width: 20%;"></div>
                </div>
                <div class="skeleton-loader mb-2" style="height: 48px; width: 100%;"></div>
                <div class="skeleton-loader mb-2" style="height: 48px; width: 100%;"></div>
                <div class="skeleton-loader mb-2" style="height: 48px; width: 100%;"></div>
                <div class="skeleton-loader mb-2" style="height: 48px; width: 100%;"></div>
                <div class="skeleton-loader" style="height: 48px; width: 100%;"></div>
            </div>
        `,
        'customer-retention': `
            <div class="card analytics-card skeleton-loader skeleton-table p-3 mb-3">
                <div class="skeleton-loader mb-2" style="height: 18px; width: 35%;"></div>
                <div class="skeleton-loader" style="height: 38px; width: 100%;"></div>
            </div>
            <div class="row g-3 mb-3">
                ${Array(4).fill(0).map(() => `
                    <div class="col-md-3 col-sm-6">
                        <div class="card analytics-card p-3 skeleton-loader skeleton-card">
                            <div class="skeleton-loader mb-2" style="height: 12px; width: 55%;"></div>
                            <div class="skeleton-loader" style="height: 24px; width: 75%;"></div>
                        </div>
                    </div>
                `).join('')}
            </div>
            <div class="row g-3 mb-3">
                <div class="col-lg-7">
                    <div class="card analytics-card h-100 skeleton-loader skeleton-chart p-3">
                        <div class="skeleton-loader mb-3" style="height: 18px; width: 40%;"></div>
                        <div class="skeleton-loader" style="height: 220px; width: 100%;"></div>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="card analytics-card h-100 skeleton-loader skeleton-table p-3">
                        <div class="skeleton-loader mb-3" style="height: 18px; width: 45%;"></div>
                        <div class="skeleton-loader" style="height: 220px; width: 100%;"></div>
                    </div>
                </div>
            </div>
            <div class="card analytics-card skeleton-loader skeleton-table p-3">
                <div class="skeleton-loader mb-3" style="height: 18px; width: 30%;"></div>
                <div class="skeleton-loader" style="height: 280px; width: 100%;"></div>
            </div>
        `
    };

    // Component Registry for Phase Dispatchers
    window.AnalyticsEngine = {
        endpoints: endpoints,
        getDateParams: getDateParams,
        renderers: {},
        loadedUnits: {},
        tabUnits: {
            'tab-overview': ['charts-funnel', 'traffic-devices'],
            'tab-products': ['products-bundles'],
            'tab-marketing': ['campaigns-attribution'],
            'tab-recovery': ['cart-recovery'],
            'tab-retention': ['customer-retention'],
            'tab-live': ['live-events']
            // 'tab-sql-insights': ['sql-insights']
        },
        registerRenderer: function (unitKey, renderFn) {
            this.renderers[unitKey] = renderFn;
        },
        fetchTab: function (tabId) {
            const units = this.tabUnits[tabId] || [];
            units.forEach(unitKey => {
                if (!this.loadedUnits[unitKey]) {
                    this.fetchUnit(unitKey);
                }
            });
        },
        fetchUnit: function (unitKey) {
            /* Temporarily disabled: SQL Insights tab
            if (unitKey === 'sql-insights') {
                this.loadedUnits[unitKey] = true;
                if (window.SqlInsightsEngine) {
                    window.SqlInsightsEngine.loadAll();
                }
                return;
            }
            */
            const container = document.getElementById('unit-' + unitKey);
            if (!container) return;

            if (skeletonTemplates[unitKey]) {
                container.innerHTML = skeletonTemplates[unitKey];
            }

            const url = (unitKey === 'live-events' && typeof window.buildLiveEventsUrl === 'function')
                ? window.buildLiveEventsUrl()
                : (unitKey === 'customer-retention' && typeof window.buildCustomerRetentionUrl === 'function')
                    ? window.buildCustomerRetentionUrl()
                    : (this.endpoints[unitKey] + '?' + this.getDateParams().toString());

            fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(res => {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(data => {
                this.loadedUnits[unitKey] = true;
                if (this.renderers[unitKey]) {
                    this.renderers[unitKey](data, container);
                } else {
                    console.log('Unit [' + unitKey + '] data received (pending renderer):', data);
                }
            })
            .catch(err => {
                console.error('Error fetching unit [' + unitKey + ']:', err);
                container.innerHTML = `
                    <div class="alert alert-danger mb-0 py-2 fs-8 d-flex align-items-center justify-content-between">
                        <span><i class="fa fa-exclamation-triangle me-1"></i> Failed to load ${unitKey} data.</span>
                        <button class="btn btn-sm btn-outline-light py-0 px-2 fs-9" onclick="window.AnalyticsEngine.fetchUnit('${unitKey}')">
                            <i class="fa fa-redo me-1"></i> Retry
                        </button>
                    </div>
                `;
            });
        },
        fetchAll: function () {
            this.loadedUnits = {};
            // Always fetch top persistent KPIs
            this.fetchUnit('kpis');
            // Fetch units for current active tab
            const activeTabPane = document.querySelector('#analyticsTabsContent .tab-pane.active');
            if (activeTabPane) {
                this.fetchTab(activeTabPane.id);
            } else {
                this.fetchTab('tab-overview');
            }
        }
    };

    // =========================================================================
    //  UNIT 1 RENDERER: Real-time KPI Cards
    // =========================================================================
    window.AnalyticsEngine.registerRenderer('kpis', function (res, container) {
        if (!res || res.status !== 'success' || !res.data) {
            container.innerHTML = `
                <div class="alert alert-danger mb-0 py-2 fs-8 d-flex align-items-center justify-content-between">
                    <span><i class="fa fa-exclamation-triangle me-1"></i> Failed to load KPI metrics.</span>
                    <button class="btn btn-sm btn-outline-light py-0 px-2 fs-9" onclick="window.AnalyticsEngine.fetchUnit('kpis')">Retry</button>
                </div>
            `;
            return;
        }

        const d = res.data;
        container.innerHTML = `
            <div class="row g-3">
                <!-- Total Revenue -->
                <div class="col-xl col-md-4 col-sm-6">
                    <div class="card analytics-card h-100 p-3 shadow-sm product-stat-card" style="background: linear-gradient(135deg, rgba(56, 189, 248, 0.08) 0%, rgba(30, 41, 59, 0.85) 100%) !important; border-left: 4px solid #38bdf8 !important;">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="analytics-stat-title text-info mb-1" style="letter-spacing: 0.5px;">Total Revenue</div>
                                <div class="h4 mb-0 analytics-stat-value text-white fw-bold text-nowrap">${d.total_revenue_formatted}</div>
                            </div>
                            <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: rgba(56, 189, 248, 0.15); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.3); flex-shrink: 0;">
                                <i class="fa fa-coins fa-lg"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Unique Visitors -->
                <div class="col-xl col-md-4 col-sm-6">
                    <div class="card analytics-card h-100 p-3 shadow-sm product-stat-card" style="background: linear-gradient(135deg, rgba(16, 185, 129, 0.08) 0%, rgba(30, 41, 59, 0.85) 100%) !important; border-left: 4px solid #10b981 !important;">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="analytics-stat-title text-success mb-1" style="letter-spacing: 0.5px;">Unique Visitors</div>
                                <div class="h4 mb-0 analytics-stat-value text-white fw-bold">${d.unique_visitors_formatted}</div>
                            </div>
                            <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: rgba(16, 185, 129, 0.15); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.3); flex-shrink: 0;">
                                <i class="fa fa-users fa-lg"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Logged-in Customers -->
                <div class="col-xl col-md-4 col-sm-6">
                    <div class="card analytics-card h-100 p-3 shadow-sm product-stat-card" style="background: linear-gradient(135deg, rgba(99, 102, 241, 0.08) 0%, rgba(30, 41, 59, 0.85) 100%) !important; border-left: 4px solid #818cf8 !important;">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="analytics-stat-title mb-1" style="color: #a5b4fc; letter-spacing: 0.5px;">Logged-In Customers</div>
                                <div class="h4 mb-0 analytics-stat-value text-white fw-bold">${d.unique_customers_formatted}</div>
                            </div>
                            <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: rgba(99, 102, 241, 0.15); color: #a5b4fc; border: 1px solid rgba(99, 102, 241, 0.3); flex-shrink: 0;">
                                <i class="fa fa-user-check fa-lg"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Conversion Rate -->
                <div class="col-xl col-md-4 col-sm-6">
                    <div class="card analytics-card h-100 p-3 shadow-sm product-stat-card" style="background: linear-gradient(135deg, rgba(245, 158, 11, 0.08) 0%, rgba(30, 41, 59, 0.85) 100%) !important; border-left: 4px solid #f59e0b !important;">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="analytics-stat-title text-warning mb-1" style="letter-spacing: 0.5px;">Conversion Rate</div>
                                <div class="h4 mb-0 analytics-stat-value text-white fw-bold">${d.conversion_rate_formatted}</div>
                            </div>
                            <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: rgba(245, 158, 11, 0.15); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.3); flex-shrink: 0;">
                                <i class="fa fa-percentage fa-lg"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Cart Abandonment Rate -->
                <div class="col-xl col-md-4 col-sm-6">
                    <div class="card analytics-card h-100 p-3 shadow-sm product-stat-card" style="background: linear-gradient(135deg, rgba(239, 68, 68, 0.08) 0%, rgba(30, 41, 59, 0.85) 100%) !important; border-left: 4px solid #ef4444 !important;">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="analytics-stat-title mb-1" style="color: #f87171; letter-spacing: 0.5px;">Cart Abandonment</div>
                                <div class="h4 mb-0 analytics-stat-value text-white fw-bold">${d.cart_abandonment_rate_formatted}</div>
                            </div>
                            <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: rgba(239, 68, 68, 0.15); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.3); flex-shrink: 0;">
                                <i class="fa fa-shopping-cart fa-lg"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
    });

    // =========================================================================
    //  UNIT 2 RENDERER: Revenue Trend & Conversion Funnel
    // =========================================================================
    let revenueChartInstance = null;

    window.AnalyticsEngine.registerRenderer('charts-funnel', function (res, container) {
        if (!res || res.status !== 'success' || !res.data) {
            container.innerHTML = `
                <div class="alert alert-danger mb-0 py-2 fs-8 d-flex align-items-center justify-content-between">
                    <span><i class="fa fa-exclamation-triangle me-1"></i> Failed to load Charts and Funnel data.</span>
                    <button class="btn btn-sm btn-outline-light py-0 px-2 fs-9" onclick="window.AnalyticsEngine.fetchUnit('chartsFunnel')">Retry</button>
                </div>
            `;
            return;
        }

        const trend = res.data.revenue_trend || {};
        const funnel = res.data.funnel || {};
        const stages = funnel.stages || [];

        container.innerHTML = `
            <div class="row g-3">
                <!-- Revenue Trend Line Chart -->
                <div class="col-lg-7">
                    <div class="card analytics-card h-100 shadow-sm">
                        <div class="analytics-card-header d-flex align-items-center justify-content-between">
                            <span class="analytics-card-title">
                                <i class="fa fa-chart-area me-2 text-info"></i> Revenue Trend (${trend.granularity === 'hourly' ? 'Hourly' : 'Daily'})
                            </span>
                            <span class="badge bg-dark text-success border border-success border-opacity-25 font-monospace px-2 py-1 fs-8">
                                Total: ${trend.total_formatted || '0.00 SAR'}
                            </span>
                        </div>
                        <div class="card-body p-3">
                            <div style="position: relative; height: 260px; width: 100%;">
                                <canvas id="revenueTrendChartCanvas"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Conversion Funnel Progression -->
                <div class="col-lg-5">
                    <div class="card analytics-card h-100 shadow-sm">
                        <div class="analytics-card-header d-flex align-items-center justify-content-between">
                            <span class="analytics-card-title">
                                <i class="fa fa-filter me-2 text-warning"></i> Conversion Funnel <span class="text-secondary fs-9 fw-normal ms-1">(Unique Visitors)</span>
                            </span>
                            <span class="badge bg-dark text-info border border-info border-opacity-25 font-monospace px-2 py-1 fs-8">
                                Overall CVR: ${funnel.overall_conversion || 0}%
                            </span>
                        </div>
                        <div class="card-body p-3 d-flex flex-column justify-content-between">
                            ${stages.map((stage, idx) => `
                                <div class="mb-2">
                                    <div class="d-flex align-items-center justify-content-between mb-1">
                                        <div class="d-flex align-items-center fs-8 fw-semibold text-light">
                                            <i class="fa ${stage.icon} me-2" style="color: ${stage.color}; width: 16px;"></i>
                                            <span>${stage.label}</span>
                                            ${stage.total_orders ? `<span class="badge bg-dark text-success border border-success border-opacity-25 ms-1.5 fs-9 font-monospace" title="${stage.visitors_formatted} unique buyers placed ${stage.orders_formatted} total orders">${stage.orders_formatted} Orders</span>` : ''}
                                        </div>
                                        <div class="d-flex align-items-center gap-2 font-monospace fs-8">
                                            <span class="text-white fw-bold" title="${stage.key === 'purchase' ? stage.visitors_formatted + ' Unique Buyers (' + stage.orders_formatted + ' Orders Placed)' : stage.visitors_formatted + ' Unique Visitors'}">${stage.visitors_formatted}</span>
                                            <span class="badge bg-dark text-secondary border border-secondary border-opacity-25 fs-9">
                                                ${stage.pct_of_top}%
                                            </span>
                                        </div>
                                    </div>
                                    <div class="progress bg-dark" style="height: 6px; border-radius: 3px;">
                                        <div class="progress-bar" role="progressbar" style="width: ${stage.pct_of_top}%; background-color: ${stage.color}; border-radius: 3px;" aria-valuenow="${stage.pct_of_top}" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                </div>
                            `).join('')}
                        </div>
                    </div>
                </div>
            </div>
        `;

        // Render Chart.js
        const canvas = document.getElementById('revenueTrendChartCanvas');
        if (!canvas) return;

        if (revenueChartInstance) {
            revenueChartInstance.destroy();
            revenueChartInstance = null;
        }

        const ctx = canvas.getContext('2d');
        const gradient = ctx.createLinearGradient(0, 0, 0, 240);
        gradient.addColorStop(0, 'rgba(56, 189, 248, 0.35)');
        gradient.addColorStop(1, 'rgba(56, 189, 248, 0.0)');

        revenueChartInstance = new Chart(ctx, {
            type: 'line',
            data: {
                labels: trend.labels || [],
                datasets: [{
                    label: 'Revenue (SAR)',
                    data: trend.values || [],
                    borderColor: '#38bdf8',
                    borderWidth: 2.5,
                    backgroundColor: gradient,
                    fill: true,
                    tension: 0.35,
                    pointBackgroundColor: '#38bdf8',
                    pointBorderColor: '#0f172a',
                    pointBorderWidth: 2,
                    pointRadius: trend.labels && trend.labels.length > 25 ? 0 : 4,
                    pointHoverRadius: 6,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        titleColor: '#94a3b8',
                        bodyColor: '#38bdf8',
                        borderColor: 'rgba(56, 189, 248, 0.3)',
                        borderWidth: 1,
                        padding: 10,
                        callbacks: {
                            label: function (context) {
                                return (context.parsed.y || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' SAR';
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { color: 'rgba(255, 255, 255, 0.05)' },
                        ticks: { color: '#94a3b8', font: { size: 10 }, maxRotation: 45 }
                    },
                    y: {
                        grid: { color: 'rgba(255, 255, 255, 0.05)' },
                        ticks: {
                            color: '#94a3b8',
                            font: { size: 10 },
                            callback: function (val) {
                                return val >= 1000 ? (val / 1000) + 'k SAR' : val + ' SAR';
                            }
                        },
                        beginAtZero: true
                    }
                }
            }
        });
    });

    // =========================================================================
    //  UNIT 3 RENDERER: Traffic Channels, Devices, Payment & Time Heatmap Intelligence
    // =========================================================================
    let deviceDoughnutInstance = null;
    let paymentDoughnutInstance = null;
    let hourlyCurveInstance = null;

    window.AnalyticsEngine.registerRenderer('traffic-devices', function (res, container) {
        if (!res || res.status !== 'success' || !res.data) {
            container.innerHTML = `
                <div class="alert alert-danger mb-0 py-2 fs-8 d-flex align-items-center justify-content-between">
                    <span><i class="fa fa-exclamation-triangle me-1"></i> Failed to load Traffic & Devices data.</span>
                    <button class="btn btn-sm btn-outline-light py-0 px-2 fs-9" onclick="window.AnalyticsEngine.fetchUnit('traffic-devices')">Retry</button>
                </div>
            `;
            return;
        }

        const d = res.data;
        const sources = d.traffic_sources || [];
        const devices = d.devices || {};
        const locations = d.locations || [];
        const payments = d.payment_methods || {};
        const timeIntel = d.time_intelligence || {};
        const maxCellSessions = timeIntel.max_cell_sessions || 1;

        container.innerHTML = `
            <div class="row g-3">
                <!-- 1. Traffic Acquisition Sources -->
                <div class="col-lg-4">
                    <div class="card analytics-card h-100 shadow-sm">
                        <div class="analytics-card-header d-flex align-items-center justify-content-between">
                            <span class="analytics-card-title">
                                <i class="fa fa-compass me-2 text-primary"></i> Traffic Acquisition
                            </span>
                            <span class="badge bg-dark text-primary border border-primary border-opacity-25 font-monospace px-2 py-1 fs-9">
                                ${d.total_sessions_formatted} Sessions
                            </span>
                        </div>
                        <div class="card-body p-3">
                            ${sources.length === 0 ? '<p class="text-secondary fs-8 mb-0">No traffic sources recorded in this period.</p>' : ''}
                            ${sources.map((src, idx) => `
                                <div class="mb-2.5 pb-2 border-bottom border-secondary border-opacity-10">
                                    <div class="d-flex align-items-center justify-content-between mb-1">
                                        <div class="d-flex align-items-center fs-8 fw-semibold text-light text-truncate" style="max-width: 65%;">
                                            <i class="${src.icon} me-2" style="width: 14px;"></i>
                                            <span class="text-truncate">${src.name}</span>
                                        </div>
                                        <div class="font-monospace fs-8 text-end">
                                            <span class="text-white fw-bold">${src.count_formatted}</span>
                                            <span class="text-secondary fs-9 ms-1">(${src.percentage}%)</span>
                                        </div>
                                    </div>
                                    <div class="progress bg-dark" style="height: 4px; border-radius: 2px;">
                                        <div class="progress-bar bg-primary" role="progressbar" style="width: ${src.percentage}%;" aria-valuenow="${src.percentage}" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                </div>
                            `).join('')}
                        </div>
                    </div>
                </div>

                <!-- 2. Top Locations -->
                <div class="col-lg-3">
                    <div class="card analytics-card h-100 shadow-sm">
                        <div class="analytics-card-header d-flex align-items-center justify-content-between">
                            <span class="analytics-card-title">
                                <i class="fa fa-map-marker-alt me-2 text-danger"></i> Top Locations
                            </span>
                            <span class="badge bg-dark text-danger border border-danger border-opacity-25 font-monospace px-2 py-1 fs-9">
                                Cities
                            </span>
                        </div>
                        <div class="card-body p-3">
                            ${locations.length === 0 ? '<p class="text-secondary fs-8 mb-0">No location data available.</p>' : ''}
                            ${locations.map((loc, idx) => `
                                <div class="d-flex align-items-center justify-content-between mb-2 pb-1.5 border-bottom border-secondary border-opacity-10">
                                    <div class="d-flex align-items-center fs-8 fw-semibold text-light text-truncate" style="max-width: 65%;">
                                        <span class="badge bg-dark text-secondary border border-secondary border-opacity-25 me-2 fs-9 font-monospace">#${idx + 1}</span>
                                        <span class="text-truncate">${loc.name}</span>
                                    </div>
                                    <div class="font-monospace fs-8 text-end">
                                        <span class="text-white fw-bold">${loc.count_formatted}</span>
                                        <span class="text-secondary fs-9 ms-1">(${loc.percentage}%)</span>
                                    </div>
                                </div>
                            `).join('')}
                        </div>
                    </div>
                </div>

                <!-- 3. Device Breakdown -->
                <div class="col-lg-2">
                    <div class="card analytics-card h-100 shadow-sm">
                        <div class="analytics-card-header d-flex align-items-center justify-content-between">
                            <span class="analytics-card-title">
                                <i class="fa fa-mobile-alt me-2 text-info"></i> Devices
                            </span>
                        </div>
                        <div class="card-body p-3 d-flex flex-column justify-content-between">
                            <div style="position: relative; height: 130px; width: 100%;">
                                <canvas id="deviceDoughnutCanvas"></canvas>
                            </div>
                            <div class="mt-2">
                                ${(devices.items || []).map(dev => `
                                    <div class="d-flex align-items-center justify-content-between fs-9 mb-1">
                                        <span class="text-secondary"><i class="fa ${dev.icon} me-1" style="color: ${dev.color};"></i> ${dev.name}</span>
                                        <span class="text-white font-monospace fw-bold">${dev.percentage}%</span>
                                    </div>
                                `).join('')}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 4. Payment Gateways (Completed Orders) -->
                <div class="col-lg-3">
                    <div class="card analytics-card h-100 shadow-sm">
                        <div class="analytics-card-header d-flex align-items-center justify-content-between">
                            <span class="analytics-card-title">
                                <i class="fa fa-wallet me-2 text-success"></i> Payment Types
                            </span>
                            <span class="badge bg-dark text-success border border-success border-opacity-25 font-monospace px-2 py-1 fs-9" title="Total transactions across all payment methods">
                                ${payments.total_orders || 0} Orders
                            </span>
                        </div>
                        <div class="card-body p-3 d-flex flex-column justify-content-between">
                            <div style="position: relative; height: 130px; width: 100%;">
                                <canvas id="paymentDoughnutCanvas"></canvas>
                            </div>
                            <div class="mt-2">
                                ${(payments.items || []).slice(0, 4).map(pay => `
                                    <div class="d-flex align-items-center justify-content-between fs-9 mb-1">
                                        <span class="text-secondary text-truncate me-2"><span class="badge rounded-circle p-1 me-1" style="background-color: ${pay.color};"> </span> ${pay.name}</span>
                                        <span class="text-white font-monospace fw-bold text-nowrap">${pay.count} (${pay.percentage}%)</span>
                                    </div>
                                `).join('')}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Row 2: 7-Day x 24-Hour Traffic Heatmap & Hourly Peak Activity Curve -->
            <div class="row g-3 mt-1">
                <!-- 5. 7-Day x 24-Hour Heatmap Matrix -->
                <div class="col-lg-7">
                    <div class="card analytics-card h-100 shadow-sm">
                        <div class="analytics-card-header d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
                            <span class="analytics-card-title d-flex align-items-center">
                                <i class="fa fa-th me-2 text-warning"></i> 7-Day &times; 24-Hour Traffic Heatmap <span class="badge font-monospace ms-2 fs-9" style="background: rgba(56, 189, 248, 0.12); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.25);">KSA Time</span>
                            </span>
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge font-monospace px-2 py-1 fs-9" style="background: rgba(245, 158, 11, 0.12); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.25);">
                                    <i class="fa fa-bolt me-1"></i> Peak: ${timeIntel.best_day || 'Friday'} • ${timeIntel.peak_hour || '8:00 PM'}
                                </span>
                            </div>
                        </div>
                        <div class="card-body p-3">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <p class="text-secondary fs-9 mb-0">Hover over any hour cell to see exact sessions, orders, and conversion rate (KSA Local Time).</p>
                                <div class="d-flex align-items-center gap-1.5 fs-9 text-secondary font-monospace">
                                    <span>Low</span>
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:2px; background:rgba(255,255,255,0.04);"></span>
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:2px; background:rgba(56,189,248,0.25);"></span>
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:2px; background:rgba(56,189,248,0.55);"></span>
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:2px; background:rgba(16,185,129,0.75);"></span>
                                    <span style="display:inline-block; width:10px; height:10px; border-radius:2px; background:#f59e0b;"></span>
                                    <span>Surge</span>
                                </div>
                            </div>
                            
                            <div class="overflow-auto pb-1 pe-1">
                                <div class="heatmap-grid" style="min-width: 580px;">
                                    <!-- Header: Hours 0 to 23 -->
                                    <div class="heatmap-header-cell"></div>
                                    ${Array.from({length: 24}, (_, h) => `
                                        <div class="heatmap-header-cell">${h}h</div>
                                    `).join('')}

                                    <!-- Rows: Sunday through Saturday -->
                                    ${(timeIntel.matrix || []).map(day => `
                                        <div class="heatmap-day-label">${day.short_name}</div>
                                        ${(day.hours || []).map(cell => {
                                            const intensity = maxCellSessions > 0 ? (cell.sessions / maxCellSessions) : 0;
                                            let bg = 'rgba(255, 255, 255, 0.04)';
                                            if (intensity > 0.75) bg = 'linear-gradient(135deg, #10b981, #f59e0b)';
                                            else if (intensity > 0.45) bg = 'rgba(16, 185, 129, 0.75)';
                                            else if (intensity > 0.20) bg = 'rgba(56, 189, 248, 0.55)';
                                            else if (intensity > 0.05) bg = 'rgba(56, 189, 248, 0.25)';
                                            else if (cell.sessions > 0) bg = 'rgba(56, 189, 248, 0.15)';

                                            const tooltip = `${day.day_name} at ${cell.hour}:00 - ${cell.hour + 1}:00 (KSA): ${cell.sessions.toLocaleString()} sessions, ${cell.orders} orders (${cell.cvr}% CVR)`;

                                            return `
                                                <div class="heatmap-cell" style="background: ${bg};" title="${tooltip}"></div>
                                            `;
                                        }).join('')}
                                    `).join('')}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 6. 24-Hour Peak Traffic & Conversion Curve -->
                <div class="col-lg-5">
                    <div class="card analytics-card h-100 shadow-sm">
                        <div class="analytics-card-header d-flex align-items-center justify-content-between">
                            <span class="analytics-card-title">
                                <i class="fa fa-chart-area me-2 text-info"></i> 24-Hour Peak Activity Curve <span class="badge font-monospace ms-1 fs-9" style="background: rgba(56, 189, 248, 0.12); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.25);">KSA</span>
                            </span>
                            <span class="badge bg-dark text-info border border-info border-opacity-25 font-monospace px-2 py-1 fs-9">
                                Hourly Volume vs CVR
                            </span>
                        </div>
                        <div class="card-body p-3 d-flex flex-column justify-content-between">
                            <div style="position: relative; height: 180px; width: 100%;">
                                <canvas id="hourlyCurveCanvas"></canvas>
                            </div>
                            <div class="row g-2 mt-2 pt-2 border-top border-secondary border-opacity-15">
                                <div class="col-6">
                                    <div class="p-2 rounded bg-dark bg-opacity-50 border border-secondary border-opacity-15 text-center">
                                        <span class="text-secondary fs-9 text-uppercase d-block">Peak Shopper Hour</span>
                                        <span class="text-info fw-bold fs-8">${timeIntel.peak_hour || '8:00 PM'}</span>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="p-2 rounded bg-dark bg-opacity-50 border border-secondary border-opacity-15 text-center">
                                        <span class="text-secondary fs-9 text-uppercase d-block">Highest Converting Day</span>
                                        <span class="text-success fw-bold fs-8">${timeIntel.best_day || 'Friday'}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;

        // Render Device Doughnut Chart
        const devCanvas = document.getElementById('deviceDoughnutCanvas');
        if (devCanvas && devices.labels && devices.labels.length > 0) {
            if (deviceDoughnutInstance) {
                deviceDoughnutInstance.destroy();
                deviceDoughnutInstance = null;
            }
            deviceDoughnutInstance = new Chart(devCanvas.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: devices.labels,
                    datasets: [{
                        data: devices.values,
                        backgroundColor: devices.colors,
                        borderWidth: 0,
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '72%',
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            titleColor: '#94a3b8',
                            bodyColor: '#fff',
                            borderColor: 'rgba(255, 255, 255, 0.1)',
                            borderWidth: 1
                        }
                    }
                }
            });
        }

        // Render Payment Doughnut Chart
        const payCanvas = document.getElementById('paymentDoughnutCanvas');
        if (payCanvas && payments.labels && payments.labels.length > 0) {
            if (paymentDoughnutInstance) {
                paymentDoughnutInstance.destroy();
                paymentDoughnutInstance = null;
            }
            paymentDoughnutInstance = new Chart(payCanvas.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: payments.labels,
                    datasets: [{
                        data: payments.values,
                        backgroundColor: payments.colors,
                        borderWidth: 0,
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '72%',
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            titleColor: '#94a3b8',
                            bodyColor: '#fff',
                            borderColor: 'rgba(255, 255, 255, 0.1)',
                            borderWidth: 1
                        }
                    }
                }
            });
        }

        // Render 24-Hour Peak Activity Curve Chart
        const curveCanvas = document.getElementById('hourlyCurveCanvas');
        if (curveCanvas && timeIntel.hourly_curve && timeIntel.hourly_curve.length > 0) {
            if (hourlyCurveInstance) {
                hourlyCurveInstance.destroy();
                hourlyCurveInstance = null;
            }
            const labels = timeIntel.hourly_curve.map(c => c.label);
            const sessionsData = timeIntel.hourly_curve.map(c => c.sessions);
            const cvrData = timeIntel.hourly_curve.map(c => c.cvr);

            hourlyCurveInstance = new Chart(curveCanvas.getContext('2d'), {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: 'Sessions',
                            data: sessionsData,
                            borderColor: '#38bdf8',
                            backgroundColor: 'rgba(56, 189, 248, 0.12)',
                            fill: true,
                            tension: 0.4,
                            pointRadius: 2,
                            pointHoverRadius: 5,
                            yAxisID: 'y'
                        },
                        {
                            label: 'CVR %',
                            data: cvrData,
                            borderColor: '#10b981',
                            backgroundColor: 'transparent',
                            borderDash: [3, 3],
                            pointRadius: 2,
                            pointHoverRadius: 5,
                            yAxisID: 'y1'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top',
                            labels: { color: '#94a3b8', font: { size: 10 }, boxWidth: 10 }
                        },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            titleColor: '#94a3b8',
                            bodyColor: '#fff',
                            borderColor: 'rgba(255, 255, 255, 0.1)',
                            borderWidth: 1
                        }
                    },
                    scales: {
                        x: {
                            grid: { color: 'rgba(255, 255, 255, 0.04)' },
                            ticks: { color: '#94a3b8', font: { size: 9 }, maxTicksLimit: 8 }
                        },
                        y: {
                            type: 'linear',
                            display: true,
                            position: 'left',
                            grid: { color: 'rgba(255, 255, 255, 0.04)' },
                            ticks: { color: '#94a3b8', font: { size: 9 } },
                            beginAtZero: true
                        },
                        y1: {
                            type: 'linear',
                            display: true,
                            position: 'right',
                            grid: { drawOnChartArea: false },
                            ticks: {
                                color: '#10b981',
                                font: { size: 9 },
                                callback: function(val) { return val + '%'; }
                            },
                            beginAtZero: true
                        }
                    }
                }
            });
        }
    });

    // =========================================================================
    //  UNIT 4 RENDERER: Product Performance & Bundle Intelligence
    // =========================================================================
    window.AnalyticsEngine.registerRenderer('products-bundles', function (res, container) {
        if (!res || res.status !== 'success' || !res.data) {
            container.innerHTML = `
                <div class="alert alert-danger mb-0 py-2 fs-8 d-flex align-items-center justify-content-between">
                    <span><i class="fa fa-exclamation-triangle me-1"></i> Failed to load Product Performance data.</span>
                    <button class="btn btn-sm btn-outline-light py-0 px-2 fs-9" onclick="window.AnalyticsEngine.fetchUnit('products-bundles')">Retry</button>
                </div>
            `;
            return;
        }

        const d = res.data;
        const sum = d.summary || {};
        const prods = d.top_products || [];
        const bundles = d.bundles || [];
        const friction = d.friction_products || [];

        // Save current product list globally for modal lookup
        window._currentProductsList = prods;

        container.innerHTML = `
            <!-- Top Summary Metric Cards -->
            <div class="row g-3 mb-4">
                <div class="col-xl-3 col-sm-6">
                    <div class="card analytics-card p-3 shadow-sm product-stat-card" style="background: linear-gradient(135deg, rgba(56, 189, 248, 0.08) 0%, rgba(30, 41, 59, 0.8) 100%) !important; border-left: 4px solid #38bdf8 !important;">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="analytics-stat-title text-info mb-1" style="letter-spacing: 0.5px;">Product Views</div>
                                <div class="h4 mb-0 analytics-stat-value text-white fw-bold">${sum.total_views_formatted || 0}</div>
                            </div>
                            <div class="product-stat-icon" style="background: rgba(56, 189, 248, 0.15); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.3);">
                                <i class="fa fa-eye"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6">
                    <div class="card analytics-card p-3 shadow-sm product-stat-card" style="background: linear-gradient(135deg, rgba(99, 102, 241, 0.08) 0%, rgba(30, 41, 59, 0.8) 100%) !important; border-left: 4px solid #818cf8 !important;">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="analytics-stat-title mb-1" style="color: #a5b4fc; letter-spacing: 0.5px;">Add to Carts</div>
                                <div class="h4 mb-0 analytics-stat-value text-white fw-bold">${sum.total_carts_formatted || 0}</div>
                            </div>
                            <div class="product-stat-icon" style="background: rgba(99, 102, 241, 0.15); color: #a5b4fc; border: 1px solid rgba(99, 102, 241, 0.3);">
                                <i class="fa fa-shopping-cart"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6">
                    <div class="card analytics-card p-3 shadow-sm product-stat-card" style="background: linear-gradient(135deg, rgba(245, 158, 11, 0.08) 0%, rgba(30, 41, 59, 0.8) 100%) !important; border-left: 4px solid #f59e0b !important;">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="analytics-stat-title text-warning mb-1" style="letter-spacing: 0.5px;">View-to-Cart Rate</div>
                                <div class="h4 mb-0 analytics-stat-value text-white fw-bold">${sum.overall_cart_rate || '0%'}</div>
                            </div>
                            <div class="product-stat-icon" style="background: rgba(245, 158, 11, 0.15); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.3);">
                                <i class="fa fa-percent"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6">
                    <div class="card analytics-card p-3 shadow-sm product-stat-card" style="background: linear-gradient(135deg, rgba(16, 185, 129, 0.08) 0%, rgba(30, 41, 59, 0.8) 100%) !important; border-left: 4px solid #10b981 !important;">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="analytics-stat-title text-success mb-1" style="letter-spacing: 0.5px;">Units Ordered</div>
                                <div class="h4 mb-0 analytics-stat-value text-white fw-bold">${sum.total_sold_formatted || 0}</div>
                            </div>
                            <div class="product-stat-icon" style="background: rgba(16, 185, 129, 0.15); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.3);">
                                <i class="fa fa-boxes"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Friction Alert if any -->
            ${friction.length > 0 ? `
                <div class="alert p-3 mb-4 d-flex align-items-center justify-content-between" style="background: rgba(239, 68, 68, 0.08); border: 1px solid rgba(239, 68, 68, 0.25); border-radius: 10px;">
                    <div class="d-flex align-items-center fs-8 text-light">
                        <div class="me-3 d-flex align-items-center justify-content-center rounded-circle" style="width: 32px; height: 32px; background: rgba(239, 68, 68, 0.15); color: #f87171; flex-shrink: 0;">
                            <i class="fa fa-exclamation-triangle"></i>
                        </div>
                        <div>
                            <strong class="text-danger">Catalog Friction Alert:</strong> ${friction.length} high-interest products have view-to-cart conversion under 3% (e.g. <span class="text-white fw-bold">${friction[0].name}</span> at <span class="text-warning fw-bold">${friction[0].view_to_cart_rate}%</span>). Consider auditing their imagery, reviews, or promotional pricing.
                        </div>
                    </div>
                </div>
            ` : ''}

            <!-- Main Product Conversion Table & Bundle Intelligence -->
            <div class="row g-3">
                <!-- 1. Product Conversion Table -->
                <div class="col-lg-8">
                    <div class="card analytics-card h-100 shadow-sm">
                        <div class="analytics-card-header d-flex align-items-center justify-content-between py-2.5 px-3">
                            <span class="analytics-card-title d-flex align-items-center">
                                <i class="fa fa-box-open me-2 text-warning"></i> Product Catalog Performance & Drop-off
                            </span>
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge text-secondary font-monospace fs-9 d-none d-md-inline">
                                    <i class="fa fa-mouse-pointer me-1"></i> Click product for Cross-Sell Matrix
                                </span>
                                <span class="badge font-monospace px-2.5 py-1 fs-9" style="background: rgba(245, 158, 11, 0.12); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.3);">
                                    <i class="fa fa-sort-amount-down me-1"></i> Ranked by Views
                                </span>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive analytics-scrollable-table" style="max-height: 480px;">
                                <table class="table analytics-table table-hover align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th class="ps-3" style="width: 40px;">#</th>
                                            <th>Product Name</th>
                                            <th class="text-end">Price</th>
                                            <th class="text-end">Views</th>
                                            <th class="text-center" style="min-width: 140px;">Add to Cart (Rate)</th>
                                            <th class="text-end">Sales</th>
                                            <th class="text-end">Revenue</th>
                                            <th class="text-center pe-3">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        ${prods.length === 0 ? '<tr><td colspan="8" class="text-center py-4 text-secondary">No product interactions recorded in this period.</td></tr>' : ''}
                                        ${prods.map((p, idx) => `
                                            <tr onclick="window.openProductAffinityModal(${idx})" style="cursor: pointer;" title="Click to view Cross-Sell Attachment & Companion Products">
                                                <td class="ps-3">
                                                    <span class="badge font-monospace fs-9" style="background: rgba(255, 255, 255, 0.05); color: #94a3b8; border: 1px solid rgba(255, 255, 255, 0.1);">
                                                        #${idx + 1}
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <span class="fw-bold text-white fs-8 text-decoration-underline" style="text-underline-offset: 3px; text-decoration-color: rgba(56, 189, 248, 0.4);">${p.name}</span>
                                                        <span class="badge ms-2 py-0.5 px-1.5 fs-9 rounded-pill" style="background: rgba(56, 189, 248, 0.12); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.25);">
                                                            <i class="fa fa-sparkles"></i> Attach
                                                        </span>
                                                    </div>
                                                </td>
                                                <td class="text-end font-monospace fs-8 text-secondary">
                                                    ${p.price > 0 ? `<span class="text-white">${p.price.toFixed(2)}</span> <span class="text-secondary fs-9">SAR</span>` : '-'}
                                                </td>
                                                <td class="text-end font-monospace fs-8 text-info fw-semibold">${p.views_formatted}</td>
                                                <td class="text-center">
                                                    <div class="d-flex align-items-center justify-content-between fs-9 mb-1">
                                                        <span class="text-white font-monospace fw-semibold">${p.carts_formatted}</span>
                                                        <span class="badge font-monospace px-1.5 py-0 fs-9" style="background: rgba(56, 189, 248, 0.1); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.2);">${p.view_to_cart_rate}%</span>
                                                    </div>
                                                    <div class="progress" style="height: 4px; background: rgba(255, 255, 255, 0.08); border-radius: 2px;">
                                                        <div class="progress-bar" style="width: ${Math.min(100, p.view_to_cart_rate * 5)}%; background: ${p.view_to_cart_rate < 3.0 ? 'linear-gradient(90deg, #f87171, #ef4444)' : 'linear-gradient(90deg, #38bdf8, #818cf8)'}; border-radius: 2px;"></div>
                                                    </div>
                                                </td>
                                                <td class="text-end font-monospace fs-8 fw-bold" style="color: #34d399;">${p.purchases_formatted}</td>
                                                <td class="text-end font-monospace fs-8 text-white fw-bold">
                                                    ${p.revenue > 0 ? `<span>${Number(p.revenue).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</span> <span class="text-secondary fs-9">SAR</span>` : '-'}
                                                </td>
                                                <td class="text-center pe-3">
                                                    <span class="status-pill ${p.badge_color === 'danger' ? 'high-friction' : (p.badge_color === 'success' ? 'high-converter' : (p.badge_color === 'info' ? 'best-seller' : 'active'))}">
                                                        ${p.badge_color === 'danger' ? '<i class="fa fa-exclamation-circle me-1"></i>' : (p.badge_color === 'info' ? '<i class="fa fa-fire me-1"></i>' : (p.badge_color === 'success' ? '<i class="fa fa-bolt me-1"></i>' : '<i class="fa fa-check me-1"></i>'))} ${p.badge}
                                                    </span>
                                                </td>
                                            </tr>
                                        `).join('')}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. Frequently Bought Together Bundles -->
                <div class="col-lg-4">
                    <div class="card analytics-card h-100 shadow-sm">
                        <div class="analytics-card-header d-flex align-items-center justify-content-between py-2.5 px-3">
                            <span class="analytics-card-title d-flex align-items-center">
                                <i class="fa fa-layer-group me-2 text-info"></i> Bundle Intelligence
                            </span>
                            <span class="badge font-monospace px-2 py-1 fs-9" style="background: rgba(56, 189, 248, 0.12); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.25);">
                                Basket Combos
                            </span>
                        </div>
                        <div class="card-body p-3">
                            <p class="text-secondary fs-9 mb-2.5">Products most frequently purchased together in multi-item orders. Use these pairings to configure bundles or cart cross-sells.</p>
                            ${bundles.length === 0 ? '<p class="text-secondary fs-8 mb-0 text-center py-4">No multi-product bundle orders in this period.</p>' : ''}
                            <div class="analytics-scrollable-table pe-1" style="max-height: 405px; overflow-y: auto;">
                                ${bundles.map((b, idx) => `
                                    <div class="bundle-card-item p-3 mb-2.5">
                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                            <span class="badge font-monospace" style="background: rgba(56, 189, 248, 0.12); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.25); font-size: 0.72rem; padding: 3px 8px;">
                                                #${idx + 1} Frequent Combo
                                            </span>
                                            <span class="badge font-monospace" style="background: rgba(16, 185, 129, 0.15); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.3); font-size: 0.72rem; padding: 3px 8px; font-weight: 600;">
                                                <i class="fa fa-shopping-bag me-1"></i> ${b.orders_count} orders
                                            </span>
                                        </div>
                                        <div class="d-flex align-items-center justify-content-between p-2 rounded mb-2" style="background: rgba(255, 255, 255, 0.03); border: 1px dashed rgba(255, 255, 255, 0.1);">
                                            <div class="fw-semibold text-white fs-8 text-truncate" style="max-width: 44%;" title="${b.item1}">
                                                ${b.item1}
                                            </div>
                                            <span class="badge rounded-circle d-flex align-items-center justify-content-center" style="width: 22px; height: 22px; background: rgba(56, 189, 248, 0.2); color: #38bdf8; font-size: 0.7rem; flex-shrink: 0;">
                                                <i class="fa fa-plus"></i>
                                            </span>
                                            <div class="fw-semibold text-white fs-8 text-truncate text-end" style="max-width: 44%;" title="${b.item2}">
                                                ${b.item2}
                                            </div>
                                        </div>
                                        <div class="d-flex align-items-center justify-content-between fs-9 pt-2 border-top border-secondary border-opacity-15">
                                            <span class="text-secondary"><i class="fa fa-lightbulb text-warning me-1"></i> Suggested Action:</span>
                                            <span class="badge" style="background: rgba(245, 158, 11, 0.12); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.25); font-size: 0.72rem; padding: 3px 8px;">
                                                Create 10% Duo Bundle
                                            </span>
                                        </div>
                                    </div>
                                `).join('')}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
    });

    // =========================================================================
    //  GLOBAL HELPER: Product Cross-Sell & Affinity Modal Viewer
    // =========================================================================
    window.openProductAffinityModal = function(idx) {
        const prods = window._currentProductsList || [];
        const prod = prods[idx];
        if (!prod) return;

        const modalTitle = document.getElementById('productAffinityModalLabel');
        const modalSub = document.getElementById('productAffinitySubTitle');
        const modalBody = document.getElementById('productAffinityModalBody');

        if (modalTitle) {
            modalTitle.innerHTML = `<span class="text-info">${prod.name}</span> <span class="badge font-monospace ms-2 fs-9" style="background: rgba(56, 189, 248, 0.15); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.3);">${prod.price_formatted || ''}</span>`;
        }
        if (modalSub) {
            modalSub.innerText = `Purchased in ${prod.total_orders || prod.purchases || 0} completed orders (${prod.views_formatted || 0} views, ${prod.carts_formatted || 0} carts)`;
        }

        const comps = prod.cross_sell_companions || [];

        let html = `
            <!-- Top Summary Strip -->
            <div class="row g-2 mb-4">
                <div class="col-sm-3 col-6">
                    <div class="p-2.5 rounded-3 text-center" style="background: rgba(15, 23, 42, 0.6); border: 1px solid rgba(255, 255, 255, 0.08);">
                        <div class="text-secondary fs-9 mb-1 text-uppercase fw-semibold">Total Views</div>
                        <div class="h5 mb-0 text-info fw-bold">${prod.views_formatted || 0}</div>
                    </div>
                </div>
                <div class="col-sm-3 col-6">
                    <div class="p-2.5 rounded-3 text-center" style="background: rgba(15, 23, 42, 0.6); border: 1px solid rgba(255, 255, 255, 0.08);">
                        <div class="text-secondary fs-9 mb-1 text-uppercase fw-semibold">Add to Carts</div>
                        <div class="h5 mb-0 text-white fw-bold" style="color: #a5b4fc !important;">${prod.carts_formatted || 0}</div>
                    </div>
                </div>
                <div class="col-sm-3 col-6">
                    <div class="p-2.5 rounded-3 text-center" style="background: rgba(15, 23, 42, 0.6); border: 1px solid rgba(255, 255, 255, 0.08);">
                        <div class="text-secondary fs-9 mb-1 text-uppercase fw-semibold">Total Orders</div>
                        <div class="h5 mb-0 text-success fw-bold">${prod.total_orders || prod.purchases || 0}</div>
                    </div>
                </div>
                <div class="col-sm-3 col-6">
                    <div class="p-2.5 rounded-3 text-center" style="background: rgba(15, 23, 42, 0.6); border: 1px solid rgba(255, 255, 255, 0.08);">
                        <div class="text-secondary fs-9 mb-1 text-uppercase fw-semibold">Cart Conversion</div>
                        <div class="h5 mb-0 text-warning fw-bold">${prod.cart_to_purchase_rate || 0}%</div>
                    </div>
                </div>
            </div>

            <!-- Cross-sell Companions Section -->
            <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom border-secondary border-opacity-20">
                <h6 class="text-white fw-bold mb-0 d-flex align-items-center">
                    <i class="fa fa-shopping-bag text-warning me-2"></i> Frequently Bought With <span class="text-info ms-1">${prod.name}</span>
                </h6>
                <span class="badge font-monospace fs-9" style="background: rgba(16, 185, 129, 0.15); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.3);">
                    ${comps.length} Companions Found
                </span>
            </div>
        `;

        if (comps.length === 0) {
            html += `
                <div class="p-4 rounded-3 text-center border border-secondary border-opacity-20" style="background: rgba(15, 23, 42, 0.4);">
                    <div class="text-secondary mb-2"><i class="fa fa-info-circle fa-2x"></i></div>
                    <div class="text-light fw-semibold fs-8 mb-1">No Multi-Item Companion Orders Recorded Yet</div>
                    <div class="text-secondary fs-9">Customers currently purchase <em>${prod.name}</em> primarily as a standalone item. Consider creating a promotional duo bundle to initiate multi-product checkout orders!</div>
                </div>
            `;
        } else {
            html += `<div class="d-flex flex-column gap-2.5">`;
            comps.forEach((comp, cIdx) => {
                const barWidth = Math.min(100, Math.max(12, comp.attach_rate * 2.5));
                html += `
                    <div class="p-3 rounded-3 border border-secondary border-opacity-20 bundle-card-item">
                        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-2">
                            <div class="d-flex align-items-center mb-1 mb-md-0">
                                <span class="badge font-monospace me-2 fs-9" style="background: rgba(255, 255, 255, 0.06); color: #94a3b8; border: 1px solid rgba(255, 255, 255, 0.1);">
                                    #${cIdx + 1}
                                </span>
                                <span class="fw-bold text-white fs-8 me-2">${comp.name}</span>
                                <span class="text-secondary font-monospace fs-9">${comp.price_formatted}</span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge font-monospace fs-9" style="background: rgba(16, 185, 129, 0.15); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.3); font-weight: 600;">
                                    <i class="fa fa-check-circle me-1"></i> ${comp.attach_rate}% Attach Rate
                                </span>
                                <span class="badge font-monospace fs-9" style="background: rgba(56, 189, 248, 0.12); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.25);">
                                    ${comp.co_orders} Shared Orders
                                </span>
                            </div>
                        </div>
                        
                        <!-- Progress bar -->
                        <div class="progress mb-2" style="height: 5px; background: rgba(255, 255, 255, 0.08); border-radius: 3px;">
                            <div class="progress-bar" style="width: ${barWidth}%; background: linear-gradient(90deg, #38bdf8, #10b981); border-radius: 3px;"></div>
                        </div>

                        <div class="d-flex align-items-center justify-content-between fs-9 pt-1.5 border-top border-secondary border-opacity-10">
                            <span class="text-secondary">
                                <i class="fa fa-lightbulb text-warning me-1"></i> Suggested Strategy:
                            </span>
                            <span class="badge" style="background: rgba(245, 158, 11, 0.12); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.25); font-size: 0.72rem; padding: 3px 8px;">
                                ${comp.suggested_action}
                            </span>
                        </div>
                    </div>
                `;
            });
            html += `</div>`;
        }

        if (modalBody) modalBody.innerHTML = html;

        // Open Modal
        const modalEl = document.getElementById('productAffinityModal');
        if (window.bootstrap && window.bootstrap.Modal) {
            let m = window.bootstrap.Modal.getInstance(modalEl);
            if (!m) m = new window.bootstrap.Modal(modalEl);
            m.show();
        } else if (window.jQuery && typeof window.jQuery(modalEl).modal === 'function') {
            window.jQuery(modalEl).modal('show');
        }
    };

    // =========================================================================
    //  RENDERER: Unit 5 (Marketing & Attribution Matrix)
    // =========================================================================
    let _marketingDoughnutChart = null;

    window.AnalyticsEngine.registerRenderer('campaigns-attribution', function (res) {
        const container = document.getElementById('unit-campaigns-attribution');
        if (!container) return;

        if (res.status !== 'success' || !res.data) {
            container.innerHTML = `
                <div class="alert alert-danger p-3 d-flex align-items-center justify-content-between">
                    <span class="fs-8"><i class="fa fa-exclamation-circle me-2"></i> Failed to load marketing attribution data.</span>
                    <button class="btn btn-sm btn-outline-light py-0 px-2 fs-9" onclick="window.AnalyticsEngine.fetchUnit('campaigns-attribution')">Retry</button>
                </div>
            `;
            return;
        }

        const d = res.data;
        const sum = d.summary || {};
        const matrix = d.matrix || [];
        const chartData = d.chart || { labels: [], values: [], colors: [] };

        container.innerHTML = `
            <!-- Top Summary Metric Cards -->
            <div class="row g-3 mb-4">
                <div class="col-xl-3 col-sm-6">
                    <div class="card analytics-card p-3 shadow-sm product-stat-card" style="background: linear-gradient(135deg, rgba(56, 189, 248, 0.08) 0%, rgba(30, 41, 59, 0.8) 100%) !important; border-left: 4px solid #38bdf8 !important;">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="analytics-stat-title text-info mb-1" style="letter-spacing: 0.5px;">Attributed Ad Revenue</div>
                                <div class="h4 mb-0 analytics-stat-value text-white fw-bold">${sum.attributed_revenue_formatted || '0 SAR'}</div>
                            </div>
                            <div class="product-stat-icon" style="background: rgba(56, 189, 248, 0.15); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.3);">
                                <i class="fa fa-bullhorn"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6">
                    <div class="card analytics-card p-3 shadow-sm product-stat-card" style="background: linear-gradient(135deg, rgba(99, 102, 241, 0.08) 0%, rgba(30, 41, 59, 0.8) 100%) !important; border-left: 4px solid #818cf8 !important;">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="analytics-stat-title mb-1" style="color: #a5b4fc; letter-spacing: 0.5px;">Campaign Orders</div>
                                <div class="h4 mb-0 analytics-stat-value text-white fw-bold">${sum.attributed_orders_formatted || 0}</div>
                            </div>
                            <div class="product-stat-icon" style="background: rgba(99, 102, 241, 0.15); color: #a5b4fc; border: 1px solid rgba(99, 102, 241, 0.3);">
                                <i class="fa fa-shopping-bag"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6">
                    <div class="card analytics-card p-3 shadow-sm product-stat-card" style="background: linear-gradient(135deg, rgba(16, 185, 129, 0.08) 0%, rgba(30, 41, 59, 0.8) 100%) !important; border-left: 4px solid #10b981 !important;">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="analytics-stat-title text-success mb-1" style="letter-spacing: 0.5px;">Top Paid Channel</div>
                                <div class="h4 mb-0 analytics-stat-value text-white fw-bold fs-6 text-truncate" style="max-width: 170px;" title="${sum.top_channel_name || 'None'}">${sum.top_channel_name || 'None'}</div>
                                <span class="text-secondary fs-9 font-monospace">${sum.top_channel_rev || ''}</span>
                            </div>
                            <div class="product-stat-icon" style="background: rgba(16, 185, 129, 0.15); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.3);">
                                <i class="fa fa-trophy"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6">
                    <div class="card analytics-card p-3 shadow-sm product-stat-card" style="background: linear-gradient(135deg, rgba(245, 158, 11, 0.08) 0%, rgba(30, 41, 59, 0.8) 100%) !important; border-left: 4px solid #f59e0b !important;">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="analytics-stat-title text-warning mb-1" style="letter-spacing: 0.5px;">Campaign CVR</div>
                                <div class="h4 mb-0 analytics-stat-value text-white fw-bold">${sum.campaign_conversion_rate || '0%'}</div>
                                <span class="text-secondary fs-9">Direct: ${sum.direct_revenue_formatted || '0 SAR'}</span>
                            </div>
                            <div class="product-stat-icon" style="background: rgba(245, 158, 11, 0.15); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.3);">
                                <i class="fa fa-bullseye"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Marketing & Attribution Matrix Row -->
            <div class="row g-3">
                <!-- 1. Channel Attribution Table -->
                <div class="col-lg-8">
                    <div class="card analytics-card h-100 shadow-sm">
                        <div class="analytics-card-header d-flex align-items-center justify-content-between py-2.5 px-3">
                            <span class="analytics-card-title d-flex align-items-center">
                                <i class="fa fa-network-wired me-2 text-primary"></i> Marketing Channels & Campaign ROI Matrix
                            </span>
                            <span class="badge font-monospace px-2.5 py-1 fs-9" style="background: rgba(99, 102, 241, 0.12); color: #a5b4fc; border: 1px solid rgba(99, 102, 241, 0.3);">
                                <i class="fa fa-filter me-1"></i> Multi-Touch Attribution
                            </span>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive analytics-scrollable-table" style="max-height: 480px;">
                                <table class="table analytics-table table-hover align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th class="ps-3" style="width: 40px;">#</th>
                                            <th>Marketing Channel</th>
                                            <th class="text-end">Traffic Sessions</th>
                                            <th class="text-center" style="min-width: 130px;">Add to Carts (Rate)</th>
                                            <th class="text-end">Orders</th>
                                            <th class="text-end">Attributed Revenue</th>
                                            <th class="text-end">CVR</th>
                                            <th class="text-center pe-3">Performance</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        ${matrix.length === 0 ? '<tr><td colspan="8" class="text-center py-4 text-secondary">No marketing campaign traffic detected in this period.</td></tr>' : ''}
                                        ${matrix.map((m, idx) => `
                                            <tr>
                                                <td class="ps-3">
                                                    <span class="badge font-monospace fs-9" style="background: rgba(255, 255, 255, 0.05); color: #94a3b8; border: 1px solid rgba(255, 255, 255, 0.1);">
                                                        #${idx + 1}
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <div class="rounded-circle d-flex align-items-center justify-content-center me-2.5" style="width: 30px; height: 30px; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1);">
                                                            <i class="${m.icon} fs-7"></i>
                                                        </div>
                                                        <span class="fw-bold text-white fs-8">${m.name}</span>
                                                    </div>
                                                </td>
                                                <td class="text-end font-monospace fs-8">
                                                    <span class="text-info fw-semibold">${m.sessions_formatted}</span>
                                                    <span class="text-secondary fs-9 d-block">${m.traffic_percentage}% share</span>
                                                </td>
                                                <td class="text-center">
                                                    <div class="d-flex align-items-center justify-content-between fs-9 mb-1">
                                                        <span class="text-white font-monospace fw-semibold">${m.carts_formatted}</span>
                                                        <span class="badge font-monospace px-1.5 py-0 fs-9" style="background: rgba(56, 189, 248, 0.1); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.2);">${m.cart_rate}%</span>
                                                    </div>
                                                    <div class="progress" style="height: 4px; background: rgba(255, 255, 255, 0.08); border-radius: 2px;">
                                                        <div class="progress-bar" style="width: ${Math.min(100, m.cart_rate * 5)}%; background: linear-gradient(90deg, #38bdf8, #818cf8); border-radius: 2px;"></div>
                                                    </div>
                                                </td>
                                                <td class="text-end font-monospace fs-8 fw-bold" style="color: #34d399;">
                                                    ${m.orders_formatted}
                                                </td>
                                                <td class="text-end font-monospace fs-8 text-white fw-bold">
                                                    ${m.revenue > 0 ? `<span>${Number(m.revenue).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</span> <span class="text-secondary fs-9">SAR</span>` : '-'}
                                                </td>
                                                <td class="text-end font-monospace fs-8">
                                                    <span class="badge font-monospace px-2 py-0.5" style="background: ${m.conversion_rate > 0.5 ? 'rgba(16, 185, 129, 0.15)' : 'rgba(255, 255, 255, 0.05)'}; color: ${m.conversion_rate > 0.5 ? '#34d399' : '#94a3b8'}; border: 1px solid ${m.conversion_rate > 0.5 ? 'rgba(16, 185, 129, 0.3)' : 'rgba(255, 255, 255, 0.1)'}; font-size: 0.73rem;">
                                                        ${m.conversion_rate}%
                                                    </span>
                                                </td>
                                                <td class="text-center pe-3">
                                                    <span class="status-pill ${m.badge_color === 'success' ? 'top-performer' : (m.badge_color === 'info' ? 'high-converter' : (m.badge_color === 'warning' ? 'recovery-flow' : (m.badge_color === 'danger' ? 'high-friction' : 'active')))}">
                                                        ${m.badge_color === 'success' ? '<i class="fa fa-fire me-1"></i>' : (m.badge_color === 'info' ? '<i class="fa fa-bolt me-1"></i>' : (m.badge_color === 'warning' ? '<i class="fa fa-redo me-1"></i>' : (m.badge_color === 'danger' ? '<i class="fa fa-exclamation-triangle me-1"></i>' : '<i class="fa fa-check me-1"></i>')))} ${m.badge}
                                                    </span>
                                                </td>
                                            </tr>
                                        `).join('')}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. Revenue Share Doughnut & Strategic Recommendations -->
                <div class="col-lg-4">
                    <div class="card analytics-card mb-3 shadow-sm">
                        <div class="analytics-card-header d-flex align-items-center justify-content-between py-2.5 px-3">
                            <span class="analytics-card-title d-flex align-items-center">
                                <i class="fa fa-chart-pie me-2 text-info"></i> Revenue Attribution Share
                            </span>
                            <span class="badge font-monospace px-2 py-1 fs-9" style="background: rgba(56, 189, 248, 0.12); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.25);">
                                By Channel
                            </span>
                        </div>
                        <div class="card-body p-3">
                            <div style="height: 220px; position: relative;">
                                <canvas id="marketingRevenueDoughnutCanvas"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- Strategic Takeaways Card -->
                    <div class="card analytics-card shadow-sm">
                        <div class="analytics-card-header d-flex align-items-center justify-content-between py-2.5 px-3">
                            <span class="analytics-card-title d-flex align-items-center">
                                <i class="fa fa-lightbulb me-2 text-warning"></i> Channel Optimization Insights
                            </span>
                        </div>
                        <div class="card-body p-3 fs-8">
                            <div class="d-flex align-items-start mb-2.5">
                                <div class="rounded-circle d-flex align-items-center justify-content-center me-2.5 mt-0.5" style="width: 24px; height: 24px; background: rgba(16, 185, 129, 0.15); color: #34d399; flex-shrink: 0;">
                                    <i class="fa fa-check fs-9"></i>
                                </div>
                                <div class="text-secondary fs-9">
                                    <strong class="text-white">Primary Driver:</strong> <span class="text-info">${sum.top_channel_name || 'Google Ads'}</span> generates the majority of paid checkout revenue. Maintain active keyword coverage.
                                </div>
                            </div>
                            <div class="d-flex align-items-start mb-2.5">
                                <div class="rounded-circle d-flex align-items-center justify-content-center me-2.5 mt-0.5" style="width: 24px; height: 24px; background: rgba(245, 158, 11, 0.15); color: #fbbf24; flex-shrink: 0;">
                                    <i class="fa fa-bolt fs-9"></i>
                                </div>
                                <div class="text-secondary fs-9">
                                    <strong class="text-white">Recovery ROI:</strong> Automated SMS and Email cart recovery channels show significantly higher conversion per session than cold ad traffic.
                                </div>
                            </div>
                            <div class="d-flex align-items-start">
                                <div class="rounded-circle d-flex align-items-center justify-content-center me-2.5 mt-0.5" style="width: 24px; height: 24px; background: rgba(56, 189, 248, 0.15); color: #38bdf8; flex-shrink: 0;">
                                    <i class="fa fa-compass fs-9"></i>
                                </div>
                                <div class="text-secondary fs-9">
                                    <strong class="text-white">Direct Loyalty:</strong> Direct & Organic traffic accounts for <span class="text-white fw-bold">${sum.direct_revenue_formatted || '0 SAR'}</span> in recurring store purchases.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;

        // Render Chart.js Doughnut
        if (_marketingDoughnutChart) {
            _marketingDoughnutChart.destroy();
            _marketingDoughnutChart = null;
        }

        const canvas = document.getElementById('marketingRevenueDoughnutCanvas');
        if (canvas && chartData.labels && chartData.labels.length > 0) {
            const ctx = canvas.getContext('2d');
            _marketingDoughnutChart = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: chartData.labels,
                    datasets: [{
                        data: chartData.values,
                        backgroundColor: chartData.colors,
                        borderColor: '#1e293b',
                        borderWidth: 2,
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '65%',
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                color: '#94a3b8',
                                font: { size: 10 },
                                boxWidth: 10,
                                padding: 8
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function (ctx) {
                                    const val = ctx.parsed || 0;
                                    return ' ' + ctx.label + ': ' + Number(val).toLocaleString() + ' SAR';
                                }
                            }
                        }
                    }
                }
            });
        }
    });

    // =========================================================================
    //  RENDERER: Unit 6 (Active Carts & Abandoned Cart Recovery)
    // =========================================================================
    // =========================================================================
    //  RENDERER: Unit 6 (Active Carts & Abandoned Cart Recovery)
    // =========================================================================
    let _activeCartRecoveryFilter = 'all';

    window.AnalyticsEngine.registerRenderer('cart-recovery', function (res) {
        const container = document.getElementById('unit-cart-recovery');
        if (!container) return;

        if (res.status !== 'success' || !res.data) {
            container.innerHTML = `
                <div class="alert alert-danger p-3 d-flex align-items-center justify-content-between">
                    <span class="fs-8"><i class="fa fa-exclamation-circle me-2"></i> Failed to load cart recovery data.</span>
                    <button class="btn btn-sm btn-outline-light py-0 px-2 fs-9" onclick="window.AnalyticsEngine.fetchUnit('cart-recovery')">Retry</button>
                </div>
            `;
            return;
        }

        const d = res.data;
        const sum = d.summary || {};
        const carts = d.carts || [];
        const topProds = d.top_abandoned_products || [];
        const activeFilter = d.active_filter || _activeCartRecoveryFilter;

        // Save carts globally for selection and modal lookup
        window._currentCartRecoveryList = carts;
        window._selectedCartSessions = new Set();

        const filterLabels = {
            'all': '<i class="fa fa-users text-warning me-1"></i> All Checkout Drop-offs',
            'otp_verified': '<i class="fa fa-shield-alt text-success me-1"></i> Verified OTP (Ready to Pay)',
            'checkout': '<i class="fa fa-credit-card text-primary me-1"></i> Initiated Checkout',
            'high_value': '<i class="fa fa-gem text-info me-1"></i> High Value (≥300 SAR)',
            'vip': '<i class="fa fa-crown text-warning me-1"></i> VIP (≥500 SAR)'
        };
        const currentFilterHtml = filterLabels[activeFilter] || filterLabels['all'];

        container.innerHTML = `
            <!-- Top Summary Metric Cards -->
            <div class="row g-3 mb-4">
                <div class="col-xl-3 col-sm-6">
                    <div class="card analytics-card p-3 shadow-sm product-stat-card" style="background: linear-gradient(135deg, rgba(245, 158, 11, 0.08) 0%, rgba(30, 41, 59, 0.8) 100%) !important; border-left: 4px solid #f59e0b !important;">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="analytics-stat-title text-warning mb-1" style="letter-spacing: 0.5px;">Recoverable Revenue</div>
                                <div class="h4 mb-0 analytics-stat-value text-white fw-bold">${sum.total_abandoned_revenue_formatted || '0 SAR'}</div>
                                <span class="text-secondary fs-9 font-monospace"><i class="fa fa-user-check me-1 text-warning"></i>With Customer Contact</span>
                            </div>
                            <div class="product-stat-icon" style="background: rgba(245, 158, 11, 0.15); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.3);">
                                <i class="fa fa-coins"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6">
                    <div class="card analytics-card p-3 shadow-sm product-stat-card" style="background: linear-gradient(135deg, rgba(56, 189, 248, 0.08) 0%, rgba(30, 41, 59, 0.8) 100%) !important; border-left: 4px solid #38bdf8 !important;">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="analytics-stat-title text-info mb-1" style="letter-spacing: 0.5px;">Abandoned Carts</div>
                                <div class="h4 mb-0 analytics-stat-value text-white fw-bold">${sum.total_abandoned_carts_formatted || 0}</div>
                                <span class="text-secondary fs-9 font-monospace">Unpurchased Checkouts</span>
                            </div>
                            <div class="product-stat-icon" style="background: rgba(56, 189, 248, 0.15); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.3);">
                                <i class="fa fa-shopping-cart"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6">
                    <div class="card analytics-card p-3 shadow-sm product-stat-card" style="background: linear-gradient(135deg, rgba(16, 185, 129, 0.08) 0%, rgba(30, 41, 59, 0.8) 100%) !important; border-left: 4px solid #10b981 !important;">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="analytics-stat-title text-success mb-1" style="letter-spacing: 0.5px;">Average Cart Value</div>
                                <div class="h4 mb-0 analytics-stat-value text-white fw-bold">${sum.avg_cart_value_formatted || '0 SAR'}</div>
                                <span class="text-secondary fs-9 font-monospace">High potential AOV</span>
                            </div>
                            <div class="product-stat-icon" style="background: rgba(16, 185, 129, 0.15); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.3);">
                                <i class="fa fa-calculator"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6">
                    <div class="card analytics-card p-3 shadow-sm product-stat-card" style="background: linear-gradient(135deg, rgba(99, 102, 241, 0.08) 0%, rgba(30, 41, 59, 0.8) 100%) !important; border-left: 4px solid #818cf8 !important;">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="analytics-stat-title mb-1" style="color: #a5b4fc; letter-spacing: 0.5px;">Recovered Orders</div>
                                <div class="h4 mb-0 analytics-stat-value text-white fw-bold">${sum.recovered_orders || 0} Orders</div>
                                <span class="text-secondary fs-9 font-monospace">${sum.recovered_revenue_formatted || '0 SAR'} recovered</span>
                            </div>
                            <div class="product-stat-icon" style="background: rgba(99, 102, 241, 0.15); color: #a5b4fc; border: 1px solid rgba(99, 102, 241, 0.3);">
                                <i class="fa fa-check-double"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Abandoned Carts Table (Full Width) with Header Filter Dropdown -->
            <div class="card analytics-card mb-4 shadow-sm position-relative">
                <div class="analytics-card-header d-flex flex-column flex-sm-row align-items-sm-center justify-content-between py-2.5 px-3 gap-2">
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <span class="analytics-card-title d-flex align-items-center">
                            <i class="fa fa-shopping-basket me-2 text-warning"></i> Abandoned Carts Live Recovery Table
                        </span>
                        <span class="badge font-monospace px-2 py-0.5 fs-9" style="background: rgba(16, 185, 129, 0.12); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.3);">
                            <i class="fa fa-user-check me-1"></i> With Customer Contact Info
                        </span>
                    </div>

                    <!-- Right End: Actionable count badge & Filter Dropdown -->
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge font-monospace px-2.5 py-1.5 fs-9" style="background: rgba(56, 189, 248, 0.12); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.25);">
                            <span id="filteredCartsCountLabel">${carts.length}</span> actionable carts
                        </span>

                        <div class="dropdown">
                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle py-1 px-2.5 fs-9 text-white d-flex align-items-center shadow-sm" type="button" id="cartRecoveryFilterDropdown" data-bs-toggle="dropdown" data-toggle="dropdown" aria-expanded="false" style="background: rgba(255, 255, 255, 0.06); border-color: rgba(255, 255, 255, 0.18);">
                                <i class="fa fa-filter text-info me-1.5"></i>
                                <span>${currentFilterHtml}</span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end shadow-lg border border-secondary border-opacity-25 fs-8" aria-labelledby="cartRecoveryFilterDropdown" style="background: #1e293b; min-width: 230px;">
                                <li><h6 class="dropdown-header text-secondary fs-9 text-uppercase fw-bold">Filter By Segment</h6></li>
                                <li>
                                    <a class="dropdown-item ${activeFilter === 'all' ? 'active text-info fw-bold' : 'text-light'}" href="javascript:void(0)" onclick="window.filterCartRecovery('all')">
                                        <i class="fa fa-users me-2 text-warning"></i> All Checkout Drop-offs
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item ${activeFilter === 'otp_verified' ? 'active text-info fw-bold' : 'text-light'}" href="javascript:void(0)" onclick="window.filterCartRecovery('otp_verified')">
                                        <i class="fa fa-shield-alt me-2 text-success"></i> Verified OTP (Ready to Pay)
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item ${activeFilter === 'checkout' ? 'active text-info fw-bold' : 'text-light'}" href="javascript:void(0)" onclick="window.filterCartRecovery('checkout')">
                                        <i class="fa fa-credit-card me-2 text-primary"></i> Initiated Checkout
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider border-secondary border-opacity-25 my-1"></li>
                                <li>
                                    <a class="dropdown-item ${activeFilter === 'high_value' ? 'active text-info fw-bold' : 'text-light'}" href="javascript:void(0)" onclick="window.filterCartRecovery('high_value')">
                                        <i class="fa fa-gem me-2 text-info"></i> High Value (≥300 SAR)
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item ${activeFilter === 'vip' ? 'active text-info fw-bold' : 'text-light'}" href="javascript:void(0)" onclick="window.filterCartRecovery('vip')">
                                        <i class="fa fa-crown me-2 text-warning"></i> VIP (≥500 SAR)
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive analytics-scrollable-table" style="max-height: 560px;">
                        <table class="table analytics-table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="ps-3 text-center" style="width: 38px;">
                                        <input type="checkbox" id="selectAllCartsCheckbox" class="form-check-input bg-dark border-secondary" style="cursor: pointer;" onchange="window.toggleSelectAllCarts(this)" title="Select All Actionable Carts">
                                    </th>
                                    <th style="width: 35px;">#</th>
                                    <th>Customer / Session Details</th>
                                    <th>Cart Fragrance Items</th>
                                    <th class="text-end">Cart Value</th>
                                    <th class="text-center">Drop-off Stage</th>
                                    <th class="text-center">Inactive Since</th>
                                    <th class="text-center pe-3" style="min-width: 140px;">Direct Action</th>
                                </tr>
                            </thead>
                            <tbody id="cartRecoveryTableBody">
                                ${carts.length === 0 ? '<tr><td colspan="8" class="text-center py-5 text-secondary"><i class="fa fa-check-circle fa-2x text-success mb-2 d-block"></i>No abandoned carts matching this criteria.</td></tr>' : ''}
                                ${carts.map((c, idx) => `
                                    <tr id="cart-row-${idx}" class="cart-data-row" data-session="${c.session_id}">
                                        <td class="ps-3 text-center">
                                            <input type="checkbox" class="cart-select-checkbox form-check-input bg-dark border-secondary" style="cursor: pointer;" data-session="${c.session_id}" data-idx="${idx}" onchange="window.updateBulkRecoveryUI()">
                                        </td>
                                        <td>
                                            <span class="badge font-monospace fs-9" style="background: rgba(255, 255, 255, 0.05); color: #94a3b8; border: 1px solid rgba(255, 255, 255, 0.1);">
                                                #${idx + 1}
                                            </span>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-column">
                                                <div class="d-flex align-items-center gap-1.5 mb-1 flex-wrap">
                                                    <a href="javascript:void(0)" class="text-white fs-8 fw-bold text-decoration-none d-flex align-items-center" style="transition: color 0.15s ease;" onmouseover="this.style.color='#38bdf8'" onmouseout="this.style.color='#ffffff'" onclick="window.openVisitorJourneyModal('${c.visitor_id || c.session_id}')" title="Click to view complete customer clickstream journey">
                                                        <span>${c.customer_name}</span>
                                                        <i class="fa fa-route text-info ms-1.5 fs-9" style="opacity: 0.85;"></i>
                                                    </a>
                                                    ${c.email ? `<span class="badge font-monospace fs-9 py-0.5 px-1.5 rounded-pill" style="background: rgba(56, 189, 248, 0.12); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.25);"><i class="fa fa-envelope me-1"></i>Email</span>` : ''}
                                                    ${c.phone ? `<span class="badge font-monospace fs-9 py-0.5 px-1.5 rounded-pill" style="background: rgba(16, 185, 129, 0.12); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.25);"><i class="fa fa-phone me-1"></i>SMS</span>` : ''}
                                                </div>
                                                <div class="d-flex align-items-center text-secondary fs-9 font-monospace gap-2 flex-wrap">
                                                    <a href="javascript:void(0)" class="badge font-monospace px-1.5 py-0.5 text-decoration-none d-inline-flex align-items-center" style="background: rgba(56, 189, 248, 0.1); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.25); cursor: pointer;" onclick="window.openVisitorJourneyModal('${c.visitor_id || c.session_id}')" title="Click to inspect session clickstream journey">
                                                        <i class="fa fa-fingerprint me-1 text-info"></i>${c.session_id.substring(0, 14)}...
                                                    </a>
                                                    <span>•</span>
                                                    <span><i class="fa fa-map-marker-alt me-1 text-danger"></i>${c.city}</span>
                                                    <span>•</span>
                                                    <span><i class="fa fa-bullhorn me-1 text-secondary"></i>${c.utm_source}</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-wrap gap-1" style="max-width: 320px;">
                                                ${c.items.slice(0, 3).map(it => `
                                                    <div class="d-flex align-items-center justify-content-between fs-9 bg-dark bg-opacity-50 px-2 py-0.5 rounded border border-secondary border-opacity-15">
                                                        <span class="text-white text-truncate me-2" title="${it.product_name}">${it.product_name}</span>
                                                        <span class="badge font-monospace px-1 py-0" style="background: rgba(56, 189, 248, 0.15); color: #38bdf8;">x${it.quantity}</span>
                                                    </div>
                                                `).join('')}
                                                ${c.items.length > 3 ? `<span class="text-secondary fs-9 font-italic align-self-center">+${c.items.length - 3} more item(s)</span>` : ''}
                                            </div>
                                        </td>
                                        <td class="text-end font-monospace fs-8 text-white fw-bold text-nowrap">
                                            ${c.total_value >= 500 ? `<span class="badge bg-warning text-dark font-monospace fs-9 py-0.5 px-1 me-1"><i class="fa fa-crown"></i> VIP</span>` : (c.total_value >= 300 ? `<span class="badge bg-info text-dark font-monospace fs-9 py-0.5 px-1 me-1"><i class="fa fa-gem"></i> High</span>` : '')}
                                            <span>${c.total_value_formatted}</span>
                                        </td>
                                        <td class="text-center text-nowrap">
                                            <span class="status-pill ${c.stage === 'Verified OTP' ? 'active' : 'high-friction'}">
                                                <i class="${c.stage === 'Verified OTP' ? 'fa fa-shield-alt text-success' : 'fa fa-credit-card text-primary'} me-1"></i> ${c.stage}
                                            </span>
                                        </td>
                                        <td class="text-center font-monospace fs-9 text-secondary text-nowrap" title="${c.last_active}">
                                            <span class="badge font-monospace px-2 py-1" style="background: rgba(245, 158, 11, 0.12); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.25);">
                                                <i class="fa fa-clock me-1"></i> ${c.last_active_human}
                                            </span>
                                        </td>
                                        <td class="text-center pe-3 text-nowrap">
                                            ${c.recovery_sent ? `
                                                <span class="badge py-1.5 px-2.5 font-monospace fs-9" style="background: rgba(16, 185, 129, 0.15); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.3);">
                                                    <i class="fa fa-check-circle me-1"></i> Sent
                                                </span>
                                            ` : `
                                                <div class="btn-group btn-group-sm">
                                                    <button class="btn btn-sm py-1 px-2.5 fs-9 fw-semibold" style="background: rgba(56, 189, 248, 0.15); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.3);" onclick="window.openCartRecoveryModal(${idx}, 'email')" title="Send Recovery Email">
                                                        <i class="fa fa-paper-plane me-1"></i> Email
                                                    </button>
                                                    <button class="btn btn-sm py-1 px-2.5 fs-9 fw-semibold" style="background: rgba(16, 185, 129, 0.15); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.3);" onclick="window.openCartRecoveryModal(${idx}, 'sms')" title="Send Recovery SMS">
                                                        <i class="fa fa-comment-sms"></i>
                                                    </button>
                                                </div>
                                            `}
                                        </td>
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Sticky Floating Batch Action Bar -->
                <div id="bulkRecoveryActionBar" class="floating-bulk-bar m-3" style="display: none;">
                    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
                        <div class="d-flex align-items-center flex-wrap gap-2">
                            <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background: rgba(56, 189, 248, 0.2); color: #38bdf8;">
                                <i class="fa fa-check-square"></i>
                            </div>
                            <div>
                                <div class="fw-bold text-white fs-8">
                                    <span id="bulkSelectedCount" class="text-info font-monospace">0</span> carts selected
                                    <span class="text-secondary mx-1">|</span>
                                    <span id="bulkSelectedValue" class="text-success font-monospace">0.00 SAR</span>
                                </div>
                                <div class="text-secondary fs-9">
                                    <span id="bulkEmailCount" class="text-info">0</span> with Email &bull; <span id="bulkSmsCount" class="text-success">0</span> with Phone
                                </div>
                            </div>
                        </div>
                        <div class="d-flex align-items-center flex-wrap gap-2">
                            <button type="button" class="btn btn-sm btn-info fw-semibold px-3 shadow-sm fs-8" onclick="window.openBulkRecoveryModal('email')">
                                <i class="fa fa-envelope me-1.5"></i> Bulk Email (<span class="bulk-email-badge">0</span>)
                            </button>
                            <button type="button" class="btn btn-sm btn-success fw-semibold px-3 shadow-sm fs-8" onclick="window.openBulkRecoveryModal('sms')">
                                <i class="fa fa-comment-sms me-1.5"></i> Bulk SMS (<span class="bulk-sms-badge">0</span>)
                            </button>
                            <button type="button" class="btn btn-sm btn-warning text-dark fw-bold px-3 shadow-sm fs-8" onclick="window.openBulkRecoveryModal('both')">
                                <i class="fa fa-paper-plane me-1.5"></i> Send Both (E+SMS)
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary px-2 fs-9" onclick="window.clearSelectedCarts()" title="Clear Selection">
                                <i class="fa fa-times me-1"></i> Deselect
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bottom Row: Top Abandoned Fragrances & Recommendations (2 Equal Columns) -->
            <div class="row g-3">
                <!-- 1. Top Abandoned Fragrances Sidebar -->
                <div class="col-lg-6">
                    <div class="card analytics-card h-100 shadow-sm">
                        <div class="analytics-card-header d-flex align-items-center justify-content-between py-2.5 px-3">
                            <span class="analytics-card-title d-flex align-items-center">
                                <i class="fa fa-fire text-danger me-2"></i> Top Abandoned Fragrances
                            </span>
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge font-monospace px-2.5 py-1 fs-9" style="background: rgba(239, 68, 68, 0.12); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.25);">
                                    <i class="fa fa-chart-line me-1"></i> Drop-off Volume
                                </span>
                            </div>
                        </div>
                        <div class="card-body p-3">
                            <div class="d-flex flex-column gap-2">
                                ${topProds.length === 0 ? '<p class="text-secondary fs-8 mb-0 text-center py-4">No abandoned items recorded.</p>' : ''}
                                ${(() => {
                                    const maxDropCount = topProds.length > 0 ? (topProds[0].abandoned_count || 1) : 1;
                                    return topProds.map((tp, idx) => {
                                        const dropPct = Math.min(100, Math.max(8, Math.round((tp.abandoned_count / maxDropCount) * 100)));
                                        let rankBadge = '';
                                        if (idx === 0) {
                                            rankBadge = `<span class="badge font-monospace fs-9 px-2 py-1 fw-bold rounded-2 d-inline-flex align-items-center me-2.5" style="background: linear-gradient(135deg, rgba(245, 158, 11, 0.25), rgba(245, 158, 11, 0.08)); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.4);"><i class="fa fa-crown me-1"></i>#1</span>`;
                                        } else if (idx === 1) {
                                            rankBadge = `<span class="badge font-monospace fs-9 px-2 py-1 fw-bold rounded-2 d-inline-flex align-items-center me-2.5" style="background: linear-gradient(135deg, rgba(148, 163, 184, 0.2), rgba(148, 163, 184, 0.06)); color: #e2e8f0; border: 1px solid rgba(148, 163, 184, 0.35);"><i class="fa fa-medal me-1"></i>#2</span>`;
                                        } else if (idx === 2) {
                                            rankBadge = `<span class="badge font-monospace fs-9 px-2 py-1 fw-bold rounded-2 d-inline-flex align-items-center me-2.5" style="background: linear-gradient(135deg, rgba(217, 119, 6, 0.2), rgba(217, 119, 6, 0.06)); color: #f59e0b; border: 1px solid rgba(217, 119, 6, 0.35);"><i class="fa fa-award me-1"></i>#3</span>`;
                                        } else {
                                            rankBadge = `<span class="badge font-monospace fs-9 px-2 py-1 rounded-2 text-secondary me-2.5" style="background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1);">#${idx + 1}</span>`;
                                        }

                                        return `
                                            <div class="p-2.5 rounded-3 border border-secondary border-opacity-15 bundle-card-item d-flex align-items-center justify-content-between">
                                                <div class="d-flex align-items-center me-3 text-truncate flex-grow-1">
                                                    ${rankBadge}
                                                    <div class="rounded-3 d-flex align-items-center justify-content-center me-2.5 flex-shrink-0" style="width: 36px; height: 36px; background: rgba(245, 158, 11, 0.08); border: 1px solid rgba(245, 158, 11, 0.2); color: #fbbf24;">
                                                        <i class="fa fa-wine-bottle fs-8"></i>
                                                    </div>
                                                    <div class="text-truncate flex-grow-1">
                                                        <div class="fw-bold text-white fs-8 text-truncate mb-0.5" title="${tp.name}">${tp.name}</div>
                                                        <div class="d-flex align-items-center gap-1.5 text-secondary font-monospace fs-9">
                                                            <span>${tp.price_formatted}</span>
                                                            <span class="text-secondary opacity-50">&bull;</span>
                                                            <span class="text-secondary opacity-75">${dropPct}% volume</span>
                                                        </div>
                                                        <div class="progress mt-1.5" style="height: 3px; background: rgba(255, 255, 255, 0.06); border-radius: 2px; max-width: 170px;">
                                                            <div class="progress-bar" style="width: ${dropPct}%; background: linear-gradient(90deg, #f59e0b, #ef4444); border-radius: 2px;"></div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="text-end font-monospace flex-shrink-0">
                                                    <span class="badge font-monospace px-2.5 py-1 fs-9 rounded-pill" style="background: rgba(239, 68, 68, 0.12); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.25);">
                                                        <i class="fa fa-shopping-basket me-1"></i>${tp.abandoned_count} in carts
                                                    </span>
                                                    <div class="text-white fw-bold fs-8 mt-1">${tp.abandoned_value_formatted}</div>
                                                    <span class="text-secondary fs-9 font-monospace" style="letter-spacing: 0.3px;">unrealized</span>
                                                </div>
                                            </div>
                                        `;
                                    }).join('');
                                })()}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. Cart Recovery Best Practices -->
                <div class="col-lg-6">
                    <div class="card analytics-card h-100 shadow-sm">
                        <div class="analytics-card-header d-flex align-items-center justify-content-between py-2.5 px-3">
                            <span class="analytics-card-title d-flex align-items-center">
                                <i class="fa fa-bullhorn me-2 text-info"></i> Recovery Best Practices
                            </span>
                        </div>
                        <div class="card-body p-3 fs-8">
                            <div class="d-flex align-items-start mb-3">
                                <div class="rounded-circle d-flex align-items-center justify-content-center me-2.5 mt-0.5" style="width: 28px; height: 28px; background: rgba(56, 189, 248, 0.15); color: #38bdf8; flex-shrink: 0;">
                                    <i class="fa fa-clock fs-8"></i>
                                </div>
                                <div class="text-secondary fs-9">
                                    <strong class="text-white fs-8 d-block mb-0.5">30-Min Inactivity Safe Window</strong>
                                    Filtering out sessions with activity in the last 30 minutes protects active shoppers who are still navigating the checkout flow from premature recovery triggers.
                                </div>
                            </div>
                            <div class="d-flex align-items-start mb-3">
                                <div class="rounded-circle d-flex align-items-center justify-content-center me-2.5 mt-0.5" style="width: 28px; height: 28px; background: rgba(245, 158, 11, 0.15); color: #fbbf24; flex-shrink: 0;">
                                    <i class="fa fa-gem fs-8"></i>
                                </div>
                                <div class="text-secondary fs-9">
                                    <strong class="text-white fs-8 d-block mb-0.5">High-Value Cart Prioritization</strong>
                                    Filter and prioritize carts &ge;300 SAR and VIP carts &ge;500 SAR with direct SMS and personalized email recovery campaigns for maximum incremental revenue.
                                </div>
                            </div>
                            <!--
                            <div class="d-flex align-items-start">
                                <div class="rounded-circle d-flex align-items-center justify-content-center me-2.5 mt-0.5" style="width: 28px; height: 28px; background: rgba(16, 185, 129, 0.15); color: #34d399; flex-shrink: 0;">
                                    <i class="fa fa-tag fs-8"></i>
                                </div>
                                <div class="text-secondary fs-9">
                                    <strong class="text-white fs-8 d-block mb-0.5">Incentivize with 1-Click Discount Vouchers</strong>
                                    Use the promo code <span class="text-warning fw-bold font-monospace">review10</span> in bulk recovery dispatches to offer an instant 10% discount on cart resumption.
                                </div>
                            </div>
                            -->
                        </div>
                    </div>
                </div>
            </div>
        `;
    });

    // =========================================================================
    //  GLOBAL HELPER: Cart Recovery Filtering & Multi-Selection Logic
    // =========================================================================
    window.filterCartRecovery = function(filterName) {
        _activeCartRecoveryFilter = filterName;
        const url = window.AnalyticsEngine.endpoints['cart-recovery'] + '?' + window.AnalyticsEngine.getDateParams().toString() + '&value_filter=' + encodeURIComponent(filterName);
        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(res => res.json())
            .then(res => {
                window.AnalyticsEngine.renderers['cart-recovery'](res);
            });
    };

    window.toggleSelectAllCarts = function(masterEl) {
        const isChecked = masterEl.checked;
        const checkboxes = document.querySelectorAll('.cart-select-checkbox');
        checkboxes.forEach(cb => {
            cb.checked = isChecked;
        });
        window.updateBulkRecoveryUI();
    };

    window.clearSelectedCarts = function() {
        const master = document.getElementById('selectAllCartsCheckbox');
        if (master) master.checked = false;
        const checkboxes = document.querySelectorAll('.cart-select-checkbox');
        checkboxes.forEach(cb => {
            cb.checked = false;
        });
        window.updateBulkRecoveryUI();
    };

    window.updateBulkRecoveryUI = function() {
        const carts = window._currentCartRecoveryList || [];
        const checkboxes = document.querySelectorAll('.cart-select-checkbox:checked');
        const count = checkboxes.length;
        const bar = document.getElementById('bulkRecoveryActionBar');
        const master = document.getElementById('selectAllCartsCheckbox');
        const allCheckboxes = document.querySelectorAll('.cart-select-checkbox');

        if (master && allCheckboxes.length > 0) {
            master.checked = (count === allCheckboxes.length);
            master.indeterminate = (count > 0 && count < allCheckboxes.length);
        }

        if (!bar) return;

        if (count === 0) {
            bar.style.display = 'none';
            return;
        }

        let totalVal = 0;
        let emailCount = 0;
        let smsCount = 0;

        checkboxes.forEach(cb => {
            const idx = parseInt(cb.getAttribute('data-idx'));
            const c = carts[idx];
            if (c) {
                totalVal += (c.total_value || 0);
                if (c.email) emailCount++;
                if (c.phone) smsCount++;
            }
        });

        bar.style.display = 'block';

        const countEl = document.getElementById('bulkSelectedCount');
        const valEl = document.getElementById('bulkSelectedValue');
        const emailEl = document.getElementById('bulkEmailCount');
        const smsEl = document.getElementById('bulkSmsCount');

        if (countEl) countEl.innerText = count;
        if (valEl) valEl.innerText = Number(totalVal).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' SAR';
        if (emailEl) emailEl.innerText = emailCount;
        if (smsEl) smsEl.innerText = smsCount;

        document.querySelectorAll('.bulk-email-badge').forEach(el => el.innerText = emailCount);
        document.querySelectorAll('.bulk-sms-badge').forEach(el => el.innerText = smsCount);
    };

    // =========================================================================
    //  GLOBAL HELPER: Bulk Recovery Dispatch Modal & Action
    // =========================================================================
    let _activeBulkChannel = 'email';
    let _activeBulkCarts = [];

    window.openBulkRecoveryModal = function(channel) {
        _activeBulkChannel = channel;
        const carts = window._currentCartRecoveryList || [];
        const checkboxes = document.querySelectorAll('.cart-select-checkbox:checked');
        
        if (checkboxes.length === 0) {
            alert('Please select at least one abandoned cart row to send bulk recovery.');
            return;
        }

        _activeBulkCarts = [];
        let totalVal = 0;
        let readyCount = 0;

        checkboxes.forEach(cb => {
            const idx = parseInt(cb.getAttribute('data-idx'));
            const c = carts[idx];
            if (c) {
                _activeBulkCarts.push(c);
                totalVal += (c.total_value || 0);
                if (channel === 'email' && c.email) readyCount++;
                else if (channel === 'sms' && c.phone) readyCount++;
                else if (channel === 'both' && (c.email || c.phone)) readyCount++;
            }
        });

        const modalTitle = document.getElementById('bulkRecoveryModalLabel');
        const modalSub = document.getElementById('bulkRecoverySubTitle');
        const modalBody = document.getElementById('bulkRecoveryModalBody');

        const channelLabel = channel === 'sms' ? 'SMS Text' : (channel === 'both' ? 'Email & SMS' : 'Email');
        const channelIcon = channel === 'sms' ? 'fa-comment-sms text-success' : (channel === 'both' ? 'fa-paper-plane text-warning' : 'fa-envelope text-info');

        if (modalTitle) {
            modalTitle.innerHTML = `<i class="fa ${channelIcon} me-2"></i> Bulk Cart Recovery (${channelLabel})`;
        }
        if (modalSub) {
            modalSub.innerText = `${_activeBulkCarts.length} Carts Selected &bull; Total Value: ${Number(totalVal).toLocaleString(undefined, {minimumFractionDigits: 2})} SAR`;
        }

        let bodyHtml = `
            <div id="bulkRecoveryAlertContainer"></div>

            <div class="row g-3 mb-3">
                <div class="col-md-12">
                    <div class="p-3 rounded-3 border border-secondary border-opacity-20" style="background: rgba(15, 23, 42, 0.6);">
                        <div class="text-secondary fs-9 text-uppercase fw-semibold mb-1">Target Dispatch Channel</div>
                        <div class="h5 text-white mb-0 d-flex align-items-center">
                            <i class="fa ${channelIcon} me-2"></i> ${channelLabel}
                        </div>
                        <div class="text-secondary fs-9 mt-1">
                            <strong class="text-success">${readyCount}</strong> of ${_activeBulkCarts.length} carts have valid contact info for this channel.
                        </div>
                    </div>
                </div>
                <!--
                <div class="col-md-6">
                    <div class="p-3 rounded-3 border border-secondary border-opacity-20" style="background: rgba(15, 23, 42, 0.6);">
                        <label class="form-label text-secondary fs-9 text-uppercase fw-semibold mb-1">Attach Promo Voucher (Optional)</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-dark text-warning border-secondary"><i class="fa fa-tag"></i></span>
                            <input type="text" id="bulkRecoveryCouponCode" class="form-control bg-dark text-white border-secondary font-monospace" placeholder="e.g. review10" value="review10">
                        </div>
                        <span class="text-secondary fs-9">Appends 1-click discount coupon to checkout link</span>
                    </div>
                </div>
                -->
            </div>

            <!-- Recipient Preview Table -->
            <div class="mb-3">
                <div class="d-flex align-items-center justify-content-between mb-1.5">
                    <span class="text-secondary fs-9 text-uppercase fw-semibold">Target Shoppers Preview (${_activeBulkCarts.length})</span>
                    <span class="text-info fs-9 font-monospace"><i class="fa fa-info-circle me-1"></i> Missing info will be safely skipped</span>
                </div>
                <div class="table-responsive rounded border border-secondary border-opacity-20" style="max-height: 220px; overflow-y: auto;">
                    <table class="table table-sm analytics-table mb-0 align-middle">
                        <thead>
                            <tr style="background: #0f172a;">
                                <th class="ps-2">Customer</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th class="text-end">Cart Value</th>
                                <th class="text-center pe-2">Readiness</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${_activeBulkCarts.map(c => {
                                const hasEmail = Boolean(c.email);
                                const hasPhone = Boolean(c.phone);
                                const isReady = (channel === 'email' && hasEmail) || (channel === 'sms' && hasPhone) || (channel === 'both' && (hasEmail || hasPhone));
                                return `
                                    <tr>
                                        <td class="ps-2 text-white fs-9 fw-semibold text-truncate" style="max-width: 130px;">${c.customer_name}</td>
                                        <td class="font-monospace fs-9">${c.email ? `<span class="text-info">${c.email}</span>` : '<span class="text-secondary">-</span>'}</td>
                                        <td class="font-monospace fs-9">${c.phone ? `<span class="text-success">${c.phone}</span>` : '<span class="text-secondary">-</span>'}</td>
                                        <td class="text-end font-monospace fs-9 text-white fw-bold">${c.total_value_formatted}</td>
                                        <td class="text-center pe-2">
                                            ${isReady ? `
                                                <span class="badge font-monospace fs-9 py-0.5 px-1.5" style="background: rgba(16, 185, 129, 0.15); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.3);">
                                                    <i class="fa fa-check me-1"></i> Ready
                                                </span>
                                            ` : `
                                                <span class="badge font-monospace fs-9 py-0.5 px-1.5" style="background: rgba(239, 68, 68, 0.15); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.3);">
                                                    <i class="fa fa-exclamation-triangle me-1"></i> Missing Contact
                                                </span>
                                            `}
                                        </td>
                                    </tr>
                                `;
                            }).join('')}
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="d-flex align-items-center justify-content-end gap-2 pt-2 border-top border-secondary border-opacity-20">
                <button type="button" class="btn btn-sm btn-secondary px-3" data-bs-dismiss="modal">Cancel</button>
                <button type="button" id="btnConfirmBulkDispatch" class="btn btn-sm btn-${channel === 'sms' ? 'success' : (channel === 'both' ? 'warning text-dark' : 'info')} px-4 fw-semibold shadow-sm" onclick="window.dispatchBulkRecovery('${channel}')">
                    <i class="fa fa-paper-plane me-1.5"></i> Dispatch ${channelLabel} to ${_activeBulkCarts.length} Carts
                </button>
            </div>
        `;

        if (modalBody) modalBody.innerHTML = bodyHtml;

        const modalEl = document.getElementById('bulkRecoveryModal');
        if (window.bootstrap && window.bootstrap.Modal) {
            let m = window.bootstrap.Modal.getInstance(modalEl);
            if (!m) m = new window.bootstrap.Modal(modalEl);
            m.show();
        } else if (window.jQuery && typeof window.jQuery(modalEl).modal === 'function') {
            window.jQuery(modalEl).modal('show');
        }
    };

    window.dispatchBulkRecovery = function(channel) {
        if (!_activeBulkCarts || _activeBulkCarts.length === 0) return;

        const btn = document.getElementById('btnConfirmBulkDispatch');
        const alertContainer = document.getElementById('bulkRecoveryAlertContainer');
        // const couponInput = document.getElementById('bulkRecoveryCouponCode');
        // const couponCode = couponInput ? couponInput.value.trim() : null;

        if (btn) {
            btn.disabled = true;
            btn.innerHTML = `<i class="fa fa-spinner fa-spin me-1.5"></i> Sending Batch Messages...`;
        }

        const endpointUrl = window.AnalyticsEngine.endpoints['send-bulk-recovery'];
        const payload = {
            channel: channel,
            // coupon_code: couponCode,
            carts: _activeBulkCarts.map(c => ({
                session_id: c.session_id,
                visitor_id: c.visitor_id,
                email: c.email,
                phone: c.phone,
                customer_name: c.customer_name,
                cart_value: c.total_value,
                items: c.items
            })),
            _token: document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
        };

        fetch(endpointUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
            },
            body: JSON.stringify(payload)
        })
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                if (alertContainer) {
                    alertContainer.innerHTML = `
                        <div class="alert alert-success py-2.5 px-3 fs-8 mb-3">
                            <i class="fa fa-check-circle me-1.5"></i> <strong>Batch Dispatched!</strong> ${res.message}
                        </div>
                    `;
                }

                // Update table rows to "Sent"
                _activeBulkCarts.forEach(c => {
                    const row = document.querySelector(`.cart-data-row[data-session="${c.session_id}"]`);
                    if (row) {
                        const lastCell = row.querySelector('td:last-child');
                        if (lastCell) {
                            lastCell.innerHTML = `<span class="badge py-1 px-2 font-monospace fs-9" style="background: rgba(16, 185, 129, 0.15); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.3);"><i class="fa fa-check-circle me-1"></i> Sent</span>`;
                        }
                    }
                });

                // Clear selection
                window.clearSelectedCarts();

                setTimeout(() => {
                    const modalEl = document.getElementById('bulkRecoveryModal');
                    if (window.bootstrap && window.bootstrap.Modal) {
                        const m = window.bootstrap.Modal.getInstance(modalEl);
                        if (m) m.hide();
                    } else if (window.jQuery) {
                        window.jQuery(modalEl).modal('hide');
                    }
                }, 2000);
            } else {
                if (alertContainer) {
                    alertContainer.innerHTML = `<div class="alert alert-danger py-2 px-3 fs-8 mb-3"><i class="fa fa-exclamation-triangle me-1"></i> ${res.message || 'Failed to dispatch bulk recovery.'}</div>`;
                }
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = `<i class="fa fa-paper-plane me-1.5"></i> Try Again`;
                }
            }
        })
        .catch(err => {
            if (alertContainer) {
                alertContainer.innerHTML = `<div class="alert alert-danger py-2 px-3 fs-8 mb-3"><i class="fa fa-exclamation-triangle me-1"></i> Network error: ${err.message}</div>`;
            }
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = `<i class="fa fa-paper-plane me-1.5"></i> Try Again`;
            }
        });
    };

    // =========================================================================
    //  GLOBAL HELPER: Single Cart Recovery Modal & 1-Click Dispatch
    // =========================================================================
    let _activeRecoveryCart = null;
    let _activeRecoveryIdx = null;

    window.openCartRecoveryModal = function(idx, type) {
        const carts = window._currentCartRecoveryList || [];
        const cart = carts[idx];
        if (!cart) return;

        _activeRecoveryCart = cart;
        _activeRecoveryIdx = idx;

        const modalTitle = document.getElementById('cartRecoveryModalLabel');
        const modalSub = document.getElementById('cartRecoverySubTitle');
        const modalBody = document.getElementById('cartRecoveryModalBody');

        if (modalTitle) {
            modalTitle.innerHTML = `<i class="${type === 'sms' ? 'fa fa-comment-sms text-success' : 'fa fa-envelope text-info'} me-2"></i> Send Cart Recovery (${type.toUpperCase()})`;
        }
        if (modalSub) {
            modalSub.innerText = `Target Session: ${cart.session_id.substring(0, 15)}... | Value: ${cart.total_value_formatted}`;
        }

        let html = `
            <div id="cartRecoveryAlertContainer"></div>
            
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label text-secondary fs-9 text-uppercase fw-semibold mb-1">Customer Name</label>
                    <input type="text" id="recoveryCustomerName" class="form-control form-control-sm bg-dark text-white border-secondary border-opacity-30" value="${cart.customer_name || 'Valued Customer'}">
                </div>
                <div class="col-md-6">
                    <label class="form-label text-secondary fs-9 text-uppercase fw-semibold mb-1">${type === 'sms' ? 'Mobile Phone Number' : 'Recipient Email Address'}</label>
                    <input type="${type === 'sms' ? 'tel' : 'email'}" id="recoveryTargetContact" class="form-control form-control-sm bg-dark text-white border-secondary border-opacity-30" placeholder="${type === 'sms' ? '05XXXXXXXX' : 'customer@example.com'}" value="${(type === 'sms' ? cart.phone : cart.email) || ''}">
                </div>
            </div>

            <!--
            <div class="row g-3 mb-3">
                <div class="col-12">
                    <label class="form-label text-secondary fs-9 text-uppercase fw-semibold mb-1">Attach Promo Voucher (Optional)</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-dark text-warning border-secondary"><i class="fa fa-tag"></i></span>
                        <input type="text" id="singleRecoveryCouponCode" class="form-control bg-dark text-white border-secondary font-monospace" placeholder="e.g. review10" value="review10">
                    </div>
                </div>
            </div>
            -->

            <div class="mb-3">
                <label class="form-label text-secondary fs-9 text-uppercase fw-semibold mb-1">Cart Items Preview (${cart.items.length} items - ${cart.total_value_formatted})</label>
                <div class="p-2.5 rounded bg-dark bg-opacity-60 border border-secondary border-opacity-20 d-flex flex-column gap-1.5" style="max-height: 140px; overflow-y: auto;">
                    ${cart.items.map(it => `
                        <div class="d-flex align-items-center justify-content-between fs-8">
                            <span class="text-white">${it.product_name} <span class="badge font-monospace fs-9 text-info">x${it.quantity}</span></span>
                            <span class="font-monospace text-secondary">${it.price_formatted || (it.price + ' SAR')}</span>
                        </div>
                    `).join('')}
                </div>
            </div>

            <div class="d-flex align-items-center justify-content-end gap-2 pt-2 border-top border-secondary border-opacity-20">
                <button type="button" class="btn btn-sm btn-secondary px-3" data-bs-dismiss="modal">Cancel</button>
                <button type="button" id="btnDispatchRecoveryAction" class="btn btn-sm btn-${type === 'sms' ? 'success' : 'primary'} px-4 fw-semibold shadow-sm" onclick="window.dispatchCartRecovery('${type}')">
                    <i class="fa fa-paper-plane me-1.5"></i> Send ${type.toUpperCase()} Now
                </button>
            </div>
        `;

        if (modalBody) modalBody.innerHTML = html;

        // Open Modal
        const modalEl = document.getElementById('cartRecoveryModal');
        if (window.bootstrap && window.bootstrap.Modal) {
            let m = window.bootstrap.Modal.getInstance(modalEl);
            if (!m) m = new window.bootstrap.Modal(modalEl);
            m.show();
        } else if (window.jQuery && typeof window.jQuery(modalEl).modal === 'function') {
            window.jQuery(modalEl).modal('show');
        }
    };

    window.dispatchCartRecovery = function(type) {
        if (!_activeRecoveryCart) return;

        const contactInput = document.getElementById('recoveryTargetContact');
        const nameInput = document.getElementById('recoveryCustomerName');
        // const couponInput = document.getElementById('singleRecoveryCouponCode');
        const btn = document.getElementById('btnDispatchRecoveryAction');
        const alertContainer = document.getElementById('cartRecoveryAlertContainer');

        const contactVal = contactInput ? contactInput.value.trim() : '';
        const nameVal = nameInput ? nameInput.value.trim() : 'Valued Customer';
        // const couponCode = couponInput ? couponInput.value.trim() : null;

        if (!contactVal) {
            if (alertContainer) {
                alertContainer.innerHTML = `<div class="alert alert-danger py-2 px-3 fs-8 mb-3"><i class="fa fa-exclamation-circle me-1"></i> Please provide a valid ${type === 'sms' ? 'mobile number' : 'email address'}.</div>`;
            }
            return;
        }

        if (btn) {
            btn.disabled = true;
            btn.innerHTML = `<i class="fa fa-spinner fa-spin me-1.5"></i> Sending...`;
        }

        const endpointUrl = type === 'sms' ? window.AnalyticsEngine.endpoints['send-recovery-sms'] : window.AnalyticsEngine.endpoints['send-recovery-email'];
        const payload = type === 'sms' ? {
            phone: contactVal,
            session_id: _activeRecoveryCart.session_id,
            // coupon_code: couponCode,
            _token: document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
        } : {
            email: contactVal,
            session_id: _activeRecoveryCart.session_id,
            items: _activeRecoveryCart.items,
            customer_name: nameVal,
            cart_value: _activeRecoveryCart.total_value,
            // coupon_code: couponCode,
            visitor_id: _activeRecoveryCart.visitor_id,
            _token: document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
        };

        fetch(endpointUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
            },
            body: JSON.stringify(payload)
        })
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                if (alertContainer) {
                    alertContainer.innerHTML = `<div class="alert alert-success py-2 px-3 fs-8 mb-3"><i class="fa fa-check-circle me-1"></i> ${res.message || 'Recovery message sent successfully!'}</div>`;
                }
                // Update row in table to sent
                const row = document.getElementById(`cart-row-${_activeRecoveryIdx}`);
                if (row) {
                    const lastCell = row.querySelector('td:last-child');
                    if (lastCell) {
                        lastCell.innerHTML = `<span class="badge py-1 px-2 font-monospace fs-9" style="background: rgba(16, 185, 129, 0.15); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.3);"><i class="fa fa-check-circle me-1"></i> Sent</span>`;
                    }
                }
                setTimeout(() => {
                    const modalEl = document.getElementById('cartRecoveryModal');
                    if (window.bootstrap && window.bootstrap.Modal) {
                        const m = window.bootstrap.Modal.getInstance(modalEl);
                        if (m) m.hide();
                    } else if (window.jQuery) {
                        window.jQuery(modalEl).modal('hide');
                    }
                }, 1500);
            } else {
                if (alertContainer) {
                    alertContainer.innerHTML = `<div class="alert alert-danger py-2 px-3 fs-8 mb-3"><i class="fa fa-exclamation-triangle me-1"></i> ${res.message || 'Failed to dispatch recovery message.'}</div>`;
                }
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = `<i class="fa fa-paper-plane me-1.5"></i> Try Again`;
                }
            }
        })
        .catch(err => {
            if (alertContainer) {
                alertContainer.innerHTML = `<div class="alert alert-danger py-2 px-3 fs-8 mb-3"><i class="fa fa-exclamation-triangle me-1"></i> Network error: ${err.message}</div>`;
            }
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = `<i class="fa fa-paper-plane me-1.5"></i> Try Again`;
            }
        });
    };

    // =========================================================================
    //  RENDERER: Unit 7 (Live Real-Time Stream Feed & Visitor Journey)
    // =========================================================================
    let _liveStreamPollingTimer = null;

    window.AnalyticsEngine.registerRenderer('live-events', function (res) {
        const container = document.getElementById('unit-live-events');
        if (!container) return;

        if (res.status !== 'success' || !res.data) {
            container.innerHTML = `
                <div class="alert alert-danger p-3 d-flex align-items-center justify-content-between">
                    <span class="fs-8"><i class="fa fa-exclamation-circle me-2"></i> Failed to load live events stream.</span>
                    <button class="btn btn-sm btn-outline-light py-0 px-2 fs-9" onclick="window.AnalyticsEngine.fetchUnit('live-events')">Retry</button>
                </div>
            `;
            return;
        }

        const d = res.data;
        const events = d.events || [];
        const activeFilter = d.active_filter || window._activeLiveEventFilter || 'all';
        const activeSource = d.active_source_filter || window._activeLiveSourceFilter || 'all';
        const customSources = d.custom_sources || [];

        window._activeLiveEventFilter = activeFilter;
        window._activeLiveSourceFilter = activeSource;

        let filterLabelHtml = 'All Activity';
        if (activeFilter === 'purchase') filterLabelHtml = '<i class="fa fa-check-circle text-success me-1"></i> Purchases';
        else if (activeFilter === 'begin_checkout') filterLabelHtml = '<i class="fa fa-credit-card text-warning me-1"></i> Checkout';
        else if (activeFilter === 'add_to_cart') filterLabelHtml = '<i class="fa fa-shopping-cart text-info me-1"></i> Cart Additions';
        else if (activeFilter === 'remove_from_cart') filterLabelHtml = '<i class="fa fa-trash-alt text-danger me-1"></i> Removed Cart';
        else if (activeFilter === 'view_cart') filterLabelHtml = '<i class="fa fa-shopping-basket text-info me-1"></i> Cart Views';
        else if (activeFilter === 'view_item') filterLabelHtml = '<i class="fa fa-cube text-primary me-1"></i> Product Views';
        else if (activeFilter === 'page_view') filterLabelHtml = '<i class="fa fa-eye text-secondary me-1"></i> Page Views';
        else if (activeFilter === 'session_start') filterLabelHtml = '<i class="fa fa-globe text-info me-1"></i> Sessions';

        const sourceLabelsMap = {
            'all': 'All Sources',
            'utm_any': '<i class="fa fa-bullhorn text-warning me-1"></i> All Campaigns / UTM',
            'direct': '<i class="fa fa-compass text-info me-1"></i> Direct',
            'google': '<i class="fab fa-google text-danger me-1"></i> Google',
            'tiktok': '<i class="fab fa-tiktok text-light me-1"></i> TikTok',
            'instagram': '<i class="fab fa-instagram text-warning me-1"></i> Instagram',
            'facebook': '<i class="fab fa-facebook text-primary me-1"></i> Facebook',
            'snapchat': '<i class="fab fa-snapchat text-warning me-1"></i> Snapchat',
            'sms_recovery': '<i class="fa fa-comment-sms text-success me-1"></i> SMS Recovery',
            'email_recovery': '<i class="fa fa-envelope text-info me-1"></i> Email Recovery',
            'whatsapp': '<i class="fab fa-whatsapp text-success me-1"></i> WhatsApp',
            'bing': '<i class="fa fa-search text-info me-1"></i> Bing',
            'chatgpt': '<i class="fa fa-robot text-success me-1"></i> ChatGPT / AI'
        };
        const sourceLabelHtml = sourceLabelsMap[activeSource] || `<i class="fa fa-tag text-info me-1"></i> ${activeSource}`;

        const isPolling = Boolean(window._liveStreamPollingTimer);

        container.innerHTML = `
            <div class="card analytics-card shadow-sm">
                <!-- Live Stream Controls Header -->
                <div class="analytics-card-header d-flex flex-column flex-md-row justify-content-between align-items-md-center py-2.5 px-3 gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="analytics-card-title d-flex align-items-center">
                            <span class="spinner-grow spinner-grow-sm text-success me-2" role="status" style="width: 10px; height: 10px;"></span>
                            Live Activity Stream Feed
                        </span>
                        <span class="badge font-monospace px-2 py-0.5 fs-9" style="background: rgba(16, 185, 129, 0.15); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.3);">
                            Real-Time
                        </span>
                    </div>

                    <!-- Filter Dropdowns & Stream Actions -->
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <!-- Source Filter Dropdown -->
                        <div class="dropdown">
                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle py-1 px-2.5 fs-9 text-white d-flex align-items-center shadow-sm" type="button" id="liveEventsSourceDropdown" data-bs-toggle="dropdown" data-toggle="dropdown" aria-expanded="false" style="background: rgba(255, 255, 255, 0.06); border-color: rgba(255, 255, 255, 0.18);">
                                <i class="fa fa-bullhorn text-warning me-1.5"></i>
                                <span>${sourceLabelHtml}</span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end shadow-lg border border-secondary border-opacity-25 fs-8" aria-labelledby="liveEventsSourceDropdown" style="background: #1e293b; min-width: 225px; max-height: 360px; overflow-y: auto;">
                                <li><h6 class="dropdown-header text-secondary fs-9 text-uppercase fw-bold">Filter By Source</h6></li>
                                <li>
                                    <a class="dropdown-item ${activeSource === 'all' ? 'active text-info fw-bold' : 'text-light'}" href="javascript:void(0)" onclick="window.filterLiveSource('all')">
                                        <i class="fa fa-layer-group me-2 text-secondary"></i> All Sources
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item ${activeSource === 'utm_any' ? 'active text-info fw-bold' : 'text-light'}" href="javascript:void(0)" onclick="window.filterLiveSource('utm_any')">
                                        <i class="fa fa-bullhorn me-2 text-warning"></i> All Campaigns / UTM
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item ${activeSource === 'direct' ? 'active text-info fw-bold' : 'text-light'}" href="javascript:void(0)" onclick="window.filterLiveSource('direct')">
                                        <i class="fa fa-compass me-2 text-info"></i> Direct
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider border-secondary border-opacity-25 my-1"></li>
                                <li><h6 class="dropdown-header text-secondary fs-9 text-uppercase fw-bold">Ad &amp; Search Channels</h6></li>
                                <li>
                                    <a class="dropdown-item ${activeSource === 'google' ? 'active text-info fw-bold' : 'text-light'}" href="javascript:void(0)" onclick="window.filterLiveSource('google')">
                                        <i class="fab fa-google me-2 text-danger"></i> Google
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item ${activeSource === 'tiktok' ? 'active text-info fw-bold' : 'text-light'}" href="javascript:void(0)" onclick="window.filterLiveSource('tiktok')">
                                        <i class="fab fa-tiktok me-2 text-light"></i> TikTok
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item ${activeSource === 'instagram' ? 'active text-info fw-bold' : 'text-light'}" href="javascript:void(0)" onclick="window.filterLiveSource('instagram')">
                                        <i class="fab fa-instagram me-2 text-warning"></i> Instagram
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item ${activeSource === 'facebook' ? 'active text-info fw-bold' : 'text-light'}" href="javascript:void(0)" onclick="window.filterLiveSource('facebook')">
                                        <i class="fab fa-facebook me-2 text-primary"></i> Facebook
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item ${activeSource === 'snapchat' ? 'active text-info fw-bold' : 'text-light'}" href="javascript:void(0)" onclick="window.filterLiveSource('snapchat')">
                                        <i class="fab fa-snapchat me-2 text-warning"></i> Snapchat
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item ${activeSource === 'bing' ? 'active text-info fw-bold' : 'text-light'}" href="javascript:void(0)" onclick="window.filterLiveSource('bing')">
                                        <i class="fa fa-search me-2 text-info"></i> Bing
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item ${activeSource === 'chatgpt' ? 'active text-info fw-bold' : 'text-light'}" href="javascript:void(0)" onclick="window.filterLiveSource('chatgpt')">
                                        <i class="fa fa-robot me-2 text-success"></i> ChatGPT / AI
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider border-secondary border-opacity-25 my-1"></li>
                                <li><h6 class="dropdown-header text-secondary fs-9 text-uppercase fw-bold">CRM &amp; Recovery</h6></li>
                                <li>
                                    <a class="dropdown-item ${activeSource === 'sms_recovery' ? 'active text-info fw-bold' : 'text-light'}" href="javascript:void(0)" onclick="window.filterLiveSource('sms_recovery')">
                                        <i class="fa fa-comment-sms me-2 text-success"></i> SMS Recovery
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item ${activeSource === 'email_recovery' ? 'active text-info fw-bold' : 'text-light'}" href="javascript:void(0)" onclick="window.filterLiveSource('email_recovery')">
                                        <i class="fa fa-envelope me-2 text-info"></i> Email Recovery
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item ${activeSource === 'whatsapp' ? 'active text-info fw-bold' : 'text-light'}" href="javascript:void(0)" onclick="window.filterLiveSource('whatsapp')">
                                        <i class="fab fa-whatsapp me-2 text-success"></i> WhatsApp
                                    </a>
                                </li>
                                ${customSources.length > 0 ? `
                                    <li><hr class="dropdown-divider border-secondary border-opacity-25 my-1"></li>
                                    <li><h6 class="dropdown-header text-secondary fs-9 text-uppercase fw-bold">Other Active Sources</h6></li>
                                    ${customSources.map(cs => {
                                        const safeCs = String(cs).replace(/'/g, "\\'").replace(/"/g, '&quot;');
                                        return `
                                            <li>
                                                <a class="dropdown-item ${activeSource === cs ? 'active text-info fw-bold' : 'text-light'}" href="javascript:void(0)" onclick="window.filterLiveSource('${safeCs}')">
                                                    <i class="fa fa-tag me-2 text-info"></i> ${safeCs}
                                                </a>
                                            </li>
                                        `;
                                    }).join('')}
                                ` : ''}
                            </ul>
                        </div>

                        <!-- Event Filter Dropdown -->
                        <div class="dropdown">
                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle py-1 px-2.5 fs-9 text-white d-flex align-items-center shadow-sm" type="button" id="liveEventsFilterDropdown" data-bs-toggle="dropdown" data-toggle="dropdown" aria-expanded="false" style="background: rgba(255, 255, 255, 0.06); border-color: rgba(255, 255, 255, 0.18);">
                                <i class="fa fa-filter text-info me-1.5"></i>
                                <span>${filterLabelHtml}</span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end shadow-lg border border-secondary border-opacity-25 fs-8" aria-labelledby="liveEventsFilterDropdown" style="background: #1e293b; min-width: 210px;">
                                <li><h6 class="dropdown-header text-secondary fs-9 text-uppercase fw-bold">Filter By Event</h6></li>
                                <li>
                                    <a class="dropdown-item ${activeFilter === 'all' ? 'active text-info fw-bold' : 'text-light'}" href="javascript:void(0)" onclick="window.filterLiveEvents('all')">
                                        <i class="fa fa-bolt me-2 text-warning"></i> All Activity
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item ${activeFilter === 'purchase' ? 'active text-info fw-bold' : 'text-light'}" href="javascript:void(0)" onclick="window.filterLiveEvents('purchase')">
                                        <i class="fa fa-check-circle me-2 text-success"></i> Purchases
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item ${activeFilter === 'begin_checkout' ? 'active text-info fw-bold' : 'text-light'}" href="javascript:void(0)" onclick="window.filterLiveEvents('begin_checkout')">
                                        <i class="fa fa-credit-card me-2 text-warning"></i> Checkout Started
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item ${activeFilter === 'add_to_cart' ? 'active text-info fw-bold' : 'text-light'}" href="javascript:void(0)" onclick="window.filterLiveEvents('add_to_cart')">
                                        <i class="fa fa-shopping-cart me-2 text-info"></i> Cart Additions
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item ${activeFilter === 'remove_from_cart' ? 'active text-info fw-bold' : 'text-light'}" href="javascript:void(0)" onclick="window.filterLiveEvents('remove_from_cart')">
                                        <i class="fa fa-trash-alt me-2 text-danger"></i> Removed from Cart
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item ${activeFilter === 'view_cart' ? 'active text-info fw-bold' : 'text-light'}" href="javascript:void(0)" onclick="window.filterLiveEvents('view_cart')">
                                        <i class="fa fa-shopping-basket me-2 text-info"></i> Cart Views
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item ${activeFilter === 'view_item' ? 'active text-info fw-bold' : 'text-light'}" href="javascript:void(0)" onclick="window.filterLiveEvents('view_item')">
                                        <i class="fa fa-cube me-2 text-primary"></i> Product Views
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item ${activeFilter === 'page_view' ? 'active text-info fw-bold' : 'text-light'}" href="javascript:void(0)" onclick="window.filterLiveEvents('page_view')">
                                        <i class="fa fa-eye me-2 text-secondary"></i> Page Views
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item ${activeFilter === 'session_start' ? 'active text-info fw-bold' : 'text-light'}" href="javascript:void(0)" onclick="window.filterLiveEvents('session_start')">
                                        <i class="fa fa-globe me-2 text-info"></i> Session Starts
                                    </a>
                                </li>
                            </ul>
                        </div>
                        <button id="btnLiveAutoRefresh" class="btn btn-sm ${isPolling ? 'btn-success' : 'btn-outline-info'} py-1 px-2.5 fs-9 fw-semibold shadow-sm" onclick="window.toggleLiveStreamPolling()">
                            <i class="fa ${isPolling ? 'fa-pause' : 'fa-play'} me-1"></i> ${isPolling ? 'Streaming Live' : 'Auto-Refresh (5s)'}
                        </button>
                        <button class="btn btn-sm btn-secondary py-1 px-2 fs-9 shadow-sm" onclick="window.refreshLiveEvents()" title="Refresh Feed">
                            <i class="fa fa-sync-alt"></i>
                        </button>
                    </div>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive analytics-scrollable-table" style="max-height: 600px;">
                        <table class="table analytics-table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="ps-3" style="width: 110px;">Time</th>
                                    <th>Event</th>
                                    <th>Activity Details</th>
                                    <th>Visitor & Session</th>
                                    <th>Location & Device</th>
                                    <th>Source</th>
                                    <th class="text-center pe-3" style="width: 120px;">Journey</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${events.length === 0 ? '<tr><td colspan="7" class="text-center py-5 text-secondary">No live events matching this filter.</td></tr>' : ''}
                                ${events.map(e => `
                                    <tr>
                                        <td class="ps-3">
                                            <div class="font-monospace fs-8 text-white fw-semibold">${e.time}</div>
                                            <div class="text-secondary fs-9 font-monospace">${e.created_at_human}</div>
                                        </td>
                                        <td>
                                            <span class="status-pill ${e.badge_color === 'success' ? 'top-performer' : (e.badge_color === 'info' ? 'high-converter' : (e.badge_color === 'warning' ? 'recovery-flow' : (e.badge_color === 'danger' ? 'high-friction' : 'active')))}">
                                                <i class="fa ${e.icon} me-1.5"></i> ${e.event_label || e.event_name}
                                            </span>
                                        </td>
                                        <td>
                                            <div class="fw-semibold text-white fs-8">${e.detail}</div>
                                            ${e.page_url ? `<div class="text-secondary fs-9 font-monospace text-truncate" style="max-width: 280px;" title="${e.page_url}">${e.page_url}</div>` : ''}
                                        </td>
                                        <td>
                                            <span class="font-monospace fs-9 text-info" title="${e.visitor_id}">
                                                <i class="fa fa-fingerprint me-1 text-secondary"></i>${e.visitor_id ? e.visitor_id.substring(0, 12) + '...' : '-'}
                                            </span>
                                        </td>
                                        <td>
                                            <div class="fs-9 text-white"><i class="fa fa-map-marker-alt text-danger me-1"></i>${e.city}, ${e.country}</div>
                                            <div class="text-secondary fs-9 font-monospace text-capitalize"><i class="${e.device_type === 'mobile' ? 'fa fa-mobile-alt' : 'fa fa-laptop'} me-1"></i>${e.device_type}</div>
                                        </td>
                                        <td>
                                            <a href="javascript:void(0)" class="badge font-monospace fs-9 text-decoration-none" style="background: rgba(255, 255, 255, 0.06); color: #cbd5e1; border: 1px solid rgba(255, 255, 255, 0.1); cursor: pointer;" onclick="window.filterLiveSource('${e.utm_source === 'Direct' ? 'direct' : String(e.utm_source || '').replace(/'/g, "\\'")}')" title="Filter stream by source: ${e.utm_source}">
                                                ${e.utm_source}
                                            </a>
                                        </td>
                                        <td class="text-center pe-3">
                                            <button class="btn btn-sm py-1 px-2 fs-9 fw-semibold" style="background: rgba(56, 189, 248, 0.15); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.3);" onclick="window.openVisitorJourneyModal('${e.visitor_id}')" title="View Full Visitor Journey">
                                                <i class="fa fa-route me-1"></i> Journey
                                            </button>
                                        </td>
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        `;
    });

    window._activeLiveEventFilter = 'all';
    window._activeLiveSourceFilter = 'all';
    window._liveStreamPollingTimer = null;

    window.buildLiveEventsUrl = function() {
        const ev = window._activeLiveEventFilter || 'all';
        const src = window._activeLiveSourceFilter || 'all';
        return window.AnalyticsEngine.endpoints['live-events']
            + '?event_filter=' + encodeURIComponent(ev)
            + '&source_filter=' + encodeURIComponent(src);
    };

    window.refreshLiveEvents = function() {
        fetch(window.buildLiveEventsUrl(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(res => res.json())
            .then(res => {
                window.AnalyticsEngine.renderers['live-events'](res);
            });
    };

    window.filterLiveEvents = function(filterName) {
        window._activeLiveEventFilter = filterName || 'all';
        window.refreshLiveEvents();
    };

    window.filterLiveSource = function(sourceName) {
        window._activeLiveSourceFilter = sourceName || 'all';
        window.refreshLiveEvents();
    };

    window.toggleLiveStreamPolling = function() {
        const btn = document.getElementById('btnLiveAutoRefresh');
        if (window._liveStreamPollingTimer) {
            clearInterval(window._liveStreamPollingTimer);
            window._liveStreamPollingTimer = null;
            if (btn) {
                btn.className = 'btn btn-sm btn-outline-info py-1 px-2.5 fs-9 fw-semibold shadow-sm';
                btn.innerHTML = '<i class="fa fa-play me-1"></i> Auto-Refresh (5s)';
            }
        } else {
            window._liveStreamPollingTimer = setInterval(() => {
                fetch(window.buildLiveEventsUrl(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(res => res.json())
                    .then(res => {
                        window.AnalyticsEngine.renderers['live-events'](res);
                    })
                    .catch(() => {});
            }, 5000);
            if (btn) {
                btn.className = 'btn btn-sm btn-success py-1 px-2.5 fs-9 fw-semibold shadow-sm';
                btn.innerHTML = '<i class="fa fa-pause me-1"></i> Streaming Live';
            }
        }
    };

    // =========================================================================
    //  GLOBAL HELPER: Visitor Clickstream Journey Modal Viewer (Paginated)
    // =========================================================================
    window._currentVisitorJourneyId = null;
    window._currentVisitorJourneyPage = 1;
    window._currentVisitorJourneyHasMore = false;
    window._isLoadingVisitorJourney = false;

    function renderVisitorJourneyItem(step) {
        const iconColor = step.badge_color === 'success' ? '#34d399' : (step.badge_color === 'warning' ? '#fbbf24' : (step.badge_color === 'danger' ? '#f87171' : '#38bdf8'));
        const borderColor = step.badge_color === 'success' ? '#10b981' : (step.badge_color === 'warning' ? '#f59e0b' : (step.badge_color === 'danger' ? '#ef4444' : '#38bdf8'));
        const statusClass = step.badge_color === 'success' ? 'top-performer' : (step.badge_color === 'info' ? 'high-converter' : (step.badge_color === 'warning' ? 'recovery-flow' : (step.badge_color === 'danger' ? 'high-friction' : 'active')));

        return `
            <div class="position-relative mb-3 timeline-event-item" id="timeline-event-${step.id || step.seq}">
                <!-- Timeline Dot Icon -->
                <div class="position-absolute rounded-circle d-flex align-items-center justify-content-center shadow" style="left: -29px; top: 2px; width: 26px; height: 26px; background: #0f172a; border: 2px solid ${borderColor};">
                    <i class="fa ${step.icon}" style="font-size: 0.7rem; color: ${iconColor};"></i>
                </div>

                <div class="p-3 rounded-3 border border-secondary border-opacity-15 bg-dark bg-opacity-60 shadow-sm">
                    <div class="d-flex align-items-center justify-content-between mb-1.5 flex-wrap gap-1">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="badge font-monospace fs-9 py-0.5 px-2" style="background: rgba(255, 255, 255, 0.08); color: #cbd5e1; border: 1px solid rgba(255, 255, 255, 0.12);">
                                #${step.seq || 1}
                            </span>
                            ${step.seq === 1 ? `<span class="badge font-monospace fs-9 py-0.5 px-1.5" style="background: rgba(56, 189, 248, 0.2); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.4);"><i class="fa fa-bolt me-1"></i>Latest</span>` : ''}
                            <span class="status-pill ${statusClass}" style="font-size: 0.75rem;">
                                <i class="fa ${step.icon} me-1.5"></i> ${step.event_label || step.event_name}
                            </span>
                        </div>
                        <span class="text-secondary fs-9 font-monospace">
                            <i class="fa fa-clock me-1 text-info"></i>${step.time_formatted} <span class="opacity-75">(${step.created_at_human})</span>
                        </span>
                    </div>
                    <div class="fw-semibold text-white fs-8 mb-1">${step.detail}</div>
                    ${step.page_url ? `
                        <div class="d-flex align-items-center text-secondary fs-9 font-monospace text-truncate mt-1 pt-1 border-top border-secondary border-opacity-10" title="${step.page_url}">
                            <i class="fa fa-link me-1.5 text-secondary"></i>
                            <span class="text-truncate">${step.page_url}</span>
                        </div>
                    ` : ''}
                </div>
            </div>
        `;
    }

    window.loadVisitorJourneyPage = function(page = 1, append = false) {
        if (window._isLoadingVisitorJourney) return;
        window._isLoadingVisitorJourney = true;

        const visitorId = window._currentVisitorJourneyId;
        const modalBody = document.getElementById('visitorJourneyModalBody');
        const loadMoreBtn = document.getElementById('btnVisitorJourneyLoadMore');

        if (append && loadMoreBtn) {
            loadMoreBtn.disabled = true;
            loadMoreBtn.innerHTML = '<i class="fa fa-spinner fa-spin me-1.5"></i> Loading earlier events...';
        } else if (!append && modalBody) {
            modalBody.innerHTML = `
                <div class="text-center py-5">
                    <div class="spinner-border text-info mb-3" style="width: 2.5rem; height: 2.5rem;" role="status"></div>
                    <h6 class="text-white fw-bold mb-1">Loading Clickstream Journey</h6>
                    <p class="text-secondary fs-8 font-monospace">${visitorId}</p>
                </div>
            `;
        }

        const url = "{{ url('/admin/analytics/visitor-journey') }}/" + encodeURIComponent(visitorId) + `?page=${page}&per_page=25`;

        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(res => res.json())
            .then(data => {
                window._isLoadingVisitorJourney = false;
                if (data.error || !data.timeline) {
                    if (!append && modalBody) {
                        modalBody.innerHTML = `
                            <div class="alert alert-warning py-3 px-4 fs-8">
                                <i class="fa fa-info-circle me-2"></i> ${data.error || 'No clickstream timeline found for this customer session.'}
                            </div>
                        `;
                    }
                    return;
                }

                const p = data.pagination || {};
                window._currentVisitorJourneyPage = p.current_page || page;
                window._currentVisitorJourneyHasMore = !!p.has_more;

                if (!append) {
                    let html = `
                        <!-- Customer & Session Intelligence Header -->
                        <div class="p-3 mb-4 rounded-3 border border-secondary border-opacity-25" style="background: rgba(15, 23, 42, 0.75);">
                            <div class="row g-3">
                                <div class="col-sm-3 col-6">
                                    <div class="text-secondary fs-9 text-uppercase fw-semibold mb-0.5">Session Fingerprint</div>
                                    <div class="text-info fw-bold fs-9 font-monospace text-truncate" title="${data.session_id || data.visitor_id}">
                                        <i class="fa fa-fingerprint me-1 text-secondary"></i>${(data.session_id || data.visitor_id).substring(0, 16)}...
                                    </div>
                                </div>
                                <div class="col-sm-3 col-6">
                                    <div class="text-secondary fs-9 text-uppercase fw-semibold mb-0.5">Location</div>
                                    <div class="text-white fw-bold fs-8">
                                        <i class="fa fa-map-marker-alt text-danger me-1"></i>${data.city || 'Unknown'}, ${data.country || 'SA'}
                                    </div>
                                </div>
                                <div class="col-sm-3 col-6">
                                    <div class="text-secondary fs-9 text-uppercase fw-semibold mb-0.5">Device & Environment</div>
                                    <div class="text-white fw-bold fs-8 text-capitalize">
                                        <i class="${data.device_type === 'mobile' ? 'fa fa-mobile-alt' : 'fa fa-laptop'} text-info me-1"></i>${data.device_type} • ${data.browser || 'Browser'}
                                    </div>
                                </div>
                                <div class="col-sm-3 col-6">
                                    <div class="text-secondary fs-9 text-uppercase fw-semibold mb-0.5">Purchase Status</div>
                                    <div>
                                        ${data.has_purchased ? `
                                            <span class="badge py-1 px-2 font-monospace fs-9" style="background: rgba(16, 185, 129, 0.2); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.4);">
                                                <i class="fa fa-check-circle me-1"></i> ${data.total_spent} SAR Purchased
                                            </span>
                                        ` : `
                                            <span class="badge py-1 px-2 font-monospace fs-9" style="background: rgba(245, 158, 11, 0.15); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.3);">
                                                <i class="fa fa-shopping-cart me-1"></i> Browsing / Cart Active
                                            </span>
                                        `}
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 pt-2.5 mt-2.5 border-top border-secondary border-opacity-20 fs-9 text-secondary font-monospace">
                                <div>
                                    <span class="badge font-monospace px-2 py-0.5 fs-9 me-2" style="background: rgba(56, 189, 248, 0.12); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.25);">
                                        <i class="fa fa-sort-amount-down me-1"></i> Latest Events First
                                    </span>
                                    <span class="text-white fw-bold">${data.total_events}</span> total events recorded between <span class="text-white">${data.first_seen}</span> and <span class="text-white">${data.last_seen}</span>
                                </div>
                                ${data.ip_address ? `<div><i class="fa fa-network-wired me-1"></i>IP: ${data.ip_address}</div>` : ''}
                            </div>
                        </div>

                        <!-- Vertical Clickstream Timeline -->
                        <div id="visitorJourneyTimelineWrapper" class="position-relative ps-4 py-1" style="border-left: 2px solid rgba(56, 189, 248, 0.3); margin-left: 14px;">
                            <div id="visitorJourneyTimelineList">
                                ${data.timeline.map(renderVisitorJourneyItem).join('')}
                            </div>

                            <!-- Load More Footer Button -->
                            <div id="visitorJourneyPaginationFooter" class="pt-2 pb-3 text-center ${p.has_more ? '' : 'd-none'}">
                                <button id="btnVisitorJourneyLoadMore" class="btn btn-sm btn-outline-info px-4 py-1.5 fs-8 fw-semibold shadow-sm" onclick="window.loadVisitorJourneyPage(${window._currentVisitorJourneyPage + 1}, true)">
                                    <i class="fa fa-history me-1.5"></i> Load Earlier Events (<span id="visitorJourneyShowingCount">${p.to || data.timeline.length}</span> of ${p.total_events || data.total_events})
                                </button>
                            </div>
                        </div>
                    `;
                    if (modalBody) modalBody.innerHTML = html;
                } else {
                    const listEl = document.getElementById('visitorJourneyTimelineList');
                    if (listEl) {
                        listEl.insertAdjacentHTML('beforeend', data.timeline.map(renderVisitorJourneyItem).join(''));
                    }

                    const footerEl = document.getElementById('visitorJourneyPaginationFooter');
                    const btn = document.getElementById('btnVisitorJourneyLoadMore');

                    if (footerEl && btn) {
                        if (p.has_more) {
                            btn.disabled = false;
                            btn.innerHTML = `<i class="fa fa-history me-1.5"></i> Load Earlier Events (<span id="visitorJourneyShowingCount">${p.to}</span> of ${p.total_events})`;
                            btn.setAttribute('onclick', `window.loadVisitorJourneyPage(${p.next_page}, true)`);
                        } else {
                            footerEl.innerHTML = `
                                <div class="text-secondary fs-9 font-monospace py-2">
                                    <i class="fa fa-check-double text-success me-1"></i> Reached the earliest event (${p.total_events} events loaded).
                                </div>
                            `;
                        }
                    }
                }
            })
            .catch(err => {
                window._isLoadingVisitorJourney = false;
                if (append && loadMoreBtn) {
                    loadMoreBtn.disabled = false;
                    loadMoreBtn.innerHTML = '<i class="fa fa-redo me-1"></i> Retry Loading Earlier Events';
                } else if (!append && modalBody) {
                    modalBody.innerHTML = `
                        <div class="alert alert-danger py-3 px-4 fs-8">
                            <i class="fa fa-exclamation-triangle me-2"></i> Failed to load customer journey: ${err.message}
                        </div>
                    `;
                }
            });
    };

    window.openVisitorJourneyModal = function(visitorId) {
        if (!visitorId) return;

        window._currentVisitorJourneyId = visitorId;
        window._currentVisitorJourneyPage = 1;
        window._currentVisitorJourneyHasMore = false;
        window._isLoadingVisitorJourney = false;

        const modalEl = document.getElementById('visitorJourneyModal');
        const modalSub = document.getElementById('visitorJourneySubTitle');

        if (modalSub) {
            modalSub.innerText = 'Session: ' + visitorId;
        }

        if (window.bootstrap && window.bootstrap.Modal) {
            let m = window.bootstrap.Modal.getInstance(modalEl);
            if (!m) m = new window.bootstrap.Modal(modalEl);
            m.show();
        } else if (window.jQuery && typeof window.jQuery(modalEl).modal === 'function') {
            window.jQuery(modalEl).modal('show');
        }

        window.loadVisitorJourneyPage(1, false);
    };

    // =========================================================================
    //  SQL-DRIVEN INSIGHTS ENGINE (Generic Auto-Renderer for Any Backend SQL) - Temporarily disabled
    // =========================================================================
    {{--
    (function initSqlInsightsEngine() {
        const state = {
            manifest: null,
            results: {},
            charts: {},
            viewModes: {},
            sortState: {},
            searchQueries: {},
            activeCategory: 'all',
            defaultRange: {
                start_date: "{{ $sqlDefaultStartDate ?? '2026-11-01' }}",
                end_date: "{{ $sqlDefaultEndDate ?? now('Asia/Riyadh')->format('Y-m-d') }}"
            }
        };

        const chartPalette = ['#38bdf8', '#10b981', '#f59e0b', '#ef4444', '#a855f7', '#ec4899', '#818cf8', '#14b8a6', '#f97316', '#64748b'];

        function escapeHtml(val) {
            if (val === null || val === undefined) return '';
            return String(val)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function getSqlDateRange() {
            const start = document.getElementById('sqlStartDateInput')?.value || state.defaultRange.start_date;
            const end = document.getElementById('sqlEndDateInput')?.value || state.defaultRange.end_date;
            return { start_date: start, end_date: end };
        }

        function formatValue(val, fmt) {
            if (val === null || val === undefined || val === '') return '<span class="text-secondary">-</span>';
            const num = Number(val);
            if (fmt === 'number' && !Number.isNaN(num)) {
                return num.toLocaleString('en-US');
            }
            if (fmt === 'currency' && !Number.isNaN(num)) {
                return num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' SAR';
            }
            if (fmt === 'percent' && !Number.isNaN(num)) {
                const badgeClass = num >= 70 ? 'top-performer' : (num >= 40 ? 'recovery-flow' : 'high-friction');
                return `<span class="status-pill ${badgeClass} font-monospace">${num.toFixed(1)}%</span>`;
            }
            if (fmt === 'badge') {
                const lower = String(val).toLowerCase();
                let cls = 'active';
                if (['completed', 'shipped', 'processing', 'included (ksa)', 'sa', 'cod'].includes(lower)) {
                    cls = 'top-performer';
                } else if (['failed', 'trash', 'cancelled', 'draft', 'filtered out (non-ksa)', 'us'].includes(lower)) {
                    cls = 'high-friction';
                } else if (['tabby', 'tamara', 'paytabs', 'applepay', 'switched gateway', '(blank)'].includes(lower)) {
                    cls = 'high-converter';
                } else if (['single method', 'on_hold', 'pending'].includes(lower)) {
                    cls = 'recovery-flow';
                }
                return `<span class="status-pill ${cls}">${escapeHtml(val)}</span>`;
            }
            return escapeHtml(val);
        }

        function formatPlainNumber(val, fmt) {
            if (val === null || val === undefined || val === '') return '0';
            const num = Number(val);
            if (Number.isNaN(num)) return String(val);
            if (fmt === 'currency') {
                return num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' SAR';
            }
            if (fmt === 'percent') {
                return num.toFixed(1) + '%';
            }
            return num.toLocaleString('en-US');
        }

        function renderCategoryPills(reports) {
            const container = document.getElementById('sqlInsightsCategories');
            if (!container) return;

            const cats = [];
            reports.forEach(r => {
                const c = r.category || 'custom';
                if (c !== 'overview' && !cats.includes(c)) cats.push(c);
            });

            const labels = {
                orders: 'Orders',
                otp: 'OTP',
                payments: 'Payments & Declines',
                tabby: 'Tabby Audit',
                traffic: 'Geo / Bot Filter',
                custom: 'Custom SQL'
            };

            let html = `<span class="text-secondary fs-9 text-uppercase fw-bold me-1"><i class="fa fa-layer-group me-1"></i> Filter:</span>`;
            html += `<button type="button" class="btn btn-sm btn-outline-secondary cart-filter-btn ${state.activeCategory === 'all' ? 'active' : ''}" data-sql-cat="all">All Reports (${reports.length})</button>`;
            cats.forEach(c => {
                const label = labels[c] || (c.charAt(0).toUpperCase() + c.slice(1));
                html += `<button type="button" class="btn btn-sm btn-outline-secondary cart-filter-btn ${state.activeCategory === c ? 'active' : ''}" data-sql-cat="${escapeHtml(c)}">${escapeHtml(label)}</button>`;
            });

            container.innerHTML = html;
            container.querySelectorAll('[data-sql-cat]').forEach(btn => {
                btn.addEventListener('click', function() {
                    state.activeCategory = this.getAttribute('data-sql-cat') || 'all';
                    container.querySelectorAll('[data-sql-cat]').forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                    applyCategoryFilter();
                });
            });
        }

        function applyCategoryFilter() {
            document.querySelectorAll('#sqlInsightsGrid .sql-report-col').forEach(col => {
                const cat = col.getAttribute('data-category');
                const visible = state.activeCategory === 'all' || cat === 'overview' || cat === state.activeCategory;
                col.classList.toggle('d-none', !visible);
            });
        }

        function buildSkeletonGrid(reports) {
            const grid = document.getElementById('sqlInsightsGrid');
            if (!grid) return;

            grid.innerHTML = reports.map(rep => {
                const isKpi = rep.default_view === 'kpi';
                return `
                    <div class="${escapeHtml(rep.col_class || 'col-12')} sql-report-col" data-report-id="${escapeHtml(rep.id)}" data-category="${escapeHtml(rep.category || 'custom')}">
                        <div class="card analytics-card h-100" id="sql-card-${escapeHtml(rep.id)}">
                            ${isKpi ? `
                                <div class="card-body p-3">
                                    <div class="row g-3">
                                        ${Array(5).fill(0).map(() => `
                                            <div class="col-xl col-md-4 col-sm-6">
                                                <div class="p-3 rounded-3 skeleton-loader" style="min-height: 96px;"></div>
                                            </div>
                                        `).join('')}
                                    </div>
                                </div>
                            ` : `
                                <div class="analytics-card-header d-flex align-items-center justify-content-between">
                                    <span class="analytics-card-title">
                                        <i class="fa ${escapeHtml(rep.icon || 'fa-database')} me-2" style="color: ${escapeHtml(rep.accent || '#38bdf8')};"></i>
                                        ${escapeHtml(rep.title)}
                                    </span>
                                    <span class="badge bg-dark text-info font-monospace fs-9"><i class="fa fa-spinner fa-spin me-1"></i> Running SQL...</span>
                                </div>
                                <div class="card-body p-3">
                                    <div class="skeleton-loader mb-2" style="height: 16px; width: 45%;"></div>
                                    <div class="skeleton-loader" style="height: 220px; width: 100%;"></div>
                                </div>
                            `}
                        </div>
                    </div>
                `;
            }).join('');

            applyCategoryFilter();
        }

        function renderKpiCardReport(rep, data, cardEl) {
            const row = (data.rows && data.rows[0]) ? data.rows[0] : {};
            const kpis = rep.kpi_cards || [];

            cardEl.innerHTML = `
                <div class="analytics-card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div>
                        <span class="analytics-card-title">
                            <i class="fa ${escapeHtml(rep.icon || 'fa-tachometer-alt')} me-2" style="color: ${escapeHtml(rep.accent || '#38bdf8')};"></i>
                            ${escapeHtml(rep.title)}
                        </span>
                        <div class="text-secondary fs-9 mt-0.5">${escapeHtml(rep.subtitle || '')}</div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-dark text-secondary border border-secondary border-opacity-25 font-monospace fs-9">
                            ${escapeHtml(data.date_range?.start_date || '')} &rarr; ${escapeHtml(data.date_range?.end_date || '')}
                        </span>
                        <span class="badge bg-dark text-info border border-info border-opacity-25 font-monospace fs-9">
                            ${data.execution_ms}ms
                        </span>
                        <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 fs-9" onclick="window.SqlInsightsEngine.toggleSql('${escapeHtml(rep.id)}')" title="Inspect SQL">
                            <i class="fa fa-code"></i> SQL
                        </button>
                    </div>
                </div>
                <div class="card-body p-3">
                    <div class="row g-3">
                        ${kpis.map(k => {
                            const val = row[k.col] ?? 0;
                            const subVal = k.sub_col ? row[k.sub_col] : null;
                            const badgeVal = k.badge_col ? row[k.badge_col] : null;
                            const color = k.color || '#38bdf8';
                            return `
                                <div class="col-xl col-md-4 col-sm-6">
                                    <div class="card analytics-card h-100 p-3 shadow-sm product-stat-card" style="background: linear-gradient(135deg, ${color}18 0%, rgba(15, 23, 42, 0.9) 100%) !important; border-left: 4px solid ${color} !important;">
                                        <div class="d-flex align-items-start justify-content-between gap-2">
                                            <div>
                                                <div class="analytics-stat-title mb-1" style="color: ${color};">${escapeHtml(k.label)}</div>
                                                <div class="h4 mb-1 analytics-stat-value text-white fw-bold">${escapeHtml(formatPlainNumber(val, k.format))}</div>
                                                ${k.sub_col ? `
                                                    <div class="text-secondary fs-9 font-monospace">
                                                        ${escapeHtml(k.sub_label || '')}: <span class="text-light fw-semibold">${escapeHtml(formatPlainNumber(subVal, k.sub_fmt || 'number'))}</span>
                                                    </div>
                                                ` : ''}
                                                ${k.badge_col && badgeVal !== null && badgeVal !== undefined ? `
                                                    <div class="mt-1.5">
                                                        <span class="badge font-monospace fs-9" style="background: ${color}22; color: ${color}; border: 1px solid ${color}55;">
                                                            ${escapeHtml(formatPlainNumber(badgeVal, 'number'))}${escapeHtml(k.badge_sfx || '')}
                                                        </span>
                                                    </div>
                                                ` : ''}
                                            </div>
                                            <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 42px; height: 42px; background: ${color}22; color: ${color}; border: 1px solid ${color}44; flex-shrink: 0;">
                                                <i class="fa ${escapeHtml(k.icon || 'fa-chart-bar')} fa-lg"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            `;
                        }).join('')}
                    </div>
                    <div id="sql-preview-${escapeHtml(rep.id)}" class="d-none mt-3">
                        <pre class="p-3 rounded-2 bg-dark text-info border border-secondary border-opacity-25 fs-9 mb-0" style="max-height: 260px; overflow: auto; white-space: pre-wrap;">${escapeHtml(rep.sql_preview || '')}</pre>
                    </div>
                </div>
            `;
        }

        function renderStandardReport(rep, data, cardEl) {
            const id = rep.id;
            const hasChart = !!(rep.chart && data.rows && data.rows.length > 0);
            const currentView = state.viewModes[id] || (hasChart ? (rep.default_view || 'both') : 'table');
            state.viewModes[id] = currentView;

            const range = getSqlDateRange();
            const exportUrl = `${endpoints['sql-export-base']}/${encodeURIComponent(id)}?start_date=${encodeURIComponent(range.start_date)}&end_date=${encodeURIComponent(range.end_date)}`;

            const showChart = hasChart && (currentView === 'chart' || currentView === 'both');
            const showTable = currentView === 'table' || currentView === 'both' || !hasChart;

            cardEl.innerHTML = `
                <div class="analytics-card-header d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
                    <div>
                        <span class="analytics-card-title">
                            <i class="fa ${escapeHtml(rep.icon || 'fa-database')} me-2" style="color: ${escapeHtml(rep.accent || '#38bdf8')};"></i>
                            ${escapeHtml(rep.title)}
                        </span>
                        ${rep.subtitle ? `<div class="text-secondary fs-9 mt-0.5">${escapeHtml(rep.subtitle)}</div>` : ''}
                    </div>
                    <div class="d-flex align-items-center flex-wrap gap-1.5">
                        <span class="badge bg-dark text-secondary border border-secondary border-opacity-25 font-monospace fs-9">
                            ${data.row_count} rows &bull; ${data.execution_ms}ms
                        </span>
                        ${hasChart ? `
                            <div class="btn-group btn-group-sm" role="group">
                                <button type="button" class="btn btn-outline-secondary py-0 px-2 fs-9 ${currentView === 'both' ? 'active btn-info text-dark fw-bold' : 'text-light'}" onclick="window.SqlInsightsEngine.setViewMode('${escapeHtml(id)}', 'both')">Split</button>
                                <button type="button" class="btn btn-outline-secondary py-0 px-2 fs-9 ${currentView === 'chart' ? 'active btn-info text-dark fw-bold' : 'text-light'}" onclick="window.SqlInsightsEngine.setViewMode('${escapeHtml(id)}', 'chart')">Chart</button>
                                <button type="button" class="btn btn-outline-secondary py-0 px-2 fs-9 ${currentView === 'table' ? 'active btn-info text-dark fw-bold' : 'text-light'}" onclick="window.SqlInsightsEngine.setViewMode('${escapeHtml(id)}', 'table')">Table</button>
                            </div>
                        ` : ''}
                        <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 fs-9" onclick="window.SqlInsightsEngine.toggleSql('${escapeHtml(id)}')" title="Inspect SQL Query">
                            <i class="fa fa-code"></i>
                        </button>
                        <a href="${exportUrl}" class="btn btn-sm btn-outline-info py-0 px-2 fs-9" title="Export CSV">
                            <i class="fa fa-download"></i>
                        </a>
                        <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 fs-9" onclick="window.SqlInsightsEngine.runReport('${escapeHtml(id)}')" title="Re-run SQL">
                            <i class="fa fa-sync-alt"></i>
                        </button>
                    </div>
                </div>
                <div class="card-body p-3">
                    <div id="sql-preview-${escapeHtml(id)}" class="d-none mb-3">
                        <pre class="p-3 rounded-2 bg-dark text-info border border-secondary border-opacity-25 fs-9 mb-0" style="max-height: 220px; overflow: auto; white-space: pre-wrap;">${escapeHtml(rep.sql_preview || '')}</pre>
                    </div>

                    ${data.rows.length === 0 ? `
                        <div class="text-center py-4 text-secondary fs-8">
                            <i class="fa fa-inbox fa-2x mb-2 opacity-50"></i>
                            <div>No records found for <strong>${escapeHtml(range.start_date)}</strong> to <strong>${escapeHtml(range.end_date)}</strong>.</div>
                        </div>
                    ` : `
                        ${showChart ? `
                            <div class="mb-3" style="position: relative; height: ${rep.chart?.horizontal ? Math.max(240, Math.min(420, data.rows.length * 26)) : 250}px; width: 100%;">
                                <canvas id="sql-chart-${escapeHtml(id)}"></canvas>
                            </div>
                        ` : ''}

                        ${showTable ? `
                            ${data.rows.length > 6 ? `
                                <div class="mb-2 d-flex justify-content-end">
                                    <input type="text" class="form-control form-control-sm bg-dark text-light border-secondary fs-9 py-1 px-2" style="max-width: 240px;" placeholder="Filter table rows..." value="${escapeHtml(state.searchQueries[id] || '')}" oninput="window.SqlInsightsEngine.filterTable('${escapeHtml(id)}', this.value)">
                                </div>
                            ` : ''}
                            <div class="table-responsive analytics-scrollable-table" id="sql-table-wrap-${escapeHtml(id)}">
                                ${buildTableHtml(id, data)}
                            </div>
                        ` : ''}
                    `}
                </div>
            `;

            if (showChart) {
                renderChartForReport(rep, data);
            }
        }

        function buildTableHtml(id, data) {
            const cols = data.columns || [];
            let rows = [...(data.rows || [])];

            const q = (state.searchQueries[id] || '').trim().toLowerCase();
            if (q) {
                rows = rows.filter(r => cols.some(c => String(r[c.key] ?? '').toLowerCase().includes(q)));
            }

            const sort = state.sortState[id];
            if (sort && sort.key) {
                rows.sort((a, b) => {
                    const va = a[sort.key];
                    const vb = b[sort.key];
                    const na = Number(va);
                    const nb = Number(vb);
                    let cmp = 0;
                    if (!Number.isNaN(na) && !Number.isNaN(nb) && va !== '' && vb !== '' && va !== null && vb !== null) {
                        cmp = na - nb;
                    } else {
                        cmp = String(va ?? '').localeCompare(String(vb ?? ''));
                    }
                    return sort.dir === 'asc' ? cmp : -cmp;
                });
            }

            return `
                <table class="table table-sm analytics-table align-middle mb-0 fs-8">
                    <thead>
                        <tr>
                            ${cols.map(c => {
                                const isSorted = sort && sort.key === c.key;
                                const arrow = isSorted ? (sort.dir === 'asc' ? ' ▲' : ' ▼') : '';
                                const align = ['number', 'currency', 'percent'].includes(c.format) ? 'text-end' : 'text-start';
                                return `<th class="${align} user-select-none" style="cursor: pointer; white-space: nowrap;" onclick="window.SqlInsightsEngine.sortTable('${escapeHtml(id)}', '${escapeHtml(c.key)}')">${escapeHtml(c.label)}${arrow}</th>`;
                            }).join('')}
                        </tr>
                    </thead>
                    <tbody>
                        ${rows.length === 0 ? `
                            <tr><td colspan="${cols.length}" class="text-center text-secondary py-3">No matching rows</td></tr>
                        ` : rows.map(row => `
                            <tr>
                                ${cols.map(c => {
                                    const align = ['number', 'currency', 'percent'].includes(c.format) ? 'text-end font-monospace' : 'text-start';
                                    const colorCls = c.color ? `text-${c.color} fw-semibold` : '';
                                    return `<td class="${align} ${colorCls}" style="white-space: nowrap;">${formatValue(row[c.key], c.format)}</td>`;
                                }).join('')}
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            `;
        }

        function renderChartForReport(rep, data) {
            const id = rep.id;
            const canvas = document.getElementById('sql-chart-' + id);
            if (!canvas || typeof Chart === 'undefined') return;

            if (state.charts[id]) {
                state.charts[id].destroy();
                delete state.charts[id];
            }

            const cfg = rep.chart;
            const rows = data.rows || [];
            const labels = rows.map(r => String(r[cfg.label_col] ?? ''));
            const isPie = cfg.type === 'doughnut' || cfg.type === 'pie';

            const datasets = (cfg.datasets || []).map((ds, idx) => {
                const values = rows.map(r => Number(r[ds.col] ?? 0));
                const baseColor = ds.color || chartPalette[idx % chartPalette.length];
                return {
                    label: ds.label || ds.col,
                    data: values,
                    backgroundColor: isPie ? labels.map((_, i) => chartPalette[i % chartPalette.length]) : baseColor + 'cc',
                    borderColor: isPie ? '#0f172a' : baseColor,
                    borderWidth: isPie ? 2 : 1.5,
                    borderRadius: cfg.type === 'bar' ? 4 : 0,
                    tension: 0.3
                };
            });

            state.charts[id] = new Chart(canvas.getContext('2d'), {
                type: cfg.type || 'bar',
                data: { labels, datasets },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    indexAxis: cfg.horizontal ? 'y' : 'x',
                    plugins: {
                        legend: {
                            position: isPie ? 'right' : 'top',
                            labels: { color: '#cbd5e1', boxWidth: 12, font: { size: 11 } }
                        },
                        tooltip: {
                            backgroundColor: 'rgba(15, 23, 42, 0.95)',
                            titleColor: '#f8fafc',
                            bodyColor: '#e2e8f0',
                            borderColor: 'rgba(56, 189, 248, 0.35)',
                            borderWidth: 1
                        }
                    },
                    scales: isPie ? {} : {
                        x: {
                            stacked: !!cfg.stacked,
                            ticks: { color: '#94a3b8', font: { size: 10 } },
                            grid: { color: 'rgba(255, 255, 255, 0.05)' }
                        },
                        y: {
                            stacked: !!cfg.stacked,
                            beginAtZero: true,
                            ticks: { color: '#94a3b8', font: { size: 10 } },
                            grid: { color: 'rgba(255, 255, 255, 0.06)' }
                        }
                    }
                }
            });
        }

        window.SqlInsightsEngine = {
            loadAll: function () {
                const startLoad = (reports) => {
                    renderCategoryPills(reports);
                    buildSkeletonGrid(reports);
                    reports.forEach(rep => this.runReport(rep.id));
                };

                if (state.manifest) {
                    startLoad(state.manifest);
                    return;
                }

                fetch(endpoints['sql-manifest'], { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
                    .then(res => res.json())
                    .then(res => {
                        if (res.status !== 'success' || !Array.isArray(res.reports)) {
                            throw new Error(res.message || 'Invalid SQL manifest');
                        }
                        state.manifest = res.reports;
                        if (res.default_range) {
                            state.defaultRange = res.default_range;
                        }
                        startLoad(state.manifest);
                    })
                    .catch(err => {
                        const grid = document.getElementById('sqlInsightsGrid');
                        if (grid) {
                            grid.innerHTML = `<div class="col-12"><div class="alert alert-danger fs-8">Failed to load SQL Insights manifest: ${escapeHtml(err.message)}</div></div>`;
                        }
                    });
            },

            runReport: function (reportId) {
                const rep = (state.manifest || []).find(r => r.id === reportId);
                const cardEl = document.getElementById('sql-card-' + reportId);
                if (!rep || !cardEl) return;

                const range = getSqlDateRange();
                const url = `${endpoints['sql-run-base']}/${encodeURIComponent(reportId)}?start_date=${encodeURIComponent(range.start_date)}&end_date=${encodeURIComponent(range.end_date)}`;

                fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
                    .then(res => res.json())
                    .then(res => {
                        if (res.status !== 'success' || !res.data) {
                            throw new Error(res.message || 'Query error');
                        }
                        state.results[reportId] = res.data;
                        if (rep.default_view === 'kpi') {
                            renderKpiCardReport(rep, res.data, cardEl);
                        } else {
                            renderStandardReport(rep, res.data, cardEl);
                        }
                    })
                    .catch(err => {
                        cardEl.innerHTML = `
                            <div class="analytics-card-header d-flex align-items-center justify-content-between">
                                <span class="analytics-card-title text-danger"><i class="fa fa-exclamation-triangle me-2"></i>${escapeHtml(rep.title)}</span>
                                <button type="button" class="btn btn-sm btn-outline-light py-0 px-2 fs-9" onclick="window.SqlInsightsEngine.runReport('${escapeHtml(reportId)}')">Retry</button>
                            </div>
                            <div class="card-body p-3 text-danger fs-8">${escapeHtml(err.message)}</div>
                        `;
                    });
            },

            setViewMode: function (reportId, mode) {
                state.viewModes[reportId] = mode;
                const rep = (state.manifest || []).find(r => r.id === reportId);
                const data = state.results[reportId];
                const cardEl = document.getElementById('sql-card-' + reportId);
                if (rep && data && cardEl) {
                    renderStandardReport(rep, data, cardEl);
                }
            },

            toggleSql: function (reportId) {
                const el = document.getElementById('sql-preview-' + reportId);
                if (el) el.classList.toggle('d-none');
            },

            sortTable: function (reportId, colKey) {
                const cur = state.sortState[reportId];
                if (cur && cur.key === colKey) {
                    state.sortState[reportId] = { key: colKey, dir: cur.dir === 'asc' ? 'desc' : 'asc' };
                } else {
                    state.sortState[reportId] = { key: colKey, dir: 'desc' };
                }
                const wrap = document.getElementById('sql-table-wrap-' + reportId);
                if (wrap && state.results[reportId]) {
                    wrap.innerHTML = buildTableHtml(reportId, state.results[reportId]);
                }
            },

            filterTable: function (reportId, query) {
                state.searchQueries[reportId] = query;
                const wrap = document.getElementById('sql-table-wrap-' + reportId);
                if (wrap && state.results[reportId]) {
                    wrap.innerHTML = buildTableHtml(reportId, state.results[reportId]);
                }
            }
        };

        // Bind SQL Insights controls
        document.getElementById('btnSqlRunAll')?.addEventListener('click', () => window.SqlInsightsEngine.loadAll());

        document.querySelectorAll('.sql-preset-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                const preset = this.getAttribute('data-preset');
                const startInput = document.getElementById('sqlStartDateInput');
                const endInput = document.getElementById('sqlEndDateInput');
                if (!startInput || !endInput) return;

                const todayStr = state.defaultRange.end_date;
                const todayObj = new Date(todayStr + 'T00:00:00');

                if (preset === 'nov1') {
                    startInput.value = state.defaultRange.start_date;
                    endInput.value = todayStr;
                } else if (preset === '7d') {
                    const d = new Date(todayObj);
                    d.setDate(d.getDate() - 7);
                    startInput.value = d.toISOString().slice(0, 10);
                    endInput.value = todayStr;
                } else if (preset === '30d') {
                    const d = new Date(todayObj);
                    d.setDate(d.getDate() - 30);
                    startInput.value = d.toISOString().slice(0, 10);
                    endInput.value = todayStr;
                } else if (preset === 'sync') {
                    startInput.value = document.getElementById('startDateInput')?.value || state.defaultRange.start_date;
                    endInput.value = document.getElementById('endDateInput')?.value || todayStr;
                }

                window.SqlInsightsEngine.loadAll();
            });
        });
    })();
    --}}

    // =========================================================================
    //  UNIT 8 RENDERER: Customer Retention, Repeat Buyers & Universal Search
    // =========================================================================
    let retentionTrendChartInstance = null;

    const retentionState = {
        scope: 'lifetime', // Defaults to lifetime
        minOrders: 2,
        activityFilter: 'all', // 'all' | 'active' | 'inactive'
        paymentFilter: 'all',  // 'all' | 'cod' | 'tabby' | 'tamara' | 'card'
        sortBy: 'ltv_spend',   // 'ltv_spend' | 'lifetime_orders' | 'aov' | 'last_order_date'
        tableFilter: '',
        showDefinitions: true,
        filterMenuOpen: false,
        lastPayload: null,
        searchQuery: '',
        searchResults: null,
        searchLoading: false,
        searchTimer: null,
        modalOrdersCache: null,
        modalFilter: 'all' // 'all' | 'valid' | 'cancelled_returned' | 'failed'
    };

    // Close custom filter dropdown when clicking outside
    document.addEventListener('click', function (e) {
        if (!retentionState.filterMenuOpen) return;
        const wrap = document.getElementById('retFilterDropdownWrap');
        if (wrap && !wrap.contains(e.target)) {
            retentionState.filterMenuOpen = false;
            const menu = document.getElementById('retFilterDropdownMenu');
            if (menu) menu.classList.remove('show');
        }
    });

    function escHtml(val) {
        if (val === null || val === undefined) return '';
        return String(val)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function shortPaymentLabel(label) {
        const s = String(label || '').toLowerCase();
        if (s.includes('cod') || s.includes('cash')) return 'COD';
        if (s.includes('tabby')) return 'Tabby';
        if (s.includes('tamara')) return 'Tamara';
        if (s.includes('payfort')) return 'PayFort';
        if (s.includes('paytabs')) return 'PayTabs';
        if (s.includes('apple')) return 'Apple Pay';
        if (s.includes('stc')) return 'STC Pay';
        if (s.includes('card')) return 'Card';
        return label || '-';
    }

    function resolveOrderStatusBadgeClass(orderStatus, category) {
        const os = String(orderStatus || '').toLowerCase();
        if (os === 'completed' || os === 'delivered') return 'ret-badge-completed';
        if (os === 'processing' || os === 'shipped' || os === 'delivering') return 'ret-badge-processing';
        if (os === 'cancelled') return 'ret-badge-cancelled';
        if (os === 'returned') return 'ret-badge-returned';
        if (category === 'valid') return 'ret-badge-completed';
        return 'ret-badge-failed';
    }

    function resolvePaymentStatusBadgeClass(paymentStatus) {
        const ps = String(paymentStatus || '').toLowerCase();
        if (ps === 'completed' || ps === 'paid') return 'ret-badge-completed';
        if (ps === 'pending') return 'ret-badge-cancelled';
        if (ps === 'failed' || ps === 'refunded') return 'ret-badge-failed';
        return 'ret-badge-neutral';
    }

    function resolveTierBadgeHtml(tier, validOrders) {
        const t = String(tier || '');
        if (t.includes('VIP') || validOrders >= 5) {
            return `<span class="ret-badge ret-badge-completed">${escHtml(t || 'VIP (5+)')}</span>`;
        }
        if (t.includes('Inactive')) {
            return `<span class="ret-badge ret-badge-cancelled">${escHtml(t)}</span>`;
        }
        if (t.includes('Loyal') || validOrders >= 3) {
            return `<span class="ret-badge ret-badge-processing">${escHtml(t || 'Loyal (3-4)')}</span>`;
        }
        return `<span class="ret-badge ret-badge-neutral">${escHtml(t || 'Repeat (2)')}</span>`;
    }

    function getActiveFilterCount() {
        let count = 0;
        if (retentionState.minOrders !== 2) count++;
        if (retentionState.activityFilter !== 'all') count++;
        if (retentionState.paymentFilter !== 'all') count++;
        if (retentionState.sortBy !== 'ltv_spend') count++;
        return count;
    }

    window.buildCustomerRetentionUrl = function () {
        const params = getDateParams();
        params.set('scope', retentionState.scope);
        params.set('min_orders', String(retentionState.minOrders));
        return endpoints['customer-retention'] + '?' + params.toString();
    };

    function renderUniversalSearchResultsHtml() {
        const box = document.getElementById('universalCustomerSearchResults');
        if (!box) return;

        if (retentionState.searchLoading) {
            box.innerHTML = `
                <div class="text-center py-3 text-secondary fs-8">
                    <i class="fa fa-spinner fa-spin text-info me-1.5"></i> Searching customers & orders...
                </div>
            `;
            return;
        }

        if (retentionState.searchResults === null) {
            box.innerHTML = '';
            return;
        }

        const list = retentionState.searchResults || [];
        if (list.length === 0) {
            box.innerHTML = `
                <div class="p-3 mt-2 rounded border border-secondary border-opacity-25 text-center text-secondary fs-8" style="background: rgba(15, 23, 42, 0.55);">
                    No customer matched "<strong class="text-light">${escHtml(retentionState.searchQuery)}</strong>". Search by phone digits (e.g. 5XXXXXXXX), name, email, or order code.
                </div>
            `;
            return;
        }

        box.innerHTML = `
            <div class="mt-3 rounded border border-secondary border-opacity-25 overflow-hidden" style="background: rgba(15, 23, 42, 0.65);">
                <div class="d-flex align-items-center justify-content-between px-3 py-2 border-bottom border-secondary border-opacity-25">
                    <span class="fs-8 fw-semibold text-light">
                        ${list.length} matching customer${list.length === 1 ? '' : 's'}
                    </span>
                    <button type="button" class="btn btn-sm btn-link text-secondary text-decoration-none py-0 fs-9" onclick="window.RetentionEngine.clearUniversalSearch()">
                        Clear
                    </button>
                </div>
                <div class="analytics-scrollable-table ret-table-scroll" style="max-height: 280px;">
                    <table class="table analytics-table ret-compact-table table-hover align-middle mb-0 fs-8">
                        <thead>
                            <tr class="text-secondary fs-9 text-uppercase">
                                <th class="ps-3">Customer</th>
                                <th class="text-center">Valid Orders</th>
                                <th class="text-end">Total Spend (LTV)</th>
                                <th class="text-end">Avg. Order (AOV)</th>
                                <th>Latest Order</th>
                                <th class="text-end pe-3">History</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${list.map(c => {
                                const badgeHtml = c.valid_orders >= 2
                                    ? `<span class="ret-badge ret-badge-completed ms-1">${c.valid_orders}x Repeat</span>`
                                    : (c.valid_orders === 1
                                        ? `<span class="ret-badge ret-badge-neutral ms-1">1 Order</span>`
                                        : `<span class="ret-badge ret-badge-failed ms-1">0 Valid</span>`);

                                const extraFlags = [];
                                if (c.cancelled_orders > 0) extraFlags.push(`${c.cancelled_orders} cancelled`);
                                if (c.returned_orders > 0) extraFlags.push(`${c.returned_orders} returned`);
                                if (c.failed_orders > 0) extraFlags.push(`${c.failed_orders} unpaid`);

                                return `
                                    <tr>
                                        <td class="ps-3">
                                            <div class="fw-semibold text-white d-flex align-items-center flex-wrap gap-1">
                                                <span>${escHtml(c.name)}</span> ${badgeHtml}
                                            </div>
                                            <div class="text-secondary fs-9 font-monospace">
                                                ${escHtml(c.phone)} · ${escHtml(c.city)}
                                                ${c.email && c.email !== '-' ? ' · ' + escHtml(c.email) : ''}
                                            </div>
                                        </td>
                                        <td class="text-center text-nowrap">
                                            <span class="fw-bold text-white font-monospace">${c.valid_orders}</span>
                                            ${extraFlags.length > 0 ? `<div class="text-secondary fs-9">${escHtml(extraFlags.join(', '))}</div>` : ''}
                                        </td>
                                        <td class="text-end font-monospace fw-bold text-white text-nowrap">${escHtml(c.ltv_spend_formatted)}</td>
                                        <td class="text-end font-monospace text-light text-nowrap">${escHtml(c.aov_formatted)}</td>
                                        <td class="text-nowrap">
                                            <div class="text-light fs-8 font-monospace">${escHtml(c.last_order_date)}</div>
                                            ${c.last_order_code ? `<div class="text-secondary fs-9 font-monospace">${escHtml(c.last_order_code)}</div>` : ''}
                                        </td>
                                        <td class="text-end pe-3 text-nowrap">
                                            <button type="button" class="ret-filter-pill" onclick="window.openCustomerOrdersModal('${escHtml(c.customer_key)}')">
                                                Orders (${c.total_records})
                                            </button>
                                        </td>
                                    </tr>
                                `;
                            }).join('')}
                        </tbody>
                    </table>
                </div>
            </div>
        `;
    }

    function getFilteredRepeatRows() {
        const d = retentionState.lastPayload;
        if (!d) return [];
        let rows = (d.top_customers || []).slice();

        // Activity filter
        if (retentionState.activityFilter === 'active') {
            rows = rows.filter(r => r.days_since_last === null || r.days_since_last <= 120);
        } else if (retentionState.activityFilter === 'inactive') {
            rows = rows.filter(r => r.days_since_last !== null && r.days_since_last > 120);
        }

        // Payment gateway filter
        if (retentionState.paymentFilter !== 'all') {
            rows = rows.filter(r => {
                const p = String(r.preferred_payment || '').toLowerCase();
                if (retentionState.paymentFilter === 'cod') return p.includes('cod') || p.includes('cash');
                if (retentionState.paymentFilter === 'tabby') return p.includes('tabby');
                if (retentionState.paymentFilter === 'tamara') return p.includes('tamara');
                if (retentionState.paymentFilter === 'card') return p.includes('card') || p.includes('payfort') || p.includes('paytabs') || p.includes('apple');
                return true;
            });
        }

        // Text filter
        const q = (retentionState.tableFilter || '').trim().toLowerCase();
        if (q !== '') {
            rows = rows.filter(r =>
                (r.name && r.name.toLowerCase().includes(q)) ||
                (r.phone && r.phone.toLowerCase().includes(q)) ||
                (r.email && r.email.toLowerCase().includes(q)) ||
                (r.city && r.city.toLowerCase().includes(q)) ||
                (r.preferred_payment && r.preferred_payment.toLowerCase().includes(q))
            );
        }

        // Sorting
        rows.sort((a, b) => {
            if (retentionState.sortBy === 'lifetime_orders') {
                return (b.lifetime_orders - a.lifetime_orders) || (b.ltv_spend - a.ltv_spend);
            }
            if (retentionState.sortBy === 'aov') {
                return (b.aov - a.aov) || (b.ltv_spend - a.ltv_spend);
            }
            if (retentionState.sortBy === 'last_order_date') {
                return String(b.last_order_date).localeCompare(String(a.last_order_date));
            }
            return (b.ltv_spend - a.ltv_spend) || (b.lifetime_orders - a.lifetime_orders);
        });

        return rows;
    }

    function renderRepeatLeaderboardRowsHtml() {
        const d = retentionState.lastPayload;
        if (!d) return '';
        const isPeriod = d.scope === 'period';
        const rows = getFilteredRepeatRows();

        const countBadge = document.getElementById('retVisibleRowsBadge');
        if (countBadge) {
            countBadge.innerText = `${rows.length} shown`;
        }

        if (rows.length === 0) {
            return `
                <tr>
                    <td colspan="7" class="text-center py-4 text-secondary fs-8">
                        No repeat customers matched the active filters.
                    </td>
                </tr>
            `;
        }

        return rows.map((r, i) => {
            const notes = [];
            if (r.cancelled_orders > 0) notes.push(`${r.cancelled_orders} canc.`);
            if (r.returned_orders > 0) notes.push(`${r.returned_orders} ret.`);
            const shortPay = shortPaymentLabel(r.preferred_payment);

            return `
                <tr>
                    <td class="ps-3 font-monospace text-secondary fs-8" style="width: 44px;">${i + 1}</td>
                    <td>
                        <div class="d-flex align-items-center flex-wrap gap-1.5">
                            <span class="fw-semibold text-white">${escHtml(r.name)}</span>
                            ${resolveTierBadgeHtml(r.tier, r.lifetime_orders)}
                        </div>
                        <div class="text-secondary fs-9 font-monospace mt-0.5" title="${escHtml(r.email !== '-' ? r.email : '')}">
                            ${escHtml(r.phone)} · ${escHtml(r.city)}
                        </div>
                    </td>
                    <td class="text-center text-nowrap">
                        <div class="fw-bold text-white font-monospace fs-8">${r.lifetime_orders}</div>
                        ${isPeriod
                            ? `<div class="text-info fs-9 font-monospace">${r.period_orders} in range</div>`
                            : (notes.length > 0 ? `<div class="text-secondary fs-9">${escHtml(notes.join(', '))}</div>` : '')}
                    </td>
                    <td class="text-end font-monospace text-nowrap">
                        <div class="fw-bold text-success fs-8">${escHtml(r.ltv_spend_formatted)}</div>
                        ${isPeriod ? `<div class="text-secondary fs-9">${escHtml(r.period_spend_formatted)} range</div>` : ''}
                    </td>
                    <td class="text-end font-monospace text-light text-nowrap fs-8">
                        ${escHtml(r.aov_formatted)}
                    </td>
                    <td class="text-nowrap">
                        <div class="d-flex align-items-center gap-1.5">
                            <span class="ret-badge ret-badge-neutral" title="${escHtml(r.preferred_payment)}">${escHtml(shortPay)}</span>
                            <span class="text-light font-monospace fs-8">${escHtml(r.last_order_date)}</span>
                        </div>
                        <div class="text-secondary fs-9 mt-0.5">
                            ${r.avg_cycle_days !== null ? `~${r.avg_cycle_days}d cycle` : ''}
                            ${r.days_since_last !== null ? ` · ${r.days_since_last === 0 ? 'Today' : r.days_since_last + 'd ago'}` : ''}
                        </div>
                    </td>
                    <td class="text-end pe-3 text-nowrap">
                        <button type="button" class="ret-filter-pill" onclick="window.openCustomerOrdersModal('${escHtml(r.customer_key)}')">
                            Orders
                        </button>
                    </td>
                </tr>
            `;
        }).join('');
    }

    function syncFilterDropdownUi() {
        const count = getActiveFilterCount();
        const badge = document.getElementById('retActiveFilterCount');
        if (badge) {
            badge.style.display = count > 0 ? 'inline-block' : 'none';
            badge.innerText = String(count);
        }
        document.querySelectorAll('[data-ret-filter-group]').forEach(btn => {
            const grp = btn.getAttribute('data-ret-filter-group');
            const val = btn.getAttribute('data-ret-val');
            let isAct = false;
            if (grp === 'minOrders') isAct = String(retentionState.minOrders) === val;
            if (grp === 'activity') isAct = retentionState.activityFilter === val;
            if (grp === 'payment') isAct = retentionState.paymentFilter === val;
            if (grp === 'sort') isAct = retentionState.sortBy === val;
            btn.classList.toggle('active', isAct);
        });
    }

    window.RetentionEngine = {
        setScope: function (newScope) {
            if (retentionState.scope === newScope) return;
            retentionState.scope = newScope;
            retentionState.filterMenuOpen = false;
            window.AnalyticsEngine.fetchUnit('customer-retention');
        },
        toggleDefinitions: function () {
            retentionState.showDefinitions = !retentionState.showDefinitions;
            const panel = document.getElementById('retDefinitionsPanel');
            const btnTxt = document.getElementById('retDefinitionsBtnLabel');
            if (panel) panel.style.display = retentionState.showDefinitions ? 'block' : 'none';
            if (btnTxt) btnTxt.innerText = retentionState.showDefinitions ? 'Hide Definitions' : 'Definitions';
        },
        toggleFilterDropdown: function (ev) {
            if (ev) ev.stopPropagation();
            retentionState.filterMenuOpen = !retentionState.filterMenuOpen;
            const menu = document.getElementById('retFilterDropdownMenu');
            if (menu) menu.classList.toggle('show', retentionState.filterMenuOpen);
        },
        setMinOrders: function (minOrd) {
            if (retentionState.minOrders === minOrd) return;
            retentionState.minOrders = minOrd;
            retentionState.filterMenuOpen = false;
            window.AnalyticsEngine.fetchUnit('customer-retention');
        },
        setActivityFilter: function (val) {
            retentionState.activityFilter = val;
            syncFilterDropdownUi();
            const tbody = document.getElementById('repeatCustomersTbody');
            if (tbody) tbody.innerHTML = renderRepeatLeaderboardRowsHtml();
        },
        setPaymentFilter: function (val) {
            retentionState.paymentFilter = val;
            syncFilterDropdownUi();
            const tbody = document.getElementById('repeatCustomersTbody');
            if (tbody) tbody.innerHTML = renderRepeatLeaderboardRowsHtml();
        },
        setSort: function (sortKey) {
            retentionState.sortBy = sortKey;
            syncFilterDropdownUi();
            const tbody = document.getElementById('repeatCustomersTbody');
            if (tbody) tbody.innerHTML = renderRepeatLeaderboardRowsHtml();
        },
        resetFilters: function () {
            const needRefetch = retentionState.minOrders !== 2;
            retentionState.minOrders = 2;
            retentionState.activityFilter = 'all';
            retentionState.paymentFilter = 'all';
            retentionState.sortBy = 'ltv_spend';
            retentionState.tableFilter = '';
            const searchInp = document.getElementById('retLeaderboardSearchInput');
            if (searchInp) searchInp.value = '';
            if (needRefetch) {
                retentionState.filterMenuOpen = false;
                window.AnalyticsEngine.fetchUnit('customer-retention');
            } else {
                syncFilterDropdownUi();
                const tbody = document.getElementById('repeatCustomersTbody');
                if (tbody) tbody.innerHTML = renderRepeatLeaderboardRowsHtml();
            }
        },
        filterLeaderboard: function (val) {
            retentionState.tableFilter = val || '';
            const tbody = document.getElementById('repeatCustomersTbody');
            if (tbody) tbody.innerHTML = renderRepeatLeaderboardRowsHtml();
        },
        onUniversalSearchInput: function (val) {
            retentionState.searchQuery = val || '';
            clearTimeout(retentionState.searchTimer);
            if (retentionState.searchQuery.trim().length < 2) {
                retentionState.searchResults = null;
                retentionState.searchLoading = false;
                renderUniversalSearchResultsHtml();
                return;
            }
            retentionState.searchTimer = setTimeout(() => {
                this.runUniversalSearch();
            }, 320);
        },
        runUniversalSearch: function () {
            const input = document.getElementById('universalCustomerSearchInput');
            const q = (input ? input.value : retentionState.searchQuery).trim();
            retentionState.searchQuery = q;
            if (q.length < 2) {
                retentionState.searchResults = null;
                renderUniversalSearchResultsHtml();
                return;
            }

            retentionState.searchLoading = true;
            renderUniversalSearchResultsHtml();

            const url = endpoints['customer-search'] + '?q=' + encodeURIComponent(q);
            fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(r => r.json())
            .then(res => {
                retentionState.searchLoading = false;
                retentionState.searchResults = (res && res.status === 'success') ? (res.results || []) : [];
                renderUniversalSearchResultsHtml();
            })
            .catch(() => {
                retentionState.searchLoading = false;
                retentionState.searchResults = [];
                renderUniversalSearchResultsHtml();
            });
        },
        clearUniversalSearch: function () {
            retentionState.searchQuery = '';
            retentionState.searchResults = null;
            retentionState.searchLoading = false;
            const input = document.getElementById('universalCustomerSearchInput');
            if (input) input.value = '';
            renderUniversalSearchResultsHtml();
        },
        exportCsv: function () {
            const startDate = document.getElementById('startDateInput')?.value || '';
            const endDate = document.getElementById('endDateInput')?.value || '';
            const exportUrl = new URL('{{ route("analytics.export") }}', window.location.origin);
            exportUrl.searchParams.set('type', 'customer_retention');
            exportUrl.searchParams.set('scope', retentionState.scope);
            exportUrl.searchParams.set('min_orders', String(retentionState.minOrders));
            if (startDate) exportUrl.searchParams.set('start_date', startDate);
            if (endDate) exportUrl.searchParams.set('end_date', endDate);
            window.location.href = exportUrl.toString();
        },
        setModalFilter: function (filterKey) {
            retentionState.modalFilter = filterKey;
            renderCustomerOrdersModalContent();
        }
    };

    function renderCustomerOrdersModalContent() {
        const res = retentionState.modalOrdersCache;
        const bodyEl = document.getElementById('customerOrdersModalBody');
        if (!res || !bodyEl) return;

        const c = res.customer || {};
        const s = res.summary || {};
        const allOrders = res.orders || [];

        let filtered = allOrders;
        if (retentionState.modalFilter === 'valid') {
            filtered = allOrders.filter(o => o.category === 'valid');
        } else if (retentionState.modalFilter === 'cancelled_returned') {
            filtered = allOrders.filter(o => o.category === 'cancelled' || o.category === 'returned');
        } else if (retentionState.modalFilter === 'failed') {
            filtered = allOrders.filter(o => o.category === 'failed');
        }

        bodyEl.innerHTML = `
            <!-- Consistent 4-Box Customer Summary -->
            <div class="row g-3 mb-3">
                <div class="col-md-3 col-6">
                    <div class="ret-modal-stat">
                        <div class="text-secondary fs-9 text-uppercase fw-semibold">Total Spend (LTV)</div>
                        <div class="fs-5 fw-bold text-white font-monospace my-1">${escHtml(s.ltv_spend_formatted)}</div>
                        <div class="text-secondary fs-9">Cumulative valid spend</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="ret-modal-stat">
                        <div class="text-secondary fs-9 text-uppercase fw-semibold">Avg. Order Value (AOV)</div>
                        <div class="fs-5 fw-bold text-white font-monospace my-1">${escHtml(s.aov_formatted)}</div>
                        <div class="text-secondary fs-9">Gateway: ${escHtml(shortPaymentLabel(s.preferred_payment))}</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="ret-modal-stat">
                        <div class="text-secondary fs-9 text-uppercase fw-semibold">Valid Orders</div>
                        <div class="fs-5 fw-bold text-white font-monospace my-1">${s.valid_orders}</div>
                        <div class="text-secondary fs-9">
                            ${s.avg_cycle_days !== null ? `~${s.avg_cycle_days}d avg. cycle` : `${escHtml(s.first_order_date)}`}
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="ret-modal-stat">
                        <div class="text-secondary fs-9 text-uppercase fw-semibold">Non-Revenue Records</div>
                        <div class="d-flex flex-wrap gap-1 my-1">
                            <span class="ret-badge ret-badge-cancelled">${s.cancelled_orders} Cancelled</span>
                            <span class="ret-badge ret-badge-returned">${s.returned_orders} Returned</span>
                            <span class="ret-badge ret-badge-failed">${s.failed_attempts} Unpaid</span>
                        </div>
                        <div class="text-secondary fs-9">City: ${escHtml(c.city)}</div>
                    </div>
                </div>
            </div>

            <!-- Modal Record Filter Pills -->
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-2 border-bottom border-secondary border-opacity-25">
                <div class="d-flex flex-wrap gap-1.5">
                    <button type="button" class="ret-filter-pill ${retentionState.modalFilter === 'all' ? 'active' : ''}" onclick="window.RetentionEngine.setModalFilter('all')">
                        All (${s.total_records})
                    </button>
                    <button type="button" class="ret-filter-pill ${retentionState.modalFilter === 'valid' ? 'active' : ''}" onclick="window.RetentionEngine.setModalFilter('valid')">
                        Valid Orders (${s.valid_orders})
                    </button>
                    <button type="button" class="ret-filter-pill ${retentionState.modalFilter === 'cancelled_returned' ? 'active' : ''}" onclick="window.RetentionEngine.setModalFilter('cancelled_returned')">
                        Cancelled / Returned (${(s.cancelled_orders || 0) + (s.returned_orders || 0)})
                    </button>
                    <button type="button" class="ret-filter-pill ${retentionState.modalFilter === 'failed' ? 'active' : ''}" onclick="window.RetentionEngine.setModalFilter('failed')">
                        Unpaid / Failed (${s.failed_attempts})
                    </button>
                </div>
                <div class="text-secondary fs-9 font-monospace">
                    ${escHtml(c.phone)}${c.email && c.email !== '-' ? ` · ${escHtml(c.email)}` : ''}
                </div>
            </div>

            <!-- Scrollable Past Orders Table -->
            ${filtered.length === 0 ? `
                <div class="text-center py-4 text-secondary fs-8">No orders in this category.</div>
            ` : `
                <div class="analytics-scrollable-table ret-table-scroll" style="max-height: 420px;">
                    <table class="table analytics-table ret-compact-table table-hover align-middle mb-0 fs-8">
                        <thead>
                            <tr class="text-secondary fs-9 text-uppercase">
                                <th>Order Code</th>
                                <th>Date (KSA)</th>
                                <th>Products Purchased</th>
                                <th>Shipping / City</th>
                                <th>Payment</th>
                                <th>Order Status</th>
                                <th class="text-end">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${filtered.map(ord => {
                                const orderBadgeCls = resolveOrderStatusBadgeClass(ord.order_status, ord.category);
                                const payBadgeCls = resolvePaymentStatusBadgeClass(ord.payment_status);

                                const itemsHtml = (ord.items && ord.items.length > 0)
                                    ? ord.items.map(it => `
                                        <div class="text-light fs-8 mb-0.5">
                                            <span class="text-info font-monospace fw-semibold">${it.qty}x</span>
                                            ${escHtml(it.name)}
                                            ${it.is_gift ? '<span class="ret-badge ret-badge-cancelled ms-1">Gift</span>' : ''}
                                            <span class="text-secondary fs-9 font-monospace">(${escHtml(it.price_formatted)})</span>
                                        </div>
                                    `).join('')
                                    : '<span class="text-secondary fs-9">No line items recorded</span>';

                                return `
                                    <tr>
                                        <td class="font-monospace fw-bold text-nowrap">
                                            <a href="${escHtml(ord.admin_url)}" target="_blank" class="text-info text-decoration-none">
                                                ${escHtml(ord.code)} <i class="fa fa-external-link-alt ms-1 fs-9 opacity-75"></i>
                                            </a>
                                            ${ord.coupon_code ? `<div class="mt-1"><span class="ret-badge ret-badge-cancelled">${escHtml(ord.coupon_code)}</span></div>` : ''}
                                        </td>
                                        <td class="text-nowrap">
                                            <div class="text-light font-monospace fs-8">${escHtml(ord.date_formatted)}</div>
                                            <div class="text-secondary fs-9">${escHtml(ord.date_human)}</div>
                                        </td>
                                        <td style="min-width: 220px;">${itemsHtml}</td>
                                        <td>
                                            <div class="text-light fs-8">${escHtml(ord.city)}</div>
                                            <div class="text-secondary fs-9 text-truncate" style="max-width: 165px;" title="${escHtml(ord.shipping_address)}">${escHtml(ord.shipping_address)}</div>
                                        </td>
                                        <td class="text-nowrap">
                                            <div class="text-light fs-8" title="${escHtml(ord.payment_channel)}">${escHtml(shortPaymentLabel(ord.payment_channel))}</div>
                                            <span class="ret-badge ${payBadgeCls} mt-0.5">
                                                ${escHtml(ord.payment_status)}
                                            </span>
                                        </td>
                                        <td class="text-nowrap">
                                            <span class="ret-badge ${orderBadgeCls} text-uppercase">
                                                ${escHtml(ord.order_status)}
                                            </span>
                                        </td>
                                        <td class="text-end font-monospace fw-bold text-nowrap ${ord.is_valid_revenue ? 'text-success' : 'text-secondary text-decoration-line-through'}">
                                            ${escHtml(ord.amount_formatted)}
                                        </td>
                                    </tr>
                                `;
                            }).join('')}
                        </tbody>
                    </table>
                </div>
            `}
        `;
    }

    window.openCustomerOrdersModal = function (customerKey) {
        const modalEl = document.getElementById('customerOrdersModal');
        const titleEl = document.getElementById('customerOrdersModalLabel');
        const subEl = document.getElementById('customerOrdersSubTitle');
        const bodyEl = document.getElementById('customerOrdersModalBody');
        if (!modalEl || !bodyEl) return;

        retentionState.modalFilter = 'all';
        retentionState.modalOrdersCache = null;

        if (titleEl) titleEl.innerText = 'Customer Order History';
        if (subEl) subEl.innerText = 'Loading order and payment records...';
        bodyEl.innerHTML = `
            <div class="text-center py-5">
                <i class="fa fa-spinner fa-spin fa-2x text-info"></i>
                <p class="mt-2 text-secondary fs-8">Loading customer profile & past orders...</p>
            </div>
        `;

        if (window.bootstrap && window.bootstrap.Modal) {
            let m = window.bootstrap.Modal.getInstance(modalEl);
            if (!m) m = new window.bootstrap.Modal(modalEl);
            m.show();
        } else if (window.jQuery && typeof window.jQuery(modalEl).modal === 'function') {
            window.jQuery(modalEl).modal('show');
        }

        const url = endpoints['customer-orders-base'] + '/' + encodeURIComponent(customerKey);
        fetch(url, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(r => {
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.json();
        })
        .then(res => {
            if (!res || res.status !== 'success') throw new Error(res?.message || 'Failed');
            retentionState.modalOrdersCache = res;
            const c = res.customer || {};
            if (titleEl) {
                titleEl.innerText = `${c.name || 'Customer'}${c.id ? ' (#' + c.id + ')' : ''}`;
            }
            if (subEl) {
                subEl.innerText = `Phone: ${c.phone || '-'} · City: ${c.city || 'KSA'} · Registered: ${c.registered_at || '-'}`;
            }
            renderCustomerOrdersModalContent();
        })
        .catch(err => {
            bodyEl.innerHTML = `
                <div class="alert alert-danger mb-0 fs-8">
                    Could not load customer orders (${escHtml(err.message)}).
                </div>
            `;
        });
    };

    window.AnalyticsEngine.registerRenderer('customer-retention', function (res, container) {
        if (!res || res.status !== 'success' || !res.data) {
            container.innerHTML = `
                <div class="alert alert-danger mb-0 py-2 fs-8 d-flex align-items-center justify-content-between">
                    <span>Failed to load Customer Retention data.</span>
                    <button class="btn btn-sm btn-outline-light py-0 px-2 fs-9" onclick="window.AnalyticsEngine.fetchUnit('customer-retention')">Retry</button>
                </div>
            `;
            return;
        }

        const d = res.data;
        retentionState.lastPayload = d;
        const k = d.kpis || {};
        const trend = d.trend || {};
        const freq = d.frequency_buckets || [];
        const repPayments = d.repeat_payment_methods || [];
        const isLifetime = d.scope === 'lifetime';
        const activeFilters = getActiveFilterCount();

        container.innerHTML = `
            <!-- 1. Top Control & Customer Lookup Card -->
            <div class="card analytics-card mb-3">
                <div class="card-body p-3">
                    <div class="row g-2 align-items-center">
                        <div class="col-xl-6 col-lg-7">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-dark border-secondary text-secondary"><i class="fa fa-search"></i></span>
                                <input
                                    type="text"
                                    id="universalCustomerSearchInput"
                                    class="form-control bg-dark text-light border-secondary fs-8"
                                    placeholder="Lookup any customer by name, phone (05...), email, ID, or order #..."
                                    value="${escHtml(retentionState.searchQuery)}"
                                    oninput="window.RetentionEngine.onUniversalSearchInput(this.value)"
                                    onkeydown="if(event.key==='Enter'){event.preventDefault(); window.RetentionEngine.runUniversalSearch();}"
                                >
                                <button class="ret-filter-pill px-3" type="button" onclick="window.RetentionEngine.runUniversalSearch()">
                                    Search
                                </button>
                            </div>
                        </div>
                        <div class="col-xl-6 col-lg-5 d-flex flex-wrap align-items-center justify-content-lg-end gap-2">
                            <div class="d-flex align-items-center gap-1">
                                <button type="button" class="ret-filter-pill ${isLifetime ? 'active' : ''}" onclick="window.RetentionEngine.setScope('lifetime')">
                                    Lifetime
                                </button>
                                <button type="button" class="ret-filter-pill ${!isLifetime ? 'active' : ''}" onclick="window.RetentionEngine.setScope('period')">
                                    Date Range (${escHtml(d.date_range?.start || '')} – ${escHtml(d.date_range?.end || '')})
                                </button>
                            </div>
                            <button type="button" class="ret-filter-pill" onclick="window.RetentionEngine.toggleDefinitions()">
                                <i class="fa fa-info-circle me-1"></i><span id="retDefinitionsBtnLabel">${retentionState.showDefinitions ? 'Hide Definitions' : 'Definitions'}</span>
                            </button>
                            <button type="button" class="ret-filter-pill" onclick="window.RetentionEngine.exportCsv()">
                                <i class="fa fa-download me-1"></i>Export CSV
                            </button>
                        </div>
                    </div>
                    <div id="universalCustomerSearchResults"></div>
                </div>
            </div>

            <!-- 2. Clean Entity & Metric Definitions Strip -->
            <div id="retDefinitionsPanel" class="card analytics-card mb-3" style="display: ${retentionState.showDefinitions ? 'block' : 'none'};">
                <div class="card-body p-3">
                    <div class="ret-defs-grid">
                        <div class="ret-def-item">
                            <div class="ret-def-term">Valid Order</div>
                            <p class="ret-def-desc">Fulfilled or paid order (completed, processing, shipped). Excludes cancelled, returned, draft, and unpaid checkout attempts.</p>
                        </div>
                        <div class="ret-def-item">
                            <div class="ret-def-term">Repeat Buyer & Tiers</div>
                            <p class="ret-def-desc">Customer with 2+ valid orders. Tiers: Repeat (2 orders), Loyal (3–4 orders), VIP (5+ orders), Inactive (&gt;120 days since last order).</p>
                        </div>
                        <div class="ret-def-item">
                            <div class="ret-def-term">Total Spend (LTV)</div>
                            <p class="ret-def-desc">Customer Lifetime Value — cumulative SAR spent by a customer across all their valid orders.</p>
                        </div>
                        <div class="ret-def-item">
                            <div class="ret-def-term">Avg. Order Value (AOV)</div>
                            <p class="ret-def-desc">Average spend per single order, calculated as Total Valid Spend &divide; Valid Orders.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. Consistent 4-Box Retention KPIs (Hover for Formulas & Live Calculations) -->
            <div class="row g-3 mb-3">
                <div class="col-xl-3 col-sm-6">
                    <div class="card analytics-card ret-kpi-card h-100 p-3" tabindex="0">
                        <div class="d-flex align-items-start justify-content-between">
                            <div>
                                <div class="analytics-stat-title text-secondary mb-1">Repeat Customer Rate <i class="fa fa-info-circle ms-1 opacity-75"></i></div>
                                <div class="ret-kpi-value font-monospace">${k.repeat_rate_pct || 0}%</div>
                            </div>
                            <div class="ret-kpi-icon"><i class="fa fa-redo"></i></div>
                        </div>
                        <div class="ret-kpi-sub">
                            <strong class="text-light">${k.repeat_buyers_formatted || 0}</strong> of ${k.total_buyers_formatted || 0} buyers placed 2+ orders (${k.repeat_order_share_pct || 0}% of valid orders)
                        </div>
                        <div class="ret-formula-popover">
                            <div class="ret-formula-block">
                                <div class="ret-formula-title">Repeat Customer Rate (${k.repeat_rate_pct || 0}%)</div>
                                <code class="ret-formula-eq">(Repeat Buyers &divide; Total Buyers) &times; 100<br>= (${k.repeat_buyers_formatted || 0} &divide; ${k.total_buyers_formatted || 0}) &times; 100 = ${k.repeat_rate_pct || 0}%</code>
                                <div class="ret-formula-note">Share of paying customers who returned for a 2nd+ valid order.</div>
                            </div>
                            <div class="ret-formula-block">
                                <div class="ret-formula-title">Repeat Order Share (${k.repeat_order_share_pct || 0}%)</div>
                                <code class="ret-formula-eq">Repeat Buyer Orders &divide; All Valid Orders<br>= (${k.repeat_buyer_orders_formatted || 0} &divide; ${k.total_valid_orders_formatted || (k.total_valid_orders || 0).toLocaleString()}) &times; 100 = ${k.repeat_order_share_pct || 0}%</code>
                                <div class="ret-formula-note">Share of all valid orders placed by returning buyers.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-sm-6">
                    <div class="card analytics-card ret-kpi-card h-100 p-3" tabindex="0">
                        <div class="d-flex align-items-start justify-content-between">
                            <div>
                                <div class="analytics-stat-title text-secondary mb-1">Repeat Buyer Revenue <i class="fa fa-info-circle ms-1 opacity-75"></i></div>
                                <div class="ret-kpi-value font-monospace">${escHtml(k.repeat_revenue_formatted || '0.00 SAR')}</div>
                            </div>
                            <div class="ret-kpi-icon"><i class="fa fa-coins"></i></div>
                        </div>
                        <div class="ret-kpi-sub">
                            <strong class="text-light">${k.repeat_revenue_share_pct || 0}%</strong> of store revenue · Repeat AOV: <strong class="text-light">${escHtml(k.repeat_aov_formatted || '0 SAR')}</strong> (1st-time: ${escHtml(k.first_time_aov_formatted || '0 SAR')})
                        </div>
                        <div class="ret-formula-popover">
                            <div class="ret-formula-block">
                                <div class="ret-formula-title">Repeat Revenue Share (${k.repeat_revenue_share_pct || 0}%)</div>
                                <code class="ret-formula-eq">Repeat Revenue &divide; Total Valid Revenue<br>= ${escHtml(k.repeat_revenue_formatted || '0')} &divide; ${escHtml(k.total_revenue_formatted || '0')}</code>
                                <div class="ret-formula-note">Cumulative valid spend from all 2+ order customers.</div>
                            </div>
                            <div class="ret-formula-block">
                                <div class="ret-formula-title">Repeat AOV vs. 1st-Time AOV</div>
                                <code class="ret-formula-eq">Repeat AOV = ${escHtml(k.repeat_revenue_formatted || '0')} &divide; ${k.repeat_buyer_orders_formatted || 0} = ${escHtml(k.repeat_aov_formatted || '0')}<br>1st-Time AOV = ${escHtml(k.one_time_revenue_formatted || '0')} &divide; ${k.one_time_buyer_orders_formatted || 0} = ${escHtml(k.first_time_aov_formatted || '0')}</code>
                                <div class="ret-formula-note">Compares average basket size per order of returning vs. one-time buyers.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-sm-6">
                    <div class="card analytics-card ret-kpi-card h-100 p-3" tabindex="0">
                        <div class="d-flex align-items-start justify-content-between">
                            <div>
                                <div class="analytics-stat-title text-secondary mb-1">Repeat Buyer Avg. LTV <i class="fa fa-info-circle ms-1 opacity-75"></i></div>
                                <div class="ret-kpi-value font-monospace">${escHtml(k.repeat_avg_ltv_formatted || '0.00 SAR')}</div>
                            </div>
                            <div class="ret-kpi-icon"><i class="fa fa-wallet"></i></div>
                        </div>
                        <div class="ret-kpi-sub">
                            Store avg. LTV: <strong class="text-light">${escHtml(k.store_avg_ltv_formatted || '0 SAR')}</strong> · Avg. order cycle: <strong class="text-light">~${k.avg_repurchase_days || 0} days</strong>
                        </div>
                        <div class="ret-formula-popover align-end">
                            <div class="ret-formula-block">
                                <div class="ret-formula-title">Repeat Buyer Avg. LTV (${escHtml(k.repeat_avg_ltv_formatted || '0')})</div>
                                <code class="ret-formula-eq">Repeat Buyer Revenue &divide; Repeat Buyers<br>= ${escHtml(k.repeat_revenue_formatted || '0')} &divide; ${k.repeat_buyers_formatted || 0}</code>
                                <div class="ret-formula-note">Average cumulative lifetime spend of a returning customer.</div>
                            </div>
                            <div class="ret-formula-block">
                                <div class="ret-formula-title">Store Avg. LTV &amp; Order Cycle</div>
                                <code class="ret-formula-eq">Store LTV = ${escHtml(k.total_revenue_formatted || '0')} &divide; ${k.total_buyers_formatted || 0} = ${escHtml(k.store_avg_ltv_formatted || '0')}<br>Cycle = Avg((LastOrder &minus; FirstOrder) &divide; (Orders &minus; 1))</code>
                                <div class="ret-formula-note">Average value across all buyers and average days between repeat purchases (~${k.avg_repurchase_days || 0}d).</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-sm-6">
                    <div class="card analytics-card ret-kpi-card h-100 p-3" tabindex="0">
                        <div class="d-flex align-items-start justify-content-between">
                            <div>
                                <div class="analytics-stat-title text-secondary mb-1">Loyal & VIP Buyers (3+) <i class="fa fa-info-circle ms-1 opacity-75"></i></div>
                                <div class="ret-kpi-value font-monospace">${k.vip_buyers_formatted || 0}</div>
                            </div>
                            <div class="ret-kpi-icon"><i class="fa fa-user-check"></i></div>
                        </div>
                        <div class="ret-kpi-sub">
                            Contribute <strong class="text-light">${k.vip_revenue_share_pct || 0}%</strong> of valid revenue · Highest count: <strong class="text-light">${k.max_orders_single_buyer || 0} orders</strong>
                        </div>
                        <div class="ret-formula-popover align-end">
                            <div class="ret-formula-block">
                                <div class="ret-formula-title">Loyal &amp; VIP Count (${k.vip_buyers_formatted || 0})</div>
                                <code class="ret-formula-eq">Customers with Valid Orders &ge; 3<br>(Loyal: 3–4 orders · VIP: 5+ orders)</code>
                                <div class="ret-formula-note">High-frequency buyers out of ${k.repeat_buyers_formatted || 0} total repeat customers.</div>
                            </div>
                            <div class="ret-formula-block">
                                <div class="ret-formula-title">VIP Revenue Share (${k.vip_revenue_share_pct || 0}%)</div>
                                <code class="ret-formula-eq">3+ Buyer Revenue &divide; Total Valid Revenue<br>= ${escHtml(k.vip_revenue_formatted || '0')} &divide; ${escHtml(k.total_revenue_formatted || '0')}</code>
                                <div class="ret-formula-note">Top single customer has completed ${k.max_orders_single_buyer || 0} valid orders.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4. Charts Row (Consistent Height Cards) -->
            <div class="row g-3 mb-3">
                <div class="col-lg-7">
                    <div class="card analytics-card h-100">
                        <div class="analytics-card-header d-flex align-items-center justify-content-between">
                            <span class="analytics-card-title">First-Time vs. Repeat Orders (${escHtml(trend.granularity || 'monthly')})</span>
                            <span class="ret-badge ret-badge-neutral font-monospace">${(k.total_valid_orders || 0).toLocaleString()} valid orders</span>
                        </div>
                        <div class="card-body p-3">
                            <div style="position: relative; height: 245px; width: 100%;">
                                <canvas id="retentionTrendCanvas"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="card analytics-card h-100">
                        <div class="analytics-card-header d-flex align-items-center justify-content-between">
                            <span class="analytics-card-title">Order Frequency & Payment Channels</span>
                        </div>
                        <div class="card-body p-3 d-flex flex-column justify-content-between">
                            <div>
                                ${freq.map(fb => `
                                    <div class="mb-2.5">
                                        <div class="d-flex justify-content-between align-items-center fs-9 mb-1">
                                            <span class="text-light fw-semibold">${escHtml(fb.label)}</span>
                                            <span class="font-monospace text-secondary">
                                                <strong class="text-white">${fb.buyers.toLocaleString()}</strong> (${fb.buyer_pct}%) · ${fb.revenue_pct}% rev
                                            </span>
                                        </div>
                                        <div class="progress bg-dark" style="height: 5px; border-radius: 3px;">
                                            <div class="progress-bar" style="width: ${Math.max(fb.buyer_pct, 2)}%; background-color: #38bdf8;"></div>
                                        </div>
                                    </div>
                                `).join('')}
                            </div>

                            <div class="mt-3 pt-2.5 border-top border-secondary border-opacity-25">
                                <div class="text-secondary fs-9 text-uppercase fw-semibold mb-2">Repeat Buyer Payment Split</div>
                                <div class="d-flex flex-wrap gap-1.5">
                                    ${repPayments.slice(0, 5).map(pm => `
                                        <span class="ret-badge ret-badge-neutral font-monospace">
                                            ${escHtml(shortPaymentLabel(pm.name))}: ${pm.percentage}% (${pm.count})
                                        </span>
                                    `).join('')}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 5. Top Repeat Customers Table (Button-Press Filter Dropdown + Scrollable Compact Table) -->
            <div class="card analytics-card">
                <div class="analytics-card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="analytics-card-title">Top Repeat Customers</span>
                        <span class="ret-badge ret-badge-neutral font-monospace" id="retVisibleRowsBadge">
                            ${(d.top_customers || []).length} shown
                        </span>
                        <span class="text-secondary fs-9">(${(d.total_matching_repeat_customers || 0).toLocaleString()} total matching)</span>
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        <input
                            type="text"
                            id="retLeaderboardSearchInput"
                            class="form-control form-control-sm bg-dark text-light border-secondary fs-8"
                            style="width: 210px;"
                            placeholder="Filter name, phone, city..."
                            value="${escHtml(retentionState.tableFilter)}"
                            oninput="window.RetentionEngine.filterLeaderboard(this.value)"
                        >

                        <!-- Button-Press Filter & Sort Dropdown -->
                        <div class="ret-filter-dropdown-wrap" id="retFilterDropdownWrap">
                            <button type="button" class="ret-filter-pill d-flex align-items-center gap-1.5 py-1.5 px-2.5" onclick="window.RetentionEngine.toggleFilterDropdown(event)">
                                <i class="fa fa-sliders-h"></i>
                                <span>Filter & Sort</span>
                                <span id="retActiveFilterCount" class="badge rounded-pill" style="display: ${activeFilters > 0 ? 'inline-block' : 'none'}; background: #38bdf8; color: #0f172a; font-size: 0.65rem;">${activeFilters}</span>
                                <i class="fa fa-chevron-down fs-9 opacity-75"></i>
                            </button>

                            <div class="ret-filter-menu" id="retFilterDropdownMenu" onclick="event.stopPropagation()">
                                <div class="mb-2.5">
                                    <span class="ret-filter-label">Minimum Valid Orders</span>
                                    <div class="d-flex flex-wrap gap-1">
                                        <button type="button" class="ret-filter-pill ${d.min_orders === 2 ? 'active' : ''}" data-ret-filter-group="minOrders" data-ret-val="2" onclick="window.RetentionEngine.setMinOrders(2)">2+ All</button>
                                        <button type="button" class="ret-filter-pill ${d.min_orders === 3 ? 'active' : ''}" data-ret-filter-group="minOrders" data-ret-val="3" onclick="window.RetentionEngine.setMinOrders(3)">3+ Loyal</button>
                                        <button type="button" class="ret-filter-pill ${d.min_orders === 5 ? 'active' : ''}" data-ret-filter-group="minOrders" data-ret-val="5" onclick="window.RetentionEngine.setMinOrders(5)">5+ VIP</button>
                                    </div>
                                </div>

                                <div class="mb-2.5">
                                    <span class="ret-filter-label">Recency Status</span>
                                    <div class="d-flex flex-wrap gap-1">
                                        <button type="button" class="ret-filter-pill ${retentionState.activityFilter === 'all' ? 'active' : ''}" data-ret-filter-group="activity" data-ret-val="all" onclick="window.RetentionEngine.setActivityFilter('all')">All</button>
                                        <button type="button" class="ret-filter-pill ${retentionState.activityFilter === 'active' ? 'active' : ''}" data-ret-filter-group="activity" data-ret-val="active" onclick="window.RetentionEngine.setActivityFilter('active')">Active (&le;120d)</button>
                                        <button type="button" class="ret-filter-pill ${retentionState.activityFilter === 'inactive' ? 'active' : ''}" data-ret-filter-group="activity" data-ret-val="inactive" onclick="window.RetentionEngine.setActivityFilter('inactive')">Inactive (&gt;120d)</button>
                                    </div>
                                </div>

                                <div class="mb-2.5">
                                    <span class="ret-filter-label">Preferred Payment</span>
                                    <div class="d-flex flex-wrap gap-1">
                                        <button type="button" class="ret-filter-pill ${retentionState.paymentFilter === 'all' ? 'active' : ''}" data-ret-filter-group="payment" data-ret-val="all" onclick="window.RetentionEngine.setPaymentFilter('all')">All</button>
                                        <button type="button" class="ret-filter-pill ${retentionState.paymentFilter === 'cod' ? 'active' : ''}" data-ret-filter-group="payment" data-ret-val="cod" onclick="window.RetentionEngine.setPaymentFilter('cod')">COD</button>
                                        <button type="button" class="ret-filter-pill ${retentionState.paymentFilter === 'tabby' ? 'active' : ''}" data-ret-filter-group="payment" data-ret-val="tabby" onclick="window.RetentionEngine.setPaymentFilter('tabby')">Tabby</button>
                                        <button type="button" class="ret-filter-pill ${retentionState.paymentFilter === 'tamara' ? 'active' : ''}" data-ret-filter-group="payment" data-ret-val="tamara" onclick="window.RetentionEngine.setPaymentFilter('tamara')">Tamara</button>
                                        <button type="button" class="ret-filter-pill ${retentionState.paymentFilter === 'card' ? 'active' : ''}" data-ret-filter-group="payment" data-ret-val="card" onclick="window.RetentionEngine.setPaymentFilter('card')">Card</button>
                                    </div>
                                </div>

                                <div class="mb-2.5">
                                    <span class="ret-filter-label">Sort By</span>
                                    <div class="d-flex flex-wrap gap-1">
                                        <button type="button" class="ret-filter-pill ${retentionState.sortBy === 'ltv_spend' ? 'active' : ''}" data-ret-filter-group="sort" data-ret-val="ltv_spend" onclick="window.RetentionEngine.setSort('ltv_spend')">Total Spend (LTV)</button>
                                        <button type="button" class="ret-filter-pill ${retentionState.sortBy === 'lifetime_orders' ? 'active' : ''}" data-ret-filter-group="sort" data-ret-val="lifetime_orders" onclick="window.RetentionEngine.setSort('lifetime_orders')">Order Count</button>
                                        <button type="button" class="ret-filter-pill ${retentionState.sortBy === 'aov' ? 'active' : ''}" data-ret-filter-group="sort" data-ret-val="aov" onclick="window.RetentionEngine.setSort('aov')">Avg. Order (AOV)</button>
                                        <button type="button" class="ret-filter-pill ${retentionState.sortBy === 'last_order_date' ? 'active' : ''}" data-ret-filter-group="sort" data-ret-val="last_order_date" onclick="window.RetentionEngine.setSort('last_order_date')">Most Recent</button>
                                    </div>
                                </div>

                                <div class="pt-2 border-top border-secondary border-opacity-25 d-flex justify-content-between align-items-center">
                                    <button type="button" class="btn btn-sm btn-link text-secondary text-decoration-none p-0 fs-9" onclick="window.RetentionEngine.resetFilters()">
                                        Reset Defaults
                                    </button>
                                    <button type="button" class="ret-filter-pill py-0.5 px-2" onclick="window.RetentionEngine.toggleFilterDropdown(event)">
                                        Done
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="analytics-scrollable-table ret-table-scroll">
                    <table class="table analytics-table ret-compact-table table-hover align-middle mb-0 fs-8">
                        <thead>
                            <tr class="text-secondary fs-9 text-uppercase">
                                <th class="ps-3" style="width: 44px;">#</th>
                                <th>Customer</th>
                                <th class="text-center">Orders</th>
                                <th class="text-end" title="Cumulative SAR spent across all valid orders">Total Spend (LTV)</th>
                                <th class="text-end" title="Average spend per valid order (Total Spend ÷ Orders)">Avg. Order (AOV)</th>
                                <th>Payment & Last Order</th>
                                <th class="text-end pe-3">History</th>
                            </tr>
                        </thead>
                        <tbody id="repeatCustomersTbody">
                            ${renderRepeatLeaderboardRowsHtml()}
                        </tbody>
                    </table>
                </div>
            </div>
        `;

        // Restore any active Universal Search results if user toggled scope/minOrders
        if (retentionState.searchResults !== null) {
            renderUniversalSearchResultsHtml();
        }

        // Render Chart.js Stacked Trend Chart
        const trendCanvas = document.getElementById('retentionTrendCanvas');
        if (trendCanvas && trend.labels && trend.labels.length > 0) {
            if (retentionTrendChartInstance) {
                retentionTrendChartInstance.destroy();
                retentionTrendChartInstance = null;
            }

            retentionTrendChartInstance = new Chart(trendCanvas.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: trend.labels,
                    datasets: [
                        {
                            label: 'Repeat Orders',
                            data: trend.returning_orders || [],
                            backgroundColor: 'rgba(16, 185, 129, 0.8)',
                            borderRadius: 3,
                            stack: 'orders'
                        },
                        {
                            label: 'First-Time Orders',
                            data: trend.new_orders || [],
                            backgroundColor: 'rgba(56, 189, 248, 0.42)',
                            borderRadius: 3,
                            stack: 'orders'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: { color: '#cbd5e1', boxWidth: 12, font: { size: 11 } }
                        },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            titleColor: '#f8fafc',
                            bodyColor: '#cbd5e1',
                            borderColor: 'rgba(255,255,255,0.12)',
                            borderWidth: 1,
                            callbacks: {
                                afterBody: function (items) {
                                    if (!items || !items.length) return '';
                                    const idx = items[0].dataIndex;
                                    const retRev = (trend.returning_revenue && trend.returning_revenue[idx]) || 0;
                                    const newRev = (trend.new_revenue && trend.new_revenue[idx]) || 0;
                                    return [
                                        '------------------------',
                                        'Repeat Revenue: ' + retRev.toLocaleString() + ' SAR',
                                        'First-Time Revenue: ' + newRev.toLocaleString() + ' SAR'
                                    ];
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            stacked: true,
                            ticks: { color: '#94a3b8', font: { size: 10 } },
                            grid: { color: 'rgba(255, 255, 255, 0.04)' }
                        },
                        y: {
                            stacked: true,
                            beginAtZero: true,
                            ticks: { color: '#94a3b8', font: { size: 10 } },
                            grid: { color: 'rgba(255, 255, 255, 0.06)' }
                        }
                    }
                }
            });
        }
    });

    // Tab switch trigger (lazy-loads tab units on demand)
    document.querySelectorAll('#analyticsTabs button[data-bs-toggle="pill"], #analyticsTabs a[data-toggle="tab"]').forEach(tabBtn => {
        tabBtn.addEventListener('shown.bs.tab', function (e) {
            const targetPaneId = (e.target.getAttribute('data-bs-target') || e.target.getAttribute('href') || '').replace('#', '');
            if (targetPaneId) {
                window.AnalyticsEngine.fetchTab(targetPaneId);
            }
        });
        tabBtn.addEventListener('click', function () {
            const targetPaneId = (this.getAttribute('data-bs-target') || this.getAttribute('href') || '').replace('#', '');
            if (targetPaneId) {
                window.AnalyticsEngine.fetchTab(targetPaneId);
            }
        });
    });

    // Date filter submit
    const dateForm = document.getElementById('analyticsDateForm');
    if (dateForm) {
        dateForm.addEventListener('submit', function (e) {
            e.preventDefault();
            window.AnalyticsEngine.fetchAll();
        });
    }

    // Export CSV trigger
    document.querySelectorAll('.btn-export-trigger').forEach(trigger => {
        trigger.addEventListener('click', function (e) {
            e.preventDefault();
            const exportType = this.getAttribute('data-export-type') || 'abandoned_carts';
            const startDate = document.getElementById('startDateInput') ? document.getElementById('startDateInput').value : '';
            const endDate = document.getElementById('endDateInput') ? document.getElementById('endDateInput').value : '';
            const eventFilter = document.getElementById('hiddenEventFilterInput') ? document.getElementById('hiddenEventFilterInput').value : 'all';

            const exportUrl = new URL('{{ route("analytics.export") }}', window.location.origin);
            exportUrl.searchParams.set('type', exportType);
            if (exportType === 'customer_retention') {
                exportUrl.searchParams.set('scope', retentionState.scope || 'lifetime');
                exportUrl.searchParams.set('min_orders', String(retentionState.minOrders || 2));
            }
            if (startDate) exportUrl.searchParams.set('start_date', startDate);
            if (endDate) exportUrl.searchParams.set('end_date', endDate);
            if (eventFilter) exportUrl.searchParams.set('event_filter', eventFilter);

            // Trigger file download
            window.location.href = exportUrl.toString();
        });
    });

    // Initial Trigger
    window.AnalyticsEngine.fetchAll();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAnalyticsDashboard);
} else {
    initAnalyticsDashboard();
}
})();
</script>
@endsection
