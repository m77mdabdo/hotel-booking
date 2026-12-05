<?php $this->layout('layouts/app', ['title' => 'Test payment', 'hideFooter' => true]) ?>
<div class="container">
    <div class="card sandbox">
        <div class="card-body">
            <span class="badge badge-warn">Sandbox — no real money moves</span>
            <h1 class="display" style="font-size: 24px">Approve test payment</h1>
            <p class="secondary">Booking <?= e($session['reference']) ?></p>
            <div class="test-card">
                <div class="muted" style="color: #b9ad97; font-size: 12px">Test card</div>
                <div style="font-size: 18px; margin-top: 6px">4242 4242 4242 4242</div>
            </div>
            <div class="total-row" style="margin-top: 0"><span>Amount</span><strong class="num"><?= e(money($session['amount'], $session['currency'])) ?></strong></div>
            <form method="post" action="<?= e(route('payments.sandbox.decide', ['ref' => $ref])) ?>" class="row">
                <?= csrf_field() ?>
                <button class="btn btn-primary" type="submit" name="decision" value="approve" data-once>Approve payment</button>
                <button class="btn btn-secondary" type="submit" name="decision" value="decline">Decline</button>
            </form>
        </div>
    </div>
</div>
