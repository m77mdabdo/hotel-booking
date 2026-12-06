<?php

declare(strict_types=1);

namespace App\Modules\System;

use App\Core\Http\Middleware\Throttle;
use App\Modules\Identity\Http\Middleware\Authenticate;
use App\Modules\Identity\Http\Middleware\RequirePlatformAdmin;
use App\Modules\System\Http\PagesController;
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

        $router->get('/about', [PagesController::class, 'about'], 'pages.about');
        $router->get('/offers', [PagesController::class, 'offers'], 'pages.offers');
        $router->get('/help', [PagesController::class, 'help'], 'pages.help');
        $router->get('/contact', [PagesController::class, 'contact'], 'pages.contact');
        $router->post('/contact', [PagesController::class, 'sendContact'], 'pages.contact.send')->middleware(Throttle::class . ':contact,5,600');
        $router->get('/legal/{page}', [PagesController::class, 'legal'], 'pages.legal');
        $router->group('/admin/messages', [Authenticate::class, RequirePlatformAdmin::class], function (Router $r): void {
            $r->get('/', [PagesController::class, 'messages'], 'admin.messages');
            $r->post('/{id}/handled', [PagesController::class, 'handle'], 'admin.messages.handle');
        });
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
