<?php
/** @var App\Modules\Booking\Domain\Stay $stay */
$this->layout('layouts/app', ['title' => __('Confirm your stay')]);
$nights = $stay->nights();
$method = old('payment_method', 'pay_at_hotel');
?>
<?= $this->insert('partials/page-hero', ['heading' => __('Confirm your stay'), 'crumb' => $roomType['hotel_name'], 'image' => $roomType['image']]) ?>
<section class="ftco-section">
    <div class="container">
        <?= $this->insert('partials/flash') ?>
        <p class="mb-4"><a href="<?= e($hotelUrl . '?' . http_build_query(['check_in' => $stay->checkInString(), 'check_out' => $stay->checkOutString(), 'guests' => $guests])) ?>"><span class="fa fa-long-arrow-left flip-rtl mr-1"></span> <?= e(__('Back to :hotel', ['hotel' => $roomType['hotel_name']])) ?></a></p>
        <?php if ($soldOut): ?>
            <div class="alert alert-danger"><?= e(__('This room type has just sold out for these dates. Go back and pick other dates or another room.')) ?></div>
        <?php endif ?>
        <div class="row">
            <div class="col-lg-8">
                <form method="post" action="<?= e(route('bookings.store')) ?>" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="room_type_id" value="<?= (int) $roomType['room_type_id'] ?>">
                    <input type="hidden" name="check_in" value="<?= e($stay->checkInString()) ?>">
                    <input type="hidden" name="check_out" value="<?= e($stay->checkOutString()) ?>">
                    <input type="hidden" name="idempotency_key" value="<?= e($idempotencyKey) ?>">
                    <div class="panel-card">
                        <div class="panel-head"><h3><?= e(__('Guest details')) ?></h3></div>
                        <div class="panel-body"><div class="row">
                            <div class="col-md-6 form-group"><label class="form-label" for="guest_name"><?= e(__('Full name')) ?></label><input class="form-control" id="guest_name" name="guest_name" value="<?= e(old('guest_name', $user->name)) ?>" autocomplete="name" required<?= invalid('guest_name') ?>><?= field_error('guest_name') ?></div>
                            <div class="col-md-6 form-group"><label class="form-label" for="guest_phone"><?= e(__('Mobile')) ?></label><input class="form-control" type="tel" id="guest_phone" name="guest_phone" value="<?= e(old('guest_phone', (string) $user->phone)) ?>" placeholder="<?= e(__('+966 5x xxx xxxx')) ?>" autocomplete="tel" required<?= invalid('guest_phone') ?>><?= field_error('guest_phone') ?></div>
                            <div class="col-md-8 form-group"><label class="form-label" for="guest_email"><?= e(__('Email for the confirmation')) ?></label><input class="form-control" type="email" id="guest_email" name="guest_email" value="<?= e(old('guest_email', $user->email)) ?>" autocomplete="email" required<?= invalid('guest_email') ?>><?= field_error('guest_email') ?></div>
                            <div class="col-md-4 form-group"><label class="form-label" for="guests"><?= e(__('Guests')) ?></label>
                                <select class="form-control" id="guests" name="guests"<?= invalid('guests') ?>><?php for ($g = 1; $g <= $roomType['max_guests']; $g++): ?><option value="<?= $g ?>"<?= selected($g, old('guests', (string) $guests)) ?>><?= $g ?></option><?php endfor ?></select><?= field_error('guests') ?></div>
                            <div class="col-12 form-group mb-0"><label class="form-label" for="special_requests"><?= e(__('Requests for the hotel (optional)')) ?></label><textarea class="form-control" id="special_requests" name="special_requests" rows="3" maxlength="500" placeholder="<?= e(__('Late arrival, extra pillows, connecting rooms…')) ?>"><?= e(old('special_requests')) ?></textarea></div>
                        </div></div>
                    </div>
                    <div class="panel-card">
                        <div class="panel-head"><h3><?= e(__('Payment')) ?></h3></div>
                        <div class="panel-body">
                            <label class="choice"><input type="radio" name="payment_method" value="pay_at_hotel"<?= $method === 'pay_at_hotel' ? ' checked' : '' ?>><span><strong><?= e(__('Pay at the hotel')) ?></strong><small><?= e(__('Confirmed now. Pay on arrival.')) ?></small></span></label>
                            <?php foreach ($gateways as $g): ?>
                                <label class="choice"><input type="radio" name="payment_method" value="online" data-gateway="<?= e($g['code']) ?>"<?= $method === 'online' && old('gateway', $gateways[0]['code']) === $g['code'] ? ' checked' : '' ?>><span><strong><?= e(__('Pay now — :gateway', ['gateway' => __($g['label'])])) ?></strong><small><?= e(__('Your room is held while you pay. Secure checkout.')) ?></small></span></label>
                            <?php endforeach ?>
                            <input type="hidden" name="gateway" value="<?= e(old('gateway', $gateways[0]['code'] ?? '')) ?>" data-gateway-field>
                            <?= field_error('payment_method') ?>
                        </div>
                    </div>
                    <button class="btn btn-primary py-3 px-5" type="submit" data-once<?= $soldOut ? ' disabled' : '' ?>><?= e(__('Book for :total', ['total' => money($quote['total']->amount, $quote['total']->currency)])) ?></button>
                    <p class="text-muted small mt-3"><?= e(__n('Free cancellation until :count hour before check-in (:time on arrival day).|Free cancellation until :count hours before check-in (:time on arrival day).', (int) $roomType['free_cancellation_hours'], ['time' => $roomType['check_in_time']])) ?></p>
                </form>
            </div>
            <div class="col-lg-4">
                <div class="panel-card summary-card">
                    <div class="img" style="background-image: url('<?= e(image_url($roomType['image'])) ?>');"></div>
                    <div class="panel-body">
                        <p class="text-muted small mb-1"><?= e($roomType['hotel_name']) ?></p>
                        <h3 class="font-heading" style="font-size: 22px;"><?= e($roomType['room_type_name']) ?></h3>
                        <dl class="kv mt-3" style="grid-template-columns: 90px 1fr">
                            <dt><?= e(__('Check-in')) ?></dt><dd class="num"><?= e(fdate($stay->checkIn, 'D, j M Y')) ?></dd>
                            <dt><?= e(__('Check-out')) ?></dt><dd class="num"><?= e(fdate($stay->checkOut, 'D, j M Y')) ?></dd>
                            <dt><?= e(__('Length')) ?></dt><dd><?= $this->insert('partials/nights', ['count' => $nights]) ?> <?= e(__n(':count night|:count nights', $nights)) ?></dd>
                            <dt><?= e(__('Rate')) ?></dt><dd class="num"><?= e(money($quote['nightly']->amount, $quote['nightly']->currency)) ?> × <?= $nights ?></dd>
                        </dl>
                        <div class="total-row"><span><?= e(__('Total')) ?></span><strong class="num"><?= e(money($quote['total']->amount, $quote['total']->currency)) ?></strong></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
