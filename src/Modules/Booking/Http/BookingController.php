<?php

declare(strict_types=1);

namespace App\Modules\Booking\Http;

use App\Core\Http\HttpException;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Http\UrlGenerator;
use App\Core\Session\Session;
use App\Core\Support\Clock;
use App\Core\Validation\ValidationException;
use App\Core\Validation\Validator;
use App\Core\View\View;
use App\Modules\Booking\Application\AvailabilityService;
use App\Modules\Booking\Application\BookingService;
use App\Modules\Booking\Application\PricingCalculator;
use App\Modules\Booking\Application\ReserveRoom;
use App\Modules\Booking\Domain\BookingReference;
use App\Modules\Booking\Domain\BookingRuleViolation;
use App\Modules\Booking\Domain\IllegalTransition;
use App\Modules\Booking\Domain\NoAvailability;
use App\Modules\Booking\Domain\PaymentMethod;
use App\Modules\Booking\Domain\Stay;
use App\Modules\Booking\Infrastructure\PdoBookingRepository;
use App\Modules\Hotel\Contracts\HotelCatalog;
use App\Modules\Identity\Contracts\CurrentUser;
use App\Modules\Payment\Contracts\PaymentOptions;

final class BookingController
{
    private const PAGE_SIZE = 10;

    public function __construct(
        private readonly View $view,
        private readonly Validator $validator,
        private readonly CurrentUser $auth,
        private readonly HotelCatalog $catalog,
        private readonly AvailabilityService $availability,
        private readonly PricingCalculator $pricing,
        private readonly BookingService $bookings,
        private readonly PdoBookingRepository $repository,
        private readonly PaymentOptions $paymentOptions,
        private readonly UrlGenerator $url,
        private readonly Session $session,
        private readonly Clock $clock,
    ) {
    }

    /** Step 1 — review the stay and enter guest details. */
    public function checkout(Request $request, string $roomTypeId): Response
    {
        $roomType = $this->catalog->roomTypeForBooking((int) $roomTypeId);
        if ($roomType === null || !$roomType['hotel_active']) {
            throw HttpException::notFound();
        }

        $stay = Stay::tryFrom($request->query('check_in'), $request->query('check_out'));
        $guests = max(1, (int) $request->query('guests', 1));
        $hotelUrl = $this->url->route('hotels.show', ['slug' => $roomType['hotel_slug']]);

        if ($stay === null || $stay->checkIn < $this->clock->now()->setTime(0, 0)) {
            $this->session->flash('error', 'Choose your check-in and check-out dates first.');

            return Response::redirect($hotelUrl);
        }

        $free = $this->availability->freeRoomIds($roomType['room_type_id'], $stay, 1);
        $user = $this->auth->require();

        return Response::html($this->view->render('bookings/checkout', [
            'roomType' => $roomType,
            'stay' => $stay,
            'guests' => min($guests, $roomType['max_guests']),
            'quote' => $this->pricing->quote($roomType['base_price'], $stay, $roomType['currency']),
            'soldOut' => $free === [],
            'user' => $user,
            'idempotencyKey' => bin2hex(random_bytes(16)),
            'gateways' => $this->paymentOptions->availableGateways(),
            'hotelUrl' => $hotelUrl,
        ]));
    }

    /** Step 2 — create the booking. */
    public function store(Request $request): Response
    {
        $data = $this->validator->validate($request->all(), [
            'room_type_id' => 'required|integer',
            'check_in' => 'required|date|after_or_equal:today',
            'check_out' => 'required|date|after:check_in',
            'guests' => 'required|integer|between:1,20',
            'guest_name' => 'required|string|min:3|max:100',
            'guest_email' => 'required|email|max:190',
            'guest_phone' => 'required|string|regex:/^\+?[0-9 ]{7,20}$/',
            'payment_method' => 'required|in:pay_at_hotel,online',
            'gateway' => 'nullable|string|max:30',
            'special_requests' => 'nullable|string|max:500',
            'idempotency_key' => 'required|string|regex:/^[a-f0-9]{32}$/',
        ]);

        $command = new ReserveRoom(
            $this->auth->require()->id,
            (int) $data['room_type_id'],
            Stay::fromStrings((string) $data['check_in'], (string) $data['check_out']),
            (int) $data['guests'],
            (string) $data['guest_name'],
            (string) $data['guest_email'],
            (string) $data['guest_phone'],
            PaymentMethod::from((string) $data['payment_method']),
            (string) $data['idempotency_key'],
            $data['special_requests'] !== null ? (string) $data['special_requests'] : null,
        );

        if ($command->paymentMethod === PaymentMethod::Online && $this->paymentOptions->availableGateways() === []) {
            throw ValidationException::withMessage('payment_method', 'Online payment is not available right now.', $request->all());
        }

        try {
            $booking = $this->bookings->reserve($command);
        } catch (NoAvailability | BookingRuleViolation $e) {
            throw ValidationException::withMessage($e instanceof BookingRuleViolation ? $e->field : 'booking', $e->getMessage(), $request->all());
        }

        if ($booking->paymentMethod === PaymentMethod::Online && $booking->paymentStatus === 'unpaid') {
            return Response::redirect($this->url->route('payments.start', [
                'reference' => $booking->reference,
                'gateway' => (string) ($data['gateway'] ?? ''),
            ]));
        }

        $this->session->flash('success', 'Your booking is confirmed. A confirmation email is on its way.');

        return Response::redirect($this->url->route('bookings.show', ['reference' => $booking->reference]));
    }

    public function show(Request $request, string $reference): Response
    {
        return Response::html($this->view->render('bookings/show', [
            'booking' => $this->findOwned($reference),
            'now' => $this->clock->now(),
            'gateways' => $this->paymentOptions->availableGateways(),
        ]));
    }

    public function index(Request $request): Response
    {
        $before = filter_var($request->query('before'), FILTER_VALIDATE_INT);
        $list = $this->repository->forUser($this->auth->require()->id, $before !== false ? (int) $before : null, self::PAGE_SIZE + 1);
        $hasMore = count($list) > self::PAGE_SIZE;
        $list = array_slice($list, 0, self::PAGE_SIZE);

        return Response::html($this->view->render('bookings/index', [
            'bookings' => $list,
            'next' => $hasMore ? $list[array_key_last($list)]->id : null,
            'now' => $this->clock->now(),
        ]));
    }

    public function cancel(Request $request, string $reference): Response
    {
        $booking = $this->findOwned($reference);
        try {
            $this->bookings->cancelByGuest($booking->reference, $booking->userId);
            $this->session->flash('success', 'Your booking has been cancelled.');
        } catch (BookingRuleViolation | IllegalTransition $e) {
            $this->session->flash('error', $e->getMessage());
        }

        return Response::redirect($this->url->route('bookings.show', ['reference' => $booking->reference]));
    }

    private function findOwned(string $reference): \App\Modules\Booking\Domain\Booking
    {
        if (!BookingReference::isValid($reference)) {
            throw HttpException::notFound();
        }

        // Scoped by user id: another guest's reference returns 404, never their data.
        return $this->repository->findForUser($reference, $this->auth->require()->id) ?? throw HttpException::notFound();
    }
}
