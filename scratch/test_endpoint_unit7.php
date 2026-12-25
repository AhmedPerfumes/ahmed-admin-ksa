<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$user = Botble\ACL\Models\User::first();
Auth::login($user);

$controller = new App\Http\Controllers\Admin\AnalyticsController();

echo "Testing ajaxLiveEvents endpoint...\n";
$request = Illuminate\Http\Request::create('/admin/analytics/ajax/live-events', 'GET', ['event_filter' => 'all', 'limit' => 20]);
$response = $controller->ajaxLiveEvents($request);

echo "Status Code: " . $response->getStatusCode() . "\n";
$data = $response->getData(true);
echo "Total events returned: " . $data['data']['total'] . "\n";
$sampleVisitorId = null;
foreach (array_slice($data['data']['events'], 0, 5) as $ev) {
    echo " - [{$ev['time']}] {$ev['event_name']}: {$ev['detail']} ({$ev['city']}, {$ev['device_type']})\n";
    if (!$sampleVisitorId && !empty($ev['visitor_id'])) {
        $sampleVisitorId = $ev['visitor_id'];
    }
}

if ($sampleVisitorId) {
    echo "\nTesting visitorJourney endpoint for visitor: $sampleVisitorId ...\n";
    $journeyResponse = $controller->visitorJourney($sampleVisitorId);
    echo "Journey Status Code: " . $journeyResponse->getStatusCode() . "\n";
    $journeyData = $journeyResponse->getData(true);
    echo "Visitor Details: {$journeyData['city']}, {$journeyData['country']} | {$journeyData['device_type']} | Total Events: {$journeyData['total_events']} | Spent: {$journeyData['total_spent']} SAR\n";
    echo "Timeline steps:\n";
    foreach (array_slice($journeyData['timeline'], 0, 3) as $st) {
        echo "   #{$st['time_formatted']} - {$st['event_name']}: {$st['detail']}\n";
    }
}
