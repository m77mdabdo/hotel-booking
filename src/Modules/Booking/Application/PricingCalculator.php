<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application;

use App\Core\Support\Money;
use App\Modules\Booking\Domain\Stay;

/**
 * Prices a stay. Today: base price × nights. Seasonal/weekend rates (roadmap T10) plug in here
 * without touching BookingService.
 */
final class PricingCalculator
{
    /** @return array{nightly: Money, total: Money} */
    public function quote(int $basePricePerNight, Stay $stay, string $currency): array
    {
        $nightly = new Money($basePricePerNight, $currency);

        return ['nightly' => $nightly, 'total' => $nightly->multiply($stay->nights())];
    }
}
