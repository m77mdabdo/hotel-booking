<?php

declare(strict_types=1);

namespace App\Modules\Payment\Application;

/** Gateways that push events to /webhooks/{provider}. Kept separate from PaymentGateway (ISP). */
interface WebhookCapable
{
    /**
     * Checks that the request really comes from the provider.
     *
     * @param array<string, string> $headers lower-cased names
     */
    public function verifyWebhook(array $headers, string $body): bool;

    /** @param array<string, mixed> $payload decoded JSON body */
    public function normalizeWebhook(array $payload): WebhookEvent;
}
