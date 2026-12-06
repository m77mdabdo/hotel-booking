<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Session\Session;
use Tests\Support\AppTestCase;

final class BookingFlowTest extends AppTestCase
{
    public function testGuestSearchesBooksAndSeesTheConfirmation(): void
    {
        $hotel = $this->factory->hotel(city: 'AlUla');
        $type = $this->factory->roomType($hotel, rooms: 3, priceSar: 1350);
        $this->factory->user('guest@example.test');

        $search = $this->get('/hotels', ['city' => 'AlUla', 'check_in' => '2026-03-20', 'check_out' => '2026-03-22', 'guests' => 2]);
        self::assertStringContainsString(e($hotel->name), $search->body());

        $page = $this->get('/hotels/' . $hotel->slug, ['check_in' => '2026-03-20', 'check_out' => '2026-03-22']);
        self::assertStringContainsString('SAR 2,700', $page->body());
        self::assertStringContainsString('3 rooms available', $page->body());

        $this->assertRedirectContains('/login', $this->get("/book/{$type->id}", ['check_in' => '2026-03-20', 'check_out' => '2026-03-22']));
        $this->actingAs('guest@example.test');
        self::assertSame(200, $this->get("/book/{$type->id}", ['check_in' => '2026-03-20', 'check_out' => '2026-03-22'])->status());

        $response = $this->post('/bookings', $this->bookingForm($type->id));

        $this->assertRedirectContains('/bookings/NZ', $response);
        $page = $this->get(substr((string) $response->header('Location'), strlen('/hotel-booking')));
        self::assertStringContainsString('Confirmed', $page->body());
        self::assertStringContainsString('SAR 2,700', $page->body());
    }

    public function testOnlineBookingRedirectsToPaymentAndSandboxConfirmsIt(): void
    {
        $type = $this->factory->roomType($this->factory->hotel(), rooms: 1);
        $this->factory->user('guest@example.test');
        $this->actingAs('guest@example.test');

        $toPayment = $this->post('/bookings', ['payment_method' => 'online', 'gateway' => 'sandbox'] + $this->bookingForm($type->id));
        $this->assertRedirectContains('/pay', $toPayment);

        $toSandbox = $this->get(substr((string) $toPayment->header('Location'), strlen('/hotel-booking')));
        $this->assertRedirectContains('/payments/sandbox/checkout/SBX-', $toSandbox);
        $sandboxPath = substr((string) $toSandbox->header('Location'), strlen('/hotel-booking'));
        self::assertSame(200, $this->get($sandboxPath)->status());

        $toReturn = $this->post($sandboxPath, ['decision' => 'approve']);
        $returnUrl = (string) $toReturn->header('Location');
        $done = $this->get(substr((string) parse_url($returnUrl, PHP_URL_PATH), strlen('/hotel-booking')) . '?' . parse_url($returnUrl, PHP_URL_QUERY));

        $this->assertRedirectContains('/bookings/NZ', $done);
        self::assertSame('confirmed', $this->db->scalar('SELECT status FROM bookings'));
        self::assertSame('paid', $this->db->scalar('SELECT payment_status FROM bookings'));
    }

    public function testDoubleSubmitCreatesOneBooking(): void
    {
        $type = $this->factory->roomType($this->factory->hotel(), rooms: 5);
        $this->factory->user('guest@example.test');
        $this->actingAs('guest@example.test');
        $form = $this->bookingForm($type->id);

        $this->post('/bookings', $form);
        $this->post('/bookings', $form);

        self::assertSame(1, (int) $this->db->scalar('SELECT COUNT(*) FROM bookings'));
    }

    public function testSoldOutRoomShowsAFriendlyError(): void
    {
        $type = $this->factory->roomType($this->factory->hotel(), rooms: 1);
        $this->factory->reserve($this->factory->user(), $type, '2026-03-20', '2026-03-22');
        $this->factory->user('late@example.test');
        $this->actingAs('late@example.test');

        $response = $this->post('/bookings', $this->bookingForm($type->id));

        self::assertTrue($response->isRedirect());
        $errors = $this->app->container()->get(Session::class)->getFlash('errors');
        self::assertStringContainsString('just booked', $errors['booking']);
    }

    public function testOtherGuestsCannotSeeOrCancelYourBooking(): void
    {
        $owner = $this->factory->user('owner@example.test');
        $booking = $this->factory->reserve($owner, $this->factory->roomType($this->factory->hotel()), '2026-03-20', '2026-03-22');
        $this->factory->user('nosy@example.test');
        $this->actingAs('nosy@example.test');

        self::assertSame(404, $this->get('/bookings/' . $booking->reference)->status());
        self::assertSame(404, $this->post('/bookings/' . $booking->reference . '/cancel')->status());
        self::assertSame('confirmed', $this->db->scalar('SELECT status FROM bookings'));
    }

    public function testGuestCanCancelFromTheBookingPage(): void
    {
        $guest = $this->factory->user('guest@example.test');
        $booking = $this->factory->reserve($guest, $this->factory->roomType($this->factory->hotel()), '2026-03-20', '2026-03-22');
        $this->actingAs('guest@example.test');

        $this->post('/bookings/' . $booking->reference . '/cancel');

        self::assertSame('cancelled', $this->db->scalar('SELECT status FROM bookings'));
        self::assertSame(0, (int) $this->db->scalar('SELECT COUNT(*) FROM room_nights'));
    }

    /** @return array<string, string|int> */
    private function bookingForm(int $roomTypeId): array
    {
        return [
            'room_type_id' => $roomTypeId,
            'check_in' => '2026-03-20',
            'check_out' => '2026-03-22',
            'guests' => 2,
            'guest_name' => 'Guest Person',
            'guest_email' => 'guest@example.test',
            'guest_phone' => '+966 500000000',
            'payment_method' => 'pay_at_hotel',
            'idempotency_key' => str_repeat('b', 32),
        ];
    }
}
