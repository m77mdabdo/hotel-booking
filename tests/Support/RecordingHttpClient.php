<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Core\Http\Client\HttpClient;

/** Records outgoing requests and answers with a scripted status (default 200). */
final class RecordingHttpClient implements HttpClient
{
    /** @var list<array{method: string, url: string, headers: array<string, string>, body: ?string}> */
    public array $requests = [];

    public int $status = 200;

    public function request(string $method, string $url, array $headers = [], ?string $body = null): array
    {
        $this->requests[] = compact('method', 'url', 'headers', 'body');

        return ['status' => $this->status, 'body' => '{"ok":true}'];
    }
}
