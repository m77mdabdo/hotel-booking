<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain;

final class User
{
    public const ROLE_GUEST = 'guest';
    public const ROLE_PLATFORM_ADMIN = 'platform_admin';

    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $email,
        public readonly ?string $phone,
        public readonly string $passwordHash,
        public readonly string $role,
        public readonly bool $isActive,
        public readonly string $locale = 'en',
    ) {
    }

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (string) $row['name'],
            (string) $row['email'],
            $row['phone'] !== null ? (string) $row['phone'] : null,
            (string) $row['password_hash'],
            (string) $row['role'],
            (bool) $row['is_active'],
            (string) ($row['locale'] ?? 'en'),
        );
    }

    public function isPlatformAdmin(): bool
    {
        return $this->role === self::ROLE_PLATFORM_ADMIN;
    }

    public function firstName(): string
    {
        return explode(' ', trim($this->name))[0];
    }
}
