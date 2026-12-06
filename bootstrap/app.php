<?php

declare(strict_types=1);

use App\Core\Application;
use App\Core\Config;
use App\Core\Support\Env;

require __DIR__ . '/autoload.php';

$basePath = dirname(__DIR__);

Env::load($basePath . '/.env');

/** @var array<string, mixed> $config */
$config = require $basePath . '/config/app.php';
date_default_timezone_set((string) $config['app']['timezone']);

if (!$config['app']['debug']) {
    ini_set('display_errors', '0');
}
error_reporting(E_ALL);

// Turn PHP warnings into exceptions so nothing fails silently.
set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

return new Application($basePath, new Config($config), $config['modules']);
