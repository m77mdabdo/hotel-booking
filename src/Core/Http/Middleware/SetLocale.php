<?php

declare(strict_types=1);

namespace App\Core\Http\Middleware;

use App\Core\Http\Middleware;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\I18n\Translator;

/**
 * Picks the request language: the visitor's choice (cookie) first, then the browser's
 * Accept-Language, then the configured default. Every response varies on that cookie.
 */
final class SetLocale implements Middleware
{
    public const COOKIE = 'nuzul_locale';

    public function __construct(private readonly Translator $translator)
    {
    }

    public function process(Request $request, callable $next): Response
    {
        $this->translator->setLocale($this->resolve($request));

        $response = $next($request);

        return $response->header('Content-Language') === null
            ? $response->withHeader('Content-Language', $this->translator->locale())
            : $response;
    }

    private function resolve(Request $request): string
    {
        $chosen = $request->cookie(self::COOKIE);
        if (Translator::supports($chosen)) {
            return (string) $chosen;
        }

        foreach (explode(',', (string) $request->header('Accept-Language', '')) as $part) {
            $code = strtolower(substr(trim($part), 0, 2));
            if (Translator::supports($code)) {
                return $code;
            }
        }

        return $this->translator->defaultLocale();
    }
}
