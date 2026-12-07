<?php

declare(strict_types=1);

namespace App\Modules\Payment\Infrastructure;

/**
 * Stripe-style signature: header "t=<unix>,v1=<hex hmac-sha256(secret, "<t>.<body>")>".
 * The timestamp is signed too, so an old request cannot be replayed outside the tolerance window.
 */
final class SandboxSignature
{
    public const HEADER = 'x-sandbox-signature';
    public const TOLERANCE_SECONDS = 300;

    public static function sign(string $secret, string $body, int $timestamp): string
    {
        return 't=' . $timestamp . ',v1=' . hash_hmac('sha256', $timestamp . '.' . $body, $secret);
    }

    public static function verify(string $secret, string $body, ?string $header, int $now): bool
    {
        if ($secret === '' || $header === null) {
            return false;
        }
        $parts = [];
        foreach (explode(',', $header) as $pair) {
            [$k, $v] = array_pad(explode('=', trim($pair), 2), 2, '');
            $parts[$k] = $v;
        }
        $timestamp = (int) ($parts['t'] ?? 0);
        if ($timestamp === 0 || abs($now - $timestamp) > self::TOLERANCE_SECONDS) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $timestamp . '.' . $body, $secret), (string) ($parts['v1'] ?? ''));
    }
}
