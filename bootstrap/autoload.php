<?php

declare(strict_types=1);

/*
 * Uses Composer's autoloader when vendor/ exists (CI, dev machines) and falls back to a
 * tiny PSR-4 loader so the app also runs on a plain XAMPP install with zero dependencies.
 */

$root = dirname(__DIR__);

if (is_file($root . '/vendor/autoload.php')) {
    require $root . '/vendor/autoload.php';

    return;
}

spl_autoload_register(static function (string $class) use ($root): void {
    $prefixes = [
        'App\\' => $root . '/src/',
        'Tests\\' => $root . '/tests/',
    ];

    foreach ($prefixes as $prefix => $dir) {
        if (str_starts_with($class, $prefix)) {
            $file = $dir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (is_file($file)) {
                require $file;
            }

            return;
        }
    }
});

require_once $root . '/src/Core/helpers.php';
