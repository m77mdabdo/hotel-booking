<?php $this->layout('layouts/app', ['title' => 'Create account', 'hideFooter' => true, 'fullBleed' => true]) ?>
<div class="auth">
    <div class="auth-media">
        <img src="<?= e(asset('img/demo/services-2.jpg')) ?>" alt="" width="1000" height="667">
        <blockquote>One account for booking stays and for running your own hotel.</blockquote>
    </div>
    <div class="auth-form">
        <div>
            <h1>Create your account</h1>
            <p class="secondary" style="margin-bottom: 24px">Already registered? <a href="<?= e(route('login')) ?>">Sign in</a></p>
            <form method="post" action="<?= e(route('register')) ?>" class="stack" novalidate>
                <?= csrf_field() ?>
                <div class="field">
                    <label for="name">Full name</label>
                    <input class="input" id="name" name="name" value="<?= e(old('name')) ?>" autocomplete="name" required<?= invalid('name') ?>>
                    <?= field_error('name') ?>
                </div>
                <div class="field">
                    <label for="email">Email</label>
                    <input class="input" type="email" id="email" name="email" value="<?= e(old('email')) ?>" autocomplete="email" required<?= invalid('email') ?>>
                    <?= field_error('email') ?>
                </div>
                <div class="field">
                    <label for="phone">Mobile <span class="muted">(optional)</span></label>
                    <input class="input" type="tel" id="phone" name="phone" value="<?= e(old('phone')) ?>" placeholder="+966 5x xxx xxxx" autocomplete="tel"<?= invalid('phone') ?>>
                    <?= field_error('phone') ?>
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <input class="input" type="password" id="password" name="password" autocomplete="new-password" required aria-describedby="password-hint"<?= invalid('password') ?>>
                    <p class="hint" id="password-hint">At least 8 characters with an uppercase letter, a lowercase letter and a number</p>
                    <?= field_error('password') ?>
                </div>
                <div class="field">
                    <label for="password_confirmation">Confirm password</label>
                    <input class="input" type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
                </div>
                <button class="btn btn-primary btn-lg btn-block" type="submit">Create account</button>
            </form>
        </div>
    </div>
</div>
