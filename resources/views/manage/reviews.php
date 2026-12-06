<?php
use App\Modules\Hotel\Domain\StaffRole;
$this->layout('layouts/hotel', ['title' => __('Reviews'), 'hotel' => $hotel, 'role' => $role]);
$canReply = $role->can(StaffRole::EDIT_HOTEL);
?>
<div class="page-head"><div><h1><?= e(__('Reviews')) ?></h1><p><?= e(__('Verified reviews from guests who completed a stay. Replies are public on the hotel page.')) ?></p></div></div>
<?php if ($summary['count'] > 0): ?>
<div class="stats" style="margin-bottom: 20px">
    <div class="stat"><span><?= e(__('Average rating')) ?></span><strong class="num"><?= e(number_format((float) $summary['rating'], 1)) ?></strong><small><?= e(__n(':count review|:count reviews', $summary['count'])) ?></small></div>
    <?php foreach ($aspects as $key => $label): ?>
        <div class="stat"><span><?= e(__($label)) ?></span><strong class="num"><?= e(number_format((float) $summary['aspects'][$key], 1)) ?></strong></div>
    <?php endforeach ?>
</div>
<?php endif ?>
<?php if ($reviews === []): ?>
    <div class="empty"><h2><?= e(__('No reviews yet')) ?></h2><p><?= e(__('Guests are invited to review their stay right after check-out.')) ?></p></div>
<?php else: ?>
    <div class="stack" style="--gap: 14px">
        <?php foreach ($reviews as $r): ?>
            <section class="card">
                <div class="card-body">
                    <div class="hstack" style="justify-content: space-between">
                        <div><?= $this->insert('partials/stars', ['count' => (int) $r['rating']]) ?> <strong style="font-weight: 600"><?= e($r['title']) ?></strong>
                            <div class="muted" style="font-size: 13px"><?= e($r['guest_name']) ?> · <?= e($r['reference']) ?> · <?= e(fdate((string) $r['created_at'], 'j M Y')) ?></div></div>
                        <?php if ($r['is_hidden']): ?><span class="badge badge-danger"><?= e(__('Hidden by the platform')) ?></span><?php endif ?>
                    </div>
                    <p style="margin: 10px 0"><?= e($r['body']) ?></p>
                    <?php if ($r['reply']): ?>
                        <div class="nz-reply"><strong><?= e(__('Your reply')) ?></strong><p class="mb-0"><?= e($r['reply']) ?></p></div>
                    <?php elseif ($canReply): ?>
                        <form method="post" action="<?= e(route('manage.reviews.reply', ['hotel' => $hotel->id, 'id' => $r['id']])) ?>" class="form-grid" novalidate>
                            <?= csrf_field() ?>
                            <div class="field"><label for="reply-<?= (int) $r['id'] ?>"><?= e(__('Reply publicly')) ?></label><textarea class="textarea" id="reply-<?= (int) $r['id'] ?>" name="reply" rows="2" maxlength="1000"></textarea></div>
                            <div><button class="btn btn-secondary btn-sm" type="submit"><?= e(__('Publish reply')) ?></button></div>
                        </form>
                    <?php endif ?>
                </div>
            </section>
        <?php endforeach ?>
    </div>
<?php endif ?>
