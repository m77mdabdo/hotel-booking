<?php
/** @var App\Core\View\Template $this */
/** @var ?App\Modules\Identity\Domain\User $currentUser */
$title = isset($title) ? $title . ' · ' . $appName : $appName . ' — Hotel stays across Saudi Arabia';
$currentUser = $currentUser ?? null;
$currentPath = $currentPath ?? '/';
$is = static fn (string $prefix): string => str_starts_with($currentPath, $prefix) ? ' aria-current="page"' : '';
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?></title>
    <meta name="description" content="<?= e($description ?? 'Search hotels in Riyadh, Jeddah, AlUla and more. See live availability and book in under a minute.') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600&family=Source+Serif+4:opsz,wght@8..60,500;8..60,600&display=swap">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%231e1b16'/%3E%3Ccircle cx='16' cy='12' r='4' fill='none' stroke='%23b48c52' stroke-width='2.5'/%3E%3Cpath d='M16 16v9' stroke='%23b48c52' stroke-width='2.5'/%3E%3C/svg%3E">
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<header class="site-header">
    <div class="container">
        <a class="brand" href="<?= e(route('home')) ?>">
            <span class="brand-mark"><?= icon('key', 16) ?></span>
            <span class="brand-name"><?= e($appName) ?></span>
        </a>
        <button class="btn btn-ghost nav-toggle" type="button" data-nav-toggle aria-controls="site-nav" aria-expanded="false">
            <?= icon('menu', 18) ?><span class="sr-only">Menu</span>
        </button>
        <nav class="nav" id="site-nav" aria-label="Main">
            <a href="<?= e(route('hotels.index')) ?>"<?= $is('/hotels') ?>>Hotels</a>
            <?php if ($currentUser !== null): ?>
                <a href="<?= e(route('bookings.index')) ?>"<?= $is('/account/bookings') ?>>My bookings</a>
                <a href="<?= e(route('manage.index')) ?>"<?= $is('/manage') ?>>Manage hotels</a>
                <?php if ($currentUser->isPlatformAdmin()): ?>
                    <a href="<?= e(route('admin.dashboard')) ?>"<?= $is('/admin') ?>>Admin</a>
                <?php endif ?>
                <a href="<?= e(route('account.edit')) ?>"<?= $currentPath === '/account' ? ' aria-current="page"' : '' ?>><?= e($currentUser->firstName()) ?></a>
                <form method="post" action="<?= e(route('logout')) ?>">
                    <?= csrf_field() ?>
                    <button class="link" type="submit"><?= icon('log-out') ?> Sign out</button>
                </form>
            <?php else: ?>
                <a href="<?= e(route('login')) ?>"<?= $is('/login') ?>>Sign in</a>
                <a class="btn btn-dark btn-sm" href="<?= e(route('register')) ?>" style="color: var(--n-0)">Create account</a>
            <?php endif ?>
        </nav>
    </div>
</header>

<main id="main">
    <?php if (empty($fullBleed)): ?>
        <div class="container"><?= $this->insert('partials/flash') ?></div>
    <?php endif ?>
    <?= $this->section('content') ?>
</main>

<?php if (empty($hideFooter)): ?>
<footer class="site-footer">
    <div class="container">
        <span>© <?= date('Y') ?> <?= e($appName) ?> · Hotel booking platform</span>
        <span><a href="<?= e(route('manage.hotels.create')) ?>">List your hotel</a></span>
    </div>
</footer>
<?php endif ?>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
