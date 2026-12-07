<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application;

use App\Core\Support\Clock;
use App\Modules\Booking\Contracts\BookingPayments;
use App\Modules\Booking\Domain\Booking;
use App\Modules\Booking\Domain\PaymentMethod;
use App\Modules\Booking\Infrastructure\PdoBookingRepository;

final class BookingPaymentsAdapter implements BookingPayments
{
    public function __construct(
        private readonly PdoBookingRepository $bookings,
        private readonly BookingService $service,
        private readonly Clock $clock,
    ) {
    }

    public function payableBooking(string $reference, int $userId): ?Booking
    {
        $booking = $this->bookings->findForUser($reference, $userId);

        return $booking !== null
            && $booking->paymentMethod === PaymentMethod::Online
            && $booking->paymentStatus === 'unpaid'
            && $booking->isAwaitingPayment($this->clock->now()) ? $booking : null;
    }

    public function find(int $bookingId): ?Booking
    {
        return $this->bookings->find($bookingId);
    }

    public function confirmPayment(int $bookingId): Booking
    {
        return $this->service->confirmPayment($bookingId);
    }

    public function markRefunded(int $bookingId): void
    {
        $this->service->markRefunded($bookingId);
    }
}
