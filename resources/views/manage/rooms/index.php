<?php
use App\Modules\Hotel\Domain\StaffRole;
$this->layout('layouts/hotel', ['title' => __('Rooms'), 'hotel' => $hotel, 'role' => $role]);
$p = ['hotel' => $hotel->id];
$canEdit = $role->can(StaffRole::MANAGE_INVENTORY);
?>
<div class="page-head"><div><h1><?= e(__('Rooms')) ?></h1><p><?= e(__('Physical rooms. Rooms in maintenance or inactive are never offered to guests.')) ?></p></div></div>

<?php if ($canEdit && $roomTypes !== []): ?>
<section class="card" style="margin-bottom: 20px">
    <div class="card-head"><h2><?= e(__('Add rooms')) ?></h2></div>
    <form class="card-body form-grid" style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); align-items: end" method="post" action="<?= e(route('manage.rooms.store', $p)) ?>" novalidate>
        <?= csrf_field() ?>
        <div class="field"><label for="room_type_id"><?= e(__('Room type')) ?></label><select class="select" id="room_type_id" name="room_type_id"><?php foreach ($roomTypes as $t): ?><option value="<?= $t->id ?>"<?= selected($t->id, old('room_type_id')) ?>><?= e($t->name) ?></option><?php endforeach ?></select><?= field_error('room_type_id') ?></div>
        <div class="field" style="grid-column: span 2"><label for="numbers"><?= e(__('Room numbers')) ?></label><input class="input" id="numbers" name="numbers" value="<?= e(old('numbers')) ?>" placeholder="101-110, 120"<?= invalid('numbers') ?>><?= field_error('numbers') ?></div>
        <div class="field"><label for="floor"><?= e(__('Floor')) ?></label><input class="input num" type="number" id="floor" name="floor" value="<?= e(old('floor')) ?>"></div>
        <div><button class="btn btn-dark" type="submit"><?= icon('plus') ?> <?= e(__('Add')) ?></button></div>
    </form>
</section>
<?php endif ?>

<?php if ($rooms === []): ?>
    <div class="empty"><h2><?= e(__('No rooms yet')) ?></h2><p><?= e(__($roomTypes === [] ? 'Create a room type first.' : 'Add room numbers above — ranges like 101-110 work.')) ?></p></div>
<?php else: ?>
<div class="card table-wrap">
    <table class="table">
        <thead><tr><th><?= e(__('Room')) ?></th><th><?= e(__('Type')) ?></th><th><?= e(__('Floor')) ?></th><th><?= e(__('Status')) ?></th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rooms as $r): ?>
            <tr>
                <td class="num"><strong style="font-weight: 500"><?= e($r->number) ?></strong></td>
                <td><?= e($r->roomTypeName) ?></td>
                <td class="num secondary"><?= $r->floor ?? '—' ?></td>
                <td><span class="badge <?= $r->status === 'available' ? 'badge-ok' : ($r->status === 'maintenance' ? 'badge-warn' : '') ?>"><?= e(__(ucfirst($r->status))) ?></span></td>
                <td class="actions">
                    <form method="post" action="<?= e(route('manage.rooms.status', $p + ['room' => $r->id])) ?>" class="hstack justify-content-end">
                        <?= csrf_field() ?><?= method_field('PUT') ?>
                        <label class="sr-only" for="st-<?= $r->id ?>"><?= e(__('Status for room :number', ['number' => $r->number])) ?></label>
                        <select class="select" id="st-<?= $r->id ?>" name="status" style="height: 32px; width: auto; font-size: 13px" data-autosubmit>
                            <?php foreach (App\Modules\Hotel\Domain\Room::STATUSES as $s): ?><option value="<?= $s ?>"<?= selected($s, $r->status) ?>><?= e(__(ucfirst($s))) ?></option><?php endforeach ?>
                        </select>
                        <noscript><button class="btn btn-secondary btn-sm" type="submit"><?= e(__('Save')) ?></button></noscript>
                    </form>
                </td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
</div>
<?php endif ?>
