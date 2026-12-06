<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Http\Request;
use App\Core\Queue\DatabaseQueue;
use App\Modules\Booking\Domain\PaymentMethod;
use App\Modules\Payment\Application\PaymentService;
use App\Modules\Payment\Infrastructure\SandboxGateway;
use App\Modules\Payment\Infrastructure\SandboxSignature;
use Tests\Support\AppTestCase;

final class PaymentWebhookTest extends AppTestCase
{
    private const SECRET = 'local-sandbox-webhook-secret';

    public function testApprovedWebhookConfirmsTheBookingEvenIfTheGuestNeverReturns(): void
    {
        $ref = $this->approvedCheckout();

        $response = $this->send(['id' => 'evt_1', 'type' => 'checkout.order.approved', 'data' => ['order_id' => $ref]]);
        $this->work();

        self::assertSame(200, $response->status());
        self::assertSame('confirmed', $this->db->scalar('SELECT status FROM bookings'));
        self::assertSame('captured', $this->db->scalar('SELECT status FROM payments'));
        self::assertSame('processed', $this->db->scalar('SELECT status FROM webhook_events'));
    }

    public function testRedeliveredEventsAreProcessedOnce(): void
    {
        $ref = $this->approvedCheckout();
        $event = ['id' => 'evt_dup', 'type' => 'checkout.order.approved', 'data' => ['order_id' => $ref]];

        $this->send($event);
        $second = $this->send($event);
        $this->work();

        self::assertStringContainsString('Already received', $second->body());
        self::assertSame(1, (int) $this->db->scalar('SELECT COUNT(*) FROM webhook_events'));
        self::assertSame(1, (int) $this->db->scalar("SELECT COUNT(*) FROM audit_logs WHERE action = 'booking.confirmed'"));
    }

    public function testWebhookAndBrowserReturnRacingConfirmOnlyOnce(): void
    {
        $ref = $this->approvedCheckout();
        $this->send(['id' => 'evt_race', 'type' => 'checkout.order.approved', 'data' => ['order_id' => $ref]]);
        $this->work();

        $guestId = (int) $this->db->scalar('SELECT user_id FROM bookings');
        $booking = $this->app->container()->get(PaymentService::class)->complete('sandbox', $ref, $guestId);

        self::assertSame('paid', $booking->paymentStatus);
        self::assertSame(1, (int) $this->db->scalar("SELECT COUNT(*) FROM audit_logs WHERE action = 'booking.confirmed'"));
    }

    public function testInvalidOrStaleSignaturesAreRejectedAndNotStored(): void
    {
        $body = (string) json_encode(['id' => 'evt_x', 'type' => 'checkout.order.approved', 'data' => ['order_id' => 'SBX-1']]);

        $forged = $this->postRaw($body, SandboxSignature::sign('wrong-secret', $body, $this->clock->now()->getTimestamp()));
        $stale = $this->postRaw($body, SandboxSignature::sign(self::SECRET, $body, $this->clock->now()->getTimestamp() - 600));
        $missing = $this->postRaw($body, null);

        self::assertSame([400, 400, 400], [$forged->status(), $stale->status(), $missing->status()]);
        self::assertSame(0, (int) $this->db->scalar('SELECT COUNT(*) FROM webhook_events'));
    }

    public function testCaptureCompletedAndRefundedEvents(): void
    {
        $ref = $this->approvedCheckout();
        $amount = (int) $this->db->scalar('SELECT amount FROM payments');

        $this->send(['id' => 'evt_c', 'type' => 'payment.capture.completed', 'data' => ['order_id' => $ref, 'capture_id' => 'CAP-77', 'amount' => $amount, 'currency' => 'SAR']]);
        $this->work();
        self::assertSame('paid', $this->db->scalar('SELECT payment_status FROM bookings'));

        $this->send(['id' => 'evt_r', 'type' => 'payment.capture.refunded', 'data' => ['capture_id' => 'CAP-77']]);
        $this->work();
        self::assertSame('refunded', $this->db->scalar('SELECT status FROM payments'));
        self::assertSame('refunded', $this->db->scalar('SELECT payment_status FROM bookings'));
    }

    public function testWrongAmountIsRecordedAsFailedAndDoesNotConfirm(): void
    {
        $ref = $this->approvedCheckout();

        $this->send(['id' => 'evt_bad', 'type' => 'payment.capture.completed', 'data' => ['order_id' => $ref, 'capture_id' => 'CAP-1', 'amount' => 1, 'currency' => 'SAR']]);
        $this->work();

        self::assertSame('failed', $this->db->scalar('SELECT status FROM webhook_events'));
        self::assertSame('pending', $this->db->scalar('SELECT status FROM bookings'));
    }

    public function testUnknownEventTypesAreIgnored(): void
    {
        $this->send(['id' => 'evt_other', 'type' => 'customer.updated', 'data' => []]);
        $this->work();

        self::assertSame('ignored', $this->db->scalar('SELECT status FROM webhook_events'));
    }

    /** Creates a pending online booking, starts a sandbox checkout and approves it; returns the order ref. */
    private function approvedCheckout(): string
    {
        $guest = $this->factory->user();
        $booking = $this->factory->reserve($guest, $this->factory->roomType($this->factory->hotel()), '2026-03-20', '2026-03-22', PaymentMethod::Online);
        $url = $this->app->container()->get(PaymentService::class)->start($booking->reference, $guest->id, 'sandbox', 'https://app/r', 'https://app/c');
        $ref = basename((string) parse_url($url, PHP_URL_PATH));
        $this->app->container()->get(SandboxGateway::class)->decide($ref, true);

        return $ref;
    }

    /** @param array<string, mixed> $event */
    private function send(array $event): \App\Core\Http\Response
    {
        $body = (string) json_encode($event);

        return $this->postRaw($body, SandboxSignature::sign(self::SECRET, $body, $this->clock->now()->getTimestamp()));
    }

    private function postRaw(string $body, ?string $signature): \App\Core\Http\Response
    {
        $server = ['HTTP_CONTENT_TYPE' => 'application/json'];
        if ($signature !== null) {
            $server['HTTP_X_SANDBOX_SIGNATURE'] = $signature;
        }

        return $this->app->handle(Request::createRaw('POST', '/webhooks/sandbox', $body, $server));
    }

    private function work(): void
    {
        $this->app->container()->get(DatabaseQueue::class)->work('webhooks');
    }
}
