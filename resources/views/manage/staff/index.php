<?php $this->layout('layouts/hotel', ['title' => __('Team'), 'hotel' => $hotel, 'role' => $role]); $p = ['hotel' => $hotel->id]; ?>
<div class="page-head"><div><h1><?= e(__('Team')) ?></h1><p><?= e(__('Managers edit rooms and prices. Receptionists run the front desk only.')) ?></p></div></div>
<section class="card" style="margin-bottom: 20px">
    <div class="card-head"><h2><?= e(__('Add a team member')) ?></h2></div>
    <form class="card-body form-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); align-items: end" method="post" action="<?= e(route('manage.staff.store', $p)) ?>" novalidate>
        <?= csrf_field() ?>
        <div class="field" style="grid-column: span 2"><label for="email"><?= e(__('Their account email')) ?></label><input class="input" type="email" id="email" name="email" value="<?= e(old('email')) ?>"<?= invalid('email') ?>><?= field_error('email') ?></div>
        <div class="field"><label for="role"><?= e(__('Role')) ?></label><select class="select" id="role" name="role"><option value="receptionist"><?= e(__('Receptionist')) ?></option><option value="manager"><?= e(__('Manager')) ?></option></select><?= field_error('role') ?></div>
        <div><button class="btn btn-dark" type="submit"><?= e(__('Add')) ?></button></div>
    </form>
</section>
<div class="card table-wrap">
    <table class="table">
        <thead><tr><th><?= e(__('Name')) ?></th><th><?= e(__('Email')) ?></th><th><?= e(__('Role')) ?></th><th></th></tr></thead>
        <tbody>
        <?php foreach ($members as $m): ?>
            <tr>
                <td><?= e($m['name']) ?></td>
                <td class="secondary"><?= e($m['email']) ?></td>
                <td><?= e(__($m['role']->label())) ?></td>
                <td class="actions">
                    <?php if ($m['role']->value !== 'owner'): ?>
                        <form method="post" action="<?= e(route('manage.staff.destroy', $p + ['user' => $m['user_id']])) ?>" data-confirm="<?= e(__('Remove :name from the team?', ['name' => $m['name']])) ?>">
                            <?= csrf_field() ?><?= method_field('DELETE') ?><button class="btn btn-ghost btn-sm" type="submit"><?= e(__('Remove')) ?></button>
                        </form>
                    <?php endif ?>
                </td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
</div>
