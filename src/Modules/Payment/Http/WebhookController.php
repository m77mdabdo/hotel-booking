<?php

declare(strict_types=1);

namespace App\Modules\Payment\Http;

use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Modules\Payment\Application\WebhookInbox;

/** POST /webhooks/{provider} — CSRF-exempt, authenticated by the provider's signature instead. */
final class WebhookController
{
    public function __construct(private readonly WebhookInbox $inbox)
    {
    }

    public function receive(Request $request, string $provider): Response
    {
        $result = $this->inbox->receive($provider, $request->headers(), $request->content());

        return Response::json(['message' => $result['message']], $result['status']);
    }
}
