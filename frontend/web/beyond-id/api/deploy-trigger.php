<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$token = trim((string)($_SERVER['HTTP_X_DEPLOY_TOKEN'] ?? $_GET['token'] ?? $_POST['token'] ?? ''));
$expectedToken = getenv('BEYOND_DEPLOY_TOKEN') ?: 'beyond-startcp-deploy-2026';

$isAdmin = !empty($_SESSION['user_id']) && in_array(strtolower((string)($_SESSION['role'] ?? '')), ['admin', 'super_admin'], true);
$hasValidToken = $token !== '' && hash_equals($expectedToken, $token);

if (!$isAdmin && !$hasValidToken) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized deployment request. Provide X-Deploy-Token header or valid admin session.']);
    exit;
}

$deployInclude = dirname(__DIR__, 4) . '/backend/server/lib/deployment.php';
if (!is_file($deployInclude)) $deployInclude = dirname(__DIR__, 2) . '/server/lib/deployment.php';
if (!is_file($deployInclude)) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Deployment backend library unavailable.']);
    exit;
}
require_once $deployInclude;

$action = strtolower(trim((string)($_GET['action'] ?? $_POST['action'] ?? 'deploy')));

if ($action === 'status') {
    $status = beyond_deployment_public_status(beyond_deployment_status());
    echo json_encode([
        'ok' => true,
        'status' => $status,
    ]);
    exit;
}

$requester = [
    'id' => (int)($_SESSION['user_id'] ?? 0),
    'email' => (string)($_SESSION['email'] ?? 'ios-one-click-app'),
];

try {
    $queued = beyond_queue_deployment($requester);
    $status = beyond_deployment_public_status(beyond_deployment_status());

    echo json_encode([
        'ok' => $queued['ok'],
        'message' => $queued['message'],
        'status' => $status,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(200);
    echo json_encode([
        'ok' => false,
        'error' => $e->getMessage(),
        'file' => basename($e->getFile()) . ':' . $e->getLine()
    ]);
}
