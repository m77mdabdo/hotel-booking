<?php

declare(strict_types=1);

namespace App\Modules\Hotel\Http;

use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Http\UrlGenerator;
use App\Core\Session\Session;
use App\Core\Validation\Validator;
use App\Core\View\View;
use App\Modules\Hotel\Application\StaffManagement;
use App\Modules\Hotel\Domain\Hotel;
use App\Modules\Hotel\Domain\StaffRole;
use App\Modules\Hotel\Infrastructure\PdoStaffRepository;
use App\Modules\Identity\Contracts\CurrentUser;

final class ManageStaffController
{
    public function __construct(
        private readonly View $view,
        private readonly Validator $validator,
        private readonly CurrentUser $auth,
        private readonly PdoStaffRepository $staff,
        private readonly StaffManagement $management,
        private readonly UrlGenerator $url,
        private readonly Session $session,
    ) {
    }

    public function index(Request $request, string $hotelId): Response
    {
        $hotel = $this->hotel($request);

        return Response::html($this->view->render('manage/staff/index', [
            'hotel' => $hotel,
            'role' => $request->attribute('staffRole'),
            'members' => $this->staff->members($hotel->id),
        ]));
    }

    public function store(Request $request, string $hotelId): Response
    {
        $hotel = $this->hotel($request);
        $data = $this->validator->validate($request->all(), [
            'email' => 'required|email|max:190',
            'role' => 'required|in:manager,receptionist',
        ]);

        $this->management->add($hotel->id, (string) $data['email'], StaffRole::from((string) $data['role']), $this->auth->require()->id);
        $this->session->flash('success', 'Team member added.');

        return Response::redirect($this->url->route('manage.staff.index', ['hotel' => $hotel->id]));
    }

    public function destroy(Request $request, string $hotelId, string $userId): Response
    {
        $hotel = $this->hotel($request);
        $this->management->remove($hotel->id, (int) $userId, $this->auth->require()->id);
        $this->session->flash('success', 'Team member removed.');

        return Response::redirect($this->url->route('manage.staff.index', ['hotel' => $hotel->id]));
    }

    private function hotel(Request $request): Hotel
    {
        return $request->attribute('hotelModel');
    }
}
