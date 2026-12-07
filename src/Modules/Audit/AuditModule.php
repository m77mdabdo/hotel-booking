<?php

declare(strict_types=1);

namespace App\Modules\Audit;

use App\Core\Container;
use App\Core\Events\EventDispatcher;
use App\Core\Http\Router;
use App\Core\Module;
use App\Modules\Audit\Http\ActivityController;
use App\Modules\Audit\Listeners\RecordAuditTrail;
use App\Modules\Booking\Events\BookingCreated;
use App\Modules\Booking\Events\BookingStatusChanged;
use App\Modules\Hotel\Domain\StaffRole;
use App\Modules\Hotel\Events\HotelInventoryChanged;
use App\Modules\Hotel\Events\HotelStatusChanged;
use App\Modules\Hotel\Http\Middleware\AuthorizeHotel;
use App\Modules\Identity\Http\Middleware\Authenticate;

final class AuditModule implements Module
{
    public function register(Container $container): void
    {
    }

    public function routes(Router $router): void
    {
        $router->get('/manage/hotels/{hotel}/activity', [ActivityController::class, 'index'], 'manage.activity')
            ->middleware(Authenticate::class, AuthorizeHotel::class . ':' . StaffRole::EDIT_HOTEL);
    }

    public function listeners(EventDispatcher $events): void
    {
        foreach ([BookingCreated::class, BookingStatusChanged::class, HotelInventoryChanged::class, HotelStatusChanged::class] as $event) {
            $events->listen($event, RecordAuditTrail::class);
        }
    }

    public function commands(Container $container): array
    {
        return [];
    }
}
