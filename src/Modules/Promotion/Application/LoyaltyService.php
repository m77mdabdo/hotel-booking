<?php

declare(strict_types=1);

namespace App\Modules\Promotion\Application;

use App\Core\Database\Connection;
use App\Core\Support\Clock;
use App\Modules\Promotion\Contracts\LoyaltyWallet;
use App\Modules\Promotion\Contracts\PromoRejected;
use PDOException;

final class LoyaltyService implements LoyaltyWallet
{
    public function __construct(private readonly Connection $db, private readonly Clock $clock)
    {
    }

    public function balance(int $userId): int
    {
        return (int) ($this->db->scalar('SELECT balance FROM loyalty_accounts WHERE user_id = ?', [$userId]) ?? 0);
    }

    public function redeemable(int $userId, int $bookingTotal): int
    {
        $cap = intdiv(intdiv($bookingTotal * self::MAX_SHARE_PERCENT, 100), self::POINT_VALUE);
        $points = min($this->balance($userId), $cap);

        return $points >= self::MIN_REDEEM ? $points : 0;
    }

    public function spend(int $userId, int $points, int $bookingId): void
    {
        if ($points < self::MIN_REDEEM) {
            throw new PromoRejected(__('Use at least :min points.', ['min' => self::MIN_REDEEM]));
        }
        $this->db->transaction(function () use ($userId, $points, $bookingId): void {
            $balance = (int) ($this->db->scalar('SELECT balance FROM loyalty_accounts WHERE user_id = ? FOR UPDATE', [$userId]) ?? 0);
            if ($balance < $points) {
                throw new PromoRejected(__('You do not have enough points.'));
            }
            $this->move($userId, $bookingId, 'redeem', -$points);
        });
    }

    /** Points for a completed stay: 1 point per SAR 1 paid in money (points used are not rewarded again). */
    public function earnForStay(int $userId, int $bookingId, int $amountPaid): int
    {
        $points = intdiv($amountPaid, 100);
        if ($points <= 0) {
            return 0;
        }

        return $this->once(fn () => $this->move($userId, $bookingId, 'earn', $points)) ? $points : 0;
    }

    /** Returns spent points when the booking is cancelled or expires. */
    public function refundForBooking(int $bookingId): int
    {
        $spent = $this->db->selectOne("SELECT user_id, points FROM loyalty_transactions WHERE booking_id = ? AND type = 'redeem'", [$bookingId]);
        if ($spent === null) {
            return 0;
        }
        $points = -(int) $spent['points'];

        return $this->once(fn () => $this->move((int) $spent['user_id'], $bookingId, 'refund', $points)) ? $points : 0;
    }

    /** @return list<array{type: string, points: int, booking_id: ?int, reference: ?string, created_at: string}> */
    public function history(int $userId, int $limit = 30): array
    {
        return array_map(static fn (array $r) => [
            'type' => (string) $r['type'],
            'points' => (int) $r['points'],
            'booking_id' => $r['booking_id'] !== null ? (int) $r['booking_id'] : null,
            'reference' => $r['reference'] !== null ? (string) $r['reference'] : null,
            'created_at' => (string) $r['created_at'],
        ], $this->db->select(
            'SELECT t.type, t.points, t.booking_id, b.reference, t.created_at
             FROM loyalty_transactions t LEFT JOIN bookings b ON b.id = t.booking_id
             WHERE t.user_id = ? ORDER BY t.id DESC LIMIT ?',
            [$userId, $limit],
        ));
    }

    public function lifetimeEarned(int $userId): int
    {
        return (int) ($this->db->scalar('SELECT lifetime_earned FROM loyalty_accounts WHERE user_id = ?', [$userId]) ?? 0);
    }

    private function move(int $userId, ?int $bookingId, string $type, int $points): void
    {
        $now = $this->clock->now()->format('Y-m-d H:i:s');
        $this->db->insert('loyalty_transactions', [
            'user_id' => $userId,
            'booking_id' => $bookingId,
            'type' => $type,
            'points' => $points,
            'created_at' => $now,
        ]);
        $earned = $type === 'earn' ? $points : 0;
        $updated = $this->db->execute(
            'UPDATE loyalty_accounts SET balance = balance + ?, lifetime_earned = lifetime_earned + ?, updated_at = ? WHERE user_id = ?',
            [$points, $earned, $now, $userId],
        );
        if ($updated === 0) {
            $this->db->insert('loyalty_accounts', ['user_id' => $userId, 'balance' => $points, 'lifetime_earned' => $earned, 'updated_at' => $now]);
        }
    }

    /** Runs a movement once; the unique (booking_id, type) key turns a repeat into a no-op. */
    private function once(callable $movement): bool
    {
        try {
            $this->db->transaction(static function () use ($movement): void {
                $movement();
            });

            return true;
        } catch (PDOException $e) {
            if (Connection::isUniqueViolation($e)) {
                return false;
            }
            throw $e;
        }
    }
}
