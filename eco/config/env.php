<?php
/**
 * Minimal .env loader — no Composer dependency required.
 * Safe to include multiple times; does nothing if .env doesn't exist.
 * Existing getenv()/putenv() values are never overwritten.
 */
if (!function_exists('eco_load_env')) {
    function eco_load_env(string $path = __DIR__ . '/.env'): void
    {
        static $loaded = false;
        if ($loaded || !file_exists($path)) {
            return;
        }
        $loaded = true;

        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            if (!str_contains($line, '=')) {
                continue;
            }
            [$name, $value] = array_map('trim', explode('=', $line, 2));
            $value = trim($value, "\"'");
            if ($name === '') {
                continue;
            }
            if (getenv($name) === false) {
                putenv("$name=$value");
                $_ENV[$name] = $value;
            }
        }
    }
}

eco_load_env();