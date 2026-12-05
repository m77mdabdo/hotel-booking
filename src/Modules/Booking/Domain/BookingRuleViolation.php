<?php

declare(strict_types=1);

namespace App\Modules\Booking\Domain;

use DomainException;

/** A business rule refused the request; the message is safe to show to the user. */
final class BookingRuleViolation extends DomainException
{
    public function __construct(string $message, public readonly string $field = 'booking')
    {
        parent::__construct($message);
    }
}
