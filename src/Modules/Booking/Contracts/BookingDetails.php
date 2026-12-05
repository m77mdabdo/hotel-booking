<?php

declare(strict_types=1);

namespace App\Modules\Booking\Contracts;

use App\Modules\Booking\Domain\Booking;

/** Read access to a single booking for side-effect modules (notifications, audit). */
interface BookingDetails
{
    public function find(int $bookingId): ?Booking;
}
