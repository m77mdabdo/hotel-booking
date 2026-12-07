<?php

declare(strict_types=1);

namespace App\Modules\Hotel\Domain;

/** Card data for listings: hotel + price "from" (minor units) for the searched stay. */
final class HotelSummary
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $slug,
        public readonly string $city,
        public readonly int $starRating,
        public readonly ?string $coverImage,
        public readonly string $currency,
        public readonly ?int $priceFrom,
        public readonly string $excerpt,
        public readonly ?float $rating = null,
        public readonly int $reviewCount = 0,
        public readonly ?string $district = null,
    ) {
    }
}
