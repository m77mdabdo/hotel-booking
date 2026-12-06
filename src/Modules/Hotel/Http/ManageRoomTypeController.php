<?php

declare(strict_types=1);

namespace App\Modules\Hotel\Http;

use App\Core\Http\HttpException;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Http\UrlGenerator;
use App\Core\Session\Session;
use App\Core\Support\Money;
use App\Core\Validation\ValidationException;
use App\Core\Validation\Validator;
use App\Core\View\View;
use App\Modules\Hotel\Application\ImageStorage;
use App\Modules\Hotel\Application\InventoryManagement;
use App\Modules\Hotel\Domain\Hotel;
use App\Modules\Hotel\Domain\RoomType;
use App\Modules\Hotel\Infrastructure\PdoRoomTypeRepository;
use App\Modules\Identity\Contracts\CurrentUser;
use InvalidArgumentException;

final class ManageRoomTypeController
{
    public function __construct(
        private readonly View $view,
        private readonly Validator $validator,
        private readonly CurrentUser $auth,
        private readonly PdoRoomTypeRepository $roomTypes,
        private readonly InventoryManagement $inventory,
        private readonly ImageStorage $images,
        private readonly UrlGenerator $url,
        private readonly Session $session,
    ) {
    }

    public function index(Request $request, string $hotelId): Response
    {
        $hotel = $this->hotel($request);

        return Response::html($this->view->render('manage/room-types/index', [
            'hotel' => $hotel,
            'role' => $request->attribute('staffRole'),
            'roomTypes' => $this->roomTypes->forHotel($hotel->id),
        ]));
    }

    public function create(Request $request, string $hotelId): Response
    {
        return $this->form($request, null);
    }

    public function edit(Request $request, string $hotelId, string $roomTypeId): Response
    {
        return $this->form($request, $this->find($request, $roomTypeId));
    }

    public function store(Request $request, string $hotelId): Response
    {
        return $this->save($request, null);
    }

    public function update(Request $request, string $hotelId, string $roomTypeId): Response
    {
        return $this->save($request, $this->find($request, $roomTypeId));
    }

    public function toggle(Request $request, string $hotelId, string $roomTypeId): Response
    {
        $hotel = $this->hotel($request);
        $roomType = $this->find($request, $roomTypeId);
        $this->inventory->setRoomTypeActive($hotel->id, $roomType, !$roomType->isActive, $this->auth->require()->id);
        $this->session->flash('success', __($roomType->isActive ? ':name is hidden from guests.' : ':name is bookable again.', ['name' => $roomType->name]));

        return Response::redirect($this->url->route('manage.room-types.index', ['hotel' => $hotel->id]));
    }

    private function form(Request $request, ?RoomType $roomType): Response
    {
        return Response::html($this->view->render('manage/room-types/form', [
            'hotel' => $this->hotel($request),
            'role' => $request->attribute('staffRole'),
            'roomType' => $roomType,
            'amenities' => $this->roomTypes->allAmenities(),
        ]));
    }

    private function save(Request $request, ?RoomType $existing): Response
    {
        $hotel = $this->hotel($request);
        $data = $this->validator->validate($request->all(), [
            'name' => 'required|string|min:3|max:120',
            'description' => 'required|string|min:20|max:3000',
            'max_guests' => 'required|integer|between:1,20',
            'beds' => 'required|string|max:80',
            'size_sqm' => 'nullable|integer|between:5,2000',
            'view' => 'nullable|string|max:60',
            'price' => 'required|regex:/^\d{1,7}(\.\d{1,2})?$/',
        ], null, ['price' => 'nightly price']);

        try {
            $data['base_price'] = Money::fromDecimal((string) $data['price'], $hotel->currency)->amount;
        } catch (InvalidArgumentException) {
            throw ValidationException::withMessage('price', 'Enter a valid price.', $request->all());
        }
        if ($data['base_price'] < 100) {
            throw ValidationException::withMessage('price', 'Nightly price must be at least 1.00.', $request->all());
        }
        unset($data['price']);
        $data['image'] = $this->images->store($request->file('image'), 'room-types');

        $amenityIds = array_values(array_filter(array_map('intval', (array) $request->input('amenities', [])), static fn (int $id) => $id > 0));
        $this->inventory->saveRoomType($hotel->id, $existing, $data, $amenityIds, $this->auth->require()->id);
        $this->session->flash('success', 'Room type saved.');

        return Response::redirect($this->url->route('manage.room-types.index', ['hotel' => $hotel->id]));
    }

    private function find(Request $request, string $roomTypeId): RoomType
    {
        return $this->roomTypes->find($this->hotel($request)->id, (int) $roomTypeId) ?? throw HttpException::notFound();
    }

    private function hotel(Request $request): Hotel
    {
        return $request->attribute('hotelModel');
    }
}
