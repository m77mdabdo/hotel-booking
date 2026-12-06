<?php

declare(strict_types=1);

use App\Core\Http\Request;
use App\Core\Http\UrlGenerator;

/** Front controller: every HTTP request enters here. */
$app = require dirname(__DIR__) . '/bootstrap/app.php';

$basePath = $app->container()->get(UrlGenerator::class)->basePath();

$app->handle(Request::fromGlobals($basePath))->send();
