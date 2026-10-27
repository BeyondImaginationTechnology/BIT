<?php
declare(strict_types=1);

require_once __DIR__ . '/../../beyond-phone/api/telecom-core.php';

try {
    $pdo = beyond_db();
    telecom_init_schema($pdo);

    $rawInput = file_get_contents('php://input');
    $jsonInput = json_decode((string)$rawInput, true);
    $payload = is_array($jsonInput) ? $jsonInput : $_POST;

    // Detect Telnyx Messaging v2 webhook structure (data.event_type = message.received)
    $telnyxPayload = is_array($payload['data']['payload'] ?? null) ? $payload['data']['payload'] : [];
    $fromRaw = (string)(
        $telnyxPayload['from']['phone_number']
        ?? $telnyxPayload['from']
        ?? $payload['From']
        ?? $payload['from']
        ?? '+14165558290'
    );
    $bodyRaw = trim((string)(
        $telnyxPayload['text']
        ?? $payload['Body']
        ?? $payload['body']
        ?? ''
    ));

    $from = telecom_normalize_e164($fromRaw);
    if ($from === '' || $bodyRaw === '') {
        telecom_reply(400, ['error' => 'Missing sender phone number or SMS body.']);
    }

    $extension = '';
    $cleanBody = $bodyRaw;
    if (preg_match('/^(?:[@#]|(?:ext|id)\s*[:#-]?\s*)(\d{4})\b[\s:,-]*(.*)$/is', $bodyRaw, $m)) {
        $extension = $m[1];
        $cleanBody = trim($m[2]) !== '' ? trim($m[2]) : $bodyRaw;
    }

    $targetLine = null;
    $routingMode = 'gateway_keyword';

    if ($extension !== '') {
        $targetLine = telecom_lookup_destination($pdo, $extension);
    }

    if (!is_array($targetLine)) {
        $session = telecom_match_gateway_session($pdo, $from);
        if (is_array($session)) {
            $targetLine = telecom_lookup_destination($pdo, (string)$session['virtual_number']);
            $routingMode = 'gateway_session';
        }
    }

    if (!is_array($targetLine)) {
        $stmt = $pdo->query("SELECT * FROM beyond_telecom_numbers WHERE user_id > 0 AND status = 'active' ORDER BY is_primary DESC, id ASC LIMIT 1");
        $targetLine = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : null;
        $routingMode = 'gateway_session';
    }

    if (!is_array($targetLine)) {
        telecom_reply(404, ['error' => 'No active Beyond Messages virtual inbox found to route incoming SMS.']);
    }

    $recipientUserId = (int)$targetLine['user_id'];
    $virtualE164 = (string)$targetLine['e164_number'];
    $ext = (string)$targetLine['extension'];

    telecom_bind_gateway_session($pdo, $from, $recipientUserId, $virtualE164, $ext, 'sms');

    $msgSid = 'SM' . bin2hex(random_bytes(10));
    $now = gmdate('Y-m-d H:i:s');
    $ins = $pdo->prepare("INSERT INTO beyond_telecom_messages (message_sid, sender_user_id, recipient_user_id, from_number, to_number, gateway_extension, routing_mode, direction, body, status, created_at) VALUES (?, 0, ?, ?, ?, ?, ?, 'inbound', ?, 'delivered', ?)");
    $ins->execute([
        $msgSid,
        $recipientUserId,
        $from,
        $virtualE164,
        $ext,
        $routingMode,
        $cleanBody,
        $now,
    ]);

    telecom_reply(200, [
        'status' => 'routed_to_inbox',
        'provider' => 'Telnyx',
        'gateway' => BEYOND_GATEWAY_E164,
        'message_sid' => $msgSid,
        'routing_mode' => $routingMode,
        'from' => $from,
        'virtual_number' => $virtualE164,
        'extension' => $ext,
    ]);
} catch (Throwable $e) {
    telecom_reply(500, ['error' => 'Telnyx SMS webhook error: ' . $e->getMessage()]);
}
