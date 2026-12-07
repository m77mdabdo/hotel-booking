<?php $this->layout('layouts/app', ['title' => __('Manage hotels')]) ?>
<?= $this->insert('partials/page-hero', ['heading' => __('Your hotels'), 'crumb' => __('Manage'), 'image' => 'assets/img/demo/image_4.jpg']) ?>
<div class="container section-tight">
    <?= $this->insert('partials/flash') ?>
    <div class="page-head">
        <div>
            <h1><?= e(__('Hotels you manage')) ?></h1>
            <p><?= e(__('Hotels where you are the owner or part of the team.')) ?></p>
        </div>
        <a class="btn btn-dark" href="<?= e(route('manage.hotels.create')) ?>"><?= icon('plus') ?> <?= e(__('Add a hotel')) ?></a>
    </div>
    <?php if ($memberships === []): ?>
        <div class="empty">
            <h2><?= e(__('You don\'t manage any hotel yet')) ?></h2>
            <p><?= e(__('List your property to start selling rooms. If you work at a hotel, ask its owner to add you to the team using your email.')) ?></p>
            <a class="btn btn-primary" href="<?= e(route('manage.hotels.create')) ?>"><?= e(__('List your hotel')) ?></a>
        </div>
    <?php else: ?>
        <div class="card table-wrap">
            <table class="table">
                <thead><tr><th><?= e(__('Hotel')) ?></th><th><?= e(__('City')) ?></th><th><?= e(__('Your role')) ?></th><th><?= e(__('Status')) ?></th><th></th></tr></thead>
                <tbody>
                <?php foreach ($memberships as $m): $h = $m['hotel']; ?>
                    <tr>
                        <td><a class="row-link" href="<?= e(route('manage.hotels.show', ['hotel' => $h->id])) ?>"><?= e($h->name) ?></a></td>
                        <td class="secondary"><?= e(__($h->city)) ?></td>
                        <td><?= e(__(ucfirst($m['role']))) ?></td>
                        <td><span class="badge <?= $h->status->value === 'active' ? 'badge-ok' : ($h->status->value === 'pending' ? 'badge-warn' : 'badge-danger') ?>"><?= e(__($h->status->label())) ?></span></td>
                        <td class="actions"><a class="btn btn-secondary btn-sm" href="<?= e(route('manage.hotels.show', ['hotel' => $h->id])) ?>"><?= e(__('Open')) ?></a></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
</div>
