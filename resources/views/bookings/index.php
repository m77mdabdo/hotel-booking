<?php $this->layout('layouts/app', ['title' => 'My bookings']) ?>
<?= $this->insert('partials/page-hero', ['heading' => 'My bookings', 'crumb' => 'Bookings']) ?>
<section class="ftco-section">
    <div class="container" style="max-width: 980px">
        <?= $this->insert('partials/flash') ?>
        <?php if ($bookings === []): ?>
            <div class="empty-state"><h3>No bookings yet</h3><p>When you book a stay it appears here with its reference and dates.</p><a class="btn btn-primary" href="<?= e(route('hotels.index')) ?>">Find a hotel</a></div>
        <?php else: ?>
            <div class="panel-card">
                <?php foreach ($bookings as $b): /** @var App\Modules\Booking\Domain\Booking $b */ ?>
                    <a class="list-row" href="<?= e(route('bookings.show', ['reference' => $b->reference])) ?>">
                        <div>
                            <strong style="font-family: 'Playfair Display', serif; font-size: 18px;"><?= e($b->hotelName) ?></strong>
                            <div class="text-muted small num"><?= e($b->stay->checkIn->format('j M')) ?> – <?= e($b->stay->checkOut->format('j M Y')) ?> · <?= e($b->roomTypeName) ?> · <?= e(money($b->totalAmount, $b->currency)) ?> · <?= e($b->reference) ?></div>
                        </div>
                        <?= $this->insert('partials/status-badge', ['status' => $b->status]) ?>
                    </a>
                <?php endforeach ?>
            </div>
            <?php if ($next !== null): ?><div class="text-center"><a class="btn btn-primary" href="<?= e(route('bookings.index', ['before' => $next])) ?>">Older bookings</a></div><?php endif ?>
        <?php endif ?>
    </div>
</section>
