<?php

declare(strict_types=1);

namespace App\Modules\System;

use App\Core\Http\Middleware\Throttle;
use App\Modules\Identity\Http\Middleware\Authenticate;
use App\Modules\Identity\Http\Middleware\RequirePlatformAdmin;
use App\Modules\System\Http\PagesController;
use App\Modules\System\Http\SeoController;
use App\Core\Container;
use App\Core\Events\EventDispatcher;
use App\Core\Http\Router;
use App\Core\Module;
use App\Modules\System\Database\Benchmark;
use App\Modules\System\Database\DemoReset;
use App\Modules\System\Database\DemoSeeder;
use App\Modules\System\Http\HealthController;
use App\Modules\System\Http\InstallController;

final class SystemModule implements Module
{
    public function register(Container $container): void
    {
        $container->set(DemoReset::class, fn (Container $c) => new DemoReset(
            $c->get(\App\Core\Config::class),
            $c->get(\App\Core\Database\Migrator::class),
            $c->get(DemoSeeder::class),
            dirname(__DIR__, 3),
        ));
    }

    public function routes(Router $router): void
    {
        $router->get('/health', [HealthController::class, 'check'], 'health');
        $router->get('/robots.txt', [SeoController::class, 'robots'], 'robots');
        $router->get('/sitemap.xml', [SeoController::class, 'sitemap'], 'sitemap');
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
                try {
                    echo $container->get(DemoSeeder::class)->run() . "\n";
                } catch (\RuntimeException $e) {
                    fwrite(STDERR, $e->getMessage() . "\n");

                    return 1;
                }

                return 0;
            },
            'demo:reset' => static function () use ($container): int {
                try {
                    echo $container->get(DemoReset::class)->run() . "\n";
                } catch (\RuntimeException $e) {
                    fwrite(STDERR, $e->getMessage() . "\n");

                    return 1;
                }

                return 0;
            },
            'db:bench' => static function (array $args) use ($container): int {
                echo $container->get(Benchmark::class)->run((int) ($args[0] ?? 200)) . "\n";

                return 0;
            },
        ];
    }
}
