<?php

declare(strict_types=1);

namespace App\Modules\Hotel\Infrastructure;

use App\Core\Database\Connection;
use App\Core\Support\Clock;
use App\Modules\Hotel\Domain\Room;
use PDOException;

final class PdoRoomRepository
{
    public function __construct(private readonly Connection $db, private readonly Clock $clock)
    {
    }

    /** @return list<Room> */
    public function forHotel(int $hotelId, ?int $roomTypeId = null): array
    {
        $bindings = [$hotelId];
        $filter = '';
        if ($roomTypeId !== null) {
            $filter = ' AND r.room_type_id = ?';
            $bindings[] = $roomTypeId;
        }

        $rows = $this->db->select(
            'SELECT r.*, rt.name AS room_type_name FROM rooms r JOIN room_types rt ON rt.id = r.room_type_id
             WHERE r.hotel_id = ?' . $filter . ' ORDER BY LENGTH(r.number), r.number',
            $bindings,
        );

        return array_map(Room::fromRow(...), $rows);
    }

    /**
     * Creates rooms; numbers that already exist in the hotel are skipped.
     *
     * @param list<string> $numbers
     * @return array{created: list<string>, skipped: list<string>}
     */
    public function createMany(int $hotelId, int $roomTypeId, array $numbers, ?int $floor): array
    {
        $result = ['created' => [], 'skipped' => []];
        $now = $this->clock->now()->format('Y-m-d H:i:s');

        foreach ($numbers as $number) {
            try {
                $this->db->insert('rooms', [
                    'hotel_id' => $hotelId,
                    'room_type_id' => $roomTypeId,
                    'number' => $number,
                    'floor' => $floor,
                    'status' => 'available',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $result['created'][] = $number;
            } catch (PDOException $e) {
                if (!Connection::isUniqueViolation($e)) {
                    throw $e;
                }
                $result['skipped'][] = $number;
            }
        }

        return $result;
    }

    public function updateStatus(int $hotelId, int $roomId, string $status): bool
    {
        return $this->db->execute(
            'UPDATE rooms SET status = ?, updated_at = ? WHERE id = ? AND hotel_id = ?',
            [$status, $this->clock->now()->format('Y-m-d H:i:s'), $roomId, $hotelId],
        ) > 0;
    }
}
