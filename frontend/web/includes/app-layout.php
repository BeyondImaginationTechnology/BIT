<?php
declare(strict_types=1);

require_once __DIR__ . '/ecosystem.php';

$layoutCandidates = [
    dirname(__DIR__, 3) . '/lib/core/includes/app-layout.php',
    dirname(__DIR__, 2) . '/lib/core/includes/app-layout.php',
    dirname(__DIR__) . '/lib/core/includes/app-layout.php',
    dirname(__DIR__, 2) . '/BIT/lib/core/includes/app-layout.php',
];
foreach ($layoutCandidates as $cand) {
    if (is_file($cand)) { require_once $cand; break; }
}

if (!function_exists('e')) {
    function e(?string $value): string {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('beyond_url')) {
    function beyond_url(string $path = ''): string {
        return '/' . ltrim($path, '/');
    }
}

if (!function_exists('beyond_wallet')) {
    function beyond_wallet(): array {
        return ['balance' => 0.0, 'currency' => 'bit$'];
    }
}

if (!function_exists('beyond_nav_bootstrap')) {
    function beyond_nav_bootstrap(string $appName, ?array $wallet = null): array {
        return $wallet ?? ['balance' => 0.0, 'currency' => 'bit$'];
    }
}

if (!function_exists('beyond_app_bootstrap')) {
    function beyond_app_bootstrap(string $appName, bool $requireIdentity = false): array {
        return ['balance' => 0.0, 'currency' => 'bit$'];
    }
}

if (!function_exists('bos_page_start')) {
    function bos_page_start(string $app, string $title, string $description = ''): array {
        $GLOBALS['bos_page_app'] = $app;
        $wallet = function_exists('beyond_app_bootstrap') ? beyond_app_bootstrap($app) : ['balance' => 0.0];
        $isAdmin = strpos((string)($_SERVER['SCRIPT_NAME'] ?? ''), '/admin/') !== false;
        $reqPath = strtok((string)($_SERVER['REQUEST_URI'] ?? '/'), '?') ?: '/';
        $reqPath = preg_replace('#/index\.php$#i', '/', $reqPath) ?: '/';
        $isNoindex = $isAdmin || (bool)preg_match('#(?:/admin-[^/]+\.php$|/(?:checkout(?:-success)?|download|orders|create|redeem-bits|dashboard|assessment|certificate)\.php$)#i', $reqPath);
        $seoMeta = '';
        if ($isNoindex) {
            $seoMeta = '<meta name="robots" content="noindex, nofollow">';
        } else {
            $canonParams = [];
            foreach (['id', 'slug', 'course', 'lesson', 'book', 'chapter'] as $paramKey) {
                if (isset($_GET[$paramKey]) && is_scalar($_GET[$paramKey]) && trim((string)$_GET[$paramKey]) !== '') {
                    $canonParams[$paramKey] = trim((string)$_GET[$paramKey]);
                }
            }
            $canonQuery = $canonParams ? http_build_query($canonParams, '', '&', PHP_QUERY_RFC3986) : '';
            $canonicalUrl = 'https://beyondimagination.co.technology' . $reqPath . ($canonQuery !== '' ? '?' . $canonQuery : '');
            $ogImage = 'https://beyondimagination.co.technology/assets/icons/app-store/beyond-imagination.jpg';
            $seoMeta = '<link rel="canonical" href="' . e($canonicalUrl) . '">'
                . '<meta property="og:site_name" content="Beyond Imagination Technology">'
                . '<meta property="og:type" content="website">'
                . '<meta property="og:title" content="' . e($title) . ' | Beyond Imagination Technology">'
                . '<meta property="og:description" content="' . e($description) . '">'
                . '<meta property="og:url" content="' . e($canonicalUrl) . '">'
                . '<meta property="og:image" content="' . e($ogImage) . '">'
                . '<meta name="twitter:card" content="summary_large_image">'
                . '<meta name="twitter:site" content="@beyondimaginationtech">'
                . '<meta name="twitter:title" content="' . e($title) . ' | Beyond Imagination Technology">'
                . '<meta name="twitter:description" content="' . e($description) . '">'
                . '<meta name="twitter:image" content="' . e($ogImage) . '">';
        }
        echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="theme-color" content="' . ($isAdmin ? '#f4f6fb' : '#050817') . '"><title>' . e($title) . ' | Beyond Imagination Technology</title><meta name="description" content="' . e($description) . '">' . $seoMeta . '<link rel="manifest" href="' . e(beyond_url('manifest.webmanifest')) . '"><link rel="stylesheet" href="' . e(beyond_url('assets/css/bos-21.css?v=20261022-5')) . '"><link rel="stylesheet" href="' . e(beyond_url('assets/css/beyond-splash.css?v=20260828-1')) . '"><script src="' . e(beyond_url('assets/js/beyond-splash.js?v=20260904-1')) . '" defer></script>';
        if ($isAdmin) {
            echo '<link rel="stylesheet" href="' . e(beyond_url('assets/css/admin-light.css')) . '">';
        }
        echo '</head><body class="bos-page' . ($isAdmin ? ' bos-admin-light' : '') . '">';
        return $wallet;
    }
}

if (!function_exists('beyond_legal_links')) {
    function beyond_legal_links(string $app = 'Beyond OS'): void {
        echo '<nav class="app-legal-links" aria-label="Legal navigation">';
        echo '<a href="' . e(beyond_url('beyond-id/auth/terms.php')) . '">Terms</a>';
        echo '<a href="' . e(beyond_url('beyond-id/auth/privacy.php')) . '">Privacy</a>';
        echo '<a href="' . e(beyond_url('contact.php')) . '">Contact</a>';
        echo '</nav>';
    }
}

if (!function_exists('bos_page_end')) {
    function bos_page_end(): void {
        $app = (string)($GLOBALS['bos_page_app'] ?? 'Beyond OS');
        echo '<footer class="bos-legal-footer"><span>' . e($app) . ' · Beyond Imagination Technology</span>';
        beyond_legal_links($app);
        echo '</footer><style>.bos-legal-footer{width:min(1180px,calc(100% - 32px));margin:32px auto 0;padding:20px 0 calc(20px + env(safe-area-inset-bottom));border-top:1px solid var(--bos-line,#2a3148);display:flex;align-items:center;justify-content:space-between;gap:16px;color:var(--bos-muted,#9da6be);font:700 12px/1.4 Inter,system-ui,sans-serif}.app-legal-links{display:flex;gap:16px;flex-wrap:wrap}.app-legal-links a{color:inherit;text-decoration:none}.app-legal-links a:hover,.app-legal-links a:focus-visible{text-decoration:underline}@media(max-width:560px){.bos-legal-footer{width:min(100% - 22px,1180px);align-items:flex-start;flex-direction:column}.app-legal-links a{min-height:28px;display:inline-flex;align-items:center}}</style><script src="' . e(beyond_url('assets/js/pwa-install.js')) . '" defer></script><script src="' . e(beyond_url('assets/js/visitor-analytics.js')) . '" defer></script></body></html>';
    }
}
