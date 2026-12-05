<?php
/** @var App\Modules\Booking\Domain\Booking $booking */
/** @var DateTimeImmutable $now */
$this->layout('layouts/app', ['title' => 'Booking ' . $booking->reference]);
$nights = $booking->stay->nights();
$awaiting = $booking->isAwaitingPayment($now);
?>
<div class="container" style="max-width: 960px; padding-bottom: 48px">
    <div class="booking-head">
        <div>
            <p class="muted" style="font-size: 13px">Your booking at</p>
            <h1><?= e($booking->hotelName) ?></h1>
            <p class="secondary"><?= e($booking->roomTypeName) ?> · <?= $booking->guests ?> <?= $booking->guests === 1 ? 'guest' : 'guests' ?></p>
        </div>
        <div class="row" style="flex-wrap: wrap">
            <?= $this->insert('partials/status-badge', ['status' => $booking->status]) ?>
            <span class="key-tag" title="Booking reference"><?= e($booking->reference) ?></span>
        </div>
    </div>

    <?php if ($awaiting): ?>
        <div class="alert alert-info" style="margin-bottom: 20px"><?= icon('clock') ?>
            <span>Your room is held until <strong class="num"><?= e($booking->expiresAt?->format('H:i')) ?></strong>. Complete the payment to confirm it.
                <a href="<?= e(route('payments.start', ['reference' => $booking->reference])) ?>">Pay <?= e(money($booking->totalAmount, $booking->currency)) ?> now</a></span>
        </div>
    <?php endif ?>

    <div class="grid" style="grid-template-columns: minmax(0, 1fr)">
        <section class="card">
            <div class="timeline">
                <div class="date"><span>Check-in</span><strong class="num"><?= e($booking->stay->checkIn->format('D j M')) ?></strong><span>from <?= e($booking->checkInTime) ?></span></div>
                <div class="muted" style="text-align: center; font-size: 13px"><?= $this->insert('partials/nights', ['count' => $nights]) ?><br><?= $nights ?> <?= $nights === 1 ? 'night' : 'nights' ?></div>
                <div class="date"><span>Check-out</span><strong class="num"><?= e($booking->stay->checkOut->format('D j M')) ?></strong><span><?= e($booking->stay->checkOut->format('Y')) ?></span></div>
            </div>
        </section>

        <div class="grid grid-2">
            <section class="card">
                <div class="card-head"><h2>Guest</h2></div>
                <div class="card-body">
                    <dl class="kv" style="grid-template-columns: 110px 1fr">
                        <dt>Name</dt><dd><?= e($booking->guestName) ?></dd>
                        <dt>Email</dt><dd><?= e($booking->guestEmail) ?></dd>
                        <dt>Mobile</dt><dd class="num"><?= e($booking->guestPhone) ?></dd>
                        <?php if ($booking->specialRequests): ?><dt>Requests</dt><dd><?= e($booking->specialRequests) ?></dd><?php endif ?>
                    </dl>
                </div>
            </section>
            <section class="card">
                <div class="card-head"><h2>Price</h2></div>
                <div class="card-body">
                    <dl class="kv" style="grid-template-columns: 110px 1fr">
                        <dt>Rate</dt><dd class="num"><?= e(money($booking->nightlyRate, $booking->currency)) ?> × <?= $nights ?></dd>
                        <dt>Total</dt><dd class="num"><strong><?= e(money($booking->totalAmount, $booking->currency)) ?></strong></dd>
                        <dt>Payment</dt><dd><?= $booking->paymentStatus === 'paid' ? 'Paid online' : ($booking->paymentStatus === 'refunded' ? 'Refunded' : ($booking->paymentMethod->value === 'pay_at_hotel' ? 'Pay at the hotel' : 'Not paid yet')) ?></dd>
                    </dl>
                </div>
            </section>
        </div>

        <section class="card">
            <div class="card-body row-between">
                <div>
                    <?php if ($booking->guestCanCancel($now)): ?>
                        <p>Free cancellation until <strong class="num"><?= e($booking->freeCancellationDeadline()->format('j M Y, H:i')) ?></strong></p>
                    <?php elseif (in_array($booking->status->value, ['pending', 'confirmed'], true)): ?>
                        <p class="secondary">The free cancellation window has passed. Contact the hotel to change this booking.</p>
                    <?php else: ?>
                        <p class="secondary">This booking is <?= e(strtolower($booking->status->label())) ?>.</p>
                    <?php endif ?>
                </div>
                <div class="row">
                    <a class="btn btn-secondary" href="<?= e(route('hotels.show', ['slug' => $booking->hotelSlug])) ?>">View hotel</a>
                    <?php if ($booking->guestCanCancel($now)): ?>
                        <form method="post" action="<?= e(route('bookings.cancel', ['reference' => $booking->reference])) ?>" data-confirm="Cancel this booking? This cannot be undone.">
                            <?= csrf_field() ?>
                            <button class="btn btn-danger" type="submit">Cancel booking</button>
                        </form>
                    <?php endif ?>
                </div>
            </div>
        </section>
    </div>
</div>
