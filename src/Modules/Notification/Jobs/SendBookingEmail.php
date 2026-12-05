<?php

declare(strict_types=1);

namespace App\Modules\Notification\Jobs;

use App\Core\Container;
use App\Core\Queue\Job;
use App\Core\View\View;
use App\Modules\Booking\Contracts\BookingDetails;
use App\Modules\Notification\Application\Mailer;

/** Serializable job: only scalars are stored; the booking is re-read when the job runs. */
final class SendBookingEmail implements Job
{
    public const CONFIRMED = 'confirmed';
    public const CANCELLED = 'cancelled';

    public function __construct(public readonly int $bookingId, public readonly string $type)
    {
    }

    public function handle(Container $container): void
    {
        $booking = $container->get(BookingDetails::class)->find($this->bookingId);
        if ($booking === null) {
            return;
        }

        $subject = match ($this->type) {
            self::CONFIRMED => 'Booking confirmed · ' . $booking->hotelName . ' · ' . $booking->reference,
            self::CANCELLED => 'Booking cancelled · ' . $booking->reference,
            default => 'Your booking ' . $booking->reference,
        };

        $html = $container->get(View::class)->render('emails/booking-' . $this->type, ['booking' => $booking]);
        $container->get(Mailer::class)->send($booking->guestEmail, $subject, $html);
    }
}
