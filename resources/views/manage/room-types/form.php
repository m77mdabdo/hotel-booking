<?php
/** @var ?App\Modules\Hotel\Domain\RoomType $roomType */
$this->layout('layouts/hotel', ['title' => __($roomType ? 'Edit room type' : 'New room type'), 'hotel' => $hotel, 'role' => $role]);
$p = ['hotel' => $hotel->id];
$v = static fn (string $key, mixed $current) => old($key, (string) $current);
$selectedAmenities = array_column($roomType?->amenities ?? [], 'id');
$price = $roomType ? (new App\Core\Support\Money($roomType->basePrice, $hotel->currency))->toDecimal() : '';
?>
<div style="max-width: 880px">
    <div class="page-head"><div><h1><?= e($roomType ? __('Edit :name', ['name' => $roomType->name]) : __('New room type')) ?></h1><p><?= e(__('Price changes apply to new bookings only; existing bookings keep their price.')) ?></p></div></div>
    <form method="post" enctype="multipart/form-data" action="<?= e($roomType ? route('manage.room-types.update', $p + ['roomType' => $roomType->id]) : route('manage.room-types.store', $p)) ?>" class="stack" style="--gap: 20px" novalidate>
        <?= csrf_field() ?><?= $roomType ? method_field('PUT') : '' ?>
        <section class="card"><div class="card-body form-grid form-grid-2">
            <div class="field span-2"><label for="name"><?= e(__('Name')) ?></label><input class="input" id="name" name="name" value="<?= e($v('name', $roomType?->name)) ?>" placeholder="<?= e(__('Deluxe King')) ?>"<?= invalid('name') ?>><?= field_error('name') ?></div>
            <div class="field span-2"><label for="description"><?= e(__('Description')) ?></label><textarea class="textarea" id="description" name="description"<?= invalid('description') ?>><?= e($v('description', $roomType?->description)) ?></textarea><?= field_error('description') ?></div>
            <div class="field"><label for="price"><?= e(__('Nightly price (:currency)', ['currency' => $hotel->currency])) ?></label><input class="input num" id="price" name="price" inputmode="decimal" value="<?= e($v('price', $price)) ?>" placeholder="650.00"<?= invalid('price') ?>><?= field_error('price') ?></div>
            <div class="field"><label for="max_guests"><?= e(__('Max guests')) ?></label><input class="input num" type="number" min="1" max="20" id="max_guests" name="max_guests" value="<?= e($v('max_guests', $roomType?->maxGuests ?? 2)) ?>"<?= invalid('max_guests') ?>><?= field_error('max_guests') ?></div>
            <div class="field"><label for="beds"><?= e(__('Beds')) ?></label><input class="input" id="beds" name="beds" value="<?= e($v('beds', $roomType?->beds)) ?>" placeholder="<?= e(__('1 king bed')) ?>"<?= invalid('beds') ?>><?= field_error('beds') ?></div>
            <div class="field"><label for="size_sqm"><?= e(__('Size (m²)')) ?></label><input class="input num" type="number" id="size_sqm" name="size_sqm" value="<?= e($v('size_sqm', $roomType?->sizeSqm)) ?>"<?= invalid('size_sqm') ?>><?= field_error('size_sqm') ?></div>
            <div class="field"><label for="view"><?= e(__('View')) ?></label><input class="input" id="view" name="view" value="<?= e($v('view', $roomType?->view)) ?>" placeholder="<?= e(__('City')) ?>"<?= invalid('view') ?>><?= field_error('view') ?></div>
            <div class="field"><label for="image"><?= e(__('Photo')) ?></label><input class="input" type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp" style="padding-top: 8px"<?= invalid('image') ?>><?= field_error('image') ?></div>
        </div></section>
        <section class="card">
            <div class="card-head"><h2><?= e(__('Amenities')) ?></h2></div>
            <div class="card-body checks">
                <?php foreach ($amenities as $a): ?>
                    <label class="check"><input type="checkbox" name="amenities[]" value="<?= $a['id'] ?>"<?= in_array($a['id'], $selectedAmenities, true) ? ' checked' : '' ?>> <?= e(__($a['name'])) ?></label>
                <?php endforeach ?>
            </div>
        </section>
        <div class="hstack"><button class="btn btn-primary" type="submit"><?= e(__('Save room type')) ?></button><a class="btn btn-ghost" href="<?= e(route('manage.room-types.index', $p)) ?>"><?= e(__('Cancel')) ?></a></div>
    </form>
</div>
