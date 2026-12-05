<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain;

use RuntimeException;

/** Same message for unknown email and wrong password: no account enumeration. */
final class InvalidCredentials extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('These credentials do not match our records.');
    }
}
