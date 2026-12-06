<?php

declare(strict_types=1);

namespace App\Modules\Hotel\Http;

use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Http\UrlGenerator;
use App\Core\Session\Session;
use App\Core\Support\Clock;
use App\Core\Validation\ValidationException;
use App\Core\Validation\Validator;
use App\Core\View\View;
use App\Modules\Booking\Contracts\HotelStats;
use App\Modules\Hotel\Application\HotelContent;
use App\Modules\Hotel\Application\HotelManagement;
use App\Modules\Hotel\Application\ImageStorage;
use App\Modules\Hotel\Domain\Hotel;
use App\Modules\Hotel\Infrastructure\PdoHotelRepository;
use App\Modules\Identity\Contracts\CurrentUser;

final class ManageHotelController
{
    public const RULES = [
        'name' => 'required|string|min:3|max:150',
        'city' => 'required|string|min:2|max:100',
        'country' => 'required|string|min:2|max:100',
        'address' => 'required|string|min:5|max:255',
        'description' => 'required|string|min:30|max:5000',
        'star_rating' => 'required|integer|between:1,7',
        'name_ar' => 'nullable|string|max:150',
        'description_ar' => 'nullable|string|max:5000',
        'district' => 'nullable|string|max:100',
        'latitude' => 'nullable|numeric|between:16,33',
        'longitude' => 'nullable|numeric|between:34,56',
        'phone' => 'nullable|string|regex:/^\+?[0-9 ]{7,20}$/',
        'email' => 'nullable|email|max:190',
        'legal_name' => 'nullable|string|max:150',
        'vat_number' => ['nullable', 'string', 'regex:/^3[0-9]{13}3$/'],
        'check_in_time' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
        'check_out_time' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
        'free_cancellation_hours' => 'required|integer|between:0,720',
        'gallery' => 'nullable|string|max:7000',
        'highlights' => 'nullable|string|max:2000',
        'highlights_ar' => 'nullable|string|max:2000',
    ];

    public function __construct(
        private readonly View $view,
        private readonly Validator $validator,
        private readonly CurrentUser $auth,
        private readonly PdoHotelRepository $hotels,
        private readonly HotelManagement $management,
        private readonly HotelStats $stats,
        private readonly ImageStorage $images,
        private readonly UrlGenerator $url,
        private readonly Session $session,
        private readonly Clock $clock,
    ) {
    }

    public function index(Request $request): Response
    {
        return Response::html($this->view->render('manage/index', [
            'memberships' => $this->hotels->forStaffMember($this->auth->require()->id),
        ]));
    }

    public function create(Request $request): Response
    {
        return Response::html($this->view->render('manage/hotels/form', ['hotel' => null]));
    }

    public function store(Request $request): Response
    {
        $data = $this->content($request, $this->validator->validate($request->all(), self::RULES));
        $data['cover_image'] = $this->images->store($request->file('cover_image'), 'hotels', 'cover_image');

        $hotel = $this->management->create($this->auth->require()->id, $data);
        $this->session->flash('success', 'Hotel created. Add room types and rooms — a platform admin will review it before it goes live.');

        return Response::redirect($this->url->route('manage.hotels.show', ['hotel' => $hotel->id]));
    }

    public function show(Request $request, string $hotelId): Response
    {
        $hotel = $this->hotel($request);

        return Response::html($this->view->render('manage/hotels/overview', [
            'hotel' => $hotel,
            'role' => $request->attribute('staffRole'),
            'stats' => $this->stats->snapshot($hotel->id, $this->clock->now()),
        ]));
    }

    public function edit(Request $request, string $hotelId): Response
    {
        return Response::html($this->view->render('manage/hotels/form', [
            'hotel' => $this->hotel($request),
            'role' => $request->attribute('staffRole'),
        ]));
    }

    public function update(Request $request, string $hotelId): Response
    {
        $hotel = $this->hotel($request);
        $data = $this->content($request, $this->validator->validate($request->all(), self::RULES));
        $data['cover_image'] = $this->images->store($request->file('cover_image'), 'hotels', 'cover_image');

        $this->management->update($hotel, $data, $this->auth->require()->id);
        $this->session->flash('success', 'Hotel details saved.');

        return Response::redirect($this->url->route('manage.hotels.edit', ['hotel' => $hotel->id]));
    }

    /**
     * Gallery and highlights arrive as text, one item per line.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function content(Request $request, array $data): array
    {
        try {
            $data['gallery'] = HotelContent::gallery($data['gallery'] ?? null);
            $data['highlights'] = HotelContent::highlights($data['highlights'] ?? null, $data['highlights_ar'] ?? null);
        } catch (ValidationException $e) {
            throw new ValidationException($e->errors(), $request->all());
        }
        unset($data['highlights_ar']);

        return $data;
    }

    private function hotel(Request $request): Hotel
    {
        return $request->attribute('hotelModel');
    }
}
