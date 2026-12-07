<?php

declare(strict_types=1);

namespace App\Modules\Audit\Listeners;

use App\Core\Events\Listener;
use App\Modules\Audit\Application\AuditLog;
use App\Modules\Booking\Events\BookingCreated;
use App\Modules\Booking\Events\BookingStatusChanged;
use App\Modules\Hotel\Events\HotelInventoryChanged;
use App\Modules\Hotel\Events\HotelStatusChanged;

final class RecordAuditTrail implements Listener
{
    public function __construct(private readonly AuditLog $audit)
    {
    }

    public function handle(object $event): void
    {
        match (true) {
            $event instanceof BookingCreated => $this->audit->record($event->actorId, $event->hotelId, 'booking.created', 'booking', $event->bookingId),
            $event instanceof BookingStatusChanged => $this->audit->record(
                $event->actorId,
                $event->hotelId,
                'booking.' . $event->to,
                'booking',
                $event->bookingId,
                ['from' => $event->from],
            ),
            $event instanceof HotelInventoryChanged => $this->audit->record($event->actorId, $event->hotelId, $event->action, $event->subjectType, $event->subjectId, $event->meta),
            $event instanceof HotelStatusChanged => $this->audit->record($event->actorId, $event->hotelId, 'hotel.' . $event->to, 'hotel', $event->hotelId, ['from' => $event->from]),
            default => null,
        };
    }
}
