<?php

declare(strict_types=1);

namespace App\Modules\Hotel\Application;

use App\Core\Cache\Cache;
use Closure;

/**
 * Cache-aside for public catalog reads. Instead of deleting many keys on change,
 * every key embeds a version number; bumping the version invalidates all of them at once.
 */
final class CatalogCache
{
    private const VERSION_KEY = 'catalog:version';

    public function __construct(private readonly Cache $cache)
    {
    }

    /**
     * @template T
     * @param Closure(): T $callback
     * @return T
     */
    public function remember(string $key, int $ttl, Closure $callback): mixed
    {
        return $this->cache->remember('catalog:v' . $this->version() . ':' . $key, $ttl, $callback);
    }

    public function invalidate(): void
    {
        $this->cache->set(self::VERSION_KEY, $this->version() + 1, 86400 * 30);
    }

    private function version(): int
    {
        return (int) $this->cache->get(self::VERSION_KEY, 1);
    }
}
