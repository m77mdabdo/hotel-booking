<?php

declare(strict_types=1);

namespace Tests\Integration;

use Tests\Support\AppTestCase;

/**
 * Guards performance at scale: the hot queries must use an index, never a full table scan.
 * Runs EXPLAIN on the same SQL shapes the repositories use.
 */
final class QueryPlanTest extends AppTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $hotel = $this->factory->hotel();
        $type = $this->factory->roomType($hotel, rooms: 5);
        $this->factory->reserve($this->factory->user('plan@example.test'), $type, '2026-03-20', '2026-03-22');
        $this->factory->user();
        $this->db->select('ANALYZE TABLE hotels, rooms, room_types, room_nights, bookings');
    }

    /** @return iterable<string, array{0: string, 1: list<mixed>, 2: string}> */
    public static function hotQueries(): iterable
    {
        yield 'room night lock lookup' => [
            'SELECT 1 FROM room_nights n WHERE n.room_id = ? AND n.night >= ? AND n.night < ?', [1, '2026-03-20', '2026-03-22'], 'n',
        ];
        yield 'free rooms of a type' => [
            "SELECT r.id FROM rooms r WHERE r.room_type_id = ? AND r.status = 'available'", [1], 'r',
        ];
        yield 'guest bookings page' => [
            'SELECT id FROM bookings WHERE user_id = ? ORDER BY id DESC LIMIT 10', [1], 'bookings',
        ];
        yield 'hotel arrivals' => [
            "SELECT id FROM bookings WHERE hotel_id = ? AND check_in = ?", [1, '2026-03-20'], 'bookings',
        ];
        yield 'expired holds sweep' => [
            "SELECT id FROM bookings WHERE status = 'pending' AND expires_at < ? ORDER BY expires_at LIMIT 500", ['2026-03-10 10:00:00'], 'bookings',
        ];
        yield 'city search' => [
            "SELECT id FROM hotels h WHERE h.status = 'active' AND h.city = ? ORDER BY h.id DESC LIMIT 13", ['Riyadh'], 'h',
        ];
        yield 'login by email' => [
            'SELECT id, name FROM users WHERE email = ?', ['plan@example.test'], 'users',
        ];
    }

    public function testHotQueriesUseAnIndex(): void
    {
        foreach (self::hotQueries() as $name => [$sql, $bindings, $table]) {
            $plan = $this->db->select('EXPLAIN ' . $sql, $bindings);
            $row = null;
            foreach ($plan as $candidate) {
                if ($candidate['table'] === $table) {
                    $row = $candidate;
                }
            }
            self::assertNotNull($row, "{$name}: table {$table} missing from plan");
            self::assertNotSame('ALL', $row['type'], "{$name} does a full table scan: " . json_encode($plan));
            self::assertNotEmpty($row['key'], "{$name} uses no index: " . json_encode($plan));
        }
    }
}
