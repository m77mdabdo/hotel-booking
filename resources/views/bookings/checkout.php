<?php
/** @var App\Modules\Booking\Domain\Stay $stay */
$this->layout('layouts/app', ['title' => __('Confirm your stay')]);
$nights = $stay->nights();
$method = old('payment_method', 'pay_at_hotel');
$pricing = App\Modules\Hotel\Application\ExtrasService::PRICING;
$selectedExtras = array_map('intval', (array) (app(App\Core\Session\Session::class)->getFlash('old', [])['extras'] ?? []));
$maxRooms = max(1, min(App\Modules\Booking\Application\CheckoutPricing::MAX_ROOMS, $freeRooms));
$quoteUrl = route('bookings.quote', ['roomType' => $roomType['room_type_id']]);
?>
<?= $this->insert('partials/page-hero', ['heading' => __('Confirm your stay'), 'crumb' => $roomType['hotel_name'], 'image' => $roomType['image']]) ?>
<section class="nz-section">
    <div class="container">
        <?= $this->insert('partials/flash') ?>
        <p class="mb-4"><a href="<?= e($hotelUrl . '?' . http_build_query(['check_in' => $stay->checkInString(), 'check_out' => $stay->checkOutString(), 'guests' => $guests])) ?>"><span class="fa fa-long-arrow-left flip-rtl mr-1"></span> <?= e(__('Back to :hotel', ['hotel' => $roomType['hotel_name']])) ?></a></p>
        <?php if ($soldOut): ?>
            <div class="alert alert-danger"><?= e(__('This room type has just sold out for these dates. Go back and pick other dates or another room.')) ?></div>
        <?php endif ?>
        <form method="post" action="<?= e(route('bookings.store')) ?>" novalidate data-checkout data-quote-url="<?= e($quoteUrl) ?>"
              data-stay="<?= e(http_build_query(['check_in' => $stay->checkInString(), 'check_out' => $stay->checkOutString()])) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="room_type_id" value="<?= (int) $roomType['room_type_id'] ?>">
            <input type="hidden" name="check_in" value="<?= e($stay->checkInString()) ?>">
            <input type="hidden" name="check_out" value="<?= e($stay->checkOutString()) ?>">
            <input type="hidden" name="idempotency_key" value="<?= e($idempotencyKey) ?>">
            <div class="row">
                <div class="col-lg-8">
                    <div class="panel-card">
                        <div class="panel-head"><h3><?= e(__('Guest details')) ?></h3></div>
                        <div class="panel-body"><div class="row">
                            <div class="col-md-6 form-group"><label class="form-label" for="guest_name"><?= e(__('Full name')) ?></label><input class="form-control" id="guest_name" name="guest_name" value="<?= e(old('guest_name', $user->name)) ?>" autocomplete="name" required<?= invalid('guest_name') ?>><?= field_error('guest_name') ?></div>
                            <div class="col-md-6 form-group"><label class="form-label" for="guest_phone"><?= e(__('Mobile')) ?></label><input class="form-control" type="tel" id="guest_phone" name="guest_phone" value="<?= e(old('guest_phone', (string) $user->phone)) ?>" placeholder="+966 5x xxx xxxx" autocomplete="tel" required<?= invalid('guest_phone') ?>><?= field_error('guest_phone') ?></div>
                            <div class="col-md-6 form-group"><label class="form-label" for="guest_email"><?= e(__('Email for the confirmation')) ?></label><input class="form-control" type="email" id="guest_email" name="guest_email" value="<?= e(old('guest_email', $user->email)) ?>" autocomplete="email" required<?= invalid('guest_email') ?>><?= field_error('guest_email') ?></div>
                            <div class="col-md-3 col-6 form-group"><label class="form-label" for="guests"><?= e(__('Guests per room')) ?></label>
                                <select class="form-control" id="guests" name="guests" data-quote<?= invalid('guests') ?>><?php for ($g = 1; $g <= $roomType['max_guests']; $g++): ?><option value="<?= $g ?>"<?= selected($g, old('guests', (string) $guests)) ?>><?= $g ?></option><?php endfor ?></select><?= field_error('guests') ?></div>
                            <div class="col-md-3 col-6 form-group"><label class="form-label" for="rooms"><?= e(__('Rooms')) ?></label>
                                <select class="form-control" id="rooms" name="rooms" data-quote<?= invalid('rooms') ?>><?php for ($r = 1; $r <= $maxRooms; $r++): ?><option value="<?= $r ?>"<?= selected($r, old('rooms', '1')) ?>><?= $r ?></option><?php endfor ?></select><?= field_error('rooms') ?></div>
                            <div class="col-12 form-group mb-0"><label class="form-label" for="special_requests"><?= e(__('Requests for the hotel (optional)')) ?></label><textarea class="form-control" id="special_requests" name="special_requests" rows="3" maxlength="500" placeholder="<?= e(__('Late arrival, extra pillows, connecting rooms…')) ?>"><?= e(old('special_requests')) ?></textarea></div>
                        </div></div>
                    </div>

                    <?php if ($extras !== []): ?>
                    <div class="panel-card">
                        <div class="panel-head"><h3><?= e(__('Add to your stay')) ?></h3></div>
                        <div class="panel-body nz-extras">
                            <?php foreach ($extras as $x): ?>
                                <label class="choice"><input type="checkbox" name="extras[]" value="<?= (int) $x['id'] ?>" data-quote<?= in_array($x['id'], $selectedExtras, true) ? ' checked' : '' ?>>
                                    <span><strong><?= e(__($x['name'])) ?></strong><small><?= e(money($x['price'], $roomType['currency'])) ?> · <?= e(mb_strtolower(__($pricing[$x['pricing']]))) ?></small></span></label>
                            <?php endforeach ?>
                            <?= field_error('extras') ?>
                        </div>
                    </div>
                    <?php endif ?>

                    <div class="panel-card">
                        <div class="panel-head"><h3><?= e(__('Discounts')) ?></h3></div>
                        <div class="panel-body">
                            <div class="form-group">
                                <label class="form-label" for="promo_code"><?= e(__('Promo code')) ?></label>
                                <div class="nz-inline">
                                    <input class="form-control" id="promo_code" name="promo_code" value="<?= e(old('promo_code')) ?>" autocomplete="off" dir="ltr" maxlength="40"<?= invalid('promo_code') ?>>
                                    <button class="btn btn-white border px-4" type="button" data-apply-promo><?= e(__('Apply')) ?></button>
                                </div>
                                <p class="field-error" data-promo-error hidden></p>
                                <p class="nz-ok small" data-promo-ok hidden></p>
                                <?= field_error('promo_code') ?>
                            </div>
                            <div class="form-group mb-0">
                                <label class="form-label" for="points"><?= e(__('Nuzul points')) ?></label>
                                <?php if ($price['points_available'] > 0): ?>
                                    <div class="nz-inline">
                                        <input class="form-control num" type="number" id="points" name="points" min="0" max="<?= (int) $price['points_available'] ?>" step="10" value="<?= e(old('points', '0')) ?>" data-quote<?= invalid('points') ?>>
                                        <button class="btn btn-white border px-4" type="button" data-use-points="<?= (int) $price['points_available'] ?>"><?= e(__('Use :count', ['count' => number_format($price['points_available'])])) ?></button>
                                    </div>
                                    <p class="nz-muted small mb-0"><?= e(__('You have :balance points. 100 points = SAR 5, up to half of the booking.', ['balance' => number_format($pointsBalance)])) ?></p>
                                <?php else: ?>
                                    <p class="nz-muted small mb-0"><?= e($pointsBalance > 0 ? __('You have :balance points; you can use them from 100 points on a one-room booking.', ['balance' => number_format($pointsBalance)]) : __('You earn points on every completed stay — 1 point for each SAR 1.')) ?></p>
                                <?php endif ?>
                                <?= field_error('points') ?>
                            </div>
                        </div>
                    </div>

                    <details class="panel-card nz-company"<?= old('company_name') !== '' || error('company_vat') ? ' open' : '' ?>>
                        <summary class="panel-head"><h3><?= e(__('Business trip? Invoice a company')) ?></h3></summary>
                        <div class="panel-body"><div class="row">
                            <div class="col-md-7 form-group"><label class="form-label" for="company_name"><?= e(__('Company name')) ?></label><input class="form-control" id="company_name" name="company_name" value="<?= e(old('company_name')) ?>" autocomplete="organization"<?= invalid('company_name') ?>><?= field_error('company_name') ?></div>
                            <div class="col-md-5 form-group"><label class="form-label" for="company_vat"><?= e(__('VAT number')) ?></label><input class="form-control num" id="company_vat" name="company_vat" value="<?= e(old('company_vat')) ?>" inputmode="numeric" maxlength="15" dir="ltr" placeholder="3xxxxxxxxxxxxx3"<?= invalid('company_vat') ?>><?= field_error('company_vat') ?></div>
                        </div><p class="nz-muted small mb-0"><?= e(__('The tax invoice is issued to the company. Bookings of several rooms are paid at the hotel or by invoice.')) ?></p></div>
                    </details>

                    <div class="panel-card">
                        <div class="panel-head"><h3><?= e(__('Payment')) ?></h3></div>
                        <div class="panel-body">
                            <label class="choice"><input type="radio" name="payment_method" value="pay_at_hotel"<?= $method === 'pay_at_hotel' ? ' checked' : '' ?>><span><strong><?= e(__('Pay at the hotel')) ?></strong><small><?= e(__('Confirmed now. Pay on arrival.')) ?></small></span></label>
                            <?php foreach ($gateways as $g): ?>
                                <label class="choice" data-online-option><input type="radio" name="payment_method" value="online" data-gateway="<?= e($g['code']) ?>"<?= $method === 'online' && old('gateway', $gateways[0]['code']) === $g['code'] ? ' checked' : '' ?>><span><strong><?= e(__('Pay now — :gateway', ['gateway' => __($g['label'])])) ?></strong><small><?= e(__('Your room is held while you pay. Secure checkout.')) ?></small></span></label>
                            <?php endforeach ?>
                            <input type="hidden" name="gateway" value="<?= e(old('gateway', $gateways[0]['code'] ?? '')) ?>" data-gateway-field>
                            <?= field_error('payment_method') ?>
                        </div>
                    </div>
                    <button class="btn btn-primary py-3 px-5" type="submit" data-once data-book-button<?= $soldOut ? ' disabled' : '' ?>><?= e(__('Book for :total', ['total' => money($price['grand_total'], $price['currency'])])) ?></button>
                    <p class="text-muted small mt-3"><?= e(__n('Free cancellation until :count hour before check-in (:time on arrival day).|Free cancellation until :count hours before check-in (:time on arrival day).', (int) $roomType['free_cancellation_hours'], ['time' => $roomType['check_in_time']])) ?></p>
                </div>
                <div class="col-lg-4">
                    <aside class="panel-card summary-card nz-sticky" aria-live="polite">
                        <div class="img" style="background-image: url('<?= e(image_url($roomType['image'], 'assets/img/demo/room-1.jpg', 800)) ?>');"></div>
                        <div class="panel-body">
                            <p class="text-muted small mb-1"><?= e($roomType['hotel_name']) ?></p>
                            <h3 class="font-heading" style="font-size: 22px;"><?= e($roomType['room_type_name']) ?></h3>
                            <dl class="kv mt-3" style="grid-template-columns: 90px 1fr">
                                <dt><?= e(__('Check-in')) ?></dt><dd class="num"><?= e(fdate($stay->checkIn, 'D, j M Y')) ?></dd>
                                <dt><?= e(__('Check-out')) ?></dt><dd class="num"><?= e(fdate($stay->checkOut, 'D, j M Y')) ?></dd>
                                <dt><?= e(__('Length')) ?></dt><dd><?= $this->insert('partials/nights', ['count' => $nights]) ?> <?= e(__n(':count night|:count nights', $nights)) ?></dd>
                            </dl>
                            <ul class="nz-breakdown">
                                <li><span><?= e(__(':rate × :count', ['rate' => money($price['nightly'], $price['currency']), 'count' => $nights])) ?></span><span class="num" data-q="room"><?= e(money($price['room'], $price['currency'])) ?></span></li>
                                <li data-q-extras-wrap hidden><span><?= e(__('Add-on services')) ?></span><span class="num" data-q="extras_total"></span></li>
                                <li data-q-discount-wrap hidden><span data-q="promo"></span><span class="num nz-saving" data-q="discount"></span></li>
                                <li data-q-points-wrap hidden><span><?= e(__('Nuzul points')) ?></span><span class="num nz-saving" data-q="points"></span></li>
                                <li data-q-rooms-wrap hidden><span><?= e(__('Per room')) ?></span><span class="num" data-q="total"></span></li>
                            </ul>
                            <div class="total-row"><span><?= e(__('Total')) ?> <small class="nz-muted"><?= e(__('VAT included')) ?></small></span><strong class="num" data-q="grand_total"><?= e(money($price['grand_total'], $price['currency'])) ?></strong></div>
                        </div>
                    </aside>
                </div>
            </div>
        </form>
    </div>
</section>
