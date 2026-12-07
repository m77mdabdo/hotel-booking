<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application;

use App\Core\Config;
use App\Core\Database\Connection;
use App\Core\Events\EventDispatcher;
use App\Core\Support\Clock;
use App\Modules\Booking\Domain\Booking;
use App\Modules\Booking\Domain\BookingReference;
use App\Modules\Booking\Domain\BookingRuleViolation;
use App\Modules\Booking\Domain\BookingStatus;
use App\Modules\Booking\Domain\IllegalTransition;
use App\Modules\Booking\Domain\NoAvailability;
use App\Modules\Booking\Domain\PaymentMethod;
use App\Modules\Booking\Events\BookingCancelled;
use App\Modules\Booking\Events\BookingConfirmed;
use App\Modules\Booking\Events\BookingCreated;
use App\Modules\Booking\Events\BookingExpired;
use App\Modules\Booking\Events\BookingStatusChanged;
use App\Modules\Booking\Infrastructure\PdoBookingRepository;
use App\Modules\Hotel\Contracts\HotelCatalog;
use App\Modules\Promotion\Contracts\LoyaltyWallet;
use App\Modules\Promotion\Contracts\PromoRejected;
use App\Modules\Promotion\Contracts\Promotions;
use PDOException;

/**
 * Write side of the booking module. Correctness under concurrency comes from the room_nights
 * primary key (ADR-002); this service turns "duplicate key" into "try the next room".
 */
final class BookingService
{
    private const CANDIDATE_ROOMS = 5;

    public function __construct(
        private readonly Connection $db,
        private readonly PdoBookingRepository $bookings,
        private readonly AvailabilityService $availability,
        private readonly CheckoutPricing $checkout,
        private readonly HotelCatalog $catalog,
        private readonly Promotions $promotions,
        private readonly LoyaltyWallet $wallet,
        private readonly EventDispatcher $events,
        private readonly Clock $clock,
        private readonly Config $config,
    ) {
    }

    /**
     * Books one room, or up to five identical rooms for a company (one group reference).
     * All rooms, the promo code use and the points are written in one transaction:
     * either the whole booking exists or nothing does.
     */
    public function reserve(ReserveRoom $command): Booking
    {
        // A double-click or a retried request returns the booking that already exists.
        $existing = $this->bookings->findByIdempotencyKey($command->userId, $command->idempotencyKey);
        if ($existing !== null) {
            return $existing;
        }

        $roomType = $this->catalog->roomTypeForBooking($command->roomTypeId);
        if ($roomType === null || !$roomType['hotel_active']) {
            throw new BookingRuleViolation('This room type is not available for booking.');
        }
        $this->assertStayAllowed($command, $roomType['max_guests']);
        if ($command->rooms > 1 && $command->paymentMethod === PaymentMethod::Online) {
            throw new BookingRuleViolation(__('Bookings of several rooms are paid at the hotel or by invoice.'), 'payment_method');
        }

        $now = $this->clock->now();
        try {
            $price = $this->checkout->price(
                $roomType, $command->stay, $command->guests, $command->extraIds, $command->promoCode,
                $command->pointsToRedeem, $command->userId, $command->rooms, $now->setTime(0, 0),
            );
        } catch (PromoRejected $e) {
            throw new BookingRuleViolation($e->getMessage(), 'promo_code');
        }

        $isOnline = $command->paymentMethod === PaymentMethod::Online;
        $status = $isOnline ? BookingStatus::Pending : BookingStatus::Confirmed;
        $candidates = $this->availability->freeRoomIds($command->roomTypeId, $command->stay, self::CANDIDATE_ROOMS + $command->rooms);
        if (count($candidates) < $command->rooms) {
            throw new NoAvailability();
        }
        $groupReference = $command->rooms > 1 ? BookingReference::generate() : null;

        try {
            $ids = $this->db->transaction(function () use ($command, $roomType, $price, $now, $isOnline, $status, $candidates, $groupReference): array {
                $ids = [];
                for ($i = 0; $i < $command->rooms; $i++) {
                    $ids[] = $this->insertOneRoom($command, $roomType, $price, $now, $isOnline, $status, $candidates, $groupReference, $i);
                }
                if ($price['promo'] !== null) {
                    $this->promotions->redeem($price['promo']['promo_id'], $ids[0], $command->userId, $price['discount'] * $command->rooms);
                }
                if ($price['points'] > 0) {
                    $this->wallet->spend($command->userId, $price['points'], $ids[0]);
                }

                return $ids;
            });
        } catch (PromoRejected $e) {
            throw new BookingRuleViolation($e->getMessage(), $price['points'] > 0 && $price['promo'] === null ? 'points' : 'promo_code');
        } catch (PDOException $e) {
            if (Connection::isUniqueViolation($e) && str_contains($e->getMessage(), 'uq_bookings_idempotency')) {
                // The same request won a race in another process.
                return $this->bookings->findByIdempotencyKey($command->userId, $command->idempotencyKey) ?? throw $e;
            }
            throw $e;
        }

        foreach ($ids as $bookingId) {
            $this->events->dispatch(new BookingCreated($bookingId, $roomType['hotel_id'], $command->userId));
            if ($status === BookingStatus::Confirmed) {
                $this->events->dispatch(new BookingConfirmed($bookingId, $roomType['hotel_id'], $command->userId));
            }
        }

        return $this->bookings->find($ids[0]) ?? throw new \LogicException('Booking vanished after insert.');
    }

