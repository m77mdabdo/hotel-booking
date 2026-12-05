<?php

declare(strict_types=1);

namespace App\Modules\Booking\Contracts;

use DateTimeImmutable;

interface PlatformStats
{
    /** @return array{bookings_30d: int, revenue_30d: int, cancelled_30d: int} */
    public function last30Days(DateTimeImmutable $now): array;
}
