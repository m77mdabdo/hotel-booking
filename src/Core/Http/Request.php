<?php

declare(strict_types=1);

namespace App\Core\Http;

final class Request
{
    /** @var array<string, mixed> Route parameters and values set by middleware. */
    private array $attributes = [];

    /** Raw request body; read lazily from php://input for real requests. */
    private ?string $content = null;

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $body
     * @param array<string, mixed> $server
     * @param array<string, string> $cookies
     * @param array<string, mixed> $files
     */
    public function __construct(
        private string $method,
        private string $path,
        private array $query = [],
        private array $body = [],
        private array $server = [],
        private array $cookies = [],
        private array $files = [],
    ) {
        $this->method = strtoupper($method);
        $this->path = '/' . trim($path, '/');

        // HTML forms can only send GET/POST; allow PUT/PATCH/DELETE via a hidden _method field.
        if ($this->method === 'POST' && isset($body['_method']) && is_string($body['_method'])) {
            $override = strtoupper($body['_method']);
            if (in_array($override, ['PUT', 'PATCH', 'DELETE'], true)) {
                $this->method = $override;
            }
        }
    }

    public static function fromGlobals(string $basePath = ''): self
    {
        $uri = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        if ($basePath !== '' && str_starts_with($uri, $basePath)) {
            $uri = substr($uri, strlen($basePath));
        }
        // Requests rewritten from the project root may still contain /public.
        if (str_starts_with($uri, '/public/') || $uri === '/public') {
            $uri = substr($uri, 7);
        }

        return new self(
            $_SERVER['REQUEST_METHOD'] ?? 'GET',
            rawurldecode($uri ?: '/'),
            $_GET,
            $_POST,
            $_SERVER,
            $_COOKIE,
            $_FILES,
        );
    }

    /**
     * Factory for tests and the console.
     *
     * @param array<string, mixed> $params
     * @param array<string, mixed> $server
     */
    public static function create(string $method, string $uri, array $params = [], array $server = []): self
    {
        $path = (string) parse_url($uri, PHP_URL_PATH);
        $query = [];
        parse_str((string) parse_url($uri, PHP_URL_QUERY), $query);

        $isRead = in_array(strtoupper($method), ['GET', 'HEAD'], true);

        return new self(
            $method,
            $path,
            $isRead ? array_merge($query, $params) : $query,
            $isRead ? [] : $params,
            $server + ['REMOTE_ADDR' => '127.0.0.1', 'HTTP_USER_AGENT' => 'test'],
        );
    }

    /** Builds a request with a raw body (JSON webhooks in tests and tools). */
    public static function createRaw(string $method, string $uri, string $content, array $server = []): self
    {
        $request = self::create($method, $uri, [], $server);
        $request->content = $content;

        return $request;
    }

    /** The exact bytes that were sent — needed to verify webhook signatures. */
    public function content(): string
    {
        return $this->content ??= (string) file_get_contents('php://input');
    }

    /** @return array<string, string> lower-cased header name => value */
    public function headers(): array
    {
        $headers = [];
        foreach ($this->server as $key => $value) {
            if (is_string($value) && str_starts_with((string) $key, 'HTTP_')) {
                $headers[strtolower(str_replace('_', '-', substr((string) $key, 5)))] = $value;
            }
        }

        return $headers;
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    /** Path plus query string, e.g. "/hotels?city=Riyadh" (used to come back after a language switch). */
    public function fullPath(): string
    {
        return $this->path . ($this->query === [] ? '' : '?' . http_build_query($this->query));
    }

    public function isMethod(string $method): bool
    {
        return $this->method === strtoupper($method);
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $this->query[$key] ?? $default;
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    public function string(string $key, string $default = ''): string
    {
        $value = $this->input($key, $default);

        return is_scalar($value) ? trim((string) $value) : $default;
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        return array_merge($this->query, $this->body);
    }

    /**
     * @param list<string> $keys
     * @return array<string, mixed>
     */
    public function only(array $keys): array
    {
        $all = $this->all();

        return array_intersect_key($all, array_flip($keys));
    }

    /** @return array<string, mixed>|null */
    public function file(string $key): ?array
    {
        $file = $this->files[$key] ?? null;

        return is_array($file) ? $file : null;
    }

    public function header(string $name, ?string $default = null): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        $value = $this->server[$key] ?? null;

        return is_string($value) ? $value : $default;
    }

    public function cookie(string $name): ?string
    {
        return $this->cookies[$name] ?? null;
    }

    public function ip(): string
    {
        return (string) ($this->server['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    public function isSecure(): bool
    {
        $https = $this->server['HTTPS'] ?? '';

        return ($https !== '' && $https !== 'off') || ($this->server['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    }

    public function wantsJson(): bool
    {
        return str_contains((string) $this->header('Accept'), 'application/json');
    }

    public function setAttribute(string $key, mixed $value): void
    {
        $this->attributes[$key] = $value;
    }

    public function attribute(string $key, mixed $default = null): mixed
    {
        return $this->attributes[$key] ?? $default;
    }
}
