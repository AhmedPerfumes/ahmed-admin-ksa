<?php
use Illuminate\Support\Facades\Route;
use Botble\Base\Facades\AdminHelper;
use App\Http\Controllers\SmsaController;
use App\Http\Controllers\promotionController;
use Botble\Ecommerce\Http\Controllers\ProductFragranceNoteController;
use Botble\Ecommerce\Http\Controllers\ProductController;
use App\Http\Controllers\ProductReviewController;

// Define a route group with a prefix
Route::prefix('admin/ecommerce/smsa')->group(function () {
    Route::get('/', [SmsaController::class, 'index'])->name('smsa.index');
    Route::get('/getData', [SmsaController::class, 'getData'])->name('smsa.data');
    Route::get('/edit/{id}', [SmsaController::class, 'edit'])->name('smsa.edit');
    Route::post('/bulkEdit', [SmsaController::class, 'bulkEdit'])->name('smsa.bulk-edit');
    Route::post('/submit', [SmsaController::class, 'submit'])->name('smsa.submit');
    Route::post('/bulkSubmit', [SmsaController::class, 'bulkSubmit'])->name('smsa.bulk-submit');
    Route::post('/bulkPrint', [SmsaController::class, 'bulkPrint'])->name('smsa.bulk-print');
    Route::get('/track/{awb}', [SmsaController::class, 'track'])->name('smsa.track');
});
AdminHelper::registerRoutes(function () {
    Route::group(['prefix' => 'promotions', 'as' => 'promotions.', 'permission' => 'promotions.index'], function () {
        Route::get('', [PromotionController::class, 'index'])->name('index')->permission('promotions.index');
        Route::get('data', [PromotionController::class, 'data'])->name('data')->permission('promotions.index');
        Route::get('create', [PromotionController::class, 'create'])->name('create')->permission('promotions.create');
        Route::post('', [PromotionController::class, 'store'])->name('store')->permission('promotions.create');
        Route::get('{promotion}/edit', [PromotionController::class, 'edit'])->name('edit')->permission('promotions.edit');
        Route::put('{promotion}', [PromotionController::class, 'update'])->name('update')->permission('promotions.edit');
        Route::delete('bulk-delete', [PromotionController::class, 'bulkDelete'])->name('bulkDelete')->permission('promotions.destroy');
        Route::delete('{promotion}', [PromotionController::class, 'destroy'])->name('destroy')->permission('promotions.destroy');
    });
});

// Legacy non-admin prefix fallback redirects
Route::group(['middleware' => ['web', 'auth']], function () {
    Route::get('promotions', fn () => redirect()->route('promotions.index'))->permission('promotions.index');
    Route::get('promotions/create', fn () => redirect()->route('promotions.create'))->permission('promotions.create');
    Route::get('promotions/{promotion}/edit', fn ($promotion) => redirect()->route('promotions.edit', $promotion))->permission('promotions.edit');
});

Route::get('products/get-for-tag-input', [
    'as' => 'products.get-for-tag-input',
    'uses' => '\Botble\Ecommerce\Http\Controllers\ProductController@getForTagInput', // Assumes your admin controller is named ProductController
    'permission' => 'products.index',
]);

// Route::group([ 'prefix' => 'admin', 'middleware' => ['web', 'auth'],], function () {
//     Route::resource('product-fragrance-notes', ProductFragranceNoteController::class)->parameters(['product-fragrance-notes' => 'id']);
//     Route::delete('product-fragrance-notes/items/destroy', [ProductFragranceNoteController::class, 'destroy'])->name('product-fragrance-notes.deletes');
// });

