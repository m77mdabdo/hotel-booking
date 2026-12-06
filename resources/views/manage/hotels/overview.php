<?php
/** @var App\Modules\Hotel\Domain\Hotel $hotel */
$this->layout('layouts/hotel', ['title' => __('Overview'), 'hotel' => $hotel, 'role' => $role]);
$p = ['hotel' => $hotel->id];
?>
<div class="page-head">
    <div>
        <h1><?= e(__('Today at :hotel', ['hotel' => $hotel->displayName()])) ?></h1>
        <p class="num"><?= e(fdate(new DateTimeImmutable('today'), 'l, j F Y')) ?></p>
    </div>
    <a class="btn btn-dark" href="<?= e(route('manage.front-desk', $p)) ?>"><?= icon('door') ?> <?= e(__('Open front desk')) ?></a>
</div>

<?php if ($hotel->status->value === 'pending'): ?>
    <div class="alert alert-info" style="margin-bottom: 20px"><?= icon('clock') ?><span><?= e(__('Your hotel is awaiting approval. Add room types and rooms now so it is ready to sell when it goes live.')) ?></span></div>
<?php elseif ($hotel->status->value === 'suspended'): ?>
    <div class="alert alert-error" style="margin-bottom: 20px"><?= icon('alert') ?><span><?= e(__('This hotel is suspended and hidden from guests. Contact the platform team.')) ?></span></div>
<?php endif ?>

<div class="stats">
    <div class="stat"><span><?= e(__('Arrivals today')) ?></span><strong class="num"><?= $stats['arrivals'] ?></strong></div>
    <div class="stat"><span><?= e(__('Departures today')) ?></span><strong class="num"><?= $stats['departures'] ?></strong></div>
    <div class="stat"><span><?= e(__('In house')) ?></span><strong class="num"><?= $stats['in_house'] ?></strong></div>
    <div class="stat"><span><?= e(__('Occupancy tonight')) ?></span><strong class="num"><?= $stats['occupancy_pct'] ?>%</strong><div class="meter" role="img" aria-label="<?= e(__(':value percent', ['value' => $stats['occupancy_pct']])) ?>"><i style="width: <?= min(100, $stats['occupancy_pct']) ?>%"></i></div><small class="num"><?= e(__n(':count sellable room|:count sellable rooms', (int) $stats['rooms'])) ?></small></div>
    <div class="stat"><span><?= e(__('Revenue this month')) ?></span><strong class="num" style="font-size: 22px"><?= e(money($stats['revenue_month'], $hotel->currency)) ?></strong><small><?= e(__('Confirmed and completed stays')) ?></small></div>
</div>

<div class="grid grid-2" style="margin-top: 24px">
    <section class="card">
        <div class="card-head"><h2><?= e(__('Bookings')) ?></h2><a href="<?= e(route('manage.bookings.index', $p)) ?>"><?= e(__('All bookings')) ?></a></div>
        <div class="card-body stack" style="--gap: 8px">
            <p><?= e(__n(':count booking awaiting online payment|:count bookings awaiting online payment', (int) $stats['pending'])) ?></p>
            <p class="secondary"><?= e(__('Search by reference, guest name or email, and filter by status or date.')) ?></p>
        </div>
    </section>
    <section class="card">
        <div class="card-head"><h2><?= e(__('Inventory')) ?></h2><a href="<?= e(route('manage.room-types.index', $p)) ?>"><?= e(__('Room types')) ?></a></div>
        <div class="card-body stack" style="--gap: 8px">
            <p class="num"><?= e(__n(':count room ready to sell|:count rooms ready to sell', (int) $stats['rooms'])) ?></p>
            <p class="secondary"><?= e(__('Put a room in maintenance and it stops being offered for new bookings immediately.')) ?></p>
        </div>
    </section>
</div>
