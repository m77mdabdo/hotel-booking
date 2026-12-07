<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain;

use RuntimeException;

final class EmailAlreadyRegistered extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('An account with this email already exists.');
    }
}
