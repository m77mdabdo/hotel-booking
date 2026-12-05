<?php
/** @var App\Modules\Booking\Domain\BookingStatus $status */
$class = match ($status->value) {
    'confirmed', 'checked_in' => 'badge-ok',
    'pending' => 'badge-warn',
    'cancelled', 'expired', 'no_show' => 'badge-danger',
    default => '',
};
?>
<span class="badge <?= $class ?>"><?= e($status->label()) ?></span>
