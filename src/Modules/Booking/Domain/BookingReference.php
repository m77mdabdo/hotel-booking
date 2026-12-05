<?php

declare(strict_types=1);

namespace App\Modules\Booking\Domain;

/** Human-friendly, non-sequential booking code (no 0/O/1/I to avoid confusion on the phone). */
final class BookingReference
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public static function generate(): string
    {
        $reference = 'NZ';
        for ($i = 0; $i < 8; $i++) {
            $reference .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return $reference;
    }

    public static function isValid(string $reference): bool
    {
        return preg_match('/^NZ[' . self::ALPHABET . ']{8}$/', $reference) === 1;
    }
}
