<?php $this->layout('layouts/app', ['title' => __('Nuzul points')]) ?>
<?= $this->insert('partials/page-hero', ['heading' => __('Nuzul points'), 'crumb' => __('Account')]) ?>
<section class="nz-section">
    <div class="container" style="max-width: 960px">
        <div class="nz-points">
            <div><span class="nz-muted"><?= e(__('Your balance')) ?></span><strong class="num"><?= number_format($balance) ?></strong><span><?= e(__('worth :amount on your next booking', ['amount' => money($balance * $pointValue)])) ?></span></div>
            <div><span class="nz-muted"><?= e(__('Earned so far')) ?></span><strong class="num"><?= number_format($lifetime) ?></strong><span><?= e(__('1 point for every SAR 1 paid on a completed stay')) ?></span></div>
        </div>
        <p class="nz-muted"><?= e(__('Use :min points or more at checkout to pay up to half of a one-room booking. Points of a cancelled booking come back to you.', ['min' => $minRedeem])) ?></p>
        <h2 class="nz-h3"><?= e(__('History')) ?></h2>
        <?php if ($history === []): ?>
            <div class="empty-state"><h3><?= e(__('No points yet')) ?></h3><p class="mb-0"><?= e(__('Your first points arrive when you check out of your next stay.')) ?></p><a class="btn btn-primary mt-3" href="<?= e(route('hotels.index')) ?>"><?= e(__('Find a hotel')) ?></a></div>
        <?php else: ?>
            <div class="panel-card">
                <?php foreach ($history as $h): ?>
                    <div class="list-row">
                        <div><strong><?= e(__(['earn' => 'Earned for a stay', 'redeem' => 'Used on a booking', 'refund' => 'Returned from a cancelled booking', 'reverse' => 'Reversed'][$h['type']])) ?></strong>
                            <div class="text-muted small"><?= e(fdate($h['created_at'], 'j M Y')) ?><?php if ($h['reference']): ?> · <a href="<?= e(route('bookings.show', ['reference' => $h['reference']])) ?>"><?= e($h['reference']) ?></a><?php endif ?></div></div>
                        <strong class="num <?= $h['points'] >= 0 ? 'nz-saving' : '' ?>" dir="ltr"><?= ($h['points'] >= 0 ? '+' : '') . number_format($h['points']) ?></strong>
                    </div>
                <?php endforeach ?>
            </div>
        <?php endif ?>
    </div>
</section>
