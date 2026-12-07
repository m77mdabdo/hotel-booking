<?php
use App\Modules\Booking\Domain\BookingStatus;
$this->layout('layouts/hotel', ['title' => __('Bookings'), 'hotel' => $hotel, 'role' => $role]);
$p = ['hotel' => $hotel->id];
$base = array_filter(['date' => $filters['date'], 'q' => $filters['q']]);
?>
<div class="page-head"><div><h1><?= e(__('Bookings')) ?></h1><p><?= e(__('Newest first.')) ?></p></div></div>
<nav class="tabs" aria-label="<?= e(__('Filter by status')) ?>">
    <a href="<?= e(route('manage.bookings.index', $p + $base)) ?>"<?= $filters['status'] === null ? ' aria-current="page"' : '' ?>><?= e(__('All')) ?></a>
    <?php foreach ([BookingStatus::Confirmed, BookingStatus::Pending, BookingStatus::CheckedIn, BookingStatus::CheckedOut, BookingStatus::Cancelled] as $s): ?>
        <a href="<?= e(route('manage.bookings.index', $p + $base + ['status' => $s->value])) ?>"<?= $filters['status'] === $s->value ? ' aria-current="page"' : '' ?>><?= e(__($s->label())) ?></a>
    <?php endforeach ?>
</nav>
<form class="filters" method="get" action="<?= e(route('manage.bookings.index', $p)) ?>">
    <?php if ($filters['status']): ?><input type="hidden" name="status" value="<?= e($filters['status']) ?>"><?php endif ?>
    <div class="field"><label for="q" class="sr-only"><?= e(__('Search')) ?></label><input class="input" id="q" name="q" value="<?= e((string) $filters['q']) ?>" placeholder="<?= e(__('Reference, guest, email')) ?>"></div>
    <div class="field"><label for="date" class="sr-only"><?= e(__('In house on')) ?></label><input class="input" type="date" id="date" name="date" value="<?= e((string) $filters['date']) ?>" title="<?= e(__('In house on date')) ?>"></div>
    <button class="btn btn-secondary btn-sm" type="submit" style="height: 36px"><?= icon('search', 14) ?> <?= e(__('Filter')) ?></button>
    <?php if ($base !== [] || $filters['status']): ?><a class="btn btn-ghost btn-sm" style="height: 36px" href="<?= e(route('manage.bookings.index', $p)) ?>"><?= e(__('Clear')) ?></a><?php endif ?>
</form>

<?php if ($bookings === []): ?>
    <div class="empty"><h2><?= e(__('No bookings found')) ?></h2><p><?= e(__('Try another filter.')) ?></p></div>
<?php else: ?>
<div class="card table-wrap">
    <table class="table">
        <thead><tr><th><?= e(__('Reference')) ?></th><th><?= e(__('Guest')) ?></th><th><?= e(__('Stay')) ?></th><th><?= e(__('Room')) ?></th><th><?= e(__('Total')) ?></th><th><?= e(__('Status')) ?></th></tr></thead>
        <tbody>
        <?php foreach ($bookings as $b): ?>
            <tr>
                <td><a class="row-link num" href="<?= e(route('manage.bookings.show', $p + ['booking' => $b->id])) ?>"><?= e($b->reference) ?></a></td>
                <td><?= e($b->guestName) ?><br><span class="muted" style="font-size: 13px"><?= e(__n(':count guest|:count guests', $b->guests)) ?></span></td>
                <td class="num"><?= e(fdate($b->stay->checkIn, 'j M')) ?> – <?= e(fdate($b->stay->checkOut, 'j M')) ?><br><span class="muted" style="font-size: 13px"><?= e(__n(':count night|:count nights', $b->stay->nights())) ?></span></td>
                <td><?= e($b->roomTypeName) ?><br><span class="muted num" style="font-size: 13px"><?= e(__('Room :number', ['number' => $b->roomNumber])) ?></span></td>
                <td class="num"><?= e(money($b->totalAmount, $b->currency)) ?><br><span class="muted" style="font-size: 13px"><?= e(__($b->paymentStatus === 'paid' ? 'Paid' : ($b->paymentMethod->value === 'pay_at_hotel' ? 'At hotel' : ucfirst($b->paymentStatus)))) ?></span></td>
                <td><?= $this->insert('partials/status-badge', ['status' => $b->status]) ?></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
</div>
<?php if ($next !== null): ?><div class="pager"><a class="btn btn-secondary" href="<?= e(route('manage.bookings.index', $p + $base + array_filter(['status' => $filters['status'], 'before' => $next]))) ?>"><?= e(__('Older bookings')) ?></a></div><?php endif ?>
<?php endif ?>
