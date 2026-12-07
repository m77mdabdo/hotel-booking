<?php

declare(strict_types=1);

namespace App\Modules\Payment\Application;

final class ChargeAmount
{
    public function __construct(public readonly int $amount, public readonly string $currency)
    {
    }

    public function decimal(): string
    {
        return intdiv($this->amount, 100) . '.' . str_pad((string) ($this->amount % 100), 2, '0', STR_PAD_LEFT);
    }

    public function equals(self $other): bool
    {
        return $this->amount === $other->amount && strtoupper($this->currency) === strtoupper($other->currency);
    }
}
