<?php

declare(strict_types=1);

namespace App\Modules\Hotel\Application;

use App\Modules\Hotel\Contracts\HotelAccess;
use App\Modules\Hotel\Domain\StaffRole;
use App\Modules\Hotel\Infrastructure\PdoStaffRepository;
use App\Modules\Identity\Contracts\UserDirectory;

final class HotelAccessService implements HotelAccess
{
    /** @var array<string, StaffRole|null> per-request memo */
    private array $memo = [];

    public function __construct(private readonly PdoStaffRepository $staff, private readonly UserDirectory $users)
    {
    }

    public function roleFor(int $userId, int $hotelId): ?StaffRole
    {
        $key = $userId . ':' . $hotelId;
        if (!array_key_exists($key, $this->memo)) {
            $role = $this->staff->roleFor($userId, $hotelId);
            if ($role === null && $this->users->findById($userId)?->isPlatformAdmin() === true) {
                $role = StaffRole::Owner;
            }
            $this->memo[$key] = $role;
        }

        return $this->memo[$key];
    }
}
