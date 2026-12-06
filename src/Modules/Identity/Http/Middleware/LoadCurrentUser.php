<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Middleware;

use App\Core\Http\Middleware;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\View\View;
use App\Modules\Identity\Contracts\CurrentUser;

/** Global: makes the signed-in user available to every view as $currentUser. */
final class LoadCurrentUser implements Middleware
{
    public function __construct(private readonly CurrentUser $auth, private readonly View $view)
    {
    }

    public function process(Request $request, callable $next): Response
    {
        $user = $this->auth->user();
        $request->setAttribute('user', $user);
        $this->view->share('currentUser', $user);
        $this->view->share('currentPath', $request->path());
        $this->view->share('currentUrl', url($request->isMethod('GET') ? $request->fullPath() : $request->path()));

        return $next($request);
    }
}
