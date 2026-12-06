<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Session\Session;
use Tests\Support\AppTestCase;
use Tests\Support\Factory;

final class AuthFlowTest extends AppTestCase
{
    public function testRegisterLogsTheUserInAndStoresAHashedPassword(): void
    {
        $response = $this->post('/register', [
            'name' => 'Noura Al-Saud',
            'email' => 'Noura@Example.test',
            'password' => 'Strong123',
            'password_confirmation' => 'Strong123',
        ]);

        $this->assertRedirectContains('/hotel-booking/', $response);
        $row = $this->db->selectOne('SELECT email, password_hash FROM users');
        self::assertSame('noura@example.test', $row['email']);
        self::assertTrue(password_verify('Strong123', $row['password_hash']));
        self::assertStringContainsString('Noura', $this->get('/account')->body());
    }

    public function testWeakPasswordsAndDuplicateEmailsAreRejected(): void
    {
        $this->factory->user('taken@example.test');

        $weak = $this->post('/register', ['name' => 'Someone', 'email' => 'new@example.test', 'password' => 'password', 'password_confirmation' => 'password']);
        self::assertTrue($weak->isRedirect());
        self::assertArrayHasKey('password', $this->session()->getFlash('errors'));

        $duplicate = $this->post('/register', ['name' => 'Someone', 'email' => 'TAKEN@example.test', 'password' => 'Strong123', 'password_confirmation' => 'Strong123']);
        self::assertTrue($duplicate->isRedirect());
        self::assertSame(1, (int) $this->db->scalar("SELECT COUNT(*) FROM users WHERE email = 'taken@example.test'"));
    }

    public function testLoginErrorDoesNotRevealWhetherTheEmailExists(): void
    {
        $this->factory->user('real@example.test');

        $this->post('/login', ['email' => 'real@example.test', 'password' => 'Wrong1234']);
        $wrongPassword = $this->session()->getFlash('errors')['email'];
        $this->post('/login', ['email' => 'ghost@example.test', 'password' => 'Wrong1234']);
        $unknownEmail = $this->session()->getFlash('errors')['email'];

        self::assertSame($wrongPassword, $unknownEmail);
    }

    public function testLoginIsRateLimited(): void
    {
        $this->factory->user('target@example.test');
        for ($i = 0; $i < 5; $i++) {
            self::assertSame(302, $this->post('/login', ['email' => 'target@example.test', 'password' => 'guess' . $i])->status());
        }

        $blocked = $this->post('/login', ['email' => 'target@example.test', 'password' => Factory::PASSWORD]);

        self::assertSame(429, $blocked->status());
        self::assertNotNull($blocked->header('Retry-After'));
    }

    public function testLoginRotatesTheCsrfTokenAndLogoutRequiresPost(): void
    {
        $this->factory->user('me@example.test');
        $this->get('/login');
        $before = csrf_token();

        $this->actingAs('me@example.test');

        self::assertNotSame($before, csrf_token());
        self::assertSame(405, $this->get('/logout')->status());
        $this->assertRedirectContains('/hotel-booking/', $this->post('/logout'));
        $this->assertRedirectContains('/login', $this->get('/account'));
    }

    public function testRedirectAfterLoginOnlyAllowsInternalPaths(): void
    {
        $this->factory->user('me@example.test');

        $response = $this->post('/login', ['email' => 'me@example.test', 'password' => Factory::PASSWORD, 'redirect' => 'https://evil.test/phish']);

        self::assertSame('/hotel-booking/', $response->header('Location'));
    }

    private function session(): Session
    {
        return $this->app->container()->get(Session::class);
    }
}
