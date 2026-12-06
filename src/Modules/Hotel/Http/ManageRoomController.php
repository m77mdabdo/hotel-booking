<?php

declare(strict_types=1);

namespace App\Modules\Hotel\Http;

use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Http\UrlGenerator;
use App\Core\Session\Session;
use App\Core\Validation\ValidationException;
use App\Core\Validation\Validator;
use App\Core\View\View;
use App\Modules\Hotel\Application\InventoryManagement;
use App\Modules\Hotel\Domain\Hotel;
use App\Modules\Hotel\Infrastructure\PdoRoomRepository;
use App\Modules\Hotel\Infrastructure\PdoRoomTypeRepository;
use App\Modules\Identity\Contracts\CurrentUser;

final class ManageRoomController
{
    public function __construct(
        private readonly View $view,
        private readonly Validator $validator,
        private readonly CurrentUser $auth,
        private readonly PdoRoomRepository $rooms,
        private readonly PdoRoomTypeRepository $roomTypes,
        private readonly InventoryManagement $inventory,
        private readonly UrlGenerator $url,
        private readonly Session $session,
    ) {
    }

    public function index(Request $request, string $hotelId): Response
    {
        $hotel = $this->hotel($request);

        return Response::html($this->view->render('manage/rooms/index', [
            'hotel' => $hotel,
            'role' => $request->attribute('staffRole'),
            'rooms' => $this->rooms->forHotel($hotel->id),
            'roomTypes' => $this->roomTypes->forHotel($hotel->id),
        ]));
    }

    public function store(Request $request, string $hotelId): Response
    {
        $hotel = $this->hotel($request);
        $data = $this->validator->validate($request->all(), [
            'room_type_id' => 'required|integer',
            'numbers' => 'required|string|max:500',
            'floor' => 'nullable|integer|between:-5,200',
        ]);

        $roomType = $this->roomTypes->find($hotel->id, (int) $data['room_type_id'])
            ?? throw ValidationException::withMessage('room_type_id', 'Choose a room type of this hotel.');

        $result = $this->inventory->addRooms($hotel->id, $roomType, (string) $data['numbers'], $data['floor'], $this->auth->require()->id);

        $message = __n(':count room added.|:count rooms added.', count($result['created']));
        if ($result['skipped'] !== []) {
            $message .= ' ' . __('Already existing: :rooms.', ['rooms' => implode(', ', $result['skipped'])]);
        }
        $this->session->flash('success', $message);

        return Response::redirect($this->url->route('manage.rooms.index', ['hotel' => $hotel->id]));
    }

    public function updateStatus(Request $request, string $hotelId, string $roomId): Response
    {
        $hotel = $this->hotel($request);
        $data = $this->validator->validate($request->all(), ['status' => 'required|in:available,maintenance,inactive']);
        $this->inventory->setRoomStatus($hotel->id, (int) $roomId, (string) $data['status'], $this->auth->require()->id);
        $this->session->flash('success', 'Room status updated.');

        return Response::redirect($this->url->route('manage.rooms.index', ['hotel' => $hotel->id]));
    }

    private function hotel(Request $request): Hotel
    {
        return $request->attribute('hotelModel');
    }
}
