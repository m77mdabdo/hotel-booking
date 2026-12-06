<?php

declare(strict_types=1);

namespace App\Modules\Hotel\Contracts;

/** Add-on services a hotel sells with a stay (airport transfer, breakfast, late check-out…). */
interface ExtrasCatalog
{
    public const PER_STAY = 'per_stay';
    public const PER_NIGHT = 'per_night';
    public const PER_GUEST = 'per_guest';
    public const PER_GUEST_NIGHT = 'per_guest_night';

    /** @return list<array{id: int, name: string, description: ?string, price: int, pricing: string}> active extras only */
    public function forHotel(int $hotelId): array;
}
