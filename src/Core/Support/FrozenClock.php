<?php

declare(strict_types=1);

namespace App\Core\Support;

use DateTimeImmutable;

/** Deterministic clock for tests. */
final class FrozenClock implements Clock
{
    private DateTimeImmutable $now;

    public function __construct(string $now = '2026-01-10 12:00:00')
    {
        $this->now = new DateTimeImmutable($now);
    }

    public function now(): DateTimeImmutable
    {
        return $this->now;
    }

    public function travel(string $modifier): void
    {
        $this->now = $this->now->modify($modifier);
    }
}
