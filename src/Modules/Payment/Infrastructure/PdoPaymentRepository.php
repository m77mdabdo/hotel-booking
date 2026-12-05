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
