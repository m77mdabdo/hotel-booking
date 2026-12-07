<?php
/** @var App\Modules\Booking\Domain\Booking $booking */
$this->layout('layouts/app', ['title' => __('Booking :ref', ['ref' => $booking->reference])]);
$nights = $booking->stay->nights();
?>
<?= $this->insert('partials/page-hero', ['heading' => $booking->hotelName, 'crumb' => __('Booking :ref', ['ref' => $booking->reference]), 'sub' => $booking->roomTypeName . ' · ' . __n(':count guest|:count guests', $booking->guests)]) ?>
<section class="ftco-section">
    <div class="container" style="max-width: 980px">
        <?= $this->insert('partials/flash') ?>
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <div><?= $this->insert('partials/status-badge', ['status' => $booking->status]) ?></div>
            <span class="key-tag" title="<?= e(__('Booking reference')) ?>"><?= e($booking->reference) ?></span>
        </div>
        <?php if (count($group) > 1): ?>
            <div class="alert alert-info"><span class="fa fa-building-o mr-2"></span><?= e(__n('Company booking of :count room:|Company booking of :count rooms:', count($group))) ?>
                <?php foreach ($group as $g): ?> <a class="key-tag-sm" href="<?= e(route('bookings.show', ['reference' => $g->reference])) ?>"><?= e($g->reference) ?></a><?php endforeach ?></div>
        <?php endif ?>
        <?php if ($canReview): ?>
            <div class="nz-partner mb-4"><div><h2 class="nz-h3 mt-0"><?= e(__('How was your stay?')) ?></h2><p><?= e(__('Your review helps other guests choose — it takes a minute.')) ?></p></div>
                <div class="nz-partner-actions"><a class="btn btn-primary px-4 py-3" href="<?= e(route('reviews.create', ['reference' => $booking->reference])) ?>"><?= e(__('Write a review')) ?></a></div></div>
        <?php elseif ($review !== null): ?>
            <p class="nz-ok"><span class="fa fa-check mr-1"></span><?= e(__('You reviewed this stay — thank you.')) ?></p>
        <?php endif ?>
        <?php if ($booking->isAwaitingPayment($now)): ?>
            <div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap">
                <span><span class="fa fa-clock-o mr-2"></span><?= e(__('Your room is held until :time. Complete the payment to confirm it.', ['time' => $booking->expiresAt?->format('H:i') ?? ''])) ?></span>
                <a class="btn btn-primary btn-sm mt-2 mt-md-0" href="<?= e(route('payments.start', ['reference' => $booking->reference])) ?>"><?= e(__('Pay :amount', ['amount' => money($booking->totalAmount, $booking->currency)])) ?></a>
            </div>
        <?php endif ?>
        <div class="panel-card"><div class="panel-body timeline-box">
            <div class="date"><span><?= e(__('Check-in')) ?></span><strong class="num"><?= e(fdate($booking->stay->checkIn, 'D j M')) ?></strong><span><?= e(__('from :time', ['time' => $booking->checkInTime])) ?></span></div>
            <div class="text-center text-muted small"><?= $this->insert('partials/nights', ['count' => $nights]) ?><br><?= e(__n(':count night|:count nights', $nights)) ?></div>
            <div class="date"><span><?= e(__('Check-out')) ?></span><strong class="num"><?= e(fdate($booking->stay->checkOut, 'D j M')) ?></strong><span><?= e($booking->stay->checkOut->format('Y')) ?></span></div>
        </div></div>
        <div class="row">
            <div class="col-md-6"><div class="panel-card"><div class="panel-head"><h3><?= e(__('Guest')) ?></h3></div><div class="panel-body"><dl class="kv" style="grid-template-columns: 100px 1fr">
                <dt><?= e(__('Name')) ?></dt><dd><?= e($booking->guestName) ?></dd>
                <dt><?= e(__('Email')) ?></dt><dd><?= e($booking->guestEmail) ?></dd>
                <dt><?= e(__('Mobile')) ?></dt><dd class="num"><bdi dir="ltr"><?= e($booking->guestPhone) ?></bdi></dd>
                <?php if ($booking->specialRequests): ?><dt><?= e(__('Requests')) ?></dt><dd><?= e($booking->specialRequests) ?></dd><?php endif ?>
            </dl></div></div></div>
            <div class="col-md-6"><div class="panel-card"><div class="panel-head"><h3><?= e(__('Price')) ?></h3></div><div class="panel-body">
                <ul class="nz-breakdown mt-0 pt-0" style="border:0">
                    <li><span><?= e(__(':rate × :count', ['rate' => money($booking->nightlyRate, $booking->currency), 'count' => $nights])) ?></span><span class="num"><?= e(money($booking->roomAmount ?: $booking->nightlyRate * $nights, $booking->currency)) ?></span></li>
                    <?php foreach ($extras as $x): ?><li><span><?= e(__($x['name'])) ?> × <?= (int) $x['quantity'] ?></span><span class="num"><?= e(money($x['amount'], $booking->currency)) ?></span></li><?php endforeach ?>
                    <?php if ($booking->discountAmount > 0): ?><li><span><?= e(__('Code :code', ['code' => (string) $booking->promoCode])) ?></span><span class="num nz-saving">−<?= e(money($booking->discountAmount, $booking->currency)) ?></span></li><?php endif ?>
                    <?php if ($booking->pointsAmount > 0): ?><li><span><?= e(__(':count Nuzul points', ['count' => number_format($booking->pointsRedeemed)])) ?></span><span class="num nz-saving">−<?= e(money($booking->pointsAmount, $booking->currency)) ?></span></li><?php endif ?>
                </ul>
                <div class="total-row"><span><?= e(__('Total')) ?> <small class="nz-muted"><?= e(__('VAT included')) ?></small></span><strong class="num"><?= e(money($booking->totalAmount, $booking->currency)) ?></strong></div>
                <p class="nz-muted small mt-2 mb-0"><?= e(__($booking->paymentStatus === 'paid' ? 'Paid online' : ($booking->paymentStatus === 'refunded' ? 'Refunded' : ($booking->paymentMethod->value === 'pay_at_hotel' ? 'Pay at the hotel' : 'Not paid yet')))) ?></p>
                <?php if ($booking->companyName): ?><p class="small mt-2 mb-0"><?= e(__('Invoiced to :company', ['company' => $booking->companyName])) ?><?= $booking->companyVat ? ' · ' . e(__('VAT :number', ['number' => $booking->companyVat])) : '' ?></p><?php endif ?>
                <?php foreach ($invoices as $inv): ?>
                    <p class="mb-0 mt-2"><a href="<?= e(route('invoices.guest', ['reference' => $booking->reference, 'id' => $inv['id']])) ?>"><span class="fa fa-file-text-o mr-1"></span><?= e(__($inv['type'] === 'invoice' ? 'Tax invoice :number' : 'Credit note :number', ['number' => $inv['number']])) ?></a></p>
                <?php endforeach ?>
            </div></div></div>
        </div>
        <div class="panel-card"><div class="panel-body d-flex flex-wrap justify-content-between align-items-center">
            <div class="mb-2 mb-md-0">
                <?php if ($booking->guestCanCancel($now)): ?>
                    <?= e(__('Free cancellation until')) ?> <strong class="num"><?= e(fdate($booking->freeCancellationDeadline(), 'j M Y, H:i')) ?></strong>
                <?php elseif (in_array($booking->status->value, ['pending', 'confirmed'], true)): ?>
                    <span class="text-muted"><?= e(__('The free cancellation window has passed. Contact the hotel to change this booking.')) ?></span>
                <?php else: ?>
                    <span class="text-muted"><?= e(__('This booking is :status.', ['status' => __($booking->status->label())])) ?></span>
                <?php endif ?>
            </div>
            <div class="d-flex">
                <a class="btn btn-white border me-2" href="<?= e(route('hotels.show', ['slug' => $booking->hotelSlug])) ?>"><?= e(__('View hotel')) ?></a>
                <?php if ($booking->guestCanCancel($now)): ?>
                    <form method="post" action="<?= e(route('bookings.cancel', ['reference' => $booking->reference])) ?>" data-confirm="<?= e(__('Cancel this booking? This cannot be undone.')) ?>">
                        <?= csrf_field() ?><button class="btn btn-outline-danger" type="submit"><?= e(__('Cancel booking')) ?></button>
                    </form>
                <?php endif ?>
            </div>
        </div></div>
    </div>
</section>
