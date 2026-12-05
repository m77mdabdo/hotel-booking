<?php
/** @var App\Modules\Hotel\Domain\Hotel $hotel */
/** @var list<App\Modules\Hotel\Domain\RoomType> $roomTypes */
$this->layout('layouts/app', ['title' => $hotel->name, 'description' => mb_strimwidth($hotel->description, 0, 155, '…')]);
$today = date('Y-m-d');
?>
<div class="container">
    <?php if ($preview): ?>
        <div class="alert alert-info" style="margin-top: 20px"><?= icon('eye') ?><span>Preview — this hotel is <?= e(strtolower($hotel->status->label())) ?> and not visible to guests yet.</span></div>
    <?php endif ?>

    <div class="hotel-hero">
        <div class="hotel-hero-media"><img src="<?= e(image_url($hotel->coverImage)) ?>" alt="<?= e($hotel->name) ?>" width="1000" height="563"></div>
        <div>
            <span class="stars" aria-label="<?= $hotel->starRating ?> stars"><?php for ($i = 0; $i < $hotel->starRating; $i++): ?><?= icon('star', 14) ?><?php endfor ?></span>
            <h1><?= e($hotel->name) ?></h1>
            <p class="secondary row" style="gap: 6px"><?= icon('pin') ?> <?= e($hotel->address) ?></p>
            <p style="margin-top: 16px"><?= nl2br(e($hotel->description)) ?></p>
            <div class="hotel-facts">
                <div class="fact"><span>Check-in</span><strong class="num">From <?= e($hotel->checkInTime) ?></strong></div>
                <div class="fact"><span>Check-out</span><strong class="num">Until <?= e($hotel->checkOutTime) ?></strong></div>
                <div class="fact"><span>Free cancellation</span><strong><?= $hotel->freeCancellationHours ?> h before arrival</strong></div>
                <div class="fact"><span>Payment</span><strong>Online or at hotel</strong></div>
            </div>
        </div>
    </div>

    <section class="section-tight" id="rooms">
        <div class="section-title" style="margin-bottom: 16px"><h2 class="display" style="font-size: 26px">Choose your room</h2></div>

        <form class="search-bar search-compact" method="get" action="<?= e(route('hotels.show', ['slug' => $hotel->slug])) ?>#rooms" style="grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); margin-bottom: 20px">
            <div class="field"><label for="h-in">Check-in</label><input class="input" type="date" id="h-in" name="check_in" min="<?= e($today) ?>" value="<?= e($stay?->checkInString() ?? '') ?>" data-check-in required></div>
            <div class="field"><label for="h-out">Check-out</label><input class="input" type="date" id="h-out" name="check_out" min="<?= e($today) ?>" value="<?= e($stay?->checkOutString() ?? '') ?>" data-check-out required></div>
            <div class="field"><label for="h-guests">Guests</label>
                <select class="select" id="h-guests" name="guests"><?php for ($g = 1; $g <= 8; $g++): ?><option value="<?= $g ?>"<?= selected($g, $guests) ?>><?= $g ?></option><?php endfor ?></select>
            </div>
            <button class="btn btn-dark" type="submit"><?= icon('calendar') ?> Check availability</button>
        </form>

        <?php if ($roomTypes === []): ?>
            <div class="empty"><h3>No rooms published yet</h3><p>This hotel has not added bookable rooms.</p></div>
        <?php endif ?>

        <div class="room-list">
            <?php foreach ($roomTypes as $type):
                $freeCount = $free === null ? null : ($free[$type->id] ?? 0);
                $fits = $type->maxGuests >= $guests; ?>
                <article class="room">
                    <div class="room-media"><img src="<?= e(image_url($type->image)) ?>" alt="" loading="lazy" width="800" height="600"></div>
                    <div class="room-info">
                        <h3><?= e($type->name) ?></h3>
                        <div class="room-specs">
                            <span><?= icon('users') ?> Up to <?= $type->maxGuests ?></span>
                            <span><?= icon('bed') ?> <?= e($type->beds) ?></span>
                            <?php if ($type->sizeSqm): ?><span><?= icon('maximize') ?> <?= $type->sizeSqm ?> m²</span><?php endif ?>
                            <?php if ($type->view): ?><span><?= icon('eye') ?> <?= e($type->view) ?> view</span><?php endif ?>
                        </div>
                        <p class="secondary" style="font-size: 14px"><?= e($type->description) ?></p>
                        <?php if ($type->amenities !== []): ?>
                            <div class="amenities"><?php foreach ($type->amenities as $a): ?><span class="amenity"><?= e($a['name']) ?></span><?php endforeach ?></div>
                        <?php endif ?>
                    </div>
                    <div class="room-buy">
                        <?php if ($stay): ?>
                            <div>
                                <div class="room-price num"><?= e(money($type->basePrice * $stay->nights(), $hotel->currency)) ?></div>
                                <small class="muted"><?= $this->insert('partials/nights', ['count' => $stay->nights()]) ?> <?= $stay->nights() ?> <?= $stay->nights() === 1 ? 'night' : 'nights' ?> · <?= e(money($type->basePrice, $hotel->currency)) ?> / night</small>
                            </div>
                            <?php if (!$fits): ?>
                                <p class="availability none">Fits up to <?= $type->maxGuests ?> guests</p>
                            <?php elseif ($freeCount === 0): ?>
                                <p class="availability none">Sold out for these dates</p>
                            <?php else: ?>
                                <p class="availability<?= $freeCount <= 2 ? ' low' : '' ?>"><?= $freeCount <= 2 ? 'Only ' . $freeCount . ' left' : $freeCount . ' rooms available' ?></p>
                                <?php if ($hotel->isPublic()): ?>
                                    <a class="btn btn-primary btn-block" href="<?= e(route('bookings.checkout', ['roomType' => $type->id, 'check_in' => $stay->checkInString(), 'check_out' => $stay->checkOutString(), 'guests' => $guests])) ?>">Reserve <?= icon('arrow-right', 14) ?></a>
                                <?php endif ?>
                            <?php endif ?>
                        <?php else: ?>
                            <div class="room-price num"><?= e(money($type->basePrice, $hotel->currency)) ?> <small>/ night</small></div>
                            <p class="muted" style="font-size: 13px">Choose dates to see availability</p>
                            <a class="btn btn-secondary btn-block" href="#h-in">Select dates</a>
                        <?php endif ?>
                    </div>
                </article>
            <?php endforeach ?>
        </div>
    </section>
</div>
