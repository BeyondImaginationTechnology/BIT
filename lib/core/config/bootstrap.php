<?php
declare(strict_types=1);

if (!defined('BIT_ROOT')) {
    define('BIT_ROOT', dirname(__DIR__, 3));
    define('BIT_FRONTEND', BIT_ROOT . DIRECTORY_SEPARATOR . 'frontend');
    define('BIT_BACKEND', BIT_ROOT . DIRECTORY_SEPARATOR . 'backend');
    define('BIT_LIB', BIT_ROOT . DIRECTORY_SEPARATOR . 'lib');
}

require_once __DIR__ . '/security.php';

function beyond_private_root(): string
{
    $configured = getenv('BEYOND_VAR_PATH');
    if (is_string($configured) && $configured !== '') {
        return rtrim($configured, DIRECTORY_SEPARATOR);
    }
    // In BIT Monorepo, curated private storage resides inside backend/
    if (defined('BIT_BACKEND') && is_dir(BIT_BACKEND)) {
        return BIT_BACKEND;
    }
    $parentVar = dirname(BIT_ROOT) . DIRECTORY_SEPARATOR . 'var';
    if (is_dir($parentVar)) {
        return $parentVar;
    }
    return BIT_ROOT . DIRECTORY_SEPARATOR . 'var';
}

/** Keep the private storage layout stable for the lifetime of each request. */
function beyond_private_migration_lock(): void
{
    static $handle;
    if (is_resource($handle)) {
        return;
    }
    $directory = beyond_private_root() . '/tmp';
    if (!is_dir($directory) && !@mkdir($directory, 0750, true) && !is_dir($directory)) {
        return;
    }
    $handle = @fopen($directory . '/var-layout.lock', 'c');
    if ($handle !== false) {
        @flock($handle, LOCK_SH);
    }
}

/** Resolve a private file during the move from the flat var layout. */
function beyond_private_file(string $relative, string $legacyRelative): string
{
    beyond_private_migration_lock();
    $root = beyond_private_root();
    $current = $root . '/' . ltrim($relative, '/');
    $legacy = $root . '/' . ltrim($legacyRelative, '/');
    if (is_file($current)) {
        return $current;
    }
    return is_file($legacy) ? $legacy : $current;
}

/** Resolve a private directory while its contents are being relocated. */
function beyond_private_directory(string $relative, string $legacyRelative): string
{
    beyond_private_migration_lock();
    $root = beyond_private_root();
    $current = $root . '/' . trim($relative, '/');
    $legacy = $root . '/' . trim($relative, '/');
    if (is_dir($current)) {
        return $current;
    }
    return is_dir($legacy) ? $legacy : $current;
}

function beyond_live_config(): array
{
    static $config;
    if (is_array($config)) {
        return $config;
    }
    $file = beyond_private_root() . '/config/live.php';
    if (!is_file($file)) {
        $file = BIT_BACKEND . '/config/live.php';
    }
    if (!is_file($file)) {
        throw new RuntimeException('Protected configuration is unavailable.');
    }
    $loaded = require $file;
    if (!is_array($loaded)) {
        throw new RuntimeException('Protected configuration is invalid.');
    }
    $config = $loaded;
    return $config;
}

function beyond_config(string $path, $default = null)
{
    $value = beyond_live_config();
    foreach (explode('.', $path) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

function beyond_optional_config(string $path, $default = null)
{
    try {
        return beyond_config($path, $default);
    } catch (Throwable $exception) {
        static $reported = false;
        if (!$reported) {
            error_log('Optional protected configuration is unavailable: ' . $exception->getMessage());
            $reported = true;
        }
        return $default;
    }
}
