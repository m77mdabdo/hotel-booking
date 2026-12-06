<?php

declare(strict_types=1);

namespace App\Modules\Booking\Infrastructure;

use App\Core\Database\Connection;
use App\Modules\Booking\Domain\Booking;
use App\Modules\Booking\Domain\BookingStatus;
use App\Modules\Booking\Domain\Stay;

final class PdoBookingRepository
{
    private const SELECT = 'SELECT b.*, h.name AS hotel_name, h.slug AS hotel_slug, h.free_cancellation_hours, h.check_in_time,
                                   rt.name AS room_type_name, r.number AS room_number
                            FROM bookings b
                            JOIN hotels h ON h.id = b.hotel_id
                            JOIN room_types rt ON rt.id = b.room_type_id
                            JOIN rooms r ON r.id = b.room_id';

    public function __construct(private readonly Connection $db)
    {
    }

    public function find(int $id): ?Booking
    {
        return $this->one(self::SELECT . ' WHERE b.id = ?', [$id]);
    }

    public function findForUser(string $reference, int $userId): ?Booking
    {
        return $this->one(self::SELECT . ' WHERE b.reference = ? AND b.user_id = ?', [$reference, $userId]);
    }

    public function findByReference(string $reference): ?Booking
    {
        return $this->one(self::SELECT . ' WHERE b.reference = ?', [$reference]);
    }

    /** @return list<array{name: string, pricing: string, unit_price: int, quantity: int, amount: int}> */
    public function extras(int $bookingId): array
    {
        return array_map(static fn (array $r) => [
            'name' => (string) $r['name'],
            'pricing' => (string) $r['pricing'],
            'unit_price' => (int) $r['unit_price'],
            'quantity' => (int) $r['quantity'],
            'amount' => (int) $r['amount'],
        ], $this->db->select('SELECT name, pricing, unit_price, quantity, amount FROM booking_extras WHERE booking_id = ? ORDER BY id', [$bookingId]));
    }

    /** @return list<Booking> */
    public function group(string $groupReference): array
    {
        return $this->many(self::SELECT . ' WHERE b.group_reference = ? ORDER BY b.id', [$groupReference]);
    }

    public function findForHotel(int $hotelId, int $id): ?Booking
    {
        return $this->one(self::SELECT . ' WHERE b.id = ? AND b.hotel_id = ?', [$id, $hotelId]);
    }

    public function findByIdempotencyKey(int $userId, string $key): ?Booking
    {
        return $this->one(self::SELECT . ' WHERE b.user_id = ? AND b.idempotency_key = ?', [$userId, $key]);
    }

    /** @param array<string, mixed> $values */
    public function insert(array $values): int
    {
        return $this->db->insert('bookings', $values);
    }

    /** Locks every night of the stay for the room. Throws a unique violation when any night is taken. */
    public function lockNights(int $roomId, int $bookingId, Stay $stay): void
    {
        $nights = $stay->nightDates();
        $placeholders = implode(', ', array_fill(0, count($nights), '(?, ?, ?)'));
        $bindings = [];
        foreach ($nights as $night) {
            array_push($bindings, $roomId, $night, $bookingId);
        }

        $this->db->execute("INSERT INTO room_nights (room_id, night, booking_id) VALUES {$placeholders}", $bindings);
    }

    public function releaseNights(int $bookingId, ?string $fromNight = null): void
    {
        if ($fromNight === null) {
            $this->db->execute('DELETE FROM room_nights WHERE booking_id = ?', [$bookingId]);

            return;
        }
        $this->db->execute('DELETE FROM room_nights WHERE booking_id = ? AND night >= ?', [$bookingId, $fromNight]);
    }

    /**
     * Compare-and-set status change: only succeeds if the booking is still in $from.
     *
     * @param array<string, mixed> $extra additional columns to set
     */
    public function transition(int $id, BookingStatus $from, BookingStatus $to, string $now, array $extra = []): bool
    {
        $columns = ['status' => $to->value, 'updated_at' => $now] + $extra;
        $sets = implode(', ', array_map(fn (string $c) => $this->db->quoteIdentifier($c) . ' = ?', array_keys($columns)));

        return $this->db->execute(
            "UPDATE bookings SET {$sets} WHERE id = ? AND status = ?",
            [...array_values($columns), $id, $from->value],
        ) === 1;
    }

