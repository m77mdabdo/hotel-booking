<?php

declare(strict_types=1);

namespace App\Core\Security;

use App\Core\Cache\Cache;

/** Fixed-window rate limiter backed by the cache. */
final class RateLimiter
{
    public function __construct(private readonly Cache $cache)
    {
    }

    /** Records an attempt and returns true when the limit is now exceeded. */
    public function hit(string $key, int $maxAttempts, int $decaySeconds): bool
    {
        return $this->cache->increment('rl:' . $key, $decaySeconds) > $maxAttempts;
    }

    public function tooManyAttempts(string $key, int $maxAttempts): bool
    {
        return (int) $this->cache->get('rl:' . $key, 0) >= $maxAttempts;
    }

    public function availableIn(string $key): int
    {
        return $this->cache->ttl('rl:' . $key);
    }

    public function clear(string $key): void
    {
        $this->cache->delete('rl:' . $key);
    }
}
