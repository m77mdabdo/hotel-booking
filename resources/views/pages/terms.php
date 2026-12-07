<?php
$this->layout('layouts/app', ['title' => __('Terms of use'), 'description' => __('Terms for booking hotels on Nuzul: prices, cancellation, payment, reviews and accounts.')]);
$sections = [
    ['Bookings', 'A booking is a contract between you and the hotel. Nuzul shows the hotel\'s rates and rules and keeps the reservation. The hotel provides the stay.'],
    ['Prices', 'Prices are in Saudi riyals and include 15% VAT. Add-on services, discounts and points are listed on the booking and on the tax invoice.'],
    ['Cancellation', 'You can cancel for free until the deadline shown on your booking. After it, contact the hotel; its own policy applies.'],
    ['Online payment', 'An online booking holds the room for a short time while you pay. If the payment is not completed, the room is released.'],
    ['Reviews', 'Reviews must describe your own stay. The platform team may hide reviews that contain personal data, insults or advertising.'],
    ['Accounts', 'Keep your password private. We may suspend accounts used for fraud or abuse.'],
];
?>
<?= $this->insert('partials/page-hero', ['heading' => __('Terms of use'), 'crumb' => __('Terms')]) ?>
<section class="nz-section"><div class="container nz-legal">
    <p class="nz-muted"><?= e(__('This is demo text for a portfolio project; it is not legal advice.')) ?></p>
    <?php foreach ($sections as [$t, $b]): ?><h2 class="nz-h3"><?= e(__($t)) ?></h2><p><?= e(__($b)) ?></p><?php endforeach ?>
</div></section>
