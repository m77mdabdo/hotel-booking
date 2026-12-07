<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application;

use App\Core\Database\Connection;
use App\Modules\Booking\Contracts\PlatformStats;
use DateTimeImmutable;

final class PlatformStatsQuery implements PlatformStats
{
    public function __construct(private readonly Connection $db)
    {
    }

    public function last30Days(DateTimeImmutable $now): array
    {
        $row = $this->db->selectOne(
            "SELECT COUNT(*) AS bookings,
                    SUM(CASE WHEN status IN ('confirmed', 'checked_in', 'checked_out') THEN total_amount ELSE 0 END) AS revenue,
                    SUM(status = 'cancelled') AS cancelled
             FROM bookings WHERE created_at >= ?",
            [$now->modify('-30 days')->format('Y-m-d H:i:s')],
            true,
        ) ?? [];

        return [
            'bookings_30d' => (int) ($row['bookings'] ?? 0),
            'revenue_30d' => (int) ($row['revenue'] ?? 0),
            'cancelled_30d' => (int) ($row['cancelled'] ?? 0),
        ];
    }
}
