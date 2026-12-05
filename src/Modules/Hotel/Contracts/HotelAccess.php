<?php

declare(strict_types=1);

namespace App\Modules\Hotel\Contracts;

use App\Modules\Hotel\Domain\StaffRole;

/** Answers "what can this user do in this hotel?" — used by Booking's back-office routes. */
interface HotelAccess
{
    /** Effective role; platform admins act as owner. Null = no access. */
    public function roleFor(int $userId, int $hotelId): ?StaffRole;
}
