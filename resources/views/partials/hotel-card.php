<?php
/** @var App\Modules\Hotel\Domain\HotelSummary $hotel */
$query = isset($stayQuery) && $stayQuery !== [] ? $stayQuery : [];
?>
<a class="hotel-card" href="<?= e(route('hotels.show', ['slug' => $hotel->slug] + $query)) ?>">
    <div class="hotel-card-media"><img src="<?= e(image_url($hotel->coverImage)) ?>" alt="" loading="lazy" width="800" height="600"></div>
    <div class="hotel-card-body">
        <div class="meta"><span class="stars" aria-label="<?= $hotel->starRating ?> stars"><?php for ($i = 0; $i < $hotel->starRating; $i++): ?><?= icon('star', 12) ?><?php endfor ?></span><span><?= e($hotel->city) ?></span></div>
        <h3><?= e($hotel->name) ?></h3>
        <p class="excerpt"><?= e($hotel->excerpt) ?></p>
        <?php if ($hotel->priceFrom !== null): ?>
            <p class="price-from">From <strong class="num"><?= e(money($hotel->priceFrom, $hotel->currency)) ?></strong> / night</p>
        <?php endif ?>
    </div>
</a>
