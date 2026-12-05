<?php
/** @var App\Modules\Booking\Domain\Stay $stay */
$this->layout('layouts/app', ['title' => 'Confirm your stay']);
$nights = $stay->nights();
$hasOnline = $gateways !== [];
$method = old('payment_method', 'pay_at_hotel');
?>
<div class="container">
    <div class="checkout">
        <div class="stack" style="--gap: 20px">
            <div>
                <a class="secondary" href="<?= e($hotelUrl . '?' . http_build_query(['check_in' => $stay->checkInString(), 'check_out' => $stay->checkOutString(), 'guests' => $guests])) ?>">← Back to <?= e($roomType['hotel_name']) ?></a>
                <h1 class="display" style="font-size: 30px; margin-top: 8px">Confirm your stay</h1>
            </div>

            <?php if ($soldOut): ?>
                <div class="alert alert-error"><?= icon('alert') ?><span>This room type has just sold out for these dates. Go back and pick other dates or another room.</span></div>
            <?php endif ?>

            <form class="stack" style="--gap: 20px" method="post" action="<?= e(route('bookings.store')) ?>" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="room_type_id" value="<?= (int) $roomType['room_type_id'] ?>">
                <input type="hidden" name="check_in" value="<?= e($stay->checkInString()) ?>">
                <input type="hidden" name="check_out" value="<?= e($stay->checkOutString()) ?>">
                <input type="hidden" name="idempotency_key" value="<?= e($idempotencyKey) ?>">

                <section class="card">
                    <div class="card-head"><h2>Guest details</h2></div>
                    <div class="card-body form-grid form-grid-2">
                        <div class="field"><label for="guest_name">Full name</label><input class="input" id="guest_name" name="guest_name" value="<?= e(old('guest_name', $user->name)) ?>" autocomplete="name" required<?= invalid('guest_name') ?>><?= field_error('guest_name') ?></div>
                        <div class="field"><label for="guest_phone">Mobile</label><input class="input" type="tel" id="guest_phone" name="guest_phone" value="<?= e(old('guest_phone', (string) $user->phone)) ?>" placeholder="+966 5x xxx xxxx" autocomplete="tel" required<?= invalid('guest_phone') ?>><?= field_error('guest_phone') ?></div>
                        <div class="field"><label for="guest_email">Email for the confirmation</label><input class="input" type="email" id="guest_email" name="guest_email" value="<?= e(old('guest_email', $user->email)) ?>" autocomplete="email" required<?= invalid('guest_email') ?>><?= field_error('guest_email') ?></div>
                        <div class="field"><label for="guests">Guests</label>
                            <select class="select" id="guests" name="guests"<?= invalid('guests') ?>><?php for ($g = 1; $g <= $roomType['max_guests']; $g++): ?><option value="<?= $g ?>"<?= selected($g, old('guests', (string) $guests)) ?>><?= $g ?></option><?php endfor ?></select>
                            <?= field_error('guests') ?>
                        </div>
                        <div class="field span-2"><label for="special_requests">Requests for the hotel <span class="muted">(optional)</span></label><textarea class="textarea" id="special_requests" name="special_requests" maxlength="500" placeholder="Late arrival, extra pillows, connecting rooms…"><?= e(old('special_requests')) ?></textarea></div>
                    </div>
                </section>

                <section class="card">
                    <div class="card-head"><h2>Payment</h2></div>
                    <div class="card-body stack" style="--gap: 10px">
                        <label class="choice"><input type="radio" name="payment_method" value="pay_at_hotel"<?= $method === 'pay_at_hotel' ? ' checked' : '' ?>><span><strong>Pay at the hotel</strong><span class="secondary" style="font-size: 14px">Confirmed now. Pay on arrival.</span></span></label>
                        <?php if ($hasOnline): ?>
                            <label class="choice"><input type="radio" name="payment_method" value="online"<?= $method === 'online' ? ' checked' : '' ?>><span><strong>Pay now online</strong><span class="secondary" style="font-size: 14px">The room is held for you while you pay.</span></span></label>
                            <div class="field" style="padding-inline-start: 34px">
                                <label for="gateway">Online method</label>
                                <select class="select" id="gateway" name="gateway" style="max-width: 280px"><?php foreach ($gateways as $g): ?><option value="<?= e($g['code']) ?>"><?= e($g['label']) ?></option><?php endforeach ?></select>
                            </div>
                        <?php endif ?>
                        <?= field_error('payment_method') ?>
                    </div>
                </section>

                <button class="btn btn-primary btn-lg" type="submit" data-once<?= $soldOut ? ' disabled' : '' ?>>Book for <?= e($quote['total']->format()) ?></button>
                <p class="muted" style="font-size: 13px">Free cancellation until <?= $roomType['free_cancellation_hours'] ?> hours before check-in (<?= e($roomType['check_in_time']) ?> on arrival day).</p>
            </form>
        </div>

        <aside class="card summary">
            <div class="card-body">
                <div class="summary-media"><img src="<?= e(image_url($roomType['image'])) ?>" alt="" width="800" height="500"></div>
                <p class="muted" style="margin-top: 16px; font-size: 13px"><?= e($roomType['hotel_name']) ?></p>
                <h2 class="display" style="font-size: 22px"><?= e($roomType['room_type_name']) ?></h2>
                <dl>
                    <dt>Check-in</dt><dd class="num"><?= e($stay->checkIn->format('D, j M Y')) ?></dd>
                    <dt>Check-out</dt><dd class="num"><?= e($stay->checkOut->format('D, j M Y')) ?></dd>
                    <dt>Length</dt><dd><?= $this->insert('partials/nights', ['count' => $nights]) ?> <?= $nights ?> <?= $nights === 1 ? 'night' : 'nights' ?></dd>
                    <dt>Rate</dt><dd class="num"><?= e($quote['nightly']->format()) ?> × <?= $nights ?></dd>
                </dl>
                <div class="total-row"><span>Total</span><strong class="num"><?= e($quote['total']->format()) ?></strong></div>
            </div>
        </aside>
    </div>
</div>
