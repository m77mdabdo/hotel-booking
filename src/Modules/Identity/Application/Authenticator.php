<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application;

use App\Core\Session\Session;
use App\Core\Support\Clock;
use App\Modules\Identity\Contracts\CurrentUser;
use App\Modules\Identity\Domain\InvalidCredentials;
use App\Modules\Identity\Domain\User;
use RuntimeException;

final class Authenticator implements CurrentUser
{
    private const SESSION_KEY = 'auth.user_id';

    private const DEMO_UNTIL_KEY = 'auth.demo_until';

    private ?User $user = null;

    private bool $resolved = false;

    public function __construct(
        private readonly UserRepository $users,
        private readonly PasswordHasher $hasher,
        private readonly Session $session,
        private readonly Clock $clock,
    ) {
    }

    public function attempt(string $email, string $password): User
    {
        $user = $this->users->findByEmail(mb_strtolower(trim($email)));

        // Verify against a dummy hash when the user does not exist to keep timing similar.
        $hash = $user?->passwordHash ?? '$2y$10$DW8vkzC6IdOzzkR6UjqMj.64g//T5s8PqbJ/sbFTPmGc2bG41T0RG';
        if (!$this->hasher->verify($password, $hash) || $user === null || !$user->isActive) {
            throw new InvalidCredentials();
        }

        if ($this->hasher->needsRehash($user->passwordHash)) {
            $this->users->updatePasswordHash($user->id, $this->hasher->hash($password));
        }

        return $user;
    }

    public function login(User $user): void
    {
        $this->session->regenerate();
        $this->session->put(self::SESSION_KEY, $user->id);
        $this->users->recordLogin($user->id);
        $this->user = $user;
        $this->resolved = true;
    }

    /** Signs a visitor in to a shared demo account for a limited number of hours. */
    public function loginForDemo(User $user, int $hours): void
    {
        $this->login($user);
        $this->session->put(self::DEMO_UNTIL_KEY, $this->clock->now()->getTimestamp() + max(1, $hours) * 3600);
    }

    public function logout(): void
    {
        $this->session->invalidate();
        $this->user = null;
        $this->resolved = true;
    }

    public function user(): ?User
    {
        if (!$this->resolved) {
            $this->resolved = true;
            $id = $this->session->get(self::SESSION_KEY);
            $demoUntil = $this->session->get(self::DEMO_UNTIL_KEY);
            if (is_int($demoUntil) && $this->clock->now()->getTimestamp() >= $demoUntil) {
                $this->session->invalidate();
                $id = null;
            }
            if (is_int($id)) {
                $user = $this->users->findById($id);
                $this->user = $user !== null && $user->isActive ? $user : null;
            }
        }

        return $this->user;
    }

    public function id(): ?int
    {
        return $this->user()?->id;
    }

    public function require(): User
    {
        return $this->user() ?? throw new RuntimeException('Authentication required.');
    }

    /** Forget the cached user (e.g. after profile update). */
    public function refresh(): void
    {
        $this->resolved = false;
        $this->user = null;
    }
}
