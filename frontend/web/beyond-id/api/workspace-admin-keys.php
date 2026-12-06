<?php
declare(strict_types=1);

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

function workspace_b64url_encode(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function workspace_b64url_decode(string $data): string
{
    $pad = strlen($data) % 4;
    if ($pad > 0) {
        $data .= str_repeat('=', 4 - $pad);
    }
    $decoded = base64_decode(strtr($data, '-_', '+/'), true);
    return $decoded === false ? '' : $decoded;
}

function workspace_jwt_secret(): string
{
    $secret = trim((string)beyond_optional_config('security.jwt_secret', ''));
    if ($secret === '') {
        $secret = trim((string)getenv('BEYOND_JWT_SECRET'));
    }
    if ($secret === '') {
        $secret = hash('sha256', (string)beyond_optional_config('security.jaguar_nonce_secret', __FILE__));
    }
    return $secret;
}

function workspace_issue_token(int $userId, string $email): string
{
    $now = time();
    $header = workspace_b64url_encode((string)json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
    $payload = workspace_b64url_encode((string)json_encode([
        'sub' => $userId,
        'email' => $email,
        'purpose' => 'workspace_admin_keys',
        'iat' => $now,
        'exp' => $now + (86400 * 30),
    ]));
    $sig = workspace_b64url_encode(hash_hmac('sha256', $header . '.' . $payload, workspace_jwt_secret(), true));
    return $header . '.' . $payload . '.' . $sig;
}

function workspace_verify_token(string $token): ?array
{
    $parts = explode('.', trim($token));
    if (count($parts) !== 3) {
        return null;
    }
    [$header, $payload, $sig] = $parts;
    $expectedSig = workspace_b64url_encode(hash_hmac('sha256', $header . '.' . $payload, workspace_jwt_secret(), true));
    if (!hash_equals($expectedSig, $sig)) {
        return null;
    }
    $decoded = json_decode(workspace_b64url_decode($payload), true);
    if (!is_array($decoded)) {
        return null;
    }
    if (($decoded['purpose'] ?? '') !== 'workspace_admin_keys') {
        return null;
    }
    if ((int)($decoded['exp'] ?? 0) <= time() || (int)($decoded['sub'] ?? 0) <= 0) {
        return null;
    }
    return $decoded;
}

function workspace_bearer_token(): string
{
    $auth = (string)($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if ($auth === '' && function_exists('getallheaders')) {
        foreach (getallheaders() as $name => $value) {
            if (strtolower((string)$name) === 'authorization') {
                $auth = (string)$value;
                break;
            }
        }
    }
    if (preg_match('/^Bearer\s+(.+)$/i', trim($auth), $m)) {
        return trim($m[1]);
    }
    return '';
}

function workspace_is_admin_user(array $user): bool
{
    if (($user['status'] ?? 'active') !== 'active') {
        return false;
    }
    $email = strtolower(trim((string)($user['email'] ?? '')));
    if (in_array($email, ['rosiergreg@gmail.com', 'admin@beyondimagination.co.technology'], true)) {
        return true;
    }
    $role = strtolower(trim((string)($user['role'] ?? '')));
    return in_array($role, ['admin', 'super_admin'], true);
}

function workspace_admin_keys_payload(): array
{
    return [
        'gemini' => trim((string)beyond_optional_config('jaguar.gemini_api_key', '')),
        'nvidia' => trim((string)beyond_optional_config('jaguar.nvidia_api_key', '')),
        'jaguarToken' => trim((string)beyond_optional_config('jaguar.runtime_token', '')),
    ];
}

function workspace_user_summary(array $user): array
{
    $name = trim((string)($user['name'] ?? ''));
    if ($name === '') {
        $name = trim((string)($user['first_name'] ?? '') . ' ' . (string)($user['last_name'] ?? ''));
    }
    $email = strtolower(trim((string)($user['email'] ?? '')));
    $role = strtolower(trim((string)($user['role'] ?? 'user')));
    if (in_array($email, ['rosiergreg@gmail.com', 'admin@beyondimagination.co.technology'], true)) {
        $role = 'super_admin';
    }
    return [
        'id' => (int)$user['id'],
        'email' => (string)$user['email'],
        'name' => $name !== '' ? $name : (string)$user['email'],
        'role' => $role,
    ];
}

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));

if ($method === 'POST') {
    $contentType = strtolower((string)($_SERVER['CONTENT_TYPE'] ?? ''));
    if (!str_starts_with($contentType, 'application/json')) {
        http_response_code(415);
        echo json_encode(['ok' => false, 'error' => 'JSON requests only']);
        exit;
    }
    if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 16384) {
        http_response_code(413);
        echo json_encode(['ok' => false, 'error' => 'Request body is too large']);
        exit;
    }
    $data = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($data)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Invalid JSON']);
        exit;
    }

    $email = strtolower(trim((string)($data['email'] ?? '')));
    $password = (string)($data['password'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Valid email and password required']);
        exit;
    }

    $accountLimit = beyond_rate_limit_consume($pdo, 'api-login-account', $email, 5, 900, 900);
    $ipLimit = beyond_rate_limit_consume($pdo, 'api-login-ip', '', 30, 900, 1800);
    if (!$accountLimit['allowed'] || !$ipLimit['allowed']) {
        $retryAfter = max($accountLimit['retry_after'], $ipLimit['retry_after']);
        http_response_code(429);
        header('Retry-After: ' . $retryAfter);
        echo json_encode(['ok' => false, 'error' => 'Too many sign-in attempts. Try again later.', 'retry_after' => $retryAfter]);
        exit;
    }

    $stmt = $pdo->prepare('SELECT * FROM users WHERE email=? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    $valid = false;
    if ($user) {
        foreach (array_unique(array_filter([(string)($user['password_hash'] ?? ''), (string)($user['password'] ?? '')])) as $candidateHash) {
            if (password_verify($password, $candidateHash)) {
                $valid = true;
                break;
            }
        }
    }

    if (!$valid) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'error' => 'Invalid email or password']);
        exit;
    }
    if (($user['status'] ?? 'active') !== 'active') {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Account unavailable']);
        exit;
    }
    if (empty($user['email_verified']) && empty($user['email_verified_at']) && !empty($user['verification_token'])) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Email verification required']);
        exit;
    }

    $isAdmin = workspace_is_admin_user($user);

    beyond_rate_limit_clear($pdo, 'api-login-account', $email);
    try {
        $pdo->prepare('UPDATE users SET last_login_at=?, last_login_ip=? WHERE id=?')->execute([
            date('Y-m-d H:i:s'),
            $_SERVER['REMOTE_ADDR'] ?? null,
            (int)$user['id'],
        ]);
    } catch (Throwable $e) {
    }
    log_activity($pdo, (int)$user['id'], $isAdmin ? 'login_workspace_admin' : 'login_workspace_beyond_id');

    $token = workspace_issue_token((int)$user['id'], (string)$user['email']);
    echo json_encode([
        'ok' => true,
        'token' => $token,
        'is_admin' => $isAdmin,
        'user' => workspace_user_summary($user),
        'keys' => $isAdmin ? workspace_admin_keys_payload() : null,
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

if ($method === 'GET') {
    $userId = 0;
    $bearer = workspace_bearer_token();
    if ($bearer !== '') {
        $claims = workspace_verify_token($bearer);
        if ($claims === null) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'error' => 'Session expired or invalid. Please sign in again.']);
            exit;
        }
        $userId = (int)$claims['sub'];
    } elseif (!empty($_SESSION['user_id']) && beyond_refresh_browser_identity($pdo)) {
        $userId = (int)$_SESSION['user_id'];
    }

    if ($userId <= 0) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'error' => 'Authentication required']);
        exit;
    }

    $stmt = $pdo->prepare('SELECT * FROM users WHERE id=? LIMIT 1');
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || ($user['status'] ?? 'active') !== 'active') {
        http_response_code(401);
        echo json_encode(['ok' => false, 'error' => 'Account unavailable']);
        exit;
    }

    $isAdmin = workspace_is_admin_user($user);
    echo json_encode([
        'ok' => true,
        'is_admin' => $isAdmin,
        'user' => workspace_user_summary($user),
        'keys' => $isAdmin ? workspace_admin_keys_payload() : null,
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(405);
header('Allow: GET, POST, OPTIONS');
echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
