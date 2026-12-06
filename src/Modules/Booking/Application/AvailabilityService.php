<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application;

use App\Core\Database\Connection;
use App\Modules\Booking\Contracts\Availability;
use App\Modules\Booking\Domain\Stay;

/**
 * All inventory reads. A room is free for a stay when it is "available" and has no row in
 * room_nights for any night in [check_in, check_out). Every query is covered by an index
 * (see tests/Integration/QueryPlanTest).
 */
final class AvailabilityService implements Availability
{
    public function __construct(private readonly Connection $db)
    {
    }

    public function freeRoomsByType(int $hotelId, Stay $stay): array
    {
        $rows = $this->db->select(
            'SELECT r.room_type_id, COUNT(*) AS free_rooms
             FROM rooms r
             JOIN room_types rt ON rt.id = r.room_type_id AND rt.is_active = 1
             WHERE r.hotel_id = ? AND r.status = \'available\'
               AND NOT EXISTS (
                   SELECT 1 FROM room_nights n WHERE n.room_id = r.id AND n.night >= ? AND n.night < ?
               )
             GROUP BY r.room_type_id',
            [$hotelId, $stay->checkInString(), $stay->checkOutString()],
        );

        $free = [];
        foreach ($rows as $row) {
            $free[(int) $row['room_type_id']] = (int) $row['free_rooms'];
        }

        return $free;
    }

    public function searchHotels(?string $city, ?Stay $stay, int $guests, ?int $beforeId, int $limit, ?int $stars = null): array
    {
        $bindings = [$guests];
        $where = ["h.status = 'active'"];
        if ($city !== null) {
            $where[] = 'h.city = ?';
            $bindings[] = $city;
        }
        if ($stars !== null) {
            $where[] = 'h.star_rating = ?';
            $bindings[] = $stars;
        }
        if ($beforeId !== null) {
            $where[] = 'h.id < ?';
            $bindings[] = $beforeId;
        }

        $nightFilter = '';
        if ($stay !== null) {
            $nightFilter = 'AND NOT EXISTS (SELECT 1 FROM room_nights n WHERE n.room_id = r.id AND n.night >= ? AND n.night < ?)';
            $bindings[] = $stay->checkInString();
            $bindings[] = $stay->checkOutString();
        }
        $bindings[] = $limit;

        // One query for the whole page: no N+1 regardless of how many hotels match.
        $rows = $this->db->select(
            'SELECT h.id AS hotel_id, MIN(rt.base_price) AS price_from
             FROM hotels h
             JOIN room_types rt ON rt.hotel_id = h.id AND rt.is_active = 1 AND rt.max_guests >= ?
             WHERE ' . implode(' AND ', $where) . '
               AND EXISTS (
                   SELECT 1 FROM rooms r
                   WHERE r.room_type_id = rt.id AND r.status = \'available\' ' . $nightFilter . '
               )
             GROUP BY h.id
             ORDER BY h.id DESC
             LIMIT ?',
            $bindings, // order matches the placeholders: guests, [city], [stars], [before], [nights], limit
            true,
        );

        return array_map(static fn (array $r) => ['hotel_id' => (int) $r['hotel_id'], 'price_from' => (int) $r['price_from']], $rows);
    }

    /** @return list<int> ids of rooms of this type free for the whole stay */
    public function freeRoomIds(int $roomTypeId, Stay $stay, int $limit): array
    {
        $rows = $this->db->select(
            'SELECT r.id FROM rooms r
             WHERE r.room_type_id = ? AND r.status = \'available\'
               AND NOT EXISTS (SELECT 1 FROM room_nights n WHERE n.room_id = r.id AND n.night >= ? AND n.night < ?)
             ORDER BY r.id
             LIMIT ?',
            [$roomTypeId, $stay->checkInString(), $stay->checkOutString(), $limit],
        );

        return array_map(static fn (array $r) => (int) $r['id'], $rows);
    }
}
