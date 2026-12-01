<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/bootstrap.php';
$deployInclude = dirname(__DIR__, 4) . '/backend/server/lib/deployment.php';
if (!is_file($deployInclude)) $deployInclude = dirname(__DIR__, 2) . '/server/lib/deployment.php';
if (is_file($deployInclude)) require_once $deployInclude;

header('Content-Type: application/json; charset=utf-8');

$secret = (string)(getenv('BEYOND_GITHUB_WEBHOOK_SECRET') ?: '');
// Reject the previously published default even if it is still configured.
if ($secret === '' || hash_equals('67f2596b2391307cdf3961319fa1cb74870c70ca80ec45907e272a9ae12f328d', hash('sha256', $secret))) {
    http_response_code(503);
    echo json_encode(['ok' => false, 'error' => 'GitHub webhook is not configured']);
    exit;
}
$signature = (string)($_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? '');
if ($signature === '') {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Missing X-Hub-Signature-256 header']);
    exit;
}

$rawPayload = (string)file_get_contents('php://input');
$expected = 'sha256=' . hash_hmac('sha256', $rawPayload, $secret);
if (!hash_equals($expected, $signature)) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Invalid webhook signature']);
    exit;
}

$event = (string)($_SERVER['HTTP_X_GITHUB_EVENT'] ?? 'push');
if ($event === 'ping') {
    echo json_encode(['ok' => true, 'message' => 'GitHub webhook ping successful']);
    exit;
}

if (function_exists('beyond_queue_deployment')) {
    $result = beyond_queue_deployment([
        'id' => 0,
        'email' => 'github-webhook-push',
    ]);
    echo json_encode([
        'ok' => $result['ok'],
        'message' => $result['message'],
        'event' => $event,
    ]);
    exit;
}

echo json_encode(['ok' => false, 'error' => 'Deployment queue unavailable']);
