<?php

declare(strict_types=1);

namespace App\Modules\Promotion\Http;

use App\Core\Http\HttpException;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Http\UrlGenerator;
use App\Core\Session\Session;
use App\Core\Validation\Validator;
use App\Core\View\View;
use App\Modules\Identity\Contracts\CurrentUser;
use App\Modules\Promotion\Application\LoyaltyService;
use App\Modules\Promotion\Application\PromoCodeAdmin;
use App\Modules\Promotion\Contracts\LoyaltyWallet;

/** Promo codes for one hotel (managers) or for the whole platform (platform admins), and the guest's points page. */
final class PromotionController
{
    private const RULES = [
        'code' => 'required|string|max:40',
        'description' => 'nullable|string|max:150',
        'discount_type' => 'required|in:percent,fixed',
        'discount_value' => 'required|numeric|between:0.01,100000',
        'max_discount' => 'nullable|numeric|between:1,100000',
        'min_nights' => 'nullable|integer|between:1,30',
        'starts_on' => 'nullable|date',
        'ends_on' => 'nullable|date',
        'max_uses' => 'nullable|integer|between:1,1000000',
        'max_uses_per_user' => 'nullable|integer|between:1,100',
    ];

    public function __construct(
        private readonly View $view,
        private readonly Validator $validator,
        private readonly PromoCodeAdmin $codes,
        private readonly LoyaltyService $loyalty,
        private readonly CurrentUser $auth,
        private readonly UrlGenerator $url,
        private readonly Session $session,
    ) {
    }

    public function hotelIndex(Request $request, string $hotelId): Response
    {
        $hotel = $request->attribute('hotelModel');

        return Response::html($this->view->render('manage/promotions', [
            'hotel' => $hotel,
            'role' => $request->attribute('staffRole'),
            'codes' => $this->codes->list($hotel->id),
            'action' => $this->url->route('manage.promotions.store', ['hotel' => $hotel->id]),
            'toggleRoute' => fn (int $id) => $this->url->route('manage.promotions.toggle', ['hotel' => $hotel->id, 'id' => $id]),
        ]));
    }

    public function hotelStore(Request $request, string $hotelId): Response
    {
        $hotel = $request->attribute('hotelModel');
        $data = $this->validator->validate($request->all(), self::RULES);
        $this->codes->create($hotel->id, $data, $this->auth->require()->id);
        $this->session->flash('success', __('Code :code is live.', ['code' => strtoupper((string) $data['code'])]));

        return Response::redirect($this->url->route('manage.promotions', ['hotel' => $hotel->id]));
    }

    public function hotelToggle(Request $request, string $hotelId, string $id): Response
    {
        $hotel = $request->attribute('hotelModel');
        if (!$this->codes->setActive($hotel->id, (int) $id, $request->string('active') === '1')) {
            throw HttpException::notFound();
        }

        return Response::redirect($this->url->route('manage.promotions', ['hotel' => $hotel->id]));
    }

    public function adminIndex(Request $request): Response
    {
        return Response::html($this->view->render('admin/promotions', [
            'codes' => $this->codes->list(null),
            'action' => $this->url->route('admin.promotions.store'),
            'toggleRoute' => fn (int $id) => $this->url->route('admin.promotions.toggle', ['id' => $id]),
        ]));
    }

    public function adminStore(Request $request): Response
    {
        $data = $this->validator->validate($request->all(), self::RULES);
        $this->codes->create(null, $data, $this->auth->require()->id);
        $this->session->flash('success', __('Code :code is live.', ['code' => strtoupper((string) $data['code'])]));

        return Response::redirect($this->url->route('admin.promotions'));
    }

    public function adminToggle(Request $request, string $id): Response
    {
        if (!$this->codes->setActive(null, (int) $id, $request->string('active') === '1')) {
            throw HttpException::notFound();
        }

        return Response::redirect($this->url->route('admin.promotions'));
    }

    public function rewards(Request $request): Response
    {
        $user = $this->auth->require();

        return Response::html($this->view->render('account/rewards', [
            'balance' => $this->loyalty->balance($user->id),
            'lifetime' => $this->loyalty->lifetimeEarned($user->id),
            'history' => $this->loyalty->history($user->id),
            'pointValue' => LoyaltyWallet::POINT_VALUE,
            'minRedeem' => LoyaltyWallet::MIN_REDEEM,
        ]));
    }
}
