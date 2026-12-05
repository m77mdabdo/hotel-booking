<?php

declare(strict_types=1);

namespace App\Modules\System\Database;

use App\Core\Database\Connection;
use App\Modules\Booking\Application\AvailabilityService;
use App\Modules\Booking\Domain\Stay;

/**
 * `php bin/console db:bench` — times the hot read paths against the current database
 * (no cache) and prints p50/p95 in milliseconds. Use it after seeding large data sets.
 */
final class Benchmark
{
    public function __construct(private readonly Connection $db, private readonly AvailabilityService $availability)
    {
    }

    public function run(int $iterations = 200): string
    {
        $cities = array_column($this->db->select("SELECT DISTINCT city FROM hotels WHERE status = 'active' LIMIT 20"), 'city');
        $hotelIds = array_map('intval', array_column($this->db->select("SELECT id FROM hotels WHERE status = 'active' LIMIT 200"), 'id'));
        if ($cities === [] || $hotelIds === []) {
            return 'No active hotels — run db:seed first.';
        }

        $stay = static function (): Stay {
            $in = (new \DateTimeImmutable('today'))->modify('+' . random_int(1, 120) . ' days');

            return new Stay($in, $in->modify('+' . random_int(1, 5) . ' days'));
        };

        $results = [
            'search (city + dates)' => $this->time($iterations, fn () => $this->availability->searchHotels($cities[array_rand($cities)], $stay(), 2, null, 13)),
            'hotel availability by type' => $this->time($iterations, fn () => $this->availability->freeRoomsByType($hotelIds[array_rand($hotelIds)], $stay())),
        ];

        $lines = [sprintf('%-30s %8s %8s   (%d runs each)', 'query', 'p50 ms', 'p95 ms', $iterations)];
        foreach ($results as $name => [$p50, $p95]) {
            $lines[] = sprintf('%-30s %8.2f %8.2f', $name, $p50, $p95);
        }
        $lines[] = sprintf('rows: hotels=%d rooms=%d bookings=%d room_nights=%d',
            $this->db->scalar('SELECT COUNT(*) FROM hotels'),
            $this->db->scalar('SELECT COUNT(*) FROM rooms'),
            $this->db->scalar('SELECT COUNT(*) FROM bookings'),
            $this->db->scalar('SELECT COUNT(*) FROM room_nights'));

        return implode(PHP_EOL, $lines);
    }

    /** @return array{0: float, 1: float} */
    private function time(int $iterations, \Closure $work): array
    {
        $samples = [];
        for ($i = 0; $i < $iterations; $i++) {
            $start = hrtime(true);
            $work();
            $samples[] = (hrtime(true) - $start) / 1e6;
        }
        sort($samples);

        return [$samples[(int) floor(0.5 * (count($samples) - 1))], $samples[(int) floor(0.95 * (count($samples) - 1))]];
    }
}
