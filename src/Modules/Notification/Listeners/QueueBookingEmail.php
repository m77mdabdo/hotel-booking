<?php

declare(strict_types=1);

namespace App\Modules\Notification\Listeners;

use App\Core\Events\Listener;
use App\Core\Queue\Queue;
use App\Modules\Booking\Events\BookingCancelled;
use App\Modules\Booking\Events\BookingConfirmed;
use App\Modules\Notification\Jobs\SendBookingEmail;

/** Emails never block the booking request: they are queued and sent by the worker. */
final class QueueBookingEmail implements Listener
{
    public function __construct(private readonly Queue $queue)
    {
    }

    public function handle(object $event): void
    {
        $type = match (true) {
            $event instanceof BookingConfirmed => SendBookingEmail::CONFIRMED,
            $event instanceof BookingCancelled => SendBookingEmail::CANCELLED,
            default => null,
        };

        if ($type !== null) {
            $this->queue->push(new SendBookingEmail($event->bookingId, $type), 'mail');
        }
    }
}
