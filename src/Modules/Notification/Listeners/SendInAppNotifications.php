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
            "{$b->hotelName} · {$this->dates($b)} · reference {$b->reference}", $this->guestUrl($b));

        $this->notifyStaff($b, $event->actorId, 'booking.new', 'New booking ' . $b->reference,
            "{$b->guestName} · {$b->roomTypeName} · {$this->dates($b)} · " . money($b->totalAmount, $b->currency));
    }

    private function bookingCancelled(BookingCancelled $event): void
    {
        $b = $this->bookings->find($event->bookingId);
        if ($b === null) {
            return;
        }

        if ($event->actorId !== $b->userId) {
            $this->notifier->notify($b->userId, 'booking.cancelled', 'Your booking was cancelled',
                "{$b->hotelName} cancelled booking {$b->reference} ({$this->dates($b)}).", $this->guestUrl($b));
        }
        $this->notifyStaff($b, $event->actorId, 'booking.cancelled', 'Booking ' . $b->reference . ' cancelled',
            "{$b->guestName} · {$this->dates($b)} — the room is free again.");
    }

    private function bookingExpired(BookingExpired $event): void
    {
        $b = $this->bookings->find($event->bookingId);
        if ($b !== null) {
            $this->notifier->notify($b->userId, 'booking.expired', 'Payment time ran out',
                "The room at {$b->hotelName} was released because the payment was not completed.", $this->guestUrl($b));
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
            ? ['Welcome to ' . $b->hotelName, 'You are checked in to room ' . $b->roomNumber . '. Enjoy your stay.']
            : ['Thanks for staying with us', 'You checked out of ' . $b->hotelName . '. We hope to see you again.'];
        $this->notifier->notify($b->userId, 'booking.' . $event->to, $title, $body, $this->guestUrl($b));
    }

    private function hotelStatus(HotelStatusChanged $event): void
    {
        $ownerId = $this->hotels->ownerId($event->hotelId);
        $name = $this->hotels->name($event->hotelId) ?? 'Your hotel';
        if ($ownerId === null || $ownerId === $event->actorId) {
            return;
        }

        [$title, $body] = match ($event->to) {
            'active' => ["{$name} is live", 'Guests can now find and book your hotel.'],
            'suspended' => ["{$name} was suspended", 'Your hotel is hidden from guests. Contact the platform team.'],
            default => ["{$name} is awaiting review", 'The platform team will review your hotel shortly.'],
        };
        $this->notifier->notify($ownerId, 'hotel.' . $event->to, $title, $body, $this->url->route('manage.hotels.show', ['hotel' => $event->hotelId]));
    }

    private function staffAdded(HotelInventoryChanged $event): void
    {
        if ($event->action !== 'staff.added') {
            return;
        }
        $name = $this->hotels->name($event->hotelId) ?? 'a hotel';
        $role = (string) ($event->meta['role'] ?? 'team member');
        $this->notifier->notify($event->subjectId, 'staff.added', "You joined {$name}",
            "You were added as {$role}. Open the hotel from Manage hotels.", $this->url->route('manage.hotels.show', ['hotel' => $event->hotelId]));
    }

    private function notifyStaff(Booking $b, ?int $actorId, string $type, string $title, string $body): void
    {
        $recipients = array_values(array_filter(
            $this->hotels->staffUserIds($b->hotelId),
            static fn (int $id) => $id !== $actorId,
        ));
        $this->notifier->notifyMany($recipients, $type, $title, $body,
            $this->url->route('manage.bookings.show', ['hotel' => $b->hotelId, 'booking' => $b->id]));
    }

    private function guestUrl(Booking $b): string
    {
        return $this->url->route('bookings.show', ['reference' => $b->reference]);
    }

    private function dates(Booking $b): string
    {
        return $b->stay->checkIn->format('j M') . ' – ' . $b->stay->checkOut->format('j M Y');
    }
}
