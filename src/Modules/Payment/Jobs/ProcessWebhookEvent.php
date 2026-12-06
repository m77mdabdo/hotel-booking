<?php

declare(strict_types=1);

namespace App\Modules\Payment\Jobs;

use App\Core\Container;
use App\Core\Queue\Job;
use App\Modules\Payment\Application\WebhookInbox;

final class ProcessWebhookEvent implements Job
{
    public function __construct(public readonly int $eventRowId)
    {
    }

    public function handle(Container $container): void
    {
        $container->get(WebhookInbox::class)->process($this->eventRowId);
    }
}
