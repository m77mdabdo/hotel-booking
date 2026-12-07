<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Core\Application;
use App\Core\Config;

/** Builds the real application from config/app.php (environment comes from phpunit.xml). */
final class TestApplication
{
    public static function create(): Application
    {
        $base = dirname(__DIR__, 2);
        /** @var array<string, mixed> $config */
        $config = require $base . '/config/app.php';

        return new Application($base, new Config($config), $config['modules']);
    }
}
