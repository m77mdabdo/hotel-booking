<?php

declare(strict_types=1);

namespace App\Modules\Booking;

use App\Core\Container;
use App\Core\Events\EventDispatcher;
use App\Core\Http\Middleware\Throttle;
use App\Core\Http\Router;
use App\Core\Module;
use App\Modules\Booking\Application\AvailabilityService;
use App\Modules\Booking\Application\BookingPaymentsAdapter;
use App\Modules\Booking\Application\BookingService;
use App\Modules\Booking\Application\HotelStatsQuery;
use App\Modules\Booking\Contracts\Availability;
use App\Modules\Booking\Contracts\BookingDetails;
use App\Modules\Booking\Contracts\BookingPayments;
use App\Modules\Booking\Contracts\HotelStats;
use App\Modules\Booking\Contracts\PlatformStats;
use App\Modules\Booking\Application\PlatformStatsQuery;
use App\Modules\Booking\Http\BookingController;
use App\Modules\Booking\Http\ManageBookingController;
use App\Modules\Booking\Infrastructure\BookingDetailsReader;
use App\Modules\Hotel\Domain\StaffRole;
use App\Modules\Hotel\Http\Middleware\AuthorizeHotel;
use App\Modules\Identity\Http\Middleware\Authenticate;

final class BookingModule implements Module
{
    public function register(Container $container): void
    {
        $container->bind(Availability::class, AvailabilityService::class);
        $container->bind(HotelStats::class, HotelStatsQuery::class);
        $container->bind(BookingPayments::class, BookingPaymentsAdapter::class);
        $container->bind(BookingDetails::class, BookingDetailsReader::class);
        $container->bind(PlatformStats::class, PlatformStatsQuery::class);
    }

    public function routes(Router $router): void
    {
        $router->group('', [Authenticate::class], function (Router $r): void {
            $r->get('/book/{roomType}', [BookingController::class, 'checkout'], 'bookings.checkout');
            $r->get('/book/{roomType}/quote', [BookingController::class, 'quote'], 'bookings.quote');
            $r->post('/bookings', [BookingController::class, 'store'], 'bookings.store')
                ->middleware(Throttle::class . ':booking,20,600');
            $r->get('/account/bookings', [BookingController::class, 'index'], 'bookings.index');
            $r->get('/bookings/{reference}', [BookingController::class, 'show'], 'bookings.show');
            $r->post('/bookings/{reference}/cancel', [BookingController::class, 'cancel'], 'bookings.cancel');
        });

        $operate = AuthorizeHotel::class . ':' . StaffRole::OPERATE_BOOKINGS;
        $router->group('/manage/hotels/{hotel}', [Authenticate::class, $operate], function (Router $r): void {
            $r->get('/front-desk', [ManageBookingController::class, 'frontDesk'], 'manage.front-desk');
            $r->get('/bookings', [ManageBookingController::class, 'index'], 'manage.bookings.index');
            $r->get('/bookings/{booking}', [ManageBookingController::class, 'show'], 'manage.bookings.show');
            $r->post('/bookings/{booking}/status', [ManageBookingController::class, 'transition'], 'manage.bookings.transition');
        });
    }

    public function listeners(EventDispatcher $events): void
    {
    }

    public function commands(Container $container): array
    {
        return [
            'bookings:expire-holds' => static function () use ($container): int {
                $count = $container->get(BookingService::class)->expireHolds();
                echo "Released {$count} expired hold(s).\n";

                return 0;
            },
            'bookings:mark-no-shows' => static function () use ($container): int {
                $count = $container->get(BookingService::class)->markNoShows();
                echo "Marked {$count} booking(s) as no-show.\n";

                return 0;
            },
        ];
    }
}
