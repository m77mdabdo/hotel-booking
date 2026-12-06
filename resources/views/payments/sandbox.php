<?php $this->layout('layouts/app', ['title' => 'Test payment']) ?>
<?= $this->insert('partials/page-hero', ['heading' => 'Sandbox checkout', 'crumb' => 'Payment']) ?>
<section class="ftco-section"><div class="container" style="max-width: 520px">
    <div class="panel-card"><div class="panel-body">
        <span class="status status-warn mb-3">Sandbox — no real money moves</span>
        <h3 style="font-family: 'Playfair Display', serif;">Approve test payment</h3>
        <p class="text-muted">Booking <?= e($session['reference']) ?></p>
        <div class="test-card mb-3"><div class="small" style="color:#b9ad97">Test card</div><div style="font-size: 18px;">4242 4242 4242 4242</div></div>
        <div class="total-row mb-4" style="margin-top:0"><span>Amount</span><strong class="num"><?= e(money($session['amount'], $session['currency'])) ?></strong></div>
        <form method="post" action="<?= e(route('payments.sandbox.decide', ['ref' => $ref])) ?>">
            <?= csrf_field() ?>
            <button class="btn btn-primary py-3 px-4 mr-2" type="submit" name="decision" value="approve" data-once>Approve payment</button>
            <button class="btn btn-white border py-3 px-4" type="submit" name="decision" value="decline">Decline</button>
        </form>
    </div></div>
</div></section>
