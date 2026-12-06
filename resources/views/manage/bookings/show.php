<?php
/** @var App\Modules\Booking\Domain\Booking $booking */
$this->layout('layouts/hotel', ['title' => 'Booking ' . $booking->reference, 'hotel' => $hotel, 'role' => $role]);
?>
<div class="page-head">
    <div>
        <p class="muted" style="font-size: 13px"><a href="<?= e(route('manage.bookings.index', ['hotel' => $hotel->id])) ?>">Bookings</a> / <?= e($booking->reference) ?></p>
        <h1><?= e($booking->guestName) ?></h1>
    </div>
    <div class="hstack"><?= $this->insert('partials/status-badge', ['status' => $booking->status]) ?><span class="key-tag"><?= e($booking->reference) ?></span></div>
</div>
<div class="grid grid-2">
    <section class="card">
        <div class="card-head"><h2>Stay</h2></div>
        <div class="card-body">
            <dl class="kv">
                <dt>Room type</dt><dd><?= e($booking->roomTypeName) ?></dd>
                <dt>Assigned room</dt><dd class="num"><?= e($booking->roomNumber) ?></dd>
                <dt>Check-in</dt><dd class="num"><?= e($booking->stay->checkIn->format('D, j M Y')) ?></dd>
                <dt>Check-out</dt><dd class="num"><?= e($booking->stay->checkOut->format('D, j M Y')) ?></dd>
                <dt>Nights</dt><dd><?= $this->insert('partials/nights', ['count' => $booking->stay->nights()]) ?> <?= $booking->stay->nights() ?></dd>
                <dt>Guests</dt><dd class="num"><?= $booking->guests ?></dd>
            </dl>
        </div>
    </section>
    <section class="card">
        <div class="card-head"><h2>Guest and payment</h2></div>
        <div class="card-body">
            <dl class="kv">
                <dt>Email</dt><dd><a href="mailto:<?= e($booking->guestEmail) ?>"><?= e($booking->guestEmail) ?></a></dd>
                <dt>Mobile</dt><dd class="num"><a href="tel:<?= e(str_replace(' ', '', $booking->guestPhone)) ?>"><?= e($booking->guestPhone) ?></a></dd>
                <dt>Total</dt><dd class="num"><?= e(money($booking->totalAmount, $booking->currency)) ?> (<?= e(money($booking->nightlyRate, $booking->currency)) ?> / night)</dd>
                <dt>Payment</dt><dd><?= e($booking->paymentMethod->value === 'pay_at_hotel' ? 'Pay at hotel' : 'Online') ?> · <?= e(ucfirst($booking->paymentStatus)) ?></dd>
                <dt>Booked on</dt><dd class="num"><?= e($booking->createdAt->format('j M Y, H:i')) ?></dd>
                <?php if ($booking->specialRequests): ?><dt>Requests</dt><dd><?= e($booking->specialRequests) ?></dd><?php endif ?>
            </dl>
        </div>
    </section>
</div>
<?php if (!$booking->status->isFinal()): ?>
<section class="card" style="margin-top: 20px">
    <div class="card-head"><h2>Actions</h2></div>
    <div class="card-body"><?= $this->insert('manage/bookings/action-buttons', ['booking' => $booking]) ?></div>
</section>
<?php endif ?>
