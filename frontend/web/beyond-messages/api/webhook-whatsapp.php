<?php
declare(strict_types=1);

require_once __DIR__ . '/../../beyond-phone/api/telecom-core.php';

/**
 * Unified Meta Webhook for WhatsApp Business Cloud API, Instagram DMs, and Facebook Messenger.
 */
$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));

if ($method === 'GET') {
    $mode = (string)($_GET['hub_mode'] ?? $_GET['hub.mode'] ?? '');
    $token = (string)($_GET['hub_verify_token'] ?? $_GET['hub.verify_token'] ?? '');
    $challenge = (string)($_GET['hub_challenge'] ?? $_GET['hub.challenge'] ?? '');
    $expectedToken = trim((string)telecom_config('meta_verify_token', 'beyond-meta-verify'));
    if ($mode === 'subscribe' && $token !== '' && hash_equals($expectedToken, $token)) {
        header('Content-Type: text/plain; charset=utf-8');
        echo $challenge;
        exit;
    }
    telecom_reply(403, ['error' => 'Webhook verification failed.']);
}

if ($method !== 'POST') {
    telecom_reply(405, ['error' => 'Method not allowed.']);
}

try {
    $pdo = beyond_db();
    telecom_init_schema($pdo);

    $raw = file_get_contents('php://input');
    $payload = json_decode((string)$raw, true);
    if (!is_array($payload)) {
        telecom_reply(400, ['error' => 'Invalid JSON payload.']);
    }

    $objectType = strtolower((string)($payload['object'] ?? ''));
    $defaultTo = defined('BEYOND_GATEWAY_E164') ? BEYOND_GATEWAY_E164 : '+12364820613';
    $targetUserId = 1;
    $inserted = 0;

    foreach (($payload['entry'] ?? []) as $entry) {
        if (!is_array($entry)) continue;

        // 1. WhatsApp Business Cloud API
        foreach (($entry['changes'] ?? []) as $change) {
            $val = $change['value'] ?? [];
            foreach (($val['messages'] ?? []) as $msg) {
                $from = telecom_normalize_e164((string)($msg['from'] ?? '')) ?: (string)($msg['from'] ?? '');
                $body = trim((string)($msg['text']['body'] ?? $msg['button']['text'] ?? '[WhatsApp Media]'));
                $sid = 'WA-' . substr(preg_replace('/[^A-Za-z0-9_-]/', '', (string)($msg['id'] ?? bin2hex(random_bytes(8)))), 0, 36);
                if ($from === '' || $body === '') continue;

                $ins = $pdo->prepare("INSERT OR IGNORE INTO beyond_telecom_messages (message_sid, sender_user_id, recipient_user_id, from_number, to_number, gateway_extension, routing_mode, channel, direction, body, status, created_at) VALUES (?, 0, ?, ?, ?, '0613', 'whatsapp_cloud', 'whatsapp', 'inbound', ?, 'delivered', ?)");
                if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite') {
                    $ins = $pdo->prepare("INSERT IGNORE INTO beyond_telecom_messages (message_sid, sender_user_id, recipient_user_id, from_number, to_number, gateway_extension, routing_mode, channel, direction, body, status, created_at) VALUES (?, 0, ?, ?, ?, '0613', 'whatsapp_cloud', 'whatsapp', 'inbound', ?, 'delivered', ?)");
                }
                $ins->execute([$sid, $targetUserId, $from, $defaultTo, $body, gmdate('Y-m-d H:i:s')]);
                $inserted++;
            }
        }

        // 2. Instagram DM & Facebook Messenger
        foreach (($entry['messaging'] ?? []) as $event) {
            if (!empty($event['message']['is_echo'])) continue;
            $senderId = (string)($event['sender']['id'] ?? '');
            $body = trim((string)($event['message']['text'] ?? ''));
            if ($senderId === '' || $body === '') continue;
            $channel = ($objectType === 'instagram') ? 'ig_dm' : 'fb_dm';
            $routing = ($channel === 'ig_dm') ? 'meta_ig_dm' : 'meta_fb_dm';
            $sid = strtoupper($channel) . '-' . substr(preg_replace('/[^A-Za-z0-9_-]/', '', (string)($event['message']['mid'] ?? bin2hex(random_bytes(8)))), 0, 36);

            $ins = $pdo->prepare("INSERT OR IGNORE INTO beyond_telecom_messages (message_sid, sender_user_id, recipient_user_id, from_number, to_number, gateway_extension, routing_mode, channel, direction, body, status, created_at) VALUES (?, 0, ?, ?, ?, '0613', ?, ?, 'inbound', ?, 'delivered', ?)");
            if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite') {
                $ins = $pdo->prepare("INSERT IGNORE INTO beyond_telecom_messages (message_sid, sender_user_id, recipient_user_id, from_number, to_number, gateway_extension, routing_mode, channel, direction, body, status, created_at) VALUES (?, 0, ?, ?, ?, '0613', ?, ?, 'inbound', ?, 'delivered', ?)");
            }
            $ins->execute([$sid, $targetUserId, '@' . $senderId, $defaultTo, $routing, $channel, $body, gmdate('Y-m-d H:i:s')]);
            $inserted++;
        }
    }

    telecom_reply(200, ['ok' => true, 'inserted' => $inserted]);
} catch (Throwable $e) {
    error_log('WhatsApp/Meta webhook error: ' . $e->getMessage());
    telecom_reply(500, ['error' => 'Webhook processing failed.']);
}
