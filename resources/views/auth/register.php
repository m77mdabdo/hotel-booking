<?php $this->layout('layouts/app', ['title' => __('Create account')]) ?>
<?= $this->insert('partials/page-hero', ['heading' => __('Create your account'), 'crumb' => __('Register'), 'image' => 'assets/img/demo/services-2.jpg']) ?>
<section class="ftco-section ftco-book ftco-no-pt">
    <div class="container">
        <div class="auth-card">
            <form method="post" action="<?= e(route('register')) ?>" class="appointment-form" novalidate>
                <h3 class="mb-1"><?= e(__('Join Nuzul')) ?></h3>
                <p class="text-white-50 mb-4"><?= e(__('Already registered?')) ?> <a href="<?= e(route('login')) ?>" class="text-white"><u><?= e(__('Sign in')) ?></u></a></p>
                <?= csrf_field() ?>
                <div class="form-group"><input class="form-control" name="name" placeholder="<?= e(__('Full name')) ?>" value="<?= e(old('name')) ?>" autocomplete="name" required<?= invalid('name') ?> aria-label="<?= e(__('Full name')) ?>"><?= field_error('name') ?></div>
                <div class="form-group"><input class="form-control" type="email" name="email" placeholder="<?= e(__('Email')) ?>" value="<?= e(old('email')) ?>" autocomplete="email" required<?= invalid('email') ?> aria-label="<?= e(__('Email')) ?>"><?= field_error('email') ?></div>
                <div class="form-group"><input class="form-control" type="tel" name="phone" placeholder="<?= e(__('Mobile (optional)')) ?>" value="<?= e(old('phone')) ?>" autocomplete="tel"<?= invalid('phone') ?> aria-label="<?= e(__('Mobile')) ?>"><?= field_error('phone') ?></div>
                <div class="form-group"><input class="form-control" type="password" name="password" placeholder="<?= e(__('Password')) ?>" autocomplete="new-password" required<?= invalid('password') ?> aria-label="<?= e(__('Password')) ?>">
                    <small class="text-white-50"><?= e(__('8+ characters with upper and lower case letters and a number')) ?></small><?= field_error('password') ?></div>
                <div class="form-group"><input class="form-control" type="password" name="password_confirmation" placeholder="<?= e(__('Confirm password')) ?>" autocomplete="new-password" required aria-label="<?= e(__('Confirm password')) ?>"></div>
                <div class="form-group mb-0"><input type="submit" value="<?= e(__('Create account')) ?>" class="btn btn-primary py-3 px-4 btn-block"></div>
            </form>
        </div>
    </div>
</section>
