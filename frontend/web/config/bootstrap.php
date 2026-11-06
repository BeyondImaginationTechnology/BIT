<?php
declare(strict_types=1);

$candidates = [
    dirname(__DIR__, 3) . '/lib/core/config/bootstrap.php',
    dirname(__DIR__, 2) . '/lib/core/config/bootstrap.php',
    dirname(__DIR__, 1) . '/lib/core/config/bootstrap.php',
    dirname(__DIR__, 2) . '/BIT/lib/core/config/bootstrap.php',
];
foreach ($candidates as $cand) {
    if (is_file($cand)) {
        require_once $cand;
        break;
    }
}
