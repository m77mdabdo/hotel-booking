<?php

declare(strict_types=1);

namespace App\Modules\Payment\Contracts;

/** Read/operate payments and provider webhooks from the platform admin. */
interface PaymentAdministration
{
    /** @return list<array<string, mixed>> */
    public function recentPayments(?int $beforeId, int $limit): array;

    /** @return list<array<string, mixed>> */
    public function recentWebhookEvents(?string $status, ?int $beforeId, int $limit): array;

    public function retryWebhookEvent(int $id): void;
}
