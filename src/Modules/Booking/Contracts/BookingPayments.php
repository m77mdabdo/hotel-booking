<?php

declare(strict_types=1);

namespace App\Modules\Booking\Contracts;

use App\Modules\Booking\Domain\Booking;

/** What the Payment module may do with bookings. */
interface BookingPayments
{
    /** A pending online booking of this user that can still be paid, or null. */
    public function payableBooking(string $reference, int $userId): ?Booking;

    public function find(int $bookingId): ?Booking;

    /** Marks the booking paid + confirmed. Throws BookingRuleViolation when it can no longer be honoured. */
    public function confirmPayment(int $bookingId): Booking;

    public function markRefunded(int $bookingId): void;
}
