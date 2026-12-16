<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application;

use App\Core\Database\Connection;
use App\Core\Support\Clock;
use App\Modules\Booking\Contracts\BookingDetails;
use App\Modules\Booking\Domain\Booking;
use PDOException;

/**
 * VAT invoices for stays. Hotel prices include 15% VAT, so the tax is taken out of the total.
 * Invoices are numbered per hotel without gaps (the sequence row is locked while numbering) and
 * never change; a cancelled paid booking gets a credit note instead.
 */
final class InvoiceService
{
    public const VAT_PERCENT = 15;

    public function __construct(
        private readonly Connection $db,
        private readonly Clock $clock,
        private readonly BookingDetails $bookings,
    ) {
    }

    /** Issues the invoice of a booking once; returns the existing one on repeat. */
    public function issueFor(int $bookingId): ?int
    {
        return $this->issue($bookingId, 'invoice');
    }

    /** Credit note that cancels a booking's invoice (only when an invoice exists). */
    public function creditFor(int $bookingId): ?int
    {
        $invoiceId = $this->db->scalar("SELECT id FROM invoices WHERE booking_id = ? AND type = 'invoice'", [$bookingId]);

        return $invoiceId === null ? null : $this->issue($bookingId, 'credit_note', (int) $invoiceId);
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return $this->hydrate($this->db->selectOne('SELECT * FROM invoices WHERE id = ?', [$id]));
    }

    /** @return list<array<string, mixed>> */
    public function forBooking(int $bookingId): array
    {
        return array_map(fn (array $r) => $this->hydrate($r), $this->db->select('SELECT * FROM invoices WHERE booking_id = ? ORDER BY id', [$bookingId]));
    }

    /** @return list<array<string, mixed>> */
    public function forHotel(int $hotelId, int $limit = 100): array
    {
        return $this->db->select(
            'SELECT i.id, i.number, i.type, i.buyer_name, i.total, i.vat, i.currency, i.issued_at, b.reference
             FROM invoices i JOIN bookings b ON b.id = i.booking_id WHERE i.hotel_id = ? ORDER BY i.id DESC LIMIT ?',
            [$hotelId, $limit],
        );
    }

    /** @return array{total: int, vat: int, count: int} */
    public function totals(int $hotelId, string $month): array
    {
        // A date range, not DATE_FORMAT(...) = ?: comparing the two strings fails on servers whose
        // default collation differs from the connection's ("Illegal mix of collations").
        $start = new \DateTimeImmutable($month . '-01 00:00:00');
        $row = $this->db->selectOne(
            "SELECT COUNT(*) AS n,
                    COALESCE(SUM(CASE WHEN type = 'invoice' THEN total ELSE -total END), 0) AS total,
                    COALESCE(SUM(CASE WHEN type = 'invoice' THEN vat ELSE -vat END), 0) AS vat
             FROM invoices WHERE hotel_id = ? AND issued_at >= ? AND issued_at < ?",
            [$hotelId, $start->format('Y-m-d H:i:s'), $start->modify('+1 month')->format('Y-m-d H:i:s')],
        ) ?? [];

        return ['total' => (int) ($row['total'] ?? 0), 'vat' => (int) ($row['vat'] ?? 0), 'count' => (int) ($row['n'] ?? 0)];
    }

    /** @return array{subtotal: int, vat: int, total: int} */
    public static function split(int $totalInclusive): array
    {
        $vat = (int) round($totalInclusive * self::VAT_PERCENT / (100 + self::VAT_PERCENT));

        return ['subtotal' => $totalInclusive - $vat, 'vat' => $vat, 'total' => $totalInclusive];
    }

