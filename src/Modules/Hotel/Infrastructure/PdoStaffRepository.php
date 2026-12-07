<?php

declare(strict_types=1);

namespace App\Modules\Hotel\Infrastructure;

use App\Core\Database\Connection;
use App\Core\Support\Clock;
use App\Modules\Hotel\Domain\StaffRole;

final class PdoStaffRepository
{
    public function __construct(private readonly Connection $db, private readonly Clock $clock)
    {
    }

    public function roleFor(int $userId, int $hotelId): ?StaffRole
    {
        $role = $this->db->scalar('SELECT role FROM hotel_staff WHERE hotel_id = ? AND user_id = ?', [$hotelId, $userId]);

        return $role === null ? null : StaffRole::from((string) $role);
    }

    public function add(int $hotelId, int $userId, StaffRole $role): void
    {
        $this->db->execute(
            'INSERT INTO hotel_staff (hotel_id, user_id, role, created_at) VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE role = VALUES(role)',
            [$hotelId, $userId, $role->value, $this->clock->now()->format('Y-m-d H:i:s')],
        );
    }

    public function remove(int $hotelId, int $userId): void
    {
        $this->db->execute("DELETE FROM hotel_staff WHERE hotel_id = ? AND user_id = ? AND role <> 'owner'", [$hotelId, $userId]);
    }

    /** @return list<array{user_id: int, name: string, email: string, role: StaffRole}> */
    public function members(int $hotelId): array
    {
        $rows = $this->db->select(
            "SELECT u.id AS user_id, u.name, u.email, s.role FROM hotel_staff s JOIN users u ON u.id = s.user_id
             WHERE s.hotel_id = ? ORDER BY FIELD(s.role, 'owner', 'manager', 'receptionist'), u.name",
            [$hotelId],
        );

        return array_map(static fn (array $r) => [
            'user_id' => (int) $r['user_id'],
            'name' => (string) $r['name'],
            'email' => (string) $r['email'],
            'role' => StaffRole::from((string) $r['role']),
        ], $rows);
    }
}