Route::resource('/admin/product-reviews', ProductReviewController::class);
Route::group(['prefix' => 'admin/product-reviews', 'as' => 'product-reviews.', 'middleware' => ['web', 'auth'],], function() {
    Route::get('/', [ProductReviewController::class, 'index'])->name('index');
    Route::get('/{product_review}', [ProductReviewController::class, 'show'])->name('show');
    Route::post('/{product_review}/approve', [ProductReviewController::class, 'approve'])->name('approve');
    Route::delete('/{product_review}', [ProductReviewController::class, 'destroy'])->name('destroy');
});
// --- START: Fragrance Profiles ---
Route::group([
    'prefix' => 'admin/product-fragrance-notes',
    'as' => 'product-fragrance-notes.',
    'middleware' => ['web', 'auth'],
], function () {
    Route::resource('', ProductFragranceNoteController::class)->parameters(['' => 'id']);
    Route::delete('items/destroy', [
        'as' => 'deletes',
        'uses' => '\Botble\Ecommerce\Http\Controllers\ProductFragranceNoteController@destroy',
        'permission' => 'products.destroy', // Reuse existing permission
    ]);
});

dashboard_menu()->registerItem([
    'id' => 'cms-plugins-product-fragrance-notes',
    'priority' => 6,
    'parent_id' => 'cms-plugins-ecommerce',
    'name' => 'Fragrance Profiles',
    'icon' => 'fa fa-vial',
    'url' => route('product-fragrance-notes.index'),
    'permissions' => ['product-fragrance-notes.index'],
]);
// --- END: Fragrance Profiles ---

// --- START: Analytics Dashboard ---
use App\Http\Controllers\Admin\AnalyticsController;

Route::group([
    'prefix' => 'admin/analytics',
    'as' => 'analytics.',
    'middleware' => ['web', 'auth'],
    'permission' => 'analytics.dashboard',
], function () {
    // Main dashboard — requires analytics.dashboard permission
    Route::get('/', [AnalyticsController::class, 'index'])
        ->name('dashboard');

    // AJAX Component Endpoints (inherit analytics.dashboard permission)
    Route::get('/ajax/kpis', [AnalyticsController::class, 'ajaxKpis'])
        ->name('ajax.kpis');
    Route::get('/ajax/charts-funnel', [AnalyticsController::class, 'ajaxChartsFunnel'])
        ->name('ajax.charts-funnel');
    Route::get('/ajax/traffic-devices', [AnalyticsController::class, 'ajaxTrafficDevices'])
        ->name('ajax.traffic-devices');
    Route::get('/ajax/products-bundles', [AnalyticsController::class, 'ajaxProductsBundles'])
        ->name('ajax.products-bundles');
    Route::get('/ajax/campaigns-attribution', [AnalyticsController::class, 'ajaxCampaignsAttribution'])
        ->name('ajax.campaigns-attribution');
    Route::get('/ajax/cart-recovery', [AnalyticsController::class, 'ajaxCartRecovery'])
        ->name('ajax.cart-recovery');
    Route::get('/ajax/live-events', [AnalyticsController::class, 'ajaxLiveEvents'])
        ->name('ajax.live-events');
    Route::get('/ajax/customer-retention', [AnalyticsController::class, 'ajaxCustomerRetention'])
        ->name('ajax.customer-retention');
    Route::get('/ajax/customer-search', [AnalyticsController::class, 'ajaxCustomerSearch'])
        ->name('ajax.customer-search');
    Route::get('/ajax/customer-orders/{customerKey}', [AnalyticsController::class, 'ajaxCustomerOrders'])
        ->where('customerKey', '[A-Za-z0-9_:\-\+@\.]+')
        ->name('ajax.customer-orders');

    // SQL-Driven Insights Tab Endpoints (Extensible Declarative Reports) - Temporarily disabled
    // Route::get('/ajax/sql-reports/manifest', [AnalyticsController::class, 'ajaxSqlReportsManifest'])
    //     ->name('ajax.sql-reports.manifest');
    // Route::get('/ajax/sql-reports/run/{reportId}', [AnalyticsController::class, 'ajaxSqlReportRun'])
    //     ->name('ajax.sql-reports.run');
    // Route::get('/ajax/sql-reports/export/{reportId}', [AnalyticsController::class, 'exportSqlReport'])
    //     ->name('ajax.sql-reports.export');

    // Visitor journey — requires analytics.visitor-journey or analytics.dashboard permission
    Route::get('/visitor-journey/{visitor_id}', [
        'as' => 'visitor-journey',
        'uses' => AnalyticsController::class . '@visitorJourney',
        'permission' => 'analytics.visitor-journey',
    ]);

    // Recovery email — requires analytics.recovery or analytics.dashboard permission
    Route::post('/send-recovery-email', [
        'as' => 'send-recovery-email',
        'uses' => AnalyticsController::class . '@sendRecoveryEmail',
        'permission' => 'analytics.recovery',
    ]);

    // Recovery SMS — requires analytics.recovery or analytics.dashboard permission
    Route::post('/send-recovery-sms', [
        'as' => 'send-recovery-sms',
        'uses' => AnalyticsController::class . '@sendRecoverySms',
        'permission' => 'analytics.recovery',
    ]);

    // Bulk recovery dispatcher — requires analytics.recovery or analytics.dashboard permission
    Route::post('/send-bulk-recovery', [
        'as' => 'send-bulk-recovery',
        'uses' => AnalyticsController::class . '@sendBulkRecovery',
        'permission' => 'analytics.recovery',
    ]);

    // AJAX load-more events — requires analytics.dashboard permission
    Route::get('/load-more-events', [AnalyticsController::class, 'loadMoreEvents'])
        ->name('load-more-events');

    // Export analytics reports (CSV) — requires analytics.dashboard permission
    Route::get('/export', [AnalyticsController::class, 'export'])
        ->name('export');
});

