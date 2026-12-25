<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$user = Botble\ACL\Models\User::first();
Auth::login($user);

$controller = new App\Http\Controllers\Admin\AnalyticsController();

$cutoff = Carbon\Carbon::now('Asia/Riyadh')->subMinutes(30);
echo "Current KSA Time: " . Carbon\Carbon::now('Asia/Riyadh')->toDateTimeString() . "\n";
echo "30-min Abandonment Cutoff: " . $cutoff->toDateTimeString() . "\n";

$request = Illuminate\Http\Request::create('/admin/analytics/ajax/cart-recovery', 'GET', [
    'start_date' => '2026-08-01',
    'end_date' => '2026-10-27',
    'value_filter' => 'all'
]);

$response = $controller->ajaxCartRecovery($request);
echo "Status Code: " . $response->getStatusCode() . "\n";
$data = $response->getData(true);
echo "Loaded Carts Count: " . count($data['data']['carts']) . "\n";
echo "Total Abandoned Revenue: " . $data['data']['summary']['total_abandoned_revenue_formatted'] . "\n";
if (!empty($data['data']['carts'])) {
    echo "Sample Cart:\n" . json_encode($data['data']['carts'][0], JSON_PRETTY_PRINT) . "\n";
}
