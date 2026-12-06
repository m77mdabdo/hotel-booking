<?php

declare(strict_types=1);

namespace App\Modules\Notification\Listeners;

use App\Core\Events\Listener;
use App\Core\Http\UrlGenerator;
use App\Modules\Booking\Contracts\BookingDetails;
use App\Modules\Booking\Domain\Booking;
use App\Modules\Booking\Events\BookingCancelled;
use App\Modules\Booking\Events\BookingConfirmed;
use App\Modules\Booking\Events\BookingExpired;
use App\Modules\Booking\Events\BookingStatusChanged;
use App\Modules\Hotel\Contracts\HotelDirectory;
use App\Modules\Hotel\Events\HotelInventoryChanged;
use App\Modules\Hotel\Events\HotelStatusChanged;
use App\Modules\Notification\Contracts\Notifier;

/**
 * Turns domain events into bell notifications for the right people:
 * the guest for their own bookings, the hotel team for bookings at their hotel.
 * The person who performed an action is not notified about it.
 */
final class SendInAppNotifications implements Listener
{
    public function __construct(
        private readonly Notifier $notifier,
        private readonly BookingDetails $bookings,
        private readonly HotelDirectory $hotels,
        private readonly UrlGenerator $url,
    ) {
    }

    public function handle(object $event): void
    {
        match (true) {
            $event instanceof BookingConfirmed => $this->bookingConfirmed($event),
            $event instanceof BookingCancelled => $this->bookingCancelled($event),
            $event instanceof BookingExpired => $this->bookingExpired($event),
            $event instanceof BookingStatusChanged => $this->stayUpdate($event),
            $event instanceof HotelStatusChanged => $this->hotelStatus($event),
            $event instanceof HotelInventoryChanged => $this->staffAdded($event),
            default => null,
        };
    }

    private function bookingConfirmed(BookingConfirmed $event): void
    {
        $b = $this->bookings->find($event->bookingId);
        if ($b === null) {
            return;
        }

        $this->notifier->notify($b->userId, 'booking.confirmed', 'Booking confirmed',
            ':hotel · :from – :to · reference :ref', $this->guestUrl($b), $this->params($b));

        $this->notifyStaff($b, $event->actorId, 'booking.new', 'New booking :ref',
            ':guest · :room · :from – :to · :total', $this->params($b));
    }

    private function bookingCancelled(BookingCancelled $event): void
    {
        $b = $this->bookings->find($event->bookingId);
        if ($b === null) {
            return;
        }

        if ($event->actorId !== $b->userId) {
            $this->notifier->notify($b->userId, 'booking.cancelled', 'Your booking was cancelled',
                ':hotel cancelled booking :ref (:from – :to).', $this->guestUrl($b), $this->params($b));
        }
        $this->notifyStaff($b, $event->actorId, 'booking.cancelled', 'Booking :ref cancelled',
            ':guest · :from – :to — the room is free again.', $this->params($b));
    }

    private function bookingExpired(BookingExpired $event): void
    {
        $b = $this->bookings->find($event->bookingId);
        if ($b !== null) {
            $this->notifier->notify($b->userId, 'booking.expired', 'Payment time ran out',
                'The room at :hotel was released because the payment was not completed.', $this->guestUrl($b), $this->params($b));
        }
    }

    private function stayUpdate(BookingStatusChanged $event): void
    {
        if (!in_array($event->to, ['checked_in', 'checked_out'], true)) {
            return;
        }
        $b = $this->bookings->find($event->bookingId);
        if ($b === null) {
            return;
        }

        [$title, $body] = $event->to === 'checked_in'
            ? ['Welcome to :hotel', 'You are checked in to room :number. Enjoy your stay.']
            : ['Thanks for staying with us', 'You checked out of :hotel. We hope to see you again.'];
        $this->notifier->notify($b->userId, 'booking.' . $event->to, $title, $body, $this->guestUrl($b),
            $this->params($b) + ['number' => (string) $b->roomNumber]);
    }

    private function hotelStatus(HotelStatusChanged $event): void
    {
        $ownerId = $this->hotels->ownerId($event->hotelId);
        $name = $this->hotels->name($event->hotelId) ?? '';
        if ($ownerId === null || $ownerId === $event->actorId) {
            return;
        }

        [$title, $body] = match ($event->to) {
            'active' => [':hotel is live', 'Guests can now find and book your hotel.'],
            'suspended' => [':hotel was suspended', 'Your hotel is hidden from guests. Contact the platform team.'],
            default => [':hotel is awaiting review', 'The platform team will review your hotel shortly.'],
        };
        $this->notifier->notify($ownerId, 'hotel.' . $event->to, $title, $body,
            $this->url->route('manage.hotels.show', ['hotel' => $event->hotelId]), ['hotel' => $name]);
    }

    private function staffAdded(HotelInventoryChanged $event): void
    {
        if ($event->action !== 'staff.added') {
            return;
        }
        $name = $this->hotels->name($event->hotelId) ?? '';
        $role = ucfirst((string) ($event->meta['role'] ?? 'team member'));
        $this->notifier->notify($event->subjectId, 'staff.added', 'You joined :hotel',
            'You were added as :role. Open the hotel from Manage hotels.',
            $this->url->route('manage.hotels.show', ['hotel' => $event->hotelId]), ['hotel' => $name, 'role' => ['t' => $role]]);
    }

    /** @param array<string, mixed> $params */
    private function notifyStaff(Booking $b, ?int $actorId, string $type, string $title, string $body, array $params): void
    {
        $recipients = array_values(array_filter(
            $this->hotels->staffUserIds($b->hotelId),
            static fn (int $id) => $id !== $actorId,
        ));
        $this->notifier->notifyMany($recipients, $type, $title, $body,
            $this->url->route('manage.bookings.show', ['hotel' => $b->hotelId, 'booking' => $b->id]), $params);
    }

    private function guestUrl(Booking $b): string
    {
        return $this->url->route('bookings.show', ['reference' => $b->reference]);
    }

    /** Placeholder values for booking notifications; dates and money render in each reader's language. */
    private function params(Booking $b): array
    {
        return [
            'hotel' => $b->hotelName,
            'ref' => $b->reference,
            'guest' => $b->guestName,
            'room' => $b->roomTypeName,
            'from' => ['date' => $b->stay->checkInString(), 'format' => 'j M'],
            'to' => ['date' => $b->stay->checkOutString(), 'format' => 'j M Y'],
            'total' => ['money' => $b->totalAmount, 'currency' => $b->currency],
        ];
    }
}
