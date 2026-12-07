<?php $this->layout('layouts/app', ['title' => __('About Nuzul'), 'description' => __('Nuzul is a hotel booking platform for Saudi Arabia: live availability, VAT invoices, verified reviews and Arabic and English everywhere.')]) ?>
<?= $this->insert('partials/page-hero', ['heading' => __('About Nuzul'), 'crumb' => __('About'), 'image' => 'https://images.unsplash.com/photo-1590959914819-b767b9fe4cfb']) ?>
<section class="nz-section">
    <div class="container">
        <div class="row">
            <div class="col-lg-7">
                <p class="nz-lead"><?= e(__('Nuzul means a place to stop and stay. We built it for the way people travel in the kingdom today: a weekend in AlUla, a work week in Riyadh, Umrah with the family, a summer escape to Abha.')) ?></p>
                <p class="nz-lead"><?= e(__('Every room night on Nuzul is sold once. When you see a room, it is free; when you book it, it is yours — no overbooking at reception. Hotels run their front desk, prices and team here, and connect their own systems with signed webhooks.')) ?></p>
                <h2 class="nz-h3"><?= e(__('What we promise guests')) ?></h2>
                <ul class="nz-checks">
                    <li><?= e(__('The price you see is the price you pay, VAT included, with a tax invoice for every stay.')) ?></li>
                    <li><?= e(__('Free cancellation within each hotel\'s window, shown before you book.')) ?></li>
                    <li><?= e(__('Reviews only from guests who completed their stay.')) ?></li>
                    <li><?= e(__('Arabic and English everywhere, including emails and invoices.')) ?></li>
                </ul>
            </div>
            <div class="col-lg-5">
                <dl class="nz-facts">
                    <div><dt><?= e(__('Live hotels')) ?></dt><dd class="num"><?= (int) $stats['hotels'] ?></dd></div>
                    <div><dt><?= e(__('Destinations')) ?></dt><dd class="num"><?= (int) $stats['cities'] ?></dd></div>
                    <div><dt><?= e(__('Rooms on sale')) ?></dt><dd class="num"><?= number_format((int) $stats['rooms']) ?></dd></div>
                    <div><dt><?= e(__('Verified reviews')) ?></dt><dd class="num"><?= number_format((int) $stats['reviews']) ?></dd></div>
                </dl>
            </div>
        </div>
    </div>
</section>
<section class="nz-section nz-sand">
    <div class="container">
        <header class="nz-head"><h2><?= e(__('For hotels')) ?></h2></header>
        <div class="row">
            <?php foreach ([
                ['fa-calendar-check-o', 'Front desk', 'Arrivals, departures, check-in and no-shows in one screen, by role.'],
                ['fa-tags', 'Prices, extras and codes', 'Room rates, add-on services like airport transfers, and your own promo codes.'],
                ['fa-file-text-o', 'VAT invoices', 'Numbered tax invoices with the ZATCA QR code, issued automatically.'],
                ['fa-plug', 'Webhooks', 'Booking events pushed to your PMS or channel manager, signed and retried.'],
            ] as [$icon, $title, $text]): ?>
                <div class="col-md-6 col-lg-3 mb-4"><div class="nz-feature"><span class="fa <?= $icon ?>"></span><h3><?= e(__($title)) ?></h3><p><?= e(__($text)) ?></p></div></div>
            <?php endforeach ?>
        </div>
        <a class="btn btn-primary px-4 py-3" href="<?= e(route('manage.hotels.create')) ?>"><?= e(__('List your hotel')) ?></a>
    </div>
</section>
