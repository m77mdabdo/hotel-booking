<?php
/**
 * Search and sharing tags for public pages: canonical address, one address per language
 * (?lang=), robots rules for private pages, Open Graph / Twitter cards and optional JSON-LD.
 *
 * @var string $title           full document title
 * @var string $metaDescription
 * @var ?string $ogImage
 * @var ?array<string, mixed> $schema JSON-LD object for this page
 */
$path = $currentPath ?? '/';
$private = preg_match('#^/(login|register|password|account|bookings|book|reviews|invoices|install|notifications|manage|admin|payments)(/|$)#', $path) === 1;
$base = absolute_url($path);
$canonical = ($urlLang ?? null) !== null ? $base . '?lang=' . rawurlencode((string) $urlLang) : $base;
$image = image_url($ogImage ?? null, 'assets/img/demo/image_2.jpg', 1200);
if (!str_starts_with($image, 'http')) {
    // Local file: make the address absolute, as sharing previews require.
    $origin = (string) preg_replace('#^(https?://[^/]+).*$#', '$1', absolute_url('/'));
    $image = $origin . $image;
}
?>
<?php if ($private || !empty($noindex) || app()->config()->get('app.env') !== 'production'): ?>
    <meta name="robots" content="noindex, nofollow">
<?php else: ?>
    <link rel="canonical" href="<?= e($canonical) ?>">
    <?php foreach (array_keys(App\Core\I18n\Translator::LOCALES) as $code): ?>
    <link rel="alternate" hreflang="<?= e($code) ?>" href="<?= e($base . '?lang=' . $code) ?>">
    <?php endforeach ?>
    <link rel="alternate" hreflang="x-default" href="<?= e($base) ?>">
<?php endif ?>
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?= e(__($appName)) ?>">
    <meta property="og:title" content="<?= e($title) ?>">
    <meta property="og:description" content="<?= e($metaDescription) ?>">
    <meta property="og:url" content="<?= e($canonical) ?>">
    <meta property="og:image" content="<?= e($image) ?>">
    <meta property="og:locale" content="<?= locale() === 'ar' ? 'ar_SA' : 'en_US' ?>">
    <meta name="twitter:card" content="summary_large_image">
<?php if (!empty($schema)): ?>
    <script type="application/ld+json"><?= json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php endif ?>
