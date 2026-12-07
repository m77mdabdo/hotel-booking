<?php

declare(strict_types=1);

namespace App\Modules\Promotion\Application;

use App\Core\Database\Connection;
use App\Core\Support\Clock;
use App\Core\Validation\ValidationException;
use PDOException;

/** Creating and listing codes. $hotelId = null means platform-wide codes (platform team only). */
final class PromoCodeAdmin
{
    public function __construct(private readonly Connection $db, private readonly Clock $clock)
    {
    }

    /** @return list<array<string, mixed>> */
    public function list(?int $hotelId): array
    {
        return $this->db->select(
            'SELECT p.*, (SELECT COALESCE(SUM(r.amount), 0) FROM promo_redemptions r WHERE r.promo_code_id = p.id AND r.released_at IS NULL) AS discount_given
             FROM promo_codes p WHERE ' . ($hotelId === null ? 'p.hotel_id IS NULL' : 'p.hotel_id = ?') . ' ORDER BY p.is_active DESC, p.id DESC',
            $hotelId === null ? [] : [$hotelId],
        );
    }

    /** @param array<string, mixed> $data validated input */
    public function create(?int $hotelId, array $data, int $actorId): int
    {
        $code = PromotionService::normalize((string) $data['code']);
        if (!preg_match('/^[A-Z0-9_-]{4,40}$/', $code)) {
            throw ValidationException::withMessage('code', 'Use 4–40 letters, numbers, dashes or underscores.', $data);
        }
        $percent = $data['discount_type'] === 'percent';
        $value = $percent ? (int) $data['discount_value'] : (int) round((float) $data['discount_value'] * 100);
        if ($percent && ($value < 1 || $value > 100)) {
            throw ValidationException::withMessage('discount_value', 'A percentage must be between 1 and 100.', $data);
        }
        if ($value < 1) {
            throw ValidationException::withMessage('discount_value', 'Enter a discount.', $data);
        }
        if ($data['starts_on'] !== null && $data['ends_on'] !== null && $data['ends_on'] < $data['starts_on']) {
            throw ValidationException::withMessage('ends_on', 'The end date must be after the start date.', $data);
        }

        $now = $this->clock->now()->format('Y-m-d H:i:s');
        try {
            return $this->db->insert('promo_codes', [
                'hotel_id' => $hotelId,
                'code' => $code,
                'description' => $data['description'],
                'discount_type' => $percent ? 'percent' : 'fixed',
                'discount_value' => $value,
                'max_discount' => $percent && $data['max_discount'] !== null ? (int) round((float) $data['max_discount'] * 100) : null,
                'min_nights' => (int) ($data['min_nights'] ?? 1),
                'starts_on' => $data['starts_on'],
                'ends_on' => $data['ends_on'],
                'max_uses' => $data['max_uses'],
                'max_uses_per_user' => $data['max_uses_per_user'],
                'is_active' => 1,
                'created_by' => $actorId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } catch (PDOException $e) {
            if (Connection::isUniqueViolation($e)) {
                throw ValidationException::withMessage('code', 'This code already exists. Choose another one.', $data);
            }
            throw $e;
        }
    }

    public function setActive(?int $hotelId, int $id, bool $active): bool
    {
        return $this->db->execute(
            'UPDATE promo_codes SET is_active = ?, updated_at = ? WHERE id = ? AND ' . ($hotelId === null ? 'hotel_id IS NULL' : 'hotel_id = ?'),
            array_merge([$active ? 1 : 0, $this->clock->now()->format('Y-m-d H:i:s'), $id], $hotelId === null ? [] : [$hotelId]),
        ) > 0;
    }
}
