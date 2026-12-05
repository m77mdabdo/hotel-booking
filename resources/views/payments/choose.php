<?php /** @var App\Modules\Booking\Domain\Booking $booking */ $this->layout('layouts/app', ['title' => 'Pay for your booking']) ?>
<div class="container section" style="max-width: 560px">
    <div class="card"><div class="card-body stack">
        <span class="key-tag"><?= e($booking->reference) ?></span>
        <h1 class="display" style="font-size: 26px">Pay <?= e(money($booking->totalAmount, $booking->currency)) ?></h1>
        <p class="secondary"><?= e($booking->hotelName) ?> · <?= e($booking->roomTypeName) ?> · held until <span class="num"><?= e($booking->expiresAt?->format('H:i')) ?></span></p>
        <form method="post" action="<?= e(route('payments.pay', ['reference' => $booking->reference])) ?>" class="stack" style="--gap: 10px">
            <?= csrf_field() ?>
            <?php foreach ($gateways as $i => $g): ?>
                <label class="choice"><input type="radio" name="gateway" value="<?= e($g['code']) ?>"<?= $i === 0 ? ' checked' : '' ?>><span><strong><?= e($g['label']) ?></strong></span></label>
            <?php endforeach ?>
            <button class="btn btn-primary btn-lg" type="submit" data-once><?= icon('credit-card') ?> Continue to payment</button>
        </form>
    </div></div>
</div>
