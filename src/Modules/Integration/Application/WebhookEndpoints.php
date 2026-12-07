<?php

declare(strict_types=1);

namespace App\Modules\Integration\Application;

use App\Core\Database\Connection;
use App\Core\Queue\Queue;
use App\Core\Support\Clock;
use App\Core\Validation\ValidationException;
use App\Modules\Integration\Infrastructure\UrlGuard;
use App\Modules\Integration\Jobs\DeliverWebhook;

/**
 * Hotel-owned webhook endpoints and their delivery log.
 * Every query is scoped by hotel_id (tenant isolation).
 */
final class WebhookEndpoints
{
    public const EVENTS = [
        'booking.created' => 'Booking created',
        'booking.confirmed' => 'Booking confirmed',
        'booking.cancelled' => 'Booking cancelled',
        'booking.checked_in' => 'Guest checked in',
        'booking.checked_out' => 'Guest checked out',
    ];

    public const MAX_PER_HOTEL = 5;

    public function __construct(
        private readonly Connection $db,
        private readonly Queue $queue,
        private readonly Clock $clock,
        private readonly UrlGuard $guard,
    ) {
    }

    /**
     * @param list<string> $events
     * @return array{id: int, secret: string}
     */
    public function create(int $hotelId, string $url, array $events): array
    {
        if (($error = $this->guard->check($url)) !== null) {
            throw ValidationException::withMessage('url', $error, ['url' => $url]);
        }
        $events = array_values(array_intersect(array_keys(self::EVENTS), $events));
        if ($events === []) {
            throw ValidationException::withMessage('events', 'Choose at least one event.', ['url' => $url]);
        }
        if ((int) $this->db->scalar('SELECT COUNT(*) FROM hotel_webhooks WHERE hotel_id = ?', [$hotelId]) >= self::MAX_PER_HOTEL) {
            throw ValidationException::withMessage('url', __('A hotel can have up to :max endpoints.', ['max' => self::MAX_PER_HOTEL]));
        }

        $secret = bin2hex(random_bytes(32));
        $now = $this->now();
        $id = $this->db->insert('hotel_webhooks', [
            'hotel_id' => $hotelId,
            'url' => $url,
            'secret' => $secret,
            'events' => implode(',', $events),
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return ['id' => $id, 'secret' => $secret];
    }

    public function delete(int $hotelId, int $id): void
    {
        $this->db->execute('DELETE FROM hotel_webhooks WHERE id = ? AND hotel_id = ?', [$id, $hotelId]);
    }

    public function setActive(int $hotelId, int $id, bool $active): void
    {
        $this->db->execute('UPDATE hotel_webhooks SET is_active = ?, updated_at = ? WHERE id = ? AND hotel_id = ?', [$active ? 1 : 0, $this->now(), $id, $hotelId]);
    }

    /** @return list<array<string, mixed>> */
    public function forHotel(int $hotelId): array
    {
        return $this->db->select(
            'SELECT w.id, w.url, w.events, w.is_active, w.created_at,
                    (SELECT COUNT(*) FROM webhook_deliveries d WHERE d.webhook_id = w.id AND d.status = \'failed\') AS failed
             FROM hotel_webhooks w WHERE w.hotel_id = ? ORDER BY w.id',
            [$hotelId],
        );
    }

    /** @return list<array<string, mixed>> */
    public function deliveries(int $hotelId, int $limit = 30): array
    {
        return $this->db->select(
            'SELECT d.id, d.event, d.status, d.response_code, d.attempts, d.last_error, d.created_at, d.delivered_at, w.url
             FROM webhook_deliveries d JOIN hotel_webhooks w ON w.id = d.webhook_id
             WHERE w.hotel_id = ? ORDER BY d.id DESC LIMIT ?',
            [$hotelId, $limit],
        );
    }

    /**
     * Queues the event for every active endpoint of the hotel that subscribed to it.
     *
     * @param array<string, mixed> $data
     */
    public function dispatch(int $hotelId, string $event, array $data): int
    {
        $endpoints = $this->db->select(
            'SELECT id, events FROM hotel_webhooks WHERE hotel_id = ? AND is_active = 1',
            [$hotelId],
        );

        $queued = 0;
        foreach ($endpoints as $endpoint) {
            if (!in_array($event, explode(',', (string) $endpoint['events']), true)) {
                continue;
            }
            $this->queueDelivery((int) $endpoint['id'], $event, $data);
            $queued++;
        }

        return $queued;
    }

    /** Sends a "ping" to one endpoint so the hotel can test its receiver. */
    public function sendTest(int $hotelId, int $id): void
    {
        $exists = $this->db->scalar('SELECT 1 FROM hotel_webhooks WHERE id = ? AND hotel_id = ?', [$id, $hotelId]);
        if ($exists !== null) {
            $this->queueDelivery($id, 'ping', ['message' => 'Webhook endpoint connected to Nuzul.']);
        }
    }

    public function redeliver(int $hotelId, int $deliveryId): void
    {
        $owned = $this->db->scalar(
            'SELECT d.id FROM webhook_deliveries d JOIN hotel_webhooks w ON w.id = d.webhook_id WHERE d.id = ? AND w.hotel_id = ?',
            [$deliveryId, $hotelId],
        );
        if ($owned !== null) {
            $this->db->execute("UPDATE webhook_deliveries SET status = 'pending', attempts = 0, last_error = NULL WHERE id = ?", [$deliveryId]);
            $this->queue->push(new DeliverWebhook($deliveryId), 'webhooks');
        }
    }

    /** @param array<string, mixed> $data */
    private function queueDelivery(int $webhookId, string $event, array $data): void
    {
        $deliveryId = $this->db->insert('webhook_deliveries', [
            'webhook_id' => $webhookId,
            'event' => $event,
            'payload' => '',
            'status' => 'pending',
            'created_at' => $this->now(),
        ]);
        $payload = (string) json_encode([
            'id' => 'dlv_' . $deliveryId,
            'type' => $event,
            'created_at' => $this->clock->now()->format(DATE_ATOM),
            'data' => $data,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $this->db->execute('UPDATE webhook_deliveries SET payload = ? WHERE id = ?', [$payload, $deliveryId]);

        $this->queue->push(new DeliverWebhook($deliveryId), 'webhooks');
    }

    private function now(): string
    {
        return $this->clock->now()->format('Y-m-d H:i:s');
    }
}
