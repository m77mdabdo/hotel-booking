<?php
$this->layout('layouts/app', ['title' => __('Hotel map'), 'description' => __('Find hotels across Saudi Arabia on the map, from one star to seven.')]);
$cities = array_map(static fn (array $d) => ['slug' => $d['slug'], 'name' => $d['label'], 'lat' => $d['latitude'], 'lng' => $d['longitude'], 'hotels' => $d['hotels']], $destinations);
?>
<section class="nz-mapapp" data-map-app
         data-cities="<?= e((string) json_encode($cities, JSON_UNESCAPED_UNICODE)) ?>"
         data-hotels-url="<?= e(route('destinations.hotels', ['slug' => '__slug__'])) ?>"
         data-empty="<?= e(__('No hotels in this class yet. Try another one.')) ?>"
         data-loading="<?= e(__('Loading hotels…')) ?>">
    <aside class="nz-mapapp-panel" data-map-panel>
        <div class="nz-mapapp-intro">
            <h1><?= e(__('Hotel map')) ?></h1>
            <p class="nz-muted"><?= e(__('Choose a city on the map or from the list, then filter its hotels by class.')) ?></p>
            <div class="nz-citylist">
                <?php foreach ($destinations as $d): ?>
                    <button type="button" data-city="<?= e($d['slug']) ?>"><?= e($d['label']) ?> <span class="num"><?= (int) $d['hotels'] ?></span></button>
                <?php endforeach ?>
            </div>
        </div>
        <div class="nz-mapapp-city">
            <h2 data-map-title></h2>
            <p class="nz-muted" data-map-tagline></p>
            <div class="nz-starchips" role="group" aria-label="<?= e(__('Filter by hotel class')) ?>">
                <button type="button" data-star="" aria-pressed="true"><?= e(__('All')) ?> <span class="num" data-count></span></button>
                <?php for ($s = 1; $s <= 7; $s++): ?>
                    <button type="button" data-star="<?= $s ?>" aria-pressed="false" aria-label="<?= e(__n(':count star|:count stars', $s)) ?>"><?= $s ?> <i class="fa fa-star"></i> <span class="num" data-count></span></button>
                <?php endfor ?>
            </div>
            <div class="nz-maplist" data-map-list aria-live="polite"></div>
            <a class="btn btn-white border btn-block mt-3" href="#" data-map-link hidden><?= e(__('Open the destination page')) ?></a>
        </div>
    </aside>
    <div class="nz-mapapp-canvas" data-map-canvas role="application" aria-label="<?= e(__('Map of Saudi Arabia with hotel destinations')) ?>"></div>
</section>
<?php $this->start('head') ?><link rel="stylesheet" href="<?= e(asset('vendor/leaflet/leaflet.css')) ?>"><?php $this->stop() ?>
<?php $this->start('scripts') ?><script src="<?= e(asset('vendor/leaflet/leaflet.js')) ?>"></script><script src="<?= e(asset('js/map.js')) ?>"></script><?php $this->stop() ?>
