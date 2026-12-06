<?php

declare(strict_types=1);

namespace App\Modules\Hotel\Application;

use App\Core\Database\Connection;
use App\Modules\Hotel\Contracts\HotelDirectory;

final class HotelDirectoryService implements HotelDirectory
{
    public function __construct(private readonly Connection $db)
    {
    }

    public function name(int $hotelId): ?string
    {
        $name = $this->db->scalar('SELECT name FROM hotels WHERE id = ?', [$hotelId]);

        return $name === null ? null : (string) $name;
    }

    public function ownerId(int $hotelId): ?int
    {
        $id = $this->db->scalar('SELECT owner_id FROM hotels WHERE id = ?', [$hotelId]);

        return $id === null ? null : (int) $id;
    }

    public function staffUserIds(int $hotelId): array
    {
        return array_map('intval', array_column(
            $this->db->select('SELECT user_id FROM hotel_staff WHERE hotel_id = ?', [$hotelId]),
            'user_id',
        ));
    }
}
