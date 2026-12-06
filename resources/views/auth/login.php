<?php $this->layout('layouts/app', ['title' => 'Sign in']) ?>
<?= $this->insert('partials/page-hero', ['heading' => 'Sign in', 'crumb' => 'Login', 'image' => 'assets/img/demo/image_5.jpg']) ?>
<section class="ftco-section ftco-book ftco-no-pt">
    <div class="container">
        <div class="auth-card">
            <form method="post" action="<?= e(route('login')) ?>" class="appointment-form" novalidate>
                <h3 class="mb-1">Welcome back</h3>
                <p class="text-white-50 mb-4">New here? <a href="<?= e(route('register')) ?>" class="text-white"><u>Create an account</u></a></p>
                <?= csrf_field() ?>
                <input type="hidden" name="redirect" value="<?= e($redirect) ?>">
                <?= $this->insert('partials/flash') ?>
                <div class="form-group">
                    <input type="email" name="email" class="form-control" placeholder="Email" value="<?= e(old('email')) ?>" autocomplete="email" required autofocus<?= invalid('email') ?> aria-label="Email">
                    <?= field_error('email') ?>
                </div>
                <div class="form-group">
                    <input type="password" name="password" class="form-control" placeholder="Password" autocomplete="current-password" required<?= invalid('password') ?> aria-label="Password">
                    <?= field_error('password') ?>
                </div>
                <div class="form-group mb-0"><input type="submit" value="Sign in" class="btn btn-primary py-3 px-4 btn-block"></div>
            </form>
            <?php if (app()->config()->get('app.env') !== 'production'): ?>
                <div class="demo-box"><strong>Demo accounts</strong> (local only) — password <code>Password123</code><br>
                    <code>guest@nuzul.test</code> · <code>owner@nuzul.test</code> · <code>reception@nuzul.test</code> · <code>admin@nuzul.test</code></div>
            <?php endif ?>
        </div>
    </div>
</section>
