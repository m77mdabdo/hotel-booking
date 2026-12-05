<?php

declare(strict_types=1);

namespace App\Modules\System\Database;

use App\Core\Config;
use App\Core\Database\Connection;
use App\Core\Support\Clock;
use App\Modules\Booking\Application\BookingService;
use App\Modules\Booking\Application\ReserveRoom;
use App\Modules\Booking\Domain\PaymentMethod;
use App\Modules\Booking\Domain\Stay;
use App\Modules\Hotel\Application\HotelManagement;
use App\Modules\Hotel\Application\InventoryManagement;
use App\Modules\Hotel\Contracts\HotelAdministration;
use App\Modules\Hotel\Domain\HotelStatus;
use App\Modules\Hotel\Domain\StaffRole;
use App\Modules\Hotel\Infrastructure\PdoRoomTypeRepository;
use App\Modules\Hotel\Infrastructure\PdoStaffRepository;
use App\Modules\Identity\Application\PasswordHasher;
use App\Modules\Identity\Application\UserRepository;
use App\Modules\Identity\Domain\User;
use RuntimeException;

/**
 * Fills a fresh local database with realistic demo data, going through the real application
 * services (so the demo data obeys the same rules as production data).
 */
final class DemoSeeder
{
    public const PASSWORD = 'Password123';

    public function __construct(
        private readonly Connection $db,
        private readonly Config $config,
        private readonly UserRepository $users,
        private readonly PasswordHasher $hasher,
        private readonly HotelManagement $hotels,
        private readonly HotelAdministration $administration,
        private readonly InventoryManagement $inventory,
        private readonly PdoRoomTypeRepository $roomTypes,
        private readonly PdoStaffRepository $staff,
        private readonly BookingService $bookings,
        private readonly Clock $clock,
    ) {
    }

    public function run(): string
    {
        if ($this->config->get('app.env') === 'production') {
            throw new RuntimeException('Refusing to seed demo data in production.');
        }
        if ((int) $this->db->scalar('SELECT COUNT(*) FROM users') > 0) {
            return 'Database already has users — run `php bin/console migrate:fresh` first for a clean demo.';
        }

        $hash = $this->hasher->hash(self::PASSWORD);
        $admin = $this->users->create('Platform Admin', 'admin@nuzul.test', '+966500000001', $hash, User::ROLE_PLATFORM_ADMIN);
        $owner = $this->users->create('Khalid Al-Harbi', 'owner@nuzul.test', '+966500000002', $hash);
        $manager = $this->users->create('Sara Al-Qahtani', 'manager@nuzul.test', '+966500000003', $hash);
        $reception = $this->users->create('Omar Front Desk', 'reception@nuzul.test', '+966500000004', $hash);
        $guest = $this->users->create('Mohammed Guest', 'guest@nuzul.test', '+966500000005', $hash);

        $amenityIds = [];
        foreach ($this->roomTypes->allAmenities() as $amenity) {
            $amenityIds[$amenity['code']] = $amenity['id'];
        }

        $roomTypeIds = [];
        foreach ($this->catalog() as $index => $hotelData) {
            $hotel = $this->hotels->create($owner->id, $hotelData['hotel']);
            if ($hotelData['live']) {
                $this->administration->changeStatus($hotel->id, HotelStatus::Active, $admin->id);
            }
            if ($index === 0) {
                $this->staff->add($hotel->id, $manager->id, StaffRole::Manager);
                $this->staff->add($hotel->id, $reception->id, StaffRole::Receptionist);
            }

            $floor = 1;
            foreach ($hotelData['rooms'] as $type) {
                $id = $this->inventory->saveRoomType($hotel->id, null, $type['data'], array_map(
                    static fn (string $code) => $amenityIds[$code],
                    $type['amenities'],
                ), $owner->id);
                $roomType = $this->roomTypes->find($hotel->id, $id);
                $start = $floor * 100 + 1;
                $this->inventory->addRooms($hotel->id, $roomType, $start . '-' . ($start + $type['count'] - 1), $floor, $owner->id);
                $roomTypeIds[$index][] = $id;
                $floor++;
            }
        }

        // A few bookings so dashboards and "My bookings" are not empty.
        $today = $this->clock->now()->setTime(0, 0);
        $reservations = [
            [0, 0, 0, 2, PaymentMethod::PayAtHotel],
            [0, 1, 7, 3, PaymentMethod::PayAtHotel],
            [1, 0, 14, 2, PaymentMethod::PayAtHotel],
            [2, 2, 21, 4, PaymentMethod::PayAtHotel],
            [0, 2, 0, 1, PaymentMethod::PayAtHotel],
        ];
        $count = 0;
        foreach ($reservations as [$hotelIndex, $typeIndex, $offset, $nights, $method]) {
            $this->bookings->reserve(new ReserveRoom(
                $guest->id,
                $roomTypeIds[$hotelIndex][$typeIndex],
                new Stay($today->modify("+{$offset} days"), $today->modify('+' . ($offset + $nights) . ' days')),
                2,
                $guest->name,
                $guest->email,
                '+966500000005',
                $method,
                bin2hex(random_bytes(16)),
            ));
            $count++;
        }

        return sprintf(
            "Seeded 5 users, %d hotels and %d bookings.\nLogin with any of: admin@ / owner@ / manager@ / reception@ / guest@nuzul.test — password: %s",
            count($this->catalog()),
            $count,
            self::PASSWORD,
        );
    }

