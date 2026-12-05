<?php

declare(strict_types=1);

namespace App\Core\Queue;

interface Queue
{
    public function push(Job $job, string $queue = 'default', int $delaySeconds = 0): void;
}
