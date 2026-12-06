<?php $this->layout('layouts/app') ?>
<div class="hero-wrap home-hero js-fullheight" style="background-image: url('<?= e(asset('img/demo/image_2.jpg')) ?>');" data-stellar-background-ratio="0.5">
    <div class="overlay"></div>
    <div class="container">
        <div class="row no-gutters slider-text js-fullheight align-items-center justify-content-start" data-scrollax-parent="true">
            <div class="col-md-8 ftco-animate">
                <h2 class="subheading"><?= e(__('Welcome to Nuzul Stays')) ?></h2>
                <h1 class="mb-4"><?= e(__('Find a room in Saudi Arabia and book it in a minute')) ?></h1>
                <p><a href="<?= e(route('hotels.index')) ?>" class="btn btn-primary"><?= e(__('Browse hotels')) ?></a> <a href="<?= e(route('manage.hotels.create')) ?>" class="btn btn-white"><?= e(__('List your hotel')) ?></a></p>
            </div>
        </div>
    </div>
</div>

<?= $this->insert('partials/search-form') ?>

<div class="container"><?= $this->insert('partials/flash') ?></div>

<?php if ($cities !== []): ?>
<section class="ftco-section pb-0">
    <div class="container">
        <div class="row justify-content-center pb-4">
            <div class="col-md-8 heading-section text-center ftco-animate">
                <h2 class="mb-3"><?= e(__('Popular destinations')) ?></h2>
            </div>
        </div>
        <div class="text-center city-chips ftco-animate">
            <?php foreach ($cities as $c): ?>
                <a class="btn btn-white border px-4 py-2" href="<?= e(route('hotels.index', ['city' => $c['city']])) ?>"><?= e(__($c['city'])) ?> <span class="text-muted num">· <?= (int) $c['hotels'] ?></span></a>
            <?php endforeach ?>
        </div>
    </div>
</section>
<?php endif ?>

<section class="ftco-section ftco-services">
    <div class="container">
        <div class="row justify-content-center pb-5">
            <div class="col-md-8 heading-section text-center ftco-animate">
                <h2 class="mb-3"><?= e(__('Hotels guests are booking')) ?></h2>
                <p><?= e(__('Live prices for tonight\'s best rooms. Free cancellation windows on every stay.')) ?></p>
            </div>
        </div>
        <div class="row">
            <?php if ($featured === []): ?>
                <div class="col-12"><div class="empty-state"><h3><?= e(__('No hotels yet')) ?></h3><p class="mb-0"><?= e(__('Hotels appear here once the platform team approves them.')) ?></p></div></div>
            <?php endif ?>
            <?php foreach ($featured as $hotel): ?><?= $this->insert('partials/hotel-card', ['hotel' => $hotel]) ?><?php endforeach ?>
        </div>
    </div>
</section>

<section class="ftco-section bg-light">
    <div class="container">
        <div class="row no-gutters">
            <div class="col-md-6 wrap-about">
                <div class="img img-2 mb-4" style="background-image: url('<?= e(asset('img/demo/image_4.jpg')) ?>');"></div>
                <h2><?= e(__('Stays that are confirmed the moment you book')) ?></h2>
                <p><?= e(__('Every room night is sold once — no overbooking, no surprises at reception. Pay online or at the hotel, and get your confirmation and reference instantly.')) ?></p>
            </div>
            <div class="col-md-6 wrap-about ftco-animate">
                <div class="heading-section"><div class="pl-md-5"><h2 class="mb-2"><?= e(__('What you get')) ?></h2></div></div>
                <div class="pl-md-5">
                    <p><?= e(__('Built for travellers and for the hotels that host them.')) ?></p>
                    <div class="row">
                        <?php foreach ([
                            ['flaticon-first', 'Instant confirmation', 'Your room is locked the second you book.'],
                            ['flaticon-diet', 'Pay your way', 'Online payment or pay at the hotel.'],
                            ['flaticon-workout', 'Free cancellation', 'Cancel online within the hotel window.'],
                            ['flaticon-diet-1', 'Live updates', 'Notifications for every change to your stay.'],
                        ] as [$icon, $heading, $text]): ?>
                            <div class="services-2 col-lg-6 d-flex w-100">
                                <div class="icon d-flex justify-content-center align-items-center"><span class="<?= $icon ?>"></span></div>
                                <div class="media-body pl-3"><h3 class="heading"><?= e(__($heading)) ?></h3><p><?= e(__($text)) ?></p></div>
                            </div>
                        <?php endforeach ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="ftco-intro" style="background-image: url('<?= e(asset('img/demo/image_5.jpg')) ?>');" data-stellar-background-ratio="0.5">
    <div class="overlay"></div>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-9 text-center">
                <h2><?= e(__('Own or run a hotel?')) ?></h2>
                <p class="mb-4"><?= e(__('List it on Nuzul, manage rooms and prices, run the front desk and connect your own systems with webhooks.')) ?></p>
                <p class="mb-0"><a href="<?= e(route('manage.hotels.create')) ?>" class="btn btn-primary px-4 py-3"><?= e(__('List your hotel')) ?></a> <a href="<?= e(route('hotels.index')) ?>" class="btn btn-white px-4 py-3"><?= e(__('Browse hotels')) ?></a></p>
            </div>
        </div>
    </div>
</section>
