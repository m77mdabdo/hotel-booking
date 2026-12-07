<?php

declare(strict_types=1);

namespace App\Modules\Booking\Contracts;

use App\Modules\Booking\Domain\Stay;

/** Inventory questions the catalog (Hotel module) may ask. */
interface Availability
{
    /** @return array<int, int> room_type_id => number of free rooms for the whole stay */
    public function freeRoomsByType(int $hotelId, Stay $stay): array;

    /**
     * Active hotels (optionally in a city) that can host the guests, ordered by id desc, keyset paginated.
     * With a stay, only hotels with at least one free room for every night are returned.
     *
     * @return list<array{hotel_id: int, price_from: int}>
     */
    public function searchHotels(?string $city, ?Stay $stay, int $guests, ?int $beforeId, int $limit): array;
}