dashboard_menu()->registerItem([
    'id' => 'cms-plugins-analytics-dashboard',
    'priority' => 7,
    'parent_id' => 'cms-plugins-ecommerce',
    'name' => 'Analytics Dashboard',
    'icon' => 'fa fa-chart-line',
    'url' => fn() => route('analytics.dashboard'),
    'permissions' => ['analytics.dashboard'],
]);
// --- END: Analytics Dashboard ---

// --- START: Cache Clear Utility Routes ---
use Illuminate\Support\Facades\Artisan;

Route::get('/clear-all-cache', function () {
    try {
        Artisan::call('view:clear');
        $viewOutput = Artisan::output();

        Artisan::call('route:clear');
        $routeOutput = Artisan::output();

        Artisan::call('config:clear');
        $configOutput = Artisan::output();

        Artisan::call('cache:clear');
        $cacheOutput = Artisan::output();

        // Also clean up compiled views directory manually if needed
        $viewPath = storage_path('framework/views');
        if (file_exists($viewPath)) {
            $files = glob($viewPath . '/*');
            foreach ($files as $file) {
                if (is_file($file) && basename($file) !== '.gitignore') {
                    @unlink($file);
                }
            }
        }

        return response('
            <div style="font-family: Arial, sans-serif; background: #0f172a; color: #f8fafc; padding: 40px; border-radius: 12px; max-width: 600px; margin: 50px auto; border: 1px solid #334155; box-shadow: 0 10px 25px rgba(0,0,0,0.5);">
                <h2 style="color: #38bdf8; margin-top: 0;">✨ All Caches Cleared Successfully!</h2>
                <ul style="line-height: 1.8; color: #cbd5e1;">
                    <li><strong>Compiled Blade Views:</strong> Cleared</li>
                    <li><strong>Route Cache:</strong> Cleared</li>
                    <li><strong>Config Cache:</strong> Cleared</li>
                    <li><strong>Application Cache:</strong> Cleared</li>
                </ul>
                <div style="margin-top: 25px;">
                    <a href="' . url('/admin/analytics') . '" style="background: #38bdf8; color: #0f172a; padding: 10px 20px; border-radius: 6px; text-decoration: none; font-weight: bold;">Go to Analytics Dashboard &rarr;</a>
                </div>
            </div>
        ');
    } catch (\Exception $e) {
        return response('
            <div style="font-family: Arial, sans-serif; background: #0f172a; color: #f87171; padding: 30px; border-radius: 10px; max-width: 600px; margin: 50px auto;">
                <h3>Error clearing cache:</h3>
                <p>' . $e->getMessage() . '</p>
            </div>
        ', 500);
    }
})->name('clear.cache');
// --- END: Cache Clear Utility Routes ---