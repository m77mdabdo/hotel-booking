<?php

declare(strict_types=1);

namespace App\Modules\Booking\Events;

final class BookingCancelled
{
    public function __construct(
        public readonly int $bookingId,
        public readonly int $hotelId,
        public readonly ?int $actorId = null,
    ) {
    }
}
