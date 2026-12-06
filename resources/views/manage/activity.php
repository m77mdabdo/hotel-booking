<?php $this->layout('layouts/hotel', ['title' => __('Activity'), 'hotel' => $hotel, 'role' => $role]); ?>
<div class="page-head"><div><h1><?= e(__('Activity')) ?></h1><p><?= e(__('Who changed what — bookings, prices, rooms and team. Latest 100 entries.')) ?></p></div></div>
<?php if ($entries === []): ?>
    <div class="empty"><h2><?= e(__('No activity yet')) ?></h2></div>
<?php else: ?>
<div class="card"><div class="card-body">
    <ul class="activity">
        <?php foreach ($entries as $entry):
            $label = __(ucfirst(str_replace(['.', '_'], [' ', ' '], $entry['action'])));
            $meta = $entry['meta'];
            $detail = isset($meta['price_from'], $meta['price_to'])
                ? __('price :from → :to', ['from' => money((int) $meta['price_from'], $hotel->currency), 'to' => money((int) $meta['price_to'], $hotel->currency)])
                : (isset($meta['from']) ? __('from :status', ['status' => __(ucfirst(str_replace('_', ' ', (string) $meta['from'])))]) : (isset($meta['rooms']) ? implode(', ', (array) $meta['rooms']) : (isset($meta['status']) ? __(ucfirst((string) $meta['status'])) : ''))); ?>
            <li>
                <time datetime="<?= e($entry['created_at']) ?>"><?= e(fdate($entry['created_at'], 'j M, H:i')) ?></time>
                <div><strong style="font-weight: 500"><?= e($label) ?></strong> <span class="muted">#<?= $entry['subject_id'] ?></span><?= $detail !== '' ? ' · <span class="secondary">' . e($detail) . '</span>' : '' ?><br><span class="muted" style="font-size: 13px"><?= e($entry['actor'] ?? __('System')) ?></span></div>
            </li>
        <?php endforeach ?>
    </ul>
</div></div>
<?php endif ?>
