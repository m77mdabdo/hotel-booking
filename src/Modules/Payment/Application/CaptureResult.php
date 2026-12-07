<?php

declare(strict_types=1);

namespace App\Modules\Payment\Application;

final class CaptureResult
{
    public function __construct(
        public readonly bool $success,
        public readonly ?ChargeAmount $amount = null,
        public readonly ?string $captureRef = null,
        public readonly ?string $error = null,
    ) {
    }

    public static function failed(string $error): self
    {
        return new self(false, null, null, $error);
    }
}
