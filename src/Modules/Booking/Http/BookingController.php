<?php

declare(strict_types=1);

namespace App\Modules\Booking\Http;

use App\Modules\Booking\Application\CheckoutPricing;
use App\Modules\Booking\Contracts\BookingDetails;
use App\Modules\Hotel\Contracts\ExtrasCatalog;
use App\Modules\Promotion\Contracts\LoyaltyWallet;
use App\Modules\Promotion\Contracts\PromoRejected;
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
        private readonly CheckoutPricing $checkoutPricing,
        private readonly ExtrasCatalog $extras,
        private readonly LoyaltyWallet $wallet,
        private readonly BookingDetails $details,
        private readonly \App\Modules\Billing\Application\InvoiceService $invoices,
        private readonly \App\Modules\Review\Application\ReviewService $reviews,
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

        $free = $this->availability->freeRoomIds($roomType['room_type_id'], $stay, CheckoutPricing::MAX_ROOMS);
        $user = $this->auth->require();
        $guests = min($guests, $roomType['max_guests']);
        $price = $this->checkoutPricing->price($roomType, $stay, $guests, [], null, 0, $user->id, 1, $this->clock->now()->setTime(0, 0));

        return Response::html($this->view->render('bookings/checkout', [
            'roomType' => $roomType,
            'stay' => $stay,
            'guests' => $guests,
            'quote' => $this->pricing->quote($roomType['base_price'], $stay, $roomType['currency']),
            'price' => $price,
            'extras' => $this->extras->forHotel($roomType['hotel_id']),
            'freeRooms' => count($free),
            'pointsBalance' => $this->wallet->balance($user->id),
            'soldOut' => $free === [],
            'user' => $user,
            'idempotencyKey' => bin2hex(random_bytes(16)),
            'gateways' => $this->paymentOptions->availableGateways(),
            'hotelUrl' => $hotelUrl,
        ]));
    }

    /** Live price for the checkout page (extras, code, points, rooms). Same calculation as the booking itself. */
    public function quote(Request $request, string $roomTypeId): Response
    {
        $roomType = $this->catalog->roomTypeForBooking((int) $roomTypeId);
        $stay = Stay::tryFrom($request->query('check_in'), $request->query('check_out'));
        if ($roomType === null || !$roomType['hotel_active'] || $stay === null) {
            throw HttpException::notFound();
        }
        $guests = max(1, min((int) $request->query('guests', 1), $roomType['max_guests']));
        $extraIds = array_map('intval', array_filter((array) $request->query('extras', []), 'is_numeric'));

        try {
            $price = $this->checkoutPricing->price(
                $roomType, $stay, $guests, $extraIds, $request->string('promo_code') ?: null,
                max(0, (int) $request->query('points', 0)), $this->auth->require()->id,
                max(1, (int) $request->query('rooms', 1)), $this->clock->now()->setTime(0, 0),
            );
        } catch (PromoRejected | BookingRuleViolation $e) {
            return Response::json(['error' => $e->getMessage(), 'field' => $e instanceof BookingRuleViolation ? $e->field : 'promo_code'], 422);
        }
        $m = static fn (int $amount) => money($amount, $price['currency']);

        return Response::json([
            'room' => $m($price['room']),
            'extras' => array_map(static fn (array $l) => ['name' => $l['name'], 'quantity' => $l['quantity'], 'amount' => $m($l['amount'])], $price['extras']),
            'discount' => $price['discount'] > 0 ? '−' . $m($price['discount']) : null,
            'promo' => $price['promo'] !== null ? $price['promo']['code'] . ' · ' . $price['promo']['label'] : null,
            'points' => $price['points_amount'] > 0 ? '−' . $m($price['points_amount']) : null,
            'points_available' => $price['points_available'],
            'total' => $m($price['total']),
            'rooms' => $price['rooms'],
            'grand_total' => $m($price['grand_total']),
            'button' => __('Book for :total', ['total' => $m($price['grand_total'])]),
        ]);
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
            'promo_code' => 'nullable|string|max:40',
            'points' => 'nullable|integer|between:0,1000000',
            'rooms' => 'nullable|integer|between:1,' . CheckoutPricing::MAX_ROOMS,
            'company_name' => 'nullable|string|min:2|max:150',
            'company_vat' => ['nullable', 'string', 'regex:/^3[0-9]{13}3$/'],
        ]);
        $extraIds = array_values(array_map('intval', array_filter((array) $request->input('extras', []), 'is_numeric')));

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
            $extraIds,
            $data['promo_code'] !== null ? (string) $data['promo_code'] : null,
            (int) ($data['points'] ?? 0),
            $data['company_name'] !== null ? (string) $data['company_name'] : null,
            $data['company_vat'] !== null ? (string) $data['company_vat'] : null,
            (int) ($data['rooms'] ?? 1),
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
        $booking = $this->findOwned($reference);

        return Response::html($this->view->render('bookings/show', [
            'booking' => $booking,
            'extras' => $this->details->extras($booking->id),
            'group' => $booking->groupReference !== null ? $this->details->group($booking->groupReference) : [],
            'invoices' => $this->invoices->forBooking($booking->id),
            'canReview' => $this->reviews->canReview($booking, $booking->userId),
            'review' => $this->reviews->forBooking($booking->id),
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
