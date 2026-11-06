<?php
declare(strict_types=1);
$csFile = dirname(__DIR__, 3) . '/lib/core/includes/coming-soon-page.php';
if (!is_file($csFile)) $csFile = dirname(__DIR__) . '/includes/coming-soon-page.php';
if (is_file($csFile)) require_once $csFile;
bos_coming_soon_page('Beyond Skate', 'Skate culture, custom parks, challenges, and community features are still in development.');
