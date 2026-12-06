<?php /** Signature: one dot per night (max 7 dots, then "+n"). @var int $count */ ?>
<span class="nights" aria-hidden="true"><?php for ($i = 0; $i < min($count, 7); $i++): ?><i></i><?php endfor ?><?php if ($count > 7): ?><i class="more">+<?= $count - 7 ?></i><?php endif ?></span>
