<?php

declare(strict_types=1);

namespace App\Core\Session;

/**
 * Session facade over a storage array: $_SESSION in production, a plain array in tests.
 * Supports flash data that survives exactly one following request.
 */
final class Session
{
    /** @var array<string, mixed> */
    private array $storage = [];

    private bool $native = false;

    private bool $started = false;

    /** @param array<string, mixed>|null $storage Pass an array by reference for in-memory sessions. */
    public function useArrayStorage(?array &$storage = null): void
    {
        if ($storage === null) {
            $storage = [];
        }
        $this->storage = &$storage;
        $this->native = false;
        $this->started = true;
        $this->ageFlashData();
    }

    /** @param array{lifetime: int, secure: bool, name: string} $options */
    public function startNative(array $options, ?\SessionHandlerInterface $handler = null): void
    {
        if ($this->started) {
            return;
        }

        if (session_status() !== PHP_SESSION_ACTIVE) {
            if ($handler !== null) {
                session_set_save_handler($handler, true);
            }
            ini_set('session.use_strict_mode', '1');
            ini_set('session.use_only_cookies', '1');
            ini_set('session.gc_maxlifetime', (string) ($options['lifetime'] * 60));
            session_name($options['name']);
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'secure' => $options['secure'],
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }

        $this->storage = &$_SESSION;
        $this->native = true;
        $this->started = true;
        $this->ageFlashData();
    }

    public function isStarted(): bool
    {
        return $this->started;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->storage[$key] ?? $default;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->storage);
    }

    public function put(string $key, mixed $value): void
    {
        $this->storage[$key] = $value;
    }

    public function forget(string $key): void
    {
        unset($this->storage[$key]);
    }

    public function pull(string $key, mixed $default = null): mixed
    {
        $value = $this->get($key, $default);
        $this->forget($key);

        return $value;
    }

    /** Value available on the next request only. */
    public function flash(string $key, mixed $value): void
    {
        $this->storage['_flash']['new'][$key] = $value;
    }

    public function getFlash(string $key, mixed $default = null): mixed
    {
        return $this->storage['_flash']['old'][$key] ?? $this->storage['_flash']['new'][$key] ?? $default;
    }

    /** New session id, same data — call after login to prevent session fixation. */
    public function regenerate(): void
    {
        if ($this->native && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        unset($this->storage['_token']);
    }

    /** Wipe everything — used on logout. */
    public function invalidate(): void
    {
        foreach (array_keys($this->storage) as $key) {
            unset($this->storage[$key]);
        }
        $this->regenerate();
    }

    public function id(): string
    {
        return $this->native ? (string) session_id() : 'array-session';
    }

    private function ageFlashData(): void
    {
        $this->storage['_flash']['old'] = $this->storage['_flash']['new'] ?? [];
        $this->storage['_flash']['new'] = [];
    }
}
