<?php
$currentUser = $currentUser ?? null;
$currentPath = $currentPath ?? '/';
$active = static fn (string $prefix, bool $exact = false): string => ($exact ? $currentPath === $prefix : str_starts_with($currentPath, $prefix)) ? ' active' : '';
?>
<nav class="navbar navbar-expand-lg navbar-dark ftco_navbar bg-dark ftco-navbar-light" id="ftco-navbar">
    <div class="container">
        <a class="navbar-brand" href="<?= e(route('home')) ?>"><?= e(__('Nuzul')) ?><span><?= e(__('Stays')) ?></span></a>
        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#ftco-nav" aria-controls="ftco-nav" aria-expanded="false" aria-label="<?= e(__('Toggle navigation')) ?>">
            <span class="fa fa-bars"></span> <?= e(__('Menu')) ?>
        </button>
        <div class="collapse navbar-collapse" id="ftco-nav">
            <ul class="navbar-nav ml-auto align-items-lg-center">
                <li class="nav-item<?= $active('/hotels') ?>"><a href="<?= e(route('hotels.index')) ?>" class="nav-link"><?= e(__('Hotels')) ?></a></li>
                <li class="nav-item<?= $active('/destinations') ?>"><a href="<?= e(route('destinations.index')) ?>" class="nav-link"><?= e(__('Destinations')) ?></a></li>
                <li class="nav-item<?= $active('/map') ?>"><a href="<?= e(route('destinations.map')) ?>" class="nav-link"><?= e(__('Map')) ?></a></li>
                <li class="nav-item<?= $active('/offers') ?>"><a href="<?= e(route('pages.offers')) ?>" class="nav-link"><?= e(__('Offers')) ?></a></li>
                <?php if ($currentUser !== null): ?>
                    <li class="nav-item<?= $active('/account/bookings') ?>"><a href="<?= e(route('bookings.index')) ?>" class="nav-link"><?= e(__('My bookings')) ?></a></li>
                    <li class="nav-item<?= $active('/manage') ?>"><a href="<?= e(route('manage.index')) ?>" class="nav-link"><?= e(__('Manage')) ?></a></li>
                    <?php if ($currentUser->isPlatformAdmin()): ?>
                        <li class="nav-item<?= $active('/admin') ?>"><a href="<?= e(route('admin.dashboard')) ?>" class="nav-link"><?= e(__('Admin')) ?></a></li>
                    <?php endif ?>
                    <?= $this->insert('partials/bell') ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userMenu" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <span class="fa fa-user-circle-o mr-1"></span><?= e($currentUser->firstName()) ?>
                        </a>
                        <div class="dropdown-menu dropdown-menu-right" aria-labelledby="userMenu">
                            <a class="dropdown-item" href="<?= e(route('account.edit')) ?>"><span class="fa fa-cog mr-2"></span><?= e(__('Account')) ?></a>
                            <a class="dropdown-item" href="<?= e(route('bookings.index')) ?>"><span class="fa fa-calendar-check-o mr-2"></span><?= e(__('My bookings')) ?></a>
                            <a class="dropdown-item" href="<?= e(route('notifications.index')) ?>"><span class="fa fa-bell-o mr-2"></span><?= e(__('Notifications')) ?></a>
                            <a class="dropdown-item" href="<?= e(route('account.rewards')) ?>"><span class="fa fa-diamond mr-2"></span><?= e(__('Nuzul points')) ?></a>
                            <div class="dropdown-divider"></div>
                            <form method="post" action="<?= e(route('logout')) ?>" class="px-0">
                                <?= csrf_field() ?>
                                <button class="dropdown-item" type="submit"><span class="fa fa-sign-out mr-2"></span><?= e(__('Sign out')) ?></button>
                            </form>
                        </div>
                    </li>
                <?php else: ?>
                    <li class="nav-item<?= $active('/login') ?>"><a href="<?= e(route('login')) ?>" class="nav-link"><?= e(__('Login')) ?></a></li>
                    <li class="nav-item<?= $active('/register') ?>"><a href="<?= e(route('register')) ?>" class="nav-link"><?= e(__('Register')) ?></a></li>
                <?php endif ?>
                <li class="nav-item nav-lang">
                    <form method="post" action="<?= e(route('locale.switch')) ?>" class="lang-switch">
                        <?= csrf_field() ?>
                        <input type="hidden" name="redirect" value="<?= e($currentUrl ?? '') ?>">
                        <?php $other = locale() === 'ar' ? 'en' : 'ar' ?>
                        <button type="submit" name="locale" value="<?= e($other) ?>" class="nav-link" lang="<?= e($other) ?>" aria-label="<?= e(__('Change language')) ?>"><span class="fa fa-globe"></span> <?= e(App\Core\I18n\Translator::LOCALES[$other]) ?></button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</nav>
