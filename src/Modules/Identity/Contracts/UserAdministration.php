<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

use App\Modules\Identity\Domain\User;

interface UserAdministration
{
    /** @return list<User> */
    public function list(?int $beforeId, int $limit, ?string $search = null): array;

    public function count(): int;

    public function setActive(int $id, bool $active): void;
}
