<?php
declare(strict_types=1);

$ecoFile = dirname(__DIR__) . '/includes/ecosystem.php';
if (is_file($ecoFile)) require_once $ecoFile;

$musicUrl = function_exists('beyond_url') ? beyond_url('beyond-music/') : '/beyond-music/';
header('Location: ' . $musicUrl, true, 302);
exit;
