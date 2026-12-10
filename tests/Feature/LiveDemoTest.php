<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Identity\Application\Authenticator;
use App\Modules\System\Database\DemoReset;
use Tests\Support\AppTestCase;

/** DEMO_MODE: one-click sign-in to the shared demo accounts, limited in time, off by default. */
final class LiveDemoTest extends AppTestCase
{
    public function testDemoSignInDoesNotExistOutsideDemoMode(): void
    {
        $this->factory->user('owner@nuzul.test');

        self::assertSame(404, $this->post('/demo-login', ['role' => 'owner'])->status());
        self::assertStringNotContainsString('demo-login', $this->get('/login')->body());
    }

    public function testEachRoleSignsInWithOneClickAndLandsOnItsDashboard(): void
    {
        $this->app->config()->set('app.demo', true);
        $owner = $this->factory->user('owner@nuzul.test');

        $page = $this->get('/login')->body();
        self::assertStringContainsString('name="role" value="admin"', $page);
        self::assertStringContainsString('name="role" value="guest"', $page);

        $response = $this->post('/demo-login', ['role' => 'owner']);
        $this->assertRedirectContains('/manage', $response);
        self::assertSame($owner->id, $this->app->container()->get(Authenticator::class)->id());
    }

    public function testUnknownRolesAndMissingCsrfAreRefused(): void
    {
        $this->app->config()->set('app.demo', true);
        $this->factory->user('guest@nuzul.test');

        self::assertSame(404, $this->post('/demo-login', ['role' => 'root'])->status());
        self::assertNotSame(302, $this->post('/demo-login', ['role' => 'guest'], withToken: false)->status());
    }

    public function testDemoSessionEndsAfterTheConfiguredHours(): void
    {
        $this->app->config()->set('app.demo', true);
        $this->app->config()->set('app.demo_session_hours', 12);
        $guest = $this->factory->user('guest@nuzul.test');

        $this->post('/demo-login', ['role' => 'guest']);
        $auth = $this->app->container()->get(Authenticator::class);
        self::assertSame($guest->id, $auth->id());

        $this->clock->travel('+11 hours');
        $auth->refresh();
        self::assertSame($guest->id, $auth->id(), 'still signed in before the limit');

        $this->clock->travel('+2 hours');
        $auth->refresh();
        self::assertNull($auth->id(), 'signed out once the demo session is over');
    }

    public function testResetRefusesToRunOutsideDemoMode(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->app->container()->get(DemoReset::class)->run();
    }
}
