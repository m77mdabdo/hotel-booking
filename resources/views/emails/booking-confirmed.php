<?php /** @var App\Modules\Booking\Domain\Booking $booking */ ?>
<!DOCTYPE html>
<html lang="en">
<body style="font-family: Arial, sans-serif; color: #1c2430; background: #f6f3ee; padding: 24px;">
<table role="presentation" width="100%" style="max-width: 560px; margin: 0 auto; background: #ffffff; border-radius: 12px; padding: 32px;">
    <tr><td>
        <p style="font-size: 13px; letter-spacing: .12em; text-transform: uppercase; color: #9a7b4f; margin: 0;">Nuzul</p>
        <h1 style="font-size: 22px; margin: 8px 0 16px;">Your stay is confirmed</h1>
        <p>Hello <?= e($booking->guestName) ?>, we are looking forward to welcoming you.</p>
        <table role="presentation" width="100%" style="margin: 20px 0; border-collapse: collapse; font-size: 14px;">
            <tr><td style="padding: 6px 0; color: #5b6472;">Reference</td><td style="text-align: right;"><strong><?= e($booking->reference) ?></strong></td></tr>
            <tr><td style="padding: 6px 0; color: #5b6472;">Hotel</td><td style="text-align: right;"><?= e($booking->hotelName) ?></td></tr>
            <tr><td style="padding: 6px 0; color: #5b6472;">Room</td><td style="text-align: right;"><?= e($booking->roomTypeName) ?></td></tr>
            <tr><td style="padding: 6px 0; color: #5b6472;">Check-in</td><td style="text-align: right;"><?= e($booking->stay->checkIn->format('D, j M Y')) ?> from <?= e($booking->checkInTime) ?></td></tr>
            <tr><td style="padding: 6px 0; color: #5b6472;">Check-out</td><td style="text-align: right;"><?= e($booking->stay->checkOut->format('D, j M Y')) ?></td></tr>
            <tr><td style="padding: 6px 0; color: #5b6472;">Total</td><td style="text-align: right;"><strong><?= e(money($booking->totalAmount, $booking->currency)) ?></strong> (<?= $booking->paymentStatus === 'paid' ? 'paid' : 'pay at hotel' ?>)</td></tr>
        </table>
        <p style="font-size: 13px; color: #5b6472;">Free cancellation until <?= e($booking->freeCancellationDeadline()->format('j M Y, H:i')) ?>.</p>
    </td></tr>
</table>
</body>
</html>
