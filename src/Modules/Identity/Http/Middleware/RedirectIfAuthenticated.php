<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Middleware;

use App\Core\Http\Middleware;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Http\UrlGenerator;
use App\Modules\Identity\Contracts\CurrentUser;

final class RedirectIfAuthenticated implements Middleware
{
    public function __construct(private readonly CurrentUser $auth, private readonly UrlGenerator $url)
    {
    }

    public function process(Request $request, callable $next): Response
    {
        return $this->auth->user() !== null ? Response::redirect($this->url->route('home')) : $next($request);
    }
}
