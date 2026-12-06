<?php

declare(strict_types=1);

namespace App\Modules\Booking\Domain;

use DateTimeImmutable;

final class Booking
{
    public function __construct(
        public readonly int $id,
        public readonly string $reference,
        public readonly int $userId,
        public readonly int $hotelId,
        public readonly string $hotelName,
        public readonly string $hotelSlug,
        public readonly int $roomTypeId,
        public readonly string $roomTypeName,
        public readonly int $roomId,
        public readonly string $roomNumber,
        public readonly string $guestName,
        public readonly string $guestEmail,
        public readonly string $guestPhone,
        public readonly int $guests,
        public readonly Stay $stay,
        public readonly int $nightlyRate,
        public readonly int $totalAmount,
        public readonly string $currency,
        public readonly BookingStatus $status,
        public readonly PaymentMethod $paymentMethod,
        public readonly string $paymentStatus,
        public readonly ?string $specialRequests,
        public readonly ?DateTimeImmutable $expiresAt,
        public readonly int $freeCancellationHours,
        public readonly string $checkInTime,
        public readonly DateTimeImmutable $createdAt,
        public readonly int $roomAmount = 0,
        public readonly int $extrasAmount = 0,
        public readonly int $discountAmount = 0,
        public readonly int $pointsRedeemed = 0,
        public readonly int $pointsAmount = 0,
        public readonly ?string $promoCode = null,
        public readonly ?string $companyName = null,
        public readonly ?string $companyVat = null,
        public readonly ?string $groupReference = null,
    ) {
    }

    /** @param array<string, mixed> $row joined with hotels, room_types and rooms */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (string) $row['reference'],
            (int) $row['user_id'],
            (int) $row['hotel_id'],
            (string) $row['hotel_name'],
            (string) $row['hotel_slug'],
            (int) $row['room_type_id'],
            (string) $row['room_type_name'],
            (int) $row['room_id'],
            (string) $row['room_number'],
            (string) $row['guest_name'],
            (string) $row['guest_email'],
            (string) $row['guest_phone'],
            (int) $row['guests'],
            Stay::fromStrings((string) $row['check_in'], (string) $row['check_out']),
            (int) $row['nightly_rate'],
            (int) $row['total_amount'],
            (string) $row['currency'],
            BookingStatus::from((string) $row['status']),
            PaymentMethod::from((string) $row['payment_method']),
            (string) $row['payment_status'],
            $row['special_requests'] !== null ? (string) $row['special_requests'] : null,
            $row['expires_at'] !== null ? new DateTimeImmutable((string) $row['expires_at']) : null,
            (int) $row['free_cancellation_hours'],
            substr((string) $row['check_in_time'], 0, 5),
            new DateTimeImmutable((string) $row['created_at']),
            (int) ($row['room_amount'] ?? 0),
            (int) ($row['extras_amount'] ?? 0),
            (int) ($row['discount_amount'] ?? 0),
            (int) ($row['points_redeemed'] ?? 0),
            (int) ($row['points_amount'] ?? 0),
            isset($row['promo_code']) ? (string) $row['promo_code'] : null,
            isset($row['company_name']) ? (string) $row['company_name'] : null,
            isset($row['company_vat']) ? (string) $row['company_vat'] : null,
            isset($row['group_reference']) ? (string) $row['group_reference'] : null,
        );
    }

    /** Money actually paid or due (points are not money). */
    public function amountInMoney(): int
    {
        return $this->totalAmount;
    }

    /** Last moment the guest may cancel online for free. */
    public function freeCancellationDeadline(): DateTimeImmutable
    {
        [$h, $m] = array_map('intval', explode(':', $this->checkInTime));

        return $this->stay->checkIn->setTime($h, $m)->modify("-{$this->freeCancellationHours} hours");
    }

    public function guestCanCancel(DateTimeImmutable $now): bool
    {
        return in_array($this->status, [BookingStatus::Pending, BookingStatus::Confirmed], true)
            && $now < $this->freeCancellationDeadline();
    }

    public function isAwaitingPayment(DateTimeImmutable $now): bool
    {
        return $this->status === BookingStatus::Pending && $this->expiresAt !== null && $this->expiresAt > $now;
    }
}
