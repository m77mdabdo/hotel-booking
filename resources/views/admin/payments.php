<?php $this->layout('admin/_layout', ['title' => 'Payments']) ?>
<div class="page-head"><div><h1>Payments</h1><p>Every checkout created at a payment provider, newest first.</p></div></div>
<div class="card table-wrap">
    <?php if ($payments === []): ?>
        <div class="card-body"><p class="muted mb-0">No payments yet.</p></div>
    <?php else: ?>
    <table class="table">
        <thead><tr><th>#</th><th>Booking</th><th>Provider</th><th>Provider ref</th><th>Amount</th><th>Status</th><th>Updated</th></tr></thead>
        <tbody>
        <?php foreach ($payments as $pay): ?>
            <tr>
                <td class="num muted"><?= (int) $pay['id'] ?></td>
                <td class="num"><?= e($pay['reference']) ?></td>
                <td><?= e(ucfirst($pay['provider'])) ?></td>
                <td class="num small"><?= e($pay['provider_ref']) ?><?php if (!empty($pay['capture_ref'])): ?><br><span class="muted"><?= e($pay['capture_ref']) ?></span><?php endif ?></td>
                <td class="num"><?= e(money((int) $pay['amount'], (string) $pay['currency'])) ?></td>
                <td><span class="badge <?= match ($pay['status']) { 'captured' => 'badge-ok', 'created' => 'badge-warn', 'failed' => 'badge-danger', default => '' } ?>"><?= e(ucfirst($pay['status'])) ?></span></td>
                <td class="num muted"><?= e(date('j M, H:i', strtotime($pay['updated_at']))) ?></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
    <?php endif ?>
</div>
<?php if ($next !== null): ?><div class="text-center mt-3"><a class="btn btn-secondary" href="<?= e(route('admin.payments', ['before' => $next])) ?>">Older</a></div><?php endif ?>
