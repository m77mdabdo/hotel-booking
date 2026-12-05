<?php $this->layout('layouts/app', ['fullBleed' => true]) ?>
<section class="hero">
    <div class="hero-media"><img src="<?= e(asset('img/demo/image_4.jpg')) ?>" alt="" width="1000" height="680"></div>
    <div class="container">
        <h1>Find a room in Saudi Arabia and book it in a minute</h1>
        <p class="lead">Live availability from hotels in Riyadh, Jeddah, AlUla and Abha. Pay online or at the hotel.</p>
        <?= $this->insert('partials/search-form', ['compact' => false]) ?>
    </div>
</section>

<div class="container"><?= $this->insert('partials/flash') ?></div>

<?php if ($cities !== []): ?>
<section class="section-tight">
    <div class="container">
        <div class="city-list" aria-label="Popular destinations">
            <?php foreach ($cities as $c): ?>
                <a class="city-chip" href="<?= e(route('hotels.index', ['city' => $c['city']])) ?>"><?= e($c['city']) ?> <span class="num"><?= (int) $c['hotels'] ?></span></a>
            <?php endforeach ?>
        </div>
    </div>
</section>
<?php endif ?>

<section class="section">
    <div class="container">
        <div class="section-title">
            <h2>Hotels guests are booking</h2>
            <a href="<?= e(route('hotels.index')) ?>">See all <?= icon('arrow-right', 14) ?></a>
        </div>
        <?php if ($featured === []): ?>
            <div class="empty"><h3>No hotels yet</h3><p>Hotels appear here once a platform admin approves them.</p></div>
        <?php else: ?>
            <div class="hotel-grid">
                <?php foreach ($featured as $hotel): ?><?= $this->insert('partials/hotel-card', ['hotel' => $hotel]) ?><?php endforeach ?>
            </div>
        <?php endif ?>
    </div>
</section>

<section class="section" style="background: var(--n-0); border-top: 1px solid var(--line); border-bottom: 1px solid var(--line)">
    <div class="container">
        <div class="section-title"><h2>Run your hotel on Nuzul</h2></div>
        <div class="steps">
            <div class="step"><h3>List your property</h3><p>Add your hotel, room types and real room numbers. Our team reviews it before it goes live.</p></div>
            <div class="step"><h3>Sell every night once</h3><p>Each room night can be sold one time only, even when guests book at the same second.</p></div>
            <div class="step"><h3>Work the front desk</h3><p>See today's arrivals and departures, check guests in and out, and give your team the right access.</p></div>
        </div>
        <p style="margin-top: 32px"><a class="btn btn-dark" href="<?= e(route('manage.hotels.create')) ?>"><?= icon('plus') ?> List your hotel</a></p>
    </div>
</section>
