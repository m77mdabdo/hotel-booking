<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application;

use App\Modules\Booking\Domain\PaymentMethod;
use App\Modules\Booking\Domain\Stay;

/** Input of the reservation use case (already validated by the HTTP layer). */
final class ReserveRoom
{
    public function __construct(
        public readonly int $userId,
        public readonly int $roomTypeId,
        public readonly Stay $stay,
        public readonly int $guests,
        public readonly string $guestName,
        public readonly string $guestEmail,
        public readonly string $guestPhone,
        public readonly PaymentMethod $paymentMethod,
        public readonly string $idempotencyKey,
        public readonly ?string $specialRequests = null,
        /** @var list<int> ids of the hotel's add-on services */
        public readonly array $extraIds = [],
        public readonly ?string $promoCode = null,
        public readonly int $pointsToRedeem = 0,
        public readonly ?string $companyName = null,
        public readonly ?string $companyVat = null,
        public readonly int $rooms = 1,
    ) {
    }
}
