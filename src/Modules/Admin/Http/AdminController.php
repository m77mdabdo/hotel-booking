<?php

declare(strict_types=1);

namespace App\Modules\Admin\Http;

use App\Core\Http\HttpException;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Http\UrlGenerator;
use App\Core\Session\Session;
use App\Core\Support\Clock;
use App\Core\Validation\Validator;
use App\Core\View\View;
use App\Modules\Booking\Contracts\PlatformStats;
use App\Modules\Hotel\Contracts\HotelAdministration;
use App\Modules\Hotel\Domain\HotelStatus;
use App\Modules\Identity\Contracts\CurrentUser;
use App\Modules\Identity\Contracts\UserAdministration;
use App\Modules\Payment\Contracts\PaymentAdministration;

final class AdminController
{
    private const PAGE_SIZE = 25;

    public function __construct(
        private readonly View $view,
        private readonly Validator $validator,
        private readonly CurrentUser $auth,
        private readonly HotelAdministration $hotels,
        private readonly UserAdministration $users,
        private readonly PlatformStats $stats,
        private readonly UrlGenerator $url,
        private readonly Session $session,
        private readonly Clock $clock,
        private readonly PaymentAdministration $payments,
    ) {
    }

    public function dashboard(Request $request): Response
    {
        return Response::html($this->view->render('admin/dashboard', [
            'hotelCounts' => $this->hotels->countByStatus(),
            'userCount' => $this->users->count(),
            'stats' => $this->stats->last30Days($this->clock->now()),
            'pendingHotels' => $this->hotels->list(HotelStatus::Pending->value, null, 10),
        ]));
    }

    public function hotels(Request $request): Response
    {
        $status = HotelStatus::tryFrom($request->string('status'))?->value;
        $before = filter_var($request->query('before'), FILTER_VALIDATE_INT);
        $list = $this->hotels->list($status, $before !== false ? (int) $before : null, self::PAGE_SIZE + 1);
        $hasMore = count($list) > self::PAGE_SIZE;
        $list = array_slice($list, 0, self::PAGE_SIZE);

        return Response::html($this->view->render('admin/hotels', [
            'hotels' => $list,
            'status' => $status,
            'next' => $hasMore ? $list[array_key_last($list)]->id : null,
        ]));
    }

    public function updateHotelStatus(Request $request, string $hotelId): Response
    {
        $data = $this->validator->validate($request->all(), ['status' => 'required|in:pending,active,suspended']);
        $hotel = $this->hotels->changeStatus((int) $hotelId, HotelStatus::from((string) $data['status']), $this->auth->require()->id)
            ?? throw HttpException::notFound();
        $this->session->flash('success', __(':hotel is now :status.', ['hotel' => $hotel->name, 'status' => __(HotelStatus::from((string) $data['status'])->label())]));

        return Response::redirect($this->url->previous($request));
    }

    public function users(Request $request): Response
    {
        $before = filter_var($request->query('before'), FILTER_VALIDATE_INT);
        $search = mb_substr($request->string('q'), 0, 100);
        $list = $this->users->list($before !== false ? (int) $before : null, self::PAGE_SIZE + 1, $search);
        $hasMore = count($list) > self::PAGE_SIZE;
        $list = array_slice($list, 0, self::PAGE_SIZE);

        return Response::html($this->view->render('admin/users', [
            'users' => $list,
            'q' => $search,
            'next' => $hasMore ? $list[array_key_last($list)]->id : null,
        ]));
    }

    public function updateUserStatus(Request $request, string $userId): Response
    {
        $data = $this->validator->validate($request->all(), ['active' => 'required|in:0,1']);
        if ((int) $userId === $this->auth->require()->id) {
            $this->session->flash('error', 'You cannot deactivate your own account.');

            return Response::redirect($this->url->route('admin.users'));
        }

        $this->users->setActive((int) $userId, $data['active'] === '1');
        $this->session->flash('success', __($data['active'] === '1' ? 'User activated.' : 'User deactivated.'));

        return Response::redirect($this->url->previous($request));
    }

    public function payments(Request $request): Response
    {
        $before = filter_var($request->query('before'), FILTER_VALIDATE_INT);
        $list = $this->payments->recentPayments($before !== false ? (int) $before : null, self::PAGE_SIZE + 1);
        $hasMore = count($list) > self::PAGE_SIZE;
        $list = array_slice($list, 0, self::PAGE_SIZE);

        return Response::html($this->view->render('admin/payments', [
            'payments' => $list,
            'next' => $hasMore ? (int) $list[array_key_last($list)]['id'] : null,
        ]));
    }

    public function webhooks(Request $request): Response
    {
        $status = in_array($request->string('status'), ['received', 'processed', 'ignored', 'failed'], true) ? $request->string('status') : null;
        $before = filter_var($request->query('before'), FILTER_VALIDATE_INT);
        $list = $this->payments->recentWebhookEvents($status, $before !== false ? (int) $before : null, self::PAGE_SIZE + 1);
        $hasMore = count($list) > self::PAGE_SIZE;
        $list = array_slice($list, 0, self::PAGE_SIZE);

        return Response::html($this->view->render('admin/webhooks', [
            'events' => $list,
            'status' => $status,
            'next' => $hasMore ? (int) $list[array_key_last($list)]['id'] : null,
        ]));
    }

    public function retryWebhook(Request $request, string $id): Response
    {
        $this->payments->retryWebhookEvent((int) $id);
        $this->session->flash('success', 'Webhook event queued for processing.');

        return Response::redirect($this->url->route('admin.webhooks'));
    }
}
