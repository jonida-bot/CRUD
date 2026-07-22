<?php
/**
 * Loads configuration from a .env file (if present) and the environment.
 * Real environment variables always win over .env values.
 */
declare(strict_types=1);

function load_env(string $path): void
{
    if (!is_readable($path)) {
        return;
    }
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        if (!str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key   = trim($key);
        $value = trim($value);
        // Strip optional surrounding quotes.
        if (strlen($value) > 1 && $value[0] === $value[-1] && ($value[0] === '"' || $value[0] === "'")) {
            $value = substr($value, 1, -1);
        }
        // Do not overwrite a real environment variable.
        if ($key !== '' && getenv($key) === false) {
            putenv("$key=$value");
        }
    }
}

load_env(dirname(__DIR__) . '/.env');

/** Read a setting, falling back to a default. */
function config(string $key, string $default = ''): string
{
    $value = getenv($key);
    return ($value === false || $value === '') ? $default : $value;
}

/** True when running in production (controls error visibility). */
function is_production(): bool
{
    return strtolower(config('APP_ENV', 'production')) === 'production';
}

// Show errors on screen only outside production; always log them.
ini_set('display_errors', is_production() ? '0' : '1');
ini_set('log_errors', '1');
error_reporting(E_ALL);
