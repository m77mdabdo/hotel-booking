<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application;

/**
 * The QR payload of a Saudi simplified tax invoice (ZATCA phase 1): TLV fields encoded in Base64.
 * 1 seller name · 2 VAT number · 3 time stamp · 4 total with VAT · 5 VAT amount.
 */
final class ZatcaQr
{
    public static function payload(string $seller, string $vatNumber, string $timestamp, string $total, string $vat): string
    {
        $tlv = '';
        foreach ([1 => $seller, 2 => $vatNumber, 3 => $timestamp, 4 => $total, 5 => $vat] as $tag => $value) {
            if (strlen($value) > 255) {
                $value = substr($value, 0, 255);
            }
            $tlv .= chr($tag) . chr(strlen($value)) . $value;
        }

        return base64_encode($tlv);
    }

    /** @return array<int, string> tag => value (used by tests and the invoice page) */
    public static function decode(string $payload): array
    {
        $bytes = (string) base64_decode($payload, true);
        $fields = [];
        for ($i = 0; $i + 1 < strlen($bytes);) {
            $tag = ord($bytes[$i]);
            $length = ord($bytes[$i + 1]);
            $fields[$tag] = substr($bytes, $i + 2, $length);
            $i += 2 + $length;
        }

        return $fields;
    }
}
