<?php
$this->layout('layouts/app', ['title' => $city !== '' ? 'Hotels in ' . $city : 'Hotels']);
$stayQuery = $stay ? ['check_in' => $stay->checkInString(), 'check_out' => $stay->checkOutString(), 'guests' => $guests] : [];
?>
<div class="container" style="padding-top: 24px">
    <?= $this->insert('partials/search-form', ['compact' => true]) ?>

    <div class="results-head">
        <h1><?= $city !== '' ? 'Hotels in ' . e($city) : 'All hotels' ?></h1>
        <p class="secondary">
            <?php if ($stay): ?>
                <?= e($stay->checkIn->format('j M')) ?> – <?= e($stay->checkOut->format('j M Y')) ?> ·
                <?= $stay->nights() ?> <?= $stay->nights() === 1 ? 'night' : 'nights' ?> · <?= $guests ?> <?= $guests === 1 ? 'guest' : 'guests' ?>
            <?php else: ?>
                Add dates to see live availability and prices
            <?php endif ?>
        </p>
    </div>

    <?php if (!empty($datesInvalid)): ?>
        <div class="alert alert-info" style="margin-bottom: 20px"><?= icon('alert') ?><span>Those dates are not valid. Check-in must be today or later, before check-out, and the stay at most 30 nights.</span></div>
    <?php endif ?>

    <?php if ($hotels === []): ?>
        <div class="empty">
            <h2>No hotels match</h2>
            <p><?= $stay ? 'Every hotel is full for those dates, or none can host that many guests. Try other dates or another city.' : 'Try another city, or clear the search to see every hotel.' ?></p>
            <a class="btn btn-secondary" href="<?= e(route('hotels.index')) ?>">Clear search</a>
        </div>
    <?php else: ?>
        <div class="hotel-grid">
            <?php foreach ($hotels as $hotel): ?><?= $this->insert('partials/hotel-card', ['hotel' => $hotel, 'stayQuery' => $stayQuery]) ?><?php endforeach ?>
        </div>
        <?php if ($next !== null): ?>
            <div class="pager"><a class="btn btn-secondary" href="<?= e(route('hotels.index', array_filter(['city' => $city, 'before' => $next] + $stayQuery))) ?>">Show more hotels</a></div>
        <?php endif ?>
    <?php endif ?>
</div>
