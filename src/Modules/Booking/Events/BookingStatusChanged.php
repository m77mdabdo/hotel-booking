<?php

declare(strict_types=1);

namespace App\Modules\Booking\Events;

final class BookingStatusChanged
{
    public function __construct(
        public readonly int $bookingId,
        public readonly int $hotelId,
        public readonly string $from,
        public readonly string $to,
        public readonly ?int $actorId = null,
    ) {
    }
}
