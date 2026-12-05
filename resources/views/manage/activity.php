<?php $this->layout('layouts/hotel', ['title' => 'Activity', 'hotel' => $hotel, 'role' => $role]); ?>
<div class="page-head"><div><h1>Activity</h1><p>Who changed what — bookings, prices, rooms and team. Latest 100 entries.</p></div></div>
<?php if ($entries === []): ?>
    <div class="empty"><h2>No activity yet</h2></div>
<?php else: ?>
<div class="card"><div class="card-body">
    <ul class="activity">
        <?php foreach ($entries as $entry):
            $label = ucfirst(str_replace(['.', '_'], [' ', ' '], $entry['action']));
            $meta = $entry['meta'];
            $detail = isset($meta['price_from'], $meta['price_to'])
                ? 'price ' . money((int) $meta['price_from'], $hotel->currency) . ' → ' . money((int) $meta['price_to'], $hotel->currency)
                : (isset($meta['from']) ? 'from ' . str_replace('_', ' ', (string) $meta['from']) : (isset($meta['rooms']) ? implode(', ', (array) $meta['rooms']) : (isset($meta['status']) ? (string) $meta['status'] : ''))); ?>
            <li>
                <time datetime="<?= e($entry['created_at']) ?>"><?= e(date('j M, H:i', strtotime($entry['created_at']))) ?></time>
                <div><strong style="font-weight: 500"><?= e($label) ?></strong> <span class="muted">#<?= $entry['subject_id'] ?></span><?= $detail !== '' ? ' · <span class="secondary">' . e($detail) . '</span>' : '' ?><br><span class="muted" style="font-size: 13px"><?= e($entry['actor'] ?? 'System') ?></span></div>
            </li>
        <?php endforeach ?>
    </ul>
</div></div>
<?php endif ?>
