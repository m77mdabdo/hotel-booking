<?php

declare(strict_types=1);

namespace App\Modules\Integration;

use App\Core\Config;
use App\Core\Container;
use App\Core\Events\EventDispatcher;
use App\Core\Http\Router;
use App\Core\Module;
use App\Modules\Booking\Events\BookingCreated;
use App\Modules\Booking\Events\BookingStatusChanged;
use App\Modules\Hotel\Domain\StaffRole;
use App\Modules\Hotel\Http\Middleware\AuthorizeHotel;
use App\Modules\Identity\Http\Middleware\Authenticate;
use App\Modules\Integration\Http\IntegrationController;
use App\Modules\Integration\Infrastructure\UrlGuard;
use App\Modules\Integration\Listeners\DispatchBookingWebhooks;

/** Outgoing, signed webhooks that connect a hotel's own systems (PMS, channel manager) to its bookings. */
final class IntegrationModule implements Module
{
    public function register(Container $container): void
    {
        $container->set(UrlGuard::class, fn (Container $c) => new UrlGuard(
            in_array($c->get(Config::class)->get('app.env'), ['local', 'testing'], true),
        ));
    }

    public function routes(Router $router): void
    {
        $can = AuthorizeHotel::class . ':' . StaffRole::EDIT_HOTEL;
        $router->group('/manage/hotels/{hotel}/integrations', [Authenticate::class, $can], function (Router $r): void {
            $r->get('/', [IntegrationController::class, 'index'], 'manage.integrations');
            $r->post('/', [IntegrationController::class, 'store'], 'manage.integrations.store');
            $r->delete('/{id}', [IntegrationController::class, 'destroy'], 'manage.integrations.destroy');
            $r->post('/{id}/toggle', [IntegrationController::class, 'toggle'], 'manage.integrations.toggle');
            $r->post('/{id}/test', [IntegrationController::class, 'test'], 'manage.integrations.test');
            $r->post('/deliveries/{delivery}/redeliver', [IntegrationController::class, 'redeliver'], 'manage.integrations.redeliver');
        });
    }

    public function listeners(EventDispatcher $events): void
    {
        $events->listen(BookingCreated::class, DispatchBookingWebhooks::class);
        $events->listen(BookingStatusChanged::class, DispatchBookingWebhooks::class);
    }

    public function commands(Container $container): array
    {
        return [];
    }
}
