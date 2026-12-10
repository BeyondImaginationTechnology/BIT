<?php
declare(strict_types=1);

require_once __DIR__ . '/telecom-core.php';

$authHeader = trim((string)($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? ''));
if (stripos($authHeader, 'Bearer ') !== 0) {
    telecom_reply(401, ['error' => 'Beyond ID sign-in is required.']);
}

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    telecom_reply(405, ['error' => 'Method not allowed.']);
}

try {
    $pdo = beyond_db();
    telecom_init_schema($pdo);
    $userId = (int)telecom_resolve_user($pdo, false)['user_id'];
    if ($userId < 1) {
        telecom_reply(401, ['error' => 'Beyond ID sign-in is required.']);
    }

    if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
        $pdo->exec('CREATE TABLE IF NOT EXISTS beyond_phone_line_preferences (
            user_id INTEGER PRIMARY KEY,
            primary_number TEXT NOT NULL
        )');
    } else {
        $pdo->exec('CREATE TABLE IF NOT EXISTS beyond_phone_line_preferences (
            user_id INT UNSIGNED NOT NULL PRIMARY KEY,
            primary_number VARCHAR(24) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    }

    $available = array_column(telecom_user_numbers($pdo, $userId, false), 'e164_number');
    $read = $pdo->prepare('SELECT primary_number FROM beyond_phone_line_preferences WHERE user_id = ?');
    $read->execute([$userId]);
    $current = (string)($read->fetchColumn() ?: '');

    if ($method === 'GET') {
        telecom_reply(200, ['primary_number' => in_array($current, $available, true) ? $current : '']);
    }

    $input = json_decode((string)file_get_contents('php://input'), true);
    $number = is_array($input) ? (string)($input['primary_number'] ?? '') : '';
    if (!in_array($number, $available, true)) {
        telecom_reply(400, ['error' => 'Choose a line available on this account.']);
    }

    if ($current === '') {
        $insert = $pdo->prepare('INSERT INTO beyond_phone_line_preferences (user_id, primary_number) VALUES (?, ?)');
        $insert->execute([$userId, $number]);
    } else {
        $update = $pdo->prepare('UPDATE beyond_phone_line_preferences SET primary_number = ? WHERE user_id = ?');
        $update->execute([$number, $userId]);
    }
    telecom_reply(200, ['primary_number' => $number]);
} catch (Throwable $e) {
    error_log('Beyond Phone line preference failed: ' . $e->getMessage());
    telecom_reply(500, ['error' => 'Could not update primary line.']);
}
