<?php

declare(strict_types=1);

namespace App\Modules\Hotel\Application;

use App\Modules\Hotel\Contracts\HotelCatalog;
use App\Modules\Hotel\Infrastructure\PdoRoomTypeRepository;

final class CatalogService implements HotelCatalog
{
    public function __construct(private readonly PdoRoomTypeRepository $roomTypes)
    {
    }

    public function roomTypeForBooking(int $roomTypeId): ?array
    {
        $row = $this->roomTypes->findForBooking($roomTypeId);
        if ($row === null || !(bool) $row['is_active']) {
            return null;
        }

        return [
            'room_type_id' => (int) $row['id'],
            'hotel_id' => (int) $row['hotel_id'],
            'hotel_name' => (string) $row['hotel_name'],
            'hotel_slug' => (string) $row['hotel_slug'],
            'hotel_active' => $row['hotel_status'] === 'active',
            'room_type_name' => (string) $row['name'],
            'max_guests' => (int) $row['max_guests'],
            'base_price' => (int) $row['base_price'],
            'currency' => (string) $row['currency'],
            'free_cancellation_hours' => (int) $row['free_cancellation_hours'],
            'check_in_time' => substr((string) $row['check_in_time'], 0, 5),
            'image' => $row['image'] !== null ? (string) $row['image'] : null,
        ];
    }
}
