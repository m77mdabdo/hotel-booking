<?php

declare(strict_types=1);

namespace App\Modules\Payment\Application;

final class CheckoutSession
{
    public function __construct(public readonly string $providerRef, public readonly string $redirectUrl)
    {
    }
}
