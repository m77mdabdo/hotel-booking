<?php

declare(strict_types=1);

namespace App\Core\View;

use RuntimeException;
use Throwable;

/** @internal One render pass; holds sections for its layout chain. */
final class Template
{
    /** @var array<string, string> */
    private array $sections = [];

    private ?string $layout = null;

    /** @var array<string, mixed> */
    private array $layoutData = [];

    private ?string $currentSection = null;

    /** @var array<string, mixed> */
    private array $data = [];

    public function __construct(private readonly View $view, private readonly string $directory)
    {
    }

    /** @param array<string, mixed> $data */
    public function render(string $template, array $data): string
    {
        $this->data = $data;
        $content = $this->capture($template, $data);

        while ($this->layout !== null) {
            $this->sections['content'] = $content;
            $layout = $this->layout;
            $this->layout = null;
            $data = array_merge($data, $this->layoutData);
            $this->data = $data;
            $content = $this->capture($layout, $data);
        }

        return $content;
    }

    /** @param array<string, mixed> $data */
    public function layout(string $name, array $data = []): void
    {
        $this->layout = $name;
        $this->layoutData = $data;
    }

    public function start(string $name): void
    {
        $this->currentSection = $name;
        ob_start();
    }

    public function stop(): void
    {
        if ($this->currentSection === null) {
            throw new RuntimeException('stop() called without start().');
        }
        $this->sections[$this->currentSection] = (string) ob_get_clean();
        $this->currentSection = null;
    }

    public function section(string $name, string $default = ''): string
    {
        return $this->sections[$name] ?? $default;
    }

    /** @param array<string, mixed> $data */
    public function insert(string $template, array $data = []): string
    {
        return $this->view->render($template, array_merge($this->data, $data));
    }

    /** @param array<string, mixed> $__data */
    private function capture(string $__template, array $__data): string
    {
        $__file = $this->directory . '/' . $__template . '.php';
        if (!is_file($__file)) {
            throw new RuntimeException("View [{$__template}] not found.");
        }

        $__level = ob_get_level();
        ob_start();
        try {
            extract($__data, EXTR_SKIP);
            include $__file;
        } catch (Throwable $e) {
            while (ob_get_level() > $__level) {
                ob_end_clean();
            }
            throw $e;
        }

        return (string) ob_get_clean();
    }
}
