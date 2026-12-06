<?php $this->layout('layouts/app', ['title' => 'Manage hotels']) ?>
<?= $this->insert('partials/page-hero', ['heading' => 'Your hotels', 'crumb' => 'Manage', 'image' => 'assets/img/demo/image_4.jpg']) ?>
<div class="container section-tight">
    <?= $this->insert('partials/flash') ?>
    <div class="page-head">
        <div>
            <h1>Hotels you manage</h1>
            <p>Hotels where you are the owner or part of the team.</p>
        </div>
        <a class="btn btn-dark" href="<?= e(route('manage.hotels.create')) ?>"><?= icon('plus') ?> Add a hotel</a>
    </div>
    <?php if ($memberships === []): ?>
        <div class="empty">
            <h2>You don't manage any hotel yet</h2>
            <p>List your property to start selling rooms. If you work at a hotel, ask its owner to add you to the team using your email.</p>
            <a class="btn btn-primary" href="<?= e(route('manage.hotels.create')) ?>">List your hotel</a>
        </div>
    <?php else: ?>
        <div class="card table-wrap">
            <table class="table">
                <thead><tr><th>Hotel</th><th>City</th><th>Your role</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($memberships as $m): $h = $m['hotel']; ?>
                    <tr>
                        <td><a class="row-link" href="<?= e(route('manage.hotels.show', ['hotel' => $h->id])) ?>"><?= e($h->name) ?></a></td>
                        <td class="secondary"><?= e($h->city) ?></td>
                        <td><?= e(ucfirst($m['role'])) ?></td>
                        <td><span class="badge <?= $h->status->value === 'active' ? 'badge-ok' : ($h->status->value === 'pending' ? 'badge-warn' : 'badge-danger') ?>"><?= e($h->status->label()) ?></span></td>
                        <td class="actions"><a class="btn btn-secondary btn-sm" href="<?= e(route('manage.hotels.show', ['hotel' => $h->id])) ?>">Open</a></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
</div>
