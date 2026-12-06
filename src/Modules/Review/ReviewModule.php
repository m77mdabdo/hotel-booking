<?php

declare(strict_types=1);

namespace App\Modules\Review;

use App\Core\Container;
use App\Core\Events\EventDispatcher;
use App\Core\Http\Router;
use App\Core\Module;
use App\Modules\Booking\Events\BookingStatusChanged;
use App\Modules\Hotel\Domain\StaffRole;
use App\Modules\Hotel\Http\Middleware\AuthorizeHotel;
use App\Modules\Identity\Http\Middleware\Authenticate;
use App\Modules\Identity\Http\Middleware\RequirePlatformAdmin;
use App\Modules\Review\Http\ReviewController;
use App\Modules\Review\Listeners\AskForReview;

/** Verified guest reviews, hotel replies and moderation by the platform team. */
final class ReviewModule implements Module
{
    public function register(Container $container): void
    {
    }

    public function routes(Router $router): void
    {
        $router->group('', [Authenticate::class], function (Router $r): void {
            $r->get('/bookings/{reference}/review', [ReviewController::class, 'create'], 'reviews.create');
            $r->post('/bookings/{reference}/review', [ReviewController::class, 'store'], 'reviews.store');
        });
        $router->group('/manage/hotels/{hotel}/reviews', [Authenticate::class, AuthorizeHotel::class . ':' . StaffRole::VIEW], function (Router $r): void {
            $r->get('/', [ReviewController::class, 'hotelIndex'], 'manage.reviews');
        });
        $router->post('/manage/hotels/{hotel}/reviews/{id}/reply', [ReviewController::class, 'reply'], 'manage.reviews.reply')
            ->middleware(Authenticate::class)->middleware(AuthorizeHotel::class . ':' . StaffRole::EDIT_HOTEL);
        $router->group('/admin/reviews', [Authenticate::class, RequirePlatformAdmin::class], function (Router $r): void {
            $r->get('/', [ReviewController::class, 'adminIndex'], 'admin.reviews');
            $r->post('/{id}/visibility', [ReviewController::class, 'adminToggle'], 'admin.reviews.toggle');
        });
    }

    public function listeners(EventDispatcher $events): void
    {
        $events->listen(BookingStatusChanged::class, AskForReview::class);
    }

    public function commands(Container $container): array
    {
        return [];
    }
}
