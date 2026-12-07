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
        return translator()->money($minorUnits, $currency);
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
    /**
     * Local paths are stored relative to public/ (uploads/... or assets/img/...).
     * Photo-library images (Unsplash) are stored as their base URL and resized by the image CDN.
     */
    function image_url(?string $path, string $fallback = 'assets/img/demo/image_2.jpg', int $width = 1200): string
    {
        $path ??= $fallback;
        if (str_starts_with($path, 'https://images.unsplash.com/')) {
            return $path . (str_contains($path, '?') ? '&' : '?') . 'w=' . $width . '&q=80&auto=format&fit=crop';
        }
        if (str_starts_with($path, 'https://')) {
            return $path;
        }

        return url('/' . ltrim($path, '/'));
    }
}

if (!function_exists('absolute_url')) {
    /** Full address from APP_URL, for canonical links, sharing tags, sitemaps and emails. */
    function absolute_url(string $path = '/'): string
    {
        $base = rtrim((string) app()->config()->get('app.url'), '/');

        return $base . ($path === '/' ? '/' : '/' . ltrim($path, '/'));
    }
}

if (!function_exists('image_srcset')) {
    /**
     * Responsive candidates for a CDN photo so phones get small files and retina screens get sharp ones.
     * Local uploads have a single size, so they return an empty string.
     *
     * @param list<int> $widths
     */
    function image_srcset(?string $path, array $widths = [640, 960, 1440, 2048, 2560]): string
    {
        if ($path === null || !str_starts_with($path, 'https://images.unsplash.com/')) {
            return '';
        }

        return implode(', ', array_map(static fn (int $w) => image_url($path, '', $w) . ' ' . $w . 'w', $widths));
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

        return $message === null ? '' : '<p class="field-error" id="' . e($name) . '-error">' . icon('alert', 14) . e(__($message)) . '</p>';
    }
}

if (!function_exists('invalid')) {
    function invalid(string $name): string
    {
        return error($name) === null ? '' : ' aria-invalid="true" aria-describedby="' . e($name) . '-error"';
    }
}

if (!function_exists('translator')) {
    /** The request's translator; plain English when no application is running (unit tests, CLI tools). */
    function translator(): \App\Core\I18n\Translator
    {
        static $fallback = null;
        if (Application::hasInstance()) {
            return Application::instance()->container()->get(\App\Core\I18n\Translator::class);
        }

        return $fallback ??= new \App\Core\I18n\Translator(dirname(__DIR__, 2) . '/resources/lang');
    }
}

if (!function_exists('__')) {
    /** Translates an English source string into the current locale. @param array<string, mixed> $replace */
    function __(string $key, array $replace = []): string
    {
        return translator()->get($key, $replace);
    }
}

if (!function_exists('__n')) {
    /** Plural-aware translation of an English "singular|plural" pair. @param array<string, mixed> $replace */
    function __n(string $key, int $count, array $replace = []): string
    {
        return translator()->choice($key, $count, $replace);
    }
}

if (!function_exists('locale')) {
    function locale(): string
    {
        return translator()->locale();
    }
}

if (!function_exists('text_dir')) {
    function text_dir(): string
    {
        return translator()->direction();
    }
}

if (!function_exists('fdate')) {
    /** Locale-aware date: month and day names follow the current language. */
    function fdate(\DateTimeInterface|string|null $date, string $format = 'j M Y'): string
    {
        if ($date === null || $date === '') {
            return '';
        }

        return translator()->date(
            is_string($date) ? new \DateTimeImmutable($date) : $date,
            $format,
        );
    }
}
