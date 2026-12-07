<?php
$heading = $city !== '' ? __('Hotels in :city', ['city' => __($city)]) : __('All hotels');
if ($stars !== null) {
    $heading = __n(':count-star hotels|:count-star hotels', $stars, ['count' => $stars]) . ($city !== '' ? ' · ' . __($city) : '');
}
$this->layout('layouts/app', ['title' => $city !== '' ? $heading : __('Hotels'), 'description' => $city !== '' ? __('Compare hotels in :city by class, price and guest rating, and book with live availability.', ['city' => __($city)]) : __('Compare hotels across Saudi Arabia by class, price and guest rating, and book with live availability.')]);
$stayQuery = $stay ? ['check_in' => $stay->checkInString(), 'check_out' => $stay->checkOutString(), 'guests' => $guests] : [];
$sub = $stay
    ? fdate($stay->checkIn, 'j M') . ' – ' . fdate($stay->checkOut, 'j M Y') . ' · ' . __n(':count night|:count nights', $stay->nights()) . ' · ' . __n(':count guest|:count guests', (int) $guests)
    : __('Add dates to see live availability and prices');
?>
<?= $this->insert('partials/page-hero', ['heading' => $heading, 'crumb' => __('Hotels'), 'image' => 'https://images.unsplash.com/photo-1785910723802-99967d4fa265', 'sub' => $sub]) ?>
<?= $this->insert('partials/search-form') ?>

<section class="ftco-section pt-5">
    <div class="container">
        <?= $this->insert('partials/flash') ?>
        <?php if (!empty($datesInvalid)): ?>
            <div class="alert alert-warning"><?= e(__('Those dates are not valid. Check-in must be today or later, before check-out, and the stay at most 30 nights.')) ?></div>
        <?php endif ?>
        <nav class="nz-starbar" aria-label="<?= e(__('Filter by hotel class')) ?>">
            <?php $base = array_filter(['city' => $city] + $stayQuery); ?>
            <a href="<?= e(route('hotels.index', $base)) ?>"<?= $stars === null ? ' aria-current="true"' : '' ?>><?= e(__('All classes')) ?></a>
            <?php for ($s = 1; $s <= 7; $s++): ?>
                <a href="<?= e(route('hotels.index', $base + ['stars' => $s])) ?>"<?= $stars === $s ? ' aria-current="true"' : '' ?> aria-label="<?= e(__n(':count star|:count stars', $s)) ?>"><?= $s ?> <i class="fa fa-star"></i></a>
            <?php endfor ?>
        </nav>
        <?php if ($hotels === []): ?>
            <div class="empty-state">
                <h3><?= e(__('No hotels match')) ?></h3>
                <p><?= e($stay ? __('Every hotel is full for those dates, or none can host that many guests. Try other dates or another city.') : __('Try another city, or clear the search to see every hotel.')) ?></p>
                <a class="btn btn-primary" href="<?= e(route('hotels.index')) ?>"><?= e(__('Clear search')) ?></a>
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($hotels as $hotel): ?><?= $this->insert('partials/hotel-card', ['hotel' => $hotel, 'stayQuery' => $stayQuery]) ?><?php endforeach ?>
            </div>
            <?php if ($next !== null): ?>
                <div class="text-center mt-4"><a class="btn btn-primary px-4 py-3" href="<?= e(route('hotels.index', array_filter(['city' => $city, 'stars' => $stars, 'before' => $next] + $stayQuery))) ?>"><?= e(__('Show more hotels')) ?></a></div>
            <?php endif ?>
        <?php endif ?>
    </div>
</section>
