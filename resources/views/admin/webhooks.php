<?php $this->layout('admin/_layout', ['title' => __('Webhook events')]) ?>
<div class="page-head"><div><h1><?= e(__('Webhook events')) ?></h1><p><?= e(__('Signed events received from payment providers. Each event is stored once and processed by the queue.')) ?></p></div></div>
<nav class="tabs" aria-label="<?= e(__('Filter by status')) ?>">
    <a href="<?= e(route('admin.webhooks')) ?>"<?= $status === null ? ' aria-current="page"' : '' ?>><?= e(__('All')) ?></a>
    <?php foreach (['processed', 'received', 'ignored', 'failed'] as $s): ?>
        <a href="<?= e(route('admin.webhooks', ['status' => $s])) ?>"<?= $status === $s ? ' aria-current="page"' : '' ?>><?= e(__(ucfirst($s))) ?></a>
    <?php endforeach ?>
</nav>
<div class="card table-wrap">
    <?php if ($events === []): ?>
        <div class="card-body"><p class="muted mb-0"><?= e(__('No webhook events.')) ?></p></div>
    <?php else: ?>
    <table class="table">
        <thead><tr><th>#</th><th><?= e(__('Provider')) ?></th><th><?= e(__('Event')) ?></th><th><?= e(__('Status')) ?></th><th><?= e(__('Attempts')) ?></th><th><?= e(__('Received')) ?></th><th></th></tr></thead>
        <tbody>
        <?php foreach ($events as $ev): ?>
            <tr>
                <td class="num muted"><?= (int) $ev['id'] ?></td>
                <td><?= e(__(ucfirst($ev['provider']))) ?></td>
                <td><span class="event-pill"><?= e($ev['event_type']) ?></span><br><small class="muted num"><?= e($ev['event_id']) ?></small></td>
                <td><span class="badge <?= match ($ev['status']) { 'processed' => 'badge-ok', 'received' => 'badge-warn', 'failed' => 'badge-danger', default => '' } ?>"><?= e(__(ucfirst($ev['status']))) ?></span><?php if ($ev['last_error']): ?><br><small class="muted"><?= e($ev['last_error']) ?></small><?php endif ?></td>
                <td class="num"><?= (int) $ev['attempts'] ?></td>
                <td class="num muted"><?= e(fdate($ev['received_at'], 'j M, H:i:s')) ?></td>
                <td class="actions"><?php if ($ev['status'] === 'failed'): ?><form method="post" action="<?= e(route('admin.webhooks.retry', ['id' => $ev['id']])) ?>"><?= csrf_field() ?><button class="btn btn-secondary btn-sm" type="submit"><?= e(__('Retry')) ?></button></form><?php endif ?></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
    <?php endif ?>
</div>
<?php if ($next !== null): ?><div class="text-center mt-3"><a class="btn btn-secondary" href="<?= e(route('admin.webhooks', array_filter(['status' => $status, 'before' => $next]))) ?>"><?= e(__('Older')) ?></a></div><?php endif ?>
