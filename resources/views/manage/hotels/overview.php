<?php
/** @var App\Modules\Hotel\Domain\Hotel $hotel */
$this->layout('layouts/hotel', ['title' => 'Overview', 'hotel' => $hotel, 'role' => $role]);
$p = ['hotel' => $hotel->id];
?>
<div class="page-head">
    <div>
        <h1>Today at <?= e($hotel->name) ?></h1>
        <p class="num"><?= e(date('l, j F Y')) ?></p>
    </div>
    <a class="btn btn-dark" href="<?= e(route('manage.front-desk', $p)) ?>"><?= icon('door') ?> Open front desk</a>
</div>

<?php if ($hotel->status->value === 'pending'): ?>
    <div class="alert alert-info" style="margin-bottom: 20px"><?= icon('clock') ?><span>Your hotel is awaiting approval. Add room types and rooms now so it is ready to sell when it goes live.</span></div>
<?php elseif ($hotel->status->value === 'suspended'): ?>
    <div class="alert alert-error" style="margin-bottom: 20px"><?= icon('alert') ?><span>This hotel is suspended and hidden from guests. Contact the platform team.</span></div>
<?php endif ?>

<div class="stats">
    <div class="stat"><span>Arrivals today</span><strong class="num"><?= $stats['arrivals'] ?></strong></div>
    <div class="stat"><span>Departures today</span><strong class="num"><?= $stats['departures'] ?></strong></div>
    <div class="stat"><span>In house</span><strong class="num"><?= $stats['in_house'] ?></strong></div>
    <div class="stat"><span>Occupancy tonight</span><strong class="num"><?= $stats['occupancy_pct'] ?>%</strong><div class="meter" role="img" aria-label="<?= $stats['occupancy_pct'] ?> percent"><i style="width: <?= min(100, $stats['occupancy_pct']) ?>%"></i></div><small class="num"><?= $stats['rooms'] ?> sellable rooms</small></div>
    <div class="stat"><span>Revenue this month</span><strong class="num" style="font-size: 22px"><?= e(money($stats['revenue_month'], $hotel->currency)) ?></strong><small>Confirmed and completed stays</small></div>
</div>

<div class="grid grid-2" style="margin-top: 24px">
    <section class="card">
        <div class="card-head"><h2>Bookings</h2><a href="<?= e(route('manage.bookings.index', $p)) ?>">All bookings</a></div>
        <div class="card-body stack" style="--gap: 8px">
            <p><?= $stats['pending'] ?> awaiting online payment</p>
            <p class="secondary">Search by reference, guest name or email, and filter by status or date.</p>
        </div>
    </section>
    <section class="card">
        <div class="card-head"><h2>Inventory</h2><a href="<?= e(route('manage.room-types.index', $p)) ?>">Room types</a></div>
        <div class="card-body stack" style="--gap: 8px">
            <p class="num"><?= $stats['rooms'] ?> rooms ready to sell</p>
            <p class="secondary">Put a room in maintenance and it stops being offered for new bookings immediately.</p>
        </div>
    </section>
</div>
