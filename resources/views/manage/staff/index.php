<?php $this->layout('layouts/hotel', ['title' => 'Team', 'hotel' => $hotel, 'role' => $role]); $p = ['hotel' => $hotel->id]; ?>
<div class="page-head"><div><h1>Team</h1><p>Managers edit rooms and prices. Receptionists run the front desk only.</p></div></div>
<section class="card" style="margin-bottom: 20px">
    <div class="card-head"><h2>Add a team member</h2></div>
    <form class="card-body form-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); align-items: end" method="post" action="<?= e(route('manage.staff.store', $p)) ?>" novalidate>
        <?= csrf_field() ?>
        <div class="field" style="grid-column: span 2"><label for="email">Their account email</label><input class="input" type="email" id="email" name="email" value="<?= e(old('email')) ?>"<?= invalid('email') ?>><?= field_error('email') ?></div>
        <div class="field"><label for="role">Role</label><select class="select" id="role" name="role"><option value="receptionist">Receptionist</option><option value="manager">Manager</option></select><?= field_error('role') ?></div>
        <div><button class="btn btn-dark" type="submit">Add</button></div>
    </form>
</section>
<div class="card table-wrap">
    <table class="table">
        <thead><tr><th>Name</th><th>Email</th><th>Role</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($members as $m): ?>
            <tr>
                <td><?= e($m['name']) ?></td>
                <td class="secondary"><?= e($m['email']) ?></td>
                <td><?= e($m['role']->label()) ?></td>
                <td class="actions">
                    <?php if ($m['role']->value !== 'owner'): ?>
                        <form method="post" action="<?= e(route('manage.staff.destroy', $p + ['user' => $m['user_id']])) ?>" data-confirm="Remove <?= e($m['name']) ?> from the team?">
                            <?= csrf_field() ?><?= method_field('DELETE') ?><button class="btn btn-ghost btn-sm" type="submit">Remove</button>
                        </form>
                    <?php endif ?>
                </td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
</div>
