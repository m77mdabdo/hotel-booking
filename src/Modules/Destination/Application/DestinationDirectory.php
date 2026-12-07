<?php

declare(strict_types=1);

namespace App\Modules\Destination\Application;

use App\Core\Cache\Cache;
use App\Core\Database\Connection;

/**
 * Cities and regions with their live hotels. Counts and "from" prices are cached briefly:
 * the map and the destination pages are the busiest read paths after search.
 */
final class DestinationDirectory
{
    public const STAR_SCALE = [1, 2, 3, 4, 5, 6, 7];

    public function __construct(private readonly Connection $db, private readonly Cache $cache)
    {
    }

    /** @return list<array<string, mixed>> every destination with hotel count, star range and lowest nightly price */
    public function all(): array
    {
        // Raw rows are cached (language-neutral); labels are applied per request.
        return array_map([$this, 'localize'], $this->cache->remember('destinations.all', 120, fn () => $this->db->select(
            "SELECT d.*,
                    COUNT(h.id) AS hotels,
                    MIN(h.star_rating) AS min_stars,
                    MAX(h.star_rating) AS max_stars,
                    (SELECT MIN(rt.base_price) FROM room_types rt JOIN hotels h2 ON h2.id = rt.hotel_id
                      WHERE h2.city = d.name AND h2.status = 'active' AND rt.is_active = 1) AS price_from
             FROM destinations d
             LEFT JOIN hotels h ON h.city = d.name AND h.status = 'active'
             GROUP BY d.id ORDER BY d.sort, d.name",
            [],
            true,
        )));
    }

    /** @return array<string, mixed>|null */
    public function find(string $slug): ?array
    {
        foreach ($this->all() as $destination) {
            if ($destination['slug'] === $slug) {
                return $destination;
            }
        }

        return null;
    }

    /** @return array<string, mixed>|null the destination a hotel's city belongs to */
    public function forCity(string $city): ?array
    {
        foreach ($this->all() as $destination) {
            if (strcasecmp($destination['name'], $city) === 0) {
                return $destination;
            }
        }

        return null;
    }

    /**
     * Live hotels of a destination, best first (stars, then guest rating).
     *
     * @return list<array{id: int, name: string, slug: string, district: ?string, stars: int, rating: ?float, reviews: int,
     *                    image: ?string, latitude: ?float, longitude: ?float, price_from: ?int, currency: string}>
     */
    public function hotels(string $city, ?int $stars = null, int $limit = 60): array
    {
        $arabic = locale() === 'ar';
        $rows = $this->db->select(
            "SELECT h.id, h.name, h.name_ar, h.slug, h.district, h.star_rating, h.rating_avg, h.rating_count, h.cover_image,
                    h.latitude, h.longitude, h.currency,
                    (SELECT MIN(rt.base_price) FROM room_types rt WHERE rt.hotel_id = h.id AND rt.is_active = 1) AS price_from
             FROM hotels h
             WHERE h.city = ? AND h.status = 'active'" . ($stars !== null ? ' AND h.star_rating = ?' : '') . '
             ORDER BY h.star_rating DESC, h.rating_avg DESC, h.id
             LIMIT ?',
            $stars !== null ? [$city, $stars, $limit] : [$city, $limit],
            true,
        );

        return array_map(static fn (array $r) => [
            'id' => (int) $r['id'],
            'name' => $arabic && $r['name_ar'] ? (string) $r['name_ar'] : (string) $r['name'],
            'slug' => (string) $r['slug'],
            'district' => $r['district'] !== null ? (string) $r['district'] : null,
            'stars' => (int) $r['star_rating'],
            'rating' => $r['rating_avg'] !== null ? (float) $r['rating_avg'] : null,
            'reviews' => (int) $r['rating_count'],
            'image' => $r['cover_image'] !== null ? (string) $r['cover_image'] : null,
            'latitude' => $r['latitude'] !== null ? (float) $r['latitude'] : null,
            'longitude' => $r['longitude'] !== null ? (float) $r['longitude'] : null,
            'price_from' => $r['price_from'] !== null ? (int) $r['price_from'] : null,
            'currency' => (string) $r['currency'],
        ], $rows);
    }

    /** @return array<int, int> stars => number of live hotels in the city */
    public function starCounts(string $city): array
    {
        $counts = array_fill_keys(self::STAR_SCALE, 0);
        foreach ($this->db->select("SELECT star_rating, COUNT(*) AS n FROM hotels WHERE city = ? AND status = 'active' GROUP BY star_rating", [$city], true) as $r) {
            $counts[(int) $r['star_rating']] = (int) $r['n'];
        }

        return $counts;
    }

    /** @param array<string, mixed> $row */
    private function localize(array $row): array
    {
        $arabic = locale() === 'ar';

        return [
            'id' => (int) $row['id'],
            'slug' => (string) $row['slug'],
            'name' => (string) $row['name'],
            'label' => __((string) $row['name']),
            'region' => __((string) $row['region']),
            'latitude' => (float) $row['latitude'],
            'longitude' => (float) $row['longitude'],
            'image' => $row['image'] !== null ? (string) $row['image'] : null,
            'tagline' => $arabic && $row['tagline_ar'] ? (string) $row['tagline_ar'] : (string) $row['tagline'],
            'description' => $arabic && $row['description_ar'] ? (string) $row['description_ar'] : (string) $row['description'],
            'highlights' => $row['highlights'] !== null ? (array) json_decode((string) $row['highlights'], true) : [],
            'hotels' => (int) $row['hotels'],
            'min_stars' => $row['min_stars'] !== null ? (int) $row['min_stars'] : null,
            'max_stars' => $row['max_stars'] !== null ? (int) $row['max_stars'] : null,
            'price_from' => $row['price_from'] !== null ? (int) $row['price_from'] : null,
        ];
    }
}
