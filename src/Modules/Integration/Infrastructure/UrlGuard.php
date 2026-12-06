<?php

declare(strict_types=1);

namespace App\Modules\Integration\Infrastructure;

/**
 * SSRF protection for user-supplied webhook URLs: only http(s), no credentials,
 * and (outside local development) only public IP addresses.
 */
final class UrlGuard
{
    public function __construct(private readonly bool $allowPrivateNetworks = false)
    {
    }

    public function check(string $url): ?string
    {
        $parts = parse_url($url);
        if ($parts === false || !isset($parts['scheme'], $parts['host'])) {
            return 'Enter a full URL, e.g. https://pms.example.com/hooks/nuzul.';
        }
        $scheme = strtolower($parts['scheme']);
        if (!in_array($scheme, ['https', 'http'], true)) {
            return 'Only http(s) URLs are allowed.';
        }
        if (!$this->allowPrivateNetworks && $scheme !== 'https') {
            return 'Webhook URLs must use https.';
        }
        if (isset($parts['user']) || isset($parts['pass'])) {
            return 'Do not put credentials in the URL; use the signing secret instead.';
        }
        if ($this->allowPrivateNetworks) {
            return null;
        }

        $ips = filter_var($parts['host'], FILTER_VALIDATE_IP) ? [$parts['host']] : (gethostbynamel($parts['host']) ?: []);
        if ($ips === []) {
            return 'The host name could not be resolved.';
        }
        foreach ($ips as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return 'Webhook URLs must point to a public address.';
            }
        }

        return null;
    }
}
