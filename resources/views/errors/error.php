<?php $this->layout('layouts/app', ['title' => (string) $status]) ?>
<div class="error-page">
    <div>
        <p class="code num"><?= (int) $status ?></p>
        <h1><?= e(match ((int) $status) { 404 => 'Page not found', 403 => 'Access denied', 419 => 'Page expired', 429 => 'Slow down a little', default => 'Something went wrong' }) ?></h1>
        <p><?= e($message) ?></p>
        <a class="btn btn-dark" href="<?= e(route('home')) ?>">Back to home</a>
        <?php if (!empty($trace)): ?><pre class="trace" style="margin-top: 32px"><?= e($trace) ?></pre><?php endif ?>
    </div>
</div>
