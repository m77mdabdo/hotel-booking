<?php

declare(strict_types=1);

namespace App\Modules\Notification\Application;

use App\Core\Database\Connection;
use App\Core\Support\Clock;
use App\Modules\Notification\Contracts\Notifier;

final class NotificationCenter implements Notifier
{
    public function __construct(private readonly Connection $db, private readonly Clock $clock)
    {
    }

    public function notify(int $userId, string $type, string $title, string $body, ?string $url = null, array $params = []): void
    {
        $this->db->insert('notifications', [
            'user_id' => $userId,
            'type' => $type,
            'title' => mb_substr($title, 0, 160),
            'body' => mb_substr($body, 0, 500),
            'params' => $params === [] ? null : json_encode($params, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'url' => $url,
            'created_at' => $this->clock->now()->format('Y-m-d H:i:s'),
        ]);
    }

    public function notifyMany(array $userIds, string $type, string $title, string $body, ?string $url = null, array $params = []): void
    {
        foreach (array_unique($userIds) as $userId) {
            $this->notify($userId, $type, $title, $body, $url, $params);
        }
    }

    public function unreadCount(int $userId): int
    {
        return (int) $this->db->scalar('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL', [$userId]);
    }

    /**
     * Rendered in the current request's language.
     *
     * @return list<array{id: int, type: string, title: string, body: string, url: ?string, read: bool, created_at: string}>
     */
    public function latest(int $userId, int $limit = 8, ?int $beforeId = null): array
    {
        $rows = $this->db->select(
            'SELECT id, type, title, body, params, url, read_at, created_at FROM notifications
             WHERE user_id = ?' . ($beforeId !== null ? ' AND id < ?' : '') . ' ORDER BY id DESC LIMIT ?',
            $beforeId !== null ? [$userId, $beforeId, $limit] : [$userId, $limit],
        );

        return array_map(static function (array $r): array {
            $params = $r['params'] !== null ? (array) json_decode((string) $r['params'], true) : [];

            return [
            'id' => (int) $r['id'],
            'type' => (string) $r['type'],
            'title' => __((string) $r['title'], $params),
            'body' => __((string) $r['body'], $params),
            'url' => $r['url'] !== null ? (string) $r['url'] : null,
            'read' => $r['read_at'] !== null,
            'created_at' => (string) $r['created_at'],
            ];
        }, $rows);
    }

    /** Marks one notification read — only if it belongs to this user. Returns its link, if any. */
    public function markRead(int $userId, int $id): ?string
    {
        $url = $this->db->scalar('SELECT url FROM notifications WHERE id = ? AND user_id = ?', [$id, $userId]);
        $this->db->execute(
            'UPDATE notifications SET read_at = ? WHERE id = ? AND user_id = ? AND read_at IS NULL',
            [$this->clock->now()->format('Y-m-d H:i:s'), $id, $userId],
        );

        return $url === null ? null : (string) $url;
    }

    public function markAllRead(int $userId): int
    {
        return $this->db->execute(
            'UPDATE notifications SET read_at = ? WHERE user_id = ? AND read_at IS NULL',
            [$this->clock->now()->format('Y-m-d H:i:s'), $userId],
        );
    }
}
