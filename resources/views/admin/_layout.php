<?php
$this->layout('layouts/backoffice', [
    'title' => $title ?? 'Admin',
    'sideTitle' => 'Platform admin',
    'sideSubtitle' => 'Nuzul operations',
    'nav' => [
        ['Dashboard', route('admin.dashboard'), 'layout'],
        ['Hotels', route('admin.hotels'), 'building'],
        ['Users', route('admin.users'), 'users'],
        null,
        ['Public site', route('home'), 'external'],
    ],
    'exactOnly' => ['/admin'],
]);
?>
<?= $this->section('content') ?>
