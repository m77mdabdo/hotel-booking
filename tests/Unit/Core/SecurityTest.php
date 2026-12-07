<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\Cache\ArrayCache;
use App\Core\Security\Csrf;
use App\Core\Security\RateLimiter;
use App\Core\Session\Session;
use App\Core\Support\FrozenClock;
use PHPUnit\Framework\TestCase;

final class SecurityTest extends TestCase
{
    public function testCsrfTokenIsStablePerSessionAndComparedSafely(): void
    {
        $session = new Session();
        $session->useArrayStorage();
        $csrf = new Csrf($session);

        $token = $csrf->token();

        self::assertSame(64, strlen($token));
        self::assertSame($token, $csrf->token());
        self::assertTrue($csrf->isValid($token));
        self::assertFalse($csrf->isValid('x' . substr($token, 1)));
        self::assertFalse($csrf->isValid(null));
    }

    public function testRegeneratingTheSessionRotatesTheCsrfToken(): void
    {
        $session = new Session();
        $session->useArrayStorage();
        $csrf = new Csrf($session);
        $before = $csrf->token();

        $session->regenerate();

        self::assertNotSame($before, $csrf->token());
    }

    public function testRateLimiterBlocksAfterLimitAndResetsAfterWindow(): void
    {
        $clock = new FrozenClock();
        $limiter = new RateLimiter(new ArrayCache($clock));

        for ($i = 0; $i < 5; $i++) {
            self::assertFalse($limiter->hit('login|1.2.3.4', 5, 60));
        }
        self::assertTrue($limiter->hit('login|1.2.3.4', 5, 60));
        self::assertSame(60, $limiter->availableIn('login|1.2.3.4'));

        $clock->travel('+61 seconds');
        self::assertFalse($limiter->hit('login|1.2.3.4', 5, 60));
    }

    public function testFlashDataLivesForExactlyOneFollowingRequest(): void
    {
        $storage = [];
        $session = new Session();
        $session->useArrayStorage($storage);
        $session->flash('success', 'Saved');

        $next = new Session();
        $next->useArrayStorage($storage);
        self::assertSame('Saved', $next->getFlash('success'));

        $after = new Session();
        $after->useArrayStorage($storage);
        self::assertNull($after->getFlash('success'));
    }
}
