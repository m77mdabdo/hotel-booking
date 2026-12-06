<?php

declare(strict_types=1);

namespace App\Modules\Hotel\Events;

/** Fired when hotel details, room types or rooms change — used for cache invalidation and audit. */
final class HotelInventoryChanged
{
    /** @param array<string, mixed> $meta */
    public function __construct(
        public readonly int $hotelId,
        public readonly string $action,
        public readonly string $subjectType,
        public readonly int $subjectId,
        public readonly ?int $actorId,
        public readonly array $meta = [],
    ) {
    }
}
