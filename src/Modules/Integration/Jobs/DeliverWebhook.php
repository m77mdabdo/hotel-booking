<?php

declare(strict_types=1);

namespace App\Modules\Integration\Jobs;

use App\Core\Container;
use App\Core\Queue\Job;
use App\Modules\Integration\Application\WebhookSender;

final class DeliverWebhook implements Job
{
    public function __construct(public readonly int $deliveryId)
    {
    }

    public function handle(Container $container): void
    {
        $container->get(WebhookSender::class)->deliver($this->deliveryId);
    }
}
