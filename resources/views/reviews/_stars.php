<?php /** Accessible 1–5 rating input (radio buttons, keyboard friendly). Vars: $name */ $current = (int) old($name, '0'); ?>
<div class="nz-starinput">
    <?php for ($i = 5; $i >= 1; $i--): ?>
        <input type="radio" id="<?= e($name . $i) ?>" name="<?= e($name) ?>" value="<?= $i ?>"<?= $current === $i ? ' checked' : '' ?>>
        <label for="<?= e($name . $i) ?>" title="<?= e(__n(':count star|:count stars', $i)) ?>"><span class="fa fa-star" aria-hidden="true"></span><span class="sr-only"><?= e(__n(':count star|:count stars', $i)) ?></span></label>
    <?php endfor ?>
</div>
