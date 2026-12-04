<?php
declare(strict_types=1);

/** Return cookie domain for sharing session across beyondimagination.co.technology subdomains */
function beyond_cookie_domain(): string
{
    $configuredDomain = strtolower(trim((string)getenv('BEYOND_SESSION_COOKIE_DOMAIN')));
    if ($configuredDomain !== '') {
        return $configuredDomain;
    }
    $requestHost = strtolower(preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')) ?? '');
    if ($requestHost === 'beyondimagination.co.technology' || str_ends_with($requestHost, '.beyondimagination.co.technology')) {
        return '.beyondimagination.co.technology';
    }
    return '';
}

/** Determine and create a private persistent sessions directory unaffected by OS tmp cleanups */
function beyond_session_save_path(): string
{
    $configuredPath = trim((string)getenv('BEYOND_SESSION_SAVE_PATH'));
    if ($configuredPath !== '' && is_dir($configuredPath) && is_writable($configuredPath)) {
        return $configuredPath;
    }

    $candidates = [
        dirname(__DIR__, 4) . '/var/sessions',
        dirname(__DIR__, 5) . '/var/sessions',
        dirname(__DIR__, 3) . '/backend/storage/sessions',
        sys_get_temp_dir() . '/beyond_sessions',
    ];

    foreach ($candidates as $candidate) {
        if (!is_dir($candidate)) {
            @mkdir($candidate, 0700, true);
        }
        if (is_dir($candidate) && is_writable($candidate)) {
            return $candidate;
        }
    }

    return '';
}

/** Shared Beyond ID session for all apps under the same host. */
function beyond_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    $cookieDomain = beyond_cookie_domain();
    $savePath = beyond_session_save_path();
    if ($savePath !== '') {
        @ini_set('session.save_path', $savePath);
        @session_save_path($savePath);
    }

    $thirtyDays = 2592000;
    session_name('BEYOND_ID');
    @ini_set('session.gc_maxlifetime', (string)$thirtyDays);
    @ini_set('session.gc_probability', '1');
    @ini_set('session.gc_divisor', '100');
    @ini_set('session.cookie_lifetime', (string)$thirtyDays);
    @ini_set('session.cookie_path', '/');
    if ($cookieDomain !== '') {
        @ini_set('session.cookie_domain', $cookieDomain);
    }
    @ini_set('session.cookie_secure', $secure ? '1' : '0');
    @ini_set('session.use_strict_mode', '1');
    @ini_set('session.use_only_cookies', '1');
    @ini_set('session.cookie_httponly', '1');
    @ini_set('session.cookie_samesite', 'Lax');

    @session_set_cookie_params([
        'lifetime' => $thirtyDays,
        'path' => '/',
        'domain' => $cookieDomain,
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    try {
        if (!@session_start()) {
            @session_id('');
            @session_start();
        }
    } catch (Throwable $e) {
        @session_id('');
        @session_start();
    }
}

beyond_start_session();

// Older Phone and Messages requests stored their guest ID as a signed-in user.
if (!empty($_SESSION['user_id']) && (
    (int)$_SESSION['user_id'] === (int)($_SESSION['guest_user_id'] ?? 0)
    || strcasecmp((string)($_SESSION['email'] ?? ''), 'guest@beyondimagination.co.technology') === 0
)) {
    unset($_SESSION['user_id'], $_SESSION['user'], $_SESSION['name'], $_SESSION['email'], $_SESSION['role']);
}
