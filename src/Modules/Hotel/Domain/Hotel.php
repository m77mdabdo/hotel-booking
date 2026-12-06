<?php

declare(strict_types=1);

namespace App\Modules\Hotel\Domain;

final class Hotel
{
    public function __construct(
        public readonly int $id,
        public readonly int $ownerId,
        public readonly string $name,
        public readonly string $slug,
        public readonly string $city,
        public readonly string $country,
        public readonly string $address,
        public readonly string $description,
        public readonly int $starRating,
        public readonly ?string $coverImage,
        public readonly ?string $phone,
        public readonly ?string $email,
        public readonly string $checkInTime,
        public readonly string $checkOutTime,
        public readonly string $currency,
        public readonly int $freeCancellationHours,
        public readonly HotelStatus $status,
        public readonly ?string $legalName = null,
        public readonly ?string $vatNumber = null,
        public readonly ?float $rating = null,
        public readonly int $reviewCount = 0,
    ) {
    }

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['owner_id'],
            (string) $row['name'],
            (string) $row['slug'],
            (string) $row['city'],
            (string) $row['country'],
            (string) $row['address'],
            (string) $row['description'],
            (int) $row['star_rating'],
            $row['cover_image'] !== null ? (string) $row['cover_image'] : null,
            $row['phone'] !== null ? (string) $row['phone'] : null,
            $row['email'] !== null ? (string) $row['email'] : null,
            substr((string) $row['check_in_time'], 0, 5),
            substr((string) $row['check_out_time'], 0, 5),
            (string) $row['currency'],
            (int) $row['free_cancellation_hours'],
            HotelStatus::from((string) $row['status']),
            isset($row['legal_name']) ? (string) $row['legal_name'] : null,
            isset($row['vat_number']) ? (string) $row['vat_number'] : null,
            isset($row['rating_avg']) ? (float) $row['rating_avg'] : null,
            (int) ($row['rating_count'] ?? 0),
        );
    }

    public function isPublic(): bool
    {
        return $this->status === HotelStatus::Active;
    }
}
