<?php
/** @var App\Modules\Hotel\Domain\HotelSummary $hotel */
$query = isset($stayQuery) && $stayQuery !== [] ? $stayQuery : [];
$link = route('hotels.show', ['slug' => $hotel->slug] + $query);
?>
<div class="col-md-6 col-lg-4 d-flex services align-self-stretch px-3 mb-4 ftco-animate">
    <div class="d-block services-wrap text-center">
        <a href="<?= e($link) ?>" class="img" style="background-image: url('<?= e(image_url($hotel->coverImage)) ?>');" aria-label="<?= e($hotel->name) ?>"></a>
        <div class="media-body py-4 px-3">
            <p class="meta mb-1"><span class="stars-inline" aria-label="<?= e(__n(':count star|:count stars', $hotel->starRating)) ?>"><?= str_repeat('★', $hotel->starRating) ?></span> · <?= e(__($hotel->city)) ?></p>
            <h3 class="heading"><a href="<?= e($link) ?>"><?= e($hotel->name) ?></a></h3>
            <p><?= e($hotel->excerpt) ?></p>
            <?php if ($hotel->priceFrom !== null): ?>
                <p class="price-from"><?= e(__('From')) ?> <strong class="num"><?= e(money($hotel->priceFrom, $hotel->currency)) ?></strong> <?= e(__('/ night')) ?></p>
            <?php endif ?>
            <p class="mb-0"><a href="<?= e($link) ?>" class="btn btn-primary"><?= e(__('View rooms')) ?></a></p>
        </div>
    </div>
</div>
