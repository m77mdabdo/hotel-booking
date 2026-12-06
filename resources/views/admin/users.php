<?php $this->layout('admin/_layout', ['title' => __('Users')]) ?>
<div class="page-head"><div><h1><?= e(__('Users')) ?></h1></div></div>
<form class="filters" method="get" action="<?= e(route('admin.users')) ?>">
    <label class="sr-only" for="q"><?= e(__('Search users')) ?></label>
    <input class="input" id="q" name="q" value="<?= e($q) ?>" placeholder="<?= e(__('Name or email starts with…')) ?>">
    <button class="btn btn-secondary btn-sm" style="height: 36px" type="submit"><?= icon('search', 14) ?> <?= e(__('Search')) ?></button>
</form>
<div class="card table-wrap">
    <table class="table">
        <thead><tr><th><?= e(__('Name')) ?></th><th><?= e(__('Email')) ?></th><th><?= e(__('Role')) ?></th><th><?= e(__('Status')) ?></th><th></th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): /** @var App\Modules\Identity\Domain\User $u */ ?>
            <tr>
                <td><?= e($u->name) ?></td>
                <td class="secondary"><?= e($u->email) ?></td>
                <td><?= e(__($u->isPlatformAdmin() ? 'Platform admin' : 'Member')) ?></td>
                <td><span class="badge <?= $u->isActive ? 'badge-ok' : 'badge-danger' ?>"><?= e(__($u->isActive ? 'Active' : 'Deactivated')) ?></span></td>
                <td class="actions">
                    <?php if (!$u->isPlatformAdmin()): ?>
                        <form method="post" action="<?= e(route('admin.users.status', ['user' => $u->id])) ?>"<?= $u->isActive ? ' data-confirm="' . e(__('Deactivate :email? They will be signed out and cannot sign in.', ['email' => $u->email])) . '"' : '' ?>>
                            <?= csrf_field() ?><?= method_field('PUT') ?>
                            <input type="hidden" name="active" value="<?= $u->isActive ? '0' : '1' ?>">
                            <button class="btn btn-sm <?= $u->isActive ? 'btn-danger' : 'btn-dark' ?>" type="submit"><?= e(__($u->isActive ? 'Deactivate' : 'Activate')) ?></button>
                        </form>
                    <?php endif ?>
                </td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
</div>
<?php if ($next !== null): ?><div class="pager"><a class="btn btn-secondary" href="<?= e(route('admin.users', array_filter(['q' => $q, 'before' => $next]))) ?>"><?= e(__('More')) ?></a></div><?php endif ?>
