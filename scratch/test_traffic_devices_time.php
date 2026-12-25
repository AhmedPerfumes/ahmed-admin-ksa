<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$user = Botble\ACL\Models\User::first();
Auth::login($user);

$controller = new App\Http\Controllers\Admin\AnalyticsController();
$request = Illuminate\Http\Request::create('/admin/analytics/ajax/traffic-devices', 'GET', [
    'start_date' => now()->subDays(30)->format('Y-m-d'),
    'end_date' => now()->format('Y-m-d')
]);

$response = $controller->ajaxTrafficDevices($request);

echo "Status Code: " . $response->getStatusCode() . "\n";
$data = $response->getData(true);
echo "Status: " . $data['status'] . "\n";
echo "Time Intelligence Output:\n";
echo " - Peak Hour: " . $data['data']['time_intelligence']['peak_hour'] . "\n";
echo " - Best Day: " . $data['data']['time_intelligence']['best_day'] . "\n";
echo " - Total Matrix Days: " . count($data['data']['time_intelligence']['matrix']) . "\n";
echo " - Total Hourly Curve Points: " . count($data['data']['time_intelligence']['hourly_curve']) . "\n";
echo "Sample Day Matrix Item:\n";
print_r($data['data']['time_intelligence']['matrix'][0]);
echo "Sample Hourly Curve Point:\n";
print_r($data['data']['time_intelligence']['hourly_curve'][20]);
