<?php

declare(strict_types=1);

namespace App\Modules\Hotel\Application;

use App\Core\Events\Listener;

/** Any catalog change bumps the cache version so public pages never show stale data for long. */
final class InvalidateCatalogCache implements Listener
{
    public function __construct(private readonly CatalogCache $cache)
    {
    }

    public function handle(object $event): void
    {
        $this->cache->invalidate();
    }
}
