<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Middleware;

use App\Core\Http\HttpException;
use App\Core\Http\Middleware;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Modules\Identity\Contracts\CurrentUser;

final class RequirePlatformAdmin implements Middleware
{
    public function __construct(private readonly CurrentUser $auth)
    {
    }

    public function process(Request $request, callable $next): Response
    {
        if ($this->auth->user()?->isPlatformAdmin() !== true) {
            throw HttpException::forbidden();
        }

        return $next($request);
    }
}
