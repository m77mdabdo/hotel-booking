<?php

declare(strict_types=1);

namespace App\Modules\Review\Http;

use App\Core\Http\HttpException;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Http\UrlGenerator;
use App\Core\Session\Session;
use App\Core\Validation\Validator;
use App\Core\View\View;
use App\Modules\Booking\Contracts\BookingDetails;
use App\Modules\Booking\Domain\Booking;
use App\Modules\Identity\Contracts\CurrentUser;
use App\Modules\Review\Application\ReviewService;

final class ReviewController
{
    public function __construct(
        private readonly View $view,
        private readonly Validator $validator,
        private readonly ReviewService $reviews,
        private readonly BookingDetails $bookings,
        private readonly CurrentUser $auth,
        private readonly UrlGenerator $url,
        private readonly Session $session,
    ) {
    }

    public function create(Request $request, string $reference): Response
    {
        $booking = $this->owned($reference);
        if (!$this->reviews->canReview($booking, $booking->userId)) {
            return Response::redirect($this->url->route('bookings.show', ['reference' => $reference]));
        }

        return Response::html($this->view->render('reviews/create', ['booking' => $booking, 'aspects' => ReviewService::ASPECTS]));
    }

    public function store(Request $request, string $reference): Response
    {
        $booking = $this->owned($reference);
        $data = $this->validator->validate($request->all(), [
            'rating' => 'required|integer|between:1,5',
            'cleanliness' => 'required|integer|between:1,5',
            'service' => 'required|integer|between:1,5',
            'location' => 'required|integer|between:1,5',
            'value' => 'required|integer|between:1,5',
            'title' => 'required|string|min:3|max:120',
            'body' => 'required|string|min:20|max:2000',
        ]);
        $this->reviews->submit($booking, $booking->userId, $data);
        $this->session->flash('success', 'Thank you — your review is published.');

        return Response::redirect($this->url->route('hotels.show', ['slug' => $booking->hotelSlug]) . '#reviews');
    }

    public function hotelIndex(Request $request, string $hotelId): Response
    {
        $hotel = $request->attribute('hotelModel');

        return Response::html($this->view->render('manage/reviews', [
            'hotel' => $hotel,
            'role' => $request->attribute('staffRole'),
            'reviews' => $this->reviews->forHotel($hotel->id),
            'summary' => $this->reviews->summary($hotel->id),
            'aspects' => ReviewService::ASPECTS,
        ]));
    }

    public function reply(Request $request, string $hotelId, string $id): Response
    {
        $hotel = $request->attribute('hotelModel');
        $data = $this->validator->validate($request->all(), ['reply' => 'required|string|min:2|max:1000']);
        $this->reviews->reply($hotel->id, (int) $id, (string) $data['reply']);
        $this->session->flash('success', 'Reply published.');

        return Response::redirect($this->url->route('manage.reviews', ['hotel' => $hotel->id]));
    }

    public function adminIndex(Request $request): Response
    {
        return Response::html($this->view->render('admin/reviews', ['reviews' => $this->reviews->latest()]));
    }

    public function adminToggle(Request $request, string $id): Response
    {
        if (!$this->reviews->setHidden((int) $id, $request->string('hidden') === '1')) {
            throw HttpException::notFound();
        }
        $this->session->flash('success', $request->string('hidden') === '1' ? 'Review hidden from the hotel page.' : 'Review published again.');

        return Response::redirect($this->url->route('admin.reviews'));
    }

    private function owned(string $reference): Booking
    {
        $booking = $this->bookings->findByReference($reference);
        if ($booking === null || $booking->userId !== $this->auth->require()->id) {
            throw HttpException::notFound();
        }

        return $booking;
    }
}
