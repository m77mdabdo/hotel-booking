<?php

declare(strict_types=1);

namespace App\Modules\Hotel\Application;

use App\Modules\Hotel\Contracts\HotelAdministration;
use App\Modules\Hotel\Domain\Hotel;
use App\Modules\Hotel\Domain\HotelStatus;
use App\Modules\Hotel\Infrastructure\PdoHotelRepository;

final class HotelAdministrationService implements HotelAdministration
{
    public function __construct(private readonly PdoHotelRepository $hotels, private readonly HotelManagement $management)
    {
    }

    public function list(?string $status, ?int $beforeId, int $limit): array
    {
        return $this->hotels->listForAdmin($status, $beforeId, $limit);
    }

    public function countByStatus(): array
    {
        return $this->hotels->countByStatus();
    }

    public function changeStatus(int $hotelId, HotelStatus $status, int $actorId): ?Hotel
    {
        $hotel = $this->hotels->findById($hotelId);
        if ($hotel !== null) {
            $this->management->changeStatus($hotel, $status, $actorId);
        }

        return $hotel;
    }
}
