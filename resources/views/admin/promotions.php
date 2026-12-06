<?php $this->layout('admin/_layout', ['title' => __('Promo codes')]) ?>
<div class="page-head"><div><h1><?= e(__('Promo codes')) ?></h1><p><?= e(__('Platform-wide codes, valid at every hotel. Hotels create their own codes from their dashboard.')) ?></p></div></div>
<?= $this->insert('partials/promo-codes', ['codes' => $codes, 'action' => $action, 'toggleRoute' => $toggleRoute]) ?>
