<?php /** @var App\Modules\Booking\Domain\Booking $booking */ $this->layout('layouts/app', ['title' => __('Pay for your booking')]) ?>
<?= $this->insert('partials/page-hero', ['heading' => __('Secure payment'), 'crumb' => __('Payment')]) ?>
<section class="ftco-section"><div class="container" style="max-width: 600px">
    <div class="panel-card"><div class="panel-body">
        <span class="key-tag mb-3"><?= e($booking->reference) ?></span>
        <h3 class="font-heading"><?= e(__('Pay :amount', ['amount' => money($booking->totalAmount, $booking->currency)])) ?></h3>
        <p class="text-muted"><?= e($booking->hotelName) ?> · <?= e($booking->roomTypeName) ?> · <?= e(__('held until :time', ['time' => $booking->expiresAt?->format('H:i') ?? ''])) ?></p>
        <form method="post" action="<?= e(route('payments.pay', ['reference' => $booking->reference])) ?>">
            <?= csrf_field() ?>
            <?php foreach ($gateways as $i => $g): ?>
                <label class="choice"><input type="radio" name="gateway" value="<?= e($g['code']) ?>"<?= $i === 0 ? ' checked' : '' ?>><span><strong><?= e(__($g['label'])) ?></strong></span></label>
            <?php endforeach ?>
            <button class="btn btn-primary py-3 px-5" type="submit" data-once><span class="fa fa-lock mr-2"></span><?= e(__('Continue to payment')) ?></button>
        </form>
    </div></div>
</div></section>
