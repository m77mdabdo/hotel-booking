<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Http\Middleware\SetLocale;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Modules\Identity\Application\UserRepository;
use Tests\Support\AppTestCase;

final class LocalizationTest extends AppTestCase
{
    public function testEnglishIsTheDefault(): void
    {
        $html = $this->get('/')->body();

        self::assertStringContainsString('<html lang="en" dir="ltr">', $html);
        self::assertStringContainsString('Browse hotels', $html);
        self::assertStringNotContainsString('rtl.css', $html);
    }

    public function testTheChosenLanguageRendersArabicRightToLeft(): void
    {
        $response = $this->inArabic('GET', '/');
        $html = $response->body();

        self::assertStringContainsString('<html lang="ar" dir="rtl">', $html);
        self::assertStringContainsString('تصفّح الفنادق', $html);
        self::assertStringContainsString('css/rtl.css', $html);
        self::assertStringContainsString('English', $html, 'the switch offers the other language');
        self::assertSame('ar', $response->header('Content-Language'));
    }

    public function testBrowserLanguageIsUsedWhenNothingWasChosen(): void
    {
        $response = $this->app->handle(Request::create('GET', '/', [], ['HTTP_ACCEPT_LANGUAGE' => 'ar-SA,ar;q=0.9,en;q=0.8']));

        self::assertStringContainsString('dir="rtl"', $response->body());
    }

    public function testSwitchingLanguageSetsACookieAndReturnsToThePage(): void
    {
        $response = $this->post('/locale', ['locale' => 'ar', 'redirect' => '/hotels?city=Riyadh']);

        $this->assertRedirectContains('/hotels?city=Riyadh', $response);
        self::assertStringContainsString(SetLocale::COOKIE . '=ar', (string) $response->header('Set-Cookie'));
        self::assertStringContainsString('SameSite=Lax', (string) $response->header('Set-Cookie'));
    }

    public function testSwitchIgnoresUnknownLanguagesAndOutsideRedirects(): void
    {
        $unknown = $this->post('/locale', ['locale' => 'xx', 'redirect' => '/hotels']);
        self::assertNull($unknown->header('Set-Cookie'));

        $evil = $this->post('/locale', ['locale' => 'ar', 'redirect' => 'https://evil.example/phish']);
        self::assertStringNotContainsString('evil.example', (string) $evil->header('Location'));
    }

    public function testSignedInUsersKeepTheirLanguageForEmails(): void
    {
        $user = $this->factory->user('sara@example.test');
        $this->actingAs('sara@example.test');

        $this->post('/locale', ['locale' => 'ar']);

        self::assertSame('ar', $this->app->container()->get(UserRepository::class)->findById($user->id)?->locale);
    }

    public function testCitiesCanBeSearchedInArabic(): void
    {
        $this->factory->roomType($this->factory->hotel(null, 'Riyadh'));

        $html = $this->inArabic('GET', '/hotels', ['city' => 'الرياض'])->body();

        self::assertStringContainsString('فنادق الرياض', $html);
        self::assertStringNotContainsString('لا توجد فنادق مطابقة', $html);
    }

    public function testValidationMessagesFollowTheLanguage(): void
    {
        $this->get('/health');
        $token = $this->app->container()->get(\App\Core\Security\Csrf::class)->token();
        $response = $this->inArabic('POST', '/login', ['email' => '', 'password' => '', '_token' => $token]);
        self::assertTrue($response->isRedirect());

        $html = $this->inArabic('GET', '/login')->body();
        self::assertStringContainsString('حقل البريد الإلكتروني مطلوب.', $html);
    }

    public function testEveryInterfaceStringHasAnArabicTranslation(): void
    {
        $catalog = require dirname(__DIR__, 2) . '/resources/lang/ar.php';
        $missing = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(dirname(__DIR__, 2) . '/resources/views'));
        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            preg_match_all("/__n?\\(\\s*'((?:[^'\\\\]|\\\\.)+)'/", (string) file_get_contents($file->getPathname()), $m);
            foreach ($m[1] as $key) {
                $key = stripslashes($key);
                if (!array_key_exists($key, $catalog)) {
                    $missing[] = $key;
                }
            }
        }

        self::assertSame([], array_values(array_unique($missing)), 'Add these lines to resources/lang/ar.php');
    }

    /** @param array<string, mixed> $params */
    private function inArabic(string $method, string $uri, array $params = []): Response
    {
        $isRead = $method === 'GET';

        return $this->app->handle(new Request(
            $method,
            $uri,
            $isRead ? $params : [],
            $isRead ? [] : $params,
            ['REMOTE_ADDR' => '127.0.0.1', 'HTTP_USER_AGENT' => 'test'],
            [SetLocale::COOKIE => 'ar'],
        ));
    }
}
