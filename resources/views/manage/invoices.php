<?php $this->layout('layouts/hotel', ['title' => __('Invoices'), 'hotel' => $hotel, 'role' => $role]); ?>
<div class="page-head"><div><h1><?= e(__('Invoices')) ?></h1><p><?= e(__('Tax invoices are issued when an online payment is confirmed or a guest checks out. Cancelling an invoiced booking issues a credit note.')) ?></p></div></div>
<?php if (!$hotel->vatNumber): ?>
    <div class="alert alert-info" style="margin-bottom: 20px"><?= icon('alert') ?><span><?= e(__('Add your VAT number in Hotel details so invoices carry it and the ZATCA QR code.')) ?> <a href="<?= e(route('manage.hotels.edit', ['hotel' => $hotel->id])) ?>"><?= e(__('Hotel details')) ?></a></span></div>
<?php endif ?>
<div class="stats" style="margin-bottom: 20px">
    <div class="stat"><span><?= e(__('Invoiced this month')) ?></span><strong class="num" style="font-size: 22px"><?= e(money($month['total'])) ?></strong><small><?= e(__n(':count document|:count documents', $month['count'])) ?></small></div>
    <div class="stat"><span><?= e(__('VAT this month')) ?></span><strong class="num" style="font-size: 22px"><?= e(money($month['vat'])) ?></strong></div>
</div>
<?php if ($invoices === []): ?>
    <div class="empty"><h2><?= e(__('No invoices yet')) ?></h2></div>
<?php else: ?>
<div class="card table-wrap">
    <table class="table">
        <thead><tr><th><?= e(__('Number')) ?></th><th><?= e(__('Type')) ?></th><th><?= e(__('Booking')) ?></th><th><?= e(__('Billed to')) ?></th><th><?= e(__('VAT')) ?></th><th><?= e(__('Total')) ?></th><th><?= e(__('Issued')) ?></th><th></th></tr></thead>
        <tbody>
        <?php foreach ($invoices as $i): ?>
            <tr>
                <td class="num"><?= e($i['number']) ?></td>
                <td><span class="badge <?= $i['type'] === 'invoice' ? 'badge-ok' : 'badge-warn' ?>"><?= e(__($i['type'] === 'invoice' ? 'Invoice' : 'Credit note')) ?></span></td>
                <td class="num"><?= e($i['reference']) ?></td>
                <td><?= e($i['buyer_name']) ?></td>
                <td class="num"><?= e(money((int) $i['vat'], (string) $i['currency'])) ?></td>
                <td class="num"><?= e(money((int) $i['total'], (string) $i['currency'])) ?></td>
                <td class="num muted"><?= e(fdate((string) $i['issued_at'], 'j M Y')) ?></td>
                <td class="actions"><a class="btn btn-secondary btn-sm" href="<?= e(route('manage.invoices.show', ['hotel' => $hotel->id, 'id' => $i['id']])) ?>"><?= e(__('Open')) ?></a></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
</div>
<?php endif ?>
