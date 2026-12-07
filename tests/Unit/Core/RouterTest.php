<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\Http\HttpException;
use App\Core\Http\Router;
use PHPUnit\Framework\TestCase;

final class RouterTest extends TestCase
{
    private Router $router;

    protected function setUp(): void
    {
        $this->router = new Router();
        $this->router->get('/hotels/{slug}', fn () => null, 'hotels.show');
        $this->router->group('/manage', ['Auth'], function (Router $r): void {
            $r->post('/hotels/{hotel}/rooms', fn () => null, 'rooms.store')->middleware('Policy');
        });
    }

    public function testMatchesParametersAndMiddleware(): void
    {
        [$route, $params] = $this->router->match('POST', '/manage/hotels/7/rooms');

        self::assertSame(['hotel' => '7'], $params);
        self::assertSame(['Auth', 'Policy'], $route->middleware);
    }

    public function testUnknownPathIs404(): void
    {
        try {
            $this->router->match('GET', '/nope');
            self::fail('Expected 404');
        } catch (HttpException $e) {
            self::assertSame(404, $e->status());
        }
    }

    public function testWrongMethodIs405WithAllowHeader(): void
    {
        try {
            $this->router->match('DELETE', '/hotels/abc');
            self::fail('Expected 405');
        } catch (HttpException $e) {
            self::assertSame(405, $e->status());
            self::assertSame('GET, HEAD', $e->headers()['Allow']);
        }
    }

    public function testBuildsUrlsAndAppendsExtraParamsAsQuery(): void
    {
        self::assertSame('/hotels/najd?guests=2', $this->router->path('hotels.show', ['slug' => 'najd', 'guests' => 2]));
        self::assertSame('/hotels/a%20b', $this->router->path('hotels.show', ['slug' => 'a b']));
    }

    public function testParametersDoNotCrossSlashes(): void
    {
        $this->expectException(HttpException::class);
        $this->router->match('GET', '/hotels/a/b');
    }
}
