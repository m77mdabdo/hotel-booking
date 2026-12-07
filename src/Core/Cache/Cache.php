<?php

declare(strict_types=1);

namespace App\Core\Cache;

use Closure;

interface Cache
{
    public function get(string $key, mixed $default = null): mixed;

    public function set(string $key, mixed $value, int $ttlSeconds): void;

    public function delete(string $key): void;

    /**
     * Increments a counter, creating it with the given TTL when missing. Returns the new value.
     */
    public function increment(string $key, int $ttlSeconds): int;

    /** Seconds until the key expires (0 when missing). */
    public function ttl(string $key): int;

    /**
     * @template T
     * @param Closure(): T $callback
     * @return T
     */
    public function remember(string $key, int $ttlSeconds, Closure $callback): mixed;
}
