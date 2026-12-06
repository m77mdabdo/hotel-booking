<?php

declare(strict_types=1);

namespace App\Modules\Booking\Contracts;

use App\Modules\Booking\Domain\Booking;

/** Read access to a single booking for side-effect modules (notifications, audit). */
interface BookingDetails
{
    public function find(int $bookingId): ?Booking;

    public function findByReference(string $reference): ?Booking;

    /** Add-on services booked with the stay. @return list<array{name: string, pricing: string, unit_price: int, quantity: int, amount: int}> */
    public function extras(int $bookingId): array;

    /** Other rooms of the same company booking (empty for a single room). @return list<Booking> */
    public function group(string $groupReference): array;
}
