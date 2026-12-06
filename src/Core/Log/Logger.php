<?php

declare(strict_types=1);

namespace App\Core\Log;

use App\Core\Support\Clock;

/** JSON-lines logger: one file per day in storage/logs. */
final class Logger
{
    private string $requestId;

    public function __construct(private readonly string $directory, private readonly Clock $clock)
    {
        $this->requestId = bin2hex(random_bytes(6));
    }

    /** @param array<string, mixed> $context */
    public function info(string $message, array $context = []): void
    {
        $this->write('info', $message, $context);
    }

    /** @param array<string, mixed> $context */
    public function warning(string $message, array $context = []): void
    {
        $this->write('warning', $message, $context);
    }

    /** @param array<string, mixed> $context */
    public function error(string $message, array $context = []): void
    {
        $this->write('error', $message, $context);
    }

    /** @param array<string, mixed> $context */
    private function write(string $level, string $message, array $context): void
    {
        if (!is_dir($this->directory)) {
            @mkdir($this->directory, 0775, true);
        }

        $now = $this->clock->now();
        $line = json_encode([
            'time' => $now->format(DATE_ATOM),
            'level' => $level,
            'request_id' => $this->requestId,
            'message' => $message,
            'context' => $context,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);

        @file_put_contents(
            $this->directory . '/app-' . $now->format('Y-m-d') . '.log',
            $line . PHP_EOL,
            FILE_APPEND | LOCK_EX,
        );
    }
}
