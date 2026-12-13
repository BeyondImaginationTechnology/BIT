<?php
declare(strict_types=1);

require_once __DIR__ . '/../../beyond-phone/api/telecom-core.php';

/**
 * Append a compact diagnostic line (no message bodies or secrets) so webhook
 * delivery problems are visible on the server.
 */
function sms_webhook_log(string $event, array $context = []): void
{
    $line = gmdate('Y-m-d H:i:s') . ' ' . $event . ($context ? ' ' . json_encode($context, JSON_UNESCAPED_SLASHES) : '');
    error_log('Beyond SMS webhook: ' . $line);
    $dir = '';
    for ($up = 3; $up <= 6; $up++) {
        $base = dirname(__DIR__, $up);
        if (is_dir($base . '/var/config')) {
            $dir = $base . '/var/log';
            break;
        }
    }
    if ($dir !== '' && (is_dir($dir) || @mkdir($dir, 0750, true))) {
        @file_put_contents($dir . '/sms-webhook.log', $line . "\n", FILE_APPEND | LOCK_EX);
    }
}

function sms_mask(string $number): string
{
    return strlen($number) > 6 ? substr($number, 0, 5) . '***' . substr($number, -2) : $number;
}

/** Owner inbox for texts that have no session or extension. */
function sms_fallback_target(PDO $pdo, string $gateway): ?array
{
    $configured = (int)telecom_config('sms_fallback_user_id', 0);
    if ($configured > 0) {
        return ['user_id' => $configured, 'e164_number' => $gateway, 'extension' => ''];
    }
    $owner = $pdo->prepare('SELECT user_id, extension FROM beyond_telecom_numbers WHERE e164_number = ? AND user_id > 0 ORDER BY id ASC LIMIT 1');
    $owner->execute([$gateway]);
    $row = $owner->fetch(PDO::FETCH_ASSOC);
    if (is_array($row)) {
        return ['user_id' => (int)$row['user_id'], 'e164_number' => $gateway, 'extension' => (string)($row['extension'] ?? '')];
    }
    $admin = $pdo->query("SELECT id FROM users WHERE role IN ('owner','super_admin','superadmin','admin') ORDER BY id ASC LIMIT 1");
    $adminId = (int)($admin ? $admin->fetchColumn() : 0);
    return $adminId > 0 ? ['user_id' => $adminId, 'e164_number' => $gateway, 'extension' => ''] : null;
}

$rawInput = (string)file_get_contents('php://input');
$timestamp = (string)($_SERVER['HTTP_TELNYX_TIMESTAMP'] ?? '');
$signature = base64_decode((string)($_SERVER['HTTP_TELNYX_SIGNATURE_ED25519'] ?? ''), true);
$publicKey = base64_decode(trim((string)telecom_config('telnyx_public_key')), true);
if (!function_exists('sodium_crypto_sign_verify_detached') || strlen((string)$publicKey) !== 32) {
    sms_webhook_log('verification_unavailable', ['sodium' => function_exists('sodium_crypto_sign_verify_detached'), 'key_len' => strlen((string)$publicKey)]);
    telecom_reply(503, ['error' => 'Telnyx webhook verification is unavailable.']);
}
if (!ctype_digit($timestamp) || abs(time() - (int)$timestamp) > 300
    || strlen((string)$signature) !== 64
    || !sodium_crypto_sign_verify_detached($signature, $timestamp . '|' . $rawInput, $publicKey)) {
    sms_webhook_log('invalid_signature', [
        'has_timestamp' => $timestamp !== '',
        'skew' => ctype_digit($timestamp) ? time() - (int)$timestamp : null,
        'sig_len' => strlen((string)$signature),
        'ua' => substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 60),
    ]);
    telecom_reply(401, ['error' => 'Invalid Telnyx webhook signature.']);
}

