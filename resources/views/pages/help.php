<?php
$this->layout('layouts/app', ['title' => __('Help centre'), 'description' => __('Answers about booking, payment, tax invoices, Nuzul points, cancellation and reviews.')]);
$groups = [
    'Booking' => [
        ['How do I know my room is really free?', 'Each room night can be sold once. If you can select a room, it is free at that moment; when you book, it is locked for you.'],
        ['Can I book several rooms for a company?', 'Yes, up to five identical rooms in one booking. Add the company name and VAT number at checkout and the tax invoice is issued to the company. Bookings of several rooms are paid at the hotel or by invoice.'],
        ['What are add-on services?', 'Extras offered by the hotel such as airport transfers, breakfast or a late check-out. You choose them at checkout and they appear on your invoice.'],
    ],
    'Payment and invoices' => [
        ['Are prices final?', 'Yes. Prices include 15% VAT. The total at checkout is what you pay.'],
        ['When do I get my tax invoice?', 'For online payments, as soon as the payment is confirmed; for pay-at-hotel bookings, at check-out. Open it from your booking page and print or save it as PDF.'],
        ['How do Nuzul points work?', 'You earn 1 point per SAR 1 paid on a completed stay. From 100 points you can pay up to half of a one-room booking (100 points = SAR 5). Cancelled bookings return the points.'],
    ],
    'Changes and cancellation' => [
        ['How do I cancel?', 'Open the booking from My bookings and choose Cancel booking. It is free until the deadline shown on the booking.'],
        ['What happens to a promo code when I cancel?', 'The use is returned, so you can use the code again if its rules allow.'],
    ],
    'Reviews' => [
        ['Who can write a review?', 'Only the guest who completed the stay, once per booking and within 90 days of check-out. Hotels can reply publicly.'],
    ],
];
?>
<?= $this->insert('partials/page-hero', ['heading' => __('Help centre'), 'crumb' => __('Help'), 'image' => 'https://images.unsplash.com/photo-1782890790046-2aefb0b503cb']) ?>
<section class="nz-section">
    <div class="container" style="max-width: 900px">
        <?php foreach ($groups as $group => $items): ?>
            <h2 class="nz-h3"><?= e(__($group)) ?></h2>
            <div class="nz-faq">
                <?php foreach ($items as [$q, $a]): ?>
                    <details><summary><?= e(__($q)) ?></summary><p><?= e(__($a)) ?></p></details>
                <?php endforeach ?>
            </div>
        <?php endforeach ?>
        <p class="mt-5"><?= e(__('Still stuck?')) ?> <a href="<?= e(route('pages.contact')) ?>"><?= e(__('Send us a message')) ?></a></p>
    </div>
</section>
