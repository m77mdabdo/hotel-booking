<?php
/** @var App\Modules\Booking\Domain\BookingStatus $status */
$class = match ($status->value) {
    'confirmed', 'checked_in' => 'status-ok',
    'pending' => 'status-warn',
    'cancelled', 'expired', 'no_show' => 'status-danger',
    default => '',
};
?>
<span class="status <?= $class ?>"><?= e(__($status->label())) ?></span>
