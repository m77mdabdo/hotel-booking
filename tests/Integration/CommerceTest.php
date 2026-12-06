<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Database\Connection;
use App\Modules\Booking\Application\BookingService;
use App\Modules\Booking\Application\ReserveRoom;
use App\Modules\Booking\Domain\Booking;
use App\Modules\Booking\Domain\BookingRuleViolation;
use App\Modules\Booking\Domain\BookingStatus;
use App\Modules\Booking\Domain\NoAvailability;
use App\Modules\Booking\Domain\PaymentMethod;
use App\Modules\Booking\Domain\Stay;
use App\Modules\Hotel\Application\ExtrasService;
use App\Modules\Hotel\Domain\Hotel;
use App\Modules\Hotel\Domain\RoomType;
use App\Modules\Identity\Domain\User;
use App\Modules\Promotion\Application\LoyaltyService;
use App\Modules\Promotion\Application\PromoCodeAdmin;
use Tests\Support\AppTestCase;

/** Add-on services, promo codes, points and company bookings, through the real booking service. */
final class CommerceTest extends AppTestCase
{
    private Hotel $hotel;
    private RoomType $type;
    private User $guest;

    protected function setUp(): void
    {
        parent::setUp();
        $this->hotel = $this->factory->hotel();
        $this->type = $this->factory->roomType($this->hotel, rooms: 3, priceSar: 500, maxGuests: 3);
        $this->guest = $this->factory->user('guest@example.test');
    }

    public function testExtrasArePricedByTheirRuleAndSnapshotOnTheBooking(): void
    {
        $extras = $this->app->container()->get(ExtrasService::class);
        $transfer = $extras->create($this->hotel->id, 'Airport transfer', null, 15000, 'per_stay');
        $breakfast = $extras->create($this->hotel->id, 'Breakfast', null, 6000, 'per_guest_night');

        // 2 nights × SAR 500 + transfer 150 + breakfast 60 × 2 guests × 2 nights
        $booking = $this->book(extras: [$transfer, $breakfast], guests: 2);

        self::assertSame(100000, $booking->roomAmount);
        self::assertSame(15000 + 24000, $booking->extrasAmount);
        self::assertSame(139000, $booking->totalAmount);

        $extras->delete($this->hotel->id, $breakfast);
        $lines = $this->db()->select('SELECT name, quantity, amount FROM booking_extras WHERE booking_id = ? ORDER BY id', [$booking->id]);
        self::assertSame([['name' => 'Airport transfer', 'quantity' => 1, 'amount' => 15000], ['name' => 'Breakfast', 'quantity' => 4, 'amount' => 24000]], array_map(
            static fn (array $l) => ['name' => $l['name'], 'quantity' => (int) $l['quantity'], 'amount' => (int) $l['amount']],
            $lines,
        ), 'the booking keeps its copy after the hotel removes the service');
    }

    public function testExtrasOfAnotherHotelCannotBeAdded(): void
    {
        $other = $this->app->container()->get(ExtrasService::class)->create($this->factory->hotel()->id, 'Spa', null, 20000, 'per_stay');

        $this->expectException(BookingRuleViolation::class);
        $this->book(extras: [$other]);
    }

    public function testPercentCodeIsCappedAndCountsItsUse(): void
    {
        $this->code(['code' => 'winter20', 'discount_type' => 'percent', 'discount_value' => '20', 'max_discount' => '150']);

        $booking = $this->book(promo: ' Winter20 ');

        self::assertSame(15000, $booking->discountAmount, '20% of SAR 1,000 is 200, capped at 150');
        self::assertSame(85000, $booking->totalAmount);
        self::assertSame('WINTER20', $booking->promoCode);
        self::assertSame(1, (int) $this->db()->scalar("SELECT uses FROM promo_codes WHERE code = 'WINTER20'"));
    }

    public function testCodeRulesAreEnforced(): void
    {
        $this->code(['code' => 'LONGSTAY', 'discount_type' => 'fixed', 'discount_value' => '100', 'min_nights' => 3]);
        $this->code(['code' => 'EXPIRED1', 'discount_type' => 'fixed', 'discount_value' => '100', 'ends_on' => '2026-03-01']);
        $this->app->container()->get(PromoCodeAdmin::class)->create($this->factory->hotel()->id, $this->input(['code' => 'OTHERHOTEL', 'discount_type' => 'fixed', 'discount_value' => '100']), 1);

        foreach (['LONGSTAY' => 'at least 3 nights', 'EXPIRED1' => 'expired', 'OTHERHOTEL' => 'not valid for this hotel', 'NOPE' => 'not valid'] as $code => $reason) {
            try {
                $this->book(promo: $code);
                self::fail("{$code} should be rejected");
            } catch (BookingRuleViolation $e) {
                self::assertStringContainsString($reason, $e->getMessage());
                self::assertSame('promo_code', $e->field);
            }
        }
        self::assertSame(0, (int) $this->db()->scalar('SELECT COUNT(*) FROM bookings'), 'a rejected code books nothing');
    }

