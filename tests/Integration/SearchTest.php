<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Modules\Booking\Domain\Stay;
use App\Modules\Hotel\Application\HotelSearch;
use Tests\Support\AppTestCase;

final class SearchTest extends AppTestCase
{
    public function testDatedSearchHidesFullHotelsAndShowsCheapestFreeType(): void
    {
        $full = $this->factory->hotel(city: 'Jeddah');
        $fullType = $this->factory->roomType($full, rooms: 1, priceSar: 300);
        $open = $this->factory->hotel(city: 'Jeddah');
        $this->factory->roomType($open, rooms: 1, priceSar: 900);
        $this->factory->roomType($open, rooms: 1, priceSar: 700);
        $this->factory->hotel(city: 'Riyadh'); // other city, no rooms
        $pending = $this->factory->hotel(city: 'Jeddah', active: false);
        $this->factory->roomType($pending, rooms: 1);
        $this->factory->reserve($this->factory->user(), $fullType, '2026-03-20', '2026-03-22');

        $result = $this->app->container()->get(HotelSearch::class)->search('jeddah', Stay::fromStrings('2026-03-21', '2026-03-23'), 2);

        self::assertSame([$open->id], array_map(static fn ($h) => $h->id, $result['hotels']));
        self::assertSame(70000, $result['hotels'][0]->priceFrom);
    }

    public function testGuestCountFiltersRoomTypes(): void
    {
        $hotel = $this->factory->hotel();
        $this->factory->roomType($hotel, rooms: 1, maxGuests: 2);

        $search = $this->app->container()->get(HotelSearch::class);

        self::assertCount(1, $search->search('Riyadh', null, 2)['hotels']);
        self::assertCount(0, $search->search('Riyadh', null, 3)['hotels']);
    }

    public function testKeysetPaginationWalksAllHotelsWithoutDuplicates(): void
    {
        for ($i = 0; $i < 15; $i++) {
            $this->factory->roomType($this->factory->hotel(), rooms: 1);
        }
        $search = $this->app->container()->get(HotelSearch::class);

        $first = $search->search(null, null, 1);
        $second = $search->search(null, null, 1, $first['next']);

        self::assertCount(HotelSearch::PAGE_SIZE, $first['hotels']);
        self::assertCount(3, $second['hotels']);
        self::assertNull($second['next']);
        $ids = array_map(static fn ($h) => $h->id, [...$first['hotels'], ...$second['hotels']]);
        self::assertCount(15, array_unique($ids));
    }

    public function testCatalogCacheIsInvalidatedWhenInventoryChanges(): void
    {
        $hotel = $this->factory->hotel();
        $search = $this->app->container()->get(HotelSearch::class);
        self::assertCount(0, $search->search('Riyadh', null, 1)['hotels']); // cached: no rooms yet

        $this->factory->roomType($hotel, rooms: 1);

        self::assertCount(1, $search->search('Riyadh', null, 1)['hotels']);
    }
}
