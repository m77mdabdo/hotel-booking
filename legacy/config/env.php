<?php
/**
 * Minimal .env loader (no extra dependency).
 * Reads KEY=VALUE pairs from the project root .env once; real environment variables win.
 */
if (!function_exists('env')) {
    function env(string $key, $default = null)
    {
        static $loaded = false;
        if (!$loaded) {
            $loaded = true;
            $file = __DIR__ . '/../../.env';
            if (is_readable($file)) {
                foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                    $line = trim($line);
                    if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
                        continue;
                    }
                    [$name, $value] = array_map('trim', explode('=', $line, 2));
                    $value = trim($value, "\"'");
                    if (getenv($name) === false) {
                        putenv("$name=$value");
                        $_ENV[$name] = $value;
                    }
                }
            }
        }
        $value = getenv($key);
        if ($value === false || $value === '') {
            return $default;
        }
        $lower = strtolower($value);
        if ($lower === 'true') return true;
        if ($lower === 'false') return false;
        return $value;
    }
}
