<?php
declare(strict_types=1);

require_once __DIR__ . '/../../beyond-phone/api/telecom-core.php';

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    telecom_reply(405, ['error' => 'Method not allowed.']);
}

function messages_normalize_channel(string $raw, string $routingMode = ''): string
{
    $c = strtolower(trim($raw));
    if (in_array($c, ['sms', 'whatsapp', 'ig_dm', 'fb_dm', 'beyond_dm'], true)) {
        return $c;
    }
    return match (strtolower(trim($routingMode))) {
        'whatsapp_cloud' => 'whatsapp',
        'meta_ig_dm' => 'ig_dm',
        'meta_fb_dm' => 'fb_dm',
        'beyond_dm' => 'beyond_dm',
        default => 'sms',
    };
}

function messages_meta_dispatch(string $channel, string $recipient, string $body): array
{
    if (!function_exists('curl_init')) {
        return ['dispatched' => false, 'status' => 'queued_setup', 'detail' => 'cURL unavailable; saved locally.'];
    }
    if ($channel === 'whatsapp') {
        $token = trim((string)telecom_config('whatsapp_token', ''));
        $phoneId = trim((string)telecom_config('whatsapp_phone_number_id', ''));
        if ($token === '' || $phoneId === '') {
            return ['dispatched' => false, 'status' => 'queued_setup', 'detail' => 'WhatsApp Cloud API credentials pending in live.php; message saved in inbox.'];
        }
        $url = 'https://graph.facebook.com/v23.0/' . rawurlencode($phoneId) . '/messages';
        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => ltrim(telecom_normalize_e164($recipient), '+'),
            'type' => 'text',
            'text' => ['body' => $body],
        ];
    } else {
        $token = trim((string)telecom_config('meta_page_token', ''));
        if ($token === '') {
            return ['dispatched' => false, 'status' => 'queued_setup', 'detail' => 'Meta Page token pending in live.php; DM saved in inbox.'];
        }
        $url = 'https://graph.facebook.com/v23.0/me/messages?access_token=' . rawurlencode($token);
        $payload = [
            'recipient' => ['id' => ltrim($recipient, '@')],
            'messaging_type' => 'RESPONSE',
            'message' => ['text' => $body],
        ];
    }
    $ch = curl_init($url);
    if ($ch === false) {
        return ['dispatched' => false, 'status' => 'queued_setup', 'detail' => 'HTTP init failed.'];
    }
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $token,
        ],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
    ]);
    $resp = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    if ($code >= 200 && $code < 300) {
        return ['dispatched' => true, 'status' => 'delivered', 'detail' => 'Delivered via Meta Cloud API.'];
    }
    $err = is_string($resp) ? (json_decode($resp, true)['error']['message'] ?? 'Meta API error') : 'Meta API error';
    return ['dispatched' => false, 'status' => 'failed', 'detail' => (string)$err];
}

function messages_parse_keyword_extension(string $body): array
{
    $trimmed = trim($body);
    // Match patterns like "@7810 Hello", "#7810 Hello", "EXT 7810 Hello", "ID 7810: Hello"
    if (preg_match('/^(?:[@#]|(?:ext|id)\s*[:#-]?\s*)(\d{4})\b[\s:,-]*(.*)$/is', $trimmed, $m)) {
        $cleanBody = trim($m[2]);
        return [
            'extension' => $m[1],
            'clean_body' => $cleanBody !== '' ? $cleanBody : $trimmed,
        ];
    }
    return ['extension' => '', 'clean_body' => $trimmed];
}

