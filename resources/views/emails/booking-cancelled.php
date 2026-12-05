<?php /** @var App\Modules\Booking\Domain\Booking $booking */ ?>
<!DOCTYPE html>
<html lang="en">
<body style="font-family: Arial, sans-serif; color: #1c2430; background: #f6f3ee; padding: 24px;">
<table role="presentation" width="100%" style="max-width: 560px; margin: 0 auto; background: #ffffff; border-radius: 12px; padding: 32px;">
    <tr><td>
        <p style="font-size: 13px; letter-spacing: .12em; text-transform: uppercase; color: #9a7b4f; margin: 0;">Nuzul</p>
        <h1 style="font-size: 22px; margin: 8px 0 16px;">Booking cancelled</h1>
        <p>Hello <?= e($booking->guestName) ?>, your booking <strong><?= e($booking->reference) ?></strong> at <?= e($booking->hotelName) ?>
            for <?= e($booking->stay->checkIn->format('j M')) ?> – <?= e($booking->stay->checkOut->format('j M Y')) ?> has been cancelled.</p>
        <?php if ($booking->paymentStatus === 'refunded'): ?>
            <p>Your payment of <?= e(money($booking->totalAmount, $booking->currency)) ?> has been refunded.</p>
        <?php endif ?>
        <p style="font-size: 13px; color: #5b6472;">We hope to host you another time.</p>
    </td></tr>
</table>
</body>
</html>
