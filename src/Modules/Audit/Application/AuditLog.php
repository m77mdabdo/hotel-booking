<?php

declare(strict_types=1);

namespace App\Modules\Audit\Application;

use App\Core\Database\Connection;
use App\Core\Support\Clock;

final class AuditLog
{
    public function __construct(private readonly Connection $db, private readonly Clock $clock)
    {
    }

    /** @param array<string, mixed> $meta */
    public function record(?int $actorId, ?int $hotelId, string $action, string $subjectType, int $subjectId, array $meta = []): void
    {
        $this->db->insert('audit_logs', [
            'actor_id' => $actorId,
            'hotel_id' => $hotelId,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'meta' => $meta === [] ? null : json_encode($meta, JSON_UNESCAPED_UNICODE),
            'created_at' => $this->clock->now()->format('Y-m-d H:i:s'),
        ]);
    }

    /** @return list<array{action: string, subject_type: string, subject_id: int, meta: array<string, mixed>, actor: ?string, created_at: string}> */
    public function forHotel(int $hotelId, int $limit = 50): array
    {
        $rows = $this->db->select(
            'SELECT a.action, a.subject_type, a.subject_id, a.meta, a.created_at, u.name AS actor
             FROM audit_logs a LEFT JOIN users u ON u.id = a.actor_id
             WHERE a.hotel_id = ? ORDER BY a.id DESC LIMIT ?',
            [$hotelId, $limit],
        );

        return array_map(static fn (array $r) => [
            'action' => (string) $r['action'],
            'subject_type' => (string) $r['subject_type'],
            'subject_id' => (int) $r['subject_id'],
            'meta' => $r['meta'] !== null ? (array) json_decode((string) $r['meta'], true) : [],
            'actor' => $r['actor'] !== null ? (string) $r['actor'] : null,
            'created_at' => (string) $r['created_at'],
        ], $rows);
    }
}
