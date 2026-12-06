<?php

declare(strict_types=1);

namespace App\Modules\Payment\Infrastructure;

use App\Core\Cache\Cache;
use App\Core\Http\UrlGenerator;
use App\Modules\Booking\Domain\Booking;
use App\Modules\Payment\Application\CaptureResult;
use App\Modules\Payment\Application\ChargeAmount;
use App\Modules\Payment\Application\CheckoutSession;
use App\Modules\Payment\Application\PaymentGateway;
use App\Modules\Payment\Application\WebhookCapable;
use App\Modules\Payment\Application\WebhookEvent;
use App\Core\Support\Clock;

/**
 * Local test gateway that behaves like a hosted checkout (redirect → approve/decline → return).
 * Enabled only outside production. Lets the whole payment flow be demoed and tested without keys.
 */
final class SandboxGateway implements PaymentGateway, WebhookCapable
{
    public function __construct(
        private readonly Cache $cache,
        private readonly UrlGenerator $url,
        private readonly bool $enabled,
        private readonly string $webhookSecret = '',
        private readonly ?Clock $clock = null,
    ) {
    }

    public function code(): string
    {
        return 'sandbox';
    }

    public function label(): string
    {
        return 'Test card (sandbox)';
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function chargeFor(Booking $booking): ChargeAmount
    {
        return new ChargeAmount($booking->totalAmount, $booking->currency);
    }

    public function createCheckout(Booking $booking, string $returnUrl, string $cancelUrl): CheckoutSession
    {
        $ref = 'SBX-' . strtoupper(bin2hex(random_bytes(8)));
        $charge = $this->chargeFor($booking);
        $this->cache->set($this->key($ref), [
            'amount' => $charge->amount,
            'currency' => $charge->currency,
            'state' => 'created',
            'return' => $returnUrl,
            'cancel' => $cancelUrl,
            'reference' => $booking->reference,
        ], 3600);

        return new CheckoutSession($ref, $this->url->route('payments.sandbox', ['ref' => $ref]));
    }

    /** @return array{amount: int, currency: string, state: string, return: string, cancel: string, reference: string}|null */
    public function session(string $ref): ?array
    {
        $session = $this->cache->get($this->key($ref));

        return is_array($session) ? $session : null;
    }

    public function decide(string $ref, bool $approve): ?string
    {
        $session = $this->session($ref);
        if ($session === null || $session['state'] !== 'created') {
            return null;
        }
        $session['state'] = $approve ? 'approved' : 'declined';
        $this->cache->set($this->key($ref), $session, 3600);

        $target = $approve ? $session['return'] : $session['cancel'];

        return $target . (str_contains($target, '?') ? '&' : '?') . 'token=' . rawurlencode($ref);
    }

    public function capture(string $providerRef): CaptureResult
    {
        $session = $this->session($providerRef);
        if ($session === null || $session['state'] !== 'approved') {
            return CaptureResult::failed('Payment was not approved.');
        }
        $session['state'] = 'captured';
        $this->cache->set($this->key($providerRef), $session, 3600);

        return new CaptureResult(true, new ChargeAmount($session['amount'], $session['currency']), 'CAP-' . $providerRef);
    }

    public function refund(string $captureRef, ChargeAmount $amount): bool
    {
        return str_starts_with($captureRef, 'CAP-SBX-');
    }

    public function verifyWebhook(array $headers, string $body): bool
    {
        $now = $this->clock?->now()->getTimestamp() ?? time();

        return SandboxSignature::verify($this->webhookSecret, $body, $headers[SandboxSignature::HEADER] ?? null, $now);
    }

    public function normalizeWebhook(array $payload): WebhookEvent
    {
        $type = (string) ($payload['type'] ?? '');
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : [];
        $amount = isset($data['amount'], $data['currency']) ? new ChargeAmount((int) $data['amount'], (string) $data['currency']) : null;

        return new WebhookEvent(
            (string) ($payload['id'] ?? ''),
            $type,
            match ($type) {
                'checkout.order.approved' => WebhookEvent::ORDER_APPROVED,
                'payment.capture.completed' => WebhookEvent::CAPTURE_COMPLETED,
                'payment.capture.refunded' => WebhookEvent::CAPTURE_REFUNDED,
                default => WebhookEvent::OTHER,
            },
            isset($data['order_id']) ? (string) $data['order_id'] : null,
            isset($data['capture_id']) ? (string) $data['capture_id'] : null,
            $amount,
        );
    }

    /** Body + signature header the sandbox "provider" sends when a checkout is approved. */
    public function approvalWebhook(string $ref): array
    {
        $body = (string) json_encode([
            'id' => 'evt_' . bin2hex(random_bytes(10)),
            'type' => 'checkout.order.approved',
            'data' => ['order_id' => $ref],
        ], JSON_UNESCAPED_SLASHES);
        $now = $this->clock?->now()->getTimestamp() ?? time();

        return ['body' => $body, 'headers' => [SandboxSignature::HEADER => SandboxSignature::sign($this->webhookSecret, $body, $now)]];
    }

    private function key(string $ref): string
    {
        return 'sandbox-payment:' . $ref;
    }
}
