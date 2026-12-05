<?php

declare(strict_types=1);

namespace App\Modules\Hotel\Domain;

final class Room
{
    public const STATUSES = ['available', 'maintenance', 'inactive'];

    public function __construct(
        public readonly int $id,
        public readonly int $hotelId,
        public readonly int $roomTypeId,
        public readonly string $roomTypeName,
        public readonly string $number,
        public readonly ?int $floor,
        public readonly string $status,
    ) {
    }

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['hotel_id'],
            (int) $row['room_type_id'],
            (string) ($row['room_type_name'] ?? ''),
            (string) $row['number'],
            $row['floor'] !== null ? (int) $row['floor'] : null,
            (string) $row['status'],
        );
    }
}
