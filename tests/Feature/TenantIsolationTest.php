<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Hotel\Domain\StaffRole;
use App\Modules\Identity\Domain\User;
use Tests\Support\AppTestCase;

/** A hotel is a tenant: nobody may see or change another hotel's data. */
final class TenantIsolationTest extends AppTestCase
{
    public function testManagerOfOneHotelGets404OnAnotherHotel(): void
    {
        $mine = $this->factory->hotel();
        $theirs = $this->factory->hotel();
        $booking = $this->factory->reserve($this->factory->user(), $this->factory->roomType($theirs), '2026-03-20', '2026-03-21');
        $manager = $this->factory->user('manager@example.test');
        $this->factory->staff($mine, $manager, StaffRole::Manager);
        $this->actingAs('manager@example.test');

        self::assertSame(200, $this->get("/manage/hotels/{$mine->id}")->status());
        self::assertSame(404, $this->get("/manage/hotels/{$theirs->id}")->status());
        self::assertSame(404, $this->get("/manage/hotels/{$theirs->id}/bookings/{$booking->id}")->status());
        self::assertSame(404, $this->post("/manage/hotels/{$theirs->id}/bookings/{$booking->id}/status", ['status' => 'cancelled'])->status());
        self::assertSame('confirmed', $this->db->scalar('SELECT status FROM bookings WHERE id = ?', [$booking->id]));
    }

    public function testBookingIdFromAnotherHotelCannotBeReachedThroughYourHotelUrl(): void
    {
        $mine = $this->factory->hotel();
        $theirs = $this->factory->hotel();
        $booking = $this->factory->reserve($this->factory->user(), $this->factory->roomType($theirs), '2026-03-20', '2026-03-21');
        $this->actingAsOwner($mine);

        self::assertSame(404, $this->get("/manage/hotels/{$mine->id}/bookings/{$booking->id}")->status());
    }

    public function testReceptionistCanOperateBookingsButNotEditInventoryOrStaff(): void
    {
        $hotel = $this->factory->hotel();
        $type = $this->factory->roomType($hotel);
        $booking = $this->factory->reserve($this->factory->user(), $type, '2026-03-10', '2026-03-12');
        $receptionist = $this->factory->user('desk@example.test');
        $this->factory->staff($hotel, $receptionist, StaffRole::Receptionist);
        $this->actingAs('desk@example.test');

        self::assertSame(200, $this->get("/manage/hotels/{$hotel->id}/front-desk")->status());
        self::assertSame(403, $this->get("/manage/hotels/{$hotel->id}/room-types/new")->status());
        self::assertSame(403, $this->get("/manage/hotels/{$hotel->id}/staff")->status());
        self::assertSame(403, $this->post("/manage/hotels/{$hotel->id}/room-types/{$type->id}/toggle")->status());

        $this->post("/manage/hotels/{$hotel->id}/bookings/{$booking->id}/status", ['status' => 'checked_in']);
        self::assertSame('checked_in', $this->db->scalar('SELECT status FROM bookings WHERE id = ?', [$booking->id]));
    }

    public function testOnlyPlatformAdminsReachTheAdminArea(): void
    {
        $this->factory->user('guest@example.test');
        $this->factory->user('root@example.test', User::ROLE_PLATFORM_ADMIN);

        $this->actingAs('guest@example.test');
        self::assertSame(403, $this->get('/admin')->status());

        $this->post('/logout');
        $this->actingAs('root@example.test');
        self::assertSame(200, $this->get('/admin')->status());
    }

    public function testAdminApprovalMakesAPendingHotelPublic(): void
    {
        $hotel = $this->factory->hotel(active: false);
        $this->factory->roomType($hotel);
        self::assertSame(404, $this->get('/hotels/' . $hotel->slug)->status());

        $this->factory->user('root@example.test', User::ROLE_PLATFORM_ADMIN);
        $this->actingAs('root@example.test');
        $this->post("/admin/hotels/{$hotel->id}/status", ['_method' => 'PUT', 'status' => 'active']);
        $this->post('/logout');

        self::assertSame(200, $this->get('/hotels/' . $hotel->slug)->status());
    }

    private function actingAsOwner(\App\Modules\Hotel\Domain\Hotel $hotel): void
    {
        $email = (string) $this->db->scalar('SELECT email FROM users WHERE id = ?', [$hotel->ownerId]);
        $this->actingAs($email);
    }
}
