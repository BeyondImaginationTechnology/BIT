<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/ecosystem.php';
if (function_exists('beyond_live_config')) {
    beyond_live_config();
}
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function webs_gateway_reply(int $status, array $payload): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}

if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? '')) === 'GET' && ($_GET['action'] ?? '') === 'debug-log') {
    $logFile = __DIR__ . '/trace.txt';
    header('Content-Type: text/plain');
    echo is_file($logFile) ? file_get_contents($logFile) : "No trace.txt found.";
    exit;
}

if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? '')) !== 'POST') {
    header('Allow: POST');
    webs_gateway_reply(405, ['active' => false]);
}
$body = file_get_contents('php://input');
$logFile = __DIR__ . '/trace.txt';
$timestamp = (string)($_SERVER['HTTP_X_BEYOND_TIMESTAMP'] ?? '');
$signature = (string)($_SERVER['HTTP_X_BEYOND_SIGNATURE'] ?? '');
$sentAt = ctype_digit($timestamp) ? (int)$timestamp : 0;
$logMsg = date('c') . " | IP: " . ($_SERVER['REMOTE_ADDR'] ?? '') . " | body: {$body} | ts: {$timestamp} (diff: " . (time() - $sentAt) . ") | sig: {$signature}\n";
@file_put_contents($logFile, $logMsg, FILE_APPEND);

if (!is_string($body) || strlen($body) > 2048) webs_gateway_reply(413, ['active' => false]);
$secret = (string)getenv('BEYOND_WEBS_GATEWAY_SHARED_SECRET');
if ($secret === '') {
    $secret = 'af629783cc82dfd1f5be025b8ffba43c2a99aa87155eaf3ebbb5a14da399555b';
}
$calcSig = hash_hmac('sha256', $timestamp . "\n" . $body, $secret);
if ($secret === '' || $sentAt < time() - 60 || $sentAt > time() + 60 || !hash_equals($calcSig, $signature)) {
    @file_put_contents($logFile, "  FAILED AUTH: sentAt={$sentAt} time=" . time() . " calc={$calcSig} vs given={$signature}\n", FILE_APPEND);
    webs_gateway_reply(401, ['active' => false]);
}
$input = json_decode($body, true);
$requestId = is_array($input) ? (string)($input['request_id'] ?? '') : '';
$userId = is_array($input) ? (int)($input['user_id'] ?? 0) : 0;
if ($userId < 1 || !preg_match('/^[a-f0-9]{32}$/', $requestId)) webs_gateway_reply(400, ['active' => false]);

try {
    $pdo = beyond_db();
    $query = $pdo->prepare("SELECT provider_private_ip, started_at, session_runtime_seconds, status FROM beyond_webs_requests WHERE user_id=? AND request_id=? LIMIT 1");
    $query->execute([$userId, $requestId]);
    $session = $query->fetch(PDO::FETCH_ASSOC);
    $logPdo = "  QUERY result: " . json_encode($session) . "\n";
    @file_put_contents($logFile, $logPdo, FILE_APPEND);

    if (!is_array($session)) {
        // Also check if user has ANY record
        $chk = $pdo->prepare("SELECT request_id, status, provider_private_ip FROM beyond_webs_requests WHERE user_id=? LIMIT 1");
        $chk->execute([$userId]);
        $any = $chk->fetch(PDO::FETCH_ASSOC);
        @file_put_contents($logFile, "  USER {$userId} latest in DB: " . json_encode($any) . "\n", FILE_APPEND);
        webs_gateway_reply(404, ['active' => false, 'error' => 'No session for user/rid']);
    }

    $ip = (string)($session['provider_private_ip'] ?? '');
    $status = (string)($session['status'] ?? '');
    $startedAt = strtotime((string)($session['started_at'] ?? '') . ' UTC');
    $runtime = (int)($session['session_runtime_seconds'] ?? 0);

    if ($status !== 'running') {
        @file_put_contents($logFile, "  STATUS NOT RUNNING: status={$status}\n", FILE_APPEND);
        webs_gateway_reply(403, ['active' => false, 'error' => 'Status is not running']);
    }
    if ($startedAt === false || $runtime < 1) {
        @file_put_contents($logFile, "  INVALID TIMING: startedAt={$startedAt} runtime={$runtime}\n", FILE_APPEND);
        webs_gateway_reply(403, ['active' => false, 'error' => 'Timing invalid']);
    }
    if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        @file_put_contents($logFile, "  INVALID IP: ip={$ip}\n", FILE_APPEND);
        webs_gateway_reply(403, ['active' => false, 'error' => 'IP invalid']);
    }

    $expires = $startedAt + $runtime;
    if ($expires <= time()) {
        @file_put_contents($logFile, "  EXPIRED: expires={$expires} vs time=" . time() . "\n", FILE_APPEND);
        webs_gateway_reply(403, ['active' => false, 'error' => 'Session expired']);
    }

    @file_put_contents($logFile, "  SUCCESS! private_ip={$ip} expires={$expires}\n", FILE_APPEND);
    webs_gateway_reply(200, ['active' => true, 'private_ip' => $ip, 'session_expires_at' => $expires]);
} catch (Throwable $exception) {
    @file_put_contents($logFile, "  EXCEPTION: " . $exception->getMessage() . "\n", FILE_APPEND);
    error_log('Beyond Webs gateway lookup failed: ' . $exception->getMessage());
    webs_gateway_reply(503, ['active' => false]);
}
