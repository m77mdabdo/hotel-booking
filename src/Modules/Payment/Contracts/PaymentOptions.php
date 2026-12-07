<?php

declare(strict_types=1);

namespace App\Modules\Payment\Contracts;

/** Which online payment methods can be offered right now. */
interface PaymentOptions
{
    /** @return list<array{code: string, label: string}> */
    public function availableGateways(): array;
}
