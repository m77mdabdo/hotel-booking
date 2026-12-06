<?php $this->layout('layouts/app', ['title' => __('Install')]) ?>
<?= $this->insert('partials/page-hero', ['heading' => __('Set up Nuzul'), 'crumb' => __('Install')]) ?>
<section class="ftco-section"><div class="container" style="max-width: 600px">
    <div class="panel-card"><div class="panel-body">
        <?php if ($error !== null): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
            <p class="text-muted"><?= e(__('Make sure MySQL is running in XAMPP and the DB_* values in .env are correct, then try again.')) ?></p>
        <?php endif ?>
        <?php if ($log !== null && $error === null): ?>
            <div class="alert alert-success"><?= e(__('Installation complete.')) ?></div>
            <ul class="text-muted"><?php foreach ($log as $line): ?><li style="white-space: pre-line"><?= e($line) ?></li><?php endforeach ?></ul>
            <a class="btn btn-primary" href="<?= e(route('home')) ?>"><?= e(__('Open the site')) ?></a>
        <?php else: ?>
            <?php if (($updates ?? 0) > 0): ?>
                <p class="text-muted"><?= e(__n('This site is installed and has :count update to the database schema waiting. Existing data is kept.|This site is installed and has :count updates to the database schema waiting. Existing data is kept.', (int) $updates)) ?></p>
                <form method="post" action="<?= e(route('install.run')) ?>">
                    <?= csrf_field() ?>
                    <button class="btn btn-primary px-4 py-3" type="submit" data-once><?= e(__('Apply updates')) ?></button>
                </form>
            <?php else: ?>
            <p class="text-muted"><?= e(__('Creates the database, runs all migrations and optionally loads demo hotels and accounts. This page disappears once the first user exists.')) ?></p>
            <form method="post" action="<?= e(route('install.run')) ?>">
                <?= csrf_field() ?>
                <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="demo" value="1" id="demo" checked><label class="form-check-label" for="demo"><?= e(__('Load demo data')) ?></label></div>
                <button class="btn btn-primary px-4 py-3" type="submit" data-once><?= e(__('Install')) ?></button>
            </form>
            <?php endif ?>
        <?php endif ?>
    </div></div>
</div></section>
