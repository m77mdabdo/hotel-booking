<?php
$this->layout('layouts/app', ['ogImage' => $destinations[0]['image'] ?? null, 'schema' => [
    '@context' => 'https://schema.org',
    '@type' => 'WebSite',
    'name' => __($appName),
    'url' => absolute_url('/'),
    'potentialAction' => ['@type' => 'SearchAction', 'target' => absolute_url('/hotels') . '?city={city}', 'query-input' => 'required name=city'],
]]);
$heroes = array_slice(array_values(array_filter($destinations, static fn (array $d) => $d['image'] !== null)), 0, 4);
$starTotals = [];
?>
<section class="nz-hero" aria-label="<?= e(__('Hotel stays across Saudi Arabia')) ?>">
    <div class="nz-hero-slides" aria-hidden="true">
        <?php foreach ($heroes as $i => $d): ?>
            <figure class="nz-hero-slide<?= $i === 0 ? ' is-active' : '' ?>" data-caption="<?= e($d['label']) ?>">
                <img src="<?= e(image_url($d['image'], '', 2048)) ?>" srcset="<?= e(image_srcset($d['image'], [1280, 1920, 2560, 3200])) ?>" sizes="100vw" alt="" <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
            </figure>
        <?php endforeach ?>
    </div>
    <div class="nz-hero-shade"></div>
    <div class="container nz-hero-inner">
        <h1><?= e(__('Where will you stay in the kingdom?')) ?></h1>
        <p class="nz-hero-lead"><?= e(__('From capsule rooms near Al Batha to island villas on the Red Sea — compare :hotels hotels in :cities destinations and book in a minute.', ['hotels' => $stats['hotels'], 'cities' => $stats['cities']])) ?></p>
        <p class="nz-hero-caption" aria-live="polite"><span class="fa fa-map-marker"></span> <span data-hero-caption><?= e($heroes[0]['label'] ?? '') ?></span></p>
    </div>
</section>

<?= $this->insert('partials/search-form') ?>
<div class="container"><?= $this->insert('partials/flash') ?></div>

<section class="nz-section">
    <div class="container">
        <header class="nz-head">
            <h2><?= e(__('Destinations')) ?></h2>
            <a href="<?= e(route('destinations.index')) ?>"><?= e(__('All destinations')) ?></a>
        </header>
        <div class="nz-mosaic">
            <?php foreach (array_slice($destinations, 0, 5) as $i => $d): ?>
                <a class="nz-tile<?= $i === 0 ? ' nz-tile-lg' : '' ?> ftco-animate" href="<?= e(route('destinations.show', ['slug' => $d['slug']])) ?>">
                    <img src="<?= e(image_url($d['image'], '', $i === 0 ? 1440 : 800)) ?>" srcset="<?= e(image_srcset($d['image'], $i === 0 ? [960, 1440, 2048] : [640, 960, 1440])) ?>" sizes="<?= $i === 0 ? '50vw' : '25vw' ?>" alt="" loading="lazy">
                    <span class="nz-tile-text">
                        <strong><?= e($d['label']) ?></strong>
                        <span><?= e($d['tagline']) ?></span>
                        <small class="num"><?= e(__n(':count hotel|:count hotels', $d['hotels'])) ?><?= $d['price_from'] !== null ? ' · ' . e(__('from :price', ['price' => money($d['price_from'])])) : '' ?></small>
                    </span>
                </a>
            <?php endforeach ?>
        </div>
    </div>
</section>

<section class="nz-section nz-mapband">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-5 mb-4 mb-lg-0">
                <h2><?= e(__('Pick a place on the map')) ?></h2>
                <p class="nz-lead"><?= e(__('Tap a city to see its best hotels, then narrow them down from one star to seven. Every pin shows real availability and the lowest nightly price.')) ?></p>
                <a class="btn btn-primary px-4 py-3" href="<?= e(route('destinations.map')) ?>"><span class="fa fa-map-o mr-2"></span><?= e(__('Open the map')) ?></a>
            </div>
            <div class="col-lg-7">
                <div class="nz-minimap" data-minimap data-href="<?= e(route('destinations.map')) ?>"
                     data-points="<?= e((string) json_encode(array_map(static fn (array $d) => ['slug' => $d['slug'], 'name' => $d['label'], 'lat' => $d['latitude'], 'lng' => $d['longitude'], 'hotels' => $d['hotels']], $destinations), JSON_UNESCAPED_UNICODE)) ?>"
                     role="img" aria-label="<?= e(__('Map of destinations in Saudi Arabia')) ?>"></div>
            </div>
        </div>
    </div>
</section>

