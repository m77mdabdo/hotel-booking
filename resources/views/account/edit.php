<?php /** @var App\Modules\Identity\Domain\User $user */ $this->layout('layouts/app', ['title' => __('Your account')]) ?>
<?= $this->insert('partials/page-hero', ['heading' => __('Your account'), 'crumb' => __('Account')]) ?>
<section class="ftco-section">
    <div class="container" style="max-width: 820px">
        <?= $this->insert('partials/flash') ?>
        <div class="panel-card">
            <div class="panel-head"><h3><?= e(__('Profile')) ?></h3></div>
            <form class="panel-body" method="post" action="<?= e(route('account.profile')) ?>" novalidate>
                <?= csrf_field() ?><?= method_field('PUT') ?>
                <div class="row">
                    <div class="col-md-6 form-group"><label class="form-label" for="name"><?= e(__('Full name')) ?></label><input class="form-control" id="name" name="name" value="<?= e(old('name', $user->name)) ?>" required<?= invalid('name') ?>><?= field_error('name') ?></div>
                    <div class="col-md-6 form-group"><label class="form-label" for="phone"><?= e(__('Mobile')) ?></label><input class="form-control" id="phone" name="phone" value="<?= e(old('phone', (string) $user->phone)) ?>"<?= invalid('phone') ?>><?= field_error('phone') ?></div>
                    <div class="col-12 form-group"><label class="form-label"><?= e(__('Email')) ?></label><input class="form-control" value="<?= e($user->email) ?>" disabled></div>
                </div>
                <button class="btn btn-primary px-4" type="submit"><?= e(__('Save profile')) ?></button>
            </form>
        </div>
        <div class="panel-card">
            <div class="panel-head"><h3><?= e(__('Password')) ?></h3></div>
            <form class="panel-body" method="post" action="<?= e(route('account.password')) ?>" novalidate>
                <?= csrf_field() ?><?= method_field('PUT') ?>
                <div class="form-group"><label class="form-label" for="current_password"><?= e(__('Current password')) ?></label><input class="form-control" type="password" id="current_password" name="current_password" autocomplete="current-password"<?= invalid('current_password') ?>><?= field_error('current_password') ?></div>
                <div class="row">
                    <div class="col-md-6 form-group"><label class="form-label" for="password"><?= e(__('New password')) ?></label><input class="form-control" type="password" id="password" name="password" autocomplete="new-password"<?= invalid('password') ?>><?= field_error('password') ?></div>
                    <div class="col-md-6 form-group"><label class="form-label" for="password_confirmation"><?= e(__('Confirm new password')) ?></label><input class="form-control" type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password"></div>
                </div>
                <button class="btn btn-dark px-4" type="submit"><?= e(__('Change password')) ?></button>
            </form>
        </div>
    </div>
</section>
