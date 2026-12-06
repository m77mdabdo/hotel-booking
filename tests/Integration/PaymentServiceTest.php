<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Modules\Booking\Domain\BookingStatus;
use App\Modules\Booking\Domain\PaymentMethod;
use App\Modules\Payment\Application\PaymentFailed;
use App\Modules\Payment\Application\PaymentService;
use App\Modules\Payment\Infrastructure\SandboxGateway;
use Tests\Support\AppTestCase;

final class PaymentServiceTest extends AppTestCase
{
    public function testFullSandboxPaymentConfirmsTheBookingOnce(): void
    {
        [$guest, $booking] = $this->pendingBooking();
        $payments = $this->app->container()->get(PaymentService::class);
        $sandbox = $this->app->container()->get(SandboxGateway::class);

        $url = $payments->start($booking->reference, $guest->id, 'sandbox', 'https://app/return', 'https://app/cancel');
        $ref = basename((string) parse_url($url, PHP_URL_PATH));
        $sandbox->decide($ref, true);

        $confirmed = $payments->complete('sandbox', $ref, $guest->id);
        $again = $payments->complete('sandbox', $ref, $guest->id); // browser refresh on the return URL

        self::assertSame(BookingStatus::Confirmed, $confirmed->status);
        self::assertSame('paid', $again->paymentStatus);
        self::assertSame('captured', $this->db->scalar('SELECT status FROM payments'));
        self::assertSame(1, (int) $this->db->scalar("SELECT COUNT(*) FROM audit_logs WHERE action = 'booking.confirmed'"));
    }

    public function testDeclinedPaymentLeavesBookingPending(): void
    {
        [$guest, $booking] = $this->pendingBooking();
        $payments = $this->app->container()->get(PaymentService::class);
        $url = $payments->start($booking->reference, $guest->id, 'sandbox', 'https://app/return', 'https://app/cancel');
        $ref = basename((string) parse_url($url, PHP_URL_PATH));
        $this->app->container()->get(SandboxGateway::class)->decide($ref, false);

        try {
            $payments->complete('sandbox', $ref, $guest->id);
            self::fail('Declined payment must not confirm');
        } catch (PaymentFailed) {
            self::assertSame('pending', $this->db->scalar('SELECT status FROM bookings'));
            self::assertSame('failed', $this->db->scalar('SELECT status FROM payments'));
        }
    }

    public function testAnotherUserCannotCompleteOrStartYourPayment(): void
    {
        [$guest, $booking] = $this->pendingBooking();
        $intruder = $this->factory->user();
        $payments = $this->app->container()->get(PaymentService::class);

        try {
            $payments->start($booking->reference, $intruder->id, 'sandbox', 'r', 'c');
            self::fail('Intruder must not start a payment');
        } catch (PaymentFailed) {
            self::addToAssertionCount(1);
        }

        $url = $payments->start($booking->reference, $guest->id, 'sandbox', 'r', 'c');
        $ref = basename((string) parse_url($url, PHP_URL_PATH));
        $this->app->container()->get(SandboxGateway::class)->decide($ref, true);

        $this->expectException(PaymentFailed::class);
        $payments->complete('sandbox', $ref, $intruder->id);
    }

    public function testCancellingAPaidBookingRefundsIt(): void
    {
        [$guest, $booking] = $this->pendingBooking();
        $payments = $this->app->container()->get(PaymentService::class);
        $url = $payments->start($booking->reference, $guest->id, 'sandbox', 'r', 'c');
        $ref = basename((string) parse_url($url, PHP_URL_PATH));
        $this->app->container()->get(SandboxGateway::class)->decide($ref, true);
        $payments->complete('sandbox', $ref, $guest->id);

        $this->app->container()->get(\App\Modules\Booking\Application\BookingService::class)->cancelByGuest($booking->reference, $guest->id);

        self::assertSame('refunded', $this->db->scalar('SELECT status FROM payments'));
        self::assertSame('refunded', $this->db->scalar('SELECT payment_status FROM bookings'));
    }

    /** @return array{0: \App\Modules\Identity\Domain\User, 1: \App\Modules\Booking\Domain\Booking} */
    private function pendingBooking(): array
    {
        $guest = $this->factory->user();
        $booking = $this->factory->reserve($guest, $this->factory->roomType($this->factory->hotel()), '2026-03-20', '2026-03-22', PaymentMethod::Online);

        return [$guest, $booking];
    }
}
