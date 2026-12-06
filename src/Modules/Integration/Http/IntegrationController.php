<?php

declare(strict_types=1);

namespace App\Modules\Integration\Http;

use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Http\UrlGenerator;
use App\Core\Session\Session;
use App\Core\Validation\Validator;
use App\Core\View\View;
use App\Modules\Hotel\Domain\Hotel;
use App\Modules\Integration\Application\WebhookEndpoints;

final class IntegrationController
{
    public function __construct(
        private readonly View $view,
        private readonly Validator $validator,
        private readonly WebhookEndpoints $endpoints,
        private readonly UrlGenerator $url,
        private readonly Session $session,
    ) {
    }

    public function index(Request $request, string $hotelId): Response
    {
        $hotel = $this->hotel($request);

        return Response::html($this->view->render('manage/integrations', [
            'hotel' => $hotel,
            'role' => $request->attribute('staffRole'),
            'endpoints' => $this->endpoints->forHotel($hotel->id),
            'deliveries' => $this->endpoints->deliveries($hotel->id),
            'events' => WebhookEndpoints::EVENTS,
            'newSecret' => $this->session->getFlash('webhook_secret'),
        ]));
    }

    public function store(Request $request, string $hotelId): Response
    {
        $hotel = $this->hotel($request);
        $data = $this->validator->validate($request->all(), ['url' => 'required|string|max:500']);
        $events = array_values(array_filter((array) $request->input('events', []), 'is_string'));

        $created = $this->endpoints->create($hotel->id, (string) $data['url'], $events);
        $this->session->flash('webhook_secret', $created['secret']);
        $this->session->flash('success', 'Endpoint added. Copy the signing secret now — it is shown only once.');

        return $this->back($hotel);
    }

    public function destroy(Request $request, string $hotelId, string $id): Response
    {
        $hotel = $this->hotel($request);
        $this->endpoints->delete($hotel->id, (int) $id);
        $this->session->flash('success', 'Endpoint removed.');

        return $this->back($hotel);
    }

    public function toggle(Request $request, string $hotelId, string $id): Response
    {
        $hotel = $this->hotel($request);
        $this->endpoints->setActive($hotel->id, (int) $id, $request->string('active') === '1');

        return $this->back($hotel);
    }

    public function test(Request $request, string $hotelId, string $id): Response
    {
        $hotel = $this->hotel($request);
        $this->endpoints->sendTest($hotel->id, (int) $id);
        $this->session->flash('success', 'Test event queued. Check the delivery log below.');

        return $this->back($hotel);
    }

    public function redeliver(Request $request, string $hotelId, string $deliveryId): Response
    {
        $hotel = $this->hotel($request);
        $this->endpoints->redeliver($hotel->id, (int) $deliveryId);
        $this->session->flash('success', 'Delivery queued again.');

        return $this->back($hotel);
    }

    private function back(Hotel $hotel): Response
    {
        return Response::redirect($this->url->route('manage.integrations', ['hotel' => $hotel->id]));
    }

    private function hotel(Request $request): Hotel
    {
        return $request->attribute('hotelModel');
    }
}
