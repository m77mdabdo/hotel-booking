<?php
$this->layout('layouts/app', ['title' => $destination['label'], 'description' => $destination['tagline'], 'ogImage' => $destination['image']]);
$mapHotels = array_map(static fn (array $h) => [
    'name' => $h['name'], 'stars' => $h['stars'], 'rating' => $h['rating'], 'lat' => $h['latitude'], 'lng' => $h['longitude'],
    'price' => $h['price_from'] !== null ? money($h['price_from'], $h['currency']) : null,
    'image' => $h['image'] !== null ? image_url($h['image'], '', 480) : null,
    'url' => route('hotels.show', ['slug' => $h['slug']]),
], $hotels);
?>
<?= $this->insert('partials/page-hero', ['heading' => $destination['label'], 'crumb' => __('Destinations'), 'image' => $destination['image'], 'sub' => $destination['tagline']]) ?>
<section class="nz-section pb-0">
    <div class="container">
        <div class="row">
            <div class="col-lg-7 mb-4">
                <p class="nz-lead"><?= e($destination['description']) ?></p>
                <?php if ($destination['highlights'] !== []): ?>
                    <h2 class="nz-h3"><?= e(__('Worth planning around')) ?></h2>
                    <ul class="nz-highlights">
                        <?php foreach ($destination['highlights'] as $h): ?><li><?= e(__($h)) ?></li><?php endforeach ?>
                    </ul>
                <?php endif ?>
            </div>
            <div class="col-lg-5 mb-4">
                <div class="nz-citymap" data-city-map data-center="<?= e((string) json_encode([$destination['latitude'], $destination['longitude']])) ?>"
                     data-hotels="<?= e((string) json_encode($mapHotels, JSON_UNESCAPED_UNICODE)) ?>" role="img" aria-label="<?= e(__('Map of hotels in :city', ['city' => $destination['label']])) ?>"></div>
            </div>
        </div>
    </div>
</section>

<section class="nz-section" id="hotels">
    <div class="container">
        <header class="nz-head">
            <h2><?= e(__('Hotels in :city', ['city' => $destination['label']])) ?></h2>
        </header>
        <nav class="nz-starbar" aria-label="<?= e(__('Filter by hotel class')) ?>">
            <a href="<?= e(route('destinations.show', ['slug' => $destination['slug']])) ?>#hotels"<?= $stars === null ? ' aria-current="true"' : '' ?>><?= e(__('All')) ?> <span class="num"><?= array_sum($starCounts) ?></span></a>
            <?php foreach ($starCounts as $s => $n): ?>
                <?php if ($n === 0): ?>
                    <span class="is-empty" aria-disabled="true"><?= $s ?> <i class="fa fa-star"></i> <span class="num">0</span></span>
                <?php else: ?>
                    <a href="<?= e(route('destinations.show', ['slug' => $destination['slug'], 'stars' => $s])) ?>#hotels"<?= $stars === $s ? ' aria-current="true"' : '' ?>><?= $s ?> <i class="fa fa-star"></i> <span class="num"><?= $n ?></span></a>
                <?php endif ?>
            <?php endforeach ?>
        </nav>
        <?php if ($hotels === []): ?>
            <div class="empty-state"><h3><?= e(__('No hotels in this class yet')) ?></h3><p class="mb-0"><?= e(__('Try another class, or see all hotels in :city.', ['city' => $destination['label']])) ?></p></div>
        <?php else: ?>
            <div class="nz-list">
                <?php foreach ($hotels as $h): ?>
                    <a class="nz-row ftco-animate" href="<?= e(route('hotels.show', ['slug' => $h['slug']])) ?>">
                        <img src="<?= e(image_url($h['image'], 'assets/img/demo/image_2.jpg', 720)) ?>" srcset="<?= e(image_srcset($h['image'], [480, 720, 1080])) ?>" sizes="(min-width: 992px) 25vw, 50vw" alt="" loading="lazy">
                        <span class="nz-row-body">
                            <?= $this->insert('partials/stars', ['count' => $h['stars'], 'label' => true]) ?>
                            <strong><?= e($h['name']) ?></strong>
                            <span class="nz-muted"><?= e(__($h['district'] ?? '')) ?></span>
                        </span>
                        <span class="nz-row-side">
                            <?= $this->insert('partials/rating', ['rating' => $h['rating'], 'reviews' => $h['reviews']]) ?>
                            <?php if ($h['price_from'] !== null): ?><span class="nz-price"><small><?= e(__('From')) ?></small> <strong class="num"><?= e(money($h['price_from'], $h['currency'])) ?></strong></span><?php endif ?>
                        </span>
                    </a>
                <?php endforeach ?>
            </div>
        <?php endif ?>
    </div>
</section>

<section class="nz-section nz-sand">
    <div class="container">
        <header class="nz-head"><h2><?= e(__('More destinations')) ?></h2></header>
        <div class="nz-strip">
            <?php foreach (array_slice($others, 0, 4) as $d): ?>
                <a class="nz-tile" href="<?= e(route('destinations.show', ['slug' => $d['slug']])) ?>">
                    <img src="<?= e(image_url($d['image'], '', 720)) ?>" srcset="<?= e(image_srcset($d['image'], [480, 720, 1080])) ?>" sizes="(min-width: 992px) 25vw, 50vw" alt="" loading="lazy">
                    <span class="nz-tile-text"><strong><?= e($d['label']) ?></strong><small class="num"><?= e(__n(':count hotel|:count hotels', $d['hotels'])) ?></small></span>
                </a>
            <?php endforeach ?>
        </div>
    </div>
</section>
<?php $this->start('head') ?><link rel="stylesheet" href="<?= e(asset('vendor/leaflet/leaflet.css')) ?>"><?php $this->stop() ?>
<?php $this->start('scripts') ?><script src="<?= e(asset('vendor/leaflet/leaflet.js')) ?>"></script><script src="<?= e(asset('js/map.js')) ?>"></script><?php $this->stop() ?>
