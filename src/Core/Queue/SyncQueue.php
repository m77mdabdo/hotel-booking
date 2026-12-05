<?php

declare(strict_types=1);

namespace App\Core\Queue;

use App\Core\Container;

/** Runs jobs immediately — for local development without a worker. */
final class SyncQueue implements Queue
{
    public function __construct(private readonly Container $container)
    {
    }

    public function push(Job $job, string $queue = 'default', int $delaySeconds = 0): void
    {
        $job->handle($this->container);
    }
}
