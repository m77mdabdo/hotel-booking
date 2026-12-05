<?php

declare(strict_types=1);

namespace App\Core\Http;

use RuntimeException;

class HttpException extends RuntimeException
{
    /** @param array<string, string> $headers */
    public function __construct(
        private readonly int $status,
        string $message = '',
        private readonly array $headers = [],
    ) {
        parent::__construct($message !== '' ? $message : self::defaultMessage($status), $status);
    }

    public static function notFound(string $message = ''): self
    {
        return new self(404, $message);
    }

    public static function forbidden(string $message = ''): self
    {
        return new self(403, $message);
    }

    public function status(): int
    {
        return $this->status;
    }

    /** @return array<string, string> */
    public function headers(): array
    {
        return $this->headers;
    }

    private static function defaultMessage(int $status): string
    {
        return match ($status) {
            400 => 'Bad request.',
            403 => 'You are not allowed to do that.',
            404 => 'We could not find that page.',
            405 => 'Method not allowed.',
            419 => 'Your session expired. Please refresh the page and try again.',
            429 => 'Too many attempts. Please wait a moment and try again.',
            default => 'Something went wrong.',
        };
    }
}
