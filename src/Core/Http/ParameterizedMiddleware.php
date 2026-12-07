<?php

declare(strict_types=1);

namespace App\Core\Http;

interface ParameterizedMiddleware extends Middleware
{
    /** @param list<string> $arguments */
    public function withArguments(array $arguments): static;
}
