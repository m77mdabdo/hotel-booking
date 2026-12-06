<?php

declare(strict_types=1);

namespace App\Modules\Review\Listeners;

use App\Core\Events\Listener;
use App\Core\Http\UrlGenerator;
use App\Modules\Booking\Contracts\BookingDetails;
use App\Modules\Booking\Events\BookingStatusChanged;
use App\Modules\Notification\Contracts\Notifier;

/** After check-out the guest gets a link to review the stay. */
final class AskForReview implements Listener
{
    public function __construct(
        private readonly BookingDetails $bookings,
        private readonly Notifier $notifier,
        private readonly UrlGenerator $url,
    ) {
    }

    public function handle(object $event): void
    {
        if (!$event instanceof BookingStatusChanged || $event->to !== 'checked_out') {
            return;
        }
        $booking = $this->bookings->find($event->bookingId);
        if ($booking !== null) {
            $this->notifier->notify($booking->userId, 'review.request', 'How was :hotel?',
                'Rate your stay in under a minute — your review helps other guests.',
                $this->url->route('reviews.create', ['reference' => $booking->reference]), ['hotel' => $booking->hotelName]);
        }
    }
}
