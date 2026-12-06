<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Core\Application;
use App\Core\Database\Connection;
use App\Core\Database\Migrator;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Security\Csrf;
use App\Core\Support\Clock;
use App\Core\Support\FrozenClock;
use App\Modules\Notification\Application\Mailer;
use PHPUnit\Framework\TestCase;

/**
 * Boots the real application against the test database. The schema is migrated once per
 * run; every test starts from empty tables (amenities are reference data and stay).
 */
abstract class AppTestCase extends TestCase
{
    protected const NOW = '2026-03-10 10:00:00';

    private static bool $migrated = false;

    protected Application $app;

    protected FrozenClock $clock;

    protected Connection $db;

    protected FakeMailer $mailer;

    protected Factory $factory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app = TestApplication::create();
        $container = $this->app->container();

        $this->clock = new FrozenClock(static::NOW);
        $container->instance(Clock::class, $this->clock);
        $this->mailer = new FakeMailer();
        $container->instance(Mailer::class, $this->mailer);

        $this->db = $container->get(Connection::class);
        if (!self::$migrated) {
            $migrator = $container->get(Migrator::class);
            $migrator->dropAll();
            $migrator->migrate();
            self::$migrated = true;
        }
        $this->truncate();
        $this->factory = new Factory($this->app);
    }

    protected function get(string $uri, array $query = []): Response
    {
        return $this->app->handle(Request::create('GET', $uri, $query));
    }

    /** POST with a valid CSRF token unless $withToken is false. */
    protected function post(string $uri, array $data = [], bool $withToken = true, array $server = []): Response
    {
        if ($withToken) {
            // Ensure the session has started so a token exists.
            $this->get('/health');
            $data['_token'] = $this->app->container()->get(Csrf::class)->token();
        }

        return $this->app->handle(Request::create('POST', $uri, $data, $server));
    }

    protected function actingAs(string $email, string $password = Factory::PASSWORD): void
    {
        $response = $this->post('/login', ['email' => $email, 'password' => $password]);
        self::assertTrue($response->isRedirect(), 'Login failed for ' . $email);
    }

    protected function assertRedirectContains(string $fragment, Response $response): void
    {
        self::assertTrue($response->isRedirect(), 'Expected a redirect, got ' . $response->status());
        self::assertStringContainsString($fragment, (string) $response->header('Location'));
    }

    private function truncate(): void
    {
        $pdo = $this->db->pdo();
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach (['contact_messages', 'destinations', 'invoices', 'invoice_sequences', 'reviews', 'loyalty_transactions', 'loyalty_accounts', 'promo_redemptions', 'promo_codes', 'booking_extras', 'hotel_extras', 'webhook_deliveries', 'hotel_webhooks', 'webhook_events', 'notifications', 'room_nights', 'payments', 'bookings', 'rooms', 'room_type_amenity', 'room_types', 'hotel_staff', 'hotels', 'users', 'jobs', 'sessions', 'audit_logs'] as $table) {
            $pdo->exec("TRUNCATE TABLE {$table}");
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }
}
