<?php

declare(strict_types=1);

namespace App\Modules\Hotel;

use App\Core\Application;
use App\Core\Container;
use App\Core\Events\EventDispatcher;
use App\Core\Http\Router;
use App\Core\Module;
use App\Modules\Hotel\Application\CatalogService;
use App\Modules\Hotel\Application\HotelAccessService;
use App\Modules\Hotel\Application\HotelAdministrationService;
use App\Modules\Hotel\Application\ImageStorage;
use App\Modules\Hotel\Application\InvalidateCatalogCache;
use App\Modules\Hotel\Contracts\HotelAccess;
use App\Modules\Hotel\Contracts\HotelAdministration;
use App\Modules\Hotel\Contracts\HotelCatalog;
use App\Modules\Hotel\Contracts\HotelDirectory;
use App\Modules\Hotel\Application\HotelDirectoryService;
use App\Modules\Hotel\Domain\StaffRole;
use App\Modules\Hotel\Events\HotelInventoryChanged;
use App\Modules\Hotel\Events\HotelStatusChanged;
use App\Modules\Hotel\Http\HomeController;
use App\Modules\Hotel\Http\HotelController;
use App\Modules\Hotel\Http\ManageExtrasController;
use App\Modules\Hotel\Http\ManageHotelController;
use App\Modules\Hotel\Http\ManageRoomController;
use App\Modules\Hotel\Http\ManageRoomTypeController;
use App\Modules\Hotel\Http\ManageStaffController;
use App\Modules\Hotel\Http\Middleware\AuthorizeHotel;
use App\Modules\Identity\Http\Middleware\Authenticate;

final class HotelModule implements Module
{
    public function register(Container $container): void
    {
        $container->bind(HotelAccess::class, HotelAccessService::class);
        $container->bind(HotelCatalog::class, CatalogService::class);
        $container->bind(\App\Modules\Hotel\Contracts\ExtrasCatalog::class, \App\Modules\Hotel\Application\ExtrasService::class);
        $container->bind(HotelAdministration::class, HotelAdministrationService::class);
        $container->bind(HotelDirectory::class, HotelDirectoryService::class);
        $container->set(ImageStorage::class, fn (Container $c) => new ImageStorage($c->get(Application::class)->basePath('public')));
    }

    public function routes(Router $router): void
    {
        $router->get('/', [HomeController::class, 'index'], 'home');
        $router->get('/hotels', [HotelController::class, 'index'], 'hotels.index');
        $router->get('/hotels/{slug}', [HotelController::class, 'show'], 'hotels.show');

        $can = static fn (string $ability): string => AuthorizeHotel::class . ':' . $ability;

        $router->group('/manage', [Authenticate::class], function (Router $r) use ($can): void {
            $r->get('/', [ManageHotelController::class, 'index'], 'manage.index');
            $r->get('/hotels/new', [ManageHotelController::class, 'create'], 'manage.hotels.create');
            $r->post('/hotels', [ManageHotelController::class, 'store'], 'manage.hotels.store');

            $r->get('/hotels/{hotel}', [ManageHotelController::class, 'show'], 'manage.hotels.show')->middleware($can(StaffRole::VIEW));
            $r->get('/hotels/{hotel}/edit', [ManageHotelController::class, 'edit'], 'manage.hotels.edit')->middleware($can(StaffRole::EDIT_HOTEL));
            $r->put('/hotels/{hotel}', [ManageHotelController::class, 'update'], 'manage.hotels.update')->middleware($can(StaffRole::EDIT_HOTEL));

            $r->get('/hotels/{hotel}/room-types', [ManageRoomTypeController::class, 'index'], 'manage.room-types.index')->middleware($can(StaffRole::VIEW));
            $r->get('/hotels/{hotel}/room-types/new', [ManageRoomTypeController::class, 'create'], 'manage.room-types.create')->middleware($can(StaffRole::MANAGE_INVENTORY));
            $r->post('/hotels/{hotel}/room-types', [ManageRoomTypeController::class, 'store'], 'manage.room-types.store')->middleware($can(StaffRole::MANAGE_INVENTORY));
            $r->get('/hotels/{hotel}/room-types/{roomType}/edit', [ManageRoomTypeController::class, 'edit'], 'manage.room-types.edit')->middleware($can(StaffRole::MANAGE_INVENTORY));
            $r->put('/hotels/{hotel}/room-types/{roomType}', [ManageRoomTypeController::class, 'update'], 'manage.room-types.update')->middleware($can(StaffRole::MANAGE_INVENTORY));
            $r->post('/hotels/{hotel}/room-types/{roomType}/toggle', [ManageRoomTypeController::class, 'toggle'], 'manage.room-types.toggle')->middleware($can(StaffRole::MANAGE_INVENTORY));

            $r->get('/hotels/{hotel}/rooms', [ManageRoomController::class, 'index'], 'manage.rooms.index')->middleware($can(StaffRole::VIEW));
            $r->post('/hotels/{hotel}/rooms', [ManageRoomController::class, 'store'], 'manage.rooms.store')->middleware($can(StaffRole::MANAGE_INVENTORY));
            $r->put('/hotels/{hotel}/rooms/{room}/status', [ManageRoomController::class, 'updateStatus'], 'manage.rooms.status')->middleware($can(StaffRole::OPERATE_BOOKINGS));

            $r->get('/hotels/{hotel}/extras', [ManageExtrasController::class, 'index'], 'manage.extras')->middleware($can(StaffRole::VIEW));
            $r->post('/hotels/{hotel}/extras', [ManageExtrasController::class, 'store'], 'manage.extras.store')->middleware($can(StaffRole::MANAGE_INVENTORY));
            $r->post('/hotels/{hotel}/extras/{id}/toggle', [ManageExtrasController::class, 'toggle'], 'manage.extras.toggle')->middleware($can(StaffRole::MANAGE_INVENTORY));
            $r->delete('/hotels/{hotel}/extras/{id}', [ManageExtrasController::class, 'destroy'], 'manage.extras.destroy')->middleware($can(StaffRole::MANAGE_INVENTORY));

            $r->get('/hotels/{hotel}/staff', [ManageStaffController::class, 'index'], 'manage.staff.index')->middleware($can(StaffRole::MANAGE_STAFF));
            $r->post('/hotels/{hotel}/staff', [ManageStaffController::class, 'store'], 'manage.staff.store')->middleware($can(StaffRole::MANAGE_STAFF));
            $r->delete('/hotels/{hotel}/staff/{user}', [ManageStaffController::class, 'destroy'], 'manage.staff.destroy')->middleware($can(StaffRole::MANAGE_STAFF));
        });
    }

    public function listeners(EventDispatcher $events): void
    {
        $events->listen(HotelInventoryChanged::class, InvalidateCatalogCache::class);
        $events->listen(HotelStatusChanged::class, InvalidateCatalogCache::class);
    }

    public function commands(Container $container): array
    {
        return [];
    }
}
