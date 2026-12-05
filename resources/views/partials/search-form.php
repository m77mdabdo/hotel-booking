<?php
/** Search form shared by home and results. */
$today = date('Y-m-d');
$cityValue = $city ?? '';
$checkIn = isset($stay) && $stay ? $stay->checkInString() : '';
$checkOut = isset($stay) && $stay ? $stay->checkOutString() : '';
$guestsValue = $guests ?? 2;
?>
<form class="search-bar<?= !empty($compact) ? ' search-compact' : '' ?>" method="get" action="<?= e(route('hotels.index')) ?>" role="search">
    <div class="field">
        <label for="s-city"><?= icon('pin', 14) ?> Destination</label>
        <input class="input" id="s-city" name="city" list="city-options" placeholder="Riyadh, Jeddah, AlUla…" value="<?= e($cityValue) ?>" autocomplete="off">
        <datalist id="city-options">
            <?php foreach ($cities ?? [] as $c): ?><option value="<?= e($c['city']) ?>"></option><?php endforeach ?>
        </datalist>
    </div>
    <div class="field">
        <label for="s-in"><?= icon('calendar', 14) ?> Check-in</label>
        <input class="input" type="date" id="s-in" name="check_in" min="<?= e($today) ?>" value="<?= e($checkIn) ?>" data-check-in>
    </div>
    <div class="field">
        <label for="s-out"><?= icon('calendar', 14) ?> Check-out</label>
        <input class="input" type="date" id="s-out" name="check_out" min="<?= e($today) ?>" value="<?= e($checkOut) ?>" data-check-out>
    </div>
    <div class="field">
        <label for="s-guests"><?= icon('users', 14) ?> Guests</label>
        <select class="select" id="s-guests" name="guests">
            <?php for ($g = 1; $g <= 8; $g++): ?><option value="<?= $g ?>"<?= selected($g, $guestsValue) ?>><?= $g ?> <?= $g === 1 ? 'guest' : 'guests' ?></option><?php endfor ?>
        </select>
    </div>
    <button class="btn btn-primary" type="submit"><?= icon('search') ?> Search</button>
</form>
