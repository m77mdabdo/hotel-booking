<?php

declare(strict_types=1);

namespace App\Modules\Integration\Listeners;

use App\Core\Events\Listener;
use App\Modules\Booking\Contracts\BookingDetails;
use App\Modules\Booking\Events\BookingCreated;
use App\Modules\Booking\Events\BookingStatusChanged;
use App\Modules\Integration\Application\WebhookEndpoints;

/** Publishes booking lifecycle events to the hotel's subscribed endpoints. */
final class DispatchBookingWebhooks implements Listener
{
    public function __construct(private readonly WebhookEndpoints $endpoints, private readonly BookingDetails $bookings)
    {
    }

    public function handle(object $event): void
    {
        $type = match (true) {
            $event instanceof BookingCreated => 'booking.created',
            $event instanceof BookingStatusChanged && in_array($event->to, ['confirmed', 'cancelled', 'checked_in', 'checked_out'], true) => 'booking.' . $event->to,
            default => null,
        };
        if ($type === null) {
            return;
        }

        $b = $this->bookings->find($event->bookingId);
        if ($b === null) {
            return;
        }

        $this->endpoints->dispatch($b->hotelId, $type, [
            'reference' => $b->reference,
            'status' => $b->status->value,
            'hotel_id' => $b->hotelId,
            'room_type' => $b->roomTypeName,
            'room_number' => $b->roomNumber,
            'check_in' => $b->stay->checkInString(),
            'check_out' => $b->stay->checkOutString(),
            'nights' => $b->stay->nights(),
            'guests' => $b->guests,
            'guest' => ['name' => $b->guestName, 'email' => $b->guestEmail, 'phone' => $b->guestPhone],
            'total' => ['amount' => $b->totalAmount, 'currency' => $b->currency],
            'payment' => ['method' => $b->paymentMethod->value, 'status' => $b->paymentStatus],
        ]);
    }
}
