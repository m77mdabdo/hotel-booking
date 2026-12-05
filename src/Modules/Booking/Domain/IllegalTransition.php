<?php

declare(strict_types=1);

namespace App\Modules\Booking\Domain;

use DomainException;

final class IllegalTransition extends DomainException
{
    public static function between(BookingStatus $from, BookingStatus $to): self
    {
        return new self(sprintf('A booking that is "%s" cannot become "%s".', $from->label(), $to->label()));
    }
}
