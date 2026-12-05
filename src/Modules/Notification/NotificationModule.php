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

final class NotificationModule implements Module
{
    public function register(Container $container): void
    {
        $container->set(Mailer::class, function (Container $c): Mailer {
            $config = $c->get(Config::class);

            return $config->get('mail.driver') === 'smtp'
                ? new NativeMailer((string) $config->get('mail.from'))
                : new LogMailer($c->get(Application::class)->basePath('storage/logs/mail.log'));
        });
    }

    public function routes(Router $router): void
    {
    }

    public function listeners(EventDispatcher $events): void
    {
        $events->listen(BookingConfirmed::class, QueueBookingEmail::class);
        $events->listen(BookingCancelled::class, QueueBookingEmail::class);
    }

    public function commands(Container $container): array
    {
        return [];
    }
}