    private function issue(int $bookingId, string $type, ?int $relatedId = null): ?int
    {
        $existing = $this->db->scalar('SELECT id FROM invoices WHERE booking_id = ? AND type = ?', [$bookingId, $type]);
        if ($existing !== null) {
            return (int) $existing;
        }
        $booking = $this->bookings->find($bookingId);
        if ($booking === null) {
            return null;
        }
        $hotel = $this->db->selectOne('SELECT name, legal_name, vat_number, address, city FROM hotels WHERE id = ?', [$booking->hotelId]) ?? [];

        try {
            return $this->db->transaction(function () use ($booking, $hotel, $type, $relatedId): int {
                $number = $this->nextNumber($booking->hotelId, $type);
                $amounts = self::split($booking->totalAmount);

                return $this->db->insert('invoices', [
                    'hotel_id' => $booking->hotelId,
                    'booking_id' => $booking->id,
                    'type' => $type,
                    'number' => $number,
                    'related_id' => $relatedId,
                    'seller_name' => (string) ($hotel['legal_name'] ?? '') !== '' ? (string) $hotel['legal_name'] : (string) $hotel['name'],
                    'seller_vat' => $hotel['vat_number'] ?? null,
                    'seller_address' => trim(($hotel['address'] ?? '') . ', ' . ($hotel['city'] ?? ''), ', '),
                    'buyer_name' => $booking->companyName ?? $booking->guestName,
                    'buyer_vat' => $booking->companyVat,
                    'line_items' => json_encode($this->lines($booking), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    'subtotal' => $amounts['subtotal'],
                    'vat' => $amounts['vat'],
                    'total' => $amounts['total'],
                    'currency' => $booking->currency,
                    'issued_at' => $this->clock->now()->format('Y-m-d H:i:s'),
                ]);
            });
        } catch (PDOException $e) {
            if (Connection::isUniqueViolation($e)) {
                $id = $this->db->scalar('SELECT id FROM invoices WHERE booking_id = ? AND type = ?', [$bookingId, $type]);

                return $id !== null ? (int) $id : null;
            }
            throw $e;
        }
    }

    /** @return list<array{description: string, params: array<string, mixed>, quantity: int, unit: int, amount: int}> lines with VAT-inclusive amounts */
    private function lines(Booking $booking): array
    {
        $lines = [[
            'description' => 'Accommodation — :room, :from – :to',
            'params' => ['room' => $booking->roomTypeName, 'from' => ['date' => $booking->stay->checkInString(), 'format' => 'j M'], 'to' => ['date' => $booking->stay->checkOutString(), 'format' => 'j M Y']],
            'quantity' => $booking->stay->nights(),
            'unit' => $booking->nightlyRate,
            'amount' => $booking->roomAmount > 0 ? $booking->roomAmount : $booking->nightlyRate * $booking->stay->nights(),
        ]];
        foreach ($this->bookings->extras($booking->id) as $extra) {
            $lines[] = ['description' => $extra['name'], 'params' => [], 'quantity' => $extra['quantity'], 'unit' => $extra['unit_price'], 'amount' => $extra['amount']];
        }
        if ($booking->discountAmount > 0) {
            $lines[] = ['description' => 'Discount (:code)', 'params' => ['code' => (string) $booking->promoCode], 'quantity' => 1, 'unit' => -$booking->discountAmount, 'amount' => -$booking->discountAmount];
        }
        if ($booking->pointsAmount > 0) {
            $lines[] = ['description' => 'Nuzul points (:points)', 'params' => ['points' => number_format($booking->pointsRedeemed)], 'quantity' => 1, 'unit' => -$booking->pointsAmount, 'amount' => -$booking->pointsAmount];
        }

        return $lines;
    }

    private function nextNumber(int $hotelId, string $type): string
    {
        $this->db->execute('INSERT IGNORE INTO invoice_sequences (hotel_id, last_number) VALUES (?, 0)', [$hotelId]);
        $last = (int) $this->db->scalar('SELECT last_number FROM invoice_sequences WHERE hotel_id = ? FOR UPDATE', [$hotelId]);
        $this->db->execute('UPDATE invoice_sequences SET last_number = ? WHERE hotel_id = ?', [$last + 1, $hotelId]);

        return sprintf('%s-%d-%06d', $type === 'invoice' ? 'INV' : 'CN', $hotelId, $last + 1);
    }

    /** @param array<string, mixed>|null $row */
    private function hydrate(?array $row): ?array
    {
        if ($row === null) {
            return null;
        }
        $row['lines'] = json_decode((string) $row['line_items'], true) ?: [];
        $row['qr'] = $row['seller_vat'] !== null ? ZatcaQr::payload(
            (string) $row['seller_name'],
            (string) $row['seller_vat'],
            (new \DateTimeImmutable((string) $row['issued_at'], new \DateTimeZone('Asia/Riyadh')))->format('Y-m-d\TH:i:sP'),
            number_format((int) $row['total'] / 100, 2, '.', ''),
            number_format((int) $row['vat'] / 100, 2, '.', ''),
        ) : null;

        return $row;
    }
}
