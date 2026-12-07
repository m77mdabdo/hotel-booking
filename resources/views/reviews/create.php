<?php /** @var App\Modules\Booking\Domain\Booking $booking */ $this->layout('layouts/app', ['title' => __('Review your stay')]) ?>
<?= $this->insert('partials/page-hero', ['heading' => __('Review your stay'), 'crumb' => $booking->hotelName]) ?>
<section class="nz-section">
    <div class="container" style="max-width: 820px">
        <p class="nz-lead"><?= e(__(':hotel · :from – :to', ['hotel' => $booking->hotelName, 'from' => fdate($booking->stay->checkIn, 'j M'), 'to' => fdate($booking->stay->checkOut, 'j M Y')])) ?></p>
        <form class="panel-card" method="post" action="<?= e(route('reviews.store', ['reference' => $booking->reference])) ?>" novalidate>
            <div class="panel-body">
                <?= csrf_field() ?>
                <fieldset class="nz-rate nz-rate-main">
                    <legend><?= e(__('Overall')) ?></legend>
                    <?= $this->insert('reviews/_stars', ['name' => 'rating']) ?>
                    <?= field_error('rating') ?>
                </fieldset>
                <div class="nz-rate-grid">
                    <?php foreach ($aspects as $key => $label): ?>
                        <fieldset class="nz-rate"><legend><?= e(__($label)) ?></legend><?= $this->insert('reviews/_stars', ['name' => $key]) ?><?= field_error($key) ?></fieldset>
                    <?php endforeach ?>
                </div>
                <div class="form-group mt-4"><label class="form-label" for="title"><?= e(__('Title')) ?></label><input class="form-control" id="title" name="title" maxlength="120" value="<?= e(old('title')) ?>" placeholder="<?= e(__('Sum up your stay in a few words')) ?>"<?= invalid('title') ?>><?= field_error('title') ?></div>
                <div class="form-group"><label class="form-label" for="body"><?= e(__('Your review')) ?></label><textarea class="form-control" id="body" name="body" rows="6" maxlength="2000" placeholder="<?= e(__('What did you like? What could be better? Other guests read this.')) ?>"<?= invalid('body') ?>><?= e(old('body')) ?></textarea><?= field_error('body') ?></div>
                <button class="btn btn-primary px-4 py-3" type="submit" data-once><?= e(__('Publish review')) ?></button>
            </div>
        </form>
    </div>
</section>
