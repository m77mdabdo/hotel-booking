<?php

declare(strict_types=1);

namespace App\Modules\Hotel\Http;

use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\View\View;
use App\Modules\Hotel\Application\HotelSearch;

final class HomeController
{
    public function __construct(private readonly View $view, private readonly HotelSearch $search)
    {
    }

    public function index(Request $request): Response
    {
        return Response::html($this->view->render('home', [
            'featured' => $this->search->featured(6),
            'cities' => $this->search->cities(),
        ]));
    }
}
