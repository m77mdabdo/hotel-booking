<?php

declare(strict_types=1);

namespace App\Core\Cache;

use App\Core\Support\Clock;
use Closure;

final class ArrayCache implements Cache
{
    /** @var array<string, array{value: mixed, expires: int}> */
    private array $items = [];

    public function __construct(private readonly Clock $clock)
    {
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $item = $this->items[$key] ?? null;
        if ($item === null || $item['expires'] <= $this->now()) {
            unset($this->items[$key]);

            return $default;
        }

        return $item['value'];
    }

    public function set(string $key, mixed $value, int $ttlSeconds): void
    {
        $this->items[$key] = ['value' => $value, 'expires' => $this->now() + $ttlSeconds];
    }

    public function delete(string $key): void
    {
        unset($this->items[$key]);
    }

    public function increment(string $key, int $ttlSeconds): int
    {
        $current = $this->get($key);
        if ($current === null) {
            $this->set($key, 1, $ttlSeconds);

            return 1;
        }

        $this->items[$key]['value'] = (int) $current + 1;

        return (int) $this->items[$key]['value'];
    }

    public function ttl(string $key): int
    {
        return $this->get($key) === null ? 0 : max(0, $this->items[$key]['expires'] - $this->now());
    }

    public function remember(string $key, int $ttlSeconds, Closure $callback): mixed
    {
        $value = $this->get($key);
        if ($value === null) {
            $value = $callback();
            $this->set($key, $value, $ttlSeconds);
        }

        return $value;
    }

    private function now(): int
    {
        return $this->clock->now()->getTimestamp();
    }
}
