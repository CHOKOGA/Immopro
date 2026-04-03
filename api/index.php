<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Charger l'autoload
require __DIR__.'/../vendor/autoload.php';

// Créer l'application Laravel
$app = require_once __DIR__.'/../bootstrap/app.php';

// Gérer la requête
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$response = $kernel->handle(
    $request = Request::capture()
);

$response->send();

$kernel->terminate($request, $response);
