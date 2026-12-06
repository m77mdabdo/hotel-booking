<?php

declare(strict_types=1);

namespace App\Modules\Payment\Infrastructure;

use App\Core\Database\Connection;
use App\Core\Support\Clock;

final class PdoPaymentRepository
{
    public function __construct(private readonly Connection $db, private readonly Clock $clock)
    {
    }

    public function create(int $bookingId, string $provider, string $providerRef, int $amount, string $currency): int
    {
        $now = $this->now();

        return $this->db->insert('payments', [
            'booking_id' => $bookingId,
            'provider' => $provider,
            'provider_ref' => $providerRef,
            'amount' => $amount,
            'currency' => $currency,
            'status' => 'created',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /** Row lock so two concurrent return-URL hits cannot both capture. Call inside a transaction. */
    public function lockByProviderRef(string $provider, string $providerRef): ?array
    {
        return $this->db->selectOne('SELECT * FROM payments WHERE provider = ? AND provider_ref = ? FOR UPDATE', [$provider, $providerRef]);
    }

    /** @return array<string, mixed>|null */
    public function capturedForBooking(int $bookingId): ?array
    {
        return $this->db->selectOne("SELECT * FROM payments WHERE booking_id = ? AND status = 'captured' ORDER BY id DESC LIMIT 1", [$bookingId]);
    }

    /** @return array<string, mixed>|null */
    public function findByCaptureRef(string $provider, string $captureRef): ?array
    {
        return $this->db->selectOne('SELECT * FROM payments WHERE provider = ? AND capture_ref = ?', [$provider, $captureRef]);
    }

    /** @return list<array<string, mixed>> */
    public function forBooking(int $bookingId): array
    {
        return $this->db->select('SELECT provider, provider_ref, amount, currency, status, created_at, updated_at FROM payments WHERE booking_id = ? ORDER BY id', [$bookingId]);
    }

    /** @return list<array<string, mixed>> newest first */
    public function recent(?int $beforeId, int $limit): array
    {
        return $this->db->select(
            'SELECT p.*, b.reference, b.hotel_id FROM payments p JOIN bookings b ON b.id = p.booking_id'
            . ($beforeId !== null ? ' WHERE p.id < ?' : '') . ' ORDER BY p.id DESC LIMIT ?',
            $beforeId !== null ? [$beforeId, $limit] : [$limit],
        );
    }

    public function markCaptured(int $id, string $captureRef): void
    {
        $this->db->execute("UPDATE payments SET status = 'captured', capture_ref = ?, updated_at = ? WHERE id = ?", [$captureRef, $this->now(), $id]);
    }

    public function markStatus(int $id, string $status): void
    {
        $this->db->execute('UPDATE payments SET status = ?, updated_at = ? WHERE id = ?', [$status, $this->now(), $id]);
    }

    private function now(): string
    {
        return $this->clock->now()->format('Y-m-d H:i:s');
    }
}
