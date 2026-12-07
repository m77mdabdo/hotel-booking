<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application;

use App\Core\Database\Connection;
use App\Modules\Booking\Contracts\HotelStats;
use DateTimeImmutable;

/**
 * Dashboard figures computed in SQL (aggregates in the database, not in PHP loops).
 * Bounded by check_out >= first day of month so it reads only recent rows via idx_bookings_hotel_checkout.
 */
final class HotelStatsQuery implements HotelStats
{
    public function __construct(private readonly Connection $db)
    {
    }

    public function snapshot(int $hotelId, DateTimeImmutable $today): array
    {
        $date = $today->format('Y-m-d');
        $monthStart = $today->format('Y-m-01');
        $nextMonth = $today->modify('first day of next month')->format('Y-m-d');

        $row = $this->db->selectOne(
            "SELECT
                SUM(b.check_in = ? AND b.status IN ('confirmed', 'pending')) AS arrivals,
                SUM(b.check_out = ? AND b.status = 'checked_in') AS departures,
                SUM(b.status = 'checked_in') AS in_house,
                SUM(b.status = 'pending') AS pending,
                SUM(CASE WHEN b.check_in >= ? AND b.check_in < ? AND b.status IN ('confirmed', 'checked_in', 'checked_out')
                         THEN b.total_amount ELSE 0 END) AS revenue_month
             FROM bookings b
             WHERE b.hotel_id = ? AND b.check_out >= ?",
            [$date, $date, $monthStart, $nextMonth, $hotelId, $monthStart],
        ) ?? [];

        $rooms = (int) $this->db->scalar("SELECT COUNT(*) FROM rooms WHERE hotel_id = ? AND status = 'available'", [$hotelId]);
        $occupied = (int) $this->db->scalar(
            'SELECT COUNT(*) FROM room_nights n JOIN rooms r ON r.id = n.room_id WHERE r.hotel_id = ? AND n.night = ?',
            [$hotelId, $date],
        );

        return [
            'arrivals' => (int) ($row['arrivals'] ?? 0),
            'departures' => (int) ($row['departures'] ?? 0),
            'in_house' => (int) ($row['in_house'] ?? 0),
            'pending' => (int) ($row['pending'] ?? 0),
            'revenue_month' => (int) ($row['revenue_month'] ?? 0),
            'rooms' => $rooms,
            'occupancy_pct' => $rooms > 0 ? (int) round($occupied / $rooms * 100) : 0,
        ];
    }
}
