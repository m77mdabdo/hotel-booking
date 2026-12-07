<?php

declare(strict_types=1);

namespace App\Modules\Booking\Http;

use App\Core\Http\HttpException;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Http\UrlGenerator;
use App\Core\Session\Session;
use App\Core\Support\Clock;
use App\Core\Validation\Validator;
use App\Core\View\View;
use App\Modules\Booking\Application\BookingService;
use App\Modules\Booking\Domain\BookingRuleViolation;
use App\Modules\Booking\Domain\BookingStatus;
use App\Modules\Booking\Domain\IllegalTransition;
use App\Modules\Booking\Infrastructure\PdoBookingRepository;
use App\Modules\Hotel\Domain\Hotel;
use App\Modules\Identity\Contracts\CurrentUser;

final class ManageBookingController
{
    private const PAGE_SIZE = 25;

    public function __construct(
        private readonly View $view,
        private readonly Validator $validator,
        private readonly CurrentUser $auth,
        private readonly PdoBookingRepository $bookings,
        private readonly BookingService $service,
        private readonly UrlGenerator $url,
        private readonly Session $session,
        private readonly Clock $clock,
    ) {
    }

    public function index(Request $request, string $hotelId): Response
    {
        $hotel = $this->hotel($request);
        $status = $request->string('status');
        $date = $request->string('date');
        $filters = [
            'status' => BookingStatus::tryFrom($status) !== null ? $status : null,
            'date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : null,
            'q' => mb_substr($request->string('q'), 0, 100) ?: null,
        ];
        $before = filter_var($request->query('before'), FILTER_VALIDATE_INT);

        $list = $this->bookings->forHotel($hotel->id, $filters, $before !== false ? (int) $before : null, self::PAGE_SIZE + 1);
        $hasMore = count($list) > self::PAGE_SIZE;
        $list = array_slice($list, 0, self::PAGE_SIZE);

        return Response::html($this->view->render('manage/bookings/index', [
            'hotel' => $hotel,
            'role' => $request->attribute('staffRole'),
            'bookings' => $list,
            'filters' => $filters,
            'next' => $hasMore ? $list[array_key_last($list)]->id : null,
        ]));
    }

    public function frontDesk(Request $request, string $hotelId): Response
    {
        $hotel = $this->hotel($request);
        $today = $this->clock->now()->format('Y-m-d');

        return Response::html($this->view->render('manage/bookings/front-desk', [
            'hotel' => $hotel,
            'role' => $request->attribute('staffRole'),
            'arrivals' => $this->bookings->arrivals($hotel->id, $today),
            'departures' => $this->bookings->departures($hotel->id, $today),
            'today' => $this->clock->now(),
        ]));
    }

    public function show(Request $request, string $hotelId, string $bookingId): Response
    {
        $hotel = $this->hotel($request);
        $booking = $this->bookings->findForHotel($hotel->id, (int) $bookingId) ?? throw HttpException::notFound();

        return Response::html($this->view->render('manage/bookings/show', [
            'hotel' => $hotel,
            'role' => $request->attribute('staffRole'),
            'booking' => $booking,
        ]));
    }

    public function transition(Request $request, string $hotelId, string $bookingId): Response
    {
        $hotel = $this->hotel($request);
        $data = $this->validator->validate($request->all(), [
            'status' => 'required|in:confirmed,checked_in,checked_out,cancelled,no_show',
        ]);

        try {
            $booking = $this->service->transitionByStaff($hotel->id, (int) $bookingId, BookingStatus::from((string) $data['status']), $this->auth->require()->id);
            $this->session->flash('success', __('Booking :ref is now :status.', ['ref' => $booking->reference, 'status' => __($booking->status->label())]));
        } catch (BookingRuleViolation | IllegalTransition $e) {
            $this->session->flash('error', $e->getMessage());
        }

        $back = $request->string('back') === 'front-desk'
            ? $this->url->route('manage.front-desk', ['hotel' => $hotel->id])
            : $this->url->route('manage.bookings.show', ['hotel' => $hotel->id, 'booking' => (int) $bookingId]);

        return Response::redirect($back);
    }

    private function hotel(Request $request): Hotel
    {
        return $request->attribute('hotelModel');
    }
}
