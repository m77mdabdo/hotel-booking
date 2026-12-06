<?php

declare(strict_types=1);

namespace App\Core\Http\Middleware;

use App\Core\Http\HttpException;
use App\Core\Http\ParameterizedMiddleware;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Security\RateLimiter;

/**
 * Route rate limit. Usage: "Throttle:login,5,60" → 5 requests per 60 s per (name, IP, email field).
 */
final class Throttle implements ParameterizedMiddleware
{
    private string $name = 'global';

    private int $maxAttempts = 60;

    private int $decaySeconds = 60;

    public function __construct(private readonly RateLimiter $limiter)
    {
    }

    public function withArguments(array $arguments): static
    {
        $clone = clone $this;
        $clone->name = $arguments[0] ?? 'global';
        $clone->maxAttempts = (int) ($arguments[1] ?? 60);
        $clone->decaySeconds = (int) ($arguments[2] ?? 60);

        return $clone;
    }

    public function process(Request $request, callable $next): Response
    {
        if ($request->isMethod('GET')) {
            return $next($request);
        }

        $key = $this->name . '|' . $request->ip() . '|' . strtolower($request->string('email'));

        if ($this->limiter->hit($key, $this->maxAttempts, $this->decaySeconds)) {
            throw new HttpException(429, '', ['Retry-After' => (string) max(1, $this->limiter->availableIn($key))]);
        }

        return $next($request);
    }
}
