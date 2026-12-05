<?php

declare(strict_types=1);

namespace App\Modules\Payment\Application;

use App\Core\Database\Connection;
use App\Core\Log\Logger;
use App\Modules\Booking\Contracts\BookingPayments;
use App\Modules\Booking\Domain\Booking;
use App\Modules\Booking\Domain\BookingRuleViolation;
use App\Modules\Payment\Infrastructure\PdoPaymentRepository;

final class PaymentService
{
    public function __construct(
        private readonly GatewayRegistry $gateways,
        private readonly BookingPayments $bookings,
        private readonly PdoPaymentRepository $payments,
        private readonly Connection $db,
        private readonly Logger $logger,
    ) {
    }

    /** Creates a checkout at the provider and returns the URL to send the guest to. */
    public function start(string $reference, int $userId, string $gatewayCode, string $returnUrl, string $cancelUrl): string
    {
        $booking = $this->bookings->payableBooking($reference, $userId)
            ?? throw new PaymentFailed('This booking cannot be paid (already paid, cancelled or the hold expired).');
        $gateway = $this->gateways->get($gatewayCode) ?? throw new PaymentFailed('Unknown payment method.');

        // The amount always comes from the server-side booking, never from the browser.
        $session = $gateway->createCheckout($booking, $returnUrl, $cancelUrl);
        $charge = $gateway->chargeFor($booking);
        $this->payments->create($booking->id, $gateway->code(), $session->providerRef, $charge->amount, $charge->currency);

        return $session->redirectUrl;
    }

    /**
     * Handles the return from the provider. Safe to call twice: the second call sees "captured".
     * Status changes are committed before any error is thrown, so a failed attempt is recorded.
     */
    public function complete(string $gatewayCode, string $providerRef, int $userId): Booking
    {
        $gateway = $this->gateways->get($gatewayCode) ?? throw new PaymentFailed('Unknown payment method.');

        /** @var Booking|string $outcome a confirmed booking, or the error message to show */
        $outcome = $this->db->transaction(function () use ($gateway, $providerRef, $userId): Booking|string {
            $payment = $this->payments->lockByProviderRef($gateway->code(), $providerRef);
            $booking = $payment !== null ? $this->bookings->find((int) $payment['booking_id']) : null;
            if ($payment === null || $booking === null || $booking->userId !== $userId) {
                return 'Payment not found.';
            }
            if ($payment['status'] === 'captured') {
                return $booking;
            }
            if ($payment['status'] !== 'created') {
                return 'This payment was not completed.';
            }

            $result = $gateway->capture($providerRef);
            $expected = new ChargeAmount((int) $payment['amount'], (string) $payment['currency']);

            if (!$result->success || $result->amount === null || !$result->amount->equals($expected)) {
                $this->payments->markStatus((int) $payment['id'], 'failed');
                $this->logger->warning('Payment capture failed', ['provider' => $gateway->code(), 'ref' => $providerRef, 'error' => $result->error]);

                return $result->error ?? 'The payment amount did not match the booking.';
            }

            $this->payments->markCaptured((int) $payment['id'], (string) $result->captureRef);

            try {
                return $this->bookings->confirmPayment($booking->id);
            } catch (BookingRuleViolation) {
                // Money taken but the room is gone (hold expired and resold): refund immediately.
                $refunded = $gateway->refund((string) $result->captureRef, $expected);
                $this->payments->markStatus((int) $payment['id'], $refunded ? 'refunded' : 'captured');
                $this->logger->error('Captured payment for unavailable booking', ['booking' => $booking->reference, 'refunded' => $refunded]);

                return 'Your payment window expired and the room was released. '
                    . ($refunded ? 'The payment has been refunded.' : 'Our team will refund you shortly.');
            }
        });

        if (is_string($outcome)) {
            throw new PaymentFailed($outcome);
        }

        return $outcome;
    }

    /** Refunds the captured payment of a booking (used when a paid booking is cancelled). */
    public function refundBooking(int $bookingId): bool
    {
        $payment = $this->payments->capturedForBooking($bookingId);
        if ($payment === null || $payment['capture_ref'] === null) {
            return false;
        }
        $gateway = $this->gateways->get((string) $payment['provider']);
        if ($gateway === null) {
            return false;
        }

        $ok = $gateway->refund((string) $payment['capture_ref'], new ChargeAmount((int) $payment['amount'], (string) $payment['currency']));
        if ($ok) {
            $this->payments->markStatus((int) $payment['id'], 'refunded');
            $this->bookings->markRefunded($bookingId);
        }

        return $ok;
    }
}
