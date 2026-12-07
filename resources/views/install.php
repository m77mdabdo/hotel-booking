<?php $this->layout('layouts/app', ['title' => __('Install'), 'noindex' => true]) ?>
<?= $this->insert('partials/page-hero', ['heading' => __('Set up Nuzul'), 'crumb' => __('Install')]) ?>
<?php $action = route('install.run') . ($local ? '' : '?key=' . rawurlencode($key)); ?>
<section class="ftco-section"><div class="container" style="max-width: 640px">
    <div class="panel-card"><div class="panel-body">
        <?php if ($error !== null): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
            <?php if ($local): ?><p class="text-muted"><?= e(__('Make sure MySQL is running in XAMPP and the DB_* values in .env are correct, then try again.')) ?></p><?php endif ?>
        <?php endif ?>
        <?php if ($log !== null && $error === null): ?>
            <div class="alert alert-success"><?= e(__('Installation complete.')) ?></div>
            <ul class="text-muted"><?php foreach ($log as $line): ?><li style="white-space: pre-line"><?= e($line) ?></li><?php endforeach ?></ul>
            <?php if (!$local): ?><p class="text-muted"><?= e(__('Remove INSTALL_KEY from .env now. Add it back only when you need to apply a database update.')) ?></p><?php endif ?>
            <a class="btn btn-primary" href="<?= e(route($local ? 'home' : 'login')) ?>"><?= e(__($local ? 'Open the site' : 'Sign in')) ?></a>
        <?php else: ?>
            <ul class="nz-reqs">
                <?php foreach ($checks as [$label, $ok]): ?>
                    <li class="<?= $ok ? 'is-ok' : 'is-missing' ?>"><span class="fa fa-<?= $ok ? 'check' : 'times' ?>" aria-hidden="true"></span> <?= e($label) ?><span class="sr-only"> — <?= e($ok ? __('Ready') : __('Missing')) ?></span></li>
                <?php endforeach ?>
            </ul>
            <?php if (($updates ?? 0) > 0): ?>
                <p class="text-muted"><?= e(__n('This site is installed and has :count update to the database schema waiting. Existing data is kept.|This site is installed and has :count updates to the database schema waiting. Existing data is kept.', (int) $updates)) ?></p>
                <form method="post" action="<?= e($action) ?>">
                    <?= csrf_field() ?>
                    <button class="btn btn-primary px-4 py-3" type="submit" data-once><?= e(__('Apply updates')) ?></button>
                </form>
            <?php elseif ($local): ?>
                <p class="text-muted"><?= e(__('Creates the database, runs all migrations and optionally loads demo hotels and accounts. This page disappears once the first user exists.')) ?></p>
                <form method="post" action="<?= e($action) ?>">
                    <?= csrf_field() ?>
                    <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="demo" value="1" id="demo" checked><label class="form-check-label" for="demo"><?= e(__('Load demo data')) ?></label></div>
                    <button class="btn btn-primary px-4 py-3" type="submit" data-once><?= e(__('Install')) ?></button>
                </form>
            <?php else: ?>
                <p class="text-muted"><?= e(__('Creates the tables in the database from .env and your platform admin account. This page disappears once the site is installed.')) ?></p>
                <form method="post" action="<?= e($action) ?>" novalidate>
                    <?= csrf_field() ?>
                    <div class="form-group"><label for="admin_name"><?= e(__('Your name')) ?></label><input class="form-control" id="admin_name" name="admin_name" value="<?= e(old('admin_name')) ?>" required autocomplete="name"<?= invalid('admin_name') ?>><?= field_error('admin_name') ?></div>
                    <div class="form-group"><label for="admin_email"><?= e(__('Email')) ?></label><input class="form-control" id="admin_email" type="email" name="admin_email" value="<?= e(old('admin_email')) ?>" required autocomplete="email" dir="ltr"<?= invalid('admin_email') ?>><?= field_error('admin_email') ?></div>
                    <div class="form-group"><label for="admin_password"><?= e(__('Password')) ?></label><input class="form-control" id="admin_password" type="password" name="admin_password" required autocomplete="new-password"<?= invalid('admin_password') ?>><p class="small text-muted mb-0"><?= e(__('At least 8 characters with upper and lower case letters and a number.')) ?></p><?= field_error('admin_password') ?></div>
                    <div class="form-group"><label for="admin_password_confirmation"><?= e(__('Confirm password')) ?></label><input class="form-control" id="admin_password_confirmation" type="password" name="admin_password_confirmation" required autocomplete="new-password"></div>
                    <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="demo" value="1" id="demo"><label class="form-check-label" for="demo"><?= e(__('Load the demo catalog (27 sample hotels, destinations and reviews). Demo accounts get random passwords and cannot sign in.')) ?></label></div>
                    <button class="btn btn-primary px-4 py-3" type="submit" data-once><?= e(__('Install')) ?></button>
                </form>
            <?php endif ?>
        <?php endif ?>
    </div></div>
</div></section>
