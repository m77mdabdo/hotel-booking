<?php /** Guest rating chip. Vars: ?float $rating, int $reviews */ if ($rating === null) { return; } ?>
<span class="nz-rating"><b class="num"><?= e(number_format((float) $rating, 1)) ?></b><span><?= e(__n(':count review|:count reviews', (int) $reviews)) ?></span></span>
