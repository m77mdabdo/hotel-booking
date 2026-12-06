<?php

declare(strict_types=1);

namespace App\Core\Queue;

use App\Core\Container;
use App\Core\Log\Logger;
use Throwable;

/**
 * Runs jobs immediately — for local development without a worker.
 * A failing job is logged, never allowed to break the request that triggered it
 * (e.g. a hotel's broken webhook endpoint must not fail a guest's booking).
 */
final class SyncQueue implements Queue
{
    public function __construct(private readonly Container $container, private readonly ?Logger $logger = null)
    {
    }

    public function push(Job $job, string $queue = 'default', int $delaySeconds = 0): void
    {
        try {
            $job->handle($this->container);
        } catch (Throwable $e) {
            $this->logger?->error('Job failed (sync queue)', ['job' => $job::class, 'error' => $e->getMessage()]);
        }
    }
}
