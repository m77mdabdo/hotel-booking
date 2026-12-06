<?php

declare(strict_types=1);

namespace App\Modules\Hotel\Contracts;

/** Who works at a hotel — used to address notifications and webhooks. */
interface HotelDirectory
{
    public function name(int $hotelId): ?string;

    public function ownerId(int $hotelId): ?int;

    /** @return list<int> user ids of every staff member (owner, managers, receptionists) */
    public function staffUserIds(int $hotelId): array;
}
