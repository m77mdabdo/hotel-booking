<?php
use App\Modules\Hotel\Domain\StaffRole;
$this->layout('layouts/hotel', ['title' => __('Add-on services'), 'hotel' => $hotel, 'role' => $role]);
$p = ['hotel' => $hotel->id];
$canEdit = $role->can(StaffRole::MANAGE_INVENTORY);
?>
<div class="page-head"><div><h1><?= e(__('Add-on services')) ?></h1><p><?= e(__('Extras guests can add at checkout. They are priced per stay, per night or per guest and appear on the invoice.')) ?></p></div></div>
<?php if ($canEdit): ?>
<section class="card" style="margin-bottom: 20px">
    <div class="card-head"><h2><?= e(__('Offer a service')) ?></h2></div>
    <form class="card-body form-grid" style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); align-items: end" method="post" action="<?= e(route('manage.extras.store', $p)) ?>" novalidate>
        <?= csrf_field() ?>
        <div class="field" style="grid-column: span 2"><label for="x-name"><?= e(__('Name')) ?></label><input class="input" id="x-name" name="name" value="<?= e(old('name')) ?>" placeholder="<?= e(__('Airport transfer')) ?>"<?= invalid('name') ?>><?= field_error('name') ?></div>
        <div class="field"><label for="x-price"><?= e(__('Price (:currency)', ['currency' => $hotel->currency])) ?></label><input class="input num" id="x-price" name="price" inputmode="decimal" value="<?= e(old('price')) ?>" placeholder="150.00"<?= invalid('price') ?>><?= field_error('price') ?></div>
        <div class="field"><label for="x-pricing"><?= e(__('Charged')) ?></label><select class="select" id="x-pricing" name="pricing"><?php foreach ($pricing as $code => $label): ?><option value="<?= e($code) ?>"<?= selected($code, old('pricing', 'per_stay')) ?>><?= e(__($label)) ?></option><?php endforeach ?></select></div>
        <div class="field" style="grid-column: 1 / -1"><label for="x-desc"><?= e(__('Description (optional)')) ?></label><input class="input" id="x-desc" name="description" maxlength="200" value="<?= e(old('description')) ?>"></div>
        <div><button class="btn btn-dark" type="submit"><?= icon('plus') ?> <?= e(__('Add service')) ?></button></div>
    </form>
</section>
<?php endif ?>
<?php if ($extras === []): ?>
    <div class="empty"><h2><?= e(__('No services yet')) ?></h2><p><?= e(__('Airport transfers, breakfast and late check-out are the most booked extras.')) ?></p></div>
<?php else: ?>
<div class="card table-wrap">
    <table class="table">
        <thead><tr><th><?= e(__('Service')) ?></th><th><?= e(__('Price')) ?></th><th><?= e(__('Charged')) ?></th><th><?= e(__('Booked')) ?></th><th><?= e(__('Status')) ?></th><th></th></tr></thead>
        <tbody>
        <?php foreach ($extras as $x): ?>
            <tr>
                <td><strong style="font-weight: 500"><?= e($x['name']) ?></strong><?php if ($x['description']): ?><br><span class="muted" style="font-size: 13px"><?= e($x['description']) ?></span><?php endif ?></td>
                <td class="num"><?= e(money($x['price'], $hotel->currency)) ?></td>
                <td><?= e(__($pricing[$x['pricing']])) ?></td>
                <td class="num"><?= (int) $x['sold'] ?></td>
                <td><span class="badge <?= $x['is_active'] ? 'badge-ok' : '' ?>"><?= e(__($x['is_active'] ? 'Offered' : 'Hidden')) ?></span></td>
                <td class="actions">
                    <?php if ($canEdit): ?>
                        <form method="post" action="<?= e(route('manage.extras.toggle', $p + ['id' => $x['id']])) ?>" style="display:inline"><?= csrf_field() ?><input type="hidden" name="active" value="<?= $x['is_active'] ? '0' : '1' ?>"><button class="btn btn-ghost btn-sm" type="submit"><?= e(__($x['is_active'] ? 'Hide' : 'Offer again')) ?></button></form>
                        <form method="post" action="<?= e(route('manage.extras.destroy', $p + ['id' => $x['id']])) ?>" style="display:inline" data-confirm="<?= e(__('Remove :name? Bookings that include it keep it.', ['name' => $x['name']])) ?>"><?= csrf_field() ?><?= method_field('DELETE') ?><button class="btn btn-danger btn-sm" type="submit"><?= e(__('Remove')) ?></button></form>
                    <?php endif ?>
                </td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
</div>
<?php endif ?>
