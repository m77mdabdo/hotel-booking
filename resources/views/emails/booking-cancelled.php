<?php
/** @var App\Modules\Booking\Domain\Booking $booking */
$font = text_dir() === 'rtl' ? 'Tahoma, Arial, sans-serif' : 'Arial, sans-serif';
?>
<!DOCTYPE html>
<html lang="<?= e(locale()) ?>" dir="<?= e(text_dir()) ?>">
<body style="font-family: <?= $font ?>; color: #1c2430; background: #f6f3ee; padding: 24px;">
<table role="presentation" width="100%" dir="<?= e(text_dir()) ?>" style="max-width: 560px; margin: 0 auto; background: #ffffff; border-radius: 12px; padding: 32px;">
    <tr><td>
        <p style="font-size: 13px; color: #c96f4f; margin: 0;"><?= e(__('Nuzul Stays')) ?></p>
        <h1 style="font-size: 22px; margin: 8px 0 16px;"><?= e(__('Booking cancelled')) ?></h1>
        <p><?= e(__('Hello :name, your booking :ref at :hotel for :from – :to has been cancelled.', [
            'name' => $booking->guestName,
            'ref' => $booking->reference,
            'hotel' => $booking->hotelName,
            'from' => fdate($booking->stay->checkIn, 'j M'),
            'to' => fdate($booking->stay->checkOut, 'j M Y'),
        ])) ?></p>
        <?php if ($booking->paymentStatus === 'refunded'): ?>
            <p><?= e(__('Your payment of :amount has been refunded.', ['amount' => money($booking->totalAmount, $booking->currency)])) ?></p>
        <?php endif ?>
        <p style="font-size: 13px; color: #5b6472;"><?= e(__('We hope to host you another time.')) ?></p>
    </td></tr>
</table>
</body>
</html>
