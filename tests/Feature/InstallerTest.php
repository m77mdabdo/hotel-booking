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

    public function testInstallerAppliesPendingMigrationsOnAnInstalledSite(): void
    {
        $this->app->config()->set('app.env', 'local');
        $this->factory->user();
        $db = $this->app->container()->get(\App\Core\Database\Connection::class);
        $db->pdo()->exec('DROP TABLE webhook_deliveries, hotel_webhooks');
        $db->pdo()->exec("DELETE FROM migrations WHERE migration = '0009_create_hotel_webhooks_tables'");

        $page = $this->get('/install');
        self::assertSame(200, $page->status());
        self::assertStringContainsString('1 update', $page->body());

        $result = $this->post('/install', ['demo' => '1']);
        self::assertSame(200, $result->status());
        self::assertStringContainsString('1 migration(s) applied', $result->body());
        self::assertSame(0, (int) $db->scalar('SELECT COUNT(*) FROM hotel_webhooks'));
        self::assertSame(1, (int) $db->scalar('SELECT COUNT(*) FROM users'), 'demo data is never loaded into an installed site');

        self::assertSame(404, $this->get('/install')->status());
    }

    public function testInstallerOpensForASignedInUserWhenTheSchemaIsBehindTheCode(): void
    {
        $this->app->config()->set('app.env', 'local');
        $this->factory->user('owner@example.test');
        $this->actingAs('owner@example.test');
        $db = $this->app->container()->get(\App\Core\Database\Connection::class);
        $db->pdo()->exec('ALTER TABLE users DROP COLUMN locale');
        $db->pdo()->exec('ALTER TABLE notifications DROP COLUMN params');
        $db->pdo()->exec("DELETE FROM migrations WHERE migration = '0010_add_locale_columns'");

        self::assertSame(200, $this->get('/install')->status());
        self::assertStringContainsString('1 migration(s) applied', $this->post('/install')->body());
        self::assertSame(200, $this->get('/')->status(), 'the site works again after the update');
    }

    private const KEY = 'k3y-for-tests-0123456789abcdef0123456789';

    public function testLiveServerInstallNeedsTheKeyAndCreatesTheAdminWithTheTypedPassword(): void
    {
        $this->app->config()->set('app.env', 'production');
        $this->app->config()->set('app.install_key', self::KEY);
        $remote = ['REMOTE_ADDR' => '203.0.113.9'];

        self::assertSame(404, $this->app->handle(\App\Core\Http\Request::create('GET', '/install', [], $remote))->status(), 'no key');
        self::assertSame(404, $this->app->handle(\App\Core\Http\Request::create('GET', '/install', ['key' => 'wrong'], $remote))->status(), 'wrong key');
        $page = $this->app->handle(\App\Core\Http\Request::create('GET', '/install', ['key' => self::KEY], $remote));
        self::assertSame(200, $page->status());
        self::assertStringContainsString('admin_password', $page->body());

        $weak = $this->post('/install', ['key' => self::KEY, 'admin_name' => 'Mohamed', 'admin_email' => 'owner@site.test', 'admin_password' => 'short', 'admin_password_confirmation' => 'short'], true, $remote);
        self::assertTrue($weak->isRedirect(), 'a weak password is refused');
        self::assertSame(0, (int) $this->db->scalar('SELECT COUNT(*) FROM users'));

        $done = $this->post('/install', ['key' => self::KEY, 'admin_name' => 'Mohamed', 'admin_email' => 'Owner@Site.test', 'admin_password' => 'Strong-Pass-2026', 'admin_password_confirmation' => 'Strong-Pass-2026', 'demo' => '1'], true, $remote);
        self::assertSame(200, $done->status(), $done->body());
        self::assertSame('platform_admin', $this->db->scalar('SELECT role FROM users WHERE email = ?', ['owner@site.test']));
        self::assertGreaterThan(20, (int) $this->db->scalar('SELECT COUNT(*) FROM hotels'), 'the demo catalog is loaded');

        $this->app->config()->set('app.env', 'testing');
        self::assertTrue($this->post('/login', ['email' => 'owner@site.test', 'password' => 'Strong-Pass-2026'])->isRedirect());
        $this->post('/logout');
        $demo = $this->post('/login', ['email' => 'owner@nuzul.test', 'password' => 'Password123']);
        self::assertNull($this->app->container()->get(\App\Modules\Identity\Contracts\CurrentUser::class)->id(), 'demo accounts cannot sign in on a live install');
        self::assertFalse($demo->isRedirect() && str_contains((string) $demo->header('Location'), '/manage'));

        $this->app->config()->set('app.env', 'production');
        self::assertSame(404, $this->app->handle(\App\Core\Http\Request::create('GET', '/install', ['key' => self::KEY], $remote))->status(), 'closed once installed');
    }

    public function testShortKeysNeverOpenTheInstaller(): void
    {
        $this->app->config()->set('app.env', 'production');
        $this->app->config()->set('app.install_key', 'short-key');

        self::assertSame(404, $this->get('/install', ['key' => 'short-key'])->status());
    }
}
