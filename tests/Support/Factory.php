<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Core\Application;
use App\Modules\Booking\Application\BookingService;
use App\Modules\Booking\Application\ReserveRoom;
use App\Modules\Booking\Domain\Booking;
use App\Modules\Booking\Domain\PaymentMethod;
use App\Modules\Booking\Domain\Stay;
use App\Modules\Hotel\Application\HotelManagement;
use App\Modules\Hotel\Application\InventoryManagement;
use App\Modules\Hotel\Domain\Hotel;
use App\Modules\Hotel\Domain\HotelStatus;
use App\Modules\Hotel\Domain\RoomType;
use App\Modules\Hotel\Domain\StaffRole;
use App\Modules\Hotel\Infrastructure\PdoRoomTypeRepository;
use App\Modules\Hotel\Infrastructure\PdoStaffRepository;
use App\Modules\Identity\Application\PasswordHasher;
use App\Modules\Identity\Application\UserRepository;
use App\Modules\Identity\Domain\User;

/** Builds test data through the real services. */
final class Factory
{
    public const PASSWORD = 'Secret123';

    private static ?string $hash = null;

    private int $sequence = 0;

    public function __construct(private readonly Application $app)
    {
    }

    public function user(?string $email = null, string $role = User::ROLE_GUEST): User
    {
        $this->sequence++;
        self::$hash ??= (new PasswordHasher())->hash(self::PASSWORD);

        return $this->get(UserRepository::class)->create(
            'Test User ' . $this->sequence,
            $email ?? "user{$this->sequence}@example.test",
            '+966500000000',
            self::$hash,
            $role,
        );
    }

    public function hotel(?User $owner = null, string $city = 'Riyadh', bool $active = true): Hotel
    {
        $owner ??= $this->user();
        $this->sequence++;
        $hotel = $this->get(HotelManagement::class)->create($owner->id, [
            'name' => 'Hotel ' . $this->sequence,
            'city' => $city,
            'country' => 'Saudi Arabia',
            'address' => 'Test street ' . $this->sequence,
            'description' => str_repeat('A pleasant test hotel. ', 3),
            'star_rating' => 4,
            'check_in_time' => '15:00',
            'check_out_time' => '12:00',
            'free_cancellation_hours' => 24,
        ]);

        if ($active) {
            $this->get(HotelManagement::class)->changeStatus($hotel, HotelStatus::Active, null);
        }

        return $active ? $this->refreshHotel($hotel) : $hotel;
    }

    /** Room type with $rooms physical rooms. Price in SAR. */
    public function roomType(Hotel $hotel, int $rooms = 1, int $priceSar = 500, int $maxGuests = 2): RoomType
    {
        $inventory = $this->get(InventoryManagement::class);
        $id = $inventory->saveRoomType($hotel->id, null, [
            'name' => 'Room type ' . (++$this->sequence),
            'description' => 'A comfortable test room type.',
            'max_guests' => $maxGuests,
            'beds' => '1 king bed',
            'size_sqm' => 30,
            'view' => 'City',
            'base_price' => $priceSar * 100,
            'image' => null,
        ], [], $hotel->ownerId);

        $roomType = $this->get(PdoRoomTypeRepository::class)->find($hotel->id, $id);
        if ($rooms > 0) {
            $start = $this->sequence * 100;
            $inventory->addRooms($hotel->id, $roomType, $start . '-' . ($start + $rooms - 1), 1, $hotel->ownerId);
        }

        return $this->get(PdoRoomTypeRepository::class)->find($hotel->id, $id);
    }

    public function staff(Hotel $hotel, User $user, StaffRole $role): void
    {
        $this->get(PdoStaffRepository::class)->add($hotel->id, $user->id, $role);
    }

    public function reserve(User $user, RoomType $roomType, string $checkIn, string $checkOut, PaymentMethod $method = PaymentMethod::PayAtHotel, ?string $key = null): Booking
    {
        return $this->get(BookingService::class)->reserve(new ReserveRoom(
            $user->id,
            $roomType->id,
            Stay::fromStrings($checkIn, $checkOut),
            1,
            $user->name,
            $user->email,
            '+966500000000',
            $method,
            $key ?? bin2hex(random_bytes(16)),
        ));
    }

    private function refreshHotel(Hotel $hotel): Hotel
    {
        return $this->get(\App\Modules\Hotel\Infrastructure\PdoHotelRepository::class)->findById($hotel->id);
    }

    /**
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    private function get(string $class): object
    {
        return $this->app->container()->get($class);
    }
}
