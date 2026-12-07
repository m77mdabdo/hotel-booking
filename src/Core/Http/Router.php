<?php

declare(strict_types=1);

namespace App\Core\Http;

use Closure;
use InvalidArgumentException;

/**
 * Path router with {param} placeholders, named routes and per-route middleware.
 * Middleware entries are class names, optionally with arguments: "Throttle:login,5,60".
 */
final class Router
{
    /** @var list<Route> */
    private array $routes = [];

    /** @var array<string, Route> */
    private array $named = [];

    private string $groupPrefix = '';

    /** @var list<string> */
    private array $groupMiddleware = [];

    /** @param array{0: class-string, 1: string}|Closure $handler */
    public function get(string $path, array|Closure $handler, ?string $name = null): Route
    {
        return $this->add(['GET', 'HEAD'], $path, $handler, $name);
    }

    /** @param array{0: class-string, 1: string}|Closure $handler */
    public function post(string $path, array|Closure $handler, ?string $name = null): Route
    {
        return $this->add(['POST'], $path, $handler, $name);
    }

    /** @param array{0: class-string, 1: string}|Closure $handler */
    public function put(string $path, array|Closure $handler, ?string $name = null): Route
    {
        return $this->add(['PUT'], $path, $handler, $name);
    }

    /** @param array{0: class-string, 1: string}|Closure $handler */
    public function delete(string $path, array|Closure $handler, ?string $name = null): Route
    {
        return $this->add(['DELETE'], $path, $handler, $name);
    }

    /**
     * @param list<string> $middleware
     * @param Closure(Router): void $routes
     */
    public function group(string $prefix, array $middleware, Closure $routes): void
    {
        $previousPrefix = $this->groupPrefix;
        $previousMiddleware = $this->groupMiddleware;

        $this->groupPrefix = $previousPrefix . '/' . trim($prefix, '/');
        $this->groupMiddleware = array_merge($previousMiddleware, $middleware);

        try {
            $routes($this);
        } finally {
            $this->groupPrefix = $previousPrefix;
            $this->groupMiddleware = $previousMiddleware;
        }
    }

    /**
     * @param list<string> $methods
     * @param array{0: class-string, 1: string}|Closure $handler
     */
    public function add(array $methods, string $path, array|Closure $handler, ?string $name = null): Route
    {
        $fullPath = '/' . trim($this->groupPrefix . '/' . trim($path, '/'), '/');
        $route = new Route($methods, $fullPath, $handler, $this->groupMiddleware);
        $this->routes[] = $route;

        if ($name !== null) {
            if (isset($this->named[$name])) {
                throw new InvalidArgumentException("Route name [{$name}] is already registered.");
            }
            $this->named[$name] = $route;
        }

        return $route;
    }

    /** @return array{0: Route, 1: array<string, string>} */
    public function match(string $method, string $path): array
    {
        $path = '/' . trim($path, '/');
        $allowed = [];

        foreach ($this->routes as $route) {
            $params = $route->matches($path);
            if ($params === null) {
                continue;
            }
            if (in_array($method, $route->methods, true)) {
                return [$route, $params];
            }
            $allowed = array_merge($allowed, $route->methods);
        }

        if ($allowed !== []) {
            throw new HttpException(405, '', ['Allow' => implode(', ', array_unique($allowed))]);
        }

        throw HttpException::notFound();
    }

    /** @param array<string, scalar> $params */
    public function path(string $name, array $params = []): string
    {
        $route = $this->named[$name] ?? throw new InvalidArgumentException("Route [{$name}] is not defined.");

        $path = preg_replace_callback('/\{(\w+)\}/', static function (array $m) use (&$params, $name): string {
            if (!array_key_exists($m[1], $params)) {
                throw new InvalidArgumentException("Missing parameter [{$m[1]}] for route [{$name}].");
            }
            $value = rawurlencode((string) $params[$m[1]]);
            unset($params[$m[1]]);

            return $value;
        }, $route->path);

        return $params === [] ? (string) $path : $path . '?' . http_build_query($params);
    }

    /** @return list<Route> */
    public function routes(): array
    {
        return $this->routes;
    }
}