    /**
     * Inserts one booking on the first free candidate room. Each attempt runs in a savepoint: a night
     * taken by a concurrent booking rolls back only this attempt and the next room is tried.
     *
     * @param list<int> $candidates shared between the rooms of a group; used rooms are removed
     * @param array<string, mixed> $roomType
     * @param array<string, mixed> $price
     */
    private function insertOneRoom(ReserveRoom $command, array $roomType, array $price, \DateTimeImmutable $now, bool $isOnline, BookingStatus $status, array &$candidates, ?string $groupReference, int $index): int
    {
        while (($roomId = array_shift($candidates)) !== null) {
            try {
                return $this->db->transaction(function () use ($command, $roomType, $price, $now, $isOnline, $status, $roomId, $groupReference, $index): int {
                    $bookingId = $this->bookings->insert([
                        'reference' => $index === 0 && $groupReference !== null ? $groupReference : BookingReference::generate(),
                        'group_reference' => $groupReference,
                        'user_id' => $command->userId,
                        'hotel_id' => $roomType['hotel_id'],
                        'room_type_id' => $command->roomTypeId,
                        'room_id' => $roomId,
                        'guest_name' => $command->guestName,
                        'guest_email' => mb_strtolower($command->guestEmail),
                        'guest_phone' => $command->guestPhone,
                        'guests' => $command->guests,
                        'check_in' => $command->stay->checkInString(),
                        'check_out' => $command->stay->checkOutString(),
                        'nights' => $command->stay->nights(),
                        'nightly_rate' => $price['nightly'],
                        'room_amount' => $price['room'],
                        'extras_amount' => $price['extras_total'],
                        'discount_amount' => $price['discount'],
                        'points_redeemed' => $index === 0 ? $price['points'] : 0,
                        'points_amount' => $index === 0 ? $price['points_amount'] : 0,
                        'promo_code' => $price['promo']['code'] ?? null,
                        'total_amount' => $price['total'],
                        'currency' => $roomType['currency'],
                        'status' => $status->value,
                        'payment_method' => $command->paymentMethod->value,
                        'payment_status' => 'unpaid',
                        'special_requests' => $command->specialRequests,
                        'company_name' => $command->companyName,
                        'company_vat' => $command->companyVat,
                        'idempotency_key' => $index === 0 ? $command->idempotencyKey : $command->idempotencyKey . '-' . ($index + 1),
                        'expires_at' => $isOnline
                            ? $now->modify('+' . $this->holdMinutes() . ' minutes')->format('Y-m-d H:i:s')
                            : null,
                        'created_at' => $now->format('Y-m-d H:i:s'),
                        'updated_at' => $now->format('Y-m-d H:i:s'),
                    ]);
                    $this->bookings->lockNights($roomId, $bookingId, $command->stay);
                    foreach ($price['extras'] as $line) {
                        $this->db->insert('booking_extras', [
                            'booking_id' => $bookingId,
                            'extra_id' => $line['id'],
                            'name' => $line['name'],
                            'pricing' => $line['pricing'],
                            'unit_price' => $line['unit_price'],
                            'quantity' => $line['quantity'],
                            'amount' => $line['amount'],
                        ]);
                    }

                    return $bookingId;
                });
            } catch (PDOException $e) {
                if (!Connection::isUniqueViolation($e) || str_contains($e->getMessage(), 'uq_bookings_idempotency')) {
                    throw $e;
                }
                // night taken (or reference collision): try the next candidate room
            }
        }

        throw new NoAvailability();
    }

