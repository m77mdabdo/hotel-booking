<?php

declare(strict_types=1);

namespace App\Modules\Payment\Application;

use App\Modules\Payment\Contracts\PaymentAdministration;
use App\Modules\Payment\Infrastructure\PdoPaymentRepository;

final class PaymentAdministrationService implements PaymentAdministration
{
    public function __construct(private readonly PdoPaymentRepository $payments, private readonly WebhookInbox $inbox)
    {
    }

    public function recentPayments(?int $beforeId, int $limit): array
    {
        return $this->payments->recent($beforeId, $limit);
    }

    public function recentWebhookEvents(?string $status, ?int $beforeId, int $limit): array
    {
        return $this->inbox->recent($status, $beforeId, $limit);
    }

    public function retryWebhookEvent(int $id): void
    {
        $this->inbox->retry($id);
    }
}
