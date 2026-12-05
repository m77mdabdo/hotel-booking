<?php $this->layout('layouts/app', ['title' => 'My bookings']) ?>
<div class="container section-tight" style="max-width: 960px">
    <h1 class="display" style="font-size: 30px; margin-bottom: 20px">My bookings</h1>
    <?php if ($bookings === []): ?>
        <div class="empty">
            <h2>No bookings yet</h2>
            <p>When you book a stay it appears here with its reference and dates.</p>
            <a class="btn btn-primary" href="<?= e(route('hotels.index')) ?>">Find a hotel</a>
        </div>
    <?php else: ?>
        <div class="card list">
            <?php foreach ($bookings as $b): /** @var App\Modules\Booking\Domain\Booking $b */ ?>
                <a class="list-item list-item-plain" href="<?= e(route('bookings.show', ['reference' => $b->reference])) ?>">
                    <div style="display: grid; gap: 4px">
                        <div class="row-between">
                            <strong class="display" style="font-size: 18px; font-weight: 500"><?= e($b->hotelName) ?></strong>
                            <?= $this->insert('partials/status-badge', ['status' => $b->status]) ?>
                        </div>
                        <span class="secondary num" style="font-size: 14px">
                            <?= e($b->stay->checkIn->format('j M')) ?> – <?= e($b->stay->checkOut->format('j M Y')) ?> ·
                            <?= e($b->roomTypeName) ?> · <?= e(money($b->totalAmount, $b->currency)) ?> · <?= e($b->reference) ?>
                        </span>
                    </div>
                </a>
            <?php endforeach ?>
        </div>
        <?php if ($next !== null): ?><div class="pager"><a class="btn btn-secondary" href="<?= e(route('bookings.index', ['before' => $next])) ?>">Older bookings</a></div><?php endif ?>
    <?php endif ?>
</div>
