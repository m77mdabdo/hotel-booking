<?php $this->layout('layouts/app', ['title' => 'Install']) ?>
<?= $this->insert('partials/page-hero', ['heading' => 'Set up Nuzul', 'crumb' => 'Install']) ?>
<section class="ftco-section"><div class="container" style="max-width: 600px">
    <div class="panel-card"><div class="panel-body">
        <?php if ($error !== null): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
            <p class="text-muted">Make sure MySQL is running in XAMPP and the DB_* values in .env are correct, then try again.</p>
        <?php endif ?>
        <?php if ($log !== null && $error === null): ?>
            <div class="alert alert-success">Installation complete.</div>
            <ul class="text-muted"><?php foreach ($log as $line): ?><li style="white-space: pre-line"><?= e($line) ?></li><?php endforeach ?></ul>
            <a class="btn btn-primary" href="<?= e(route('home')) ?>">Open the site</a>
        <?php else: ?>
            <?php if (($updates ?? 0) > 0): ?>
                <p class="text-muted">This site is installed and has <strong><?= (int) $updates ?> update<?= $updates === 1 ? '' : 's' ?></strong> to the database schema waiting. Existing data is kept.</p>
                <form method="post" action="<?= e(route('install.run')) ?>">
                    <?= csrf_field() ?>
                    <button class="btn btn-primary px-4 py-3" type="submit" data-once>Apply updates</button>
                </form>
            <?php else: ?>
            <p class="text-muted">Creates the database, runs all migrations and optionally loads demo hotels and accounts. This page disappears once the first user exists.</p>
            <form method="post" action="<?= e(route('install.run')) ?>">
                <?= csrf_field() ?>
                <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="demo" value="1" id="demo" checked><label class="form-check-label" for="demo">Load demo data</label></div>
                <button class="btn btn-primary px-4 py-3" type="submit" data-once>Install</button>
            </form>
            <?php endif ?>
        <?php endif ?>
    </div></div>
</div></section>
