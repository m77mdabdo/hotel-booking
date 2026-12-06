<?php

declare(strict_types=1);

namespace App\Core\Http\Middleware;

use App\Core\Http\ExceptionHandler;
use App\Core\Http\Middleware;
use App\Core\Http\Request;
use App\Core\Http\Response;
use Throwable;

/**
 * Converts exceptions to responses *inside* the pipeline, so error pages still get
 * the session (flash data, current user) and the security headers.
 */
final class RenderExceptions implements Middleware
{
    public function __construct(private readonly ExceptionHandler $handler)
    {
    }

    public function process(Request $request, callable $next): Response
    {
        try {
            return $next($request);
        } catch (Throwable $e) {
            return $this->handler->render($e, $request);
        }
    }
}
