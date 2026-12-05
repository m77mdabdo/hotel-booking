<?php $this->layout('admin/_layout', ['title' => 'Admin']) ?>
<div class="page-head"><div><h1>Platform overview</h1><p>Last 30 days</p></div></div>
<div class="stats" style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr))">
    <div class="stat"><span>Live hotels</span><strong class="num"><?= $hotelCounts['active'] ?></strong></div>
    <div class="stat"><span>Awaiting approval</span><strong class="num"><?= $hotelCounts['pending'] ?></strong></div>
    <div class="stat"><span>Registered users</span><strong class="num"><?= number_format($userCount) ?></strong></div>
    <div class="stat"><span>Bookings</span><strong class="num"><?= number_format($stats['bookings_30d']) ?></strong><small class="num"><?= $stats['cancelled_30d'] ?> cancelled</small></div>
    <div class="stat"><span>Booked revenue</span><strong class="num" style="font-size: 22px"><?= e(money($stats['revenue_30d'])) ?></strong></div>
</div>
<section class="card" style="margin-top: 24px">
    <div class="card-head"><h2>Hotels awaiting approval</h2><a href="<?= e(route('admin.hotels', ['status' => 'pending'])) ?>">See all</a></div>
    <?php if ($pendingHotels === []): ?>
        <div class="card-body"><p class="muted">Nothing to review.</p></div>
    <?php else: ?>
        <?= $this->insert('admin/_hotel-table', ['hotels' => $pendingHotels]) ?>
    <?php endif ?>
</section>
