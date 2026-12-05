<?php

declare(strict_types=1);

namespace App\Core\Http;

use App\Core\Log\Logger;
use App\Core\Session\Session;
use App\Core\Validation\ValidationException;
use App\Core\View\View;
use Throwable;

final class ExceptionHandler
{
    public function __construct(
        private readonly View $view,
        private readonly Session $session,
        private readonly Logger $logger,
        private readonly UrlGenerator $url,
        private readonly bool $debug = false,
    ) {
    }

    public function render(Throwable $e, Request $request): Response
    {
        if ($e instanceof ValidationException) {
            return $this->renderValidation($e, $request);
        }

        $status = $e instanceof HttpException ? $e->status() : 500;
        $headers = $e instanceof HttpException ? $e->headers() : [];

        if ($status >= 500) {
            $this->logger->error($e->getMessage(), [
                'exception' => $e::class,
                'file' => $e->getFile() . ':' . $e->getLine(),
                'path' => $request->path(),
            ]);
        }

        $message = $status >= 500 && !$this->debug ? 'Something went wrong on our side. Please try again.' : $e->getMessage();

        if ($request->wantsJson()) {
            $response = Response::json(['error' => $message], $status);
        } else {
            try {
                $body = $this->view->render('errors/error', [
                    'status' => $status,
                    'message' => $message,
                    'trace' => $this->debug && $status >= 500 ? (string) $e : null,
                ]);
            } catch (Throwable) {
                $body = '<h1>' . $status . '</h1><p>' . htmlspecialchars($message, ENT_QUOTES) . '</p>';
            }
            $response = Response::html($body, $status);
        }

        foreach ($headers as $name => $value) {
            $response = $response->withHeader($name, $value);
        }

        return $response;
    }

    private function renderValidation(ValidationException $e, Request $request): Response
    {
        if ($request->wantsJson()) {
            return Response::json(['errors' => $e->errors()], 422);
        }

        $this->session->flash('errors', $e->errors());
        $this->session->flash('old', $e->oldInput());

        return Response::redirect($e->redirectTo() ?? $this->url->previous($request));
    }
}
