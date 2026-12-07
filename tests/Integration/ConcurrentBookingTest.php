<?php

declare(strict_types=1);

namespace Tests\Integration;

use Tests\Support\AppTestCase;

/**
 * Proves ADR-002 with real parallelism: N separate PHP processes, each with its own DB
 * connection, try to book the same last room at the same instant. Exactly one may win.
 */
final class ConcurrentBookingTest extends AppTestCase
{
    private const WORKERS = 12;

    public function testOnlyOneOfManySimultaneousRequestsGetsTheLastRoom(): void
    {
        $results = $this->race(rooms: 1);

        self::assertSame(1, $results['booked'], 'exactly one booking must succeed');
        self::assertSame(self::WORKERS - 1, $results['full']);
        $this->assertNoNightSoldTwice();
    }

    public function testThreeRoomsAreSoldToExactlyThreeGuests(): void
    {
        $results = $this->race(rooms: 3);

        self::assertSame(3, $results['booked']);
        self::assertSame(3, (int) $this->db->scalar('SELECT COUNT(DISTINCT room_id) FROM bookings'));
        $this->assertNoNightSoldTwice();
    }

    /** @return array{booked: int, full: int} */
    private function race(int $rooms): array
    {
        $type = $this->factory->roomType($this->factory->hotel(), rooms: $rooms);
        $checkIn = (new \DateTimeImmutable('+10 days'))->format('Y-m-d');
        $checkOut = (new \DateTimeImmutable('+13 days'))->format('Y-m-d');
        $startAt = microtime(true) + 1.5;

        $processes = [];
        for ($i = 0; $i < self::WORKERS; $i++) {
            $user = $this->factory->user();
            $cmd = [PHP_BINARY, dirname(__DIR__) . '/Support/reserve-worker.php', (string) $type->id, (string) $user->id, $checkIn, $checkOut, (string) $startAt];
            $pipes = [];
            $processes[] = [proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes), $pipes];
        }

        $results = ['booked' => 0, 'full' => 0];
        foreach ($processes as [$process, $pipes]) {
            $out = trim((string) stream_get_contents($pipes[1]));
            $err = trim((string) stream_get_contents($pipes[2]));
            proc_close($process);
            self::assertContains($out, ['booked', 'full'], "worker failed: {$out} {$err}");
            $results[$out]++;
        }

        return $results;
    }

    private function assertNoNightSoldTwice(): void
    {
        $duplicates = $this->db->scalar(
            "SELECT COUNT(*) FROM (
                SELECT b.room_id, n.night FROM bookings b JOIN room_nights n ON n.booking_id = b.id
                WHERE b.status IN ('pending', 'confirmed', 'checked_in')
                GROUP BY b.room_id, n.night HAVING COUNT(*) > 1
            ) d",
        );
        self::assertSame(0, (int) $duplicates);
    }
}
