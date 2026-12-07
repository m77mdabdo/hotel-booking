<?php

declare(strict_types=1);

namespace App\Modules\System\Http;

use App\Core\Config;
use App\Core\Database\Connection;
use App\Core\Http\Response;
use App\Core\I18n\Translator;
use App\Modules\Destination\Application\DestinationDirectory;

/**
 * robots.txt and sitemap.xml. Outside production the whole site is kept out of search engines,
 * so a staging copy never competes with the live one.
 */
final class SeoController
{
    /** Pages that are only useful to a signed-in person. */
    private const PRIVATE = ['/account', '/admin', '/manage', '/bookings', '/book/', '/invoices', '/reviews', '/notifications', '/payments', '/install', '/login', '/register', '/password'];

    public function __construct(
        private readonly Config $config,
        private readonly Connection $db,
        private readonly DestinationDirectory $destinations,
    ) {
    }

    public function robots(): Response
    {
        $base = rtrim((string) $this->config->get('app.url'), '/');
        $prefix = (string) parse_url($base, PHP_URL_PATH);

        if ($this->config->get('app.env') !== 'production') {
            $body = "User-agent: *\nDisallow: /\n";
        } else {
            $lines = ['User-agent: *', 'Allow: /'];
            foreach (self::PRIVATE as $path) {
                $lines[] = 'Disallow: ' . $prefix . $path;
            }
            $lines[] = '';
            $lines[] = 'Sitemap: ' . $base . '/sitemap.xml';
            $body = implode("\n", $lines) . "\n";
        }

        return (new Response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']))
            ->withHeader('Cache-Control', 'public, max-age=3600');
    }

    public function sitemap(): Response
    {
        $base = rtrim((string) $this->config->get('app.url'), '/');
        $pages = ['/' => null, '/hotels' => null, '/destinations' => null, '/map' => null, '/offers' => null, '/about' => null, '/help' => null, '/contact' => null, '/legal/terms' => null, '/legal/privacy' => null];

        foreach ($this->destinations->all() as $destination) {
            $pages['/destinations/' . $destination['slug']] = null;
        }
        foreach ($this->db->select("SELECT slug, updated_at FROM hotels WHERE status = 'active' ORDER BY id") as $hotel) {
            $pages['/hotels/' . $hotel['slug']] = substr((string) $hotel['updated_at'], 0, 10) ?: null;
        }

        $xml = ['<?xml version="1.0" encoding="UTF-8"?>', '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">'];
        foreach ($pages as $path => $modified) {
            $loc = $base . ($path === '/' ? '/' : $path);
            $xml[] = '  <url>';
            $xml[] = '    <loc>' . htmlspecialchars($loc, ENT_XML1) . '</loc>';
            if ($modified !== null) {
                $xml[] = '    <lastmod>' . $modified . '</lastmod>';
            }
            foreach (array_keys(Translator::LOCALES) as $code) {
                $xml[] = '    <xhtml:link rel="alternate" hreflang="' . $code . '" href="' . htmlspecialchars($loc . '?lang=' . $code, ENT_XML1) . '"/>';
            }
            $xml[] = '    <xhtml:link rel="alternate" hreflang="x-default" href="' . htmlspecialchars($loc, ENT_XML1) . '"/>';
            $xml[] = '  </url>';
        }
        $xml[] = '</urlset>';

        return (new Response(implode("\n", $xml) . "\n", 200, ['Content-Type' => 'application/xml; charset=UTF-8']))
            ->withHeader('Cache-Control', 'public, max-age=3600');
    }
}
