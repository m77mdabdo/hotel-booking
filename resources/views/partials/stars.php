<?php /** Hotel class on the extended 1–7 scale. Vars: $count, ?$label (bool) */ $count = (int) $count; ?>
<span class="nz-stars" role="img" aria-label="<?= e(__n(':count star|:count stars', $count)) ?>"><?= str_repeat('<i class="fa fa-star"></i>', $count) ?><?php if (!empty($label) && $count >= 6): ?><em><?= e(__(':count-star luxury', ['count' => $count])) ?></em><?php endif ?></span>
