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
}