<section class="nz-section">
    <div class="container">
        <header class="nz-head">
            <h2><?= e(__('Stay by hotel class')) ?></h2>
            <p><?= e(__('Official ratings go up to five stars; six and seven stars mark the most exclusive palaces and island resorts.')) ?></p>
        </header>
        <div class="nz-classes">
            <?php foreach ([1, 2, 3, 4, 5, 6, 7] as $s): ?>
                <a class="nz-class" href="<?= e(route('hotels.index', ['stars' => $s])) ?>">
                    <span class="nz-class-num num"><?= $s ?></span>
                    <?= $this->insert('partials/stars', ['count' => $s]) ?>
                    <span class="nz-class-name"><?= e(__([1 => 'Hostels & guesthouses', 2 => 'Budget', 3 => 'Comfort', 4 => 'Upscale', 5 => 'Luxury', 6 => 'Ultra-luxury', 7 => 'Palaces & islands'][$s])) ?></span>
                </a>
            <?php endforeach ?>
        </div>
    </div>
</section>

<section class="nz-section nz-sand">
    <div class="container">
        <header class="nz-head">
            <h2><?= e(__('Hotels guests are booking')) ?></h2>
            <a href="<?= e(route('hotels.index')) ?>"><?= e(__('See all hotels')) ?></a>
        </header>
        <div class="row">
            <?php if ($featured === []): ?>
                <div class="col-12"><div class="empty-state"><h3><?= e(__('No hotels yet')) ?></h3><p class="mb-0"><?= e(__('Hotels appear here once the platform team approves them.')) ?></p></div></div>
            <?php endif ?>
            <?php foreach ($featured as $hotel): ?><?= $this->insert('partials/hotel-card', ['hotel' => $hotel]) ?><?php endforeach ?>
        </div>
    </div>
</section>

<?php if ($offers !== []): ?>
<section class="nz-section">
    <div class="container">
        <header class="nz-head">
            <h2><?= e(__('Offers you can use today')) ?></h2>
            <a href="<?= e(route('pages.offers')) ?>"><?= e(__('All offers')) ?></a>
        </header>
        <div class="row">
            <?php foreach ($offers as $o): ?>
                <div class="col-md-4 mb-3">
                    <div class="nz-offer">
                        <strong class="nz-offer-value"><?= e($o['discount_type'] === 'percent' ? __(':value% off', ['value' => (int) $o['discount_value']]) : __(':amount off', ['amount' => money((int) $o['discount_value'])])) ?></strong>
                        <p><?= e(__((string) $o['description'])) ?></p>
                        <p class="nz-muted small mb-2"><?= e($o['hotel'] ? __('At :hotel', ['hotel' => locale() === 'ar' && !empty($o['hotel_ar']) ? $o['hotel_ar'] : $o['hotel']]) : __('At every hotel on Nuzul')) ?></p>
                        <code class="nz-code" data-copy="<?= e($o['code']) ?>"><?= e($o['code']) ?></code>
                    </div>
                </div>
            <?php endforeach ?>
        </div>
    </div>
</section>
<?php endif ?>

<?php if ($reviews !== []): ?>
<section class="nz-section nz-ink">
    <div class="container">
        <header class="nz-head"><h2><?= e(__('From guests who stayed')) ?></h2><p><?= e(__n('Only guests who completed a stay can review it. :count verified reviews so far.|Only guests who completed a stay can review it. :count verified reviews so far.', $stats['reviews'])) ?></p></header>
        <div class="row">
            <?php foreach ($reviews as $r): ?>
                <div class="col-md-4 mb-4">
                    <blockquote class="nz-quote">
                        <?= $this->insert('partials/stars', ['count' => (int) $r['rating']]) ?>
                        <p class="nz-quote-title"><?= e($r['title']) ?></p>
                        <p><?= e($r['body']) ?></p>
                        <footer><?= e($r['guest']) ?> — <a href="<?= e(route('hotels.show', ['slug' => $r['slug']])) ?>"><?= e(locale() === 'ar' && $r['hotel_ar'] ? $r['hotel_ar'] : $r['hotel']) ?></a></footer>
                    </blockquote>
                </div>
            <?php endforeach ?>
        </div>
    </div>
</section>
<?php endif ?>

<section class="nz-section">
    <div class="container">
        <div class="nz-partner">
            <div>
                <h2><?= e(__('Own or run a hotel?')) ?></h2>
                <p><?= e(__('List it on Nuzul, manage rooms and prices, run the front desk and connect your own systems with webhooks.')) ?></p>
            </div>
            <div class="nz-partner-actions">
                <a href="<?= e(route('manage.hotels.create')) ?>" class="btn btn-primary px-4 py-3"><?= e(__('List your hotel')) ?></a>
                <a href="<?= e(route('pages.about')) ?>" class="btn btn-white border px-4 py-3"><?= e(__('How Nuzul works')) ?></a>
            </div>
        </div>
    </div>
</section>
<?php $this->start('head') ?>
<link rel="stylesheet" href="<?= e(asset('vendor/leaflet/leaflet.css')) ?>">
<?php $this->stop() ?>
<?php $this->start('scripts') ?>
<script src="<?= e(asset('vendor/leaflet/leaflet.js')) ?>"></script>
<script src="<?= e(asset('js/map.js')) ?>"></script>
<?php $this->stop() ?>
