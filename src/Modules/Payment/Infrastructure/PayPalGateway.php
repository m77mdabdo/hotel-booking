<?php

declare(strict_types=1);

namespace App\Modules\Payment\Infrastructure;

use App\Core\Http\Client\HttpClient;
use App\Modules\Booking\Domain\Booking;
use App\Modules\Payment\Application\CaptureResult;
use App\Modules\Payment\Application\ChargeAmount;
use App\Modules\Payment\Application\CheckoutSession;
use App\Modules\Payment\Application\PaymentFailed;
use App\Modules\Payment\Application\PaymentGateway;
use App\Modules\Payment\Application\WebhookCapable;
use App\Modules\Payment\Application\WebhookEvent;

/**
 * PayPal Checkout (Orders v2). PayPal does not settle SAR, so amounts are converted to USD at the
 * official peg (1 USD = 3.75 SAR) using integer math only.
 */
final class PayPalGateway implements PaymentGateway, WebhookCapable
{
    private const SAR_PER_USD_X100 = 375;

    private ?string $token = null;

    public function __construct(
        private readonly HttpClient $http,
        private readonly string $clientId,
        private readonly string $clientSecret,
        private readonly string $mode = 'sandbox',
        private readonly string $webhookId = '',
    ) {
    }

    public function code(): string
    {
        return 'paypal';
    }

    public function label(): string
    {
        return 'PayPal';
    }

    public function isEnabled(): bool
    {
        return $this->clientId !== '' && $this->clientSecret !== '';
    }

    public function chargeFor(Booking $booking): ChargeAmount
    {
        if ($booking->currency === 'SAR') {
            // round half up: amount(halalas) * 100 / 375 → cents
            return new ChargeAmount(intdiv($booking->totalAmount * 100 + intdiv(self::SAR_PER_USD_X100, 2), self::SAR_PER_USD_X100), 'USD');
        }

        return new ChargeAmount($booking->totalAmount, $booking->currency);
    }

