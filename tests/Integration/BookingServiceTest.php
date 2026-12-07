<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Modules\Booking\Application\BookingService;
use App\Modules\Booking\Domain\BookingRuleViolation;
use App\Modules\Booking\Domain\BookingStatus;
use App\Modules\Booking\Domain\IllegalTransition;
use App\Modules\Booking\Domain\NoAvailability;
use App\Modules\Booking\Domain\PaymentMethod;
use Tests\Support\AppTestCase;

final class BookingServiceTest extends AppTestCase
{
    public function testPayAtHotelBookingIsConfirmedAndLocksEveryNight(): void
    {
        $guest = $this->factory->user();
        $type = $this->factory->roomType($this->factory->hotel(), rooms: 1, priceSar: 650);

        $booking = $this->factory->reserve($guest, $type, '2026-03-20', '2026-03-23');

        self::assertSame(BookingStatus::Confirmed, $booking->status);
        self::assertSame(195000, $booking->totalAmount);
        self::assertSame(3, (int) $this->db->scalar('SELECT COUNT(*) FROM room_nights WHERE booking_id = ?', [$booking->id]));
    }

    public function testSameRoomCannotBeSoldTwiceForOverlappingNights(): void
    {
        $type = $this->factory->roomType($this->factory->hotel(), rooms: 1);
        $this->factory->reserve($this->factory->user(), $type, '2026-03-20', '2026-03-23');

        $this->expectException(NoAvailability::class);
        $this->factory->reserve($this->factory->user(), $type, '2026-03-22', '2026-03-24');
    }

    public function testBackToBackStaysShareTheRoom(): void
    {
        $type = $this->factory->roomType($this->factory->hotel(), rooms: 1);
        $first = $this->factory->reserve($this->factory->user(), $type, '2026-03-20', '2026-03-23');
        $second = $this->factory->reserve($this->factory->user(), $type, '2026-03-23', '2026-03-25');

        self::assertSame($first->roomId, $second->roomId);
    }

    public function testSecondGuestGetsTheNextFreeRoomOfTheType(): void
    {
        $type = $this->factory->roomType($this->factory->hotel(), rooms: 2);
        $a = $this->factory->reserve($this->factory->user(), $type, '2026-03-20', '2026-03-22');
        $b = $this->factory->reserve($this->factory->user(), $type, '2026-03-20', '2026-03-22');

        self::assertNotSame($a->roomId, $b->roomId);
    }

    public function testSameIdempotencyKeyReturnsTheExistingBooking(): void
    {
        $guest = $this->factory->user();
        $type = $this->factory->roomType($this->factory->hotel(), rooms: 3);

        $first = $this->factory->reserve($guest, $type, '2026-03-20', '2026-03-22', PaymentMethod::PayAtHotel, str_repeat('a', 32));
        $again = $this->factory->reserve($guest, $type, '2026-03-20', '2026-03-22', PaymentMethod::PayAtHotel, str_repeat('a', 32));

        self::assertSame($first->id, $again->id);
        self::assertSame(1, (int) $this->db->scalar('SELECT COUNT(*) FROM bookings'));
    }

    public function testBusinessRulesAreEnforced(): void
    {
        $type = $this->factory->roomType($this->factory->hotel(), rooms: 1, maxGuests: 2);
        $guest = $this->factory->user();

        foreach ([['2026-03-09', '2026-03-11'], ['2026-03-20', '2026-05-01'], ['2027-06-01', '2027-06-02']] as [$in, $out]) {
            try {
                $this->factory->reserve($guest, $type, $in, $out);
                self::fail("{$in} → {$out} should be rejected");
            } catch (BookingRuleViolation) {
                self::addToAssertionCount(1);
            }
        }
    }

    public function testInactiveHotelsCannotBeBooked(): void
    {
        $type = $this->factory->roomType($this->factory->hotel(active: false), rooms: 1);

        $this->expectException(BookingRuleViolation::class);
        $this->factory->reserve($this->factory->user(), $type, '2026-03-20', '2026-03-21');
    }

    public function testRoomsInMaintenanceAreNeverAssigned(): void
    {
        $hotel = $this->factory->hotel();
        $type = $this->factory->roomType($hotel, rooms: 1);
        $this->db->execute("UPDATE rooms SET status = 'maintenance' WHERE room_type_id = ?", [$type->id]);

        $this->expectException(NoAvailability::class);
        $this->factory->reserve($this->factory->user(), $type, '2026-03-20', '2026-03-21');
    }

    public function testGuestCancellationFreesTheNightsAndQueuesAnEmail(): void
    {
        $guest = $this->factory->user();
        $type = $this->factory->roomType($this->factory->hotel(), rooms: 1);
        $booking = $this->factory->reserve($guest, $type, '2026-03-20', '2026-03-22');

        $cancelled = $this->app->container()->get(BookingService::class)->cancelByGuest($booking->reference, $guest->id);

        self::assertSame(BookingStatus::Cancelled, $cancelled->status);
        self::assertSame(0, (int) $this->db->scalar('SELECT COUNT(*) FROM room_nights'));
        self::assertSame(2, (int) $this->db->scalar("SELECT COUNT(*) FROM jobs WHERE queue = 'mail'")); // confirmed + cancelled
        $this->factory->reserve($this->factory->user(), $type, '2026-03-20', '2026-03-22'); // room is sellable again
    }

