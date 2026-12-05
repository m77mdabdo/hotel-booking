<?php

declare(strict_types=1);

namespace App\Modules\Booking\Domain;

use DateTimeImmutable;

/** Check-in/check-out pair. Nights are [check_in, check_out). */
final class Stay
{
    public readonly DateTimeImmutable $checkIn;

    public readonly DateTimeImmutable $checkOut;

    public function __construct(DateTimeImmutable $checkIn, DateTimeImmutable $checkOut)
    {
        $this->checkIn = $checkIn->setTime(0, 0);
        $this->checkOut = $checkOut->setTime(0, 0);

        if ($this->checkOut <= $this->checkIn) {
            throw new InvalidStay('Check-out must be after check-in.');
        }
    }

    public static function fromStrings(string $checkIn, string $checkOut): self
    {
        $in = DateTimeImmutable::createFromFormat('!Y-m-d', $checkIn);
        $out = DateTimeImmutable::createFromFormat('!Y-m-d', $checkOut);
        if ($in === false || $out === false || $in->format('Y-m-d') !== $checkIn || $out->format('Y-m-d') !== $checkOut) {
            throw new InvalidStay('Dates must use the YYYY-MM-DD format.');
        }

        return new self($in, $out);
    }

    /** Builds a stay from request input; null when dates are missing or invalid. */
    public static function tryFrom(mixed $checkIn, mixed $checkOut): ?self
    {
        if (!is_string($checkIn) || !is_string($checkOut) || $checkIn === '' || $checkOut === '') {
            return null;
        }

        try {
            return self::fromStrings($checkIn, $checkOut);
        } catch (InvalidStay) {
            return null;
        }
    }

    public function nights(): int
    {
        return (int) $this->checkIn->diff($this->checkOut)->days;
    }

    /** @return list<string> Y-m-d of every night. */
    public function nightDates(): array
    {
        $dates = [];
        for ($day = $this->checkIn; $day < $this->checkOut; $day = $day->modify('+1 day')) {
            $dates[] = $day->format('Y-m-d');
        }

        return $dates;
    }

    public function checkInString(): string
    {
        return $this->checkIn->format('Y-m-d');
    }

    public function checkOutString(): string
    {
        return $this->checkOut->format('Y-m-d');
    }

    public function overlaps(self $other): bool
    {
        return $this->checkIn < $other->checkOut && $other->checkIn < $this->checkOut;
    }
}
