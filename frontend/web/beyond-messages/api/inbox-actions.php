<?php
declare(strict_types=1);

require_once __DIR__ . '/../../beyond-phone/api/telecom-core.php';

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
    $user = telecom_resolve_user($pdo, false);
    $userId = (int)$user['user_id'];
    if ($userId < 1) {
        telecom_reply(401, ['error' => 'Beyond ID sign-in is required.']);
    }

    $isSqlite = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
    if ($isSqlite) {
        $pdo->exec('CREATE TABLE IF NOT EXISTS beyond_sms_inbox_state (
            user_id INTEGER NOT NULL,
            thread_key TEXT NOT NULL,
            archived INTEGER NOT NULL DEFAULT 0,
            deleted_through_id INTEGER NOT NULL DEFAULT 0,
            PRIMARY KEY (user_id, thread_key)
        )');
    } else {
        $pdo->exec('CREATE TABLE IF NOT EXISTS beyond_sms_inbox_state (
            user_id INT UNSIGNED NOT NULL,
            thread_key VARCHAR(128) NOT NULL,
            archived TINYINT(1) NOT NULL DEFAULT 0,
            deleted_through_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            PRIMARY KEY (user_id, thread_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    }

    $read = $pdo->prepare('SELECT thread_key, archived, deleted_through_id FROM beyond_sms_inbox_state WHERE user_id = ?');
    if ($method === 'GET') {
        $read->execute([$userId]);
        $states = [];
        foreach ($read->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $states[(string)$row['thread_key']] = [
                'archived' => (bool)$row['archived'],
                'deleted_through_id' => (int)$row['deleted_through_id'],
            ];
        }
        telecom_reply(200, ['states' => (object)$states]);
    }

    $input = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($input)) {
        telecom_reply(400, ['error' => 'Invalid JSON body.']);
    }
    $action = (string)($input['action'] ?? '');
    $keys = $input['thread_keys'] ?? null;
    if (!in_array($action, ['archive', 'unarchive', 'delete'], true)
        || !is_array($keys) || count($keys) < 1 || count($keys) > 100) {
        telecom_reply(400, ['error' => 'Choose 1–100 conversations and a valid action.']);
    }

    $lines = array_column(telecom_user_numbers($pdo, $userId, false), 'e164_number');
    $validated = [];
    foreach ($keys as $key) {
        if (!is_string($key) || strlen($key) > 128) {
            telecom_reply(400, ['error' => 'Invalid conversation.']);
        }
        $parts = explode('|', $key, 2);
        if (count($parts) !== 2 || !in_array($parts[0], $lines, true)
            || !preg_match('/^[^\x00-\x1F|]{1,80}$/u', $parts[1])) {
            telecom_reply(400, ['error' => 'Conversation does not belong to an available line.']);
        }
        $validated[$key] = $parts;
    }

    $find = $pdo->prepare('SELECT archived, deleted_through_id FROM beyond_sms_inbox_state WHERE user_id = ? AND thread_key = ?');
    $maxMessage = $pdo->prepare('SELECT MAX(id) FROM beyond_telecom_messages WHERE
        (sender_user_id = ? AND from_number = ? AND to_number = ?)
        OR (recipient_user_id = ? AND to_number = ? AND from_number = ?)');
    $insert = $pdo->prepare('INSERT INTO beyond_sms_inbox_state (user_id, thread_key, archived, deleted_through_id) VALUES (?, ?, ?, ?)');
    $update = $pdo->prepare('UPDATE beyond_sms_inbox_state SET archived = ?, deleted_through_id = ? WHERE user_id = ? AND thread_key = ?');

    $pdo->beginTransaction();
    foreach ($validated as $key => [$line, $peer]) {
        $find->execute([$userId, $key]);
        $existing = $find->fetch(PDO::FETCH_ASSOC);
        $archived = $action === 'archive' ? 1 : ($action === 'unarchive' || $action === 'delete' ? 0 : (int)($existing['archived'] ?? 0));
        $cutoff = (int)($existing['deleted_through_id'] ?? 0);
        if ($action === 'delete') {
            $maxMessage->execute([$userId, $line, $peer, $userId, $line, $peer]);
            $cutoff = max($cutoff, (int)$maxMessage->fetchColumn());
        }
        if ($existing) {
            $update->execute([$archived, $cutoff, $userId, $key]);
        } else {
            $insert->execute([$userId, $key, $archived, $cutoff]);
        }
    }
    $pdo->commit();
    telecom_reply(200, ['updated' => count($validated)]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Beyond Messages inbox action failed: ' . $e->getMessage());
    telecom_reply(500, ['error' => 'Could not update conversations.']);
}
