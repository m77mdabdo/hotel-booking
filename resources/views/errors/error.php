<?php $this->layout('layouts/app', ['title' => (string) $status, 'noindex' => true]) ?>
<section class="ftco-section error-page"><div class="container text-center" style="max-width: 720px">
    <p class="code num"><?= (int) $status ?></p>
    <h2 class="mb-3"><?= e(__(match ((int) $status) { 404 => 'Page not found', 403 => 'Access denied', 419 => 'Page expired', 429 => 'Slow down a little', default => 'Something went wrong' })) ?></h2>
    <p class="text-muted"><?= e(__($message)) ?></p>
    <a class="btn btn-primary px-4 py-3" href="<?= e(route('home')) ?>"><?= e(__('Back to home')) ?></a>
    <?php if (!empty($trace)): ?><pre class="trace mt-5"><?= e($trace) ?></pre><?php endif ?>
</div></section>
