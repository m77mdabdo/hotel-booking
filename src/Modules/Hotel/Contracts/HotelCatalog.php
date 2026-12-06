<?php

declare(strict_types=1);

namespace App\Modules\Hotel\Contracts;

/** Read-only catalog data the Booking module is allowed to use. */
interface HotelCatalog
{
    /**
     * @return array{room_type_id: int, hotel_id: int, hotel_name: string, hotel_slug: string, hotel_active: bool,
     *               room_type_name: string, max_guests: int, base_price: int, currency: string,
     *               free_cancellation_hours: int, check_in_time: string, image: ?string}|null
     */
    public function roomTypeForBooking(int $roomTypeId): ?array;
}
