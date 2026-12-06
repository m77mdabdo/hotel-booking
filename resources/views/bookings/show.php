<?php
/** @var App\Modules\Booking\Domain\Booking $booking */
$this->layout('layouts/app', ['title' => 'Booking ' . $booking->reference]);
$nights = $booking->stay->nights();
?>
<?= $this->insert('partials/page-hero', ['heading' => $booking->hotelName, 'crumb' => 'Booking ' . $booking->reference, 'sub' => $booking->roomTypeName . ' · ' . $booking->guests . ' guest' . ($booking->guests > 1 ? 's' : '')]) ?>
<section class="ftco-section">
    <div class="container" style="max-width: 980px">
        <?= $this->insert('partials/flash') ?>
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <div><?= $this->insert('partials/status-badge', ['status' => $booking->status]) ?></div>
            <span class="key-tag" title="Booking reference"><?= e($booking->reference) ?></span>
        </div>
        <?php if ($booking->isAwaitingPayment($now)): ?>
            <div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap">
                <span><span class="fa fa-clock-o mr-2"></span>Your room is held until <strong class="num"><?= e($booking->expiresAt?->format('H:i')) ?></strong>. Complete the payment to confirm it.</span>
                <a class="btn btn-primary btn-sm mt-2 mt-md-0" href="<?= e(route('payments.start', ['reference' => $booking->reference])) ?>">Pay <?= e(money($booking->totalAmount, $booking->currency)) ?></a>
            </div>
        <?php endif ?>
        <div class="panel-card"><div class="panel-body timeline-box">
            <div class="date"><span>Check-in</span><strong class="num"><?= e($booking->stay->checkIn->format('D j M')) ?></strong><span>from <?= e($booking->checkInTime) ?></span></div>
            <div class="text-center text-muted small"><?= $this->insert('partials/nights', ['count' => $nights]) ?><br><?= $nights ?> night<?= $nights > 1 ? 's' : '' ?></div>
            <div class="date"><span>Check-out</span><strong class="num"><?= e($booking->stay->checkOut->format('D j M')) ?></strong><span><?= e($booking->stay->checkOut->format('Y')) ?></span></div>
        </div></div>
        <div class="row">
            <div class="col-md-6"><div class="panel-card"><div class="panel-head"><h3>Guest</h3></div><div class="panel-body"><dl class="kv" style="grid-template-columns: 100px 1fr">
                <dt>Name</dt><dd><?= e($booking->guestName) ?></dd>
                <dt>Email</dt><dd><?= e($booking->guestEmail) ?></dd>
                <dt>Mobile</dt><dd class="num"><?= e($booking->guestPhone) ?></dd>
                <?php if ($booking->specialRequests): ?><dt>Requests</dt><dd><?= e($booking->specialRequests) ?></dd><?php endif ?>
            </dl></div></div></div>
            <div class="col-md-6"><div class="panel-card"><div class="panel-head"><h3>Price</h3></div><div class="panel-body"><dl class="kv" style="grid-template-columns: 100px 1fr">
                <dt>Rate</dt><dd class="num"><?= e(money($booking->nightlyRate, $booking->currency)) ?> × <?= $nights ?></dd>
                <dt>Total</dt><dd class="num"><strong><?= e(money($booking->totalAmount, $booking->currency)) ?></strong></dd>
                <dt>Payment</dt><dd><?= $booking->paymentStatus === 'paid' ? 'Paid online' : ($booking->paymentStatus === 'refunded' ? 'Refunded' : ($booking->paymentMethod->value === 'pay_at_hotel' ? 'Pay at the hotel' : 'Not paid yet')) ?></dd>
            </dl></div></div></div>
        </div>
        <div class="panel-card"><div class="panel-body d-flex flex-wrap justify-content-between align-items-center">
            <div class="mb-2 mb-md-0">
                <?php if ($booking->guestCanCancel($now)): ?>
                    Free cancellation until <strong class="num"><?= e($booking->freeCancellationDeadline()->format('j M Y, H:i')) ?></strong>
                <?php elseif (in_array($booking->status->value, ['pending', 'confirmed'], true)): ?>
                    <span class="text-muted">The free cancellation window has passed. Contact the hotel to change this booking.</span>
                <?php else: ?>
                    <span class="text-muted">This booking is <?= e(strtolower($booking->status->label())) ?>.</span>
                <?php endif ?>
            </div>
            <div class="d-flex">
                <a class="btn btn-white border mr-2" href="<?= e(route('hotels.show', ['slug' => $booking->hotelSlug])) ?>">View hotel</a>
                <?php if ($booking->guestCanCancel($now)): ?>
                    <form method="post" action="<?= e(route('bookings.cancel', ['reference' => $booking->reference])) ?>" data-confirm="Cancel this booking? This cannot be undone.">
                        <?= csrf_field() ?><button class="btn btn-outline-danger" type="submit">Cancel booking</button>
                    </form>
                <?php endif ?>
            </div>
        </div></div>
    </div>
</section>
