<?php
/** @var App\Core\View\Template $this */
/** @var list<array{0: string, 1: string, 2: string}|null> $nav  [label, url, icon] or null for a separator */
$currentPath = $currentPath ?? '/';
$appUrlBase = rtrim(url('/'), '/');
?>
<?php $this->layout('layouts/app', ['title' => $title ?? 'Manage', 'hideFooter' => true, 'fullBleed' => true]) ?>
<div class="bo">
    <aside class="bo-side">
        <div class="bo-hotel">
            <strong><?= e($sideTitle) ?></strong>
            <span><?= e($sideSubtitle ?? '') ?></span>
        </div>
        <nav class="bo-nav" aria-label="Section">
            <?php foreach ($nav as $item): ?>
                <?php if ($item === null): ?>
                    <div class="sep" role="separator"></div>
                <?php else: [$label, $href, $iconName] = $item;
                    $path = substr($href, strlen($appUrlBase));
                    $active = $path === $currentPath || (strlen($path) > 1 && str_starts_with($currentPath, $path . '/') && !in_array($path, $exactOnly ?? [], true)); ?>
                    <a href="<?= e($href) ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= icon($iconName) ?> <?= e($label) ?></a>
                <?php endif ?>
            <?php endforeach ?>
        </nav>
    </aside>
    <section class="bo-main">
        <div class="bo-main-inner">
            <div style="margin-bottom: 16px"><?= $this->insert('partials/flash') ?></div>
            <?= $this->section('content') ?>
        </div>
    </section>
</div>
