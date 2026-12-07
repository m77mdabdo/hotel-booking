<?php

declare(strict_types=1);

namespace App\Modules\Billing;

use App\Core\Container;
use App\Core\Events\EventDispatcher;
use App\Core\Http\Router;
use App\Core\Module;
use App\Modules\Billing\Http\InvoiceController;
use App\Modules\Billing\Listeners\IssueInvoices;
use App\Modules\Booking\Events\BookingStatusChanged;
use App\Modules\Hotel\Domain\StaffRole;
use App\Modules\Hotel\Http\Middleware\AuthorizeHotel;
use App\Modules\Identity\Http\Middleware\Authenticate;

/** VAT invoices and credit notes for stays. */
final class BillingModule implements Module
{
    public function register(Container $container): void
    {
    }

    public function routes(Router $router): void
    {
        $router->get('/bookings/{reference}/invoices/{id}', [InvoiceController::class, 'guest'], 'invoices.guest')->middleware(Authenticate::class);
        $router->group('/manage/hotels/{hotel}/invoices', [Authenticate::class, AuthorizeHotel::class . ':' . StaffRole::VIEW], function (Router $r): void {
            $r->get('/', [InvoiceController::class, 'hotelIndex'], 'manage.invoices');
            $r->get('/{id}', [InvoiceController::class, 'hotelShow'], 'manage.invoices.show');
        });
    }

    public function listeners(EventDispatcher $events): void
    {
        $events->listen(BookingStatusChanged::class, IssueInvoices::class);
    }

    public function commands(Container $container): array
    {
        return [];
    }
}