    public function createCheckout(Booking $booking, string $returnUrl, string $cancelUrl): CheckoutSession
    {
        $charge = $this->chargeFor($booking);
        $response = $this->api('POST', '/v2/checkout/orders', [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'reference_id' => $booking->reference,
                'description' => mb_substr($booking->hotelName . ' — ' . $booking->roomTypeName, 0, 120),
                'amount' => ['currency_code' => $charge->currency, 'value' => $charge->decimal()],
            ]],
            'application_context' => [
                'brand_name' => 'Nuzul',
                'user_action' => 'PAY_NOW',
                'shipping_preference' => 'NO_SHIPPING',
                'return_url' => $returnUrl,
                'cancel_url' => $cancelUrl,
            ],
        ], $booking->reference);

        $approve = null;
        foreach ($response['links'] ?? [] as $link) {
            if (($link['rel'] ?? '') === 'approve') {
                $approve = (string) $link['href'];
            }
        }
        if (!isset($response['id']) || $approve === null) {
            throw new PaymentFailed('PayPal did not return an approval link.');
        }

        return new CheckoutSession((string) $response['id'], $approve);
    }

    public function capture(string $providerRef): CaptureResult
    {
        try {
            $response = $this->api('POST', '/v2/checkout/orders/' . rawurlencode($providerRef) . '/capture', null, 'capture-' . $providerRef);
        } catch (PaymentFailed $e) {
            return CaptureResult::failed($e->getMessage());
        }

        $capture = $response['purchase_units'][0]['payments']['captures'][0] ?? null;
        if (($response['status'] ?? '') !== 'COMPLETED' || !is_array($capture) || ($capture['status'] ?? '') !== 'COMPLETED') {
            return CaptureResult::failed('PayPal capture was not completed.');
        }

        [$whole, $fraction] = array_pad(explode('.', (string) $capture['amount']['value']), 2, '0');
        $amount = (int) $whole * 100 + (int) str_pad(substr($fraction, 0, 2), 2, '0');

        return new CaptureResult(true, new ChargeAmount($amount, (string) $capture['amount']['currency_code']), (string) $capture['id']);
    }

    public function refund(string $captureRef, ChargeAmount $amount): bool
    {
        try {
            $response = $this->api('POST', '/v2/payments/captures/' . rawurlencode($captureRef) . '/refund', [
                'amount' => ['currency_code' => $amount->currency, 'value' => $amount->decimal()],
            ], 'refund-' . $captureRef);
        } catch (PaymentFailed) {
            return false;
        }

        return in_array($response['status'] ?? '', ['COMPLETED', 'PENDING'], true);
    }

    /** Server-to-server verification through PayPal's verify-webhook-signature API. */
    public function verifyWebhook(array $headers, string $body): bool
    {
        $event = json_decode($body, true);
        if ($this->webhookId === '' || !is_array($event)) {
            return false;
        }

        try {
            $result = $this->api('POST', '/v1/notifications/verify-webhook-signature', [
                'auth_algo' => $headers['paypal-auth-algo'] ?? '',
                'cert_url' => $headers['paypal-cert-url'] ?? '',
                'transmission_id' => $headers['paypal-transmission-id'] ?? '',
                'transmission_sig' => $headers['paypal-transmission-sig'] ?? '',
                'transmission_time' => $headers['paypal-transmission-time'] ?? '',
                'webhook_id' => $this->webhookId,
                'webhook_event' => $event,
            ], 'verify-' . ($headers['paypal-transmission-id'] ?? bin2hex(random_bytes(6))));
        } catch (PaymentFailed) {
            return false;
        }

        return ($result['verification_status'] ?? '') === 'SUCCESS';
    }

    public function normalizeWebhook(array $payload): WebhookEvent
    {
        $type = (string) ($payload['event_type'] ?? '');
        $resource = is_array($payload['resource'] ?? null) ? $payload['resource'] : [];
        $amount = null;
        if (isset($resource['amount']['value'], $resource['amount']['currency_code'])) {
            [$whole, $fraction] = array_pad(explode('.', (string) $resource['amount']['value']), 2, '0');
            $amount = new ChargeAmount((int) $whole * 100 + (int) str_pad(substr($fraction, 0, 2), 2, '0'), (string) $resource['amount']['currency_code']);
        }

        return match ($type) {
            'CHECKOUT.ORDER.APPROVED' => new WebhookEvent((string) ($payload['id'] ?? ''), $type, WebhookEvent::ORDER_APPROVED, (string) ($resource['id'] ?? '')),
            'PAYMENT.CAPTURE.COMPLETED' => new WebhookEvent(
                (string) ($payload['id'] ?? ''),
                $type,
                WebhookEvent::CAPTURE_COMPLETED,
                (string) ($resource['supplementary_data']['related_ids']['order_id'] ?? ''),
                (string) ($resource['id'] ?? ''),
                $amount,
            ),
            'PAYMENT.CAPTURE.REFUNDED' => new WebhookEvent((string) ($payload['id'] ?? ''), $type, WebhookEvent::CAPTURE_REFUNDED, null, $this->captureIdFromLinks($resource)),
            default => new WebhookEvent((string) ($payload['id'] ?? ''), $type, WebhookEvent::OTHER),
        };
    }

    /** @param array<string, mixed> $resource */
    private function captureIdFromLinks(array $resource): ?string
    {
        foreach ($resource['links'] ?? [] as $link) {
            if (($link['rel'] ?? '') === 'up' && preg_match('#/captures/([^/]+)$#', (string) ($link['href'] ?? ''), $m)) {
                return $m[1];
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed>|null $payload
     * @return array<string, mixed>
     */
    private function api(string $method, string $path, ?array $payload, string $requestId): array
    {
        try {
            $result = $this->http->request($method, $this->baseUrl() . $path, [
                'Authorization' => 'Bearer ' . $this->accessToken(),
                'Content-Type' => 'application/json',
                'PayPal-Request-Id' => $requestId, // PayPal-side idempotency
            ], $payload === null ? '{}' : (string) json_encode($payload, JSON_UNESCAPED_SLASHES));
        } catch (\RuntimeException $e) {
            throw $e instanceof PaymentFailed ? $e : new PaymentFailed($e->getMessage(), 0, $e);
        }

        $data = json_decode($result['body'], true);
        if ($result['status'] >= 400 || !is_array($data)) {
            throw new PaymentFailed(__('PayPal error (:status).', ['status' => $result['status']]));
        }

        return $data;
    }

    private function accessToken(): string
    {
        if ($this->token !== null) {
            return $this->token;
        }

        try {
            $result = $this->http->request('POST', $this->baseUrl() . '/v1/oauth2/token', [
                'Authorization' => 'Basic ' . base64_encode($this->clientId . ':' . $this->clientSecret),
                'Content-Type' => 'application/x-www-form-urlencoded',
            ], 'grant_type=client_credentials');
        } catch (\RuntimeException $e) {
            throw new PaymentFailed('PayPal is unreachable.', 0, $e);
        }

        $data = json_decode($result['body'], true);
        if ($result['status'] !== 200 || !is_array($data) || !isset($data['access_token'])) {
            throw new PaymentFailed('Could not authenticate with PayPal.');
        }

        return $this->token = (string) $data['access_token'];
    }

    private function baseUrl(): string
    {
        return $this->mode === 'live' ? 'https://api-m.paypal.com' : 'https://api-m.sandbox.paypal.com';
    }
}
