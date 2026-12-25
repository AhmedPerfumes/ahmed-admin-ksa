<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make('Illuminate\Contracts\Http\Kernel');
$response = $kernel->handle(Illuminate\Http\Request::create('/clear-all-cache', 'GET'));
echo "Status Code: " . $response->getStatusCode() . "\n";
