<?php

declare(strict_types=1);

namespace App\Core\View;

/**
 * Plain-PHP templates with layouts and sections.
 *
 * Inside a template:
 *   <?php $this->layout('layouts/app', ['title' => 'Home']) ?>
 *   <?php $this->start('scripts') ?> ... <?php $this->stop() ?>
 *   <?= $this->section('content') ?>   (in the layout)
 *   <?= $this->insert('partials/flash') ?>
 */
final class View
{
    /** @var array<string, mixed> Data shared with every template (current user, csrf token...). */
    private array $shared = [];

    public function __construct(private readonly string $directory)
    {
    }

    public function share(string $key, mixed $value): void
    {
        $this->shared[$key] = $value;
    }

    /** @param array<string, mixed> $data */
    public function render(string $template, array $data = []): string
    {
        return (new Template($this, $this->directory))->render($template, array_merge($this->shared, $data));
    }

    public function exists(string $template): bool
    {
        return is_file($this->directory . '/' . $template . '.php');
    }
}
