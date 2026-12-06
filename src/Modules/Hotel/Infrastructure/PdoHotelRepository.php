<?php

declare(strict_types=1);

namespace App\Modules\Hotel\Infrastructure;

use App\Core\Database\Connection;
use App\Core\Support\Clock;
use App\Modules\Hotel\Domain\Hotel;
use App\Modules\Hotel\Domain\HotelStatus;
use App\Modules\Hotel\Domain\HotelSummary;

final class PdoHotelRepository
{
    public function __construct(private readonly Connection $db, private readonly Clock $clock)
    {
    }

    public function findById(int $id): ?Hotel
    {
        $row = $this->db->selectOne('SELECT * FROM hotels WHERE id = ?', [$id]);

        return $row === null ? null : Hotel::fromRow($row);
    }

    public function findBySlug(string $slug): ?Hotel
    {
        $row = $this->db->selectOne('SELECT * FROM hotels WHERE slug = ?', [$slug], true);

        return $row === null ? null : Hotel::fromRow($row);
    }

    public function slugExists(string $slug): bool
    {
        return $this->db->scalar('SELECT 1 FROM hotels WHERE slug = ?', [$slug]) !== null;
    }

    /** @param array<string, mixed> $data */
    public function create(int $ownerId, string $slug, array $data): int
    {
        $now = $this->now();

        return $this->db->insert('hotels', [
            'owner_id' => $ownerId,
            'slug' => $slug,
            'status' => HotelStatus::Pending->value,
            'created_at' => $now,
            'updated_at' => $now,
        ] + $this->columns($data));
    }

    /** @param array<string, mixed> $data */
    public function update(int $id, array $data): void
    {
        $columns = $this->columns($data) + ['updated_at' => $this->now()];
        $sets = implode(', ', array_map(fn (string $c) => $this->db->quoteIdentifier($c) . ' = ?', array_keys($columns)));
        $this->db->execute("UPDATE hotels SET {$sets} WHERE id = ?", [...array_values($columns), $id]);
    }

    public function setStatus(int $id, HotelStatus $status): void
    {
        $this->db->execute('UPDATE hotels SET status = ?, updated_at = ? WHERE id = ?', [$status->value, $this->now(), $id]);
    }

    /**
     * Cards for the given ids, in the given order.
     *
     * @param array<int, int|null> $pricesById hotel_id => price_from
     * @return list<HotelSummary>
     */
    public function summaries(array $pricesById): array
    {
        if ($pricesById === []) {
            return [];
        }

        $ids = array_keys($pricesById);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $rows = $this->db->select(
            "SELECT id, name, name_ar, slug, city, district, star_rating, cover_image, currency, description, description_ar, rating_avg, rating_count
             FROM hotels WHERE id IN ({$placeholders})",
            $ids,
            true,
        );

        $byId = [];
        $arabic = locale() === 'ar';
        foreach ($rows as $row) {
            $description = $arabic && $row['description_ar'] ? (string) $row['description_ar'] : (string) $row['description'];
            $byId[(int) $row['id']] = new HotelSummary(
                (int) $row['id'],
                $arabic && $row['name_ar'] ? (string) $row['name_ar'] : (string) $row['name'],
                (string) $row['slug'],
                (string) $row['city'],
                (int) $row['star_rating'],
                $row['cover_image'] !== null ? (string) $row['cover_image'] : null,
                (string) $row['currency'],
                $pricesById[(int) $row['id']],
                mb_strimwidth(strip_tags($description), 0, 140, '…'),
                $row['rating_avg'] !== null ? (float) $row['rating_avg'] : null,
                (int) $row['rating_count'],
                $row['district'] !== null ? (string) $row['district'] : null,
            );
        }

        return array_values(array_filter(array_map(static fn (int $id) => $byId[$id] ?? null, $ids)));
    }

