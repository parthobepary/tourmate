<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// A request that asks the model for a draft itinerary waits for the
// model to answer, and that can take longer than the thirty seconds
// PHP allows by default — the request would be killed half way through
// and the traveller would see a blank screen instead of a draft. The
// limit is raised here, at the one place every request passes through,
// and it sits above the client's own timeout so the client always
// gives up first and can say so.
ini_set('max_execution_time', '90');

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
