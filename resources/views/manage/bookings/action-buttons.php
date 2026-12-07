<?php
/** Allowed lifecycle actions for one booking. @var App\Modules\Booking\Domain\Booking $booking */
$p = ['hotel' => $hotel->id, 'booking' => $booking->id];
$actions = array_filter(
    $booking->status->allowedTransitions(),
    static fn ($s) => !in_array($s->value, ['expired'], true) && !($s->value === 'confirmed' && $booking->paymentMethod->value === 'online'),
);
?>
<div class="hstack">
    <?php foreach ($actions as $to): $danger = in_array($to->value, ['cancelled', 'no_show'], true); ?>
        <form method="post" action="<?= e(route('manage.bookings.transition', $p)) ?>"<?= $danger ? ' data-confirm="' . e(__(':action for :guest?', ['action' => __($to->actionLabel()), 'guest' => $booking->guestName])) . '"' : '' ?>>
            <?= csrf_field() ?>
            <input type="hidden" name="status" value="<?= e($to->value) ?>">
            <?php if (!empty($back)): ?><input type="hidden" name="back" value="<?= e($back) ?>"><?php endif ?>
            <button class="btn btn-sm <?= $danger ? 'btn-danger' : 'btn-dark' ?>" type="submit"><?= e(__($to->actionLabel())) ?></button>
        </form>
    <?php endforeach ?>
</div>
