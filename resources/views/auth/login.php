<?php $this->layout('layouts/app', ['title' => 'Sign in', 'hideFooter' => true, 'fullBleed' => true]) ?>
<div class="auth">
    <div class="auth-media">
        <img src="<?= e(asset('img/demo/image_5.jpg')) ?>" alt="" width="1000" height="735">
        <blockquote>Your next stay, from Al Balad to the AlUla cliffs.</blockquote>
    </div>
    <div class="auth-form">
        <div>
            <h1>Sign in</h1>
            <p class="secondary" style="margin-bottom: 24px">New here? <a href="<?= e(route('register')) ?>">Create an account</a></p>
            <?= $this->insert('partials/flash') ?>
            <form method="post" action="<?= e(route('login')) ?>" class="stack" style="margin-top: 16px" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="redirect" value="<?= e($redirect) ?>">
                <div class="field">
                    <label for="email">Email</label>
                    <input class="input" type="email" id="email" name="email" value="<?= e(old('email')) ?>" autocomplete="email" required autofocus<?= invalid('email') ?>>
                    <?= field_error('email') ?>
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <input class="input" type="password" id="password" name="password" autocomplete="current-password" required<?= invalid('password') ?>>
                    <?= field_error('password') ?>
                </div>
                <button class="btn btn-primary btn-lg btn-block" type="submit">Sign in</button>
            </form>
            <?php if (app()->config()->get('app.env') !== 'production'): ?>
                <div class="demo-box">
                    <strong>Demo accounts</strong> (local only) — password <code>Password123</code><br>
                    <code>guest@nuzul.test</code> · <code>owner@nuzul.test</code> · <code>reception@nuzul.test</code> · <code>admin@nuzul.test</code>
                </div>
            <?php endif ?>
        </div>
    </div>
</div>
