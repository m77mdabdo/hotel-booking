<?php

declare(strict_types=1);

namespace App\Modules\Promotion\Listeners;

use App\Core\Events\Listener;
use App\Modules\Booking\Contracts\BookingDetails;
use App\Modules\Booking\Events\BookingStatusChanged;
use App\Modules\Notification\Contracts\Notifier;
use App\Modules\Promotion\Application\LoyaltyService;
use App\Modules\Promotion\Contracts\Promotions;

/**
 * Keeps promo codes and points in step with the booking:
 * a cancelled or expired booking gives back its code use and its points; a completed stay earns points.
 * Every step is idempotent, so a repeated event changes nothing.
 */
final class SettleRewards implements Listener
{
    public function __construct(
        private readonly Promotions $promotions,
        private readonly LoyaltyService $loyalty,
        private readonly BookingDetails $bookings,
        private readonly Notifier $notifier,
    ) {
    }

    public function handle(object $event): void
    {
        if (!$event instanceof BookingStatusChanged) {
            return;
        }

        if (in_array($event->to, ['cancelled', 'expired'], true)) {
            $this->promotions->release($event->bookingId);
            $this->loyalty->refundForBooking($event->bookingId);

            return;
        }

        if ($event->to === 'checked_out') {
            $booking = $this->bookings->find($event->bookingId);
            if ($booking === null) {
                return;
            }
            $points = $this->loyalty->earnForStay($booking->userId, $booking->id, $booking->totalAmount);
            if ($points > 0) {
                $this->notifier->notify($booking->userId, 'loyalty.earned', 'You earned :points points',
                    'Thanks for staying at :hotel. Use your points on your next booking.', null,
                    ['points' => number_format($points), 'hotel' => $booking->hotelName]);
            }
        }
    }
}
