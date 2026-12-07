<?php

declare(strict_types=1);

namespace App\Modules\Hotel\Application;

use App\Core\Database\Connection;
use App\Core\Support\Clock;
use App\Modules\Hotel\Contracts\ExtrasCatalog;

/** Hotel-scoped add-on services: every query carries the hotel id, so one hotel never sees another's extras. */
final class ExtrasService implements ExtrasCatalog
{
    public const PRICING = [
        self::PER_STAY => 'Per stay',
        self::PER_NIGHT => 'Per night',
        self::PER_GUEST => 'Per guest',
        self::PER_GUEST_NIGHT => 'Per guest per night',
    ];

    public const MAX_PER_HOTEL = 20;

    public function __construct(private readonly Connection $db, private readonly Clock $clock)
    {
    }

    public function forHotel(int $hotelId): array
    {
        return array_map([self::class, 'map'], $this->db->select(
            'SELECT id, name, description, price, pricing FROM hotel_extras WHERE hotel_id = ? AND is_active = 1 ORDER BY price, id',
            [$hotelId],
        ));
    }

    /** @return list<array{id: int, name: string, description: ?string, price: int, pricing: string, is_active: bool, sold: int}> */
    public function allForHotel(int $hotelId): array
    {
        return array_map(static fn (array $r) => self::map($r) + [
            'is_active' => (bool) $r['is_active'],
            'sold' => (int) $r['sold'],
        ], $this->db->select(
            'SELECT e.id, e.name, e.description, e.price, e.pricing, e.is_active,
                    (SELECT COUNT(*) FROM booking_extras be WHERE be.extra_id = e.id) AS sold
             FROM hotel_extras e WHERE e.hotel_id = ? ORDER BY e.is_active DESC, e.price, e.id',
            [$hotelId],
        ));
    }

    public function count(int $hotelId): int
    {
        return (int) $this->db->scalar('SELECT COUNT(*) FROM hotel_extras WHERE hotel_id = ?', [$hotelId]);
    }

    public function create(int $hotelId, string $name, ?string $description, int $price, string $pricing): int
    {
        $now = $this->clock->now()->format('Y-m-d H:i:s');

        return $this->db->insert('hotel_extras', [
            'hotel_id' => $hotelId,
            'name' => $name,
            'description' => $description,
            'price' => $price,
            'pricing' => $pricing,
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function setActive(int $hotelId, int $id, bool $active): bool
    {
        return $this->db->execute(
            'UPDATE hotel_extras SET is_active = ?, updated_at = ? WHERE id = ? AND hotel_id = ?',
            [$active ? 1 : 0, $this->clock->now()->format('Y-m-d H:i:s'), $id, $hotelId],
        ) > 0;
    }

    /** Booked stays keep their own copy of the extra (booking_extras), so deleting is safe. */
    public function delete(int $hotelId, int $id): bool
    {
        return $this->db->execute('DELETE FROM hotel_extras WHERE id = ? AND hotel_id = ?', [$id, $hotelId]) > 0;
    }

    /** @param array<string, mixed> $r */
    private static function map(array $r): array
    {
        return [
            'id' => (int) $r['id'],
            'name' => (string) $r['name'],
            'description' => $r['description'] !== null ? (string) $r['description'] : null,
            'price' => (int) $r['price'],
            'pricing' => (string) $r['pricing'],
        ];
    }
}
