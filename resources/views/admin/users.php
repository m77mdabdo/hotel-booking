<?php $this->layout('admin/_layout', ['title' => 'Users']) ?>
<div class="page-head"><div><h1>Users</h1></div></div>
<form class="filters" method="get" action="<?= e(route('admin.users')) ?>">
    <label class="sr-only" for="q">Search users</label>
    <input class="input" id="q" name="q" value="<?= e($q) ?>" placeholder="Name or email starts with…">
    <button class="btn btn-secondary btn-sm" style="height: 36px" type="submit"><?= icon('search', 14) ?> Search</button>
</form>
<div class="card table-wrap">
    <table class="table">
        <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): /** @var App\Modules\Identity\Domain\User $u */ ?>
            <tr>
                <td><?= e($u->name) ?></td>
                <td class="secondary"><?= e($u->email) ?></td>
                <td><?= $u->isPlatformAdmin() ? 'Platform admin' : 'Member' ?></td>
                <td><span class="badge <?= $u->isActive ? 'badge-ok' : 'badge-danger' ?>"><?= $u->isActive ? 'Active' : 'Deactivated' ?></span></td>
                <td class="actions">
                    <?php if (!$u->isPlatformAdmin()): ?>
                        <form method="post" action="<?= e(route('admin.users.status', ['user' => $u->id])) ?>"<?= $u->isActive ? ' data-confirm="Deactivate ' . e($u->email) . '? They will be signed out and cannot sign in."' : '' ?>>
                            <?= csrf_field() ?><?= method_field('PUT') ?>
                            <input type="hidden" name="active" value="<?= $u->isActive ? '0' : '1' ?>">
                            <button class="btn btn-sm <?= $u->isActive ? 'btn-danger' : 'btn-dark' ?>" type="submit"><?= $u->isActive ? 'Deactivate' : 'Activate' ?></button>
                        </form>
                    <?php endif ?>
                </td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
</div>
<?php if ($next !== null): ?><div class="pager"><a class="btn btn-secondary" href="<?= e(route('admin.users', array_filter(['q' => $q, 'before' => $next]))) ?>">More</a></div><?php endif ?>
