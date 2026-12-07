<?php

declare(strict_types=1);

namespace App\Core\Http\Middleware;

use App\Core\Http\Middleware;
use App\Core\Http\Request;
use App\Core\Http\Response;

/**
 * When the site lives at an https:// APP_URL, a plain-http visit is sent to the same page over https
 * (301), so the session cookie never travels unencrypted. Local http setups are left alone.
 */
final class ForceHttps implements Middleware
{
    public function __construct(private readonly string $appUrl)
    {
    }

    public function process(Request $request, callable $next): Response
    {
        if (!str_starts_with($this->appUrl, 'https://') || $request->isSecure()) {
            return $next($request);
        }

        $target = rtrim($this->appUrl, '/') . ($request->isMethod('GET') ? $request->fullPath() : $request->path());

        return Response::redirect($target, 301);
    }
}