try {
    $pdo = beyond_db();
    telecom_init_schema($pdo);
    $user = telecom_resolve_user($pdo, false);
    $userId = (int)$user['user_id'];

    $pdo->exec($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite'
        ? 'CREATE TABLE IF NOT EXISTS beyond_sms_inbox_clear (user_id INTEGER PRIMARY KEY, deleted_through_id INTEGER NOT NULL DEFAULT 0)'
        : 'CREATE TABLE IF NOT EXISTS beyond_sms_inbox_clear (user_id INT UNSIGNED PRIMARY KEY, deleted_through_id BIGINT UNSIGNED NOT NULL DEFAULT 0) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    if ($method === 'GET') {
        $numbers = telecom_user_numbers($pdo, $userId, true);
        $userE164Map = [];
        foreach ($numbers as $n) {
            $userE164Map[$n['e164_number']] = $n;
        }

        $cutoffStmt = $pdo->prepare('SELECT deleted_through_id FROM beyond_sms_inbox_clear WHERE user_id = ?');
        $cutoffStmt->execute([$userId]);
        $cutoff = (int)$cutoffStmt->fetchColumn();
        $rows = array_reverse(array_filter(telecom_recent_messages($pdo, $userId, 300),
            static fn(array $row): bool => (int)$row['id'] > $cutoff
                || messages_normalize_channel((string)($row['channel'] ?? ''), (string)$row['routing_mode']) !== 'sms'));

        $threadsMap = [];
        $allMessages = [];

        foreach ($rows as $r) {
            $from = (string)$r['from_number'];
            $to = (string)$r['to_number'];
            $isOutbound = (int)$r['sender_user_id'] === $userId;
            $myLine = $isOutbound ? $from : (isset($userE164Map[$to]) ? $to : ($numbers[0]['e164_number'] ?? $to));
            $peerNumber = $isOutbound ? $to : $from;
            $threadKey = $myLine . '|' . $peerNumber;

            $msgChannel = messages_normalize_channel((string)($r['channel'] ?? ''), (string)$r['routing_mode']);
            $msgItem = [
                'id' => (int)$r['id'],
                'message_sid' => (string)$r['message_sid'],
                'thread_key' => $threadKey,
                'my_line' => $myLine,
                'my_line_formatted' => telecom_format_display($myLine),
                'peer_number' => $peerNumber,
                'peer_formatted' => ($msgChannel === 'sms' || $msgChannel === 'whatsapp') ? telecom_format_display($peerNumber) : $peerNumber,
                'from_number' => $from,
                'from_formatted' => telecom_format_display($from),
                'to_number' => $to,
                'to_formatted' => telecom_format_display($to),
                'gateway_extension' => (string)$r['gateway_extension'],
                'routing_mode' => (string)$r['routing_mode'],
                'channel' => $msgChannel,
                'direction' => $isOutbound ? 'outbound' : 'inbound',
                'body' => (string)$r['body'],
                'status' => (string)$r['status'],
                'created_at' => (string)$r['created_at'],
            ];

            $allMessages[] = $msgItem;

            $threadsMap[$threadKey] = [
                'thread_key' => $threadKey,
                'my_line' => $myLine,
                'my_line_formatted' => telecom_format_display($myLine),
                'my_extension' => $userE164Map[$myLine]['extension'] ?? '',
                'peer_number' => $peerNumber,
                'peer_formatted' => ($msgChannel === 'sms' || $msgChannel === 'whatsapp') ? telecom_format_display($peerNumber) : $peerNumber,
                'last_message' => (string)$r['body'],
                'last_direction' => $isOutbound ? 'outbound' : 'inbound',
                'routing_mode' => (string)$r['routing_mode'],
                'channel' => $msgChannel,
                'updated_at' => (string)$r['created_at'],
                'message_count' => isset($threadsMap[$threadKey]) ? $threadsMap[$threadKey]['message_count'] + 1 : 1,
            ];
        }

        $threads = array_values($threadsMap);
        usort($threads, static fn(array $a, array $b): int => strcmp($b['updated_at'], $a['updated_at']));

        telecom_reply(200, [
            'user' => $user,
            'gateway' => [
                'e164_number' => BEYOND_TOLLFREE_E164,
                'formatted_number' => BEYOND_TOLLFREE_DISPLAY,
                'sms_keyword_syntax' => '@<4-digit-ext> Your message (e.g. @7810 Hello)',
                'session_sticky_enabled' => true,
            ],
            'channels' => [
                'sms' => ['label' => 'SMS / MMS', 'status' => 'active'],
                'whatsapp' => ['label' => 'WhatsApp', 'status' => trim((string)telecom_config('whatsapp_token', '')) !== '' ? 'active' : 'ready_for_token'],
                'ig_dm' => ['label' => 'Instagram DM', 'status' => trim((string)telecom_config('meta_page_token', '')) !== '' ? 'active' : 'ready_for_token'],
                'fb_dm' => ['label' => 'Messenger', 'status' => trim((string)telecom_config('meta_page_token', '')) !== '' ? 'active' : 'ready_for_token'],
                'beyond_dm' => ['label' => 'Beyond DM', 'status' => 'active'],
            ],
            'area_codes' => telecom_area_codes(),
            'numbers' => $numbers,
            'threads' => $threads,
            'messages' => $allMessages,
        ]);
    }

    // POST actions
    $rawInput = file_get_contents('php://input');
    $input = json_decode((string)$rawInput, true);
    if (!is_array($input)) {
        $input = $_POST;
    }

    $action = trim((string)($input['action'] ?? ''));

    if ($action === 'clear_sms_inbox') {
        $maxStmt = $pdo->prepare("SELECT MAX(id) FROM beyond_telecom_messages WHERE
            (sender_user_id = ? OR recipient_user_id = ?)
            AND (LOWER(TRIM(channel)) = 'sms' OR channel IS NULL OR TRIM(channel) = '')");
        $maxStmt->execute([$userId, $userId]);
        $maxId = (int)$maxStmt->fetchColumn();
        $existingStmt = $pdo->prepare('SELECT deleted_through_id FROM beyond_sms_inbox_clear WHERE user_id = ?');
        $existingStmt->execute([$userId]);
        $existing = $existingStmt->fetchColumn();
        $cutoff = max($maxId, (int)$existing);
        if ($existing === false) {
            $stmt = $pdo->prepare('INSERT INTO beyond_sms_inbox_clear (user_id, deleted_through_id) VALUES (?, ?)');
            $stmt->execute([$userId, $cutoff]);
        } else {
            $stmt = $pdo->prepare('UPDATE beyond_sms_inbox_clear SET deleted_through_id = ? WHERE user_id = ?');
            $stmt->execute([$cutoff, $userId]);
        }
        telecom_reply(200, ['cleared_through_id' => $cutoff]);
    }

    if ($action === 'send_sms' || $action === 'send_message') {
        $numbers = telecom_user_numbers($pdo, $userId, true);
        $fromNumber = trim((string)($input['from_number'] ?? ''));
        $channel = messages_normalize_channel((string)($input['channel'] ?? 'sms'));
        $selectedLine = $numbers[0];
        if ($fromNumber === '') {
            foreach ($numbers as $n) {
                if ($n['e164_number'] === BEYOND_TOLLFREE_E164) {
                    $selectedLine = $n;
                    break;
                }
            }
        }
        foreach ($numbers as $n) {
            if ($n['e164_number'] === $fromNumber) {
                $selectedLine = $n;
                break;
            }
        }

        $rawTo = trim((string)($input['to_number'] ?? ''));
        $body = substr(trim((string)($input['body'] ?? '')), 0, 1200);
        if ($rawTo === '' || $body === '') {
            telecom_reply(400, ['error' => 'Recipient and message body are required.']);
        }

        $now = gmdate('Y-m-d H:i:s');
        $msgSid = 'SM' . bin2hex(random_bytes(10));

        if ($channel === 'beyond_dm') {
            $recipientUserId = 0;
            $peerHandle = $rawTo;
            try {
                $uStmt = $pdo->prepare('SELECT id, email, name FROM users WHERE LOWER(email) = LOWER(?) OR LOWER(name) = LOWER(?) OR id = ? LIMIT 1');
                $uStmt->execute([$rawTo, ltrim($rawTo, '@'), ctype_digit($rawTo) ? (int)$rawTo : 0]);
                $uRow = $uStmt->fetch(PDO::FETCH_ASSOC);
                if (is_array($uRow)) {
                    $recipientUserId = (int)$uRow['id'];
                    $peerHandle = (string)($uRow['email'] ?: $uRow['name']);
                }
            } catch (Throwable $e) {}
            $ins = $pdo->prepare("INSERT INTO beyond_telecom_messages (message_sid, sender_user_id, recipient_user_id, from_number, to_number, gateway_extension, routing_mode, channel, direction, body, status, created_at) VALUES (?, ?, ?, ?, ?, ?, 'beyond_dm', 'beyond_dm', 'outbound', ?, 'delivered', ?)");
            $ins->execute([$msgSid, $userId, $recipientUserId, $selectedLine['e164_number'], $peerHandle, $selectedLine['extension'], $body, $now]);
            telecom_reply(200, [
                'message' => 'Beyond DM delivered' . ($recipientUserId > 0 ? " to {$peerHandle}." : ' (saved in Beyond DM inbox).'),
                'channel' => 'beyond_dm',
                'thread_key' => $selectedLine['e164_number'] . '|' . $peerHandle,
                'peer_number' => $peerHandle,
            ]);
        }

        if (in_array($channel, ['whatsapp', 'ig_dm', 'fb_dm'], true)) {
            $peerTarget = ($channel === 'whatsapp') ? (telecom_normalize_e164($rawTo) ?: $rawTo) : $rawTo;
            $routingMode = match ($channel) {
                'whatsapp' => 'whatsapp_cloud',
                'ig_dm' => 'meta_ig_dm',
                default => 'meta_fb_dm',
            };
            $dispatch = messages_meta_dispatch($channel, $peerTarget, $body);
            $ins = $pdo->prepare("INSERT INTO beyond_telecom_messages (message_sid, sender_user_id, recipient_user_id, from_number, to_number, gateway_extension, routing_mode, channel, direction, body, status, created_at) VALUES (?, ?, 0, ?, ?, ?, ?, ?, 'outbound', ?, ?, ?)");
            $ins->execute([
                $msgSid,
                $userId,
                $selectedLine['e164_number'],
                $peerTarget,
                $selectedLine['extension'],
                $routingMode,
                $channel,
                $body,
                $dispatch['status'],
                $now,
            ]);
            telecom_reply(200, [
                'message' => $dispatch['detail'],
                'channel' => $channel,
                'thread_key' => $selectedLine['e164_number'] . '|' . $peerTarget,
                'peer_number' => $peerTarget,
            ]);
        }
        $digits = preg_replace('/\D+/', '', $rawTo) ?? '';
        $toE164 = telecom_normalize_e164($rawTo);
        if (in_array($toE164, ['+16135550100', '+16135550199'], true)) {
            telecom_reply(400, ['error' => 'This sample number or extension is no longer available.']);
        }
        $matchedInternal = strlen($digits) === 4 ? telecom_lookup_destination($pdo, $digits) : null;

        if (is_array($matchedInternal)) {
            $toE164 = (string)$matchedInternal['e164_number'];
            $recipientUserId = (int)$matchedInternal['user_id'];
            $ext = (string)$matchedInternal['extension'];

            $ins = $pdo->prepare("INSERT INTO beyond_telecom_messages (message_sid, sender_user_id, recipient_user_id, from_number, to_number, gateway_extension, routing_mode, direction, body, status, created_at) VALUES (?, ?, ?, ?, ?, ?, 'internal_network', 'outbound', ?, 'delivered', ?)");
            $ins->execute([
                $msgSid,
                $userId,
                $recipientUserId,
                $selectedLine['e164_number'],
                $toE164,
                $ext,
                $body,
                $now,
            ]);

            // If messaging system bot (0100 or 0199), generate instant automated reply
            if ($recipientUserId === 0) {
                $replySid = 'SM' . bin2hex(random_bytes(10));
                $replyBody = ($ext === '0100')
                    ? "Switchboard Operator [EXT 0100]: Your virtual line {$selectedLine['formatted_number']} (EXT {$selectedLine['extension']}) is active on Gateway " . BEYOND_GATEWAY_DISPLAY . ". Reply 'STATUS' anytime."
                    : "Echo Bot [EXT 0199] received your SMS ({$selectedLine['formatted_number']}): \"{$body}\" — Delivered in <12ms over Beyond Telecom Mesh.";
                $insReply = $pdo->prepare("INSERT INTO beyond_telecom_messages (message_sid, sender_user_id, recipient_user_id, from_number, to_number, gateway_extension, routing_mode, direction, body, status, created_at) VALUES (?, 0, ?, ?, ?, ?, 'internal_network', 'inbound', ?, 'delivered', ?)");
                $insReply->execute([
                    $replySid,
                    $userId,
                    $toE164,
                    $selectedLine['e164_number'],
                    $selectedLine['extension'],
                    $replyBody,
                    gmdate('Y-m-d H:i:s', time() + 1),
                ]);
            }

            telecom_reply(200, [
                'message' => 'SMS delivered via internal Beyond Telecom network.',
                'thread_key' => $selectedLine['e164_number'] . '|' . $toE164,
                'peer_number' => $toE164,
            ]);
        }

        // External recipient routed through Single Shared Gateway Number
        telecom_enforce_pstn_quota($pdo, $userId, 'sms');
        if (!preg_match('/^\+[1-9]\d{7,14}$/D', $toE164) || strlen($digits) === 4) {
            telecom_reply(400, ['error' => 'Invalid recipient phone number or 4-digit extension.']);
        }
        $messagingProfileId = trim((string)telecom_config('telnyx_messaging_profile_id', BEYOND_TELNYX_DEFAULT_MESSAGING_PROFILE_ID));
        $smsSender = BEYOND_TOLLFREE_E164;
        if (!empty($selectedLine['e164_number']) && in_array($selectedLine['e164_number'], [BEYOND_GATEWAY_E164, BEYOND_HEAD_OFFICE_E164, BEYOND_TOLLFREE_E164, BEYOND_CAN_EAST_PENDING_E164, BEYOND_US_EAST_E164], true)) {
            $smsSender = $selectedLine['e164_number'];
        }
        $dispatch = telecom_telnyx_dispatch('messages', array_filter([
            'from' => $smsSender,
            'to' => $toE164,
            'text' => $body,
            'messaging_profile_id' => $messagingProfileId !== '' ? $messagingProfileId : null,
        ]));
        if (empty($dispatch['data']['id'])) {
            telecom_reply(502, ['error' => 'Telnyx did not confirm the SMS. Check the conversation before retrying.']);
        }
        telecom_bind_gateway_session(
            $pdo,
            $toE164,
            $userId,
            $selectedLine['e164_number'],
            $selectedLine['extension'],
            'sms',
            $smsSender
        );

        $ins = $pdo->prepare("INSERT INTO beyond_telecom_messages (message_sid, sender_user_id, recipient_user_id, from_number, to_number, gateway_extension, routing_mode, direction, body, status, created_at) VALUES (?, ?, 0, ?, ?, ?, 'outbound_gateway', 'outbound', ?, 'queued', ?)");
        $ins->execute([
            $msgSid,
            $userId,
            $selectedLine['e164_number'],
            $toE164,
            $selectedLine['extension'],
            $body,
            $now,
        ]);

        telecom_reply(200, [
            'message' => 'SMS dispatched via Beyond Gateway ' . telecom_format_display($smsSender) . ' (Sticky reply session bound to EXT ' . $selectedLine['extension'] . ').',
            'thread_key' => $selectedLine['e164_number'] . '|' . $toE164,
            'peer_number' => $toE164,
        ]);
    }

    if ($action === 'simulate_incoming_sms') {
        $numbers = telecom_user_numbers($pdo, $userId, true);
        $externalSender = telecom_normalize_e164((string)($input['external_sender'] ?? '+14165558290'));
        if ($externalSender === '') {
            $externalSender = '+14165558290';
        }
        $rawBody = substr(trim((string)($input['body'] ?? '')), 0, 1200);
        if ($rawBody === '') {
            telecom_reply(400, ['error' => 'Enter a simulated incoming SMS body.']);
        }

        $parsed = messages_parse_keyword_extension($rawBody);
        $targetLine = null;
        $routingMode = 'gateway_keyword';

        if ($parsed['extension'] !== '') {
            foreach ($numbers as $n) {
                if ($n['extension'] === $parsed['extension']) {
                    $targetLine = $n;
                    break;
                }
            }
        }

        if ($targetLine === null) {
            $matchedSession = telecom_match_gateway_session($pdo, $externalSender);
            if (is_array($matchedSession)) {
                foreach ($numbers as $n) {
                    if ($n['e164_number'] === $matchedSession['virtual_number']) {
                        $targetLine = $n;
                        $routingMode = 'gateway_session';
                        break;
                    }
                }
            }
        }

        if ($targetLine === null) {
            $targetLine = $numbers[0];
            $routingMode = 'gateway_session';
        }

        $msgSid = 'SM' . bin2hex(random_bytes(10));
        $now = gmdate('Y-m-d H:i:s');
        $ins = $pdo->prepare("INSERT INTO beyond_telecom_messages (message_sid, sender_user_id, recipient_user_id, from_number, to_number, gateway_extension, routing_mode, direction, body, status, created_at) VALUES (?, 0, ?, ?, ?, ?, ?, 'inbound', ?, 'delivered', ?)");
        $ins->execute([
            $msgSid,
            $userId,
            $externalSender,
            $targetLine['e164_number'],
            $targetLine['extension'],
            $routingMode,
            $parsed['clean_body'],
            $now,
        ]);

        telecom_reply(200, [
            'message' => 'Incoming Gateway SMS routed to ' . $targetLine['formatted_number'] . ' (EXT ' . $targetLine['extension'] . ') via ' . $routingMode . '!',
            'thread_key' => $targetLine['e164_number'] . '|' . $externalSender,
        ]);
    }

    if ($action === 'generate_number') {
        if (!empty($user['is_guest'])) {
            telecom_reply(401, ['error' => 'Sign in with Beyond ID to manage phone lines.']);
        }
        $areaCode = trim((string)($input['area_code'] ?? '613'));
        $label = substr(trim((string)($input['label'] ?? 'SMS Inbox Line')), 0, 60) ?: 'SMS Line';
        $created = telecom_provision_number($pdo, $userId, $areaCode, $label, 'standard');
        telecom_reply(200, [
            'message' => 'Generated 10-digit SMS & Voice number ' . $created['formatted_number'] . ' (EXT ' . $created['extension'] . ').',
            'number' => $created,
            'numbers' => telecom_user_numbers($pdo, $userId, false),
        ]);
    }

    if ($action === 'attach_telnyx_messaging') {
        $apiKey = trim((string)telecom_config('telnyx_api_key', ''));
        $numberId = trim((string)telecom_config('telnyx_number_id', '3079018381228115730'));
        $profileId = trim((string)telecom_config('telnyx_messaging_profile_id', '4001a189-d4b1-4086-9845-936bdb0ec94c'));
        if ($apiKey === '' || !function_exists('curl_init')) {
            telecom_reply(400, ['error' => 'Telnyx API v2 key or cURL is unavailable.']);
        }
        $ch = curl_init('https://api.telnyx.com/v2/phone_numbers/' . rawurlencode($numberId) . '/messaging');
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => 'PATCH',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $apiKey,
            ],
            CURLOPT_POSTFIELDS => json_encode(['messaging_profile_id' => $profileId], JSON_UNESCAPED_SLASHES),
        ]);
        $resp = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        $decoded = is_string($resp) ? json_decode($resp, true) : null;
        if ($status >= 200 && $status < 300) {
            telecom_reply(200, ['message' => 'Attached Telnyx Messaging Profile beyond-messages to +1-236-482-0613!']);
        }
        $detail = $decoded['errors'][0]['detail'] ?? 'Telnyx rejected Messaging Profile attachment (check wallet balance / verification).';
        telecom_reply(400, ['error' => $detail]);
    }

    telecom_reply(400, ['error' => 'Unknown Beyond Messages SMS action.']);
} catch (Throwable $e) {
    error_log('Beyond Messages API error: ' . $e->getMessage());
    telecom_reply(500, ['error' => 'SMS routing engine encountered an error: ' . $e->getMessage()]);
}
