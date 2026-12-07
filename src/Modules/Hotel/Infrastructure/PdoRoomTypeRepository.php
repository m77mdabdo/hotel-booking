<?php

declare(strict_types=1);

namespace App\Modules\Hotel\Infrastructure;

use App\Core\Database\Connection;
use App\Core\Support\Clock;
use App\Modules\Hotel\Domain\RoomType;

final class PdoRoomTypeRepository
{
    public function __construct(private readonly Connection $db, private readonly Clock $clock)
    {
    }

    /** @return list<RoomType> With amenities and room counts, loaded in two queries (no N+1). */
    public function forHotel(int $hotelId, bool $onlyActive = false): array
    {
        $rows = $this->db->select(
            'SELECT rt.*, (SELECT COUNT(*) FROM rooms r WHERE r.room_type_id = rt.id AND r.status = \'available\') AS room_count
             FROM room_types rt WHERE rt.hotel_id = ?' . ($onlyActive ? ' AND rt.is_active = 1' : '') . '
             ORDER BY rt.base_price, rt.id',
            [$hotelId],
            $onlyActive,
        );
        if ($rows === []) {
            return [];
        }

        $amenities = $this->amenitiesFor(array_map(static fn (array $r) => (int) $r['id'], $rows));

        return array_map(static fn (array $r) => RoomType::fromRow($r, $amenities[(int) $r['id']] ?? []), $rows);
    }

    public function find(int $hotelId, int $id): ?RoomType
    {
        $row = $this->db->selectOne('SELECT * FROM room_types WHERE id = ? AND hotel_id = ?', [$id, $hotelId]);

        return $row === null ? null : RoomType::fromRow($row, $this->amenitiesFor([$id])[$id] ?? []);
    }

    /** @return array<string, mixed>|null raw row joined with its hotel, for the booking module */
    public function findForBooking(int $id): ?array
    {
        return $this->db->selectOne(
            'SELECT rt.id, rt.hotel_id, rt.name, rt.max_guests, rt.base_price, rt.is_active, rt.image,
                    h.name AS hotel_name, h.slug AS hotel_slug, h.status AS hotel_status, h.currency,
                    h.free_cancellation_hours, h.check_in_time
             FROM room_types rt JOIN hotels h ON h.id = rt.hotel_id WHERE rt.id = ?',
            [$id],
        );
    }

    /**
     * @param array<string, mixed> $data
     * @param list<int> $amenityIds
     */
    public function create(int $hotelId, array $data, array $amenityIds): int
    {
        return $this->db->transaction(function () use ($hotelId, $data, $amenityIds): int {
            $now = $this->now();
            $id = $this->db->insert('room_types', ['hotel_id' => $hotelId, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now] + $this->columns($data));
            $this->syncAmenities($id, $amenityIds);

            return $id;
        });
    }

    /**
     * @param array<string, mixed> $data
     * @param list<int> $amenityIds
     */
    public function update(int $hotelId, int $id, array $data, array $amenityIds): void
    {
        $this->db->transaction(function () use ($hotelId, $id, $data, $amenityIds): void {
            $columns = $this->columns($data) + ['updated_at' => $this->now()];
            $sets = implode(', ', array_map(fn (string $c) => $this->db->quoteIdentifier($c) . ' = ?', array_keys($columns)));
            $this->db->execute("UPDATE room_types SET {$sets} WHERE id = ? AND hotel_id = ?", [...array_values($columns), $id, $hotelId]);
            $this->syncAmenities($id, $amenityIds);
        });
    }

    public function setActive(int $hotelId, int $id, bool $active): void
    {
        $this->db->execute('UPDATE room_types SET is_active = ?, updated_at = ? WHERE id = ? AND hotel_id = ?', [$active ? 1 : 0, $this->now(), $id, $hotelId]);
    }

    /** @return list<array{id: int, code: string, name: string}> */
    public function allAmenities(): array
    {
        return array_map(
            static fn (array $r) => ['id' => (int) $r['id'], 'code' => (string) $r['code'], 'name' => (string) $r['name']],
            $this->db->select('SELECT id, code, name FROM amenities ORDER BY name', [], true),
        );
    }

    /**
     * @param list<int> $roomTypeIds
     * @return array<int, list<array{code: string, name: string}>>
     */
    private function amenitiesFor(array $roomTypeIds): array
    {
        $placeholders = implode(',', array_fill(0, count($roomTypeIds), '?'));
        $rows = $this->db->select(
            "SELECT rta.room_type_id, a.id, a.code, a.name FROM room_type_amenity rta
             JOIN amenities a ON a.id = rta.amenity_id WHERE rta.room_type_id IN ({$placeholders}) ORDER BY a.name",
            $roomTypeIds,
        );

        $grouped = [];
        foreach ($rows as $row) {
            $grouped[(int) $row['room_type_id']][] = ['id' => (int) $row['id'], 'code' => (string) $row['code'], 'name' => (string) $row['name']];
        }

        return $grouped;
    }

    /** @param list<int> $amenityIds */
    private function syncAmenities(int $roomTypeId, array $amenityIds): void
    {
        $this->db->execute('DELETE FROM room_type_amenity WHERE room_type_id = ?', [$roomTypeId]);
        foreach (array_unique($amenityIds) as $amenityId) {
            $this->db->execute(
                'INSERT INTO room_type_amenity (room_type_id, amenity_id) SELECT ?, id FROM amenities WHERE id = ?',
                [$roomTypeId, $amenityId],
            );
        }
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function columns(array $data): array
    {
        $allowed = ['name', 'name_ar', 'description', 'max_guests', 'beds', 'size_sqm', 'view', 'base_price', 'image'];

        return array_intersect_key($data, array_flip($allowed));
    }

    private function now(): string
    {
        return $this->clock->now()->format('Y-m-d H:i:s');
    }
}
