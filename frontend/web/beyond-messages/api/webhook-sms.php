<?php
declare(strict_types=1);

require_once __DIR__ . '/../../beyond-phone/api/telecom-core.php';

$rawInput = (string)file_get_contents('php://input');
$timestamp = (string)($_SERVER['HTTP_TELNYX_TIMESTAMP'] ?? '');
$signature = base64_decode((string)($_SERVER['HTTP_TELNYX_SIGNATURE_ED25519'] ?? ''), true);
$publicKey = base64_decode(trim((string)telecom_config('telnyx_public_key')), true);
if (!function_exists('sodium_crypto_sign_verify_detached') || strlen((string)$publicKey) !== 32) {
    telecom_reply(503, ['error' => 'Telnyx webhook verification is unavailable.']);
}
if (!ctype_digit($timestamp) || abs(time() - (int)$timestamp) > 300
    || strlen((string)$signature) !== 64
    || !sodium_crypto_sign_verify_detached($signature, $timestamp . '|' . $rawInput, $publicKey)) {
    telecom_reply(401, ['error' => 'Invalid Telnyx webhook signature.']);
}

$event = json_decode($rawInput, true)['data'] ?? [];
if (($event['event_type'] ?? '') !== 'message.received') {
    telecom_reply(200, ['status' => 'ignored_event']);
}
$message = $event['payload'] ?? [];
$from = (string)($message['from']['phone_number'] ?? '');
$gateway = (string)($message['to'][0]['phone_number'] ?? '');
$body = trim((string)($message['text'] ?? ''));
$providerId = (string)($message['id'] ?? '');
if (!preg_match('/^\+[1-9]\d{7,14}$/D', $from) || !preg_match('/^\+[1-9]\d{7,14}$/D', $gateway)
    || $body === '' || $providerId === '') {
    telecom_reply(400, ['error' => 'Missing SMS sender, destination, message ID or body.']);
}

try {
    $pdo = beyond_db();
    telecom_init_schema($pdo);
    $sid = 'SM' . substr(hash('sha256', $providerId), 0, 30);
    $existing = $pdo->prepare('SELECT id FROM beyond_telecom_messages WHERE message_sid = ?');
    $existing->execute([$sid]);
    if ($existing->fetchColumn() !== false) {
        telecom_reply(200, ['status' => 'already_received']);
    }

    $target = null;
    $mode = 'gateway_session';
    $sharedGateway = defined('BEYOND_HEAD_OFFICE_E164') ? BEYOND_HEAD_OFFICE_E164 : BEYOND_GATEWAY_E164;
    if ($gateway === $sharedGateway && preg_match('/^(?:[@#]|(?:ext|id)\s*[:#-]?\s*)(\d{4})\b[\s:,-]*(.*)$/is', $body, $parts)) {
        $target = telecom_lookup_destination($pdo, $parts[1]);
        $body = trim($parts[2]) !== '' ? trim($parts[2]) : $body;
        $mode = 'gateway_keyword';
    } else {
        $sessions = $pdo->prepare("SELECT user_id, virtual_number, extension FROM beyond_telecom_sessions WHERE external_number = ? AND gateway_number = ? AND channel = 'sms' ORDER BY last_activity_at DESC, id DESC");
        $sessions->execute([$from, $gateway]);
        $routes = $sessions->fetchAll(PDO::FETCH_ASSOC);
        $accounts = array_unique(array_column($routes, 'user_id'));
        if (count($accounts) > 1) {
            telecom_reply(200, ['status' => 'ambiguous_route']);
        }
        if ($routes !== []) {
            $target = $routes[0];
            $target['e164_number'] = $target['virtual_number'];
        } elseif ($gateway !== $sharedGateway) {
            $target = telecom_lookup_destination($pdo, $gateway);
            $mode = 'direct_number';
        }
    }

    if ((int)($target['user_id'] ?? 0) <= 0) {
        telecom_reply(200, ['status' => 'unrouted']);
    }

    $insert = $pdo->prepare("INSERT INTO beyond_telecom_messages (message_sid, sender_user_id, recipient_user_id, from_number, to_number, gateway_extension, routing_mode, direction, body, status, created_at) VALUES (?, 0, ?, ?, ?, ?, ?, 'inbound', ?, 'delivered', ?)");
    try {
        $insert->execute([$sid, (int)$target['user_id'], $from, $target['e164_number'], $target['extension'], $mode, $body, gmdate('Y-m-d H:i:s')]);
    } catch (PDOException $e) {
        $existing->execute([$sid]);
        if ($existing->fetchColumn() === false) {
            throw $e;
        }
        telecom_reply(200, ['status' => 'already_received']);
    }
    telecom_notify_account($pdo, (int)$target['user_id'], 'sms');
    telecom_reply(200, ['status' => 'routed_to_inbox', 'message_sid' => $sid]);
} catch (Throwable $e) {
    error_log('Beyond SMS webhook: ' . $e->getMessage());
    telecom_reply(500, ['error' => 'Could not store inbound SMS.']);
}
