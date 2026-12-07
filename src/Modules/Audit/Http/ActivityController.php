<?php

declare(strict_types=1);

namespace App\Modules\Audit\Http;

use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\View\View;
use App\Modules\Audit\Application\AuditLog;
use App\Modules\Hotel\Domain\Hotel;

final class ActivityController
{
    public function __construct(private readonly View $view, private readonly AuditLog $audit)
    {
    }

    public function index(Request $request, string $hotelId): Response
    {
        /** @var Hotel $hotel */
        $hotel = $request->attribute('hotelModel');

        return Response::html($this->view->render('manage/activity', [
            'hotel' => $hotel,
            'role' => $request->attribute('staffRole'),
            'entries' => $this->audit->forHotel($hotel->id, 100),
        ]));
    }
}
