<?php $this->layout('layouts/app', ['title' => __('Test payment')]) ?>
<?= $this->insert('partials/page-hero', ['heading' => __('Sandbox checkout'), 'crumb' => __('Payment')]) ?>
<section class="ftco-section"><div class="container" style="max-width: 520px">
    <div class="panel-card"><div class="panel-body">
        <span class="status status-warn mb-3"><?= e(__('Sandbox — no real money moves')) ?></span>
        <h3 class="font-heading"><?= e(__('Approve test payment')) ?></h3>
        <p class="text-muted"><?= e(__('Booking :ref', ['ref' => $session['reference']])) ?></p>
        <div class="test-card mb-3"><div class="small" style="color:#b9ad97"><?= e(__('Test card')) ?></div><div style="font-size: 18px;">4242 4242 4242 4242</div></div>
        <div class="total-row mb-4" style="margin-top:0"><span><?= e(__('Amount')) ?></span><strong class="num"><?= e(money($session['amount'], $session['currency'])) ?></strong></div>
        <form method="post" action="<?= e(route('payments.sandbox.decide', ['ref' => $ref])) ?>">
            <?= csrf_field() ?>
            <button class="btn btn-primary py-3 px-4 me-2" type="submit" name="decision" value="approve" data-once><?= e(__('Approve payment')) ?></button>
            <button class="btn btn-white border py-3 px-4" type="submit" name="decision" value="decline"><?= e(__('Decline')) ?></button>
        </form>
    </div></div>
</div></section>
