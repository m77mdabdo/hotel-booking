<?php $this->layout('layouts/app', ['title' => __('Offers'), 'description' => __('Current promo codes for hotels across Saudi Arabia, plus how to earn and use Nuzul points.')]) ?>
<?= $this->insert('partials/page-hero', ['heading' => __('Offers'), 'crumb' => __('Offers'), 'image' => 'https://images.unsplash.com/photo-1755545760275-abd2f1b8ed2c', 'sub' => __('Codes you can enter at checkout. The discount is checked and applied before you pay.')]) ?>
<section class="nz-section">
    <div class="container">
        <?php if ($offers === []): ?>
            <div class="empty-state"><h3><?= e(__('No offers right now')) ?></h3><p class="mb-0"><?= e(__('New codes appear here first.')) ?></p></div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($offers as $o): ?>
                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="nz-offer">
                            <strong class="nz-offer-value"><?= e($o['discount_type'] === 'percent' ? __(':value% off', ['value' => (int) $o['discount_value']]) : __(':amount off', ['amount' => money((int) $o['discount_value'])])) ?></strong>
                            <p><?= e(__((string) $o['description'])) ?></p>
                            <ul class="nz-terms">
                                <li><?= e($o['hotel'] ? __('At :hotel', ['hotel' => locale() === 'ar' && $o['hotel_ar'] ? $o['hotel_ar'] : $o['hotel']]) : __('At every hotel on Nuzul')) ?></li>
                                <?php if ((int) $o['min_nights'] > 1): ?><li><?= e(__n('Stays of :count night or more|Stays of :count nights or more', (int) $o['min_nights'])) ?></li><?php endif ?>
                                <?php if ($o['max_discount'] !== null): ?><li><?= e(__('Up to :amount off', ['amount' => money((int) $o['max_discount'])])) ?></li><?php endif ?>
                                <?php if ($o['max_uses_per_user'] !== null): ?><li><?= e(__n('Once per guest|Up to :count times per guest', (int) $o['max_uses_per_user'])) ?></li><?php endif ?>
                                <?php if ($o['ends_on'] !== null): ?><li><?= e(__('Until :date', ['date' => fdate((string) $o['ends_on'], 'j M Y')])) ?></li><?php endif ?>
                            </ul>
                            <code class="nz-code" data-copy="<?= e($o['code']) ?>" title="<?= e(__('Copy code')) ?>"><?= e($o['code']) ?></code>
                            <?php if ($o['slug']): ?> <a class="ms-2" href="<?= e(route('hotels.show', ['slug' => $o['slug']])) ?>"><?= e(__('View hotel')) ?></a><?php endif ?>
                        </div>
                    </div>
                <?php endforeach ?>
            </div>
        <?php endif ?>
        <div class="nz-partner mt-4">
            <div><h2><?= e(__('Nuzul points')) ?></h2><p><?= e(__('Earn 1 point for every SAR 1 you pay on a completed stay. Use 100 points or more to pay up to half of your next booking — 100 points are worth SAR 5.')) ?></p></div>
            <div class="nz-partner-actions"><a class="btn btn-primary px-4 py-3" href="<?= e(route('account.rewards')) ?>"><?= e(__('See my points')) ?></a></div>
        </div>
    </div>
</section>
