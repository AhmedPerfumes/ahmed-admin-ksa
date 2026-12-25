<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$user = Botble\ACL\Models\User::first();
Auth::login($user);

$controller = new App\Http\Controllers\Admin\AnalyticsController();
$request = Illuminate\Http\Request::create('/admin/analytics/ajax/cart-recovery', 'GET', [
    'start_date' => now()->subDays(30)->format('Y-m-d'),
    'end_date' => now()->format('Y-m-d')
]);

$response = $controller->ajaxCartRecovery($request);

echo "Status Code: " . $response->getStatusCode() . "\n";
$data = $response->getData(true);
echo "Status: " . $data['status'] . "\n";
echo "Summary:\n";
print_r($data['data']['summary']);
echo "\nTotal Carts Loaded: " . count($data['data']['carts']) . "\n";
echo "\nSample Cart:\n";
if (!empty($data['data']['carts'])) {
    print_r($data['data']['carts'][0]);
}
echo "\nTop Abandoned Products:\n";
print_r($data['data']['top_abandoned_products']);
