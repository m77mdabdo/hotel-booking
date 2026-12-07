<?php

declare(strict_types=1);

namespace App\Modules\Payment\Application;

use App\Core\Events\Listener;
use App\Core\Log\Logger;
use App\Modules\Booking\Events\BookingCancelled;

/** When a paid booking is cancelled within the free-cancellation window, refund it. */
final class RefundCancelledBooking implements Listener
{
    public function __construct(private readonly PaymentService $payments, private readonly Logger $logger)
    {
    }

    public function handle(object $event): void
    {
        if (!$event instanceof BookingCancelled) {
            return;
        }

        try {
            $this->payments->refundBooking($event->bookingId);
        } catch (\Throwable $e) {
            $this->logger->error('Automatic refund failed', ['booking_id' => $event->bookingId, 'error' => $e->getMessage()]);
        }
    }
}
