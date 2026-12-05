<?php

declare(strict_types=1);

namespace App\Modules\Payment\Infrastructure;

interface HttpClient
{
    /**
     * @param array<string, string> $headers
     * @return array{status: int, body: string}
     */
    public function request(string $method, string $url, array $headers = [], ?string $body = null): array;
}
