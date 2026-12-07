<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Http\Request;
use Tests\Support\AppTestCase;

final class SecurityTest extends AppTestCase
{
    public function testPostWithoutCsrfTokenIsRejected(): void
    {
        $this->factory->user('me@example.test');

        $response = $this->post('/login', ['email' => 'me@example.test', 'password' => 'Secret123'], withToken: false);

        self::assertSame(419, $response->status());
    }

    public function testSecurityHeadersArePresentEvenOnErrorPages(): void
    {
        foreach (['/', '/does-not-exist'] as $uri) {
            $response = $this->get($uri);
            self::assertSame('nosniff', $response->header('X-Content-Type-Options'), $uri);
            self::assertSame('DENY', $response->header('X-Frame-Options'), $uri);
            self::assertStringContainsString("script-src 'self'", (string) $response->header('Content-Security-Policy'), $uri);
        }
    }

    public function testUserContentIsEscaped(): void
    {
        $owner = $this->factory->user();
        $hotel = $this->factory->hotel($owner);
        $this->db->execute('UPDATE hotels SET name = ? WHERE id = ?', ['<script>alert(1)</script>Evil', $hotel->id]);

        $body = $this->get('/hotels/' . $hotel->slug)->body();

        self::assertStringNotContainsString('<script>alert(1)</script>', $body);
        self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;Evil', $body);
    }

    public function testSqlInjectionAttemptsAreJustData(): void
    {
        $this->factory->roomType($this->factory->hotel(), rooms: 1);

        $response = $this->get('/hotels', ['city' => "Riyadh' OR '1'='1"]);

        self::assertSame(200, $response->status());
        self::assertStringContainsString('No hotels match', $response->body());
    }

    public function testJsonErrorsForApiClients(): void
    {
        $response = $this->app->handle(Request::create('GET', '/nope', [], ['HTTP_ACCEPT' => 'application/json']));

        self::assertSame(404, $response->status());
        self::assertSame('application/json', $response->header('Content-Type'));
    }

    public function testHealthEndpoint(): void
    {
        self::assertSame('{"status":"ok"}', $this->get('/health')->body());
    }
}
