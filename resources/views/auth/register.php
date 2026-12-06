<?php $this->layout('layouts/app', ['title' => 'Create account']) ?>
<?= $this->insert('partials/page-hero', ['heading' => 'Create your account', 'crumb' => 'Register', 'image' => 'assets/img/demo/services-2.jpg']) ?>
<section class="ftco-section ftco-book ftco-no-pt">
    <div class="container">
        <div class="auth-card">
            <form method="post" action="<?= e(route('register')) ?>" class="appointment-form" novalidate>
                <h3 class="mb-1">Join Nuzul</h3>
                <p class="text-white-50 mb-4">Already registered? <a href="<?= e(route('login')) ?>" class="text-white"><u>Sign in</u></a></p>
                <?= csrf_field() ?>
                <div class="form-group"><input class="form-control" name="name" placeholder="Full name" value="<?= e(old('name')) ?>" autocomplete="name" required<?= invalid('name') ?> aria-label="Full name"><?= field_error('name') ?></div>
                <div class="form-group"><input class="form-control" type="email" name="email" placeholder="Email" value="<?= e(old('email')) ?>" autocomplete="email" required<?= invalid('email') ?> aria-label="Email"><?= field_error('email') ?></div>
                <div class="form-group"><input class="form-control" type="tel" name="phone" placeholder="Mobile (optional)" value="<?= e(old('phone')) ?>" autocomplete="tel"<?= invalid('phone') ?> aria-label="Mobile"><?= field_error('phone') ?></div>
                <div class="form-group"><input class="form-control" type="password" name="password" placeholder="Password" autocomplete="new-password" required<?= invalid('password') ?> aria-label="Password">
                    <small class="text-white-50">8+ characters with upper and lower case letters and a number</small><?= field_error('password') ?></div>
                <div class="form-group"><input class="form-control" type="password" name="password_confirmation" placeholder="Confirm password" autocomplete="new-password" required aria-label="Confirm password"></div>
                <div class="form-group mb-0"><input type="submit" value="Create account" class="btn btn-primary py-3 px-4 btn-block"></div>
            </form>
        </div>
    </div>
</section>
