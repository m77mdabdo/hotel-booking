<?php /** @var App\Modules\Identity\Domain\User $user */ $this->layout('layouts/app', ['title' => 'Your account']) ?>
<div class="container section-tight" style="max-width: 760px">
    <h1 class="display" style="font-size: 30px; margin-bottom: 24px">Your account</h1>
    <div class="stack" style="--gap: 20px">
        <section class="card">
            <div class="card-head"><h2>Profile</h2></div>
            <form class="card-body form-grid form-grid-2" method="post" action="<?= e(route('account.profile')) ?>" novalidate>
                <?= csrf_field() ?><?= method_field('PUT') ?>
                <div class="field"><label for="name">Full name</label><input class="input" id="name" name="name" value="<?= e(old('name', $user->name)) ?>" required<?= invalid('name') ?>><?= field_error('name') ?></div>
                <div class="field"><label for="phone">Mobile</label><input class="input" id="phone" name="phone" value="<?= e(old('phone', (string) $user->phone)) ?>"<?= invalid('phone') ?>><?= field_error('phone') ?></div>
                <div class="field span-2"><label>Email</label><input class="input" value="<?= e($user->email) ?>" disabled></div>
                <div class="span-2"><button class="btn btn-dark" type="submit">Save profile</button></div>
            </form>
        </section>
        <section class="card">
            <div class="card-head"><h2>Password</h2></div>
            <form class="card-body form-grid" method="post" action="<?= e(route('account.password')) ?>" novalidate>
                <?= csrf_field() ?><?= method_field('PUT') ?>
                <div class="field"><label for="current_password">Current password</label><input class="input" type="password" id="current_password" name="current_password" autocomplete="current-password"<?= invalid('current_password') ?>><?= field_error('current_password') ?></div>
                <div class="form-grid form-grid-2">
                    <div class="field"><label for="password">New password</label><input class="input" type="password" id="password" name="password" autocomplete="new-password"<?= invalid('password') ?>><?= field_error('password') ?></div>
                    <div class="field"><label for="password_confirmation">Confirm new password</label><input class="input" type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password"></div>
                </div>
                <div><button class="btn btn-secondary" type="submit">Change password</button></div>
            </form>
        </section>
    </div>
</div>