    public function testTheLastUseOfALimitedCodeCannotBeTakenTwiceAndCancellingGivesItBack(): void
    {
        $this->code(['code' => 'ONLYONE', 'discount_type' => 'fixed', 'discount_value' => '50', 'max_uses' => 1]);
        $first = $this->book(promo: 'ONLYONE');

        try {
            $this->book(promo: 'ONLYONE', user: $this->factory->user());
            self::fail('the code was already used up');
        } catch (BookingRuleViolation $e) {
            self::assertStringContainsString('fully used', $e->getMessage());
        }

        $this->service()->cancelByGuest($first->reference, $this->guest->id);
        self::assertSame(0, (int) $this->db()->scalar("SELECT uses FROM promo_codes WHERE code = 'ONLYONE'"));
        self::assertSame(5000, $this->book(promo: 'ONLYONE', user: $this->factory->user())->discountAmount);
    }

    public function testPointsAreEarnedOnCheckOutAndCanPayUpToHalf(): void
    {
        $loyalty = $this->app->container()->get(LoyaltyService::class);
        $stay = $this->book(checkIn: '2026-03-10', checkOut: '2026-03-12');
        $this->service()->transitionByStaff($this->hotel->id, $stay->id, BookingStatus::CheckedIn, $this->hotel->ownerId);
        $this->service()->transitionByStaff($this->hotel->id, $stay->id, BookingStatus::CheckedOut, $this->hotel->ownerId);
        self::assertSame(1000, $loyalty->balance($this->guest->id), '1 point per SAR 1 of a SAR 1,000 stay');
        self::assertSame(0, $loyalty->earnForStay($this->guest->id, $stay->id, 100000), 'a repeated event earns nothing');

        $paid = $this->book(points: 1000);
        self::assertSame(5000, $paid->pointsAmount, '1,000 points = SAR 50');
        self::assertSame(95000, $paid->totalAmount);
        self::assertSame(0, $loyalty->balance($this->guest->id));

        $this->service()->cancelByGuest($paid->reference, $this->guest->id);
        self::assertSame(1000, $loyalty->balance($this->guest->id), 'cancelling returns the points');
    }

    public function testPointsCannotExceedTheBalanceOrTheCap(): void
    {
        $this->expectException(BookingRuleViolation::class);
        $this->expectExceptionMessage('up to 0 points');
        $this->book(points: 200);
    }

    public function testCompanyBookingReservesAllRoomsUnderOneGroupOrNothing(): void
    {
        $booking = $this->book(rooms: 2, company: ['Acme Trading Co.', '310123456700003']);

        $group = $this->db()->select('SELECT reference, group_reference, company_name, room_id FROM bookings WHERE group_reference = ?', [$booking->groupReference]);
        self::assertCount(2, $group);
        self::assertSame($booking->reference, $booking->groupReference);
        self::assertNotSame($group[0]['room_id'], $group[1]['room_id']);
        self::assertSame('Acme Trading Co.', $group[1]['company_name']);

        // One room is left: a request for two must not leave a half booking behind.
        try {
            $this->book(rooms: 2);
            self::fail('only one room is free');
        } catch (NoAvailability) {
        }
        self::assertSame(2, (int) $this->db()->scalar('SELECT COUNT(*) FROM bookings'));
    }

    public function testSeveralRoomsCannotBePaidOnlineOrWithPoints(): void
    {
        try {
            $this->book(rooms: 2, method: PaymentMethod::Online);
            self::fail('several rooms are paid at the hotel');
        } catch (BookingRuleViolation $e) {
            self::assertSame('payment_method', $e->field);
        }
    }

    /** @param list<int> $extras */
    private function book(array $extras = [], ?string $promo = null, int $points = 0, int $rooms = 1, ?array $company = null, int $guests = 2, ?User $user = null, string $checkIn = '2026-03-20', string $checkOut = '2026-03-22', PaymentMethod $method = PaymentMethod::PayAtHotel): Booking
    {
        $user ??= $this->guest;

        return $this->service()->reserve(new ReserveRoom(
            $user->id, $this->type->id, Stay::fromStrings($checkIn, $checkOut), $guests, $user->name, $user->email,
            '+966500000000', $method, bin2hex(random_bytes(16)), null,
            $extras, $promo, $points, $company[0] ?? null, $company[1] ?? null, $rooms,
        ));
    }

    /** @param array<string, mixed> $values */
    private function code(array $values): void
    {
        $this->app->container()->get(PromoCodeAdmin::class)->create($this->hotel->id, $this->input($values), $this->hotel->ownerId);
    }

    /** @param array<string, mixed> $values */
    private function input(array $values): array
    {
        return $values + ['description' => null, 'max_discount' => null, 'min_nights' => 1, 'starts_on' => null, 'ends_on' => null, 'max_uses' => null, 'max_uses_per_user' => null];
    }

    private function service(): BookingService
    {
        return $this->app->container()->get(BookingService::class);
    }

    private function db(): Connection
    {
        return $this->app->container()->get(Connection::class);
    }
}
