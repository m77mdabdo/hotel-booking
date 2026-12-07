<?php

declare(strict_types=1);

namespace App\Core\Cache;

use App\Core\Support\Clock;
use Closure;

/**
 * File-based cache for single-server installs. Uses flock() so counters stay correct
 * across concurrent PHP processes. Swap for a Redis implementation when scaling out.
 */
final class FileCache implements Cache
{
    public function __construct(private readonly string $directory, private readonly Clock $clock)
    {
        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $item = $this->read($this->path($key));

        return $item === null ? $default : $item['value'];
    }

    public function set(string $key, mixed $value, int $ttlSeconds): void
    {
        $this->write($this->path($key), $value, $this->now() + $ttlSeconds);
    }

    public function delete(string $key): void
    {
        $path = $this->path($key);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    public function increment(string $key, int $ttlSeconds): int
    {
        $path = $this->path($key);
        $handle = fopen($path, 'c+');
        if ($handle === false) {
            return 1;
        }

        try {
            flock($handle, LOCK_EX);
            $raw = stream_get_contents($handle);
            $item = $raw ? @unserialize($raw, ['allowed_classes' => false]) : null;

            if (!is_array($item) || $item['expires'] <= $this->now()) {
                $item = ['value' => 0, 'expires' => $this->now() + $ttlSeconds];
            }
            $item['value'] = (int) $item['value'] + 1;

            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, serialize($item));
            fflush($handle);

            return $item['value'];
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    public function ttl(string $key): int
    {
        $item = $this->read($this->path($key));

        return $item === null ? 0 : max(0, $item['expires'] - $this->now());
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

    private function path(string $key): string
    {
        return $this->directory . '/' . sha1($key) . '.cache';
    }

    /** @return array{value: mixed, expires: int}|null */
    private function read(string $path): ?array
    {
        if (!is_file($path)) {
            return null;
        }

        $raw = @file_get_contents($path);
        $item = $raw ? @unserialize($raw, ['allowed_classes' => false]) : null;
        if (!is_array($item) || $item['expires'] <= $this->now()) {
            return null;
        }

        return $item;
    }

    private function write(string $path, mixed $value, int $expires): void
    {
        $tmp = $path . '.' . bin2hex(random_bytes(4));
        file_put_contents($tmp, serialize(['value' => $value, 'expires' => $expires]));
        rename($tmp, $path);
    }

    private function now(): int
    {
        return $this->clock->now()->getTimestamp();
    }
}
