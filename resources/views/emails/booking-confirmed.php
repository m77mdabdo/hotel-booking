<?php
/** @var App\Modules\Booking\Domain\Booking $booking */
$rtl = text_dir() === 'rtl';
$end = $rtl ? 'left' : 'right';
$font = $rtl ? 'Tahoma, Arial, sans-serif' : 'Arial, sans-serif';
?>
<!DOCTYPE html>
<html lang="<?= e(locale()) ?>" dir="<?= e(text_dir()) ?>">
<body style="font-family: <?= $font ?>; color: #1c2430; background: #f6f3ee; padding: 24px;">
<table role="presentation" width="100%" dir="<?= e(text_dir()) ?>" style="max-width: 560px; margin: 0 auto; background: #ffffff; border-radius: 12px; padding: 32px;">
    <tr><td>
        <p style="font-size: 13px; color: #c96f4f; margin: 0;"><?= e(__('Nuzul Stays')) ?></p>
        <h1 style="font-size: 22px; margin: 8px 0 16px;"><?= e(__('Your stay is confirmed')) ?></h1>
        <p><?= e(__('Hello :name, we are looking forward to welcoming you.', ['name' => $booking->guestName])) ?></p>
        <table role="presentation" width="100%" style="margin: 20px 0; border-collapse: collapse; font-size: 14px;">
            <tr><td style="padding: 6px 0; color: #5b6472;"><?= e(__('Reference')) ?></td><td style="text-align: <?= $end ?>;"><strong><?= e($booking->reference) ?></strong></td></tr>
            <tr><td style="padding: 6px 0; color: #5b6472;"><?= e(__('Hotel')) ?></td><td style="text-align: <?= $end ?>;"><?= e($booking->hotelName) ?></td></tr>
            <tr><td style="padding: 6px 0; color: #5b6472;"><?= e(__('Room')) ?></td><td style="text-align: <?= $end ?>;"><?= e($booking->roomTypeName) ?></td></tr>
            <tr><td style="padding: 6px 0; color: #5b6472;"><?= e(__('Check-in')) ?></td><td style="text-align: <?= $end ?>;"><?= e(fdate($booking->stay->checkIn, 'D, j M Y')) ?> · <?= e(__('from :time', ['time' => $booking->checkInTime])) ?></td></tr>
            <tr><td style="padding: 6px 0; color: #5b6472;"><?= e(__('Check-out')) ?></td><td style="text-align: <?= $end ?>;"><?= e(fdate($booking->stay->checkOut, 'D, j M Y')) ?></td></tr>
            <tr><td style="padding: 6px 0; color: #5b6472;"><?= e(__('Total')) ?></td><td style="text-align: <?= $end ?>;"><strong><?= e(money($booking->totalAmount, $booking->currency)) ?></strong> (<?= e(__($booking->paymentStatus === 'paid' ? 'paid' : 'pay at hotel')) ?>)</td></tr>
        </table>
        <p style="font-size: 13px; color: #5b6472;"><?= e(__('Free cancellation until :time.', ['time' => fdate($booking->freeCancellationDeadline(), 'j M Y, H:i')])) ?></p>
    </td></tr>
</table>
</body>
</html>
