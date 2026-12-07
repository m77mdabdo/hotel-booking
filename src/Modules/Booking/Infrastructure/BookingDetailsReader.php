<?php

declare(strict_types=1);

namespace App\Modules\Booking\Infrastructure;

use App\Modules\Booking\Contracts\BookingDetails;
use App\Modules\Booking\Domain\Booking;

final class BookingDetailsReader implements BookingDetails
{
    public function __construct(private readonly PdoBookingRepository $bookings)
    {
    }

    public function find(int $bookingId): ?Booking
    {
        return $this->bookings->find($bookingId);
    }

    public function findByReference(string $reference): ?Booking
    {
        return $this->bookings->findByReference($reference);
    }

    public function extras(int $bookingId): array
    {
        return $this->bookings->extras($bookingId);
    }

    public function group(string $groupReference): array
    {
        return $this->bookings->group($groupReference);
    }
}
