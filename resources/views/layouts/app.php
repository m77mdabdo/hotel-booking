<?php
/**
 * Public site layout — "Vacation Rental" template (Colorlib, CC BY 3.0) with the Nuzul palette.
 * @var App\Core\View\Template $this
 * @var ?App\Modules\Identity\Domain\User $currentUser
 */
$brand = __($appName);
$title = isset($title) ? $title . ' · ' . $brand : $brand . ' — ' . __('Hotel stays across Saudi Arabia');
$currentUser = $currentUser ?? null;
$currentPath = $currentPath ?? '/';
$active = static fn (string $prefix, bool $exact = false): string => ($exact ? $currentPath === $prefix : str_starts_with($currentPath, $prefix)) ? ' active' : '';
$theme = static fn (string $file): string => asset('theme/' . $file);
?>
<!DOCTYPE html>
<html lang="<?= e(locale()) ?>" dir="<?= e(text_dir()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title><?= e($title) ?></title>
<?php $metaDescription = $description ?? __('Search hotels in Riyadh, Jeddah, AlUla and more. See live availability and book in under a minute.'); ?>
    <meta name="description" content="<?= e($metaDescription) ?>">
<?= $this->insert('partials/seo', ['title' => $title, 'metaDescription' => $metaDescription, 'ogImage' => $ogImage ?? null, 'schema' => $schema ?? null, 'noindex' => $noindex ?? false]) ?>
<?= $this->insert('partials/head-assets') ?>
<?= $this->section('head') ?>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%23111'/%3E%3Ctext x='16' y='22' font-family='Georgia' font-size='18' text-anchor='middle' fill='%230e6e73'%3EN%3C/text%3E%3C/svg%3E">
</head>
<body>
<a class="skip-link" href="#main"><?= e(__('Skip to content')) ?></a>

<div class="wrap">
    <div class="container">
        <div class="row justify-content-between">
            <?php $contact = app()->config()->get('contact'); ?>
            <div class="col d-flex align-items-center">
                <p class="mb-0 phone">
                    <?php if ($contact['phone'] !== ''): ?><span class="mailus"><?= e(__('Reservations:')) ?></span> <a href="tel:<?= e(preg_replace('/[^+\d]/', '', $contact['phone'])) ?>" dir="ltr"><?= e($contact['phone']) ?></a><?php endif ?>
                    <?php if ($contact['email'] !== ''): ?><span class="d-none d-md-inline"><?= $contact['phone'] !== '' ? e(__('or')) . ' ' : '' ?><span class="mailus"><?= e(__('email us:')) ?></span> <a href="mailto:<?= e($contact['email']) ?>"><?= e($contact['email']) ?></a></span><?php endif ?>
                </p>
            </div>
            <div class="col d-flex justify-content-end">
                <div class="social-media">
                    <p class="mb-0 d-flex">
                        <?php foreach ($contact['social'] as $network => $link): ?>
                            <a href="<?= e($link) ?>" class="d-flex align-items-center justify-content-center" aria-label="<?= e($network) ?>" rel="noopener" target="_blank"><span class="fa fa-<?= e(['X' => 'twitter', 'Instagram' => 'instagram', 'LinkedIn' => 'linkedin'][$network]) ?>" aria-hidden="true"></span></a>
                        <?php endforeach ?>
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
                <h2 class="footer-heading"><a href="<?= e(route('home')) ?>" class="logo"><?= e(__('Nuzul Stays')) ?></a></h2>
                <p><?= e(__('Book rooms in hotels across Saudi Arabia with live availability, instant confirmation and free cancellation windows.')) ?></p>
                <a href="<?= e(route('hotels.index')) ?>"><?= e(__('Browse hotels')) ?> <span class="fa fa-chevron-right" style="font-size: 11px;"></span></a>
            </div>
            <div class="col-md-6 col-lg-3 mb-md-0 mb-4">
                <h2 class="footer-heading"><?= e(__('Guests')) ?></h2>
                <ul class="list-unstyled">
                    <li><a href="<?= e(route('hotels.index')) ?>" class="py-1 d-block"><?= e(__('Find a hotel')) ?></a></li>
                    <li><a href="<?= e(route('bookings.index')) ?>" class="py-1 d-block"><?= e(__('My bookings')) ?></a></li>
                    <li><a href="<?= e(route('pages.offers')) ?>" class="py-1 d-block"><?= e(__('Offers')) ?></a></li>
                    <li><a href="<?= e(route('pages.help')) ?>" class="py-1 d-block"><?= e(__('Help centre')) ?></a></li>
                    <li><a href="<?= e(route('pages.contact')) ?>" class="py-1 d-block"><?= e(__('Contact us')) ?></a></li>
                </ul>
            </div>
            <div class="col-md-6 col-lg-3 mb-md-0 mb-4">
                <h2 class="footer-heading"><?= e(__('Popular cities')) ?></h2>
                <div class="tagcloud">
                    <?php foreach (['riyadh' => 'Riyadh', 'jeddah' => 'Jeddah', 'makkah' => 'Makkah', 'madinah' => 'Madinah', 'alula' => 'AlUla', 'abha' => 'Abha', 'red-sea' => 'Red Sea Coast'] as $slug => $c): ?>
                        <a href="<?= e(route('destinations.show', ['slug' => $slug])) ?>" class="tag-cloud-link"><?= e(__($c)) ?></a>
                    <?php endforeach ?>
                </div>
            </div>
            <div class="col-md-6 col-lg-3 mb-md-0 mb-4">
                <h2 class="footer-heading"><?= e(__('Hotel partners')) ?></h2>
                <ul class="list-unstyled">
                    <li><a href="<?= e(route('manage.hotels.create')) ?>" class="py-1 d-block"><?= e(__('List your hotel')) ?></a></li>
                    <li><a href="<?= e(route('manage.index')) ?>" class="py-1 d-block"><?= e(__('Partner dashboard')) ?></a></li>
                    <li><a href="<?= e(route('pages.about')) ?>" class="py-1 d-block"><?= e(__('About Nuzul')) ?></a></li>
                </ul>
            </div>
        </div>
    </div>
    <div class="w-100 mt-5 border-top py-5">
        <div class="container">
            <div class="row">
                <div class="col-md-6 col-lg-8">
                    <p class="copyright mb-0">
                        <?= e(__('Copyright © :year Nuzul Stays. All rights reserved', ['year' => date('Y')])) ?> |
                        <?= e(__('Template by')) ?> <a href="https://colorlib.com" target="_blank" rel="noopener">Colorlib</a>
                    </p>
                </div>
                <div class="col-md-6 col-lg-4 text-md-right">
                    <p class="mb-0 list-unstyled"><a class="mr-md-3" href="<?= e(route('pages.legal', ['page' => 'terms'])) ?>"><?= e(__('Terms')) ?></a> <a class="mr-md-3" href="<?= e(route('pages.legal', ['page' => 'privacy'])) ?>"><?= e(__('Privacy')) ?></a></p>
                </div>
            </div>
        </div>
    </div>
</footer>

<div id="ftco-loader" class="show fullscreen"><svg class="circular" width="48px" height="48px"><circle class="path-bg" cx="24" cy="24" r="22" fill="none" stroke-width="4" stroke="#eeeeee"/><circle class="path" cx="24" cy="24" r="22" fill="none" stroke-width="4" stroke-miterlimit="10" stroke="#0e6e73"/></svg></div>

<?= $this->insert('partials/scripts') ?>
<?= $this->section('scripts') ?>
</body>
</html>
