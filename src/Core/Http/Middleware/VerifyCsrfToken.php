<?php

declare(strict_types=1);

namespace App\Core\Http\Middleware;

use App\Core\Http\HttpException;
use App\Core\Http\Middleware;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Security\Csrf;

final class VerifyCsrfToken implements Middleware
{
    /** @param list<string> $except Path prefixes that receive server-to-server callbacks. */
    public function __construct(private readonly Csrf $csrf, private readonly array $except = ['/webhooks/'])
    {
    }

    public function process(Request $request, callable $next): Response
    {
        if (in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true) || $this->isExcepted($request->path())) {
            return $next($request);
        }

        $token = $request->input('_token') ?? $request->header('X-CSRF-Token');
        if (!$this->csrf->isValid(is_string($token) ? $token : null)) {
            throw new HttpException(419);
        }

        return $next($request);
    }

    private function isExcepted(string $path): bool
    {
        foreach ($this->except as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
