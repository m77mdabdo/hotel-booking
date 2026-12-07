<?php

declare(strict_types=1);

namespace App\Modules\Promotion\Contracts;

use DateTimeImmutable;

interface Promotions
{
    /**
     * Checks a code against a stay and returns the discount it gives (never more than the subtotal).
     *
     * @return array{promo_id: int, code: string, discount: int, label: string}
     * @throws PromoRejected
     */
    public function quote(string $code, int $hotelId, int $userId, int $nights, int $subtotal, DateTimeImmutable $today): array;

    /**
     * Records the use inside the booking transaction. Locks the code row so the last use of a limited
     * code cannot be taken twice.
     *
     * @throws PromoRejected
     */
    public function redeem(int $promoId, int $bookingId, int $userId, int $amount): void;

    /** Gives the use back when the booking is cancelled or expires. Idempotent. */
    public function release(int $bookingId): void;
}
