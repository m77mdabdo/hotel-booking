<?php
$today = date('Y-m-d');
$cityValue = $city ?? '';
$checkIn = isset($stay) && $stay ? $stay->checkInString() : '';
$checkOut = isset($stay) && $stay ? $stay->checkOutString() : '';
$guestsValue = $guests ?? 2;
?>
<section class="search-panel<?= !empty($inline) ? ' search-inline' : '' ?>">
    <div class="container">
        <form class="appointment-form" method="get" action="<?= e(route('hotels.index')) ?>" role="search">
            <div class="row align-items-end">
                <div class="col-lg-4 col-md-6 mb-3 mb-lg-0">
                    <div class="form-group">
                        <label for="s-city"><span class="fa fa-map-marker mr-1"></span> <?= e(__('Destination')) ?></label>
                        <input class="form-control" id="s-city" name="city" list="city-options" placeholder="<?= e(__('Riyadh, Jeddah, AlUla…')) ?>" value="<?= e($cityValue) ?>" autocomplete="off">
                        <datalist id="city-options"><?php foreach ($cities ?? [] as $c): ?><option value="<?= e($c['city']) ?>"><?= e(__($c['city'])) ?></option><?php endforeach ?></datalist>
                    </div>
                </div>
                <div class="col-lg-2 col-md-3 col-6 mb-3 mb-lg-0">
                    <div class="form-group">
                        <label for="s-in"><?= e(__('Check-in')) ?></label>
                        <input class="form-control" type="date" id="s-in" name="check_in" min="<?= e($today) ?>" value="<?= e($checkIn) ?>" data-check-in>
                    </div>
                </div>
                <div class="col-lg-2 col-md-3 col-6 mb-3 mb-lg-0">
                    <div class="form-group">
                        <label for="s-out"><?= e(__('Check-out')) ?></label>
                        <input class="form-control" type="date" id="s-out" name="check_out" min="<?= e($today) ?>" value="<?= e($checkOut) ?>" data-check-out>
                    </div>
                </div>
                <div class="col-lg-2 col-md-6 mb-3 mb-lg-0">
                    <div class="form-group">
                        <label for="s-guests"><?= e(__('Guests')) ?></label>
                        <select class="form-control" id="s-guests" name="guests">
                            <?php for ($g = 1; $g <= 8; $g++): ?><option value="<?= $g ?>"<?= selected($g, $guestsValue) ?>><?= e(__n(':count guest|:count guests', $g)) ?></option><?php endfor ?>
                        </select>
                    </div>
                </div>
                <div class="col-lg-2 col-md-6">
                    <button class="btn btn-primary py-3" type="submit"><span class="fa fa-search mr-1"></span> <?= e(__('Search')) ?></button>
                </div>
            </div>
        </form>
    </div>
</section>
