<?php

declare(strict_types=1);

namespace App\Core\Http\Middleware;

use App\Core\Config;
use App\Core\Container;
use App\Core\Http\Middleware;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Session\DatabaseSessionHandler;
use App\Core\Session\Session;

final class StartSession implements Middleware
{
    public function __construct(
        private readonly Session $session,
        private readonly Config $config,
        private readonly Container $container,
    ) {
    }

    public function process(Request $request, callable $next): Response
    {
        if (!$this->session->isStarted()) {
            $driver = (string) $this->config->get('session.driver', 'file');

            if ($driver === 'array') {
                $this->session->useArrayStorage();
            } else {
                if ($driver === 'file') {
                    $path = (string) $this->config->get('session.path');
                    if (!is_dir($path)) {
                        @mkdir($path, 0775, true);
                    }
                    session_save_path($path);
                }
                $this->session->startNative(
                    [
                        'lifetime' => (int) $this->config->get('session.lifetime', 120),
                        'secure' => $request->isSecure(),
                        'name' => (string) $this->config->get('session.cookie', 'nuzul_session'),
                    ],
                    $driver === 'database' ? $this->container->get(DatabaseSessionHandler::class) : null,
                );
            }
        }

        $response = $next($request);

        if (!$request->isMethod('GET')) {
            return $response;
        }

        // Remember the last page so validation errors can redirect back reliably.
        $this->session->put('_previous', $request->path());

        return $response;
    }
}
