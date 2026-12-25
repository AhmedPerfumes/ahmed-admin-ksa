<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$user = Botble\ACL\Models\User::first();
Auth::login($user);

$sampleSession = App\Models\TrackerEvent::whereNotNull('session_id')->latest('created_at')->value('session_id');
echo "Testing session_id: " . $sampleSession . "\n";

$ctrl = new App\Http\Controllers\Admin\AnalyticsController();
$res = $ctrl->visitorJourney($sampleSession);
echo "Status Code: " . $res->getStatusCode() . "\n";
$data = $res->getData(true);
echo "Visitor ID: " . $data['visitor_id'] . "\n";
echo "Session ID: " . $data['session_id'] . "\n";
echo "Total events in journey: " . $data['total_events'] . "\n";
echo "Device: " . $data['device_type'] . " | Location: " . $data['city'] . ", " . $data['country'] . "\n";
echo "First 3 timeline steps:\n";
foreach (array_slice($data['timeline'], 0, 3) as $st) {
    echo "  [{$st['time_formatted']}] {$st['event_name']} ({$st['badge_color']}): {$st['detail']}\n";
}
