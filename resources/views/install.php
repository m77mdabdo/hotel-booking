<?php $this->layout('layouts/app', ['title' => 'Install', 'hideFooter' => true]) ?>
<div class="container section" style="max-width: 560px">
    <div class="card"><div class="card-body stack">
        <h1 class="display" style="font-size: 26px">Set up Nuzul locally</h1>
        <?php if ($error !== null): ?>
            <div class="alert alert-error"><?= icon('alert') ?><span><?= e($error) ?></span></div>
            <p class="secondary">Make sure MySQL is running in XAMPP and the DB_* values in .env are correct, then try again.</p>
        <?php endif ?>
        <?php if ($log !== null && $error === null): ?>
            <div class="alert alert-success"><?= icon('check') ?><span>Installation complete.</span></div>
            <ul class="secondary" style="padding-inline-start: 18px"><?php foreach ($log as $line): ?><li style="white-space: pre-line"><?= e($line) ?></li><?php endforeach ?></ul>
            <a class="btn btn-primary" href="<?= e(route('home')) ?>">Open the site</a>
        <?php else: ?>
            <p class="secondary">Creates the database, runs all migrations and optionally loads demo hotels and accounts. This page disappears once the first user exists.</p>
            <form method="post" action="<?= e(route('install.run')) ?>" class="stack">
                <?= csrf_field() ?>
                <label class="check"><input type="checkbox" name="demo" value="1" checked> Load demo data</label>
                <button class="btn btn-dark" type="submit" data-once>Install</button>
            </form>
        <?php endif ?>
    </div></div>
</div>
