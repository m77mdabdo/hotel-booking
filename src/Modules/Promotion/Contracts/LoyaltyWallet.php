<?php

declare(strict_types=1);

namespace App\Modules\Promotion\Contracts;

/**
 * Nuzul points: guests earn 1 point for every SAR 1 paid on a completed stay and can pay
 * up to half of a booking with points (100 points = SAR 5).
 */
interface LoyaltyWallet
{
    public const POINT_VALUE = 5;          // halalas per point
    public const MIN_REDEEM = 100;          // points
    public const MAX_SHARE_PERCENT = 50;    // of the booking total

    public function balance(int $userId): int;

    /** The most points this booking may use, given the balance and the 50% cap. */
    public function redeemable(int $userId, int $bookingTotal): int;

    /** @throws PromoRejected when the balance is too low (checked under a row lock) */
    public function spend(int $userId, int $points, int $bookingId): void;
}
