<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure;

use App\Core\Database\Connection;
use App\Core\Support\Clock;
use App\Modules\Identity\Application\UserRepository;
use App\Modules\Identity\Domain\User;

final class PdoUserRepository implements UserRepository
{
    private const COLUMNS = 'id, name, email, phone, password_hash, role, is_active, locale';

    public function __construct(private readonly Connection $db, private readonly Clock $clock)
    {
    }

    public function findById(int $id): ?User
    {
        $row = $this->db->selectOne('SELECT ' . self::COLUMNS . ' FROM users WHERE id = ?', [$id]);

        return $row === null ? null : User::fromRow($row);
    }

    public function findByEmail(string $email): ?User
    {
        $row = $this->db->selectOne('SELECT ' . self::COLUMNS . ' FROM users WHERE email = ?', [mb_strtolower($email)]);

        return $row === null ? null : User::fromRow($row);
    }

    public function create(string $name, string $email, ?string $phone, string $passwordHash, string $role = User::ROLE_GUEST): User
    {
        $now = $this->now();
        $id = $this->db->insert('users', [
            'name' => $name,
            'email' => mb_strtolower($email),
            'phone' => $phone,
            'password_hash' => $passwordHash,
            'role' => $role,
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return new User($id, $name, mb_strtolower($email), $phone, $passwordHash, $role, true);
    }

    public function updateProfile(int $id, string $name, ?string $phone): void
    {
        $this->db->execute('UPDATE users SET name = ?, phone = ?, updated_at = ? WHERE id = ?', [$name, $phone, $this->now(), $id]);
    }

    public function updatePasswordHash(int $id, string $hash): void
    {
        $this->db->execute('UPDATE users SET password_hash = ?, updated_at = ? WHERE id = ?', [$hash, $this->now(), $id]);
    }

    public function recordLogin(int $id): void
    {
        $this->db->execute('UPDATE users SET last_login_at = ? WHERE id = ?', [$this->now(), $id]);
    }

    public function setLocale(int $id, string $locale): void
    {
        $this->db->execute('UPDATE users SET locale = ? WHERE id = ?', [$locale, $id]);
    }

    public function setActive(int $id, bool $active): void
    {
        $this->db->execute('UPDATE users SET is_active = ?, updated_at = ? WHERE id = ?', [$active ? 1 : 0, $this->now(), $id]);
    }

    public function list(?int $beforeId, int $limit, ?string $search = null): array
    {
        $where = [];
        $bindings = [];
        if ($beforeId !== null) {
            $where[] = 'id < ?';
            $bindings[] = $beforeId;
        }
        if ($search !== null && $search !== '') {
            $where[] = '(email LIKE ? OR name LIKE ?)';
            $like = str_replace(['%', '_'], ['\%', '\_'], $search) . '%';
            $bindings[] = $like;
            $bindings[] = $like;
        }
        $bindings[] = $limit;

        $rows = $this->db->select(
            'SELECT ' . self::COLUMNS . ' FROM users'
            . ($where === [] ? '' : ' WHERE ' . implode(' AND ', $where))
            . ' ORDER BY id DESC LIMIT ?',
            $bindings,
        );

        return array_map(User::fromRow(...), $rows);
    }

    public function count(): int
    {
        return (int) $this->db->scalar('SELECT COUNT(*) FROM users');
    }

    private function now(): string
    {
        return $this->clock->now()->format('Y-m-d H:i:s');
    }
}
