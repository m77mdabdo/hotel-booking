<?php

declare(strict_types=1);

use App\Core\Application;
use App\Core\Http\UrlGenerator;
use App\Core\Security\Csrf;
use App\Core\Session\Session;
use App\Core\Support\Money;

if (!function_exists('e')) {
    /** Escape for HTML output. Every dynamic value in a view goes through this. */
    function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('app')) {
    /**
     * @template T of object
     * @param class-string<T>|null $id
     * @return ($id is null ? Application : T)
     */
    function app(?string $id = null): object
    {
        $app = Application::instance();

        return $id === null ? $app : $app->container()->get($id);
    }
}

if (!function_exists('url')) {
    function url(string $path = '/'): string
    {
        return app(UrlGenerator::class)->to($path);
    }
}

if (!function_exists('route')) {
    /** @param array<string, scalar> $params */
    function route(string $name, array $params = []): string
    {
        return app(UrlGenerator::class)->route($name, $params);
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        return app(UrlGenerator::class)->asset($path);
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return app(Csrf::class)->token();
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
    }
}

if (!function_exists('method_field')) {
    function method_field(string $method): string
    {
        return '<input type="hidden" name="_method" value="' . e(strtoupper($method)) . '">';
    }
}

if (!function_exists('old')) {
    function old(string $key, mixed $default = ''): string
    {
        $old = app(Session::class)->getFlash('old', []);

        return (string) (is_array($old) && array_key_exists($key, $old) && is_scalar($old[$key]) ? $old[$key] : $default);
    }
}

if (!function_exists('error')) {
    /** First validation error for a field, or null. */
    function error(string $key): ?string
    {
        $errors = app(Session::class)->getFlash('errors', []);

        return is_array($errors) && isset($errors[$key]) ? (string) $errors[$key] : null;
    }
}

if (!function_exists('money')) {
    function money(int $minorUnits, string $currency = 'SAR'): string
    {
        return (new Money($minorUnits, $currency))->format();
    }
}

if (!function_exists('selected')) {
    function selected(mixed $a, mixed $b): string
    {
        return (string) $a === (string) $b ? ' selected' : '';
    }
}

if (!function_exists('icon')) {
    function icon(string $name, int $size = 16, string $class = 'icon'): string
    {
        return App\Core\View\Icon::svg($name, $size, $class);
    }
}

if (!function_exists('image_url')) {
    /** Paths are stored relative to public/ (uploads/... or assets/img/...). */
    function image_url(?string $path, string $fallback = 'assets/img/demo/image_2.jpg'): string
    {
        return url('/' . ltrim($path ?? $fallback, '/'));
    }
}

if (!function_exists('flash')) {
    function flash(string $key): ?string
    {
        $value = app(Session::class)->getFlash($key);

        return is_string($value) ? $value : null;
    }
}

if (!function_exists('field_error')) {
    /** Inline validation message + aria attributes for a form field. */
    function field_error(string $name): string
    {
        $message = error($name);

        return $message === null ? '' : '<p class="field-error" id="' . e($name) . '-error">' . icon('alert', 14) . e($message) . '</p>';
    }
}

if (!function_exists('invalid')) {
    function invalid(string $name): string
    {
        return error($name) === null ? '' : ' aria-invalid="true" aria-describedby="' . e($name) . '-error"';
    }
}
