<?php $this->layout('layouts/app', ['title' => __('Notifications')]) ?>
<?= $this->insert('partials/page-hero', ['heading' => __('Notifications'), 'crumb' => __('Notifications')]) ?>
<section class="ftco-section"><div class="container" style="max-width: 860px">
    <?= $this->insert('partials/flash') ?>
    <div class="d-flex justify-content-end mb-3">
        <form method="post" action="<?= e(route('notifications.read-all')) ?>"><?= csrf_field() ?><button class="btn btn-white border btn-sm" type="submit"><span class="fa fa-check mr-1"></span><?= e(__('Mark all read')) ?></button></form>
    </div>
    <?php if ($items === []): ?>
        <div class="empty-state"><h3><?= e(__('You\'re all caught up')) ?></h3><p class="mb-0"><?= e(__('Booking updates, payments and hotel news will appear here.')) ?></p></div>
    <?php else: ?>
        <div class="panel-card">
            <?php foreach ($items as $n): ?>
                <a class="list-row<?= $n['read'] ? '' : ' unread' ?>" href="<?= e(route('notifications.open', ['id' => $n['id']])) ?>">
                    <div><strong><?= e($n['title']) ?></strong><div class="text-muted small"><?= e($n['body']) ?></div></div>
                    <time class="text-muted small text-nowrap num" datetime="<?= e($n['created_at']) ?>"><?= e(fdate($n['created_at'], 'j M, H:i')) ?></time>
                </a>
            <?php endforeach ?>
        </div>
        <?php if ($next !== null): ?><div class="text-center"><a class="btn btn-primary" href="<?= e(route('notifications.index', ['before' => $next])) ?>"><?= e(__('Older')) ?></a></div><?php endif ?>
    <?php endif ?>
</div></section>