    /**
     * Hotels to suggest next to one hotel: others in the same city closest in class,
     * and the best-rated hotels of the same class in other cities.
     *
     * @return array{nearby: list<HotelSummary>, elsewhere: list<HotelSummary>}
     */
    public function recommendationsFor(Hotel $hotel, int $limit = 3): array
    {
        $price = '(SELECT MIN(rt.base_price) FROM room_types rt WHERE rt.hotel_id = h.id AND rt.is_active = 1)';
        $nearby = $this->db->select(
            "SELECT h.id, {$price} AS price_from FROM hotels h
             WHERE h.status = 'active' AND h.city = ? AND h.id <> ?
             ORDER BY ABS(CAST(h.star_rating AS SIGNED) - ?), h.rating_avg IS NULL, h.rating_avg DESC, h.id LIMIT ?",
            [$hotel->city, $hotel->id, $hotel->starRating, $limit],
        );
        $elsewhere = $this->db->select(
            "SELECT h.id, {$price} AS price_from FROM hotels h
             WHERE h.status = 'active' AND h.city <> ? AND h.star_rating BETWEEN ? AND ?
             ORDER BY h.rating_avg IS NULL, h.rating_avg DESC, ABS(CAST(h.star_rating AS SIGNED) - ?), h.id LIMIT ?",
            [$hotel->city, $hotel->starRating - 1, $hotel->starRating + 1, $hotel->starRating, $limit],
        );
        $prices = static fn (array $rows) => array_column(array_map(static fn (array $r) => [(int) $r['id'], $r['price_from'] !== null ? (int) $r['price_from'] : null], $rows), 1, 0);

        return ['nearby' => $this->summaries($prices($nearby)), 'elsewhere' => $this->summaries($prices($elsewhere))];
    }

    /** @return list<array{city: string, hotels: int}> */
    public function activeCities(int $limit = 12): array
    {
        $rows = $this->db->select(
            "SELECT city, COUNT(*) AS hotels FROM hotels WHERE status = 'active' GROUP BY city ORDER BY hotels DESC, city LIMIT ?",
            [$limit],
            true,
        );

        return array_map(static fn (array $r) => ['city' => (string) $r['city'], 'hotels' => (int) $r['hotels']], $rows);
    }

    /** @return list<array{hotel: Hotel, role: string}> */
    public function forStaffMember(int $userId): array
    {
        $rows = $this->db->select(
            'SELECT h.*, s.role AS staff_role FROM hotel_staff s JOIN hotels h ON h.id = s.hotel_id
             WHERE s.user_id = ? ORDER BY h.name',
            [$userId],
        );

        return array_map(static fn (array $r) => ['hotel' => Hotel::fromRow($r), 'role' => (string) $r['staff_role']], $rows);
    }

    /** @return list<Hotel> */
    public function listForAdmin(?string $status, ?int $beforeId, int $limit): array
    {
        $where = [];
        $bindings = [];
        if ($status !== null) {
            $where[] = 'status = ?';
            $bindings[] = $status;
        }
        if ($beforeId !== null) {
            $where[] = 'id < ?';
            $bindings[] = $beforeId;
        }
        $bindings[] = $limit;

        $rows = $this->db->select(
            'SELECT * FROM hotels' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY id DESC LIMIT ?',
            $bindings,
        );

        return array_map(Hotel::fromRow(...), $rows);
    }

    /** @return array<string, int> status => count */
    public function countByStatus(): array
    {
        $counts = ['pending' => 0, 'active' => 0, 'suspended' => 0];
        foreach ($this->db->select('SELECT status, COUNT(*) AS c FROM hotels GROUP BY status') as $row) {
            $counts[(string) $row['status']] = (int) $row['c'];
        }

        return $counts;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function columns(array $data): array
    {
        $allowed = ['name', 'city', 'country', 'address', 'description', 'star_rating', 'cover_image', 'phone', 'email',
            'check_in_time', 'check_out_time', 'free_cancellation_hours', 'legal_name', 'vat_number',
            'name_ar', 'description_ar', 'district', 'latitude', 'longitude', 'gallery', 'highlights'];

        $columns = array_intersect_key($data, array_flip($allowed));
        foreach (['gallery', 'highlights'] as $json) {
            if (array_key_exists($json, $columns) && is_array($columns[$json])) {
                $columns[$json] = $columns[$json] === [] ? null : json_encode(array_values($columns[$json]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
        }

        return $columns;
    }

    private function now(): string
    {
        return $this->clock->now()->format('Y-m-d H:i:s');
    }
}
