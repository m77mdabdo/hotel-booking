<?php $this->layout('layouts/hotel', ['title' => __('Promo codes'), 'hotel' => $hotel, 'role' => $role]); ?>
<div class="page-head"><div><h1><?= e(__('Promo codes')) ?></h1><p><?= e(__('Codes for this hotel only. Guests enter them at checkout; the discount is shown before they book.')) ?></p></div></div>
<?= $this->insert('partials/promo-codes', ['codes' => $codes, 'action' => $action, 'toggleRoute' => $toggleRoute]) ?>
