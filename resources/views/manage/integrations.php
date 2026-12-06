<?php
$this->layout('layouts/hotel', ['title' => __('Integrations'), 'hotel' => $hotel, 'role' => $role]);
$p = ['hotel' => $hotel->id];
?>
<div class="page-head">
    <div><h1><?= e(__('Integrations')) ?></h1><p><?= e(__('Send booking events to your own systems (PMS, channel manager, Slack bot) with signed webhooks.')) ?></p></div>
</div>

<?php if ($newSecret): ?>
    <div class="card mb-4" style="border-color:#0e6e73"><div class="card-body">
        <strong><?= e(__('Signing secret')) ?></strong> <?= e(__('— copy it now, it will not be shown again.')) ?>
        <div class="secret-box mt-2"><?= e($newSecret) ?></div>
    </div></div>
<?php endif ?>

<div class="grid grid-2">
    <section class="card">
        <div class="card-head"><h2><?= e(__('Add an endpoint')) ?></h2><span class="muted small"><?= count($endpoints) ?>/<?= App\Modules\Integration\Application\WebhookEndpoints::MAX_PER_HOTEL ?></span></div>
        <form class="card-body form-grid" method="post" action="<?= e(route('manage.integrations.store', $p)) ?>" novalidate>
            <?= csrf_field() ?>
            <div class="field"><label for="url"><?= e(__('Endpoint URL')) ?></label><input class="input" id="url" name="url" value="<?= e(old('url')) ?>" placeholder="https://pms.example.com/webhooks/nuzul" dir="ltr"<?= invalid('url') ?>><?= field_error('url') ?></div>
            <div class="field"><span class="label"><?= e(__('Events')) ?></span>
                <div class="checks">
                    <?php foreach ($events as $code => $label): ?>
                        <label class="check"><input type="checkbox" name="events[]" value="<?= e($code) ?>" checked> <?= e(__($label)) ?></label>
                    <?php endforeach ?>
                </div><?= field_error('events') ?>
            </div>
            <div><button class="btn btn-primary" type="submit"><?= icon('plus') ?> <?= e(__('Add endpoint')) ?></button></div>
        </form>
    </section>
    <section class="card">
        <div class="card-head"><h2><?= e(__('Verify our signature')) ?></h2></div>
        <div class="card-body">
            <p class="secondary small"><?= e(__('Every request carries the headers below. Compute HMAC-SHA256 of the timestamp, a dot and the raw body with your secret, and compare. Reject timestamps older than 5 minutes. Failed deliveries are retried 5 times with growing delays.')) ?></p>
            <p class="small" dir="ltr"><code>X-Nuzul-Event</code> · <code>X-Nuzul-Delivery</code> · <code>X-Nuzul-Signature: t=…,v1=…</code></p>
            <div class="code-sample" dir="ltr">$expected = hash_hmac('sha256', $t . '.' . $rawBody, $secret);
if (!hash_equals($expected, $v1) || abs(time() - $t) > 300) {
    http_response_code(400); exit;
}</div>
        </div>
    </section>
</div>

<section class="card mt-4">
    <div class="card-head"><h2><?= e(__('Endpoints')) ?></h2></div>
    <?php if ($endpoints === []): ?>
        <div class="card-body"><p class="muted mb-0"><?= e(__('No endpoints yet.')) ?></p></div>
    <?php else: ?>
        <div class="table-wrap"><table class="table">
            <thead><tr><th><?= e(__('URL')) ?></th><th><?= e(__('Events')) ?></th><th><?= e(__('Status')) ?></th><th></th></tr></thead>
            <tbody>
            <?php foreach ($endpoints as $w): ?>
                <tr>
                    <td style="max-width: 320px; word-break: break-all;"><bdi dir="ltr"><?= e($w['url']) ?></bdi><?php if ((int) $w['failed'] > 0): ?><br><span class="badge badge-danger"><?= e(__n(':count failed|:count failed', (int) $w['failed'])) ?></span><?php endif ?></td>
                    <td><?php foreach (explode(',', $w['events']) as $ev): ?><span class="event-pill"><?= e($ev) ?></span><?php endforeach ?></td>
                    <td><span class="badge <?= $w['is_active'] ? 'badge-ok' : '' ?>"><?= e(__($w['is_active'] ? 'Active' : 'Paused')) ?></span></td>
                    <td class="actions">
                        <form method="post" action="<?= e(route('manage.integrations.test', $p + ['id' => $w['id']])) ?>" style="display:inline"><?= csrf_field() ?><button class="btn btn-secondary btn-sm" type="submit"><?= e(__('Send test')) ?></button></form>
                        <form method="post" action="<?= e(route('manage.integrations.toggle', $p + ['id' => $w['id']])) ?>" style="display:inline"><?= csrf_field() ?><input type="hidden" name="active" value="<?= $w['is_active'] ? '0' : '1' ?>"><button class="btn btn-ghost btn-sm" type="submit"><?= e(__($w['is_active'] ? 'Pause' : 'Resume')) ?></button></form>
                        <form method="post" action="<?= e(route('manage.integrations.destroy', $p + ['id' => $w['id']])) ?>" style="display:inline" data-confirm="<?= e(__('Remove this endpoint? Its delivery log is removed too.')) ?>"><?= csrf_field() ?><?= method_field('DELETE') ?><button class="btn btn-danger btn-sm" type="submit"><?= e(__('Remove')) ?></button></form>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table></div>
    <?php endif ?>
</section>

<section class="card mt-4">
    <div class="card-head"><h2><?= e(__('Recent deliveries')) ?></h2></div>
    <?php if ($deliveries === []): ?>
        <div class="card-body"><p class="muted mb-0"><?= e(__('Deliveries appear here when bookings change.')) ?></p></div>
    <?php else: ?>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>#</th><th><?= e(__('Event')) ?></th><th><?= e(__('Status')) ?></th><th><?= e(__('Response')) ?></th><th><?= e(__('Attempts')) ?></th><th><?= e(__('Time')) ?></th><th></th></tr></thead>
            <tbody>
            <?php foreach ($deliveries as $d): ?>
                <tr>
                    <td class="num muted"><?= (int) $d['id'] ?></td>
                    <td><span class="event-pill"><?= e($d['event']) ?></span></td>
                    <td><span class="badge <?= $d['status'] === 'delivered' ? 'badge-ok' : ($d['status'] === 'failed' ? 'badge-danger' : 'badge-warn') ?>"><?= e(__(ucfirst($d['status']))) ?></span><?php if ($d['last_error']): ?><br><small class="muted"><?= e($d['last_error']) ?></small><?php endif ?></td>
                    <td class="num"><?= $d['response_code'] !== null ? (int) $d['response_code'] : '—' ?></td>
                    <td class="num"><?= (int) $d['attempts'] ?></td>
                    <td class="num muted"><?= e(fdate($d['created_at'], 'j M, H:i')) ?></td>
                    <td class="actions"><?php if ($d['status'] !== 'delivered'): ?><form method="post" action="<?= e(route('manage.integrations.redeliver', $p + ['delivery' => $d['id']])) ?>"><?= csrf_field() ?><button class="btn btn-secondary btn-sm" type="submit"><?= e(__('Redeliver')) ?></button></form><?php endif ?></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table></div>
    <?php endif ?>
</section>
