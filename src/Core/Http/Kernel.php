<?php

declare(strict_types=1);

namespace App\Core\Http;

use App\Core\Container;
use Closure;
use RuntimeException;
use Throwable;

/**
 * Turns a Request into a Response: global middleware → route match → route middleware → controller.
 */
final class Kernel
{
    /** @param list<string> $globalMiddleware */
    public function __construct(
        private readonly Container $container,
        private readonly Router $router,
        private readonly ExceptionHandler $exceptions,
        private readonly array $globalMiddleware = [],
    ) {
    }

    public function handle(Request $request): Response
    {
        try {
            return $this->pipeline($this->globalMiddleware, $request, function (Request $request): Response {
                [$route, $params] = $this->router->match($request->method(), $request->path());
                foreach ($params as $key => $value) {
                    $request->setAttribute($key, $value);
                }

                return $this->pipeline(
                    $route->middleware,
                    $request,
                    fn (Request $request): Response => $this->callHandler($route->handler, $request, $params),
                );
            });
        } catch (Throwable $e) {
            return $this->exceptions->render($e, $request);
        }
    }

    /**
     * @param list<string> $middleware
     * @param Closure(Request): Response $destination
     */
    private function pipeline(array $middleware, Request $request, Closure $destination): Response
    {
        $next = $destination;
        foreach (array_reverse($middleware) as $definition) {
            $instance = $this->resolveMiddleware($definition);
            $next = static fn (Request $request): Response => $instance->process($request, $next);
        }

        return $next($request);
    }

    private function resolveMiddleware(string $definition): Middleware
    {
        [$class, $args] = array_pad(explode(':', $definition, 2), 2, null);
        $instance = $this->container->get($class);

        if (!$instance instanceof Middleware) {
            throw new RuntimeException("[{$class}] is not a middleware.");
        }

        if ($args !== null) {
            if (!$instance instanceof ParameterizedMiddleware) {
                throw new RuntimeException("[{$class}] does not accept arguments.");
            }
            $instance = $instance->withArguments(explode(',', $args));
        }

        return $instance;
    }

    /**
     * @param array{0: class-string, 1: string}|Closure $handler
     * @param array<string, string> $params
     */
    private function callHandler(array|Closure $handler, Request $request, array $params): Response
    {
        if ($handler instanceof Closure) {
            $result = $handler($request, ...array_values($params));
        } else {
            [$class, $method] = $handler;
            $controller = $this->container->get($class);
            $result = $controller->{$method}($request, ...array_values($params));
        }

        if (!$result instanceof Response) {
            throw new RuntimeException('Controllers must return a Response.');
        }

        return $result;
    }
}
