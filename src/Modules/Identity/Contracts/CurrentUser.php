<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

use App\Modules\Identity\Domain\User;

/** The authenticated user for this request. Other modules depend on this, never on the session. */
interface CurrentUser
{
    public function user(): ?User;

    public function id(): ?int;

    /** Returns the user or throws 401-style redirect handled by Authenticate middleware. */
    public function require(): User;
}
