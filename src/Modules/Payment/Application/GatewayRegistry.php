<?php

declare(strict_types=1);

namespace App\Modules\Payment\Application;

use App\Modules\Payment\Contracts\PaymentOptions;

final class GatewayRegistry implements PaymentOptions
{
    /** @var array<string, PaymentGateway> */
    private array $gateways = [];

    /** @param iterable<PaymentGateway> $gateways */
    public function __construct(iterable $gateways)
    {
        foreach ($gateways as $gateway) {
            $this->gateways[$gateway->code()] = $gateway;
        }
    }

    public function get(string $code): ?PaymentGateway
    {
        $gateway = $this->gateways[$code] ?? null;

        return $gateway !== null && $gateway->isEnabled() ? $gateway : null;
    }

    public function availableGateways(): array
    {
        $list = [];
        foreach ($this->gateways as $gateway) {
            if ($gateway->isEnabled()) {
                $list[] = ['code' => $gateway->code(), 'label' => $gateway->label()];
            }
        }

        return $list;
    }
}
