<?php
$this->layout('layouts/hotel', ['title' => __('Front desk'), 'hotel' => $hotel, 'role' => $role]);
$p = ['hotel' => $hotel->id];
$section = function (string $title, array $list, string $empty) use ($p, $hotel): void { ?>
    <section class="card">
        <div class="card-head"><h2><?= e(__($title)) ?> <span class="muted num" style="font-weight: 400"><?= count($list) ?></span></h2></div>
        <?php if ($list === []): ?>
            <div class="card-body"><p class="muted"><?= e(__($empty)) ?></p></div>
        <?php else: ?>
            <div class="table-wrap"><table class="table"><tbody>
            <?php foreach ($list as $b): ?>
                <tr>
                    <td><a class="row-link" href="<?= e(route('manage.bookings.show', $p + ['booking' => $b->id])) ?>"><?= e($b->guestName) ?></a><br><span class="muted num" style="font-size: 13px"><?= e($b->reference) ?> · <?= e(__('Room :number', ['number' => $b->roomNumber])) ?> · <?= e(__n(':count night|:count nights', $b->stay->nights())) ?></span></td>
                    <td class="actions"><?= $this->insert('manage/bookings/action-buttons', ['booking' => $b, 'hotel' => $hotel, 'back' => 'front-desk']) ?></td>
                </tr>
            <?php endforeach ?>
            </tbody></table></div>
        <?php endif ?>
    </section>
<?php };
?>
<div class="page-head"><div><h1><?= e(__('Front desk')) ?></h1><p class="num"><?= e(fdate($today, 'l, j F Y')) ?></p></div></div>
<div class="grid grid-2">
    <?php $section('Arrivals', $arrivals, 'No arrivals today.') ?>
    <?php $section('Departures', $departures, 'No departures today.') ?>
</div>
