<?php
$this->layout('layouts/backoffice', [
    'title' => $title ?? __('Admin'),
    'sideTitle' => __('Platform admin'),
    'sideSubtitle' => __('Nuzul operations'),
    'nav' => [
        ['Dashboard', route('admin.dashboard'), 'fa-th-large'],
        ['Hotels', route('admin.hotels'), 'fa-building-o'],
        ['Users', route('admin.users'), 'fa-users'],
        ['Payments', route('admin.payments'), 'fa-credit-card'],
        ['Webhook events', route('admin.webhooks'), 'fa-exchange'],
        ['Promo codes', route('admin.promotions'), 'fa-ticket'],
        ['Reviews', route('admin.reviews'), 'fa-star-o'],
        ['Messages', route('admin.messages'), 'fa-envelope-o'],
        null,
        ['Public site', route('home'), 'fa-external-link'],
    ],
    'exactOnly' => ['/admin'],
]);
?>
<?= $this->section('content') ?>
