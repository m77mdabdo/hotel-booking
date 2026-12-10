<?php

declare(strict_types=1);

namespace App\Modules\System\Database;

use App\Core\Config;
use App\Core\Database\Migrator;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

/**
 * Puts a DEMO_MODE site back to its original state: empty database, full schema, demo catalog,
 * no files that visitors uploaded and no cached pages. Refuses to run anywhere else.
 */
final class DemoReset
{
    /** Files that ship with the code and must survive a reset. */
    private const KEEP = ['.gitkeep', '.htaccess'];

    public function __construct(
        private readonly Config $config,
        private readonly Migrator $migrator,
        private readonly DemoSeeder $seeder,
        private readonly string $root,
    ) {
    }

    public function run(): string
    {
        if (!$this->config->get('app.demo')) {
            throw new RuntimeException('Refusing to reset: DEMO_MODE is off.');
        }

        $this->migrator->dropAll();
        $this->migrator->migrate();
        $summary = $this->seeder->runForDemo();

        $this->clear($this->root . '/public/uploads');
        $this->clear($this->root . '/storage/cache');

        return $summary;
    }

    private function clear(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }
        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($items as $item) {
            $path = $item->getPathname();
            if ($item->isDir() && !$item->isLink()) {
                @rmdir($path);
            } elseif (!in_array($item->getFilename(), self::KEEP, true) || dirname($path) !== $directory) {
                @unlink($path);
            }
        }
    }
}
