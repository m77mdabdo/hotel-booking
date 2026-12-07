<?php

declare(strict_types=1);

namespace App\Core\Session;

use App\Core\Database\Connection;
use SessionHandlerInterface;

/**
 * Stores sessions in MySQL so any app server behind a load balancer can serve any user.
 */
final class DatabaseSessionHandler implements SessionHandlerInterface
{
    public function __construct(private readonly Connection $db)
    {
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        $row = $this->db->selectOne('SELECT payload FROM sessions WHERE id = ?', [$id]);

        return $row === null ? '' : (string) $row['payload'];
    }

    public function write(string $id, string $data): bool
    {
        $this->db->execute(
            'INSERT INTO sessions (id, payload, last_activity) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE payload = VALUES(payload), last_activity = VALUES(last_activity)',
            [$id, $data, time()],
        );

        return true;
    }

    public function destroy(string $id): bool
    {
        $this->db->execute('DELETE FROM sessions WHERE id = ?', [$id]);

        return true;
    }

    public function gc(int $max_lifetime): int|false
    {
        return $this->db->execute('DELETE FROM sessions WHERE last_activity < ?', [time() - $max_lifetime]);
    }
}
