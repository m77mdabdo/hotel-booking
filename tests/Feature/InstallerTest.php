<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\Support\AppTestCase;

final class InstallerTest extends AppTestCase
{
    public function testInstallerIsHiddenOutsideLocalEnvironment(): void
    {
        self::assertSame('testing', $this->app->config()->get('app.env'));
        self::assertSame(404, $this->get('/install')->status());
    }

    public function testInstallerLocksItselfOnceAUserExists(): void
    {
        $this->app->config()->set('app.env', 'local');
        self::assertSame(200, $this->get('/install')->status());

        $this->factory->user();

        self::assertSame(404, $this->get('/install')->status());
        self::assertSame(404, $this->post('/install', ['demo' => '1'])->status());
    }

    public function testInstallerRefusesRemoteVisitors(): void
    {
        $this->app->config()->set('app.env', 'local');

        $response = $this->app->handle(\App\Core\Http\Request::create('GET', '/install', [], ['REMOTE_ADDR' => '203.0.113.9']));

        self::assertSame(404, $response->status());
    }
}
