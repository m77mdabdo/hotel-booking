<?php

declare(strict_types=1);

namespace App\Modules\Hotel\Contracts;

use App\Modules\Hotel\Domain\Hotel;
use App\Modules\Hotel\Domain\HotelStatus;

/** Platform-level hotel operations used by the Admin module. */
interface HotelAdministration
{
    /** @return list<Hotel> */
    public function list(?string $status, ?int $beforeId, int $limit): array;

    /** @return array<string, int> */
    public function countByStatus(): array;

    public function changeStatus(int $hotelId, HotelStatus $status, int $actorId): ?Hotel;
}
