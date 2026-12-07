<?php

declare(strict_types=1);

namespace App\Modules\Booking\Domain;

enum PaymentMethod: string
{
    case PayAtHotel = 'pay_at_hotel';
    case Online = 'online';
}
