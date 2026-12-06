<?php
/** @var App\Modules\Booking\Domain\Booking $booking */
$this->layout('layouts/hotel', ['title' => __('Booking :ref', ['ref' => $booking->reference]), 'hotel' => $hotel, 'role' => $role]);
?>
<div class="page-head">
    <div>
        <p class="muted" style="font-size: 13px"><a href="<?= e(route('manage.bookings.index', ['hotel' => $hotel->id])) ?>"><?= e(__('Bookings')) ?></a> / <?= e($booking->reference) ?></p>
        <h1><?= e($booking->guestName) ?></h1>
    </div>
    <div class="hstack"><?= $this->insert('partials/status-badge', ['status' => $booking->status]) ?><span class="key-tag"><?= e($booking->reference) ?></span></div>
</div>
<div class="grid grid-2">
    <section class="card">
        <div class="card-head"><h2><?= e(__('Stay')) ?></h2></div>
        <div class="card-body">
            <dl class="kv">
                <dt><?= e(__('Room type')) ?></dt><dd><?= e($booking->roomTypeName) ?></dd>
                <dt><?= e(__('Assigned room')) ?></dt><dd class="num"><?= e($booking->roomNumber) ?></dd>
                <dt><?= e(__('Check-in')) ?></dt><dd class="num"><?= e(fdate($booking->stay->checkIn, 'D, j M Y')) ?></dd>
                <dt><?= e(__('Check-out')) ?></dt><dd class="num"><?= e(fdate($booking->stay->checkOut, 'D, j M Y')) ?></dd>
                <dt><?= e(__('Nights')) ?></dt><dd><?= $this->insert('partials/nights', ['count' => $booking->stay->nights()]) ?> <?= $booking->stay->nights() ?></dd>
                <dt><?= e(__('Guests')) ?></dt><dd class="num"><?= $booking->guests ?></dd>
            </dl>
        </div>
    </section>
    <section class="card">
        <div class="card-head"><h2><?= e(__('Guest and payment')) ?></h2></div>
        <div class="card-body">
            <dl class="kv">
                <dt><?= e(__('Email')) ?></dt><dd><a href="mailto:<?= e($booking->guestEmail) ?>"><?= e($booking->guestEmail) ?></a></dd>
                <dt><?= e(__('Mobile')) ?></dt><dd class="num"><a href="tel:<?= e(str_replace(' ', '', $booking->guestPhone)) ?>"><?= e($booking->guestPhone) ?></a></dd>
                <dt><?= e(__('Total')) ?></dt><dd class="num"><?= e(money($booking->totalAmount, $booking->currency)) ?> (<?= e(__(':rate / night', ['rate' => money($booking->nightlyRate, $booking->currency)])) ?>)</dd>
                <dt><?= e(__('Payment')) ?></dt><dd><?= e(__($booking->paymentMethod->value === 'pay_at_hotel' ? 'Pay at hotel' : 'Online')) ?> · <?= e(__(ucfirst($booking->paymentStatus))) ?></dd>
                <dt><?= e(__('Booked on')) ?></dt><dd class="num"><?= e(fdate($booking->createdAt, 'j M Y, H:i')) ?></dd>
                <?php if ($booking->specialRequests): ?><dt><?= e(__('Requests')) ?></dt><dd><?= e($booking->specialRequests) ?></dd><?php endif ?>
            </dl>
        </div>
    </section>
</div>
<?php if (!$booking->status->isFinal()): ?>
<section class="card" style="margin-top: 20px">
    <div class="card-head"><h2><?= e(__('Actions')) ?></h2></div>
    <div class="card-body"><?= $this->insert('manage/bookings/action-buttons', ['booking' => $booking]) ?></div>
</section>
<?php endif ?>
