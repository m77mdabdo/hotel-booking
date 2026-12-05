<?php

declare(strict_types=1);

namespace App\Modules\System;

use App\Core\Container;
use App\Core\Events\EventDispatcher;
use App\Core\Http\Router;
use App\Core\Module;
use App\Modules\System\Database\Benchmark;
use App\Modules\System\Database\DemoSeeder;
use App\Modules\System\Http\HealthController;
use App\Modules\System\Http\InstallController;

final class SystemModule implements Module
{
    public function register(Container $container): void
    {
    }

    public function routes(Router $router): void
    {
        $router->get('/health', [HealthController::class, 'check'], 'health');
        $router->get('/install', [InstallController::class, 'show'], 'install');
        $router->post('/install', [InstallController::class, 'run'], 'install.run');
    }

    public function listeners(EventDispatcher $events): void
    {
    }

    public function commands(Container $container): array
    {
        return [
            'db:seed' => static function () use ($container): int {
                $summary = $container->get(DemoSeeder::class)->run();
                echo $summary . "\n";

                return 0;
            },
            'db:bench' => static function (array $args) use ($container): int {
                echo $container->get(Benchmark::class)->run((int) ($args[0] ?? 200)) . "\n";

                return 0;
            },
        ];
    }
}
