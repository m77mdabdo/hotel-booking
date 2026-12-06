<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

use App\Modules\Identity\Domain\User;

/** Read-only user lookup for other modules (e.g. inviting hotel staff by email). */
interface UserDirectory
{
    public function findById(int $id): ?User;

    public function findByEmail(string $email): ?User;
}