    public function testGuestCannotCancelAfterTheFreeWindow(): void
    {
        $guest = $this->factory->user();
        $type = $this->factory->roomType($this->factory->hotel(), rooms: 1);
        $booking = $this->factory->reserve($guest, $type, '2026-03-11', '2026-03-12'); // 24h window closes 10 Mar 15:00

        $this->clock->travel('+6 hours'); // 16:00 on 10 March
        $this->expectException(BookingRuleViolation::class);
        $this->app->container()->get(BookingService::class)->cancelByGuest($booking->reference, $guest->id);
    }

    public function testAnotherGuestCannotCancelYourBooking(): void
    {
        $type = $this->factory->roomType($this->factory->hotel(), rooms: 1);
        $booking = $this->factory->reserve($this->factory->user(), $type, '2026-03-20', '2026-03-22');

        $this->expectException(BookingRuleViolation::class);
        $this->app->container()->get(BookingService::class)->cancelByGuest($booking->reference, $this->factory->user()->id);
    }

    public function testExpiredOnlineHoldsAreReleased(): void
    {
        $type = $this->factory->roomType($this->factory->hotel(), rooms: 1);
        $booking = $this->factory->reserve($this->factory->user(), $type, '2026-03-20', '2026-03-22', PaymentMethod::Online);
        self::assertSame(BookingStatus::Pending, $booking->status);

        $service = $this->app->container()->get(BookingService::class);
        self::assertSame(0, $service->expireHolds(), 'hold is still valid');

        $this->clock->travel('+16 minutes');
        self::assertSame(1, $service->expireHolds());
        self::assertSame('expired', $this->db->scalar('SELECT status FROM bookings WHERE id = ?', [$booking->id]));
        self::assertSame(0, (int) $this->db->scalar('SELECT COUNT(*) FROM room_nights'));
    }

    public function testFrontDeskLifecycleAndEarlyCheckoutReleasesRemainingNights(): void
    {
        $hotel = $this->factory->hotel();
        $type = $this->factory->roomType($hotel, rooms: 1);
        $booking = $this->factory->reserve($this->factory->user(), $type, '2026-03-10', '2026-03-14');
        $service = $this->app->container()->get(BookingService::class);

        $service->transitionByStaff($hotel->id, $booking->id, BookingStatus::CheckedIn, $hotel->ownerId);
        $this->clock->travel('+1 day'); // leaves on the 11th instead of the 14th
        $done = $service->transitionByStaff($hotel->id, $booking->id, BookingStatus::CheckedOut, $hotel->ownerId);

        self::assertSame(BookingStatus::CheckedOut, $done->status);
        self::assertSame(['2026-03-10'], array_column($this->db->select('SELECT night FROM room_nights ORDER BY night'), 'night'));
    }

    public function testStaffCannotSkipLifecycleSteps(): void
    {
        $hotel = $this->factory->hotel();
        $booking = $this->factory->reserve($this->factory->user(), $this->factory->roomType($hotel), '2026-03-10', '2026-03-12');
        $service = $this->app->container()->get(BookingService::class);

        $this->expectException(IllegalTransition::class);
        $service->transitionByStaff($hotel->id, $booking->id, BookingStatus::CheckedOut, $hotel->ownerId);
    }

    public function testStaffOfAnotherHotelCannotTouchTheBooking(): void
    {
        $hotel = $this->factory->hotel();
        $other = $this->factory->hotel();
        $booking = $this->factory->reserve($this->factory->user(), $this->factory->roomType($hotel), '2026-03-10', '2026-03-12');

        $this->expectException(BookingRuleViolation::class);
        $this->app->container()->get(BookingService::class)->transitionByStaff($other->id, $booking->id, BookingStatus::Cancelled, $other->ownerId);
    }

    public function testPaymentAfterExpiryRelocksTheRoomWhenStillFree(): void
    {
        $type = $this->factory->roomType($this->factory->hotel(), rooms: 1);
        $booking = $this->factory->reserve($this->factory->user(), $type, '2026-03-20', '2026-03-22', PaymentMethod::Online);
        $service = $this->app->container()->get(BookingService::class);
        $this->clock->travel('+20 minutes');
        $service->expireHolds();

        $confirmed = $service->confirmPayment($booking->id);

        self::assertSame(BookingStatus::Confirmed, $confirmed->status);
        self::assertSame('paid', $confirmed->paymentStatus);
        self::assertSame(2, (int) $this->db->scalar('SELECT COUNT(*) FROM room_nights'));
    }

    public function testPaymentAfterExpiryFailsWhenTheRoomWasResold(): void
    {
        $type = $this->factory->roomType($this->factory->hotel(), rooms: 1);
        $booking = $this->factory->reserve($this->factory->user(), $type, '2026-03-20', '2026-03-22', PaymentMethod::Online);
        $service = $this->app->container()->get(BookingService::class);
        $this->clock->travel('+20 minutes');
        $service->expireHolds();
        $this->factory->reserve($this->factory->user(), $type, '2026-03-21', '2026-03-23');

        $this->expectException(BookingRuleViolation::class);
        $service->confirmPayment($booking->id);
    }
}
