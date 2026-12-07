<?php $this->layout('layouts/app', ['title' => __('Destinations'), 'description' => __('Hotels in nine Saudi destinations: Riyadh, Jeddah, Makkah, Madinah, AlUla, Abha, Al Khobar, the Red Sea coast and Tabuk.')]) ?>
<?= $this->insert('partials/page-hero', ['heading' => __('Destinations'), 'crumb' => __('Destinations'), 'image' => $destinations[0]['image'] ?? null, 'sub' => __('Nine regions, from the Red Sea islands to the Asir mountains')]) ?>
<section class="nz-section">
    <div class="container">
        <div class="nz-dest-grid">
            <?php foreach ($destinations as $d): ?>
                <a class="nz-dest ftco-animate" href="<?= e(route('destinations.show', ['slug' => $d['slug']])) ?>">
                    <span class="nz-dest-img"><img src="<?= e(image_url($d['image'], '', 960)) ?>" srcset="<?= e(image_srcset($d['image'], [640, 960, 1440])) ?>" sizes="(min-width: 992px) 33vw, 100vw" alt="" loading="lazy"></span>
                    <span class="nz-dest-body">
                        <span class="nz-muted small"><?= e($d['region']) ?></span>
                        <strong><?= e($d['label']) ?></strong>
                        <span><?= e($d['tagline']) ?></span>
                        <span class="nz-dest-meta num">
                            <?= e(__n(':count hotel|:count hotels', $d['hotels'])) ?>
                            <?php if ($d['min_stars'] !== null): ?> · <?= e(__(':min–:max stars', ['min' => $d['min_stars'], 'max' => $d['max_stars']])) ?><?php endif ?>
                            <?php if ($d['price_from'] !== null): ?> · <?= e(__('from :price', ['price' => money($d['price_from'])])) ?><?php endif ?>
                        </span>
                    </span>
                </a>
            <?php endforeach ?>
        </div>
        <p class="text-center mt-4"><a class="btn btn-primary px-4 py-3" href="<?= e(route('destinations.map')) ?>"><span class="fa fa-map-o mr-2"></span><?= e(__('See them on the map')) ?></a></p>
    </div>
</section>
