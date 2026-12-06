<?php

declare(strict_types=1);

namespace App\Core\Support;

use InvalidArgumentException;

/** Immutable money in minor units (halalas, cents). See ADR-003. */
final class Money
{
    public function __construct(public readonly int $amount, public readonly string $currency = 'SAR')
    {
        if ($amount < 0) {
            throw new InvalidArgumentException('Money cannot be negative.');
        }
    }

    /** "450.5" → 45050. Rejects more than two decimals. */
    public static function fromDecimal(string $value, string $currency = 'SAR'): self
    {
        $value = trim($value);
        if (!preg_match('/^\d{1,9}(\.\d{1,2})?$/', $value)) {
            throw new InvalidArgumentException("Invalid amount [{$value}].");
        }
        [$whole, $fraction] = array_pad(explode('.', $value), 2, '0');

        return new self((int) $whole * 100 + (int) str_pad($fraction, 2, '0'), $currency);
    }

    public function multiply(int $times): self
    {
        return new self($this->amount * $times, $this->currency);
    }

    public function add(self $other): self
    {
        if ($other->currency !== $this->currency) {
            throw new InvalidArgumentException('Currency mismatch.');
        }

        return new self($this->amount + $other->amount, $this->currency);
    }

    public function toDecimal(): string
    {
        return intdiv($this->amount, 100) . '.' . str_pad((string) ($this->amount % 100), 2, '0', STR_PAD_LEFT);
    }

    public function format(): string
    {
        $decimal = number_format($this->amount / 100, $this->amount % 100 === 0 ? 0 : 2);

        return $this->currency . ' ' . $decimal;
    }
}
