<?php

declare(strict_types=1);

namespace App\Modules\Notification;

use App\Core\Application;
use App\Core\Config;
use App\Core\Container;
use App\Core\Events\EventDispatcher;
use App\Core\Http\Router;
use App\Core\Module;
use App\Modules\Booking\Events\BookingCancelled;
use App\Modules\Booking\Events\BookingConfirmed;
use App\Modules\Notification\Application\Mailer;
use App\Modules\Notification\Infrastructure\LogMailer;
use App\Modules\Notification\Infrastructure\NativeMailer;
use App\Modules\Notification\Listeners\QueueBookingEmail;
use App\Modules\Notification\Listeners\SendInAppNotifications;
use App\Modules\Notification\Application\NotificationCenter;
use App\Modules\Notification\Contracts\Notifier;
use App\Modules\Notification\Http\NotificationController;
use App\Modules\Identity\Http\Middleware\Authenticate;
use App\Modules\Booking\Events\BookingExpired;
use App\Modules\Booking\Events\BookingStatusChanged;
use App\Modules\Hotel\Events\HotelInventoryChanged;
use App\Modules\Hotel\Events\HotelStatusChanged;

final class NotificationModule implements Module
{
    public function register(Container $container): void
    {
        $container->set(Notifier::class, fn (Container $c) => $c->get(NotificationCenter::class));
        $container->set(Mailer::class, function (Container $c): Mailer {
            $config = $c->get(Config::class);

            return $config->get('mail.driver') === 'smtp'
                ? new NativeMailer((string) $config->get('mail.from'))
                : new LogMailer($c->get(Application::class)->basePath('storage/logs/mail.log'));
        });
    }

    public function routes(Router $router): void
    {
        $router->group('/notifications', [Authenticate::class], function (Router $r): void {
            $r->get('/', [NotificationController::class, 'index'], 'notifications.index');
            $r->get('/feed', [NotificationController::class, 'feed'], 'notifications.feed');
            $r->post('/read-all', [NotificationController::class, 'readAll'], 'notifications.read-all');
            $r->get('/{id}/open', [NotificationController::class, 'open'], 'notifications.open');
        });
    }

    public function listeners(EventDispatcher $events): void
    {
        $events->listen(BookingConfirmed::class, QueueBookingEmail::class);
        $events->listen(BookingCancelled::class, QueueBookingEmail::class);

        foreach ([BookingConfirmed::class, BookingCancelled::class, BookingExpired::class, BookingStatusChanged::class,
                  HotelStatusChanged::class, HotelInventoryChanged::class] as $event) {
            $events->listen($event, SendInAppNotifications::class);
        }
    }

    public function commands(Container $container): array
    {
        return [];
    }
}
