<?php

declare(strict_types=1);

namespace App\Core\Http\Middleware;

use App\Core\Http\Middleware;
use App\Core\Http\Request;
use App\Core\Http\Response;

final class SecurityHeaders implements Middleware
{
    public function __construct(private readonly bool $https = false)
    {
    }

    public function process(Request $request, callable $next): Response
    {
        $response = $next($request);

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
            'Content-Security-Policy' => implode('; ', [
                "default-src 'self'",
                "img-src 'self' data: https:",
                "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com", // scripts stay strict; inline styles carry no script
                "font-src 'self' https://fonts.gstatic.com",
                "script-src 'self'",
                "form-action 'self' https://www.sandbox.paypal.com https://www.paypal.com",
                "frame-ancestors 'none'",
                "base-uri 'self'",
            ]),
        ];

        if ($this->https) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }

        foreach ($headers as $name => $value) {
            if ($response->header($name) === null) {
                $response = $response->withHeader($name, $value);
            }
        }

        return $response;
    }
}
