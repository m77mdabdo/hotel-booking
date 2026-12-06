<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application;

use App\Core\I18n\Translator;
use App\Core\Database\Connection;
use App\Modules\Identity\Domain\EmailAlreadyRegistered;
use App\Modules\Identity\Domain\User;
use PDOException;

final class RegisterUser
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly PasswordHasher $hasher,
        private readonly Translator $translator,
    ) {
    }

    public function handle(string $name, string $email, ?string $phone, string $password): User
    {
        $email = mb_strtolower(trim($email));

        if ($this->users->findByEmail($email) !== null) {
            throw new EmailAlreadyRegistered();
        }

        try {
            $user = $this->users->create(trim($name), $email, $phone, $this->hasher->hash($password));
            // Emails follow the language the guest signed up in.
            $this->users->setLocale($user->id, $this->translator->locale());

            return $this->users->findById($user->id) ?? $user;
        } catch (PDOException $e) {
            // Two sign-ups racing with the same email: the unique index decides.
            if (Connection::isUniqueViolation($e)) {
                throw new EmailAlreadyRegistered();
            }
            throw $e;
        }
    }
}
