<?php

declare(strict_types=1);

namespace App\Modules\Payment\Application;

use RuntimeException;

final class PaymentFailed extends RuntimeException
{
}
