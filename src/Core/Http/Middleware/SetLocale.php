<?php

declare(strict_types=1);

namespace App\Core\Http\Middleware;

use App\Core\Http\Middleware;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\I18n\Translator;

/**
 * Picks the request language: an explicit ?lang= in the URL first (so search engines can index
 * each language at its own address), then the visitor's choice (cookie), then the browser's
 * Accept-Language, then the configured default. Responses vary on that cookie and header.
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
        if ($response->header('Vary') === null) {
            $response = $response->withHeader('Vary', 'Cookie, Accept-Language');
        }

        return $response->header('Content-Language') === null
            ? $response->withHeader('Content-Language', $this->translator->locale())
            : $response;
    }

    private function resolve(Request $request): string
    {
        $inUrl = $request->query('lang');
        if (is_string($inUrl) && Translator::supports($inUrl)) {
            return $inUrl;
        }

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
