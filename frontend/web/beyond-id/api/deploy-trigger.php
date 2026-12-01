<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$token = trim((string)($_SERVER['HTTP_X_DEPLOY_TOKEN'] ?? $_GET['token'] ?? $_POST['token'] ?? ''));
$expectedToken = (string)(getenv('BEYOND_DEPLOY_TOKEN') ?: '');
// A previously published default must remain invalid even if configured explicitly.
if ($expectedToken !== '' && hash_equals('b1997efab0652bfab96f39bf175fe43ab03a5fd86ca779fad915f883dafebfdc', hash('sha256', $expectedToken))) {
    $expectedToken = '';
}

$isAdmin = !empty($_SESSION['user_id']) && in_array(strtolower((string)($_SESSION['role'] ?? '')), ['admin', 'super_admin'], true);
$hasValidToken = $expectedToken !== '' && $token !== '' && hash_equals($expectedToken, $token);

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

if ($action === 'clean' || $action === 'reset') {
    $paths = beyond_deployment_paths();
    @unlink($paths['queue']);
    @unlink($paths['processing']);
    if (is_file($paths['lock'])) {
        @unlink($paths['lock']);
    }
    $currentStatus = beyond_deployment_status();
    if (in_array((string)($currentStatus['result'] ?? ''), ['queued', 'running'], true)) {
        $currentStatus['result'] = 'cancelled';
        $currentStatus['message'] = 'Deployment queue reset.';
        $currentStatus['finished_at'] = gmdate(DATE_ATOM);
        beyond_deployment_write_json($paths['status'], $currentStatus);
    }
    echo json_encode([
        'ok' => true,
        'message' => 'Stale deployment queue and lock cleared.',
        'status' => beyond_deployment_public_status(beyond_deployment_status()),
        'queue_pending' => false,
        'worker_active' => false,
        'server_time' => gmdate(DATE_ATOM),
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($action === 'status') {
    $status = beyond_deployment_public_status(beyond_deployment_status());
    echo json_encode([
        'ok' => true,
        'message' => (string)$status['message'],
        'status' => $status,
        'queue_pending' => is_file(beyond_deployment_paths()['queue']),
        'worker_active' => is_file(beyond_deployment_paths()['processing']),
        'server_time' => gmdate(DATE_ATOM),
    ]);
    exit;
}

$requester = [
    'id' => (int)($_SESSION['user_id'] ?? 0),
    'email' => (string)($_SESSION['email'] ?? 'ios-one-click-app'),
];

if ($action === 'execute' || $action === 'run' || $action === 'sync') {
    $workerScript = dirname(__DIR__, 4) . '/backend/server/cron/deploy-worker.php';
    if (!is_file($workerScript)) $workerScript = dirname(__DIR__, 2) . '/server/cron/deploy-worker.php';
    if (!is_file($workerScript)) $workerScript = dirname(__DIR__, 3) . '/server/cron/deploy-worker.php';

    $paths = beyond_deployment_paths();
    if (!is_file($paths['queue']) && !is_file($paths['processing'])) {
        beyond_queue_deployment($requester);
    }

    $output = '';
    $exitCode = -1;
    if (function_exists('proc_open') && is_file($workerScript)) {
        $phpBin = is_executable('/usr/bin/php81') ? '/usr/bin/php81' : (is_executable('/usr/bin/php') ? '/usr/bin/php' : 'php');
        $env = $_ENV;
        if (function_exists('beyond_private_root')) { $env['BEYOND_VAR_PATH'] = beyond_private_root(); }
        $proc = @proc_open([$phpBin, $workerScript], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, dirname($workerScript), $env);
        if (is_resource($proc)) {
            $output = (string)stream_get_contents($pipes[1]) . (string)stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            $exitCode = proc_close($proc);
        }
    }

    $finalStatus = beyond_deployment_public_status(beyond_deployment_status());
    $isSuccess = ($finalStatus['result'] === 'success') || ($exitCode === 0);
    echo json_encode([
        'ok' => $isSuccess,
        'message' => $isSuccess ? (trim($output) !== '' ? trim($output) : 'Deployment completed successfully.') : ('Deployment exited with code ' . $exitCode),
        'worker_output' => $output,
        'exit_code' => $exitCode,
        'status' => $finalStatus,
        'server_time' => gmdate(DATE_ATOM),
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    exit;
}

try {
    $queued = beyond_queue_deployment($requester);
    $status = beyond_deployment_public_status(beyond_deployment_status());

    echo json_encode([
        'ok' => $queued['ok'],
        'message' => $queued['message'],
        'status' => $status,
        'server_time' => gmdate(DATE_ATOM),
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(200);
    echo json_encode([
        'ok' => false,
        'error' => $e->getMessage(),
        'file' => basename($e->getFile()) . ':' . $e->getLine()
    ]);
}