    public function cancelByGuest(string $reference, int $userId): Booking
    {
        $booking = $this->bookings->findForUser($reference, $userId)
            ?? throw new BookingRuleViolation('Booking not found.');

        if (!$booking->guestCanCancel($this->clock->now())) {
            throw new BookingRuleViolation('This booking can no longer be cancelled online. Please contact the hotel.');
        }

        return $this->changeStatus($booking, BookingStatus::Cancelled, $userId);
    }

    /** Front-desk / manager actions, always scoped to the hotel the user works for. */
    public function transitionByStaff(int $hotelId, int $bookingId, BookingStatus $to, int $actorId): Booking
    {
        $booking = $this->bookings->findForHotel($hotelId, $bookingId)
            ?? throw new BookingRuleViolation('Booking not found.');

        $today = $this->clock->now()->setTime(0, 0);
        if ($to === BookingStatus::CheckedIn && $today < $booking->stay->checkIn) {
            throw new BookingRuleViolation('Guests can be checked in from the arrival date.');
        }
        if ($to === BookingStatus::NoShow && $today <= $booking->stay->checkIn) {
            throw new BookingRuleViolation('A booking can be marked no-show only after the arrival date.');
        }
        if ($to === BookingStatus::Confirmed && $booking->paymentMethod === PaymentMethod::Online) {
            throw new BookingRuleViolation('Online bookings are confirmed automatically when payment succeeds.');
        }

        return $this->changeStatus($booking, $to, $actorId);
    }

    /**
     * Called by the Payment module after a successful capture. Idempotent.
     * If the hold had already expired we try to re-lock the same room; if it was taken
     * meanwhile the caller must refund (BookingRuleViolation is thrown).
     */
    public function confirmPayment(int $bookingId): Booking
    {
        $booking = $this->bookings->find($bookingId) ?? throw new BookingRuleViolation('Booking not found.');
        if ($booking->paymentStatus === 'paid') {
            return $booking;
        }

        $now = $this->clock->now()->format('Y-m-d H:i:s');
        $extra = ['payment_status' => 'paid', 'expires_at' => null];

        $this->db->transaction(function () use ($booking, $now, $extra): void {
            if ($booking->status === BookingStatus::Expired) {
                try {
                    $this->bookings->lockNights($booking->roomId, $booking->id, $booking->stay);
                } catch (PDOException $e) {
                    if (Connection::isUniqueViolation($e)) {
                        throw new BookingRuleViolation('The room was released before payment completed.');
                    }
                    throw $e;
                }
                $this->db->execute(
                    "UPDATE bookings SET status = 'confirmed', payment_status = 'paid', expires_at = NULL, updated_at = ? WHERE id = ?",
                    [$now, $booking->id],
                );

                return;
            }

            if (!$this->bookings->transition($booking->id, BookingStatus::Pending, BookingStatus::Confirmed, $now, $extra)) {
                throw IllegalTransition::between($booking->status, BookingStatus::Confirmed);
            }
        });

        $this->events->dispatch(new BookingStatusChanged($booking->id, $booking->hotelId, $booking->status->value, 'confirmed'));
        $this->events->dispatch(new BookingConfirmed($booking->id, $booking->hotelId, $booking->userId));

        return $this->bookings->find($booking->id) ?? throw new \LogicException('Booking vanished.');
    }

    public function markRefunded(int $bookingId): void
    {
        $this->db->execute(
            "UPDATE bookings SET payment_status = 'refunded', updated_at = ? WHERE id = ? AND payment_status = 'paid'",
            [$this->clock->now()->format('Y-m-d H:i:s'), $bookingId],
        );
    }

