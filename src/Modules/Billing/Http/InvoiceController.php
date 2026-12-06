<?php

declare(strict_types=1);

namespace App\Modules\Billing\Http;

use App\Core\Http\HttpException;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\View\View;
use App\Modules\Billing\Application\InvoiceService;
use App\Modules\Booking\Contracts\BookingDetails;
use App\Modules\Identity\Contracts\CurrentUser;

final class InvoiceController
{
    public function __construct(
        private readonly View $view,
        private readonly InvoiceService $invoices,
        private readonly BookingDetails $bookings,
        private readonly CurrentUser $auth,
    ) {
    }

    /** The guest's own invoice (or credit note) for a booking. */
    public function guest(Request $request, string $reference, string $id): Response
    {
        $booking = $this->bookings->findByReference($reference);
        $invoice = $this->invoices->find((int) $id);
        if ($booking === null || $invoice === null || $booking->userId !== $this->auth->require()->id || (int) $invoice['booking_id'] !== $booking->id) {
            throw HttpException::notFound();
        }

        return $this->render($invoice, $booking->reference);
    }

    public function hotelIndex(Request $request, string $hotelId): Response
    {
        $hotel = $request->attribute('hotelModel');
        $month = (new \DateTimeImmutable('now'))->format('Y-m');

        return Response::html($this->view->render('manage/invoices', [
            'hotel' => $hotel,
            'role' => $request->attribute('staffRole'),
            'invoices' => $this->invoices->forHotel($hotel->id),
            'month' => $this->invoices->totals($hotel->id, $month),
        ]));
    }

    public function hotelShow(Request $request, string $hotelId, string $id): Response
    {
        $hotel = $request->attribute('hotelModel');
        $invoice = $this->invoices->find((int) $id);
        if ($invoice === null || (int) $invoice['hotel_id'] !== $hotel->id) {
            throw HttpException::notFound();
        }

        return $this->render($invoice, null);
    }

    /** @param array<string, mixed> $invoice */
    private function render(array $invoice, ?string $reference): Response
    {
        $booking = $this->bookings->find((int) $invoice['booking_id']);

        return Response::html($this->view->render('invoices/show', ['invoice' => $invoice, 'booking' => $booking, 'reference' => $reference]));
    }
}