$event = json_decode($rawInput, true)['data'] ?? [];
$eventType = (string)($event['event_type'] ?? '');
if ($eventType !== 'message.received') {
    telecom_reply(200, ['status' => 'ignored_event']);
}
$message = $event['payload'] ?? [];
$from = trim((string)($message['from']['phone_number'] ?? ''));
$gateway = trim((string)($message['to'][0]['phone_number'] ?? ''));
$body = trim((string)($message['text'] ?? ''));
$providerId = (string)($message['id'] ?? '');
$media = is_array($message['media'] ?? null) ? $message['media'] : [];
if ($body === '' && $media !== []) {
    $body = '[Media message · ' . count($media) . ' attachment' . (count($media) === 1 ? '' : 's') . ']';
}

// Accept full E.164 numbers, short codes (Lyft, banks, 2FA) and alphanumeric sender IDs.
$validSender = preg_match('/^\+[1-9]\d{7,14}$/D', $from)
    || preg_match('/^\+?\d{3,8}$/D', $from)
    || preg_match('/^[A-Za-z0-9][A-Za-z0-9 ._-]{1,14}$/D', $from);
if (!$validSender || !preg_match('/^\+[1-9]\d{7,14}$/D', $gateway) || $providerId === '') {
    sms_webhook_log('invalid_payload', ['from' => sms_mask($from), 'to' => $gateway, 'has_id' => $providerId !== '', 'has_body' => $body !== '']);
    telecom_reply(400, ['error' => 'Missing SMS sender, destination or message ID.']);
}
if ($body === '') {
    $body = '[Empty message]';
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
    }
    if ((int)($target['user_id'] ?? 0) <= 0) {
        $sessions = $pdo->prepare("SELECT user_id, virtual_number, extension FROM beyond_telecom_sessions WHERE external_number = ? AND gateway_number = ? AND channel IN ('sms','both') ORDER BY last_activity_at DESC, id DESC");
        $sessions->execute([$from, $gateway]);
        $routes = $sessions->fetchAll(PDO::FETCH_ASSOC);
        if ($routes !== []) {
            // Multiple accounts: deliver to the most recently active conversation instead of dropping.
            $target = $routes[0];
            $target['e164_number'] = $target['virtual_number'];
            $mode = count(array_unique(array_column($routes, 'user_id'))) > 1 ? 'gateway_session_recent' : 'gateway_session';
        } elseif ($gateway !== $sharedGateway) {
            $target = telecom_lookup_destination($pdo, $gateway);
            $mode = 'direct_number';
        }
    }
    if ((int)($target['user_id'] ?? 0) <= 0) {
        // Never drop unextended / unknown-sender texts: deliver to the gateway owner inbox.
        $target = sms_fallback_target($pdo, $gateway);
        $mode = 'gateway_fallback';
    }
    if ((int)($target['user_id'] ?? 0) <= 0) {
        sms_webhook_log('no_fallback_owner', ['from' => sms_mask($from), 'to' => $gateway]);
        telecom_reply(500, ['error' => 'No inbox available for inbound SMS.']);
    }

    $insert = $pdo->prepare("INSERT INTO beyond_telecom_messages (message_sid, sender_user_id, recipient_user_id, from_number, to_number, gateway_extension, routing_mode, direction, body, status, created_at) VALUES (?, 0, ?, ?, ?, ?, ?, 'inbound', ?, 'delivered', ?)");
    try {
        $insert->execute([$sid, (int)$target['user_id'], $from, (string)($target['e164_number'] ?? $gateway), (string)($target['extension'] ?? ''), $mode, $body, gmdate('Y-m-d H:i:s')]);
    } catch (PDOException $e) {
        $existing->execute([$sid]);
        if ($existing->fetchColumn() === false) {
            throw $e;
        }
        telecom_reply(200, ['status' => 'already_received']);
    }
    telecom_notify_account($pdo, (int)$target['user_id'], 'sms');
    sms_webhook_log('stored', ['from' => sms_mask($from), 'to' => $gateway, 'mode' => $mode, 'user' => (int)$target['user_id']]);
    telecom_reply(200, ['status' => 'routed_to_inbox', 'message_sid' => $sid]);
} catch (Throwable $e) {
    sms_webhook_log('store_failed', ['error' => $e->getMessage()]);
    telecom_reply(500, ['error' => 'Could not store inbound SMS.']);
}
