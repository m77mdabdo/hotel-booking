<?php $this->layout('admin/_layout', ['title' => __('Reviews')]) ?>
<div class="page-head"><div><h1><?= e(__('Reviews')) ?></h1><p><?= e(__('Latest reviews across all hotels. Hide a review that contains personal data, insults or advertising; the hotel average updates at once.')) ?></p></div></div>
<?php if ($reviews === []): ?>
    <div class="empty"><h2><?= e(__('No reviews yet')) ?></h2></div>
<?php else: ?>
<div class="card table-wrap">
    <table class="table">
        <thead><tr><th><?= e(__('Review')) ?></th><th><?= e(__('Hotel')) ?></th><th><?= e(__('Rating')) ?></th><th><?= e(__('Status')) ?></th><th></th></tr></thead>
        <tbody>
        <?php foreach ($reviews as $r): ?>
            <tr>
                <td style="max-width: 420px"><strong style="font-weight: 500"><?= e($r['title']) ?></strong><br><span class="muted" style="font-size: 13px"><?= e(mb_strimwidth((string) $r['body'], 0, 140, '…')) ?></span><br><span class="muted" style="font-size: 12px"><?= e($r['guest_name']) ?> · <?= e(fdate((string) $r['created_at'], 'j M Y')) ?></span></td>
                <td><?= e($r['hotel_name']) ?></td>
                <td class="num"><?= (int) $r['rating'] ?>/5</td>
                <td><span class="badge <?= $r['is_hidden'] ? 'badge-danger' : 'badge-ok' ?>"><?= e(__($r['is_hidden'] ? 'Hidden' : 'Published')) ?></span></td>
                <td class="actions"><form method="post" action="<?= e(route('admin.reviews.toggle', ['id' => $r['id']])) ?>"><?= csrf_field() ?><input type="hidden" name="hidden" value="<?= $r['is_hidden'] ? '0' : '1' ?>"><button class="btn btn-sm <?= $r['is_hidden'] ? 'btn-secondary' : 'btn-danger' ?>" type="submit"><?= e(__($r['is_hidden'] ? 'Publish' : 'Hide')) ?></button></form></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
</div>
<?php endif ?>
