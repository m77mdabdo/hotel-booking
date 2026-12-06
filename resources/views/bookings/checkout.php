<?php
/** @var App\Modules\Booking\Domain\Stay $stay */
$this->layout('layouts/app', ['title' => 'Confirm your stay']);
$nights = $stay->nights();
$method = old('payment_method', 'pay_at_hotel');
?>
<?= $this->insert('partials/page-hero', ['heading' => 'Confirm your stay', 'crumb' => $roomType['hotel_name'], 'image' => $roomType['image']]) ?>
<section class="ftco-section">
    <div class="container">
        <?= $this->insert('partials/flash') ?>
        <p class="mb-4"><a href="<?= e($hotelUrl . '?' . http_build_query(['check_in' => $stay->checkInString(), 'check_out' => $stay->checkOutString(), 'guests' => $guests])) ?>"><span class="fa fa-long-arrow-left mr-1"></span> Back to <?= e($roomType['hotel_name']) ?></a></p>
        <?php if ($soldOut): ?>
            <div class="alert alert-danger">This room type has just sold out for these dates. Go back and pick other dates or another room.</div>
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
                        <div class="panel-head"><h3>Guest details</h3></div>
                        <div class="panel-body"><div class="row">
                            <div class="col-md-6 form-group"><label class="form-label" for="guest_name">Full name</label><input class="form-control" id="guest_name" name="guest_name" value="<?= e(old('guest_name', $user->name)) ?>" autocomplete="name" required<?= invalid('guest_name') ?>><?= field_error('guest_name') ?></div>
                            <div class="col-md-6 form-group"><label class="form-label" for="guest_phone">Mobile</label><input class="form-control" type="tel" id="guest_phone" name="guest_phone" value="<?= e(old('guest_phone', (string) $user->phone)) ?>" placeholder="+966 5x xxx xxxx" autocomplete="tel" required<?= invalid('guest_phone') ?>><?= field_error('guest_phone') ?></div>
                            <div class="col-md-8 form-group"><label class="form-label" for="guest_email">Email for the confirmation</label><input class="form-control" type="email" id="guest_email" name="guest_email" value="<?= e(old('guest_email', $user->email)) ?>" autocomplete="email" required<?= invalid('guest_email') ?>><?= field_error('guest_email') ?></div>
                            <div class="col-md-4 form-group"><label class="form-label" for="guests">Guests</label>
                                <select class="form-control" id="guests" name="guests"<?= invalid('guests') ?>><?php for ($g = 1; $g <= $roomType['max_guests']; $g++): ?><option value="<?= $g ?>"<?= selected($g, old('guests', (string) $guests)) ?>><?= $g ?></option><?php endfor ?></select><?= field_error('guests') ?></div>
                            <div class="col-12 form-group mb-0"><label class="form-label" for="special_requests">Requests for the hotel (optional)</label><textarea class="form-control" id="special_requests" name="special_requests" rows="3" maxlength="500" placeholder="Late arrival, extra pillows, connecting rooms…"><?= e(old('special_requests')) ?></textarea></div>
                        </div></div>
                    </div>
                    <div class="panel-card">
                        <div class="panel-head"><h3>Payment</h3></div>
                        <div class="panel-body">
                            <label class="choice"><input type="radio" name="payment_method" value="pay_at_hotel"<?= $method === 'pay_at_hotel' ? ' checked' : '' ?>><span><strong>Pay at the hotel</strong><small>Confirmed now. Pay on arrival.</small></span></label>
                            <?php foreach ($gateways as $g): ?>
                                <label class="choice"><input type="radio" name="payment_method" value="online" data-gateway="<?= e($g['code']) ?>"<?= $method === 'online' && old('gateway', $gateways[0]['code']) === $g['code'] ? ' checked' : '' ?>><span><strong>Pay now — <?= e($g['label']) ?></strong><small>Your room is held while you pay. Secure checkout.</small></span></label>
                            <?php endforeach ?>
                            <input type="hidden" name="gateway" value="<?= e(old('gateway', $gateways[0]['code'] ?? '')) ?>" data-gateway-field>
                            <?= field_error('payment_method') ?>
                        </div>
                    </div>
                    <button class="btn btn-primary py-3 px-5" type="submit" data-once<?= $soldOut ? ' disabled' : '' ?>>Book for <?= e($quote['total']->format()) ?></button>
                    <p class="text-muted small mt-3">Free cancellation until <?= $roomType['free_cancellation_hours'] ?> hours before check-in (<?= e($roomType['check_in_time']) ?> on arrival day).</p>
                </form>
            </div>
            <div class="col-lg-4">
                <div class="panel-card summary-card">
                    <div class="img" style="background-image: url('<?= e(image_url($roomType['image'])) ?>');"></div>
                    <div class="panel-body">
                        <p class="text-muted small mb-1"><?= e($roomType['hotel_name']) ?></p>
                        <h3 style="font-family: 'Playfair Display', serif; font-size: 22px;"><?= e($roomType['room_type_name']) ?></h3>
                        <dl class="kv mt-3" style="grid-template-columns: 90px 1fr">
                            <dt>Check-in</dt><dd class="num"><?= e($stay->checkIn->format('D, j M Y')) ?></dd>
                            <dt>Check-out</dt><dd class="num"><?= e($stay->checkOut->format('D, j M Y')) ?></dd>
                            <dt>Length</dt><dd><?= $this->insert('partials/nights', ['count' => $nights]) ?> <?= $nights ?> night<?= $nights > 1 ? 's' : '' ?></dd>
                            <dt>Rate</dt><dd class="num"><?= e($quote['nightly']->format()) ?> × <?= $nights ?></dd>
                        </dl>
                        <div class="total-row"><span>Total</span><strong class="num"><?= e($quote['total']->format()) ?></strong></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
