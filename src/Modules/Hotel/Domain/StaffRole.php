<?php

declare(strict_types=1);

namespace App\Modules\Hotel\Domain;

/**
 * Role of a user inside one hotel. Abilities follow the matrix in docs/01-system-design.md §7.
 */
enum StaffRole: string
{
    case Owner = 'owner';
    case Manager = 'manager';
    case Receptionist = 'receptionist';

    public const EDIT_HOTEL = 'edit-hotel';
    public const MANAGE_INVENTORY = 'manage-inventory';
    public const MANAGE_STAFF = 'manage-staff';
    public const OPERATE_BOOKINGS = 'operate-bookings';
    public const VIEW = 'view';

    public function can(string $ability): bool
    {
        return match ($ability) {
            self::VIEW, self::OPERATE_BOOKINGS => true,
            self::EDIT_HOTEL, self::MANAGE_INVENTORY => $this !== self::Receptionist,
            self::MANAGE_STAFF => $this === self::Owner,
            default => false,
        };
    }

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
