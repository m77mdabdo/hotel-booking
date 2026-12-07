<?php

declare(strict_types=1);

namespace App\Modules\Hotel\Application;

use App\Core\Events\EventDispatcher;
use App\Core\Validation\ValidationException;
use App\Modules\Hotel\Domain\StaffRole;
use App\Modules\Hotel\Events\HotelInventoryChanged;
use App\Modules\Hotel\Infrastructure\PdoStaffRepository;
use App\Modules\Identity\Contracts\UserDirectory;

final class StaffManagement
{
    public function __construct(
        private readonly PdoStaffRepository $staff,
        private readonly UserDirectory $users,
        private readonly EventDispatcher $events,
    ) {
    }

    public function add(int $hotelId, string $email, StaffRole $role, int $actorId): void
    {
        if ($role === StaffRole::Owner) {
            throw ValidationException::withMessage('role', 'A hotel has exactly one owner.');
        }

        $user = $this->users->findByEmail($email);
        if ($user === null) {
            throw ValidationException::withMessage('email', 'No user with this email. Ask them to create an account first.', ['email' => $email]);
        }
        if ($this->staff->roleFor($user->id, $hotelId) === StaffRole::Owner) {
            throw ValidationException::withMessage('email', 'This user is the owner of the hotel.');
        }

        $this->staff->add($hotelId, $user->id, $role);
        $this->events->dispatch(new HotelInventoryChanged($hotelId, 'staff.added', 'user', $user->id, $actorId, ['role' => $role->value]));
    }

    public function remove(int $hotelId, int $userId, int $actorId): void
    {
        $this->staff->remove($hotelId, $userId);
        $this->events->dispatch(new HotelInventoryChanged($hotelId, 'staff.removed', 'user', $userId, $actorId));
    }
}
