<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Http\Request;
use Tests\Support\AppTestCase;

/** Search-engine tags, robots.txt / sitemap.xml and the production-only behaviour of a live server. */
final class SeoAndDeploymentTest extends AppTestCase
{
    public function testRobotsKeepsStagingOutAndPrivatePagesOutOfLiveSearch(): void
    {
        self::assertStringContainsString("Disallow: /\n", $this->get('/robots.txt')->body(), 'non-production sites are not indexed');

        $this->app->config()->set('app.env', 'production');
        $live = $this->get('/robots.txt')->body();
        self::assertStringContainsString('Disallow: /hotel-booking/admin', $live);
        self::assertStringContainsString('Disallow: /hotel-booking/account', $live);
        self::assertStringContainsString('Sitemap: http://localhost/hotel-booking/sitemap.xml', $live);
    }

    public function testSitemapListsActiveHotelsWithLanguageAlternatesOnly(): void
    {
        $active = $this->factory->hotel();
        $pending = $this->factory->hotel(active: false);

        $xml = $this->get('/sitemap.xml');
        self::assertSame('application/xml; charset=UTF-8', $xml->header('Content-Type'));
        self::assertNotFalse(simplexml_load_string($xml->body()), 'valid XML');
        self::assertStringContainsString('/hotels/' . $active->slug . '</loc>', $xml->body());
        self::assertStringContainsString('/hotels/' . $active->slug . '?lang=ar', $xml->body());
        self::assertStringNotContainsString('/hotels/' . $pending->slug, $xml->body());
    }

    public function testLivePagesCarryCanonicalAndAlternatesWhilePrivatePagesAreNoindex(): void
    {
        $this->app->config()->set('app.env', 'production');
        $hotel = $this->factory->hotel();
        $this->factory->roomType($hotel);

        $page = $this->get('/hotels/' . $hotel->slug)->body();
        self::assertStringContainsString('<link rel="canonical" href="http://localhost/hotel-booking/hotels/' . $hotel->slug . '">', $page);
        self::assertStringContainsString('hreflang="ar" href="http://localhost/hotel-booking/hotels/' . $hotel->slug . '?lang=ar"', $page);
        self::assertStringContainsString('"@type":"Hotel"', $page);
        self::assertStringContainsString('property="og:title"', $page);
        self::assertStringNotContainsString('noindex', $page);

        self::assertStringContainsString('noindex', $this->get('/login')->body());
        self::assertStringContainsString('noindex', $this->get('/this-page-does-not-exist')->body());
    }

    public function testLangParameterPicksTheLanguageAndSwitchingDropsIt(): void
    {
        self::assertStringContainsString('<html lang="ar" dir="rtl">', $this->get('/about', ['lang' => 'ar'])->body());
        self::assertStringContainsString('<html lang="en"', $this->get('/about', ['lang' => 'xx'])->body());

        $switch = $this->post('/locale', ['locale' => 'en', 'redirect' => '/about?lang=ar&x=1']);
        self::assertSame('/hotel-booking/about?x=1', $switch->header('Location'));
    }

    public function testHttpsSiteRedirectsPlainHttpVisits(): void
    {
        $this->app->config()->set('app.url', 'https://nuzul.example');
        $app = $this->app; // nothing has been served yet, so the middleware reads the new URL

        $response = $app->handle(Request::create('GET', '/hotels', ['city' => 'Riyadh']));
        self::assertSame(301, $response->status());
        self::assertSame('https://nuzul.example/hotels?city=Riyadh', $response->header('Location'));

        $secure = $app->handle(Request::create('GET', '/about', [], ['HTTPS' => 'on']));
        self::assertSame(200, $secure->status());
        self::assertStringContainsString('max-age=31536000', (string) $secure->header('Strict-Transport-Security'));
    }

    public function testContactDetailsComeFromConfigurationAndEmptyOnesAreHidden(): void
    {
        $this->app->config()->set('contact.phone', '');
        $this->app->config()->set('contact.email', 'hello@nuzul.example');
        $this->app->config()->set('contact.social', []);

        $page = $this->get('/contact')->body();
        self::assertStringContainsString('mailto:hello@nuzul.example', $page);
        self::assertStringNotContainsString('tel:', $page);
        self::assertStringNotContainsString('href="#" class="d-flex', $page, 'no empty social links');
    }

    public function testUploadsFolderRefusesScripts(): void
    {
        $rules = (string) file_get_contents(dirname(__DIR__, 2) . '/public/uploads/.htaccess');
        self::assertStringContainsString('php', $rules);
        self::assertStringContainsString('Require all denied', $rules);
    }
    public function testMigrationStatusTellsTheDeployScriptWhetherTheDatabaseIsInstalled(): void
    {
        $migrator = $this->app->container()->get(\App\Core\Database\Migrator::class);
        self::assertTrue($migrator->isInstalled());
        self::assertSame([], $migrator->pendingNames(), 'the test schema is fully migrated');

        $this->db->pdo()->exec('RENAME TABLE migrations TO migrations_hidden');
        try {
            self::assertFalse($migrator->isInstalled(), 'a fresh database is left to /install');
        } finally {
            $this->db->pdo()->exec('RENAME TABLE migrations_hidden TO migrations');
        }
    }

    public function testDeployScriptsAreValidBashAndNeverShipSecretsOrUploads(): void
    {
        $root = dirname(__DIR__, 2);
        foreach (['bin/deploy-remote.sh', 'bin/rollback-remote.sh', 'bin/cron.sh'] as $script) {
            exec('bash -n ' . escapeshellarg("{$root}/{$script}") . ' 2>&1', $out, $code);
            self::assertSame(0, $code, $script . ': ' . implode("\n", $out));
        }

        $workflow = (string) file_get_contents($root . '/.github/workflows/deploy.yml');
        self::assertStringContainsString("--exclude=./.env", $workflow);
        self::assertStringContainsString("--exclude='./public/uploads/*'", $workflow);
        self::assertStringContainsString("conclusion == 'success'", $workflow, 'only a green CI run deploys');
    }
}
