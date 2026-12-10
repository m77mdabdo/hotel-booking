<?php $this->layout('layouts/app', ['title' => __('Sign in')]) ?>
<?= $this->insert('partials/page-hero', ['heading' => __('Sign in'), 'crumb' => __('Login'), 'image' => 'assets/img/demo/image_5.jpg']) ?>
<section class="ftco-section ftco-book ftco-no-pt">
    <div class="container">
        <div class="auth-card">
            <form method="post" action="<?= e(route('login')) ?>" class="appointment-form" novalidate>
                <h3 class="mb-1"><?= e(__('Welcome back')) ?></h3>
                <p class="text-white-50 mb-4"><?= e(__('New here?')) ?> <a href="<?= e(route('register')) ?>" class="text-white"><u><?= e(__('Create an account')) ?></u></a></p>
                <?= csrf_field() ?>
                <input type="hidden" name="redirect" value="<?= e($redirect) ?>">
                <?= $this->insert('partials/flash') ?>
                <div class="form-group">
                    <input type="email" name="email" class="form-control" placeholder="<?= e(__('Email')) ?>" value="<?= e(old('email')) ?>" autocomplete="email" required autofocus<?= invalid('email') ?> aria-label="<?= e(__('Email')) ?>">
                    <?= field_error('email') ?>
                </div>
                <div class="form-group">
                    <input type="password" name="password" class="form-control" placeholder="<?= e(__('Password')) ?>" autocomplete="current-password" required<?= invalid('password') ?> aria-label="<?= e(__('Password')) ?>">
                    <?= field_error('password') ?>
                </div>
                <div class="form-group mb-0"><input type="submit" value="<?= e(__('Sign in')) ?>" class="btn btn-primary py-3 px-4 btn-block"></div>
            </form>
            <?php if (app()->config()->get('app.demo')): ?>
                <div class="demo-login">
                    <h4><?= e(__('Try the live demo')) ?></h4>
                    <p><?= e(__('Sign in with one click as any role. The demo data is restored every night.')) ?></p>
                    <div class="demo-login__roles">
                        <?php foreach ([
                            'guest' => __('Guest'),
                            'owner' => __('Hotel owner'),
                            'manager' => __('Hotel manager'),
                            'reception' => __('Reception'),
                            'admin' => __('Platform admin'),
                        ] as $role => $label): ?>
                            <form method="post" action="<?= e(route('demo.login')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="role" value="<?= e($role) ?>">
                                <button type="submit" class="btn btn-outline-primary"><?= e($label) ?></button>
                            </form>
                        <?php endforeach ?>
                    </div>
                </div>
            <?php elseif (app()->config()->get('app.env') !== 'production'): ?>
                <div class="demo-box"><strong><?= e(__('Demo accounts')) ?></strong> <?= e(__('(local only) — password')) ?> <code>Password123</code><br>
                    <code>guest@nuzul.test</code> · <code>owner@nuzul.test</code> · <code>reception@nuzul.test</code> · <code>admin@nuzul.test</code></div>
            <?php endif ?>
        </div>
    </div>
</section>
