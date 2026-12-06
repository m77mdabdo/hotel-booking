<?php

declare(strict_types=1);

namespace Tests\Unit\Payment;

use App\Modules\Booking\Domain\Booking;
use App\Modules\Booking\Domain\BookingStatus;
use App\Modules\Booking\Domain\PaymentMethod;
use App\Modules\Booking\Domain\Stay;
use App\Core\Http\Client\HttpClient;
use App\Modules\Payment\Infrastructure\PayPalGateway;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class FakeHttpClient implements HttpClient
{
    /** @var list<array{method: string, url: string, headers: array<string, string>, body: ?string}> */
    public array $requests = [];

    /** @param list<array{status: int, body: string}> $responses */
    public function __construct(private array $responses)
    {
    }

    public function request(string $method, string $url, array $headers = [], ?string $body = null): array
    {
        $this->requests[] = compact('method', 'url', 'headers', 'body');

        return array_shift($this->responses) ?? ['status' => 500, 'body' => '{}'];
    }
}

final class PayPalGatewayTest extends TestCase
{
    public function testConvertsSarToUsdAtThePegAndCreatesOrder(): void
    {
        $http = new FakeHttpClient([
            ['status' => 200, 'body' => '{"access_token":"tok"}'],
            ['status' => 201, 'body' => '{"id":"ORDER1","links":[{"rel":"approve","href":"https://paypal.test/approve"}]}'],
        ]);
        $gateway = new PayPalGateway($http, 'id', 'secret');

        $session = $gateway->createCheckout($this->booking(195000), 'https://app/return', 'https://app/cancel');

        self::assertSame('ORDER1', $session->providerRef);
        self::assertSame('https://paypal.test/approve', $session->redirectUrl);
        $payload = json_decode((string) $http->requests[1]['body'], true);
        self::assertSame(['currency_code' => 'USD', 'value' => '520.00'], $payload['purchase_units'][0]['amount']); // 1950 SAR / 3.75
        self::assertSame('Bearer tok', $http->requests[1]['headers']['Authorization']);
        self::assertSame('https://api-m.sandbox.paypal.com/v2/checkout/orders', $http->requests[1]['url']);
    }

    public function testCaptureReadsAmountFromProviderResponse(): void
    {
        $http = new FakeHttpClient([
            ['status' => 200, 'body' => '{"access_token":"tok"}'],
            ['status' => 201, 'body' => '{"status":"COMPLETED","purchase_units":[{"payments":{"captures":[{"id":"CAP9","status":"COMPLETED","amount":{"currency_code":"USD","value":"520.00"}}]}}]}'],
        ]);

        $result = (new PayPalGateway($http, 'id', 'secret'))->capture('ORDER1');

        self::assertTrue($result->success);
        self::assertSame('CAP9', $result->captureRef);
        self::assertSame(52000, $result->amount?->amount);
    }

    public function testProviderErrorsBecomeFailedCaptures(): void
    {
        $http = new FakeHttpClient([
            ['status' => 200, 'body' => '{"access_token":"tok"}'],
            ['status' => 422, 'body' => '{"name":"UNPROCESSABLE_ENTITY"}'],
        ]);

        self::assertFalse((new PayPalGateway($http, 'id', 'secret'))->capture('ORDER1')->success);
    }

    public function testDisabledWithoutCredentials(): void
    {
        self::assertFalse((new PayPalGateway(new FakeHttpClient([]), '', ''))->isEnabled());
    }

    public function testWebhookSignatureIsVerifiedWithPayPal(): void
    {
        $http = new FakeHttpClient([
            ['status' => 200, 'body' => '{"access_token":"tok"}'],
            ['status' => 200, 'body' => '{"verification_status":"SUCCESS"}'],
        ]);
        $gateway = new PayPalGateway($http, 'id', 'secret', 'sandbox', 'WH-123');
        $body = '{"id":"WH-EVT","event_type":"PAYMENT.CAPTURE.COMPLETED"}';

        self::assertTrue($gateway->verifyWebhook(['paypal-transmission-id' => 'abc', 'paypal-transmission-sig' => 'sig'], $body));
        $sent = json_decode((string) $http->requests[1]['body'], true);
        self::assertSame('WH-123', $sent['webhook_id']);
        self::assertSame('WH-EVT', $sent['webhook_event']['id']);
    }

    public function testWebhookVerificationFailsClosed(): void
    {
        $failed = new PayPalGateway(new FakeHttpClient([
            ['status' => 200, 'body' => '{"access_token":"tok"}'],
            ['status' => 200, 'body' => '{"verification_status":"FAILURE"}'],
        ]), 'id', 'secret', 'sandbox', 'WH-123');
        $noWebhookId = new PayPalGateway(new FakeHttpClient([]), 'id', 'secret');

        self::assertFalse($failed->verifyWebhook([], '{"id":"x"}'));
        self::assertFalse($noWebhookId->verifyWebhook([], '{"id":"x"}'));
    }

    public function testNormalizesCaptureCompletedEvent(): void
    {
        $event = (new PayPalGateway(new FakeHttpClient([]), 'id', 'secret'))->normalizeWebhook([
            'id' => 'WH-1',
            'event_type' => 'PAYMENT.CAPTURE.COMPLETED',
            'resource' => ['id' => 'CAP-9', 'amount' => ['value' => '520.00', 'currency_code' => 'USD'],
                'supplementary_data' => ['related_ids' => ['order_id' => 'ORDER-1']]],
        ]);

        self::assertSame(['capture.completed', 'ORDER-1', 'CAP-9', 52000], [$event->kind, $event->orderRef, $event->captureRef, $event->amount?->amount]);
    }

    private function booking(int $total): Booking
    {
        return new Booking(1, 'NZABCDEFGH', 1, 1, 'Hotel', 'hotel', 1, 'King', 1, '101', 'Guest', 'g@x.test', '+966', 2,
            Stay::fromStrings('2026-03-10', '2026-03-13'), 65000, $total, 'SAR', BookingStatus::Pending, PaymentMethod::Online,
            'unpaid', null, new DateTimeImmutable('+15 minutes'), 24, '15:00', new DateTimeImmutable());
    }
}
