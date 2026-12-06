<?php

declare(strict_types=1);

namespace App\Core\Http;

use Closure;

final class Route
{
    private string $regex;

    /**
     * @param list<string> $methods
     * @param array{0: class-string, 1: string}|Closure $handler
     * @param list<string> $middleware
     */
    public function __construct(
        public readonly array $methods,
        public readonly string $path,
        public readonly array|Closure $handler,
        public array $middleware = [],
    ) {
        $pattern = preg_replace('/\{(\w+)\}/', '(?P<$1>[^/]+)', $path);
        $this->regex = '#^' . $pattern . '$#';
    }

    /** Adds middleware to this route only. */
    public function middleware(string ...$middleware): self
    {
        $this->middleware = array_merge($this->middleware, array_values($middleware));

        return $this;
    }

    /** @return array<string, string>|null */
    public function matches(string $path): ?array
    {
        if (!preg_match($this->regex, $path, $matches)) {
            return null;
        }

        return array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
    }
}
