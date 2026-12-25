<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$user = Botble\ACL\Models\User::first();
Auth::login($user);

$ctrl = new App\Http\Controllers\Admin\AnalyticsController();
$req = Illuminate\Http\Request::create('/admin/analytics/ajax/cart-recovery', 'GET', ['value_filter' => 'all']);
$res = $ctrl->ajaxCartRecovery($req);

echo "Status Code: " . $res->getStatusCode() . "\n";
$d = $res->getData(true)['data'];
echo "Summary: " . json_encode($d['summary']) . "\n";
echo "Total Abandoned Carts in Table: " . count($d['carts']) . "\n";
if (!empty($d['carts'])) {
    $first = $d['carts'][0];
    echo "Sample Cart #1: {$first['customer_name']} | Value: {$first['total_value_formatted']} | Items: " . json_encode($first['items']) . "\n";
}
echo "Top Abandoned Products:\n";
foreach ($d['top_abandoned_products'] as $tp) {
    echo " - {$tp['name']}: {$tp['abandoned_count']} left ({$tp['abandoned_value_formatted']})\n";
}
