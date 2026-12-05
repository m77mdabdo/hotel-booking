<?php

declare(strict_types=1);

namespace App\Modules\Payment\Infrastructure;

use App\Modules\Booking\Domain\Booking;
use App\Modules\Payment\Application\CaptureResult;
use App\Modules\Payment\Application\ChargeAmount;
use App\Modules\Payment\Application\CheckoutSession;
use App\Modules\Payment\Application\PaymentFailed;
use App\Modules\Payment\Application\PaymentGateway;

/**
 * PayPal Checkout (Orders v2). PayPal does not settle SAR, so amounts are converted to USD at the
 * official peg (1 USD = 3.75 SAR) using integer math only.
 */
final class PayPalGateway implements PaymentGateway
{
    private const SAR_PER_USD_X100 = 375;

    private ?string $token = null;

    public function __construct(
        private readonly HttpClient $http,
        private readonly string $clientId,
        private readonly string $clientSecret,
        private readonly string $mode = 'sandbox',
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

    /**
     * @param array<string, mixed>|null $payload
     * @return array<string, mixed>
     */
    private function api(string $method, string $path, ?array $payload, string $requestId): array
    {
        $result = $this->http->request($method, $this->baseUrl() . $path, [
            'Authorization' => 'Bearer ' . $this->accessToken(),
            'Content-Type' => 'application/json',
            'PayPal-Request-Id' => $requestId, // PayPal-side idempotency
        ], $payload === null ? '{}' : (string) json_encode($payload, JSON_UNESCAPED_SLASHES));

        $data = json_decode($result['body'], true);
        if ($result['status'] >= 400 || !is_array($data)) {
            throw new PaymentFailed('PayPal error (' . $result['status'] . ').');
        }

        return $data;
    }

    private function accessToken(): string
    {
        if ($this->token !== null) {
            return $this->token;
        }

        $result = $this->http->request('POST', $this->baseUrl() . '/v1/oauth2/token', [
            'Authorization' => 'Basic ' . base64_encode($this->clientId . ':' . $this->clientSecret),
            'Content-Type' => 'application/x-www-form-urlencoded',
        ], 'grant_type=client_credentials');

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
