<?php

declare(strict_types=1);

namespace App\Modules\Promotion\Contracts;

use DomainException;

/** A promo code that cannot be used for this stay; the message is shown to the guest. */
final class PromoRejected extends DomainException
{
}
