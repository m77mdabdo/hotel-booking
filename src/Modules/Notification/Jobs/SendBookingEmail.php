<?php

declare(strict_types=1);

namespace App\Modules\Notification\Jobs;

use App\Core\Container;
use App\Core\I18n\Translator;
use App\Core\Queue\Job;
use App\Core\View\View;
use App\Modules\Booking\Contracts\BookingDetails;
use App\Modules\Identity\Contracts\UserDirectory;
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

        // Written in the guest's language (saved on their account), whatever language the sender uses.
        $locale = $container->get(UserDirectory::class)->findById($booking->userId)?->locale ?? 'en';

        [$subject, $html] = $container->get(Translator::class)->inLocale($locale, fn () => [
            match ($this->type) {
                self::CONFIRMED => __('Booking confirmed · :hotel · :ref', ['hotel' => $booking->hotelName, 'ref' => $booking->reference]),
                self::CANCELLED => __('Booking cancelled · :ref', ['ref' => $booking->reference]),
                default => __('Your booking :ref', ['ref' => $booking->reference]),
            },
            $container->get(View::class)->render('emails/booking-' . $this->type, ['booking' => $booking]),
        ]);

        $container->get(Mailer::class)->send($booking->guestEmail, $subject, $html);
    }
}
