<?php

declare(strict_types=1);

namespace App\Modules\Payment\Application;

use App\Modules\Booking\Domain\Booking;

/** Every payment provider implements this; nothing else in the app knows provider details (OCP). */
interface PaymentGateway
{
    public function code(): string;

    public function label(): string;

    public function isEnabled(): bool;

    /** Amount the provider will charge for this booking (may be converted to another currency). */
    public function chargeFor(Booking $booking): ChargeAmount;

    public function createCheckout(Booking $booking, string $returnUrl, string $cancelUrl): CheckoutSession;

    /** Server-to-server capture of an approved checkout. Never trust the browser redirect alone. */
    public function capture(string $providerRef): CaptureResult;

    public function refund(string $captureRef, ChargeAmount $amount): bool;
}