    /** @return list<array{live: bool, hotel: array<string, mixed>, rooms: list<array{data: array<string, mixed>, amenities: list<string>, count: int}>}> */
    private function catalog(): array
    {
        $hotel = static fn (string $name, string $city, string $address, int $stars, string $image, string $description) => [
            'name' => $name,
            'city' => $city,
            'country' => 'Saudi Arabia',
            'address' => $address,
            'description' => $description,
            'star_rating' => $stars,
            'cover_image' => 'assets/img/demo/' . $image,
            'phone' => '+966110000000',
            'email' => 'stay@' . strtolower((string) preg_replace('/[^a-z]/i', '', $name)) . '.test',
            'check_in_time' => '15:00',
            'check_out_time' => '12:00',
            'free_cancellation_hours' => 24,
        ];
        $room = static fn (string $name, int $guests, string $beds, int $size, string $view, int $priceSar, string $image, array $amenities, int $count, string $description) => [
            'data' => [
                'name' => $name,
                'description' => $description,
                'max_guests' => $guests,
                'beds' => $beds,
                'size_sqm' => $size,
                'view' => $view,
                'base_price' => $priceSar * 100,
                'image' => 'assets/img/demo/' . $image,
            ],
            'amenities' => $amenities,
            'count' => $count,
        ];

        return [
            [
                'live' => true,
                'hotel' => $hotel('Najd Courtyard Hotel', 'Riyadh', 'King Fahd Road, Al Olaya, Riyadh', 5, 'image_2.jpg',
                    'A calm courtyard hotel in the heart of Al Olaya, minutes from Kingdom Centre. Mud-brick inspired architecture, a shaded pool garden and a business floor designed for long working stays.'),
                'rooms' => [
                    $room('Classic King', 2, '1 king bed', 32, 'Courtyard', 650, 'room-1.jpg', ['wifi', 'ac', 'tv', 'workspace'], 8, 'Quiet room overlooking the courtyard with a king bed, rain shower and a proper work desk.'),
                    $room('Deluxe Twin', 3, '2 queen beds', 40, 'City', 820, 'room-2.jpg', ['wifi', 'ac', 'tv', 'minibar', 'breakfast'], 6, 'Spacious twin room with city views, breakfast for two included and space for an extra guest.'),
                    $room('Najdi Family Suite', 5, '1 king + 2 single beds', 75, 'Pool', 1600, 'room-3.jpg', ['wifi', 'ac', 'tv', 'kitchen', 'pool', 'breakfast'], 3, 'Two-bedroom suite with a majlis-style living room and kitchenette, ideal for families.'),
                ],
            ],
            [
                'live' => true,
                'hotel' => $hotel('Olaya Skyline Suites', 'Riyadh', 'Tahlia Street, Al Olaya, Riyadh', 4, 'image_3.jpg',
                    'Modern apartment-style suites on Tahlia Street with skyline views, a rooftop gym and 24/7 concierge. Built for business travellers and longer stays.'),
                'rooms' => [
                    $room('Studio Suite', 2, '1 queen bed', 38, 'Skyline', 540, 'room-4.jpg', ['wifi', 'ac', 'kitchen', 'workspace', 'gym'], 10, 'Open-plan studio with kitchenette and floor-to-ceiling windows.'),
                    $room('One-Bedroom Suite', 3, '1 king bed + sofa bed', 58, 'Skyline', 790, 'room-5.jpg', ['wifi', 'ac', 'kitchen', 'tv', 'gym'], 6, 'Separate bedroom and lounge, full kitchen and washer — a home in the city.'),
                ],
            ],
            [
                'live' => true,
                'hotel' => $hotel('Corniche Pearl Resort', 'Jeddah', 'North Corniche Road, Jeddah', 5, 'image_4.jpg',
                    'Beachfront resort on the Red Sea Corniche with a private beach, three pools and sunset dining. Ten minutes from the waterfront promenade.'),
                'rooms' => [
                    $room('Garden Room', 2, '1 king bed', 34, 'Garden', 720, 'room-6.jpg', ['wifi', 'ac', 'pool', 'breakfast'], 12, 'Ground-floor room opening onto the tropical garden.'),
                    $room('Sea View Deluxe', 3, '1 king bed + daybed', 44, 'Red Sea', 1150, 'room-1.jpg', ['wifi', 'ac', 'pool', 'breakfast', 'minibar', 'spa'], 8, 'Balcony room facing the Red Sea, with spa access included.'),
                    $room('Beach Villa', 6, '2 king beds + 2 singles', 120, 'Beach', 2400, 'services-1.jpg', ['wifi', 'ac', 'pool', 'breakfast', 'kitchen', 'spa'], 2, 'Private villa steps from the sand with its own plunge pool.'),
                ],
            ],
            [
                'live' => true,
                'hotel' => $hotel('Al Balad Heritage Inn', 'Jeddah', 'Al Balad Historic District, Jeddah', 3, 'image_5.jpg',
                    'Boutique inn in a restored coral-stone house in UNESCO-listed Al Balad. Wooden rawasheen balconies, rooftop breakfast and walking distance to the souqs.'),
                'rooms' => [
                    $room('Heritage Double', 2, '1 double bed', 24, 'Old town', 390, 'room-2.jpg', ['wifi', 'ac', 'breakfast'], 7, 'Cosy room with original coral-stone walls and a carved wooden window.'),
                    $room('Rawashin Suite', 4, '1 king + sofa bed', 48, 'Old town', 680, 'room-3.jpg', ['wifi', 'ac', 'breakfast', 'view'], 3, 'Suite with a traditional rawashin balcony over the lanes of Al Balad.'),
                ],
            ],
            [
                'live' => true,
                'hotel' => $hotel('AlUla Sandstone Retreat', 'AlUla', 'Ashar Valley, AlUla', 5, 'services-2.jpg',
                    'Desert retreat among the sandstone cliffs of Ashar Valley. Stargazing deck, guided Hegra tours and a spa carved into the rock.'),
                'rooms' => [
                    $room('Canyon Tent', 2, '1 king bed', 45, 'Canyon', 1350, 'room-4.jpg', ['wifi', 'ac', 'breakfast', 'spa'], 8, 'Luxury tented suite with a private terrace facing the cliffs.'),
                    $room('Oasis Pool Villa', 4, '2 king beds', 95, 'Oasis', 2200, 'room-5.jpg', ['wifi', 'ac', 'breakfast', 'pool', 'spa'], 4, 'Villa with private pool in the palm oasis.'),
                ],
            ],
            [
                'live' => true,
                'hotel' => $hotel('Asir Highlands Lodge', 'Abha', 'Al Souda Road, Abha', 4, 'image_2.jpg',
                    'Mountain lodge 2,800 m above sea level with cool summer air, terrace fireplaces and views over the Asir highlands.'),
                'rooms' => [
                    $room('Mountain View Room', 2, '1 queen bed', 30, 'Mountains', 480, 'room-6.jpg', ['wifi', 'tv', 'breakfast', 'parking'], 9, 'Warm wood interiors and a balcony over the valley.'),
                    $room('Family Chalet', 5, '1 king + 3 single beds', 70, 'Mountains', 950, 'room-1.jpg', ['wifi', 'tv', 'breakfast', 'parking', 'kitchen'], 4, 'Two-level chalet with fireplace — perfect for summer family trips.'),
                ],
            ],
            [
                'live' => false,
                'hotel' => $hotel('Khobar Bay Hotel', 'Al Khobar', 'Prince Turki Street, Al Khobar', 4, 'image_3.jpg',
                    'New waterfront hotel on the Khobar Corniche, opening soon. Awaiting platform approval — use the admin account to approve it.'),
                'rooms' => [
                    $room('Bay King', 2, '1 king bed', 33, 'Gulf', 560, 'room-2.jpg', ['wifi', 'ac', 'tv'], 6, 'Contemporary room with views across the Arabian Gulf.'),
                ],
            ],
        ];
    }
}
