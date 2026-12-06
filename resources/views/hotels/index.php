<?php
$this->layout('layouts/app', ['title' => $city !== '' ? 'Hotels in ' . $city : 'Hotels']);
$stayQuery = $stay ? ['check_in' => $stay->checkInString(), 'check_out' => $stay->checkOutString(), 'guests' => $guests] : [];
$sub = $stay
    ? $stay->checkIn->format('j M') . ' – ' . $stay->checkOut->format('j M Y') . ' · ' . $stay->nights() . ' ' . ($stay->nights() === 1 ? 'night' : 'nights') . ' · ' . $guests . ' ' . ($guests === 1 ? 'guest' : 'guests')
    : 'Add dates to see live availability and prices';
?>
<?= $this->insert('partials/page-hero', ['heading' => $city !== '' ? 'Hotels in ' . $city : 'All hotels', 'crumb' => 'Hotels', 'image' => 'assets/img/demo/image_3.jpg', 'sub' => $sub]) ?>
<?= $this->insert('partials/search-form') ?>

<section class="ftco-section pt-5">
    <div class="container">
        <?= $this->insert('partials/flash') ?>
        <?php if (!empty($datesInvalid)): ?>
            <div class="alert alert-warning">Those dates are not valid. Check-in must be today or later, before check-out, and the stay at most 30 nights.</div>
        <?php endif ?>
        <?php if ($hotels === []): ?>
            <div class="empty-state">
                <h3>No hotels match</h3>
                <p><?= $stay ? 'Every hotel is full for those dates, or none can host that many guests. Try other dates or another city.' : 'Try another city, or clear the search to see every hotel.' ?></p>
                <a class="btn btn-primary" href="<?= e(route('hotels.index')) ?>">Clear search</a>
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($hotels as $hotel): ?><?= $this->insert('partials/hotel-card', ['hotel' => $hotel, 'stayQuery' => $stayQuery]) ?><?php endforeach ?>
            </div>
            <?php if ($next !== null): ?>
                <div class="text-center mt-4"><a class="btn btn-primary px-4 py-3" href="<?= e(route('hotels.index', array_filter(['city' => $city, 'before' => $next] + $stayQuery))) ?>">Show more hotels</a></div>
            <?php endif ?>
        <?php endif ?>
    </div>
</section>
