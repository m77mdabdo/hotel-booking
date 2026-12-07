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
        // The installer must open even when the code is newer than the database schema
        // (reading the signed-in user could hit a column a pending migration adds).
        $user = $request->path() === '/install' ? null : $this->auth->user();
        $request->setAttribute('user', $user);
        $this->view->share('currentUser', $user);
        $this->view->share('currentPath', $request->path());
        $this->view->share('currentUrl', url($request->isMethod('GET') ? $request->fullPath() : $request->path()));
        $this->view->share('urlLang', is_string($request->query('lang')) ? $request->query('lang') : null);

        return $next($request);
    }
}