    /** @return list<int> */
    public function expiredHoldIds(string $now, int $limit): array
    {
        $rows = $this->db->select(
            "SELECT id FROM bookings WHERE status = 'pending' AND expires_at < ? ORDER BY expires_at LIMIT ?",
            [$now, $limit],
        );

        return array_map(static fn (array $r) => (int) $r['id'], $rows);
    }

    /** @return list<int> confirmed bookings whose check-in day has passed */
    public function noShowCandidateIds(string $today, int $limit): array
    {
        $rows = $this->db->select(
            "SELECT id FROM bookings WHERE status = 'confirmed' AND check_in < ? ORDER BY check_in LIMIT ?",
            [$today, $limit],
        );

        return array_map(static fn (array $r) => (int) $r['id'], $rows);
    }

    /** @return list<Booking> newest first, keyset paginated */
    public function forUser(int $userId, ?int $beforeId, int $limit): array
    {
        $sql = self::SELECT . ' WHERE b.user_id = ?' . ($beforeId !== null ? ' AND b.id < ?' : '') . ' ORDER BY b.id DESC LIMIT ?';
        $bindings = $beforeId !== null ? [$userId, $beforeId, $limit] : [$userId, $limit];

        return $this->many($sql, $bindings);
    }

    /**
     * @param array{status?: ?string, date?: ?string, q?: ?string} $filters
     * @return list<Booking>
     */
    public function forHotel(int $hotelId, array $filters, ?int $beforeId, int $limit): array
    {
        $where = ['b.hotel_id = ?'];
        $bindings = [$hotelId];

        if (!empty($filters['status'])) {
            $where[] = 'b.status = ?';
            $bindings[] = $filters['status'];
        }
        if (!empty($filters['date'])) {
            // Bookings in-house on that date: check_in <= date < check_out
            $where[] = 'b.check_in <= ? AND b.check_out > ?';
            $bindings[] = $filters['date'];
            $bindings[] = $filters['date'];
        }
        if (!empty($filters['q'])) {
            $where[] = '(b.reference = ? OR b.guest_email = ? OR b.guest_name LIKE ?)';
            $bindings[] = strtoupper($filters['q']);
            $bindings[] = strtolower($filters['q']);
            $bindings[] = str_replace(['%', '_'], ['\%', '\_'], $filters['q']) . '%';
        }
        if ($beforeId !== null) {
            $where[] = 'b.id < ?';
            $bindings[] = $beforeId;
        }
        $bindings[] = $limit;

        return $this->many(self::SELECT . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY b.id DESC LIMIT ?', $bindings);
    }

    /** @return list<Booking> */
    public function arrivals(int $hotelId, string $date): array
    {
        return $this->many(
            self::SELECT . " WHERE b.hotel_id = ? AND b.check_in = ? AND b.status IN ('confirmed', 'pending') ORDER BY b.guest_name",
            [$hotelId, $date],
        );
    }

    /** @return list<Booking> */
    public function departures(int $hotelId, string $date): array
    {
        return $this->many(
            self::SELECT . " WHERE b.hotel_id = ? AND b.check_out = ? AND b.status = 'checked_in' ORDER BY b.guest_name",
            [$hotelId, $date],
        );
    }

    /** @param list<mixed> $bindings */
    private function one(string $sql, array $bindings): ?Booking
    {
        $row = $this->db->selectOne($sql, $bindings);

        return $row === null ? null : Booking::fromRow($row);
    }

    /**
     * @param list<mixed> $bindings
     * @return list<Booking>
     */
    private function many(string $sql, array $bindings): array
    {
        return array_map(Booking::fromRow(...), $this->db->select($sql, $bindings));
    }
}
