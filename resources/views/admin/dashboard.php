<?php $this->layout('admin/_layout', ['title' => __('Admin')]) ?>
<div class="page-head"><div><h1><?= e(__('Platform overview')) ?></h1><p><?= e(__('Last 30 days')) ?></p></div></div>
<div class="stats" style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr))">
    <div class="stat"><span><?= e(__('Live hotels')) ?></span><strong class="num"><?= $hotelCounts['active'] ?></strong></div>
    <div class="stat"><span><?= e(__('Awaiting approval')) ?></span><strong class="num"><?= $hotelCounts['pending'] ?></strong></div>
    <div class="stat"><span><?= e(__('Registered users')) ?></span><strong class="num"><?= number_format($userCount) ?></strong></div>
    <div class="stat"><span><?= e(__('Bookings')) ?></span><strong class="num"><?= number_format($stats['bookings_30d']) ?></strong><small class="num"><?= e(__n(':count cancelled|:count cancelled', (int) $stats['cancelled_30d'])) ?></small></div>
    <div class="stat"><span><?= e(__('Booked revenue')) ?></span><strong class="num" style="font-size: 22px"><?= e(money($stats['revenue_30d'])) ?></strong></div>
</div>
<section class="card" style="margin-top: 24px">
    <div class="card-head"><h2><?= e(__('Hotels awaiting approval')) ?></h2><a href="<?= e(route('admin.hotels', ['status' => 'pending'])) ?>"><?= e(__('See all')) ?></a></div>
    <?php if ($pendingHotels === []): ?>
        <div class="card-body"><p class="muted"><?= e(__('Nothing to review.')) ?></p></div>
    <?php else: ?>
        <?= $this->insert('admin/_hotel-table', ['hotels' => $pendingHotels]) ?>
    <?php endif ?>
</section>