    /** Releases unpaid online holds. Run every minute: `php bin/console bookings:expire-holds`. */
    public function expireHolds(int $batch = 500): int
    {
        $now = $this->clock->now()->format('Y-m-d H:i:s');
        $expired = 0;

        foreach ($this->bookings->expiredHoldIds($now, $batch) as $id) {
            $changed = $this->db->transaction(function () use ($id, $now): bool {
                if (!$this->bookings->transition($id, BookingStatus::Pending, BookingStatus::Expired, $now)) {
                    return false; // paid or cancelled in the meantime
                }
                $this->bookings->releaseNights($id);

                return true;
            });

            if ($changed) {
                $booking = $this->bookings->find($id);
                if ($booking !== null) {
                    $this->events->dispatch(new BookingExpired($id, $booking->hotelId));
                    $this->events->dispatch(new BookingStatusChanged($id, $booking->hotelId, 'pending', 'expired'));
                }
                $expired++;
            }
        }

        return $expired;
    }

    /** Daily: confirmed bookings whose arrival day passed without check-in. */
    public function markNoShows(int $batch = 500): int
    {
        $today = $this->clock->now()->format('Y-m-d');
        $count = 0;
        foreach ($this->bookings->noShowCandidateIds($today, $batch) as $id) {
            $booking = $this->bookings->find($id);
            if ($booking !== null) {
                $this->changeStatus($booking, BookingStatus::NoShow, null);
                $count++;
            }
        }

        return $count;
    }

    private function changeStatus(Booking $booking, BookingStatus $to, ?int $actorId): Booking
    {
        if (!$booking->status->canTransitionTo($to)) {
            throw IllegalTransition::between($booking->status, $to);
        }

        $now = $this->clock->now();
        $extra = $to === BookingStatus::Cancelled ? ['cancelled_at' => $now->format('Y-m-d H:i:s')] : [];

        $this->db->transaction(function () use ($booking, $to, $now, $extra): void {
            if (!$this->bookings->transition($booking->id, $booking->status, $to, $now->format('Y-m-d H:i:s'), $extra)) {
                throw new BookingRuleViolation('The booking was changed by someone else. Please refresh and try again.');
            }

            if (!$to->holdsInventory()) {
                // Early check-out frees only the nights from today on; everything else frees all nights.
                $from = $to === BookingStatus::CheckedOut ? $now->format('Y-m-d') : null;
                $this->bookings->releaseNights($booking->id, $from);
            }
        });

        $this->events->dispatch(new BookingStatusChanged($booking->id, $booking->hotelId, $booking->status->value, $to->value, $actorId));
        if ($to === BookingStatus::Cancelled) {
            $this->events->dispatch(new BookingCancelled($booking->id, $booking->hotelId, $actorId));
        }
        if ($to === BookingStatus::Confirmed) {
            $this->events->dispatch(new BookingConfirmed($booking->id, $booking->hotelId, $actorId));
        }

        return $this->bookings->find($booking->id) ?? throw new \LogicException('Booking vanished.');
    }

    private function assertStayAllowed(ReserveRoom $command, int $maxGuests): void
    {
        $today = $this->clock->now()->setTime(0, 0);
        $maxNights = (int) $this->config->get('booking.max_nights', 30);
        $maxAdvance = (int) $this->config->get('booking.max_advance_days', 365);

        if ($command->stay->checkIn < $today) {
            throw new BookingRuleViolation('Check-in cannot be in the past.', 'check_in');
        }
        if ($command->stay->checkIn > $today->modify("+{$maxAdvance} days")) {
            throw new BookingRuleViolation("Bookings open {$maxAdvance} days in advance.", 'check_in');
        }
        if ($command->stay->nights() > $maxNights) {
            throw new BookingRuleViolation("A stay can be at most {$maxNights} nights.", 'check_out');
        }
        if ($command->guests < 1 || $command->guests > $maxGuests) {
            throw new BookingRuleViolation("This room fits up to {$maxGuests} guests.", 'guests');
        }
    }

    private function holdMinutes(): int
    {
        return max(1, (int) $this->config->get('booking.hold_minutes', 15));
    }
}
