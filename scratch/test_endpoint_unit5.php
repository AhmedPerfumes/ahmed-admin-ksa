<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$user = Botble\ACL\Models\User::first();
Auth::login($user);

$controller = new App\Http\Controllers\Admin\AnalyticsController();
$request = Illuminate\Http\Request::create('/admin/analytics/ajax/campaigns-attribution', 'GET', [
    'start_date' => now()->subDays(30)->format('Y-m-d'),
    'end_date' => now()->format('Y-m-d')
]);

$response = $controller->ajaxCampaignsAttribution($request);

echo "Status Code: " . $response->getStatusCode() . "\n";
$data = $response->getData(true);
echo "Status: " . $data['status'] . "\n";
echo "Summary:\n";
print_r($data['data']['summary']);
echo "\nTotal Channels: " . count($data['data']['matrix']) . "\n";
echo "\nTop Channels:\n";
foreach (array_slice($data['data']['matrix'], 0, 5) as $m) {
    echo " - {$m['name']}: {$m['sessions_formatted']} sess | {$m['orders_formatted']} orders | {$m['revenue_formatted']} | CVR: {$m['conversion_rate']}% | {$m['badge']}\n";
}
echo "\nChart Data:\n";
print_r($data['data']['chart']);
