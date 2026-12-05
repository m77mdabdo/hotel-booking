<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application;

use App\Core\Database\Connection;
use App\Modules\Identity\Domain\EmailAlreadyRegistered;
use App\Modules\Identity\Domain\User;
use PDOException;

final class RegisterUser
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly PasswordHasher $hasher,
    ) {
    }

    public function handle(string $name, string $email, ?string $phone, string $password): User
    {
        $email = mb_strtolower(trim($email));

        if ($this->users->findByEmail($email) !== null) {
            throw new EmailAlreadyRegistered();
        }

        try {
            return $this->users->create(trim($name), $email, $phone, $this->hasher->hash($password));
        } catch (PDOException $e) {
            // Two sign-ups racing with the same email: the unique index decides.
            if (Connection::isUniqueViolation($e)) {
                throw new EmailAlreadyRegistered();
            }
            throw $e;
        }
    }
}
