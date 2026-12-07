<?php
$this->layout('layouts/app', ['title' => __('Privacy'), 'description' => __('What personal data Nuzul collects, why, which cookies it uses and your rights.')]);
$sections = [
    ['What we collect', 'Your name, email, mobile number, bookings and the language you choose. Hotels see the guest details of their own bookings only.'],
    ['Why', 'To make and manage bookings, send confirmations and invoices, and prevent fraud.'],
    ['Cookies', 'One session cookie to keep you signed in and one cookie for your language. No advertising cookies.'],
    ['Your rights', 'You can update your profile at any time and ask us to delete your account from the contact page.'],
];
?>
<?= $this->insert('partials/page-hero', ['heading' => __('Privacy'), 'crumb' => __('Privacy')]) ?>
<section class="nz-section"><div class="container nz-legal">
    <p class="nz-muted"><?= e(__('This is demo text for a portfolio project; it is not legal advice.')) ?></p>
    <?php foreach ($sections as [$t, $b]): ?><h2 class="nz-h3"><?= e(__($t)) ?></h2><p><?= e(__($b)) ?></p><?php endforeach ?>
</div></section>
