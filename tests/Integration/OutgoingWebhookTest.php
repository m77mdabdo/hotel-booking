<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Http\Client\HttpClient;
use App\Core\Queue\DatabaseQueue;
use App\Core\Validation\ValidationException;
use App\Modules\Booking\Application\BookingService;
use App\Modules\Booking\Domain\BookingStatus;
use App\Modules\Integration\Application\WebhookEndpoints;
use App\Modules\Integration\Infrastructure\UrlGuard;
use Tests\Support\AppTestCase;
use Tests\Support\RecordingHttpClient;

final class OutgoingWebhookTest extends AppTestCase
{
    private RecordingHttpClient $http;

    protected function setUp(): void
    {
        parent::setUp();
        $this->http = new RecordingHttpClient();
        $this->app->container()->instance(HttpClient::class, $this->http);
    }

    public function testBookingEventsAreDeliveredSignedToSubscribedEndpoints(): void
    {
        $hotel = $this->factory->hotel();
        $endpoint = $this->endpoints()->create($hotel->id, 'https://pms.example.test/hooks', ['booking.created', 'booking.cancelled']);

        $booking = $this->factory->reserve($this->factory->user(), $this->factory->roomType($hotel), '2026-03-20', '2026-03-22');
        $this->work();

        self::assertCount(1, $this->http->requests, 'confirmed is not subscribed, so only booking.created is sent');
        $request = $this->http->requests[0];
        self::assertSame('booking.created', $request['headers']['X-Nuzul-Event']);
        $payload = json_decode((string) $request['body'], true);
        self::assertSame($booking->reference, $payload['data']['reference']);

        [$t, $v1] = array_map(static fn ($p) => explode('=', $p, 2)[1], explode(',', $request['headers']['X-Nuzul-Signature']));
        self::assertSame(hash_hmac('sha256', $t . '.' . $request['body'], $endpoint['secret']), $v1, 'receiver can verify the signature');
        self::assertSame('delivered', $this->db->scalar('SELECT status FROM webhook_deliveries'));
    }

    public function testFailingEndpointIsRetriedWithBackoffThenMarkedFailed(): void
    {
        $hotel = $this->factory->hotel();
        $this->endpoints()->create($hotel->id, 'https://down.example.test/hooks', ['booking.created']);
        $this->http->status = 500;

        $this->factory->reserve($this->factory->user(), $this->factory->roomType($hotel), '2026-03-20', '2026-03-22');
        for ($i = 0; $i < DatabaseQueue::MAX_ATTEMPTS; $i++) {
            $this->work();
            $this->clock->travel('+2 hours');
        }

        self::assertCount(DatabaseQueue::MAX_ATTEMPTS, $this->http->requests);
        $row = $this->db->selectOne('SELECT status, attempts, response_code FROM webhook_deliveries');
        self::assertSame(['failed', DatabaseQueue::MAX_ATTEMPTS, 500], [$row['status'], (int) $row['attempts'], (int) $row['response_code']]);
    }

    public function testABrokenEndpointNeverBreaksTheBooking(): void
    {
        $hotel = $this->factory->hotel();
        $this->endpoints()->create($hotel->id, 'https://down.example.test/hooks', ['booking.created', 'booking.cancelled']);
        $this->http->status = 503;
        $guest = $this->factory->user();

        $booking = $this->factory->reserve($guest, $this->factory->roomType($hotel), '2026-03-20', '2026-03-22');
        $this->app->container()->get(BookingService::class)->cancelByGuest($booking->reference, $guest->id);

        self::assertSame('cancelled', $this->db->scalar('SELECT status FROM bookings'));
    }

    public function testEndpointsAreScopedToTheirHotel(): void
    {
        $mine = $this->factory->hotel();
        $theirs = $this->factory->hotel();
        $theirEndpoint = $this->endpoints()->create($theirs->id, 'https://their.example.test/hooks', ['booking.created']);

        $this->endpoints()->delete($mine->id, $theirEndpoint['id']);
        $this->endpoints()->setActive($mine->id, $theirEndpoint['id'], false);
        $this->factory->reserve($this->factory->user(), $this->factory->roomType($mine), '2026-03-20', '2026-03-22');
        $this->work();

        self::assertSame(1, (int) $this->db->scalar('SELECT is_active FROM hotel_webhooks WHERE id = ?', [$theirEndpoint['id']]));
        self::assertCount(0, $this->http->requests, 'events of my hotel never reach another hotel');
    }

    public function testStatusChangesAreDeliveredAsSeparateEvents(): void
    {
        $hotel = $this->factory->hotel();
        $this->endpoints()->create($hotel->id, 'https://pms.example.test/hooks', ['booking.checked_in', 'booking.checked_out']);
        $booking = $this->factory->reserve($this->factory->user(), $this->factory->roomType($hotel), '2026-03-10', '2026-03-12');
        $service = $this->app->container()->get(BookingService::class);

        $service->transitionByStaff($hotel->id, $booking->id, BookingStatus::CheckedIn, $hotel->ownerId);
        $service->transitionByStaff($hotel->id, $booking->id, BookingStatus::CheckedOut, $hotel->ownerId);
        $this->work();

        self::assertSame(['booking.checked_in', 'booking.checked_out'], array_map(static fn ($r) => $r['headers']['X-Nuzul-Event'], $this->http->requests));
    }

    public function testUrlGuardBlocksInternalTargetsInProduction(): void
    {
        $guard = new UrlGuard(false);

        self::assertNotNull($guard->check('http://93.184.216.34/hook'), 'plain http');
        self::assertNotNull($guard->check('https://127.0.0.1/hook'), 'loopback');
        self::assertNotNull($guard->check('https://10.0.0.5/hook'), 'private network');
        self::assertNotNull($guard->check('https://169.254.169.254/latest/meta-data'), 'cloud metadata');
        self::assertNotNull($guard->check('https://user:pass@93.184.216.34/hook'), 'credentials');
        self::assertNotNull($guard->check('ftp://93.184.216.34/x'), 'scheme');
        self::assertNull($guard->check('https://93.184.216.34/hook'));
    }

    public function testInvalidSubscriptionsAreRejected(): void
    {
        $hotel = $this->factory->hotel();

        $this->expectException(ValidationException::class);
        $this->endpoints()->create($hotel->id, 'https://pms.example.test/hooks', ['payment.stolen']);
    }

    private function endpoints(): WebhookEndpoints
    {
        return $this->app->container()->get(WebhookEndpoints::class);
    }

    private function work(): void
    {
        $this->app->container()->get(DatabaseQueue::class)->work('webhooks');
    }
}
