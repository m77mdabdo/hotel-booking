<?php
/** @var App\Modules\Hotel\Domain\Hotel $hotel */
/** @var list<App\Modules\Hotel\Domain\RoomType> $roomTypes */
$photosForSchema = array_map(static fn ($p) => image_url($p, '', 1600), array_slice($hotel->photos(), 0, 6));
$prices = array_map(static fn ($t) => $t->basePrice, $roomTypes);
$schema = array_filter([
    '@context' => 'https://schema.org',
    '@type' => 'Hotel',
    'name' => $hotel->displayName(),
    'description' => $hotel->displayDescription(),
    'url' => absolute_url('/hotels/' . $hotel->slug),
    'image' => array_values(array_filter($photosForSchema, static fn ($u) => str_starts_with($u, 'http'))),
    'telephone' => $hotel->phone,
    'starRating' => ['@type' => 'Rating', 'ratingValue' => $hotel->starRating],
    'checkinTime' => $hotel->checkInTime,
    'checkoutTime' => $hotel->checkOutTime,
    'priceRange' => $prices !== [] ? money(min($prices), $hotel->currency) . ' – ' . money(max($prices), $hotel->currency) : null,
    'address' => ['@type' => 'PostalAddress', 'streetAddress' => $hotel->address, 'addressLocality' => $hotel->city, 'addressCountry' => 'SA'],
    'geo' => $hotel->latitude !== null ? ['@type' => 'GeoCoordinates', 'latitude' => $hotel->latitude, 'longitude' => $hotel->longitude] : null,
], static fn ($v) => $v !== null && $v !== []);
$this->layout('layouts/app', ['title' => $hotel->displayName(), 'description' => mb_strimwidth($hotel->displayDescription(), 0, 155, '…'), 'ogImage' => $hotel->photos()[0] ?? null, 'schema' => $schema]);
$today = date('Y-m-d');
$pricing = App\Modules\Hotel\Application\ExtrasService::PRICING;
$photos = $hotel->photos();
$highlights = $hotel->displayHighlights();
$place = ($hotel->district ? __($hotel->district) . (locale() === 'ar' ? '، ' : ', ') : '') . __($hotel->city);
$minPrice = $roomTypes !== [] ? min(array_map(static fn ($t) => $t->basePrice, $roomTypes)) : null;
$icons = ['star' => 'star-o', 'pool' => 'tint', 'spa' => 'leaf', 'dining' => 'cutlery', 'breakfast' => 'coffee', 'view' => 'eye', 'location' => 'map-marker',
    'family' => 'users', 'business' => 'briefcase', 'parking' => 'car', 'wifi' => 'wifi', 'transfer' => 'plane', 'beach' => 'sun-o', 'desert' => 'fire',
    'mountain' => 'tree', 'heritage' => 'university', 'prayer' => 'moon-o', 'quiet' => 'bed', 'value' => 'tag', 'concierge' => 'bell-o'];
