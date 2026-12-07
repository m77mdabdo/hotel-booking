<?php

declare(strict_types=1);

namespace App\Modules\Hotel\Http;

use App\Core\Http\HttpException;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Support\Clock;
use App\Core\View\View;
use App\Modules\Booking\Contracts\Availability;
use App\Modules\Booking\Domain\Stay;
use App\Modules\Hotel\Application\HotelSearch;
use App\Modules\Hotel\Infrastructure\PdoHotelRepository;
use App\Modules\Hotel\Infrastructure\PdoRoomTypeRepository;
use App\Modules\Identity\Contracts\CurrentUser;
use App\Modules\Hotel\Contracts\HotelAccess;

final class HotelController
{
    public function __construct(
        private readonly View $view,
        private readonly HotelSearch $search,
        private readonly PdoHotelRepository $hotels,
        private readonly PdoRoomTypeRepository $roomTypes,
        private readonly Availability $availability,
        private readonly Clock $clock,
        private readonly CurrentUser $auth,
        private readonly HotelAccess $access,
        private readonly \App\Modules\Hotel\Application\ExtrasService $extras,
        private readonly \App\Modules\Review\Application\ReviewService $reviews,
        private readonly \App\Modules\Destination\Application\DestinationDirectory $destinations,
    ) {
    }

    public function index(Request $request): Response
    {
        $stay = $this->stayFrom($request);
        $guests = max(1, min(10, (int) $request->query('guests', 2)));
        $before = filter_var($request->query('before'), FILTER_VALIDATE_INT);
        $city = translator()->toSource($request->string('city')); // "الرياض" searches Riyadh

        $stars = filter_var($request->query('stars'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 7]]);
        $stars = $stars === false ? null : $stars;
        $result = $this->search->search($city, $stay, $guests, $before !== false ? (int) $before : null, $stars);

        return Response::html($this->view->render('hotels/index', [
            'hotels' => $result['hotels'],
            'next' => $result['next'],
            'city' => $city,
            'stars' => $stars,
            'stay' => $stay,
            'guests' => $guests,
            'cities' => $this->search->cities(),
            'datesInvalid' => $stay === null && ($request->query('check_in') || $request->query('check_out')),
        ]));
    }

    public function show(Request $request, string $slug): Response
    {
        $hotel = $this->hotels->findBySlug($slug);
        if ($hotel === null) {
            throw HttpException::notFound();
        }

        // Pending/suspended hotels are visible only to their own staff (preview mode).
        $userId = $this->auth->id();
        $isStaffPreview = !$hotel->isPublic() && $userId !== null && $this->access->roleFor($userId, $hotel->id) !== null;
        if (!$hotel->isPublic() && !$isStaffPreview) {
            throw HttpException::notFound();
        }

        $stay = $this->stayFrom($request);
        $guests = max(1, min(10, (int) $request->query('guests', 2)));

        $reviews = $this->reviews->published($hotel->id, 6);
        // The quote on top: a 5-star review, in the reader's language when there is one, the most detailed first.
        $standout = null;
        $score = static fn (array $r) => (preg_match('/\p{Arabic}/u', (string) $r['body']) === 1) === (locale() === 'ar') ? 1000 + mb_strlen((string) $r['body']) : mb_strlen((string) $r['body']);
        foreach ($reviews as $r) {
            if ((int) $r['rating'] === 5 && ($standout === null || $score($r) > $score($standout))) {
                $standout = $r;
            }
        }

        return Response::html($this->view->render('hotels/show', [
            'hotel' => $hotel,
            'destination' => $this->destinations->forCity($hotel->city),
            'recommended' => $this->hotels->recommendationsFor($hotel),
            'standout' => $standout,
            'roomTypes' => $this->roomTypes->forHotel($hotel->id, true),
            'free' => $stay !== null ? $this->availability->freeRoomsByType($hotel->id, $stay) : null,
            'extras' => $this->extras->forHotel($hotel->id),
            'reviewSummary' => $this->reviews->summary($hotel->id),
            'reviews' => $reviews,
            'aspects' => \App\Modules\Review\Application\ReviewService::ASPECTS,
            'stay' => $stay,
            'guests' => $guests,
            'preview' => $isStaffPreview,
        ]));
    }

    private function stayFrom(Request $request): ?Stay
    {
        $stay = Stay::tryFrom($request->query('check_in'), $request->query('check_out'));
        $today = $this->clock->now()->setTime(0, 0);

        return $stay !== null && $stay->checkIn >= $today && $stay->nights() <= 30 ? $stay : null;
    }
}
