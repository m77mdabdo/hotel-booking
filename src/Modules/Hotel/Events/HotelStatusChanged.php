<?php

declare(strict_types=1);

namespace App\Modules\Hotel\Events;

final class HotelStatusChanged
{
    public function __construct(
        public readonly int $hotelId,
        public readonly string $from,
        public readonly string $to,
        public readonly ?int $actorId,
    ) {
    }
}
