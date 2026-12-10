<?php

declare(strict_types=1);

namespace App\Modules\System\Database;

use App\Core\Cache\Cache;
use App\Core\Config;
use App\Core\Database\Connection;
use App\Core\Support\Clock;
use App\Modules\Booking\Application\BookingService;
use App\Modules\Booking\Application\ReserveRoom;
use App\Modules\Booking\Domain\PaymentMethod;
use App\Modules\Booking\Domain\Stay;
use App\Modules\Booking\Contracts\BookingDetails;
use App\Modules\Billing\Application\InvoiceService;
use App\Modules\Hotel\Application\ExtrasService;
use App\Modules\Promotion\Application\LoyaltyService;
use App\Modules\Promotion\Application\PromoCodeAdmin;
use App\Modules\Review\Application\ReviewService;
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
        private readonly ExtrasService $extras,
        private readonly PromoCodeAdmin $promoCodes,
        private readonly LoyaltyService $loyalty,
        private readonly InvoiceService $invoices,
        private readonly ReviewService $reviews,
        private readonly BookingDetails $bookingDetails,
        private readonly Cache $cache,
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

        return $this->seed($admin->id, $hash) . "\nLogin with any of: admin@ / owner@ / manager@ / reception@ / guest@nuzul.test — password: " . self::PASSWORD;
    }

    /**
     * Demo catalog for a public showcase: the same hotels, destinations, stays and reviews, but every
     * demo account gets a random password nobody knows, so the only way in is the admin created here.
     */
    public function runForShowcase(): string
    {
        if ((int) $this->db->scalar("SELECT COUNT(*) FROM users WHERE role <> 'platform_admin'") > 0) {
            throw new RuntimeException('The demo catalog can only be loaded into an empty site.');
        }

        $adminId = (int) $this->db->scalar("SELECT MIN(id) FROM users WHERE role = 'platform_admin'");
        if ($adminId === 0) {
            throw new RuntimeException('Create the platform admin before loading the demo catalog.');
        }

        $summary = $this->seed($adminId, $this->hasher->hash(bin2hex(random_bytes(24))));
        // Demo guests have made-up addresses: drop their queued booking emails instead of sending them.
        $this->db->execute("DELETE FROM jobs WHERE queue = 'mail'");

        return $summary;
    }

    /**
     * Live demo: the full catalog plus one account per role. Nobody knows their passwords;
     * visitors enter them with the one-click buttons on the login page (DEMO_MODE=true).
     */
    public function runForDemo(): string
    {
        if ((int) $this->db->scalar('SELECT COUNT(*) FROM users') > 0) {
            throw new RuntimeException('The demo can only be loaded into an empty database.');
        }

        $hash = $this->hasher->hash(bin2hex(random_bytes(24)));
        $admin = $this->users->create('Platform Admin', 'admin@nuzul.test', '+966500000001', $hash, User::ROLE_PLATFORM_ADMIN);
        $summary = $this->seed($admin->id, $hash);
        $this->db->execute("DELETE FROM jobs WHERE queue = 'mail'");

        return $summary;
    }

    private function seed(int $adminId, string $hash): string
    {
        $owner = $this->users->create('Khalid Al-Harbi', 'owner@nuzul.test', '+966500000002', $hash);
        $manager = $this->users->create('Sara Al-Qahtani', 'manager@nuzul.test', '+966500000003', $hash);
        $reception = $this->users->create('Omar Front Desk', 'reception@nuzul.test', '+966500000004', $hash);
        $guest = $this->users->create('Mohammed Guest', 'guest@nuzul.test', '+966500000005', $hash);

        $amenityIds = [];
        foreach ($this->roomTypes->allAmenities() as $amenity) {
            $amenityIds[$amenity['code']] = $amenity['id'];
        }

        $this->seedDestinations();

        $roomTypeIds = [];
        $hotelIds = [];
        $extrasService = $this->extras;
        foreach (DemoCatalog::hotels() as $index => $entry) {
            $hotel = $this->hotels->create($owner->id, $entry['hotel']);
            $hotelIds[$index] = $hotel->id;
            if ($entry['live']) {
                $this->administration->changeStatus($hotel->id, HotelStatus::Active, $adminId);
            }
            if ($index === 0) {
                $this->staff->add($hotel->id, $manager->id, StaffRole::Manager);
                $this->staff->add($hotel->id, $reception->id, StaffRole::Receptionist);
            }

            $floor = 1;
            foreach ($entry['rooms'] as $type) {
                $id = $this->inventory->saveRoomType($hotel->id, null, [
                    'name' => $type['name'],
                    'name_ar' => $type['nameAr'],
                    'description' => $type['description'],
                    'max_guests' => $type['guests'],
                    'beds' => $type['beds'],
                    'size_sqm' => $type['size'],
                    'view' => $type['view'],
                    'base_price' => $type['price'] * 100,
                    'image' => DemoCatalog::photo($type['photo']),
                ], array_map(static fn (string $code) => $amenityIds[$code], $type['amenities']), $owner->id);
                $roomType = $this->roomTypes->find($hotel->id, $id);
                $start = $floor * 100 + 1;
                $this->inventory->addRooms($hotel->id, $roomType, $start . '-' . ($start + $type['count'] - 1), $floor, $owner->id);
                $roomTypeIds[$index][] = $id;
                $floor++;
            }
            foreach ($entry['extras'] as [$name, $pricing, $priceSar]) {
                $extrasService->create($hotel->id, $name, null, $priceSar * 100, $pricing);
            }
        }

        // Promo codes: one for the whole platform, one for the flagship hotel.
        $this->promoCodes->create(null, ['code' => 'WELCOME10', 'description' => 'Welcome offer: 10% off your first stay', 'discount_type' => 'percent', 'discount_value' => '10',
            'max_discount' => '300', 'min_nights' => 1, 'starts_on' => null, 'ends_on' => null, 'max_uses' => null, 'max_uses_per_user' => 1], $adminId);
        $this->promoCodes->create($hotelIds[0], ['code' => 'NAJD-WEEKEND', 'description' => 'SAR 150 off weekend stays of two nights or more', 'discount_type' => 'fixed', 'discount_value' => '150',
            'max_discount' => null, 'min_nights' => 2, 'starts_on' => null, 'ends_on' => null, 'max_uses' => 200, 'max_uses_per_user' => 2], $owner->id);
        $this->promoCodes->create(null, ['code' => 'REDSEA15', 'description' => 'Red Sea season: 15% off three nights or more', 'discount_type' => 'percent', 'discount_value' => '15',
            'max_discount' => '2500', 'min_nights' => 3, 'starts_on' => null, 'ends_on' => null, 'max_uses' => 500, 'max_uses_per_user' => 1], $adminId);

        // Past stays with reviews, invoices and earned points — the history a running platform has.
        $reviewCount = $this->seedHistory($hotelIds, $roomTypeIds, $guest);

        // Upcoming bookings so dashboards, the front desk and "My bookings" are not empty.
        $today = $this->clock->now()->setTime(0, 0);
        $reservations = [
            [0, 0, 0, 2, [], null],
            [0, 1, 7, 3, [0, 1], 'NAJD-WEEKEND'],
            [6, 0, 14, 2, [0], null],
            [17, 0, 21, 3, [0], null],
            [0, 2, 0, 1, [], null],
        ];
        $count = 0;
        foreach ($reservations as [$hotelIndex, $typeIndex, $offset, $nights, $extraIndexes, $promo]) {
            $offered = $this->extras->forHotel($hotelIds[$hotelIndex]);
            $this->bookings->reserve(new ReserveRoom(
                $guest->id,
                $roomTypeIds[$hotelIndex][$typeIndex],
                new Stay($today->modify("+{$offset} days"), $today->modify('+' . ($offset + $nights) . ' days')),
                2,
                $guest->name,
                $guest->email,
                '+966500000005',
                PaymentMethod::PayAtHotel,
                bin2hex(random_bytes(16)),
                null,
                array_values(array_map(static fn (int $i) => $offered[$i]['id'], array_filter($extraIndexes, static fn (int $i) => isset($offered[$i])))),
                $promo,
            ));
            $count++;
        }

        $this->cache->delete('destinations.all');

        return sprintf(
            'Seeded %d destinations, %d hotels, %d bookings and %d reviews.',
            count(DemoCatalog::destinations()),
            count(DemoCatalog::hotels()),
            $count,
            $reviewCount,
        );
    }

    private function seedDestinations(): void
    {
        foreach (DemoCatalog::destinations() as $sort => [$slug, $name, $region, $lat, $lng, $photo, $tagline, $taglineAr, $description, $descriptionAr, $highlights]) {
            $this->db->insert('destinations', [
                'slug' => $slug,
                'name' => $name,
                'region' => $region,
                'latitude' => $lat,
                'longitude' => $lng,
                'image' => DemoCatalog::photo($photo),
                'tagline' => $tagline,
                'tagline_ar' => $taglineAr,
                'description' => $description,
                'description_ar' => $descriptionAr,
                'highlights' => json_encode($highlights, JSON_UNESCAPED_UNICODE),
                'sort' => $sort,
            ]);
        }
    }

    /**
     * Completed stays from the last weeks: each gets checked out through the real services
     * (invoice, points) and most get a review.
     *
     * @param array<int, int> $hotelIds
     * @param array<int, list<int>> $roomTypeIds
     */
    private function seedHistory(array $hotelIds, array $roomTypeIds, User $mainGuest): int
    {
        $hash = $this->hasher->hash(self::PASSWORD);
        $people = ['Noura Al-Shehri', 'Faisal Al-Otaibi', 'Hana Al-Ghamdi', 'Omar Haddad', 'Sarah Mitchell', 'Abdullah Al-Qahtani',
            'Lina Mansour', 'Yousef Al-Harbi', 'Daniel Kim', 'Reem Al-Dosari', 'Khalid Bin Saeed', 'Amira Farouk', 'James Carter', 'Mona Al-Zahrani'];
        $reviewers = [];
        foreach ($people as $i => $name) {
            $reviewers[] = $this->users->create($name, 'guest' . ($i + 1) . '@example.test', '+96655' . str_pad((string) (1000000 + $i * 7919), 7, '0', STR_PAD_LEFT), $hash);
        }
        $reviewers[] = $mainGuest;

        $texts = [
            5 => [['Better than the photos', 'Spotless room, fast check-in and the staff remembered our names by the second day. Breakfast had real Saudi dishes, not just a generic buffet.'],
                  ['إقامة ممتازة', 'الغرفة نظيفة جدًا والاستقبال سريع، والموظفون متعاونون. الإفطار فيه أطباق سعودية حقيقية. سأعود بالتأكيد.'],
                  ['Worth every riyal', 'Quiet at night, great water pressure, and they arranged a late check-out without any fuss. The location saved us a lot of taxi time.'],
                  ['يستاهل كل ريال', 'هدوء تام في الليل، وسمحوا لنا بتأخير المغادرة بدون أي تعقيد. الموقع وفّر علينا مشاوير كثيرة.'],
                  ['ضيافة سعودية أصيلة', 'استقبلونا بالقهوة والتمر، والجناح واسع ومناسب للعائلة. الأطفال استمتعوا بالمسبح كثيرًا.']],
            4 => [['Very good, small details to fix', 'Comfortable bed and a great view. The Wi-Fi dropped a couple of times in the evening, but the front desk moved us to another floor when we asked.'],
                  ['تجربة جيدة', 'الموقع ممتاز والغرفة مريحة. وقت الانتظار عند تسجيل الدخول كان طويلًا قليلًا، لكن الخدمة بعد ذلك كانت رائعة.'],
                  ['Good value for the area', 'Clean and well run. Parking was easy and the room was bigger than expected for the price.'],
                  ['سعر مناسب للمنطقة', 'الفندق نظيف ومرتب، والمواقف متوفرة، والغرفة أكبر مما توقعت مقابل السعر.']],
            3 => [['Fine for a short stay', 'Room was clean and the location is convenient, but the soundproofing is weak and the breakfast choice is limited.'],
                  ['مقبول', 'الموقع جيد والسعر مناسب، لكن الغرفة صغيرة والتكييف كان مزعجًا في الليل.']],
            2 => [['توقعت أفضل', 'تسجيل الدخول أخذ وقتًا طويلًا والغرفة فيها رائحة دخان. الموظفون كانوا مهذبين ونقلونا لغرفة أفضل.'],
                  ['Expected more', 'Check-in took 40 minutes and the room smelled of smoke. Staff were polite and offered a different room, which was better.']],
        ];

        $today = $this->clock->now()->setTime(0, 0);
        $reviewCount = 0;
        $n = 0;
        foreach (DemoCatalog::hotels() as $index => $entry) {
            if (!$entry['live']) {
                continue;
            }
            $stars = (int) $entry['hotel']['star_rating'];
            $stays = $stars >= 5 ? 4 : 3;
            for ($i = 0; $i < $stays; $i++) {
                $n++;
                $person = $reviewers[$n % count($reviewers)];
                $typeId = $roomTypeIds[$index][$i % count($roomTypeIds[$index])];
                $checkOut = $today->modify('-' . (3 + ($n * 5) % 70) . ' days');
                $checkIn = $checkOut->modify('-' . (1 + $n % 3) . ' days');
                $bookingId = $this->pastStay($hotelIds[$index], $typeId, $person, $checkIn, $checkOut);

                $this->loyalty->earnForStay($person->id, $bookingId, (int) $this->db->scalar('SELECT total_amount FROM bookings WHERE id = ?', [$bookingId]));
                $this->invoices->issueFor($bookingId);

                if ($i < $stays - ($n % 2)) {
                    $rating = max(2, min(5, $stars >= 5 ? 5 - ($n % 3 === 0 ? 1 : 0) : ($stars <= 2 ? 3 - ($n % 2) : 4 - ($n % 4 === 0 ? 1 : 0) + ($n % 5 === 0 ? 1 : 0))));
                    $pool = $texts[$rating];
                    [$title, $body] = $pool[$n % count($pool)];
                    $booking = $this->bookingDetails->find($bookingId);
                    $aspect = static fn (int $shift) => max(1, min(5, $rating + (($n + $shift) % 3 === 0 ? -1 : 0)));
                    $this->reviews->submit($booking, $person->id, [
                        'rating' => $rating, 'cleanliness' => $aspect(1), 'service' => $aspect(2), 'location' => min(5, $rating + 1), 'value' => $aspect(3),
                        'title' => $title, 'body' => $body,
                    ]);
                    $reviewCount++;
                }
            }
        }

        // The flagship hotel answers its guests.
        foreach ($this->db->select('SELECT id FROM reviews WHERE hotel_id = ? ORDER BY id LIMIT 2', [$hotelIds[0]]) as $row) {
            $this->reviews->reply($hotelIds[0], (int) $row['id'], 'Thank you for staying with us — we have shared your comments with the team and hope to welcome you back soon.');
        }

        return $reviewCount;
    }

    private function pastStay(int $hotelId, int $roomTypeId, User $guest, \DateTimeImmutable $checkIn, \DateTimeImmutable $checkOut): int
    {
        $type = $this->db->selectOne('SELECT base_price, (SELECT MIN(id) FROM rooms WHERE room_type_id = ?) AS room_id FROM room_types WHERE id = ?', [$roomTypeId, $roomTypeId]);
        $nights = (int) $checkIn->diff($checkOut)->days;
        $amount = (int) $type['base_price'] * $nights;
        $created = $checkIn->modify('-12 days')->format('Y-m-d 10:15:00');

        return $this->db->insert('bookings', [
            'reference' => \App\Modules\Booking\Domain\BookingReference::generate(),
            'user_id' => $guest->id,
            'hotel_id' => $hotelId,
            'room_type_id' => $roomTypeId,
            'room_id' => (int) $type['room_id'],
            'guest_name' => $guest->name,
            'guest_email' => $guest->email,
            'guest_phone' => (string) $guest->phone,
            'guests' => 2,
            'check_in' => $checkIn->format('Y-m-d'),
            'check_out' => $checkOut->format('Y-m-d'),
            'nights' => $nights,
            'nightly_rate' => (int) $type['base_price'],
            'room_amount' => $amount,
            'total_amount' => $amount,
            'currency' => 'SAR',
            'status' => 'checked_out',
            'payment_method' => 'pay_at_hotel',
            'payment_status' => 'paid',
            'idempotency_key' => bin2hex(random_bytes(16)),
            'created_at' => $created,
            'updated_at' => $checkOut->format('Y-m-d 11:40:00'),
        ]);
    }
}
