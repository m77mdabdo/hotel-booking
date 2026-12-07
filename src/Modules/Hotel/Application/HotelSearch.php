<?php

declare(strict_types=1);

namespace App\Modules\Hotel\Application;

use App\Modules\Booking\Contracts\Availability;
use App\Modules\Booking\Domain\Stay;
use App\Modules\Hotel\Domain\HotelSummary;
use App\Modules\Hotel\Infrastructure\PdoHotelRepository;

final class HotelSearch
{
    public const PAGE_SIZE = 12;

    public function __construct(
        private readonly Availability $availability,
        private readonly PdoHotelRepository $hotels,
        private readonly CatalogCache $cache,
    ) {
    }

    /** @return array{hotels: list<HotelSummary>, next: ?int} */
    public function search(?string $city, ?Stay $stay, int $guests, ?int $beforeId = null, ?int $stars = null): array
    {
        $city = $city !== null && trim($city) !== '' ? trim($city) : null;
        $key = sprintf(
            'search:%s:%s:%s:%d:%d:%d',
            mb_strtolower((string) $city),
            $stay?->checkInString() ?? '-',
            $stay?->checkOutString() ?? '-',
            $guests,
            $beforeId ?? 0,
            $stars ?? 0,
        );

        // Availability changes quickly: dated searches are cached briefly; final check happens at booking time.
        $ttl = $stay === null ? 300 : 30;

        /** @var list<array{hotel_id: int, price_from: int}> $rows */
        $rows = $this->cache->remember($key, $ttl, fn () => $this->availability->searchHotels(
            $city,
            $stay,
            $guests,
            $beforeId,
            self::PAGE_SIZE + 1,
            $stars,
        ));

        $hasMore = count($rows) > self::PAGE_SIZE;
        $rows = array_slice($rows, 0, self::PAGE_SIZE);

        $prices = [];
        foreach ($rows as $row) {
            $prices[$row['hotel_id']] = $row['price_from'];
        }

        return [
            'hotels' => $this->hotels->summaries($prices),
            'next' => $hasMore && $rows !== [] ? $rows[array_key_last($rows)]['hotel_id'] : null,
        ];
    }

    /** @return list<HotelSummary> */
    public function featured(int $limit = 6): array
    {
        /** @var list<array{hotel_id: int, price_from: int}> $rows */
        $rows = $this->cache->remember('featured:' . $limit, 300, fn () => $this->availability->searchHotels(null, null, 1, null, $limit));
        $prices = [];
        foreach ($rows as $row) {
            $prices[$row['hotel_id']] = $row['price_from'];
        }

        return $this->hotels->summaries($prices);
    }

    /** @return list<array{city: string, hotels: int}> */
    public function cities(): array
    {
        return $this->cache->remember('cities', 600, fn () => $this->hotels->activeCities());
    }
}
