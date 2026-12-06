<?php

declare(strict_types=1);

namespace App\Modules\Payment\Application;

use App\Core\Database\Connection;
use App\Core\Log\Logger;
use App\Core\Queue\Queue;
use App\Core\Support\Clock;
use App\Modules\Payment\Jobs\ProcessWebhookEvent;
use PDOException;
use Throwable;

/**
 * Inbound provider webhooks: verify → store once → process asynchronously.
 * Responding quickly with 2xx (and only after the signature check) is what providers expect;
 * the stored row is the audit trail and makes redelivered events harmless.
 */
final class WebhookInbox
{
    public function __construct(
        private readonly GatewayRegistry $gateways,
        private readonly Connection $db,
        private readonly Queue $queue,
        private readonly Clock $clock,
        private readonly Logger $logger,
        private readonly PaymentService $payments,
    ) {
    }

    /**
     * @param array<string, string> $headers lower-cased
     * @return array{status: int, message: string}
     */
    public function receive(string $provider, array $headers, string $body): array
    {
        $gateway = $this->gateways->get($provider);
        if (!$gateway instanceof WebhookCapable) {
            return ['status' => 404, 'message' => 'Unknown provider.'];
        }
        if (strlen($body) > 256 * 1024 || !$gateway->verifyWebhook($headers, $body)) {
            $this->logger->warning('Rejected webhook with invalid signature', ['provider' => $provider]);

            return ['status' => 400, 'message' => 'Invalid signature.'];
        }

        $payload = json_decode($body, true);
        $event = is_array($payload) ? $gateway->normalizeWebhook($payload) : null;
        if ($event === null || $event->id === '') {
            return ['status' => 400, 'message' => 'Malformed event.'];
        }

        try {
            $id = $this->db->insert('webhook_events', [
                'provider' => $provider,
                'event_id' => mb_substr($event->id, 0, 120),
                'event_type' => mb_substr($event->rawType, 0, 80),
                'payload' => $body,
                'status' => 'received',
                'received_at' => $this->clock->now()->format('Y-m-d H:i:s'),
            ]);
        } catch (PDOException $e) {
            if (Connection::isUniqueViolation($e)) {
                return ['status' => 200, 'message' => 'Already received.'];
            }
            throw $e;
        }

        $this->queue->push(new ProcessWebhookEvent($id), 'webhooks');

        return ['status' => 200, 'message' => 'Accepted.'];
    }

    /** Executes one stored event. Safe to run again (every action is idempotent). */
    public function process(int $eventRowId): void
    {
        $row = $this->db->selectOne('SELECT * FROM webhook_events WHERE id = ?', [$eventRowId]);
        if ($row === null || $row['status'] === 'processed' || $row['status'] === 'ignored') {
            return;
        }
        $provider = (string) $row['provider'];
        $gateway = $this->gateways->get($provider);
        $now = $this->clock->now()->format('Y-m-d H:i:s');
        $this->db->execute('UPDATE webhook_events SET attempts = attempts + 1 WHERE id = ?', [$eventRowId]);

        if (!$gateway instanceof WebhookCapable) {
            $this->finish($eventRowId, 'failed', 'Provider is no longer enabled.', $now);

            return;
        }

        $event = $gateway->normalizeWebhook((array) json_decode((string) $row['payload'], true));

        try {
            $handled = match ($event->kind) {
                WebhookEvent::ORDER_APPROVED => $event->orderRef !== null && $this->run(fn () => $this->payments->captureApproved($provider, $event->orderRef)),
                WebhookEvent::CAPTURE_COMPLETED => $event->orderRef !== null && $event->captureRef !== null
                    && $this->run(fn () => $this->payments->settleCaptured($provider, $event->orderRef, $event->captureRef, $event->amount)),
                WebhookEvent::CAPTURE_REFUNDED => $event->captureRef !== null && $this->run(fn () => $this->payments->markRefundedByCapture($provider, $event->captureRef)),
                default => false,
            };
            $this->finish($eventRowId, $handled ? 'processed' : 'ignored', null, $now);
        } catch (PaymentFailed $e) {
            // A business answer ("payment not found", "amount mismatch"): retrying will not change it.
            $this->finish($eventRowId, 'failed', $e->getMessage(), $now);
        } catch (Throwable $e) {
            $this->db->execute('UPDATE webhook_events SET last_error = ? WHERE id = ?', [mb_substr($e->getMessage(), 0, 1000), $eventRowId]);
            throw $e; // infrastructure error: let the queue retry with backoff
        }
    }

    /** Admin action: run a failed event again. */
    public function retry(int $eventRowId): void
    {
        $this->db->execute("UPDATE webhook_events SET status = 'received', last_error = NULL WHERE id = ? AND status = 'failed'", [$eventRowId]);
        $this->queue->push(new ProcessWebhookEvent($eventRowId), 'webhooks');
    }

    /** @return list<array<string, mixed>> */
    public function recent(?string $status, ?int $beforeId, int $limit): array
    {
        $where = [];
        $bindings = [];
        if ($status !== null) {
            $where[] = 'status = ?';
            $bindings[] = $status;
        }
        if ($beforeId !== null) {
            $where[] = 'id < ?';
            $bindings[] = $beforeId;
        }
        $bindings[] = $limit;

        return $this->db->select(
            'SELECT id, provider, event_id, event_type, status, attempts, last_error, received_at, processed_at FROM webhook_events'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY id DESC LIMIT ?',
            $bindings,
        );
    }

    private function run(\Closure $action): bool
    {
        $action();

        return true;
    }

    private function finish(int $id, string $status, ?string $error, string $now): void
    {
        $this->db->execute(
            'UPDATE webhook_events SET status = ?, last_error = ?, processed_at = ? WHERE id = ?',
            [$status, $error !== null ? mb_substr($error, 0, 1000) : null, $now, $id],
        );
    }
}
