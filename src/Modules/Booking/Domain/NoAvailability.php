<?php

declare(strict_types=1);

namespace App\Modules\Booking\Domain;

use DomainException;

final class NoAvailability extends DomainException
{
    public function __construct()
    {
        parent::__construct('Sorry — this room type was just booked for those dates. Please choose other dates or another room.');
    }
}
