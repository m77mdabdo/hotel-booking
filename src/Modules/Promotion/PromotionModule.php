<?php

declare(strict_types=1);

namespace App\Modules\Promotion;

use App\Core\Container;
use App\Core\Events\EventDispatcher;
use App\Core\Http\Router;
use App\Core\Module;
use App\Modules\Booking\Events\BookingStatusChanged;
use App\Modules\Hotel\Domain\StaffRole;
use App\Modules\Hotel\Http\Middleware\AuthorizeHotel;
use App\Modules\Identity\Http\Middleware\Authenticate;
use App\Modules\Identity\Http\Middleware\RequirePlatformAdmin;
use App\Modules\Promotion\Application\LoyaltyService;
use App\Modules\Promotion\Application\PromotionService;
use App\Modules\Promotion\Contracts\LoyaltyWallet;
use App\Modules\Promotion\Contracts\Promotions;
use App\Modules\Promotion\Http\PromotionController;
use App\Modules\Promotion\Listeners\SettleRewards;

/** Promo codes (hotel and platform-wide) and Nuzul points. */
final class PromotionModule implements Module
{
    public function register(Container $container): void
    {
        $container->bind(Promotions::class, PromotionService::class);
        $container->set(LoyaltyWallet::class, fn (Container $c) => $c->get(LoyaltyService::class));
    }

    public function routes(Router $router): void
    {
        $manage = AuthorizeHotel::class . ':' . StaffRole::EDIT_HOTEL;
        $router->group('/manage/hotels/{hotel}/promotions', [Authenticate::class, $manage], function (Router $r): void {
            $r->get('/', [PromotionController::class, 'hotelIndex'], 'manage.promotions');
            $r->post('/', [PromotionController::class, 'hotelStore'], 'manage.promotions.store');
            $r->post('/{id}/toggle', [PromotionController::class, 'hotelToggle'], 'manage.promotions.toggle');
        });
        $router->group('/admin/promotions', [Authenticate::class, RequirePlatformAdmin::class], function (Router $r): void {
            $r->get('/', [PromotionController::class, 'adminIndex'], 'admin.promotions');
            $r->post('/', [PromotionController::class, 'adminStore'], 'admin.promotions.store');
            $r->post('/{id}/toggle', [PromotionController::class, 'adminToggle'], 'admin.promotions.toggle');
        });
        $router->get('/account/rewards', [PromotionController::class, 'rewards'], 'account.rewards')->middleware(Authenticate::class);
    }

    public function listeners(EventDispatcher $events): void
    {
        $events->listen(BookingStatusChanged::class, SettleRewards::class);
    }

    public function commands(Container $container): array
    {
        return [];
    }
}
