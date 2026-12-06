<?php

declare(strict_types=1);

namespace App\Core\Http;

final class Response
{
    /** @param array<string, string> $headers */
    public function __construct(
        private string $body = '',
        private int $status = 200,
        private array $headers = [],
    ) {
    }

    public static function html(string $body, int $status = 200): self
    {
        return new self($body, $status, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    /** @param array<mixed> $data */
    public static function json(array $data, int $status = 200): self
    {
        return new self(
            (string) json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            $status,
            ['Content-Type' => 'application/json'],
        );
    }

    public static function redirect(string $url, int $status = 302): self
    {
        return new self('', $status, ['Location' => $url]);
    }

    public function status(): int
    {
        return $this->status;
    }

    public function body(): string
    {
        return $this->body;
    }

    public function header(string $name): ?string
    {
        foreach ($this->headers as $key => $value) {
            if (strcasecmp($key, $name) === 0) {
                return $value;
            }
        }

        return null;
    }

    /** @return array<string, string> */
    public function headers(): array
    {
        return $this->headers;
    }

    public function withHeader(string $name, string $value): self
    {
        $clone = clone $this;
        $clone->headers[$name] = $value;

        return $clone;
    }

    /** Adds a cookie (Lax, HttpOnly) without dropping cookies already on the response. */
    public function withCookie(string $name, string $value, int $maxAge, string $path = '/', bool $secure = false): self
    {
        $cookie = sprintf('%s=%s; Max-Age=%d; Path=%s; SameSite=Lax; HttpOnly%s', $name, rawurlencode($value), $maxAge, $path, $secure ? '; Secure' : '');
        $existing = $this->header('Set-Cookie');
        $clone = clone $this;
        foreach (array_keys($clone->headers) as $key) {
            if (strcasecmp($key, 'Set-Cookie') === 0) {
                unset($clone->headers[$key]);
            }
        }
        $clone->headers['Set-Cookie'] = $existing === null ? $cookie : $existing . "\n" . $cookie;

        return $clone;
    }

    public function isRedirect(): bool
    {
        return $this->status >= 300 && $this->status < 400;
    }

    public function send(): void
    {
        if (!headers_sent()) {
            http_response_code($this->status);
            foreach ($this->headers as $name => $value) {
                // Several cookies may be set: never let one Set-Cookie replace another (or the session's).
                foreach (strcasecmp($name, 'Set-Cookie') === 0 ? explode("\n", $value) : [$value] as $line) {
                    header($name . ': ' . $line, strcasecmp($name, 'Set-Cookie') !== 0);
                }
            }
        }

        echo $this->body;
    }
}
