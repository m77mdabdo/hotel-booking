<?php

declare(strict_types=1);

namespace App\Modules\Promotion\Application;

use App\Core\Database\Connection;
use App\Core\Support\Clock;
use App\Modules\Promotion\Contracts\PromoRejected;
use App\Modules\Promotion\Contracts\Promotions;
use DateTimeImmutable;

final class PromotionService implements Promotions
{
    public function __construct(private readonly Connection $db, private readonly Clock $clock)
    {
    }

    public function quote(string $code, int $hotelId, int $userId, int $nights, int $subtotal, DateTimeImmutable $today): array
    {
        $promo = $this->db->selectOne('SELECT * FROM promo_codes WHERE code = ?', [self::normalize($code)]);
        if ($promo === null || !$promo['is_active'] || ($promo['hotel_id'] !== null && (int) $promo['hotel_id'] !== $hotelId)) {
            throw new PromoRejected(__('This code is not valid for this hotel.'));
        }
        $day = $today->format('Y-m-d');
        if ($promo['starts_on'] !== null && $day < $promo['starts_on']) {
            throw new PromoRejected(__('This code starts on :date.', ['date' => fdate((string) $promo['starts_on'], 'j M Y')]));
        }
        if ($promo['ends_on'] !== null && $day > $promo['ends_on']) {
            throw new PromoRejected(__('This code has expired.'));
        }
        if ($nights < (int) $promo['min_nights']) {
            throw new PromoRejected(__n('This code needs a stay of at least :count night.|This code needs a stay of at least :count nights.', (int) $promo['min_nights']));
        }
        $this->assertUsesLeft($promo, $userId);

        return [
            'promo_id' => (int) $promo['id'],
            'code' => (string) $promo['code'],
            'discount' => self::discount($promo, $subtotal),
            'label' => $promo['discount_type'] === 'percent'
                ? __(':value% off', ['value' => (int) $promo['discount_value']])
                : __(':amount off', ['amount' => money((int) $promo['discount_value'])]),
        ];
    }

    public function redeem(int $promoId, int $bookingId, int $userId, int $amount): void
    {
        $promo = $this->db->selectOne('SELECT * FROM promo_codes WHERE id = ? FOR UPDATE', [$promoId])
            ?? throw new PromoRejected(__('This code is not valid for this hotel.'));
        $this->assertUsesLeft($promo, $userId);

        $this->db->insert('promo_redemptions', [
            'promo_code_id' => $promoId,
            'booking_id' => $bookingId,
            'user_id' => $userId,
            'amount' => $amount,
            'created_at' => $this->clock->now()->format('Y-m-d H:i:s'),
        ]);
        $this->db->execute('UPDATE promo_codes SET uses = uses + 1 WHERE id = ?', [$promoId]);
    }

    public function release(int $bookingId): void
    {
        $this->db->transaction(function () use ($bookingId): void {
            $row = $this->db->selectOne(
                'SELECT id, promo_code_id FROM promo_redemptions WHERE booking_id = ? AND released_at IS NULL FOR UPDATE',
                [$bookingId],
            );
            if ($row === null) {
                return;
            }
            $this->db->execute('UPDATE promo_redemptions SET released_at = ? WHERE id = ?', [$this->clock->now()->format('Y-m-d H:i:s'), $row['id']]);
            $this->db->execute('UPDATE promo_codes SET uses = GREATEST(uses - 1, 0) WHERE id = ?', [$row['promo_code_id']]);
        });
    }

    public static function normalize(string $code): string
    {
        return strtoupper(preg_replace('/\s+/', '', $code) ?? '');
    }

    /** @param array<string, mixed> $promo */
    public static function discount(array $promo, int $subtotal): int
    {
        $discount = $promo['discount_type'] === 'percent'
            ? intdiv($subtotal * (int) $promo['discount_value'], 100)
            : (int) $promo['discount_value'];
        if ($promo['max_discount'] !== null) {
            $discount = min($discount, (int) $promo['max_discount']);
        }

        return max(0, min($discount, $subtotal));
    }

    /** @param array<string, mixed> $promo */
    private function assertUsesLeft(array $promo, int $userId): void
    {
        if ($promo['max_uses'] !== null && (int) $promo['uses'] >= (int) $promo['max_uses']) {
            throw new PromoRejected(__('This code has been fully used.'));
        }
        if ($promo['max_uses_per_user'] !== null) {
            $mine = (int) $this->db->scalar(
                'SELECT COUNT(*) FROM promo_redemptions WHERE promo_code_id = ? AND user_id = ? AND released_at IS NULL',
                [$promo['id'], $userId],
            );
            if ($mine >= (int) $promo['max_uses_per_user']) {
                throw new PromoRejected(__('You have already used this code.'));
            }
        }
    }
}
