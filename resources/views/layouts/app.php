<?php
/**
 * Public site layout — "Vacation Rental" template (Colorlib, CC BY 3.0) with the Nuzul palette.
 * @var App\Core\View\Template $this
 * @var ?App\Modules\Identity\Domain\User $currentUser
 */
$title = isset($title) ? $title . ' · ' . $appName : $appName . ' — Hotel stays across Saudi Arabia';
$currentUser = $currentUser ?? null;
$currentPath = $currentPath ?? '/';
$active = static fn (string $prefix, bool $exact = false): string => ($exact ? $currentPath === $prefix : str_starts_with($currentPath, $prefix)) ? ' active' : '';
$theme = static fn (string $file): string => asset('theme/' . $file);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title><?= e($title) ?></title>
    <meta name="description" content="<?= e($description ?? 'Search hotels in Riyadh, Jeddah, AlUla and more. See live availability and book in under a minute.') ?>">
<?= $this->insert('partials/head-assets') ?>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%23111'/%3E%3Ctext x='16' y='22' font-family='Georgia' font-size='18' text-anchor='middle' fill='%23c96f4f'%3EN%3C/text%3E%3C/svg%3E">
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>

<div class="wrap">
    <div class="container">
        <div class="row justify-content-between">
            <div class="col d-flex align-items-center">
                <p class="mb-0 phone"><span class="mailus">Reservations:</span> <a href="tel:+966110000000">+966 11 000 0000</a> <span class="d-none d-md-inline">or <span class="mailus">email us:</span> <a href="mailto:stay@nuzul.test">stay@nuzul.test</a></span></p>
            </div>
            <div class="col d-flex justify-content-end">
                <div class="social-media">
                    <p class="mb-0 d-flex">
                        <a href="#" class="d-flex align-items-center justify-content-center" aria-label="X"><span class="fa fa-twitter"></span></a>
                        <a href="#" class="d-flex align-items-center justify-content-center" aria-label="Instagram"><span class="fa fa-instagram"></span></a>
                        <a href="#" class="d-flex align-items-center justify-content-center" aria-label="LinkedIn"><span class="fa fa-linkedin"></span></a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $this->insert('partials/navbar') ?>

<main id="main">
    <?= $this->section('content') ?>
</main>

<footer class="footer">
    <div class="container">
        <div class="row">
            <div class="col-md-6 col-lg-3 mb-md-0 mb-4">
                <h2 class="footer-heading"><a href="<?= e(route('home')) ?>" class="logo">Nuzul Stays</a></h2>
                <p>Book rooms in hotels across Saudi Arabia with live availability, instant confirmation and free cancellation windows.</p>
                <a href="<?= e(route('hotels.index')) ?>">Browse hotels <span class="fa fa-chevron-right" style="font-size: 11px;"></span></a>
            </div>
            <div class="col-md-6 col-lg-3 mb-md-0 mb-4">
                <h2 class="footer-heading">Guests</h2>
                <ul class="list-unstyled">
                    <li><a href="<?= e(route('hotels.index')) ?>" class="py-1 d-block">Find a hotel</a></li>
                    <li><a href="<?= e(route('bookings.index')) ?>" class="py-1 d-block">My bookings</a></li>
                    <li><a href="<?= e(route('account.edit')) ?>" class="py-1 d-block">My account</a></li>
                </ul>
            </div>
            <div class="col-md-6 col-lg-3 mb-md-0 mb-4">
                <h2 class="footer-heading">Popular cities</h2>
                <div class="tagcloud">
                    <?php foreach (['Riyadh', 'Jeddah', 'AlUla', 'Abha'] as $c): ?>
                        <a href="<?= e(route('hotels.index', ['city' => $c])) ?>" class="tag-cloud-link"><?= e($c) ?></a>
                    <?php endforeach ?>
                </div>
            </div>
            <div class="col-md-6 col-lg-3 mb-md-0 mb-4">
                <h2 class="footer-heading">Hotel partners</h2>
                <ul class="list-unstyled">
                    <li><a href="<?= e(route('manage.hotels.create')) ?>" class="py-1 d-block">List your hotel</a></li>
                    <li><a href="<?= e(route('manage.index')) ?>" class="py-1 d-block">Partner dashboard</a></li>
                </ul>
            </div>
        </div>
    </div>
    <div class="w-100 mt-5 border-top py-5">
        <div class="container">
            <div class="row">
                <div class="col-md-6 col-lg-8">
                    <p class="copyright mb-0">
                        Copyright &copy; <?= date('Y') ?> Nuzul Stays. All rights reserved |
                        Template by <a href="https://colorlib.com" target="_blank" rel="noopener">Colorlib</a>
                    </p>
                </div>
                <div class="col-md-6 col-lg-4 text-md-right">
                    <p class="mb-0 list-unstyled"><a class="mr-md-3" href="<?= e(route('hotels.index')) ?>">Hotels</a> <a class="mr-md-3" href="<?= e(route('login')) ?>">Partners</a></p>
                </div>
            </div>
        </div>
    </div>
</footer>

<div id="ftco-loader" class="show fullscreen"><svg class="circular" width="48px" height="48px"><circle class="path-bg" cx="24" cy="24" r="22" fill="none" stroke-width="4" stroke="#eeeeee"/><circle class="path" cx="24" cy="24" r="22" fill="none" stroke-width="4" stroke-miterlimit="10" stroke="#c96f4f"/></svg></div>

<?= $this->insert('partials/scripts') ?>
</body>
</html>
