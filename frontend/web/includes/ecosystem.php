<?php
declare(strict_types=1);

$bootstrapCandidates = [
    dirname(__DIR__, 3) . '/lib/core/config/bootstrap.php',
    dirname(__DIR__, 2) . '/lib/core/config/bootstrap.php',
    dirname(__DIR__) . '/lib/core/config/bootstrap.php',
    dirname(__DIR__, 2) . '/BIT/lib/core/config/bootstrap.php',
];
foreach ($bootstrapCandidates as $cand) {
    if (is_file($cand)) { require_once $cand; break; }
}

$ecoCandidates = [
    dirname(__DIR__, 3) . '/lib/core/includes/ecosystem.php',
    dirname(__DIR__, 2) . '/lib/core/includes/ecosystem.php',
    dirname(__DIR__) . '/lib/core/includes/ecosystem.php',
    dirname(__DIR__, 2) . '/BIT/lib/core/includes/ecosystem.php',
];
foreach ($ecoCandidates as $cand) {
    if (is_file($cand)) { require_once $cand; break; }
}
if (function_exists('beyond_live_config')) {
    beyond_live_config();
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

if (!function_exists('bos_page_end')) {
    function bos_page_end(): void {
        $app = (string)($GLOBALS['bos_page_app'] ?? 'Beyond OS');
        echo '<footer class="bos-legal-footer"><span>' . e($app) . ' · Beyond Imagination Technology</span><nav class="app-legal-links" aria-label="Beyond OS legal information"><a href="' . e(beyond_url('beyond-id/auth/privacy.php')) . '">Privacy</a><a href="' . e(beyond_url('beyond-id/auth/terms.php')) . '">Terms</a><a href="' . e(beyond_url('contact.php')) . '">Contact</a></nav></footer>';
        echo '<script src="' . e(beyond_url('assets/js/pwa-install.js')) . '" defer></script><script src="' . e(beyond_url('assets/js/visitor-analytics.js')) . '" defer></script></body></html>';
    }
}
