<?php
/** @var ?App\Modules\Hotel\Domain\Hotel $hotel */
$editing = $hotel !== null;
if ($editing) {
    $this->layout('layouts/hotel', ['title' => __('Hotel details'), 'hotel' => $hotel, 'role' => $role]);
} else {
    $this->layout('layouts/app', ['title' => __('List your hotel')]);
    echo $this->insert('partials/page-hero', ['heading' => __('List your hotel'), 'crumb' => __('Partners'), 'image' => 'assets/img/demo/image_5.jpg']);
}
$v = static fn (string $key, mixed $current) => old($key, (string) $current);
[$highlightsEn, $highlightsAr] = App\Modules\Hotel\Application\HotelContent::highlightsText($hotel?->highlights ?? []);
?>
<div class="<?= $editing ? '' : 'container section-tight' ?>" style="max-width: 880px">
    <div class="page-head">
        <div>
            <h1><?= e(__($editing ? 'Hotel details' : 'List your hotel')) ?></h1>
            <p><?= e(__($editing ? 'Changes are visible to guests right away.' : 'New hotels are reviewed by our team before they go live. You can add rooms meanwhile.')) ?></p>
        </div>
    </div>
    <form method="post" enctype="multipart/form-data" action="<?= e($editing ? route('manage.hotels.update', ['hotel' => $hotel->id]) : route('manage.hotels.store')) ?>" class="stack" style="--gap: 20px" novalidate>
        <?= csrf_field() ?><?= $editing ? method_field('PUT') : '' ?>
        <section class="card">
            <div class="card-head"><h2><?= e(__('Property')) ?></h2></div>
            <div class="card-body form-grid form-grid-2">
                <div class="field span-2"><label for="name"><?= e(__('Hotel name')) ?></label><input class="input" id="name" name="name" value="<?= e($v('name', $hotel?->name)) ?>" required<?= invalid('name') ?>><?= field_error('name') ?></div>
                <div class="field span-2"><label for="name_ar"><?= e(__('Hotel name in Arabic (optional)')) ?></label><input class="input" id="name_ar" name="name_ar" dir="rtl" lang="ar" value="<?= e($v('name_ar', $hotel?->nameAr)) ?>"<?= invalid('name_ar') ?>><?= field_error('name_ar') ?></div>
                <div class="field"><label for="city"><?= e(__('City')) ?></label><input class="input" id="city" name="city" value="<?= e($v('city', $hotel?->city)) ?>" required<?= invalid('city') ?>><?= field_error('city') ?></div>
                <div class="field"><label for="country"><?= e(__('Country')) ?></label><input class="input" id="country" name="country" value="<?= e($v('country', $hotel?->country ?? 'Saudi Arabia')) ?>" required<?= invalid('country') ?>><?= field_error('country') ?></div>
                <div class="field span-2"><label for="address"><?= e(__('Address')) ?></label><input class="input" id="address" name="address" value="<?= e($v('address', $hotel?->address)) ?>" required<?= invalid('address') ?>><?= field_error('address') ?></div>
                <div class="field span-2"><label for="description"><?= e(__('Description')) ?></label><textarea class="textarea" id="description" name="description" rows="5" required<?= invalid('description') ?>><?= e($v('description', $hotel?->description)) ?></textarea><p class="hint"><?= e(__('At least 30 characters. Describe the location, style and what guests get.')) ?></p><?= field_error('description') ?></div>
                <div class="field span-2"><label for="description_ar"><?= e(__('Description in Arabic (optional)')) ?></label><textarea class="textarea" id="description_ar" name="description_ar" dir="rtl" lang="ar" rows="4"<?= invalid('description_ar') ?>><?= e($v('description_ar', $hotel?->descriptionAr)) ?></textarea><p class="hint"><?= e(__('Shown to guests who browse in Arabic.')) ?></p></div>
                <div class="field"><label for="district"><?= e(__('District')) ?></label><input class="input" id="district" name="district" value="<?= e($v('district', $hotel?->district)) ?>"<?= invalid('district') ?>><?= field_error('district') ?></div>
                <div class="field"><label><?= e(__('Map location (latitude, longitude)')) ?></label><div class="hstack"><input class="input num" name="latitude" inputmode="decimal" dir="ltr" placeholder="24.7136" value="<?= e($v('latitude', $hotel?->latitude)) ?>" aria-label="<?= e(__('Latitude')) ?>"<?= invalid('latitude') ?>><input class="input num" name="longitude" inputmode="decimal" dir="ltr" placeholder="46.6753" value="<?= e($v('longitude', $hotel?->longitude)) ?>" aria-label="<?= e(__('Longitude')) ?>"<?= invalid('longitude') ?>></div><?= field_error('latitude') ?><?= field_error('longitude') ?></div>
                <div class="field"><label for="star_rating"><?= e(__('Star rating')) ?></label>
                    <select class="select" id="star_rating" name="star_rating"><?php for ($s = 1; $s <= 7; $s++): ?><option value="<?= $s ?>"<?= selected($s, $v('star_rating', $hotel?->starRating ?? 3)) ?>><?= e(__n(':count star|:count stars', $s)) ?></option><?php endfor ?></select>
                </div>
                <div class="field"><label for="cover_image"><?= e(__('Cover photo')) ?></label><input class="input" type="file" id="cover_image" name="cover_image" accept="image/jpeg,image/png,image/webp" style="padding-top: 8px"<?= invalid('cover_image') ?>><p class="hint"><?= e(__($editing ? 'JPG, PNG or WEBP up to 3 MB. Leave empty to keep the current photo' : 'JPG, PNG or WEBP up to 3 MB')) ?></p><?= field_error('cover_image') ?></div>
            </div>
        </section>
        <section class="card">
            <div class="card-head"><h2><?= e(__('Photos and highlights')) ?></h2></div>
            <div class="card-body form-grid">
                <div class="field span-2"><label for="gallery"><?= e(__('Photo gallery')) ?></label><textarea class="textarea num" id="gallery" name="gallery" dir="ltr" rows="5" placeholder="https://images.example.com/lobby.jpg"<?= invalid('gallery') ?>><?= e($v('gallery', implode("\n", $hotel?->gallery ?? []))) ?></textarea><p class="hint"><?= e(__('One photo link per line, shown after the cover photo. Use wide, sharp photos of at least 2000 pixels: lobby, rooms, bathroom, pool, dining and the view. Up to :max photos.', ['max' => App\Modules\Hotel\Application\HotelContent::MAX_PHOTOS])) ?></p><?= field_error('gallery') ?></div>
                <div class="field span-2"><label for="highlights"><?= e(__('What stands out')) ?></label><textarea class="textarea" id="highlights" name="highlights" rows="5" placeholder="[pool] Shaded pool garden | Heated pool under palm trees, open until midnight."<?= invalid('highlights') ?>><?= e($v('highlights', $highlightsEn)) ?></textarea><p class="hint"><?= e(__('One per line as "Title | short text". Start with an icon in brackets if you like: :icons.', ['icons' => implode(', ', App\Modules\Hotel\Application\HotelContent::ICONS)])) ?></p><?= field_error('highlights') ?></div>
                <div class="field span-2"><label for="highlights_ar"><?= e(__('What stands out, in Arabic (optional)')) ?></label><textarea class="textarea" id="highlights_ar" name="highlights_ar" dir="rtl" lang="ar" rows="5"<?= invalid('highlights_ar') ?>><?= e($v('highlights_ar', $highlightsAr)) ?></textarea><p class="hint"><?= e(__('Same order as the English lines.')) ?></p><?= field_error('highlights_ar') ?></div>
            </div>
        </section>
        <section class="card">
            <div class="card-head"><h2><?= e(__('Policies and contact')) ?></h2></div>
            <div class="card-body form-grid form-grid-2">
                <div class="field"><label for="check_in_time"><?= e(__('Check-in from')) ?></label><input class="input" type="time" id="check_in_time" name="check_in_time" value="<?= e($v('check_in_time', $hotel?->checkInTime ?? '15:00')) ?>"<?= invalid('check_in_time') ?>><?= field_error('check_in_time') ?></div>
                <div class="field"><label for="check_out_time"><?= e(__('Check-out until')) ?></label><input class="input" type="time" id="check_out_time" name="check_out_time" value="<?= e($v('check_out_time', $hotel?->checkOutTime ?? '12:00')) ?>"<?= invalid('check_out_time') ?>><?= field_error('check_out_time') ?></div>
                <div class="field"><label for="free_cancellation_hours"><?= e(__('Free cancellation (hours before check-in)')) ?></label><input class="input num" type="number" min="0" max="720" id="free_cancellation_hours" name="free_cancellation_hours" value="<?= e($v('free_cancellation_hours', $hotel?->freeCancellationHours ?? 24)) ?>"<?= invalid('free_cancellation_hours') ?>><?= field_error('free_cancellation_hours') ?></div>
                <div class="field"><label for="phone"><?= e(__('Reception phone')) ?></label><input class="input" type="tel" id="phone" name="phone" value="<?= e($v('phone', $hotel?->phone)) ?>"<?= invalid('phone') ?>><?= field_error('phone') ?></div>
                <div class="field"><label for="legal_name"><?= e(__('Legal name on invoices')) ?></label><input class="input" id="legal_name" name="legal_name" value="<?= e($v('legal_name', $hotel?->legalName)) ?>"<?= invalid('legal_name') ?>><?= field_error('legal_name') ?></div>
                <div class="field"><label for="vat_number"><?= e(__('VAT number')) ?></label><input class="input num" id="vat_number" name="vat_number" inputmode="numeric" maxlength="15" dir="ltr" placeholder="3xxxxxxxxxxxxx3" value="<?= e($v('vat_number', $hotel?->vatNumber)) ?>"<?= invalid('vat_number') ?>><p class="hint"><?= e(__('15 digits, starts and ends with 3. Needed for the QR code on invoices.')) ?></p><?= field_error('vat_number') ?></div>
                <div class="field span-2"><label for="email"><?= e(__('Reservations email')) ?></label><input class="input" type="email" id="email" name="email" value="<?= e($v('email', $hotel?->email)) ?>"<?= invalid('email') ?>><?= field_error('email') ?></div>
            </div>
        </section>
        <div><button class="btn btn-primary btn-lg" type="submit"><?= e(__($editing ? 'Save changes' : 'Create hotel')) ?></button></div>
    </form>
</div>
