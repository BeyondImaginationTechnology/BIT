<?php
declare(strict_types=1);

// Keep the public tracking URL inside the deployed web root while leaving the
// ingestion implementation in the shared backend API.
$tracker = dirname(__DIR__, 2) . '/backend/api/analytics/track.php';
if (!is_file($tracker)) {
    // Source-tree fallback for local web-root previews.
    $tracker = dirname(__DIR__, 4) . '/backend/api/analytics/track.php';
}
if (!is_file($tracker)) {
    http_response_code(503);
    header('Cache-Control: no-store, max-age=0');
    header('Content-Type: application/json; charset=utf-8');
    echo '{"ok":false,"error":"Analytics tracker unavailable"}';
    exit;
}

require $tracker;
