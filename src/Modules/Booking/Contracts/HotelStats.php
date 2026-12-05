<?php

declare(strict_types=1);

namespace App\Modules\Booking\Contracts;

use DateTimeImmutable;

/** Figures for the hotel dashboard. */
interface HotelStats
{
    /**
     * @return array{arrivals: int, departures: int, in_house: int, occupancy_pct: int, rooms: int,
     *               revenue_month: int, pending: int}
     */
    public function snapshot(int $hotelId, DateTimeImmutable $today): array;
}
