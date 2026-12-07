<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application;

use App\Modules\Identity\Contracts\UserAdministration;
use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Identity\Domain\User;

interface UserRepository extends UserDirectory, UserAdministration
{
    public function create(string $name, string $email, ?string $phone, string $passwordHash, string $role = User::ROLE_GUEST): User;

    public function updateProfile(int $id, string $name, ?string $phone): void;

    public function updatePasswordHash(int $id, string $hash): void;

    public function recordLogin(int $id): void;

    /** Preferred language for emails and the interface ('en' or 'ar'). */
    public function setLocale(int $id, string $locale): void;
}
