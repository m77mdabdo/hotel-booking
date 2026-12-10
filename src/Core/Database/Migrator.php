<?php

declare(strict_types=1);

namespace App\Core\Database;

/**
 * Runs ordered *.sql files from database/migrations once each, tracked in the `migrations` table.
 */
final class Migrator
{
    public function __construct(private readonly Connection $db, private readonly string $directory)
    {
    }

    /** @return list<string> Names of migrations that were applied now. */
    public function migrate(): array
    {
        $this->db->pdo()->exec(
            'CREATE TABLE IF NOT EXISTS migrations (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                migration VARCHAR(190) NOT NULL UNIQUE,
                batch INT UNSIGNED NOT NULL,
                ran_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $ran = array_column($this->db->select('SELECT migration FROM migrations'), 'migration');
        $batch = (int) $this->db->scalar('SELECT COALESCE(MAX(batch), 0) + 1 FROM migrations');
        $applied = [];

        foreach ($this->pending($ran) as $name => $file) {
            foreach (self::splitStatements((string) file_get_contents($file)) as $statement) {
                $this->db->pdo()->exec($statement);
            }
            $this->db->insert('migrations', ['migration' => $name, 'batch' => $batch]);
            $applied[] = $name;
        }

        return $applied;
    }

    /** @return list<string> Names of migrations not applied yet (empty if the table does not exist). */
    public function pendingNames(): array
    {
        try {
            $ran = array_column($this->db->select('SELECT migration FROM migrations'), 'migration');
        } catch (\Throwable) {
            $ran = [];
        }

        return array_keys($this->pending($ran));
    }

    /**
     * True once the migrations table exists. Throws when the database cannot be reached,
     * so a deploy never mistakes a connection failure for a fresh install.
     */
    public function isInstalled(): bool
    {
        return $this->db->select("SHOW TABLES LIKE 'migrations'") !== [];
    }

    /** Drops every table — only for tests and `migrate:fresh` in local env. */
    public function dropAll(): void
    {
        $tables = array_map(static fn (array $row) => (string) reset($row), $this->db->select('SHOW TABLES'));
        $this->db->pdo()->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($tables as $table) {
            $this->db->pdo()->exec('DROP TABLE IF EXISTS ' . $this->db->quoteIdentifier($table));
        }
        $this->db->pdo()->exec('SET FOREIGN_KEY_CHECKS = 1');
    }

    /** @return list<string> */
    public static function splitStatements(string $sql): array
    {
        $sql = (string) preg_replace('/^\s*--.*$/m', '', $sql);
        $parts = preg_split('/;\s*(?:\R|$)/', $sql) ?: [];

        return array_values(array_filter(array_map('trim', $parts), static fn (string $s) => $s !== ''));
    }

    /**
     * @param list<string> $ran
     * @return array<string, string>
     */
    private function pending(array $ran): array
    {
        $files = glob($this->directory . '/*.sql') ?: [];
        sort($files);
        $pending = [];
        foreach ($files as $file) {
            $name = basename($file, '.sql');
            if (!in_array($name, $ran, true)) {
                $pending[$name] = $file;
            }
        }

        return $pending;
    }
}
