<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Middleware;

use App\Core\Http\HttpException;
use App\Core\Http\Middleware;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Http\UrlGenerator;
use App\Modules\Identity\Contracts\CurrentUser;

final class Authenticate implements Middleware
{
    public function __construct(private readonly CurrentUser $auth, private readonly UrlGenerator $url)
    {
    }

    public function process(Request $request, callable $next): Response
    {
        if ($this->auth->user() !== null) {
            return $next($request);
        }

        if ($request->wantsJson()) {
            throw new HttpException(401, 'Authentication required.');
        }

        $target = $request->isMethod('GET') ? $this->url->to($request->path()) . $this->query($request) : null;

        return Response::redirect($this->url->route('login', $target !== null ? ['redirect' => $target] : []));
    }

    private function query(Request $request): string
    {
        $query = array_filter($request->all(), 'is_scalar');

        return $query === [] ? '' : '?' . http_build_query($query);
    }
}
