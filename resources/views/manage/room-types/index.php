<?php
use App\Modules\Hotel\Domain\StaffRole;
$this->layout('layouts/hotel', ['title' => __('Room types'), 'hotel' => $hotel, 'role' => $role]);
$p = ['hotel' => $hotel->id];
$canEdit = $role->can(StaffRole::MANAGE_INVENTORY);
?>
<div class="page-head">
    <div><h1><?= e(__('Room types')) ?></h1><p><?= e(__('What guests book. Each type is sold from its physical rooms.')) ?></p></div>
    <?php if ($canEdit): ?><a class="btn btn-dark" href="<?= e(route('manage.room-types.create', $p)) ?>"><?= icon('plus') ?> <?= e(__('Add room type')) ?></a><?php endif ?>
</div>
<?php if ($roomTypes === []): ?>
    <div class="empty"><h2><?= e(__('No room types yet')) ?></h2><p><?= e(__('Create your first room type, then add its room numbers.')) ?></p></div>
<?php else: ?>
<div class="card table-wrap">
    <table class="table">
        <thead><tr><th><?= e(__('Room type')) ?></th><th><?= e(__('Guests')) ?></th><th><?= e(__('Nightly price')) ?></th><th><?= e(__('Rooms')) ?></th><th><?= e(__('Status')) ?></th><th></th></tr></thead>
        <tbody>
        <?php foreach ($roomTypes as $t): ?>
            <tr>
                <td><strong style="font-weight: 500"><?= e($t->name) ?></strong><br><span class="muted" style="font-size: 13px"><?= e($t->beds) ?><?= $t->sizeSqm ? ' · ' . e(__(':size m²', ['size' => $t->sizeSqm])) : '' ?></span></td>
                <td class="num"><?= $t->maxGuests ?></td>
                <td class="num"><?= e(money($t->basePrice, $hotel->currency)) ?></td>
                <td class="num"><?= $t->roomCount ?></td>
                <td><span class="badge <?= $t->isActive ? 'badge-ok' : '' ?>"><?= e(__($t->isActive ? 'Bookable' : 'Hidden')) ?></span></td>
                <td class="actions">
                    <?php if ($canEdit): ?>
                        <a class="btn btn-secondary btn-sm" href="<?= e(route('manage.room-types.edit', $p + ['roomType' => $t->id])) ?>"><?= e(__('Edit')) ?></a>
                        <form method="post" action="<?= e(route('manage.room-types.toggle', $p + ['roomType' => $t->id])) ?>" style="display: inline">
                            <?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit"><?= e(__($t->isActive ? 'Hide' : 'Publish')) ?></button>
                        </form>
                    <?php endif ?>
                </td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
</div>
<?php endif ?>
