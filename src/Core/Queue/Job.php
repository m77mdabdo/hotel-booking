<?php

declare(strict_types=1);

namespace App\Core\Queue;

use App\Core\Container;

/**
 * A unit of background work. Jobs must be serializable: keep only scalars/ids as properties.
 */
interface Job
{
    public function handle(Container $container): void;
}
