<?php $this->layout('admin/_layout', ['title' => __('Hotels')]) ?>
<div class="page-head"><div><h1><?= e(__('Hotels')) ?></h1></div></div>
<nav class="tabs" aria-label="<?= e(__('Filter by status')) ?>">
    <a href="<?= e(route('admin.hotels')) ?>"<?= $status === null ? ' aria-current="page"' : '' ?>><?= e(__('All')) ?></a>
    <?php foreach (['pending' => 'Awaiting approval', 'active' => 'Live', 'suspended' => 'Suspended'] as $value => $label): ?>
        <a href="<?= e(route('admin.hotels', ['status' => $value])) ?>"<?= $status === $value ? ' aria-current="page"' : '' ?>><?= e(__($label)) ?></a>
    <?php endforeach ?>
</nav>
<?php if ($hotels === []): ?>
    <div class="empty"><h2><?= e(__('No hotels')) ?></h2></div>
<?php else: ?>
    <div class="card"><?= $this->insert('admin/_hotel-table', ['hotels' => $hotels]) ?></div>
    <?php if ($next !== null): ?><div class="pager"><a class="btn btn-secondary" href="<?= e(route('admin.hotels', array_filter(['status' => $status, 'before' => $next]))) ?>"><?= e(__('More')) ?></a></div><?php endif ?>
<?php endif ?>
