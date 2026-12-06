<?php $this->layout('admin/_layout', ['title' => __('Messages')]) ?>
<div class="page-head"><div><h1><?= e(__('Messages')) ?></h1><p><?= e(__('Sent from the contact page. Open ones first.')) ?></p></div></div>
<?php if ($messages === []): ?>
    <div class="empty"><h2><?= e(__('No messages')) ?></h2></div>
<?php else: ?>
    <div class="stack" style="--gap: 12px">
        <?php foreach ($messages as $m): ?>
            <section class="card"<?= $m['handled_at'] ? ' style="opacity:.65"' : '' ?>>
                <div class="card-body">
                    <div class="hstack" style="justify-content: space-between">
                        <div><strong style="font-weight: 600"><?= e($m['name']) ?></strong> <a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a>
                            <div class="muted" style="font-size: 13px"><?= e(__(ucfirst((string) $m['topic']))) ?><?= $m['reference'] ? ' · ' . e($m['reference']) : '' ?> · <?= e(fdate((string) $m['created_at'], 'j M Y, H:i')) ?></div></div>
                        <?php if (!$m['handled_at']): ?>
                            <form method="post" action="<?= e(route('admin.messages.handle', ['id' => $m['id']])) ?>"><?= csrf_field() ?><button class="btn btn-secondary btn-sm" type="submit"><?= e(__('Mark as handled')) ?></button></form>
                        <?php else: ?><span class="badge badge-ok"><?= e(__('Handled')) ?></span><?php endif ?>
                    </div>
                    <p style="margin: 10px 0 0; white-space: pre-line"><?= e($m['message']) ?></p>
                </div>
            </section>
        <?php endforeach ?>
    </div>
<?php endif ?>
