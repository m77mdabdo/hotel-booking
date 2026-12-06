<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application;

use App\Modules\Booking\Domain\BookingRuleViolation;
use App\Modules\Booking\Domain\Stay;
use App\Modules\Hotel\Contracts\ExtrasCatalog;
use App\Modules\Promotion\Contracts\LoyaltyWallet;
use App\Modules\Promotion\Contracts\Promotions;
use DateTimeImmutable;

/**
 * Prices one checkout: room × nights, add-on services, promo code and points.
 * Every amount is per room; a company booking of several rooms repeats the same price.
 * The same calculation runs for the live quote on the checkout page and inside the booking
 * transaction, so the guest always pays what was shown.
 */
final class CheckoutPricing
{
    public const MAX_ROOMS = 5;

    public function __construct(
        private readonly PricingCalculator $pricing,
        private readonly ExtrasCatalog $extras,
        private readonly Promotions $promotions,
        private readonly LoyaltyWallet $wallet,
    ) {
    }

    /**
     * @param array{room_type_id: int, hotel_id: int, base_price: int, currency: string} $roomType
     * @param list<int> $extraIds
     * @return array{nights: int, nightly: int, room: int, extras: list<array{id: int, name: string, pricing: string, unit_price: int, quantity: int, amount: int}>,
     *               extras_total: int, subtotal: int, promo: ?array{promo_id: int, code: string, discount: int, label: string}, discount: int,
     *               points: int, points_amount: int, points_available: int, total: int, rooms: int, grand_total: int, currency: string}
     */
    public function price(array $roomType, Stay $stay, int $guests, array $extraIds, ?string $promoCode, int $points, int $userId, int $rooms, DateTimeImmutable $today): array
    {
        if ($rooms < 1 || $rooms > self::MAX_ROOMS) {
            throw new BookingRuleViolation(__('You can book up to :max rooms at once.', ['max' => self::MAX_ROOMS]), 'rooms');
        }
        $quote = $this->pricing->quote($roomType['base_price'], $stay, $roomType['currency']);
        $nights = $stay->nights();
        $room = $quote['total']->amount;

        $offered = [];
        foreach ($this->extras->forHotel($roomType['hotel_id']) as $extra) {
            $offered[$extra['id']] = $extra;
        }
        $lines = [];
        foreach (array_unique(array_map('intval', $extraIds)) as $id) {
            $extra = $offered[$id] ?? throw new BookingRuleViolation(__('A selected service is no longer offered. Review your choices.'), 'extras');
            $quantity = match ($extra['pricing']) {
                ExtrasCatalog::PER_NIGHT => $nights,
                ExtrasCatalog::PER_GUEST => $guests,
                ExtrasCatalog::PER_GUEST_NIGHT => $guests * $nights,
                default => 1,
            };
            $lines[] = [
                'id' => $extra['id'],
                'name' => $extra['name'],
                'pricing' => $extra['pricing'],
                'unit_price' => $extra['price'],
                'quantity' => $quantity,
                'amount' => $extra['price'] * $quantity,
            ];
        }
        $extrasTotal = array_sum(array_column($lines, 'amount'));
        $subtotal = $room + $extrasTotal;

        $promo = null;
        if ($promoCode !== null && trim($promoCode) !== '') {
            $promo = $this->promotions->quote($promoCode, $roomType['hotel_id'], $userId, $nights, $subtotal, $today);
        }
        $discount = $promo['discount'] ?? 0;
        $afterDiscount = $subtotal - $discount;

        // Points pay for a single room only; company bookings of several rooms are invoiced in money.
        $available = $rooms === 1 ? $this->wallet->redeemable($userId, $afterDiscount) : 0;
        if ($points > 0 && $rooms > 1) {
            throw new BookingRuleViolation(__('Points can be used when booking one room.'), 'points');
        }
        if ($points > $available) {
            throw new BookingRuleViolation(__('You can use up to :count points on this booking.', ['count' => $available]), 'points');
        }
        $pointsAmount = $points * LoyaltyWallet::POINT_VALUE;
        $total = $afterDiscount - $pointsAmount;

        return [
            'nights' => $nights,
            'nightly' => $quote['nightly']->amount,
            'room' => $room,
            'extras' => $lines,
            'extras_total' => $extrasTotal,
            'subtotal' => $subtotal,
            'promo' => $promo,
            'discount' => $discount,
            'points' => $points,
            'points_amount' => $pointsAmount,
            'points_available' => $available,
            'total' => $total,
            'rooms' => $rooms,
            'grand_total' => $total * $rooms,
            'currency' => $roomType['currency'],
        ];
    }
}
