<?php
/** @var App\Modules\Hotel\Domain\Hotel $hotel */
/** @var list<App\Modules\Hotel\Domain\RoomType> $roomTypes */
$this->layout('layouts/app', ['title' => $hotel->name, 'description' => mb_strimwidth($hotel->description, 0, 155, '…')]);
$today = date('Y-m-d');
?>
<?= $this->insert('partials/page-hero', ['heading' => $hotel->name, 'crumb' => __($hotel->city), 'image' => $hotel->coverImage, 'sub' => str_repeat('★', $hotel->starRating) . '  ·  ' . $hotel->address]) ?>

<section class="ftco-section ftco-book ftco-no-pt ftco-no-pb">
    <div class="container">
        <div class="row justify-content-end">
            <div class="col-lg-4">
                <form method="get" action="<?= e(route('hotels.show', ['slug' => $hotel->slug])) ?>#rooms" class="appointment-form" style="margin-top: -250px;">
                    <h3 class="mb-3"><?= e(__('Check availability')) ?></h3>
                    <div class="row">
                        <div class="col-md-12"><div class="form-group"><label class="text-white-50 small mb-1" for="h-in"><?= e(__('Check-in')) ?></label><input type="date" id="h-in" name="check_in" class="form-control" min="<?= e($today) ?>" value="<?= e($stay?->checkInString() ?? '') ?>" data-check-in required></div></div>
                        <div class="col-md-12"><div class="form-group"><label class="text-white-50 small mb-1" for="h-out"><?= e(__('Check-out')) ?></label><input type="date" id="h-out" name="check_out" class="form-control" min="<?= e($today) ?>" value="<?= e($stay?->checkOutString() ?? '') ?>" data-check-out required></div></div>
                        <div class="col-md-12"><div class="form-group"><div class="form-field"><div class="select-wrap"><div class="icon"><span class="fa fa-chevron-down"></span></div>
                            <select name="guests" class="form-control" aria-label="<?= e(__('Guests')) ?>"><?php for ($g = 1; $g <= 8; $g++): ?><option value="<?= $g ?>"<?= selected($g, $guests) ?>><?= e(__n(':count guest|:count guests', $g)) ?></option><?php endfor ?></select>
                        </div></div></div></div>
                        <div class="col-md-12"><div class="form-group"><input type="submit" value="<?= e(__('Check availability')) ?>" class="btn btn-primary py-3 px-4"></div></div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

<section class="ftco-section pt-4">
    <div class="container">
        <?= $this->insert('partials/flash') ?>
        <?php if ($preview): ?>
            <div class="alert alert-warning"><span class="fa fa-eye mr-2"></span><?= e(__('Preview — this hotel is :status and not visible to guests yet.', ['status' => __($hotel->status->label())])) ?></div>
        <?php endif ?>
        <div class="row">
            <div class="col-lg-8 ftco-animate">
                <h2 class="mb-3" class="font-heading"><?= e(__('About the hotel')) ?></h2>
                <p><?= nl2br(e($hotel->description)) ?></p>
            </div>
            <div class="col-lg-4 ftco-animate">
                <div class="panel-card"><div class="panel-body">
                    <dl class="kv">
                        <dt><?= e(__('Check-in')) ?></dt><dd class="num"><?= e(__('from :time', ['time' => $hotel->checkInTime])) ?></dd>
                        <dt><?= e(__('Check-out')) ?></dt><dd class="num"><?= e(__('until :time', ['time' => $hotel->checkOutTime])) ?></dd>
                        <dt><?= e(__('Cancellation')) ?></dt><dd><?= e(__n('free until :count hour before arrival|free until :count hours before arrival', $hotel->freeCancellationHours)) ?></dd>
                        <dt><?= e(__('Payment')) ?></dt><dd><?= e(__('online or at the hotel')) ?></dd>
                        <?php if ($hotel->phone): ?><dt><?= e(__('Phone')) ?></dt><dd class="num"><bdi dir="ltr"><?= e($hotel->phone) ?></bdi></dd><?php endif ?>
                    </dl>
                </div></div>
            </div>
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
                        <div class="img" style="background-image: url('<?= e(image_url($type->image)) ?>');" role="img" aria-label="<?= e($type->name) ?>"></div>
                        <div class="half <?= $arrow ?> d-flex align-items-center">
                            <div class="text p-4 p-xl-5 text-center">
                                <?php if ($stay): ?>
                                    <p class="mb-0"><span class="price mr-1 num"><?= e(money($type->basePrice * $stay->nights(), $hotel->currency)) ?></span> <span class="per"><?= e(__n('for :count night|for :count nights', $stay->nights())) ?></span></p>
                                <?php else: ?>
                                    <p class="mb-0"><span class="price mr-1 num"><?= e(money($type->basePrice, $hotel->currency)) ?></span> <span class="per"><?= e(__('per night')) ?></span></p>
                                <?php endif ?>
                                <h3 class="mb-3"><?= e($type->name) ?></h3>
                                <ul class="list-accomodation">
                                    <li><span><?= e(__('Max:')) ?></span> <?= e(__n(':count person|:count persons', $type->maxGuests)) ?></li>
                                    <?php if ($type->sizeSqm): ?><li><span><?= e(__('Size:')) ?></span> <?= e(__(':size m²', ['size' => $type->sizeSqm])) ?></li><?php endif ?>
                                    <?php if ($type->view): ?><li><span><?= e(__('View:')) ?></span> <?= e($type->view) ?></li><?php endif ?>
                                    <li><span><?= e(__('Bed:')) ?></span> <?= e($type->beds) ?></li>
                                </ul>
                                <?php if ($type->amenities !== []): ?>
                                    <p class="amenities mb-3"><?php foreach (array_slice($type->amenities, 0, 5) as $a): ?><span><?= e(__($a['name'])) ?></span><?php endforeach ?></p>
                                <?php endif ?>
                                <?php if (!$stay): ?>
                                    <p class="pt-1 mb-0"><a href="#h-in" class="btn-custom px-3 py-2"><?= e(__('Select dates')) ?> <span class="fa fa-long-arrow-right flip-rtl"></span></a></p>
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
