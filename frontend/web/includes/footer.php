<?php
declare(strict_types=1);

$footerCandidates = [
    dirname(__DIR__, 3) . '/lib/core/includes/footer.php',
    dirname(__DIR__, 2) . '/lib/core/includes/footer.php',
    dirname(__DIR__) . '/lib/core/includes/footer.php',
    dirname(__DIR__, 2) . '/BIT/lib/core/includes/footer.php',
    dirname(__DIR__, 4) . '/lib/core/includes/footer.php',
];
$footerLoaded = false;
foreach ($footerCandidates as $cand) {
    if (is_file($cand)) { require_once $cand; $footerLoaded = true; break; }
}
if (!$footerLoaded && function_exists('bos_page_end')) {
    bos_page_end();
}
