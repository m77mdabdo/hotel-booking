<?php

declare(strict_types=1);

namespace App\Core\Http;

final class UrlGenerator
{
    private string $basePath;

    public function __construct(private readonly Router $router, private readonly string $appUrl)
    {
        $this->basePath = rtrim((string) parse_url($appUrl, PHP_URL_PATH), '/');
    }

    public function basePath(): string
    {
        return $this->basePath;
    }

    /** Path relative to the app root, e.g. "/hotels" → "/hotel-booking/hotels". */
    public function to(string $path = '/'): string
    {
        return $this->basePath . '/' . ltrim($path, '/');
    }

    /** @param array<string, scalar> $params */
    public function route(string $name, array $params = []): string
    {
        return $this->to($this->router->path($name, $params));
    }

    public function asset(string $path): string
    {
        $file = dirname(__DIR__, 3) . '/public/assets/' . ltrim($path, '/');
        $version = is_file($file) ? '?v=' . substr(md5((string) filemtime($file)), 0, 8) : '';

        return $this->to('/assets/' . ltrim($path, '/')) . $version;
    }

    /** Same-origin referer, or the home page — never an external URL (open-redirect safe). */
    public function previous(Request $request): string
    {
        $referer = $request->header('Referer');
        if ($referer !== null) {
            $refererHost = parse_url($referer, PHP_URL_HOST);
            $appHost = parse_url($this->appUrl, PHP_URL_HOST);
            if ($refererHost === null || $refererHost === $appHost || $refererHost === ($request->header('Host') ?? '')) {
                $path = (string) parse_url($referer, PHP_URL_PATH);
                $query = parse_url($referer, PHP_URL_QUERY);

                return $path . ($query ? '?' . $query : '');
            }
        }

        return $this->to('/');
    }

    /** Only allows internal paths for ?redirect= style parameters. */
    public function safeInternal(?string $target, string $fallback): string
    {
        if ($target === null || $target === '' || !str_starts_with($target, '/') || str_starts_with($target, '//')) {
            return $fallback;
        }

        return str_starts_with($target, $this->basePath . '/') || $this->basePath === '' ? $target : $this->to($target);
    }
}
