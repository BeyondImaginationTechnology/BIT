<?php
declare(strict_types=1);

require_once __DIR__ . '/telecom-core.php';

try {
    $pdo = beyond_db();
    telecom_init_schema($pdo);

    $rawInput = file_get_contents('php://input');
    $jsonInput = json_decode((string)$rawInput, true);
    $payload = is_array($jsonInput) ? $jsonInput : $_POST;

    // Detect Telnyx Call Control v2 webhook envelope
    $eventType = (string)($payload['data']['event_type'] ?? '');
    $telnyxData = is_array($payload['data']['payload'] ?? null) ? $payload['data']['payload'] : [];
    $callControlId = (string)($telnyxData['call_control_id'] ?? '');

    $from = telecom_normalize_e164((string)(
        $telnyxData['from']
        ?? $payload['From']
        ?? $payload['from']
        ?? '+14165550199'
    ));
    $to = telecom_normalize_e164((string)(
        $telnyxData['to']
        ?? $payload['To']
        ?? $payload['to']
        ?? BEYOND_GATEWAY_E164
    ));
    $digits = preg_replace('/\D+/', '', (string)(
        $telnyxData['digits']
        ?? $payload['Digits']
        ?? $payload['extension']
        ?? ''
    )) ?? '';

    $format = strtolower((string)($_GET['format'] ?? $payload['format'] ?? 'json'));

    if ($eventType === 'call.initiated' && $callControlId !== '') {
        telecom_telnyx_dispatch('calls/' . rawurlencode($callControlId) . '/actions/answer', []);
    }

    $targetLine = null;
    $routingMode = 'gateway_extension';

    if (strlen($digits) === 4) {
        $targetLine = telecom_lookup_destination($pdo, $digits);
    }

    if (!is_array($targetLine) && $from !== '') {
        $session = telecom_match_gateway_session($pdo, $from);
        if (is_array($session)) {
            $targetLine = telecom_lookup_destination($pdo, (string)$session['virtual_number']);
            $routingMode = 'gateway_smart_match';
        }
    }

    if (!is_array($targetLine)) {
        if ($callControlId !== '') {
            telecom_telnyx_dispatch('calls/' . rawurlencode($callControlId) . '/actions/gather_using_speak', [
                'language' => 'en-US',
                'voice' => 'female',
                'payload' => 'Welcome to Beyond Phone on Telnyx Gateway. Please enter the 4 digit extension of the line you are trying to reach.',
                'minimum_digits' => 4,
                'maximum_digits' => 4,
            ]);
        }

        if ($format === 'twiml' || $format === 'xml' || $format === 'texml') {
            header('Content-Type: text/xml; charset=utf-8');
            echo '<?xml version="1.0" encoding="UTF-8"?><Response><Gather numDigits="4" timeout="8"><Say>Welcome to Beyond Phone. Please enter the 4 digit extension of the line you are trying to reach.</Say></Gather></Response>';
            exit;
        }
        telecom_reply(200, [
            'status' => 'gather_extension',
            'provider' => 'Telnyx',
            'gateway' => BEYOND_GATEWAY_DISPLAY,
            'prompt' => 'Welcome to Beyond Phone. Please enter the 4-digit extension of the line you are trying to reach.',
        ]);
    }

    $callSid = 'CA' . bin2hex(random_bytes(10));
    $now = gmdate('Y-m-d H:i:s');
    $ext = (string)$targetLine['extension'];
    $calleeUserId = (int)$targetLine['user_id'];
    $virtualE164 = (string)$targetLine['e164_number'];

    telecom_bind_gateway_session($pdo, $from, $calleeUserId, $virtualE164, $ext, 'voice');

    $ins = $pdo->prepare("INSERT INTO beyond_telecom_calls (call_sid, caller_user_id, callee_user_id, from_number, to_number, gateway_extension, routing_mode, status, duration_seconds, notes, started_at) VALUES (?, 0, ?, ?, ?, ?, ?, 'ringing', 0, ?, ?)");
    $ins->execute([
        $callSid,
        $calleeUserId,
        $from,
        $virtualE164,
        $ext,
        $routingMode,
        'Telnyx Webhook routed via ' . BEYOND_GATEWAY_DISPLAY . ' → EXT ' . $ext,
        $now,
    ]);

    if ($callControlId !== '') {
        telecom_telnyx_dispatch('calls/' . rawurlencode($callControlId) . '/actions/speak', [
            'language' => 'en-US',
            'voice' => 'female',
            'payload' => (string)$targetLine['ivr_greeting'],
        ]);
    }

    if ($format === 'twiml' || $format === 'xml' || $format === 'texml') {
        header('Content-Type: text/xml; charset=utf-8');
        $greeting = htmlspecialchars((string)$targetLine['ivr_greeting'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
        echo '<?xml version="1.0" encoding="UTF-8"?><Response><Say>' . $greeting . '</Say><Dial><Client>beyond_ext_' . htmlspecialchars($ext, ENT_XML1, 'UTF-8') . '</Client></Dial></Response>';
        exit;
    }

    telecom_reply(200, [
        'status' => 'routed_to_webrtc_queue',
        'provider' => 'Telnyx',
        'gateway' => BEYOND_GATEWAY_E164,
        'call_sid' => $callSid,
        'routing_mode' => $routingMode,
        'from' => $from,
        'virtual_number' => $virtualE164,
        'extension' => $ext,
        'greeting' => (string)$targetLine['ivr_greeting'],
    ]);
} catch (Throwable $e) {
    telecom_reply(500, ['error' => 'Telnyx voice webhook routing error: ' . $e->getMessage()]);
}
