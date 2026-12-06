<?php

declare(strict_types=1);

namespace App\Modules\Admin;

use App\Core\Container;
use App\Core\Events\EventDispatcher;
use App\Core\Http\Router;
use App\Core\Module;
use App\Modules\Admin\Http\AdminController;
use App\Modules\Identity\Http\Middleware\Authenticate;
use App\Modules\Identity\Http\Middleware\RequirePlatformAdmin;

final class AdminModule implements Module
{
    public function register(Container $container): void
    {
    }

    public function routes(Router $router): void
    {
        $router->group('/admin', [Authenticate::class, RequirePlatformAdmin::class], function (Router $r): void {
            $r->get('/', [AdminController::class, 'dashboard'], 'admin.dashboard');
            $r->get('/hotels', [AdminController::class, 'hotels'], 'admin.hotels');
            $r->put('/hotels/{hotel}/status', [AdminController::class, 'updateHotelStatus'], 'admin.hotels.status');
            $r->get('/users', [AdminController::class, 'users'], 'admin.users');
            $r->put('/users/{user}/status', [AdminController::class, 'updateUserStatus'], 'admin.users.status');
            $r->get('/payments', [AdminController::class, 'payments'], 'admin.payments');
            $r->get('/webhooks', [AdminController::class, 'webhooks'], 'admin.webhooks');
            $r->post('/webhooks/{id}/retry', [AdminController::class, 'retryWebhook'], 'admin.webhooks.retry');
        });
    }

    public function listeners(EventDispatcher $events): void
    {
    }

    public function commands(Container $container): array
    {
        return [];
    }
}
