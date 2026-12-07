<?php

declare(strict_types=1);

namespace App\Modules\Payment\Jobs;

use App\Core\Container;
use App\Core\Queue\Job;
use App\Modules\Payment\Application\WebhookInbox;
use App\Modules\Payment\Infrastructure\SandboxGateway;

/**
 * Plays the role of the payment provider: delivers a signed "order approved" webhook,
 * exactly like a real provider would after the buyer approves.
 */
final class SendSandboxWebhook implements Job
{
    public function __construct(public readonly string $providerRef)
    {
    }

    public function handle(Container $container): void
    {
        $delivery = $container->get(SandboxGateway::class)->approvalWebhook($this->providerRef);
        $container->get(WebhookInbox::class)->receive('sandbox', $delivery['headers'], $delivery['body']);
    }
}
