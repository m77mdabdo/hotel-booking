<?php

declare(strict_types=1);

namespace App\Modules\Hotel\Application;

use App\Core\Database\Connection;
use App\Core\Events\EventDispatcher;
use App\Modules\Hotel\Domain\Hotel;
use App\Modules\Hotel\Domain\HotelStatus;
use App\Modules\Hotel\Domain\StaffRole;
use App\Modules\Hotel\Events\HotelInventoryChanged;
use App\Modules\Hotel\Events\HotelStatusChanged;
use App\Modules\Hotel\Infrastructure\PdoHotelRepository;
use App\Modules\Hotel\Infrastructure\PdoStaffRepository;

final class HotelManagement
{
    public function __construct(
        private readonly Connection $db,
        private readonly PdoHotelRepository $hotels,
        private readonly PdoStaffRepository $staff,
        private readonly EventDispatcher $events,
    ) {
    }

    /**
     * New hotels start as "pending" until a platform admin approves them.
     *
     * @param array<string, mixed> $data validated fields
     */
    public function create(int $ownerId, array $data): Hotel
    {
        $id = $this->db->transaction(function () use ($ownerId, $data): int {
            $slug = Slugger::unique((string) $data['name'] . ' ' . (string) $data['city'], $this->hotels->slugExists(...));
            $id = $this->hotels->create($ownerId, $slug, $data);
            $this->staff->add($id, $ownerId, StaffRole::Owner);

            return $id;
        });

        $this->events->dispatch(new HotelInventoryChanged($id, 'hotel.created', 'hotel', $id, $ownerId));

        return $this->hotels->findById($id) ?? throw new \LogicException('Hotel vanished after insert.');
    }

    /** @param array<string, mixed> $data */
    public function update(Hotel $hotel, array $data, int $actorId): void
    {
        if (array_key_exists('cover_image', $data) && $data['cover_image'] === null) {
            unset($data['cover_image']); // keep the current image when no new file was uploaded
        }
        $this->hotels->update($hotel->id, $data);
        $this->events->dispatch(new HotelInventoryChanged($hotel->id, 'hotel.updated', 'hotel', $hotel->id, $actorId));
    }

    public function changeStatus(Hotel $hotel, HotelStatus $status, ?int $actorId): void
    {
        if ($hotel->status === $status) {
            return;
        }
        $this->hotels->setStatus($hotel->id, $status);
        $this->events->dispatch(new HotelStatusChanged($hotel->id, $hotel->status->value, $status->value, $actorId));
    }
}
