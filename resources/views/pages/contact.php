<?php $this->layout('layouts/app', ['title' => __('Contact us'), 'description' => __('Send the Nuzul team a message about a booking, a payment or listing your hotel. We reply within one working day.')]) ?>
<?= $this->insert('partials/page-hero', ['heading' => __('Contact us'), 'crumb' => __('Contact'), 'image' => 'https://images.unsplash.com/photo-1621293954908-907159247fc8']) ?>
<section class="nz-section">
    <div class="container">
        <?= $this->insert('partials/flash') ?>
        <div class="row">
            <div class="col-lg-7 mb-4">
                <form class="panel-card" method="post" action="<?= e(route('pages.contact.send')) ?>" novalidate>
                    <div class="panel-body">
                        <?= csrf_field() ?>
                        <div class="row">
                            <div class="col-md-6 form-group"><label class="form-label" for="c-name"><?= e(__('Full name')) ?></label><input class="form-control" id="c-name" name="name" value="<?= e(old('name', $user?->name ?? '')) ?>" required<?= invalid('name') ?>><?= field_error('name') ?></div>
                            <div class="col-md-6 form-group"><label class="form-label" for="c-email"><?= e(__('Email')) ?></label><input class="form-control" type="email" id="c-email" name="email" value="<?= e(old('email', $user?->email ?? '')) ?>" required<?= invalid('email') ?>><?= field_error('email') ?></div>
                            <div class="col-md-6 form-group"><label class="form-label" for="c-topic"><?= e(__('Topic')) ?></label>
                                <select class="form-control" id="c-topic" name="topic">
                                    <?php foreach (['booking' => 'A booking', 'billing' => 'Payment or invoice', 'partner' => 'Listing a hotel', 'other' => 'Something else'] as $v => $label): ?>
                                        <option value="<?= $v ?>"<?= selected($v, old('topic', 'booking')) ?>><?= e(__($label)) ?></option>
                                    <?php endforeach ?>
                                </select></div>
                            <div class="col-md-6 form-group"><label class="form-label" for="c-ref"><?= e(__('Booking reference (optional)')) ?></label><input class="form-control" id="c-ref" name="reference" dir="ltr" maxlength="10" value="<?= e(old('reference')) ?>"<?= invalid('reference') ?>><?= field_error('reference') ?></div>
                            <div class="col-12 form-group"><label class="form-label" for="c-msg"><?= e(__('Message')) ?></label><textarea class="form-control" id="c-msg" name="message" rows="6" maxlength="3000" required<?= invalid('message') ?>><?= e(old('message')) ?></textarea><?= field_error('message') ?></div>
                        </div>
                        <button class="btn btn-primary px-4 py-3" type="submit" data-once><?= e(__('Send message')) ?></button>
                    </div>
                </form>
            </div>
            <div class="col-lg-5">
                <?php $contact = app()->config()->get('contact'); $address = locale() === 'ar' && $contact['address_ar'] !== '' ? $contact['address_ar'] : $contact['address']; ?>
                <dl class="nz-contact">
                    <?php if ($contact['phone'] !== ''): ?><dt><?= e(__('Reservations')) ?></dt><dd><a href="tel:<?= e(preg_replace('/[^+\d]/', '', $contact['phone'])) ?>" dir="ltr"><?= e($contact['phone']) ?></a><?php if ($contact['hours'] !== ''): ?><br><span class="nz-muted"><?= e(__('Every day, :hours', ['hours' => $contact['hours']])) ?></span><?php endif ?></dd><?php endif ?>
                    <?php if ($contact['email'] !== ''): ?><dt><?= e(__('Email')) ?></dt><dd><a href="mailto:<?= e($contact['email']) ?>"><?= e($contact['email']) ?></a></dd><?php endif ?>
                    <?php if ($contact['partners_email'] !== ''): ?><dt><?= e(__('Hotel partners')) ?></dt><dd><a href="mailto:<?= e($contact['partners_email']) ?>"><?= e($contact['partners_email']) ?></a></dd><?php endif ?>
                    <?php if ($address !== ''): ?><dt><?= e(__('Office')) ?></dt><dd><?= e($address) ?></dd><?php endif ?>
                </dl>
            </div>
        </div>
    </div>
</section>
