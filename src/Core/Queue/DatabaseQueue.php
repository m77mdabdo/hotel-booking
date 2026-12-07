<?php

declare(strict_types=1);

namespace App\Core\Queue;

use App\Core\Container;
use App\Core\Database\Connection;
use App\Core\Log\Logger;
use App\Core\Support\Clock;
use Throwable;

/**
 * MySQL-backed queue. Workers claim jobs with an atomic UPDATE so several workers can run in parallel.
 * Failed jobs are retried with exponential backoff, then kept with failed_at set for inspection.
 */
final class DatabaseQueue implements Queue
{
    public const MAX_ATTEMPTS = 5;

    public function __construct(
        private readonly Connection $db,
        private readonly Clock $clock,
        private readonly Container $container,
        private readonly Logger $logger,
    ) {
    }

    public function push(Job $job, string $queue = 'default', int $delaySeconds = 0): void
    {
        $now = $this->clock->now();
        $this->db->insert('jobs', [
            'queue' => $queue,
            'payload' => serialize($job),
            'attempts' => 0,
            'available_at' => $now->modify("+{$delaySeconds} seconds")->format('Y-m-d H:i:s'),
            'created_at' => $now->format('Y-m-d H:i:s'),
        ]);
    }

    /** Processes up to $limit jobs; returns the number handled. */
    public function work(string $queue = 'default', int $limit = 50): int
    {
        $handled = 0;
        while ($handled < $limit && ($row = $this->reserve($queue)) !== null) {
            $this->process($row);
            $handled++;
        }

        return $handled;
    }

    /** @return array<string, mixed>|null */
    private function reserve(string $queue): ?array
    {
        $now = $this->clock->now()->format('Y-m-d H:i:s');
        $token = bin2hex(random_bytes(8));

        // Claim one job atomically; a stale reservation (crashed worker) is reclaimed after 5 minutes.
        $claimed = $this->db->execute(
            'UPDATE jobs SET reserved_at = ?, reservation = ?, attempts = attempts + 1
             WHERE queue = ? AND failed_at IS NULL AND available_at <= ?
               AND (reserved_at IS NULL OR reserved_at < ? - INTERVAL 5 MINUTE)
             ORDER BY id LIMIT 1',
            [$now, $token, $queue, $now, $now],
        );

        if ($claimed === 0) {
            return null;
        }

        return $this->db->selectOne('SELECT * FROM jobs WHERE reservation = ?', [$token]);
    }

    /** @param array<string, mixed> $row */
    private function process(array $row): void
    {
        try {
            $job = unserialize((string) $row['payload']);
            if (!$job instanceof Job) {
                throw new \RuntimeException('Invalid job payload.');
            }
            $job->handle($this->container);
            $this->db->execute('DELETE FROM jobs WHERE id = ?', [$row['id']]);
        } catch (Throwable $e) {
            $attempts = (int) $row['attempts'];
            $this->logger->error('Job failed', ['job_id' => $row['id'], 'attempts' => $attempts, 'error' => $e->getMessage()]);

            if ($attempts >= self::MAX_ATTEMPTS) {
                $this->db->execute(
                    'UPDATE jobs SET failed_at = ?, last_error = ?, reserved_at = NULL WHERE id = ?',
                    [$this->clock->now()->format('Y-m-d H:i:s'), mb_substr($e->getMessage(), 0, 1000), $row['id']],
                );

                return;
            }

            $backoff = 2 ** $attempts * 30;
            $this->db->execute(
                'UPDATE jobs SET reserved_at = NULL, reservation = NULL, last_error = ?, available_at = ? WHERE id = ?',
                [
                    mb_substr($e->getMessage(), 0, 1000),
                    $this->clock->now()->modify("+{$backoff} seconds")->format('Y-m-d H:i:s'),
                    $row['id'],
                ],
            );
        }
    }
}