$best = [];
if ($reviewSummary['count'] > 0) {
    foreach ($aspects as $key => $label) {
        if (($reviewSummary['aspects'][$key] ?? 0) >= 4.5) { $best[] = __($label); }
    }
}
?>
<section class="nz-hotel-top">
    <div class="container">
        <nav class="nz-crumbs" aria-label="<?= e(__('Breadcrumb')) ?>">
            <a href="<?= e(route('home')) ?>"><?= e(__('Home')) ?></a>
            <?php if ($destination): ?><a href="<?= e(route('destinations.show', ['slug' => $destination['slug']])) ?>"><?= e($destination['label']) ?></a><?php else: ?><a href="<?= e(route('hotels.index', ['city' => $hotel->city])) ?>"><?= e(__($hotel->city)) ?></a><?php endif ?>
            <span aria-current="page"><?= e($hotel->displayName()) ?></span>
        </nav>
        <div class="nz-hotel-title">
            <div>
                <?= $this->insert('partials/stars', ['count' => $hotel->starRating, 'label' => true]) ?>
                <h1><?= e($hotel->displayName()) ?></h1>
                <p class="nz-muted mb-0"><span class="fa fa-map-marker" aria-hidden="true"></span> <?= e($place) ?><?php if ($hotel->latitude !== null): ?> · <a href="#location"><?= e(__('Show on map')) ?></a><?php endif ?></p>
            </div>
            <div class="nz-hotel-title-side">
                <?php if ($reviewSummary['count'] > 0): ?>
                    <a class="nz-scorechip" href="#reviews"><b class="num"><?= e(number_format((float) $reviewSummary['rating'], 1)) ?></b><span><?= e(__(App\Modules\Review\Application\ReviewService::verdict((float) $reviewSummary['rating']))) ?><small><?= e(__n(':count review|:count reviews', $reviewSummary['count'])) ?></small></span></a>
                <?php endif ?>
                <?php if ($minPrice !== null): ?><p class="nz-fromprice mb-0"><small><?= e(__('From')) ?></small> <strong class="num"><?= e(money($minPrice, $hotel->currency)) ?></strong> <small><?= e(__('/ night')) ?></small></p><?php endif ?>
            </div>
        </div>
    </div>
    <div class="container">
        <div class="nz-mosaic nz-mosaic-<?= min(5, count($photos)) ?>" data-gallery>
            <?php foreach (array_slice($photos, 0, 5) as $i => $photo): ?>
                <button type="button" class="nz-mosaic-tile" data-gallery-open="<?= $i ?>" style="--i: <?= $i ?>" aria-label="<?= e(__('Open photo :n of :total', ['n' => $i + 1, 'total' => count($photos)])) ?>">
                    <img src="<?= e(image_url($photo, 'assets/img/demo/image_2.jpg', $i === 0 ? 1600 : 900)) ?>" srcset="<?= e(image_srcset($photo, $i === 0 ? [960, 1440, 2048, 2560] : [640, 960, 1440])) ?>" sizes="<?= $i === 0 ? '(min-width: 992px) 58vw, 100vw' : '(min-width: 992px) 21vw, 50vw' ?>" alt="" <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?> decoding="async">
                </button>
            <?php endforeach ?>
            <?php if (count($photos) > 1): ?>
                <button type="button" class="nz-mosaic-all" data-gallery-open="0"><span class="fa fa-th" aria-hidden="true"></span> <?= e(__n('See :count photo|See all :count photos', count($photos))) ?></button>
            <?php endif ?>
        </div>
        <script type="application/json" data-gallery-items><?= json_encode(array_map(static fn ($p) => ['src' => image_url($p, 'assets/img/demo/image_2.jpg', 2400), 'srcset' => image_srcset($p, [960, 1440, 2048, 2560, 3200])], $photos), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
    </div>
</section>

<nav class="nz-subnav" aria-label="<?= e(__('On this page')) ?>">
    <div class="container">
        <a href="#overview"><?= e(__('Overview')) ?></a>
        <a href="#rooms"><?= e(__('Rooms')) ?></a>
        <?php if ($hotel->latitude !== null || $destination): ?><a href="#location"><?= e(__('Location')) ?></a><?php endif ?>
        <a href="#reviews"><?= e(__('Reviews')) ?></a>
        <a href="#book" class="nz-subnav-cta"><?= e(__('Check availability')) ?></a>
    </div>
</nav>

<section class="nz-section pt-5" id="overview">
    <div class="container">
        <?= $this->insert('partials/flash') ?>
        <?php if ($preview): ?>
            <div class="alert alert-warning"><span class="fa fa-eye mr-2"></span><?= e(__('Preview — this hotel is :status and not visible to guests yet.', ['status' => __($hotel->status->label())])) ?></div>
        <?php endif ?>
        <div class="row">
            <div class="col-lg-8">
                <h2 class="nz-h2"><?= e(__('About the hotel')) ?></h2>
                <p class="nz-lead"><?= nl2br(e($hotel->displayDescription())) ?></p>

                <?php if ($highlights !== []): ?>
                    <h2 class="nz-h3"><?= e(__('What stands out')) ?></h2>
                    <ul class="nz-highlights">
                        <?php foreach ($highlights as $h): ?>
                            <li><span class="nz-highlight-icon fa fa-<?= e($icons[$h['icon']] ?? 'star-o') ?>" aria-hidden="true"></span><div><strong><?= e($h['title']) ?></strong><p><?= e($h['text']) ?></p></div></li>
                        <?php endforeach ?>
                    </ul>
                <?php endif ?>

                <?php if ($standout !== null || $best !== []): ?>
                    <figure class="nz-standout">
                        <?php if ($best !== []): ?><figcaption class="nz-standout-tags"><?= e(__('Guests rate it highest for')) ?> <?php foreach ($best as $b): ?><span><?= e($b) ?></span><?php endforeach ?></figcaption><?php endif ?>
                        <?php if ($standout !== null): ?>
                            <blockquote><p dir="auto"><?= e($standout['body']) ?></p><footer><?= e($standout['guest_name']) ?> · <?= e(fdate((string) $standout['check_in'], 'M Y')) ?></footer></blockquote>
                        <?php endif ?>
                    </figure>
                <?php endif ?>

                <h2 class="nz-h3"><?= e(__('Good to know')) ?></h2>
                <dl class="nz-policies">
                    <div><dt><?= e(__('Check-in')) ?></dt><dd class="num"><?= e(__('from :time', ['time' => $hotel->checkInTime])) ?></dd></div>
                    <div><dt><?= e(__('Check-out')) ?></dt><dd class="num"><?= e(__('until :time', ['time' => $hotel->checkOutTime])) ?></dd></div>
                    <div><dt><?= e(__('Cancellation')) ?></dt><dd><?= e(__n('free until :count hour before arrival|free until :count hours before arrival', $hotel->freeCancellationHours)) ?></dd></div>
                    <div><dt><?= e(__('Payment')) ?></dt><dd><?= e(__('online or at the hotel')) ?></dd></div>
                    <?php if ($hotel->phone): ?><div><dt><?= e(__('Phone')) ?></dt><dd><a href="tel:<?= e(str_replace(' ', '', $hotel->phone)) ?>" dir="ltr"><?= e($hotel->phone) ?></a></dd></div><?php endif ?>
                    <div><dt><?= e(__('Address')) ?></dt><dd><?= e($hotel->address) ?></dd></div>
                </dl>

                <?php if ($extras !== []): ?>
                    <h2 class="nz-h3"><?= e(__('Add to your stay')) ?></h2>
                    <ul class="nz-extras-list">
                        <?php foreach ($extras as $x): ?>
                            <li><span><?= e(__($x['name'])) ?></span><span class="num"><?= e(money($x['price'], $hotel->currency)) ?> <small class="nz-muted"><?= e(mb_strtolower(__($pricing[$x['pricing']]))) ?></small></span></li>
                        <?php endforeach ?>
                    </ul>
                    <p class="nz-muted small"><?= e(__('Choose them at checkout; they appear on your invoice.')) ?></p>
                <?php endif ?>
            </div>
            <aside class="col-lg-4">
                <form method="get" action="<?= e(route('hotels.show', ['slug' => $hotel->slug])) ?>#rooms" class="nz-bookbox" id="book">
                    <h2 class="nz-h3 mt-0 mb-1"><?= e(__('Check availability')) ?></h2>
                    <?php if ($minPrice !== null): ?><p class="nz-muted small mb-3"><?= e(__('Rooms from :price per night, VAT included.', ['price' => money($minPrice, $hotel->currency)])) ?></p><?php endif ?>
                    <div class="form-group"><label class="small mb-1" for="h-in"><?= e(__('Check-in')) ?></label><input type="date" id="h-in" name="check_in" class="form-control" min="<?= e($today) ?>" value="<?= e($stay?->checkInString() ?? '') ?>" data-check-in required></div>
                    <div class="form-group"><label class="small mb-1" for="h-out"><?= e(__('Check-out')) ?></label><input type="date" id="h-out" name="check_out" class="form-control" min="<?= e($today) ?>" value="<?= e($stay?->checkOutString() ?? '') ?>" data-check-out required></div>
                    <div class="form-group"><label class="small mb-1" for="h-guests"><?= e(__('Guests')) ?></label><select name="guests" id="h-guests" class="form-control"><?php for ($g = 1; $g <= 8; $g++): ?><option value="<?= $g ?>"<?= selected($g, $guests) ?>><?= e(__n(':count guest|:count guests', $g)) ?></option><?php endfor ?></select></div>
                    <button type="submit" class="btn btn-primary py-3 px-4"><?= e(__('Check availability')) ?></button>
                    <ul class="nz-bookbox-notes">
                        <li><span class="fa fa-check" aria-hidden="true"></span> <?= e(__n('Free cancellation up to :count hour before arrival|Free cancellation up to :count hours before arrival', $hotel->freeCancellationHours)) ?></li>
                        <li><span class="fa fa-check" aria-hidden="true"></span> <?= e(__('Tax invoice for every stay')) ?></li>
                        <li><span class="fa fa-check" aria-hidden="true"></span> <?= e(__('Earn Nuzul points on this stay')) ?></li>
                    </ul>
                </form>
                <?php if ($reviewSummary['count'] > 0): ?>
                    <div class="nz-scorecard mt-4">
                        <div class="nz-scorecard-main"><strong class="num"><?= e(number_format((float) $reviewSummary['rating'], 1)) ?></strong><span><?= e(__n('from :count verified review|from :count verified reviews', $reviewSummary['count'])) ?></span></div>
                        <?php foreach ($aspects as $key => $label): ?>
                            <?php $v = $reviewSummary['aspects'][$key]; ?>
                            <div class="nz-bar"><span><?= e(__($label)) ?></span><span class="nz-bar-track"><i style="width: <?= (int) round(($v ?? 0) / 5 * 100) ?>%"></i></span><b class="num"><?= e(number_format((float) $v, 1)) ?></b></div>
                        <?php endforeach ?>
                    </div>
                <?php endif ?>
            </aside>
        </div>
    </div>
</section>

<section class="ftco-section bg-light" id="rooms">
    <div class="container-fluid px-md-0">
        <div class="row no-gutters justify-content-center pb-5 mb-3">
            <div class="col-md-7 heading-section text-center ftco-animate">
                <h2><?= e(__('Choose your room')) ?></h2>
                <p class="mb-0"><?= e($stay ? fdate($stay->checkIn, 'j M') . ' – ' . fdate($stay->checkOut, 'j M Y') . ' · ' . __n(':count night|:count nights', $stay->nights()) : __('Pick your dates to see live availability')) ?></p>
            </div>
        </div>
        <?php if ($roomTypes === []): ?>
            <div class="container"><div class="empty-state"><h3><?= e(__('No rooms published yet')) ?></h3></div></div>
        <?php endif ?>
        <div class="row no-gutters">
            <?php foreach ($roomTypes as $i => $type):
                $freeCount = $free === null ? null : ($free[$type->id] ?? 0);
                $fits = $type->maxGuests >= $guests;
                $arrow = $i % 4 < 2 ? 'left-arrow' : 'right-arrow'; ?>
                <div class="col-lg-6">
                    <div class="room-wrap d-md-flex<?= $i % 4 >= 2 ? ' flex-md-row-reverse' : '' ?>">
                        <div class="img nz-room-img"><img src="<?= e(image_url($type->image, 'assets/img/demo/room-1.jpg', 1200)) ?>" srcset="<?= e(image_srcset($type->image, [640, 960, 1440, 1920])) ?>" sizes="(min-width: 992px) 25vw, 100vw" alt="<?= e($type->displayName()) ?>" loading="lazy" decoding="async"></div>
                        <div class="half <?= $arrow ?> d-flex align-items-center">
                            <div class="text p-4 p-xl-5 text-center">
                                <?php if ($stay): ?>
                                    <p class="mb-0"><span class="price mr-1 num"><?= e(money($type->basePrice * $stay->nights(), $hotel->currency)) ?></span> <span class="per"><?= e(__n('for :count night|for :count nights', $stay->nights())) ?></span></p>
                                <?php else: ?>
                                    <p class="mb-0"><span class="price mr-1 num"><?= e(money($type->basePrice, $hotel->currency)) ?></span> <span class="per"><?= e(__('per night')) ?></span></p>
                                <?php endif ?>
                                <h3 class="mb-3"><?= e($type->displayName()) ?></h3>
                                <ul class="list-accomodation">
                                    <li><span><?= e(__('Max:')) ?></span> <?= e(__n(':count person|:count persons', $type->maxGuests)) ?></li>
                                    <?php if ($type->sizeSqm): ?><li><span><?= e(__('Size:')) ?></span> <?= e(__(':size m²', ['size' => $type->sizeSqm])) ?></li><?php endif ?>
                                    <?php if ($type->view): ?><li><span><?= e(__('View:')) ?></span> <?= e(__($type->view)) ?></li><?php endif ?>
                                    <li><span><?= e(__('Bed:')) ?></span> <?= e(__($type->beds)) ?></li>
                                </ul>
                                <?php if ($type->amenities !== []): ?>
                                    <p class="amenities mb-3"><?php foreach (array_slice($type->amenities, 0, 5) as $a): ?><span><?= e(__($a['name'])) ?></span><?php endforeach ?></p>
                                <?php endif ?>
                                <?php if (!$stay): ?>
                                    <p class="pt-1 mb-0"><a href="#book" class="btn-custom px-3 py-2"><?= e(__('Select dates')) ?> <span class="fa fa-long-arrow-right flip-rtl"></span></a></p>
                                <?php elseif (!$fits): ?>
                                    <p class="availability none mb-0"><?= e(__n('Fits up to :count guest|Fits up to :count guests', $type->maxGuests)) ?></p>
                                <?php elseif ($freeCount === 0): ?>
                                    <p class="availability none mb-0"><?= e(__('Sold out for these dates')) ?></p>
                                <?php else: ?>
                                    <p class="availability<?= $freeCount <= 2 ? ' low' : '' ?>"><?= e($freeCount <= 2 ? __n('Only :count left|Only :count left', $freeCount) : __n(':count room available|:count rooms available', $freeCount)) ?></p>
                                    <?php if ($hotel->isPublic()): ?>
                                        <p class="pt-1 mb-0"><a href="<?= e(route('bookings.checkout', ['roomType' => $type->id, 'check_in' => $stay->checkInString(), 'check_out' => $stay->checkOutString(), 'guests' => $guests])) ?>" class="btn btn-primary px-4 py-2"><?= e(__('Reserve')) ?></a></p>
                                    <?php endif ?>
                                <?php endif ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach ?>
        </div>
    </div>
</section>

<?php if ($hotel->latitude !== null || $destination): ?>
<section class="nz-section nz-sand" id="location">
    <div class="container">
        <header class="nz-head">
            <h2><?= e(__('Location')) ?></h2>
            <?php if ($destination): ?><a href="<?= e(route('destinations.show', ['slug' => $destination['slug']])) ?>"><?= e(__('More about :city', ['city' => $destination['label']])) ?></a><?php endif ?>
        </header>
        <div class="row">
            <div class="col-lg-7 mb-4 mb-lg-0">
                <?php if ($hotel->latitude !== null): ?>
                    <div class="nz-citymap nz-citymap-lg" data-city-map data-center="<?= e((string) json_encode([$hotel->latitude, $hotel->longitude])) ?>"
                         data-hotels="<?= e((string) json_encode([['name' => $hotel->displayName(), 'stars' => $hotel->starRating, 'rating' => $hotel->rating, 'lat' => $hotel->latitude, 'lng' => $hotel->longitude, 'price' => null, 'image' => null, 'url' => '#rooms']], JSON_UNESCAPED_UNICODE)) ?>"
                         role="img" aria-label="<?= e(__('Map showing :hotel', ['hotel' => $hotel->displayName()])) ?>"></div>
                <?php endif ?>
            </div>
            <div class="col-lg-5">
                <p class="nz-muted"><span class="fa fa-map-marker" aria-hidden="true"></span> <?= e($place) ?></p>
                <?php if ($destination): ?>
                    <p><?= e($destination['tagline']) ?></p>
                    <?php if ($destination['highlights'] !== []): ?>
                        <h3 class="nz-h3"><?= e(__('Worth planning around')) ?></h3>
                        <ul class="nz-nearby">
                            <?php foreach ($destination['highlights'] as $place2): ?><li><span class="fa fa-compass" aria-hidden="true"></span> <?= e(__((string) $place2)) ?></li><?php endforeach ?>
                        </ul>
                    <?php endif ?>
                <?php endif ?>
            </div>
        </div>
    </div>
</section>
<?php endif ?>


<section class="nz-section" id="reviews">
    <div class="container">
        <header class="nz-head">
            <h2><?= e(__('Guest reviews')) ?></h2>
            <p><?= e(__('Written by guests after a completed stay. The hotel can reply publicly.')) ?></p>
        </header>
        <?php if ($reviews === []): ?>
            <div class="empty-state"><h3><?= e(__('No reviews yet')) ?></h3><p class="mb-0"><?= e(__('Guests can review this hotel after their stay.')) ?></p></div>
        <?php else: ?>
            <div class="nz-reviews">
                <?php foreach ($reviews as $r): ?>
                    <article class="nz-review">
                        <header>
                            <span class="nz-rating"><b class="num"><?= (int) $r['rating'] ?>.0</b></span>
                            <div><strong dir="auto"><?= e($r['title']) ?></strong><span class="nz-muted small"><?= e($r['guest_name']) ?> · <?= e(fdate((string) $r['check_in'], 'M Y')) ?> · <?= e(locale() === 'ar' && !empty($r['room_type_name_ar']) ? $r['room_type_name_ar'] : $r['room_type_name']) ?></span></div>
                        </header>
                        <p dir="auto"><?= e($r['body']) ?></p>
                        <?php if ($r['reply']): ?>
                            <div class="nz-reply"><strong><?= e(__('Reply from the hotel')) ?></strong><p class="mb-0"><?= e($r['reply']) ?></p></div>
                        <?php endif ?>
                    </article>
                <?php endforeach ?>
            </div>
        <?php endif ?>
    </div>
</section>

<?php if ($recommended['nearby'] !== [] || $recommended['elsewhere'] !== []): ?>
<section class="nz-section nz-recs">
    <div class="container">
        <?php if ($recommended['nearby'] !== []): ?>
            <header class="nz-head">
                <h2><?= e(__('More hotels in :city', ['city' => __($hotel->city)])) ?></h2>
                <a href="<?= e(route('hotels.index', ['city' => $hotel->city])) ?>"><?= e(__('See all')) ?></a>
                <p><?= e(__('Close in class to this one, best rated first.')) ?></p>
            </header>
            <div class="row"><?php foreach ($recommended['nearby'] as $h): ?><?= $this->insert('partials/hotel-card', ['hotel' => $h]) ?><?php endforeach ?></div>
        <?php endif ?>
        <?php if ($recommended['elsewhere'] !== []): ?>
            <header class="nz-head mt-4">
                <h2><?= e(__('You might also like')) ?></h2>
                <p><?= e(__('Hotels of the same class in other destinations.')) ?></p>
            </header>
            <div class="row"><?php foreach ($recommended['elsewhere'] as $h): ?><?= $this->insert('partials/hotel-card', ['hotel' => $h]) ?><?php endforeach ?></div>
        <?php endif ?>
    </div>
</section>
<?php endif ?>

<div class="nz-lightbox" data-lightbox hidden role="dialog" aria-modal="true" aria-label="<?= e(__('Photos of :hotel', ['hotel' => $hotel->displayName()])) ?>">
    <button type="button" class="nz-lightbox-close" data-lightbox-close aria-label="<?= e(__('Close')) ?>"><span class="fa fa-times" aria-hidden="true"></span></button>
    <button type="button" class="nz-lightbox-nav nz-lightbox-prev" data-lightbox-prev aria-label="<?= e(__('Previous photo')) ?>"><span class="fa fa-chevron-left flip-rtl" aria-hidden="true"></span></button>
    <figure class="nz-lightbox-stage"><img alt="" data-lightbox-img><figcaption class="num" dir="ltr" data-lightbox-count></figcaption></figure>
    <button type="button" class="nz-lightbox-nav nz-lightbox-next" data-lightbox-next aria-label="<?= e(__('Next photo')) ?>"><span class="fa fa-chevron-right flip-rtl" aria-hidden="true"></span></button>
    <div class="nz-lightbox-strip" data-lightbox-strip></div>
</div>
<?php $this->start('head') ?><link rel="stylesheet" href="<?= e(asset('vendor/leaflet/leaflet.css')) ?>"><?php $this->stop() ?>
<?php $this->start('scripts') ?><script src="<?= e(asset('vendor/leaflet/leaflet.js')) ?>"></script><script src="<?= e(asset('js/map.js')) ?>"></script><script src="<?= e(asset('js/gallery.js')) ?>"></script><?php $this->stop() ?>
