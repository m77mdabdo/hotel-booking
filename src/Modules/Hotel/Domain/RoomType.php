<?php

declare(strict_types=1);

namespace App\Modules\Hotel\Domain;

final class RoomType
{
    /** @param list<array{code: string, name: string}> $amenities */
    public function __construct(
        public readonly int $id,
        public readonly int $hotelId,
        public readonly string $name,
        public readonly string $description,
        public readonly int $maxGuests,
        public readonly string $beds,
        public readonly ?int $sizeSqm,
        public readonly ?string $view,
        public readonly int $basePrice,
        public readonly ?string $image,
        public readonly bool $isActive,
        public readonly array $amenities = [],
        public readonly int $roomCount = 0,
        public readonly ?string $nameAr = null,
    ) {
    }

    /**
     * @param array<string, mixed> $row
     * @param list<array{code: string, name: string}> $amenities
     */
    public static function fromRow(array $row, array $amenities = []): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['hotel_id'],
            (string) $row['name'],
            (string) $row['description'],
            (int) $row['max_guests'],
            (string) $row['beds'],
            $row['size_sqm'] !== null ? (int) $row['size_sqm'] : null,
            $row['view'] !== null ? (string) $row['view'] : null,
            (int) $row['base_price'],
            $row['image'] !== null ? (string) $row['image'] : null,
            (bool) $row['is_active'],
            $amenities,
            (int) ($row['room_count'] ?? 0),
            isset($row['name_ar']) && $row['name_ar'] !== '' ? (string) $row['name_ar'] : null,
        );
    }

    public function displayName(): string
    {
        return locale() === 'ar' && $this->nameAr !== null ? $this->nameAr : $this->name;
    }
}
