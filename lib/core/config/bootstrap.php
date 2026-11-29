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

    $bitRoot = defined('BIT_ROOT') ? BIT_ROOT : dirname(__DIR__, 3);
    $candidates = [
        dirname($bitRoot) . DIRECTORY_SEPARATOR . 'var',
        $bitRoot . DIRECTORY_SEPARATOR . 'beyondimagination.co.technology' . DIRECTORY_SEPARATOR . 'var',
        dirname($bitRoot) . DIRECTORY_SEPARATOR . 'beyondimagination.co.technology' . DIRECTORY_SEPARATOR . 'var',
        $bitRoot . DIRECTORY_SEPARATOR . 'var',
        '/home/sites/42b/a/a9823859bb/beyondimagination.co.technology/var',
        '/home/sites/42b/a/a9823859bb/var',
    ];

    foreach ($candidates as $candidate) {
        if (is_dir($candidate) && (is_file($candidate . '/config/live.php') || is_file($candidate . '/db/beyond-os.sqlite'))) {
            return $candidate;
        }
    }

    foreach ($candidates as $candidate) {
        if (is_dir($candidate)) {
            return $candidate;
        }
    }

    if (defined('BIT_BACKEND') && is_dir(BIT_BACKEND)) {
        return BIT_BACKEND;
    }
    return $bitRoot . DIRECTORY_SEPARATOR . 'backend';
}

/** Keep the private storage layout stable for the lifetime of each request. */
function beyond_private_migration_lock(): void
{
    static $handle;
    if (is_resource($handle)) {
        return;
    }
    $directory = beyond_private_root() . '/tmp';
    if (!is_dir($directory) && !@mkdir($directory, 0777, true) && !is_dir($directory)) {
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
        return [];
    }
    $loaded = require $file;
    if (!is_array($loaded)) {
        return [];
    }
    $config = $loaded;
    if (isset($config['beyond_webs']) && is_array($config['beyond_webs'])) {
        $webs = $config['beyond_webs'];
        if (!getenv('BEYOND_WEBS_PROVISIONER_URL') && !empty($webs['provisioner_url'])) putenv('BEYOND_WEBS_PROVISIONER_URL=' . $webs['provisioner_url']);
        if (!getenv('BEYOND_WEBS_PROVISIONER_SECRET') && !empty($webs['provisioner_secret'])) putenv('BEYOND_WEBS_PROVISIONER_SECRET=' . $webs['provisioner_secret']);
        if (!getenv('BEYOND_WEBS_GATEWAY_ORIGIN') && !empty($webs['gateway_origin'])) putenv('BEYOND_WEBS_GATEWAY_ORIGIN=' . $webs['gateway_origin']);
        if (!getenv('BEYOND_WEBS_GATEWAY_TICKET_SECRET') && !empty($webs['gateway_ticket_secret'])) putenv('BEYOND_WEBS_GATEWAY_TICKET_SECRET=' . $webs['gateway_ticket_secret']);
        if (!getenv('BEYOND_WEBS_GATEWAY_SHARED_SECRET') && !empty($webs['gateway_shared_secret'])) putenv('BEYOND_WEBS_GATEWAY_SHARED_SECRET=' . $webs['gateway_shared_secret']);
        if (getenv('BEYOND_WEBS_START_ENABLED') === false && isset($webs['start_enabled'])) putenv('BEYOND_WEBS_START_ENABLED=' . ($webs['start_enabled'] ? 'true' : 'false'));
        if (getenv('BEYOND_WEBS_BILLING_ENABLED') === false && isset($webs['billing_enabled'])) putenv('BEYOND_WEBS_BILLING_ENABLED=' . ($webs['billing_enabled'] ? 'true' : 'false'));
        if (!getenv('BEYOND_WEBS_PROFILE_RATES_JSON') && !empty($webs['profile_rates_json'])) putenv('BEYOND_WEBS_PROFILE_RATES_JSON=' . $webs['profile_rates_json']);
    }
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

beyond_live_config();
