<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\Support\AppTestCase;

/** Smoke-tests every back-office page renders for an owner, plus the main write actions. */
final class BackOfficeTest extends AppTestCase
{
    public function testOwnerCanCreateAHotelAndBuildItsInventory(): void
    {
        $this->factory->user('owner@example.test');
        $this->actingAs('owner@example.test');

        $created = $this->post('/manage/hotels', [
            'name' => 'Red Sea Dunes',
            'city' => 'Yanbu',
            'country' => 'Saudi Arabia',
            'address' => 'Corniche Road, Yanbu',
            'description' => 'A quiet beach hotel next to the coral reefs of Yanbu, with a dive centre.',
            'star_rating' => 4,
            'check_in_time' => '14:00',
            'check_out_time' => '12:00',
            'free_cancellation_hours' => 48,
        ]);
        $this->assertRedirectContains('/manage/hotels/', $created);
        $hotelId = (int) $this->db->scalar('SELECT id FROM hotels');
        self::assertSame('pending', $this->db->scalar('SELECT status FROM hotels'));

        $this->post("/manage/hotels/{$hotelId}/room-types", [
            'name' => 'Reef King',
            'description' => 'King room with a balcony over the reef.',
            'max_guests' => 2,
            'beds' => '1 king bed',
            'price' => '725.50',
            'amenities' => ['1', '2'],
        ]);
        $roomType = $this->db->selectOne('SELECT id, base_price FROM room_types');
        self::assertSame(72550, (int) $roomType['base_price']);
        self::assertSame(2, (int) $this->db->scalar('SELECT COUNT(*) FROM room_type_amenity'));

        $this->post("/manage/hotels/{$hotelId}/rooms", ['room_type_id' => $roomType['id'], 'numbers' => '101-105', 'floor' => 1]);
        self::assertSame(5, (int) $this->db->scalar('SELECT COUNT(*) FROM rooms'));

        foreach (['', '/edit', '/front-desk', '/bookings', '/room-types', '/room-types/new', '/rooms', '/staff', '/activity', "/room-types/{$roomType['id']}/edit"] as $page) {
            self::assertSame(200, $this->get("/manage/hotels/{$hotelId}{$page}")->status(), "page {$page}");
        }
        self::assertSame(200, $this->get('/hotels/red-sea-dunes-yanbu')->status(), 'owner can preview the pending hotel');
    }

    public function testInvalidRoomTypePriceIsRejected(): void
    {
        $hotel = $this->factory->hotel($this->factory->user('owner@example.test'));
        $this->actingAs('owner@example.test');

        $this->post("/manage/hotels/{$hotel->id}/room-types", [
            'name' => 'Bad', 'description' => 'Twenty characters long at least.', 'max_guests' => 2, 'beds' => '1', 'price' => '12.345',
        ]);

        self::assertSame(0, (int) $this->db->scalar('SELECT COUNT(*) FROM room_types'));
    }

    public function testOwnerAddsAndRemovesStaff(): void
    {
        $hotel = $this->factory->hotel($this->factory->user('owner@example.test'));
        $this->factory->user('new.desk@example.test');
        $this->actingAs('owner@example.test');

        $this->post("/manage/hotels/{$hotel->id}/staff", ['email' => 'new.desk@example.test', 'role' => 'receptionist']);
        $userId = (int) $this->db->scalar("SELECT id FROM users WHERE email = 'new.desk@example.test'");
        self::assertSame('receptionist', $this->db->scalar('SELECT role FROM hotel_staff WHERE user_id = ?', [$userId]));

        $this->post("/manage/hotels/{$hotel->id}/staff/{$userId}", ['_method' => 'DELETE']);
        self::assertNull($this->db->scalar('SELECT role FROM hotel_staff WHERE user_id = ?', [$userId]));

        $this->post("/manage/hotels/{$hotel->id}/staff/{$hotel->ownerId}", ['_method' => 'DELETE']);
        self::assertSame('owner', $this->db->scalar('SELECT role FROM hotel_staff WHERE user_id = ?', [$hotel->ownerId]), 'owner cannot be removed');
    }

    public function testPublicPagesRender(): void
    {
        $this->factory->roomType($this->factory->hotel(), rooms: 1);

        foreach (['/', '/hotels', '/login', '/register'] as $uri) {
            self::assertSame(200, $this->get($uri)->status(), $uri);
        }
        self::assertSame(404, $this->get('/hotels/unknown-hotel')->status());
    }
}
