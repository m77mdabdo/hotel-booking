<?php

declare(strict_types=1);

namespace App\Modules\Billing\Listeners;

use App\Core\Events\Listener;
use App\Modules\Billing\Application\InvoiceService;
use App\Modules\Booking\Contracts\BookingDetails;
use App\Modules\Booking\Events\BookingStatusChanged;

/**
 * When an invoice is issued: an online booking when its payment is confirmed; a pay-at-hotel
 * booking at check-out. A cancelled booking that was already invoiced gets a credit note.
 */
final class IssueInvoices implements Listener
{
    public function __construct(private readonly InvoiceService $invoices, private readonly BookingDetails $bookings)
    {
    }

    public function handle(object $event): void
    {
        if (!$event instanceof BookingStatusChanged) {
            return;
        }
        if ($event->to === 'cancelled') {
            $this->invoices->creditFor($event->bookingId);

            return;
        }
        $booking = $this->bookings->find($event->bookingId);
        if ($booking === null) {
            return;
        }
        if ($event->to === 'checked_out' || ($event->to === 'confirmed' && $booking->paymentStatus === 'paid')) {
            $this->invoices->issueFor($booking->id);
        }
    }
}
