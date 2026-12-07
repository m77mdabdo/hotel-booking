<?php

declare(strict_types=1);

namespace App\Modules\Integration\Application;

use App\Core\Database\Connection;
use App\Core\Http\Client\HttpClient;
use App\Core\Queue\DatabaseQueue;
use App\Core\Support\Clock;
use App\Modules\Integration\Infrastructure\UrlGuard;
use RuntimeException;
use Throwable;

/**
 * Delivers one webhook. Headers:
 *   X-Nuzul-Event, X-Nuzul-Delivery,
 *   X-Nuzul-Signature: t=<unix>,v1=<hex hmac-sha256(secret, "<t>.<body>")>
 * Non-2xx responses throw so the queue retries with exponential backoff.
 */
final class WebhookSender
{
    public function __construct(
        private readonly Connection $db,
        private readonly HttpClient $http,
        private readonly Clock $clock,
        private readonly UrlGuard $guard,
    ) {
    }

    public function deliver(int $deliveryId): void
    {
        $row = $this->db->selectOne(
            'SELECT d.*, w.url, w.secret, w.is_active FROM webhook_deliveries d
             JOIN hotel_webhooks w ON w.id = d.webhook_id WHERE d.id = ?',
            [$deliveryId],
        );
        if ($row === null || $row['status'] === 'delivered' || !(bool) $row['is_active']) {
            return;
        }

        $attempt = (int) $row['attempts'] + 1;
        $timestamp = $this->clock->now()->getTimestamp();
        $body = (string) $row['payload'];
        $signature = 't=' . $timestamp . ',v1=' . hash_hmac('sha256', $timestamp . '.' . $body, (string) $row['secret']);

        // Re-check at send time: a host name could have been re-pointed to an internal address.
        $blocked = $this->guard->check((string) $row['url']);
        try {
            if ($blocked !== null) {
                throw new RuntimeException($blocked);
            }
            $response = $this->http->request('POST', (string) $row['url'], [
                'Content-Type' => 'application/json',
                'User-Agent' => 'Nuzul-Webhooks/1.0',
                'X-Nuzul-Event' => (string) $row['event'],
                'X-Nuzul-Delivery' => (string) $deliveryId,
                'X-Nuzul-Signature' => $signature,
            ], $body);
            $code = $response['status'];
            $error = $code >= 200 && $code < 300 ? null : 'HTTP ' . $code;
        } catch (Throwable $e) {
            $code = null;
            $error = mb_substr($e->getMessage(), 0, 500);
        }

        if ($error === null) {
            $this->db->execute(
                "UPDATE webhook_deliveries SET status = 'delivered', response_code = ?, attempts = ?, last_error = NULL, delivered_at = ? WHERE id = ?",
                [$code, $attempt, $this->clock->now()->format('Y-m-d H:i:s'), $deliveryId],
            );

            return;
        }

        $final = $attempt >= DatabaseQueue::MAX_ATTEMPTS;
        $this->db->execute(
            'UPDATE webhook_deliveries SET status = ?, response_code = ?, attempts = ?, last_error = ? WHERE id = ?',
            [$final ? 'failed' : 'pending', $code, $attempt, $error, $deliveryId],
        );

        if (!$final) {
            throw new RuntimeException("Webhook delivery {$deliveryId} failed: {$error}"); // queue retries later
        }
    }
}
