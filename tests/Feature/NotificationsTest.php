<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Booking\Application\BookingService;
use App\Modules\Booking\Domain\BookingStatus;
use App\Modules\Hotel\Domain\StaffRole;
use Tests\Support\AppTestCase;

final class NotificationsTest extends AppTestCase
{
    public function testBookingNotifiesTheGuestAndTheHotelTeam(): void
    {
        $owner = $this->factory->user('owner@example.test');
        $hotel = $this->factory->hotel($owner);
        $desk = $this->factory->user('desk@example.test');
        $this->factory->staff($hotel, $desk, StaffRole::Receptionist);
        $guest = $this->factory->user('guest@example.test');

        $booking = $this->factory->reserve($guest, $this->factory->roomType($hotel), '2026-03-20', '2026-03-22');

        self::assertSame(['booking.confirmed'], $this->types($guest->id));
        self::assertSame(['hotel.active', 'booking.new'], $this->types($owner->id), 'the owner also heard that the hotel went live');
        self::assertSame(['booking.new'], $this->types($desk->id));
        $center = $this->app->container()->get(\App\Modules\Notification\Application\NotificationCenter::class);
        self::assertSame('New booking ' . $booking->reference, $center->latest($owner->id, 1)[0]['title']);
        self::assertStringContainsString('20 Mar – 22 Mar 2026', $center->latest($owner->id, 1)[0]['body']);

        // Stored once, rendered in each reader's language.
        $translator = $this->app->container()->get(\App\Core\I18n\Translator::class);
        $arabic = $translator->inLocale('ar', fn () => $center->latest($owner->id, 1)[0]);
        self::assertSame('حجز جديد ' . $booking->reference, $arabic['title']);
        self::assertStringContainsString('20 مارس – 22 مارس 2026', $arabic['body']);
    }

    public function testTheActorIsNotNotifiedAboutTheirOwnAction(): void
    {
        $owner = $this->factory->user('owner@example.test');
        $hotel = $this->factory->hotel($owner);
        $guest = $this->factory->user();
        $booking = $this->factory->reserve($guest, $this->factory->roomType($hotel), '2026-03-20', '2026-03-22');
        $this->db->execute('DELETE FROM notifications');

        $this->app->container()->get(BookingService::class)->transitionByStaff($hotel->id, $booking->id, BookingStatus::Cancelled, $owner->id);

        self::assertSame([], $this->types($owner->id));
        self::assertSame(['booking.cancelled'], $this->types($guest->id));
    }

    public function testBellFeedOpenAndReadAll(): void
    {
        $guest = $this->factory->user('guest@example.test');
        $this->factory->reserve($guest, $this->factory->roomType($this->factory->hotel()), '2026-03-20', '2026-03-22');
        $this->factory->reserve($guest, $this->factory->roomType($this->factory->hotel()), '2026-03-24', '2026-03-25');
        $this->actingAs('guest@example.test');

        $feed = json_decode($this->get('/notifications/feed')->body(), true);
        self::assertSame(2, $feed['unread']);
        self::assertCount(2, $feed['items']);

        $open = $this->get('/notifications/' . $feed['items'][0]['id'] . '/open');
        $this->assertRedirectContains('/bookings/NZ', $open);
        self::assertSame(1, json_decode($this->get('/notifications/feed')->body(), true)['unread']);

        $this->post('/notifications/read-all');
        self::assertSame(0, json_decode($this->get('/notifications/feed')->body(), true)['unread']);
        self::assertSame(200, $this->get('/notifications')->status());
    }

    public function testUsersCannotReadOrMarkOtherPeoplesNotifications(): void
    {
        $victim = $this->factory->user('victim@example.test');
        $this->factory->reserve($victim, $this->factory->roomType($this->factory->hotel()), '2026-03-20', '2026-03-22');
        $id = (int) $this->db->scalar('SELECT id FROM notifications WHERE user_id = ?', [$victim->id]);
        $this->factory->user('nosy@example.test');
        $this->actingAs('nosy@example.test');

        $feed = json_decode($this->get('/notifications/feed')->body(), true);
        $this->get("/notifications/{$id}/open");

        self::assertSame(0, $feed['unread']);
        self::assertNull($this->db->scalar('SELECT read_at FROM notifications WHERE id = ?', [$id]));
    }

    public function testHotelApprovalNotifiesTheOwner(): void
    {
        $owner = $this->factory->user('owner@example.test');
        $this->factory->hotel($owner); // created pending, then activated by the factory (actor: system)

        self::assertContains('hotel.active', $this->types($owner->id));
    }

    /** @return list<string> */
    private function types(int $userId): array
    {
        return array_column($this->db->select('SELECT type FROM notifications WHERE user_id = ? ORDER BY id', [$userId]), 'type');
    }
}
