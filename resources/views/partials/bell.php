<?php
/** Notification bell (server-rendered, then refreshed by app.js polling /notifications/feed). */
$center = app(App\Modules\Notification\Application\NotificationCenter::class);
$unread = $center->unreadCount($currentUser->id);
$items = $center->latest($currentUser->id, 6);
?>
<li class="nav-item dropdown" data-bell data-feed="<?= e(route('notifications.feed')) ?>" data-open-base="<?= e(url('/notifications')) ?>">
    <a class="nav-link bell-toggle" href="#" id="bellMenu" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="Notifications<?= $unread ? ', ' . $unread . ' unread' : '' ?>">
        <span class="fa fa-bell-o"></span><span class="bell-count num" data-bell-count<?= $unread ? '' : ' hidden' ?>><?= $unread > 99 ? '99+' : $unread ?></span>
    </a>
    <div class="dropdown-menu dropdown-menu-right bell-menu" aria-labelledby="bellMenu">
        <div class="bell-head">
            <span>Notifications</span>
            <form method="post" action="<?= e(route('notifications.read-all')) ?>"><?= csrf_field() ?><button type="submit">Mark all read</button></form>
        </div>
        <div class="bell-list" data-bell-list>
            <?php if ($items === []): ?>
                <div class="bell-empty">You're all caught up.</div>
            <?php endif ?>
            <?php foreach ($items as $n): ?>
                <a class="bell-item<?= $n['read'] ? '' : ' unread' ?>" href="<?= e(route('notifications.open', ['id' => $n['id']])) ?>">
                    <strong><?= e($n['title']) ?></strong><span><?= e($n['body']) ?></span><time datetime="<?= e($n['created_at']) ?>"><?= e(date('j M, H:i', strtotime($n['created_at']))) ?></time>
                </a>
            <?php endforeach ?>
        </div>
        <a class="bell-foot" href="<?= e(route('notifications.index')) ?>">See all notifications</a>
    </div>
</li>
