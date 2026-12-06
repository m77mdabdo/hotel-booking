<?php /** @var App\Modules\Booking\Domain\Booking $booking */ $this->layout('layouts/app', ['title' => 'Pay for your booking']) ?>
<?= $this->insert('partials/page-hero', ['heading' => 'Secure payment', 'crumb' => 'Payment']) ?>
<section class="ftco-section"><div class="container" style="max-width: 600px">
    <div class="panel-card"><div class="panel-body">
        <span class="key-tag mb-3"><?= e($booking->reference) ?></span>
        <h3 style="font-family: 'Playfair Display', serif;">Pay <?= e(money($booking->totalAmount, $booking->currency)) ?></h3>
        <p class="text-muted"><?= e($booking->hotelName) ?> · <?= e($booking->roomTypeName) ?> · held until <span class="num"><?= e($booking->expiresAt?->format('H:i')) ?></span></p>
        <form method="post" action="<?= e(route('payments.pay', ['reference' => $booking->reference])) ?>">
            <?= csrf_field() ?>
            <?php foreach ($gateways as $i => $g): ?>
                <label class="choice"><input type="radio" name="gateway" value="<?= e($g['code']) ?>"<?= $i === 0 ? ' checked' : '' ?>><span><strong><?= e($g['label']) ?></strong></span></label>
            <?php endforeach ?>
            <button class="btn btn-primary py-3 px-5" type="submit" data-once><span class="fa fa-lock mr-2"></span>Continue to payment</button>
        </form>
    </div></div>
</div></section>
