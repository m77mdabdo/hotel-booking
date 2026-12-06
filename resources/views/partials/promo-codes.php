<?php /** Promo code form + list, shared by hotel managers and the platform team. Vars: $codes, $action, $toggleRoute, ?$currency */ ?>
<section class="card" style="margin-bottom: 20px">
    <div class="card-head"><h2><?= e(__('Create a code')) ?></h2></div>
    <form class="card-body form-grid" style="grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); align-items: end" method="post" action="<?= e($action) ?>" novalidate>
        <?= csrf_field() ?>
        <div class="field"><label for="p-code"><?= e(__('Code')) ?></label><input class="input num" id="p-code" name="code" value="<?= e(old('code')) ?>" placeholder="SUMMER25" dir="ltr" style="text-transform: uppercase"<?= invalid('code') ?>><?= field_error('code') ?></div>
        <div class="field"><label for="p-type"><?= e(__('Discount')) ?></label><select class="select" id="p-type" name="discount_type"><option value="percent"<?= selected('percent', old('discount_type', 'percent')) ?>><?= e(__('Percentage')) ?></option><option value="fixed"<?= selected('fixed', old('discount_type')) ?>><?= e(__('Fixed amount (SAR)')) ?></option></select></div>
        <div class="field"><label for="p-value"><?= e(__('Value')) ?></label><input class="input num" id="p-value" name="discount_value" inputmode="decimal" value="<?= e(old('discount_value')) ?>" placeholder="15"<?= invalid('discount_value') ?>><?= field_error('discount_value') ?></div>
        <div class="field"><label for="p-cap"><?= e(__('Maximum discount (SAR)')) ?></label><input class="input num" id="p-cap" name="max_discount" inputmode="decimal" value="<?= e(old('max_discount')) ?>"<?= invalid('max_discount') ?>><?= field_error('max_discount') ?></div>
        <div class="field"><label for="p-nights"><?= e(__('Minimum nights')) ?></label><input class="input num" type="number" min="1" max="30" id="p-nights" name="min_nights" value="<?= e(old('min_nights', '1')) ?>"></div>
        <div class="field"><label for="p-from"><?= e(__('Starts')) ?></label><input class="input" type="date" id="p-from" name="starts_on" value="<?= e(old('starts_on')) ?>"></div>
        <div class="field"><label for="p-to"><?= e(__('Ends')) ?></label><input class="input" type="date" id="p-to" name="ends_on" value="<?= e(old('ends_on')) ?>"<?= invalid('ends_on') ?>><?= field_error('ends_on') ?></div>
        <div class="field"><label for="p-max"><?= e(__('Total uses')) ?></label><input class="input num" type="number" min="1" id="p-max" name="max_uses" value="<?= e(old('max_uses')) ?>" placeholder="<?= e(__('Unlimited')) ?>"></div>
        <div class="field"><label for="p-user"><?= e(__('Uses per guest')) ?></label><input class="input num" type="number" min="1" id="p-user" name="max_uses_per_user" value="<?= e(old('max_uses_per_user', '1')) ?>"></div>
        <div class="field" style="grid-column: span 2"><label for="p-desc"><?= e(__('Description shown to guests')) ?></label><input class="input" id="p-desc" name="description" maxlength="150" value="<?= e(old('description')) ?>"></div>
        <div><button class="btn btn-dark" type="submit"><?= icon('plus') ?> <?= e(__('Create code')) ?></button></div>
    </form>
</section>
<?php if ($codes === []): ?>
    <div class="empty"><h2><?= e(__('No codes yet')) ?></h2><p><?= e(__('Codes are applied at checkout and counted the moment a booking is made.')) ?></p></div>
<?php else: ?>
<div class="card table-wrap">
    <table class="table">
        <thead><tr><th><?= e(__('Code')) ?></th><th><?= e(__('Discount')) ?></th><th><?= e(__('Rules')) ?></th><th><?= e(__('Used')) ?></th><th><?= e(__('Given')) ?></th><th><?= e(__('Status')) ?></th><th></th></tr></thead>
        <tbody>
        <?php foreach ($codes as $c): ?>
            <tr>
                <td><code class="nz-code" style="cursor:default"><?= e($c['code']) ?></code><?php if ($c['description']): ?><br><span class="muted" style="font-size: 13px"><?= e($c['description']) ?></span><?php endif ?></td>
                <td class="num"><?= e($c['discount_type'] === 'percent' ? __(':value% off', ['value' => (int) $c['discount_value']]) : __(':amount off', ['amount' => money((int) $c['discount_value'])])) ?><?= $c['max_discount'] !== null ? '<br><span class="muted" style="font-size:13px">' . e(__('Up to :amount off', ['amount' => money((int) $c['max_discount'])])) . '</span>' : '' ?></td>
                <td style="font-size: 13px"><?= e(__n('Stays of :count night or more|Stays of :count nights or more', (int) $c['min_nights'])) ?><?php if ($c['ends_on']): ?><br><?= e(__('Until :date', ['date' => fdate((string) $c['ends_on'], 'j M Y')])) ?><?php endif ?></td>
                <td class="num"><?= (int) $c['uses'] ?><?= $c['max_uses'] !== null ? ' / ' . (int) $c['max_uses'] : '' ?></td>
                <td class="num"><?= e(money((int) $c['discount_given'])) ?></td>
                <td><span class="badge <?= $c['is_active'] ? 'badge-ok' : '' ?>"><?= e(__($c['is_active'] ? 'Active' : 'Paused')) ?></span></td>
                <td class="actions"><form method="post" action="<?= e($toggleRoute((int) $c['id'])) ?>"><?= csrf_field() ?><input type="hidden" name="active" value="<?= $c['is_active'] ? '0' : '1' ?>"><button class="btn btn-ghost btn-sm" type="submit"><?= e(__($c['is_active'] ? 'Pause' : 'Resume')) ?></button></form></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
</div>
<?php endif ?>
