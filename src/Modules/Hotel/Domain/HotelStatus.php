<?php

declare(strict_types=1);

namespace App\Modules\Hotel\Domain;

enum HotelStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Awaiting approval',
            self::Active => 'Live',
            self::Suspended => 'Suspended',
        };
    }
}
