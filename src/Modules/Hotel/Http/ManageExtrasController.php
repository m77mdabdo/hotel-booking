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
use App\Modules\Hotel\Application\ExtrasService;
use App\Modules\Hotel\Domain\Hotel;
use InvalidArgumentException;

final class ManageExtrasController
{
    public function __construct(
        private readonly View $view,
        private readonly Validator $validator,
        private readonly ExtrasService $extras,
        private readonly UrlGenerator $url,
        private readonly Session $session,
    ) {
    }

    public function index(Request $request, string $hotelId): Response
    {
        $hotel = $this->hotel($request);

        return Response::html($this->view->render('manage/extras', [
            'hotel' => $hotel,
            'role' => $request->attribute('staffRole'),
            'extras' => $this->extras->allForHotel($hotel->id),
            'pricing' => ExtrasService::PRICING,
        ]));
    }

    public function store(Request $request, string $hotelId): Response
    {
        $hotel = $this->hotel($request);
        $data = $this->validator->validate($request->all(), [
            'name' => 'required|string|min:2|max:80',
            'description' => 'nullable|string|max:200',
            'price' => 'required|string|max:12',
            'pricing' => 'required|in:' . implode(',', array_keys(ExtrasService::PRICING)),
        ]);

        try {
            $price = Money::fromDecimal((string) $data['price'], $hotel->currency);
        } catch (InvalidArgumentException) {
            throw ValidationException::withMessage('price', 'Enter a valid price.', $request->all());
        }
        if ($price->amount < 100) {
            throw ValidationException::withMessage('price', 'The price must be at least 1.00.', $request->all());
        }
        if ($this->extras->count($hotel->id) >= ExtrasService::MAX_PER_HOTEL) {
            throw ValidationException::withMessage('name', __('A hotel can offer up to :max services.', ['max' => ExtrasService::MAX_PER_HOTEL]), $request->all());
        }

        $this->extras->create($hotel->id, (string) $data['name'], $data['description'] !== null ? (string) $data['description'] : null, $price->amount, (string) $data['pricing']);
        $this->session->flash('success', __(':name is now offered at checkout.', ['name' => (string) $data['name']]));

        return $this->back($hotel);
    }

    public function toggle(Request $request, string $hotelId, string $id): Response
    {
        $hotel = $this->hotel($request);
        if (!$this->extras->setActive($hotel->id, (int) $id, $request->string('active') === '1')) {
            throw HttpException::notFound();
        }

        return $this->back($hotel);
    }

    public function destroy(Request $request, string $hotelId, string $id): Response
    {
        $hotel = $this->hotel($request);
        if (!$this->extras->delete($hotel->id, (int) $id)) {
            throw HttpException::notFound();
        }
        $this->session->flash('success', 'Service removed. Existing bookings keep it.');

        return $this->back($hotel);
    }

    private function back(Hotel $hotel): Response
    {
        return Response::redirect($this->url->route('manage.extras', ['hotel' => $hotel->id]));
    }

    private function hotel(Request $request): Hotel
    {
        return $request->attribute('hotelModel');
    }
}
