<?php
/** @var array<string, mixed> $invoice */
$isCredit = $invoice['type'] === 'credit_note';
$title = $isCredit ? __('Credit note') : ($invoice['buyer_vat'] ? __('Tax invoice') : __('Simplified tax invoice'));
$money = static fn (int $amount) => money($amount, (string) $invoice['currency']);
?>
<!DOCTYPE html>
<html lang="<?= e(locale()) ?>" dir="<?= e(text_dir()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= e($title . ' ' . $invoice['number']) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/invoice.css')) ?>">
</head>
<body>
<div class="toolbar">
    <?php if ($reference): ?><a href="<?= e(route('bookings.show', ['reference' => $reference])) ?>"><?= e(__('Back to the booking')) ?></a><?php else: ?><a href="<?= e(route('manage.invoices', ['hotel' => $invoice['hotel_id']])) ?>"><?= e(__('Back to invoices')) ?></a><?php endif ?>
    <button type="button" data-print><?= e(__('Print or save as PDF')) ?></button>
</div>
<main class="sheet">
    <header class="sheet-head">
        <div>
            <h1><?= e($title) ?></h1>
            <p class="num"><?= e(__('No. :number', ['number' => $invoice['number']])) ?></p>
            <p class="num"><?= e(__('Issued :date', ['date' => fdate((string) $invoice['issued_at'], 'j M Y, H:i')])) ?></p>
            <?php if ($booking): ?><p class="num"><?= e(__('Booking :ref', ['ref' => $booking->reference])) ?></p><?php endif ?>
        </div>
        <?php if ($invoice['qr']): ?><div class="qr" data-qr="<?= e($invoice['qr']) ?>" role="img" aria-label="<?= e(__('ZATCA QR code')) ?>"></div><?php endif ?>
    </header>
    <section class="parties">
        <div><h2><?= e(__('Seller')) ?></h2><p><strong><?= e($invoice['seller_name']) ?></strong><br><?= e($invoice['seller_address']) ?><?php if ($invoice['seller_vat']): ?><br><?= e(__('VAT number')) ?>: <span class="num" dir="ltr"><?= e($invoice['seller_vat']) ?></span><?php endif ?></p></div>
        <div><h2><?= e(__('Buyer')) ?></h2><p><strong><?= e($invoice['buyer_name']) ?></strong><?php if ($invoice['buyer_vat']): ?><br><?= e(__('VAT number')) ?>: <span class="num" dir="ltr"><?= e($invoice['buyer_vat']) ?></span><?php endif ?></p></div>
    </section>
    <table>
        <thead><tr><th><?= e(__('Description')) ?></th><th class="n"><?= e(__('Qty')) ?></th><th class="n"><?= e(__('Unit price')) ?></th><th class="n"><?= e(__('Amount')) ?></th></tr></thead>
        <tbody>
        <?php foreach ($invoice['lines'] as $line): ?>
            <tr>
                <td><?= e(__((string) $line['description'], (array) $line['params'])) ?></td>
                <td class="n num"><?= (int) $line['quantity'] ?></td>
                <td class="n num"><?= e($money((int) $line['unit'])) ?></td>
                <td class="n num"><?= e($money((int) $line['amount'])) ?></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
    <dl class="totals">
        <div><dt><?= e(__('Total excluding VAT')) ?></dt><dd class="num"><?= e($money((int) $invoice['subtotal'])) ?></dd></div>
        <div><dt><?= e(__('VAT 15%')) ?></dt><dd class="num"><?= e($money((int) $invoice['vat'])) ?></dd></div>
        <div class="grand"><dt><?= e($isCredit ? __('Total credited') : __('Total including VAT')) ?></dt><dd class="num"><?= e($money((int) $invoice['total'])) ?></dd></div>
    </dl>
    <p class="note"><?= e(__('Prices include 15% VAT. Amounts in Saudi riyals.')) ?> <?= $isCredit ? e(__('This credit note cancels the invoice of the same booking.')) : '' ?></p>
</main>
<script src="<?= e(asset('vendor/qrcode-generator/qrcode.js')) ?>"></script>
<script src="<?= e(asset('js/invoice.js')) ?>"></script>
</body>
</html>
