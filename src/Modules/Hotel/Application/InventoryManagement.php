<?php

declare(strict_types=1);

namespace App\Modules\Hotel\Application;

use App\Core\Events\EventDispatcher;
use App\Core\Validation\ValidationException;
use App\Modules\Hotel\Domain\Room;
use App\Modules\Hotel\Domain\RoomType;
use App\Modules\Hotel\Events\HotelInventoryChanged;
use App\Modules\Hotel\Infrastructure\PdoRoomRepository;
use App\Modules\Hotel\Infrastructure\PdoRoomTypeRepository;

final class InventoryManagement
{
    public const MAX_ROOMS_PER_BATCH = 200;

    public function __construct(
        private readonly PdoRoomTypeRepository $roomTypes,
        private readonly PdoRoomRepository $rooms,
        private readonly EventDispatcher $events,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     * @param list<int> $amenityIds
     */
    public function saveRoomType(int $hotelId, ?RoomType $existing, array $data, array $amenityIds, int $actorId): int
    {
        if ($existing !== null) {
            if ($data['image'] === null) {
                unset($data['image']);
            }
            $this->roomTypes->update($hotelId, $existing->id, $data, $amenityIds);
            $meta = $existing->basePrice !== (int) $data['base_price'] ? ['price_from' => $existing->basePrice, 'price_to' => (int) $data['base_price']] : [];
            $this->events->dispatch(new HotelInventoryChanged($hotelId, 'room_type.updated', 'room_type', $existing->id, $actorId, $meta));

            return $existing->id;
        }

        $id = $this->roomTypes->create($hotelId, $data, $amenityIds);
        $this->events->dispatch(new HotelInventoryChanged($hotelId, 'room_type.created', 'room_type', $id, $actorId));

        return $id;
    }

    public function setRoomTypeActive(int $hotelId, RoomType $roomType, bool $active, int $actorId): void
    {
        $this->roomTypes->setActive($hotelId, $roomType->id, $active);
        $this->events->dispatch(new HotelInventoryChanged($hotelId, $active ? 'room_type.activated' : 'room_type.deactivated', 'room_type', $roomType->id, $actorId));
    }

    /**
     * Accepts "101-110, 201, 305" style input.
     *
     * @return array{created: list<string>, skipped: list<string>}
     */
    public function addRooms(int $hotelId, RoomType $roomType, string $numbers, ?int $floor, int $actorId): array
    {
        $list = self::parseRoomNumbers($numbers);
        $result = $this->rooms->createMany($hotelId, $roomType->id, $list, $floor);
        if ($result['created'] !== []) {
            $this->events->dispatch(new HotelInventoryChanged($hotelId, 'rooms.created', 'room_type', $roomType->id, $actorId, ['rooms' => $result['created']]));
        }

        return $result;
    }

    public function setRoomStatus(int $hotelId, int $roomId, string $status, int $actorId): void
    {
        if (!in_array($status, Room::STATUSES, true)) {
            throw ValidationException::withMessage('status', 'Unknown room status.');
        }
        if ($this->rooms->updateStatus($hotelId, $roomId, $status)) {
            $this->events->dispatch(new HotelInventoryChanged($hotelId, 'room.status_changed', 'room', $roomId, $actorId, ['status' => $status]));
        }
    }

    /** @return list<string> */
    public static function parseRoomNumbers(string $input): array
    {
        $numbers = [];
        foreach (preg_split('/[\s,]+/', trim($input)) ?: [] as $part) {
            if ($part === '') {
                continue;
            }
            if (preg_match('/^(\d{1,6})-(\d{1,6})$/', $part, $m)) {
                [$from, $to] = [(int) $m[1], (int) $m[2]];
                if ($to < $from || $to - $from >= self::MAX_ROOMS_PER_BATCH) {
                    throw ValidationException::withMessage('numbers', __('Range :range is invalid (max :max rooms).', ['range' => $part, 'max' => self::MAX_ROOMS_PER_BATCH]));
                }
                for ($n = $from; $n <= $to; $n++) {
                    $numbers[] = (string) $n;
                }
            } elseif (preg_match('/^[A-Za-z0-9-]{1,20}$/', $part)) {
                $numbers[] = $part;
            } else {
                throw ValidationException::withMessage('numbers', __('":number" is not a valid room number.', ['number' => $part]));
            }
        }

        $numbers = array_values(array_unique($numbers));
        if ($numbers === []) {
            throw ValidationException::withMessage('numbers', 'Enter at least one room number.');
        }
        if (count($numbers) > self::MAX_ROOMS_PER_BATCH) {
            throw ValidationException::withMessage('numbers', __('You can add up to :max rooms at once.', ['max' => self::MAX_ROOMS_PER_BATCH]));
        }

        return $numbers;
    }
}
