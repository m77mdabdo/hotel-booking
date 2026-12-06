<?php

declare(strict_types=1);

namespace App\Modules\Payment\Application;

/** A provider webhook normalised to the few facts the platform acts on. */
final class WebhookEvent
{
    public const ORDER_APPROVED = 'order.approved';
    public const CAPTURE_COMPLETED = 'capture.completed';
    public const CAPTURE_REFUNDED = 'capture.refunded';
    public const OTHER = 'other';

    public function __construct(
        public readonly string $id,
        public readonly string $rawType,
        public readonly string $kind,
        public readonly ?string $orderRef = null,
        public readonly ?string $captureRef = null,
        public readonly ?ChargeAmount $amount = null,
    ) {
    }
}
