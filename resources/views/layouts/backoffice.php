<?php
/**
 * Back-office layout: the template's navbar and palette, with a sidebar workspace.
 * @var App\Core\View\Template $this
 * @var list<array{0: string, 1: string, 2: string}|null> $nav  [label, url, font-awesome icon] or null for a separator
 */
$currentPath = $currentPath ?? '/';
$appUrlBase = rtrim(url('/'), '/');
$pageTitle = ($title ?? __('Manage')) . ' · ' . __($appName);
?>
<!DOCTYPE html>
<html lang="<?= e(locale()) ?>" dir="<?= e(text_dir()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title><?= e($pageTitle) ?></title>
    <meta name="robots" content="noindex, nofollow">
<?= $this->insert('partials/head-assets') ?>
<?= $this->section('head') ?>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%23111'/%3E%3Ctext x='16' y='22' font-family='Georgia' font-size='18' text-anchor='middle' fill='%230e6e73'%3EN%3C/text%3E%3C/svg%3E">
</head>
<body class="bo-body">
<a class="skip-link" href="#main"><?= e(__('Skip to content')) ?></a>
<?= $this->insert('partials/navbar') ?>
<div class="bo">
    <aside class="bo-side">
        <div class="bo-hotel">
            <strong><?= e($sideTitle) ?></strong>
            <span><?= e($sideSubtitle ?? '') ?></span>
        </div>
        <nav class="bo-nav" aria-label="<?= e(__('Section')) ?>">
            <?php foreach ($nav as $item): ?>
                <?php if ($item === null): ?>
                    <div class="sep" role="separator"></div>
                <?php else: [$label, $href, $iconName] = $item;
                    $path = substr($href, strlen($appUrlBase));
                    $isActive = $path === $currentPath || (strlen($path) > 1 && str_starts_with($currentPath, $path . '/') && !in_array($path, $exactOnly ?? [], true)); ?>
                    <a href="<?= e($href) ?>"<?= $isActive ? ' aria-current="page"' : '' ?>><span class="fa fa-fw <?= e($iconName) ?>"></span> <?= e(__($label)) ?></a>
                <?php endif ?>
            <?php endforeach ?>
        </nav>
    </aside>
    <main class="bo-main" id="main">
        <div class="bo-main-inner">
            <?= $this->insert('partials/flash') ?>
            <div class="pt-3"><?= $this->section('content') ?></div>
        </div>
    </main>
</div>
<?= $this->insert('partials/scripts') ?>
<?= $this->section('scripts') ?>
</body>
</html>
