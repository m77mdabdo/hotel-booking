<?php
/** @var App\Modules\Hotel\Domain\HotelSummary $hotel */
$query = isset($stayQuery) && $stayQuery !== [] ? $stayQuery : [];
$link = route('hotels.show', ['slug' => $hotel->slug] + $query);
?>
<div class="col-md-6 col-lg-4 d-flex mb-4 ftco-animate">
    <article class="nz-card w-100">
        <a href="<?= e($link) ?>" class="nz-card-media" tabindex="-1" aria-hidden="true">
            <img src="<?= e(image_url($hotel->coverImage, 'assets/img/demo/image_2.jpg', 960)) ?>" srcset="<?= e(image_srcset($hotel->coverImage, [480, 720, 960, 1440])) ?>" sizes="(min-width: 992px) 33vw, (min-width: 768px) 50vw, 100vw" alt="" loading="lazy" decoding="async">
            <?php if ($hotel->rating !== null): ?><span class="nz-card-score num"><?= e(number_format($hotel->rating, 1)) ?></span><?php endif ?>
        </a>
        <div class="nz-card-body">
            <div class="nz-card-meta"><?= $this->insert('partials/stars', ['count' => $hotel->starRating]) ?><span><?= e(__($hotel->city)) ?><?= $hotel->district ? ', ' . e(__($hotel->district)) : '' ?></span></div>
            <h3><a href="<?= e($link) ?>"><?= e($hotel->name) ?></a></h3>
            <p><?= e($hotel->excerpt) ?></p>
            <div class="nz-card-foot">
                <?php if ($hotel->priceFrom !== null): ?>
                    <span class="nz-price"><small><?= e(__('From')) ?></small> <strong class="num"><?= e(money($hotel->priceFrom, $hotel->currency)) ?></strong> <small><?= e(__('/ night')) ?></small></span>
                <?php endif ?>
                <?php if ($hotel->reviewCount > 0): ?><span class="nz-muted small"><?= e(__n(':count review|:count reviews', $hotel->reviewCount)) ?></span><?php endif ?>
            </div>
        </div>
    </article>
</div>
