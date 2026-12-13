<?php
declare(strict_types=1);

require_once __DIR__ . '/telecom-core.php';

/**
 * Beyond Phone inbound voice webhook.
 *
 * Telnyx Call Control (API v2) is event driven: the HTTP response body is ignored,
 * so every step is issued as a separate REST command:
 *   call.initiated    -> answer
 *   call.answered     -> smart-match caller ID, otherwise ask for a 4-digit extension
 *   call.gather.ended -> route to the extension (or re-prompt / hang up)
 *   call.hangup       -> close the call record
 *
 * Non-Telnyx requests (TeXML / legacy form posts / manual tests) keep the simple
 * one-shot behaviour at the bottom of this file.
 */

function voice_sid_for(string $callControlId): string
{
    return 'CA' . substr(sha1($callControlId), 0, 30);
}

function voice_cmd(string $callControlId, string $action, array $body = []): void
{
    $result = telecom_telnyx_dispatch('calls/' . rawurlencode($callControlId) . '/actions/' . $action, $body);
    if ($result === null || isset($result['errors'])) {
        error_log('Beyond Phone Telnyx command failed action=' . $action . ' response=' . json_encode($result));
    }
}

function voice_speak(string $callControlId, string $text, string $clientState = ''): void
{
    $body = ['payload' => $text, 'voice' => 'female', 'language' => 'en-US'];
    if ($clientState !== '') {
        $body['client_state'] = base64_encode($clientState);
    }
    voice_cmd($callControlId, 'speak', $body);
}

function voice_gather(string $callControlId, string $prompt, int $attempt): void
{
    voice_cmd($callControlId, 'gather_using_speak', [
        'payload' => $prompt,
        'voice' => 'female',
        'language' => 'en-US',
        'minimum_digits' => 1,
        'maximum_digits' => 4,
        'timeout_millis' => 10000,
        'valid_digits' => '0123456789',
        'client_state' => base64_encode('gather:' . $attempt),
    ]);
}

function voice_route_to_line(PDO $pdo, string $callControlId, string $from, array $line, string $routingMode): void
{
    $ext = (string)$line['extension'];
    $calleeUserId = (int)$line['user_id'];
    $virtualE164 = (string)$line['e164_number'];

    telecom_bind_gateway_session($pdo, $from, $calleeUserId, $virtualE164, $ext, 'voice');

    $callSid = voice_sid_for($callControlId);
    $ccidMarker = 'telnyx_ccid:' . $callControlId;
    $exists = $pdo->prepare('SELECT id FROM beyond_telecom_calls WHERE call_sid = ? LIMIT 1');
    $exists->execute([$callSid]);
    if (!$exists->fetchColumn()) {
        $ins = $pdo->prepare("INSERT INTO beyond_telecom_calls (call_sid, caller_user_id, callee_user_id, from_number, to_number, gateway_extension, routing_mode, status, duration_seconds, ice_candidates, notes, started_at) VALUES (?, 0, ?, ?, ?, ?, ?, 'ringing', 0, ?, ?, ?)");
        $ins->execute([
            $callSid,
            $calleeUserId,
            $from,
            $virtualE164,
            $ext,
            $routingMode,
            $ccidMarker,
            'Beyond Gateway ' . BEYOND_GATEWAY_DISPLAY . ' → EXT ' . $ext,
            gmdate('Y-m-d H:i:s'),
        ]);
    }

    $greeting = trim((string)($line['ivr_greeting'] ?? '')) ?: 'Connecting you now.';
    telecom_notify_user_alert(
        $pdo,
        $calleeUserId,
        'call_notifications',
        'phone',
        'Incoming Beyond Phone Call',
        'From ' . telecom_format_display($from) . ' → EXT ' . $ext,
        '/beyond-phone/'
    );
    voice_speak($callControlId, $greeting . ' Connecting you to extension ' . implode(' ', str_split($ext)) . '.', 'transfer_webrtc:' . $ext . ':' . $from);
}

function voice_is_outbound_call(PDO $pdo, string $callSid, array $telnyxData, string $clientState): bool
{
    if (($telnyxData['direction'] ?? '') === 'outgoing') {
        return true;
    }
    if (str_starts_with($clientState, 'outbound')) {
        return true;
    }
    $stmt = $pdo->prepare('SELECT routing_mode, caller_user_id FROM beyond_telecom_calls WHERE call_sid = ? LIMIT 1');
    $stmt->execute([$callSid]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (is_array($row)) {
        $mode = (string)($row['routing_mode'] ?? '');
        if ($mode === 'outbound_gateway' || $mode === 'outbound_webrtc' || (int)($row['caller_user_id'] ?? 0) > 0) {
            return true;
        }
    }
    return false;
}

try {
    $pdo = beyond_db();
    telecom_init_schema($pdo);

    $rawInput = file_get_contents('php://input');
    $jsonInput = json_decode((string)$rawInput, true);
    $payload = is_array($jsonInput) ? $jsonInput : $_POST;

    $eventType = (string)($payload['data']['event_type'] ?? '');
    $telnyxData = is_array($payload['data']['payload'] ?? null) ? $payload['data']['payload'] : [];
    $callControlId = (string)($telnyxData['call_control_id'] ?? '');

    // ---------------------------------------------------------------
    // Telnyx Call Control event flow
    // ---------------------------------------------------------------
    if ($eventType !== '' && $callControlId !== '') {
        $from = telecom_normalize_e164((string)($telnyxData['from'] ?? ''));
        $to = telecom_normalize_e164((string)($telnyxData['to'] ?? ''));
        $connectionId = (string)($telnyxData['connection_id'] ?? '');
        $webrtcConnId = trim((string)telecom_config('telnyx_webrtc_connection_id', BEYOND_TELNYX_DEFAULT_WEBRTC_CONNECTION_ID));
        $isWebRtcConn = ($webrtcConnId !== '' && $connectionId === $webrtcConnId);
        $callSid = voice_sid_for($callControlId);
        $clientState = '';
        if (!empty($telnyxData['client_state'])) {
            $clientState = (string)base64_decode((string)$telnyxData['client_state'], true);
        }

        // WebRTC credential-connection legs are controlled directly by the browser TelnyxRTC SDK;
        // do not issue Call Control IVR commands on them.
        if ($isWebRtcConn) {
            telecom_reply(200, ['ok' => true, 'event' => $eventType, 'handled_by' => 'webrtc_client']);
        }

        switch ($eventType) {
            case 'call.initiated':
                if (($telnyxData['direction'] ?? 'incoming') === 'incoming') {
                    voice_cmd($callControlId, 'answer');
                }
                break;

            case 'call.ringing':
                if (voice_is_outbound_call($pdo, $callSid, $telnyxData, $clientState)) {
                    $pdo->prepare('UPDATE beyond_telecom_calls SET status = ?, notes = ? WHERE call_sid = ? AND status IN (\'queued\', \'ringing\')')
                        ->execute(['ringing', 'Carrier ringing via Beyond West Gateway ' . BEYOND_GATEWAY_DISPLAY, $callSid]);
                }
                break;

            case 'call.answered':
                if (voice_is_outbound_call($pdo, $callSid, $telnyxData, $clientState)) {
                    $pdo->prepare('UPDATE beyond_telecom_calls SET status = ?, notes = ? WHERE call_sid = ?')
                        ->execute(['in_progress', 'Answered · Connected via Beyond West Gateway ' . BEYOND_GATEWAY_DISPLAY, $callSid]);
                } else {
                    $session = $from !== '' ? telecom_match_gateway_session($pdo, $from) : null;
                    $line = is_array($session) ? telecom_lookup_destination($pdo, (string)$session['virtual_number']) : null;
                    if (is_array($line)) {
                        voice_route_to_line($pdo, $callControlId, $from, $line, 'gateway_smart_match');
                    } elseif ($to !== '' && $to !== BEYOND_TOLLFREE_E164) {
                        $directLine = telecom_lookup_destination($pdo, $to) ?? telecom_lookup_destination($pdo, BEYOND_GATEWAY_E164);
                        if (is_array($directLine)) {
                            voice_route_to_line($pdo, $callControlId, $from, $directLine, 'direct_number');
                        } else {
                            voice_gather($callControlId, 'Welcome to Beyond Imagination Technology. For Customer Service, press 1. For Technical Support, press 2. Or enter your party\'s 4-digit extension.', 1);
                        }
                    } else {
                        voice_gather($callControlId, 'Welcome to Beyond Imagination Technology. For Customer Service, press 1. For Technical Support, press 2. Or enter your party\'s 4-digit extension.', 1);
                    }
                }
                break;

            case 'call.gather.ended':
                $digits = preg_replace('/\D+/', '', (string)($telnyxData['digits'] ?? '')) ?? '';
                $attempt = (int)substr($clientState, strlen('gather:'));
                if ($digits === '1' || $digits === '2') {
                    $digits = '0100'; // Route to customer service / main switchboard
                }
                $line = strlen($digits) === 4 ? telecom_lookup_destination($pdo, $digits) : null;
                if (is_array($line)) {
                    voice_route_to_line($pdo, $callControlId, $from, $line, 'gateway_extension');
                } elseif ($attempt < 3) {
                    voice_gather($callControlId, 'Sorry, that option was not recognized. Please press 1 for Customer Service, 2 for Technical Support, or enter a 4-digit extension.', $attempt + 1);
                } else {
                    voice_speak($callControlId, 'Sorry, we could not connect your call at this time. Goodbye.', 'goodbye');
                }
                break;

            case 'call.speak.ended':
                if ($clientState === 'goodbye') {
                    voice_cmd($callControlId, 'hangup');
                } elseif (str_starts_with($clientState, 'transfer_webrtc:') && (($telnyxData['status'] ?? '') !== 'call_hangup')) {
                    $sipUri = telecom_telnyx_webrtc_sip_uri();
                    if ($sipUri !== '') {
                        $parts = explode(':', $clientState, 3);
                        $callerForTransfer = (isset($parts[2]) && $parts[2] !== '') ? $parts[2] : ($from !== '' ? $from : BEYOND_GATEWAY_E164);
                        voice_cmd($callControlId, 'transfer', [
                            'to' => $sipUri,
                            'from' => $callerForTransfer,
                            'timeout_secs' => 35,
                        ]);
                    }
                }
                break;

            case 'call.hangup':
                $hangupCause = (string)($telnyxData['hangup_cause'] ?? '');
                $stmt = $pdo->prepare('SELECT status, started_at, notes, caller_user_id, callee_user_id FROM beyond_telecom_calls WHERE call_sid = ? LIMIT 1');
                $stmt->execute([$callSid]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if (is_array($row)) {
                    if (in_array($row['status'], ['completed', 'missed'], true)) break;
                    $started = strtotime((string)$row['started_at'] . ' UTC') ?: time();
                    $duration = max(0, time() - $started);
                    $final = ($row['status'] === 'in_progress') ? 'completed' : 'missed';
                    $notes = (string)$row['notes'];
                    if ($final === 'missed' && $hangupCause !== '') {
                        $notes = 'Call ended (' . $hangupCause . ') via Beyond West Gateway ' . BEYOND_GATEWAY_DISPLAY;
                    }
                    $update = $pdo->prepare('UPDATE beyond_telecom_calls SET status = ?, duration_seconds = ?, notes = ?, ended_at = ? WHERE call_sid = ? AND status = ?');
                    $update->execute([$final, $duration, $notes, gmdate('Y-m-d H:i:s'), $callSid, $row['status']]);
                    if ($update->rowCount() > 0 && $final === 'missed' && (int)$row['caller_user_id'] !== (int)$row['callee_user_id']) {
                        telecom_notify_account($pdo, (int)$row['callee_user_id'], 'call');
                    }
                }
                break;
        }

        telecom_reply(200, ['ok' => true, 'event' => $eventType]);
    }

    // ---------------------------------------------------------------
    // Non-Telnyx fallback (TeXML / manual tests / legacy form posts)
    // ---------------------------------------------------------------
    $from = telecom_normalize_e164((string)($payload['From'] ?? $payload['from'] ?? '+14165550199'));
    $digits = preg_replace('/\D+/', '', (string)($payload['Digits'] ?? $payload['extension'] ?? '')) ?? '';
    $format = strtolower((string)($_GET['format'] ?? $payload['format'] ?? 'json'));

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

    $isXml = in_array($format, ['twiml', 'xml', 'texml'], true);

    if (!is_array($targetLine)) {
        if ($isXml) {
            header('Content-Type: text/xml; charset=utf-8');
            echo '<?xml version="1.0" encoding="UTF-8"?><Response><Gather numDigits="4" timeout="8"><Say>Welcome to Beyond Phone. Please enter the 4 digit extension of the line you are trying to reach.</Say></Gather></Response>';
            exit;
        }
        telecom_reply(200, [
            'status' => 'gather_extension',
            'provider' => 'Beyond Gateway',
            'gateway' => BEYOND_GATEWAY_DISPLAY,
            'prompt' => 'Welcome to Beyond Phone. Please enter the 4-digit extension of the line you are trying to reach.',
        ]);
    }

    $ext = (string)$targetLine['extension'];
    $calleeUserId = (int)$targetLine['user_id'];
    $virtualE164 = (string)$targetLine['e164_number'];
    telecom_bind_gateway_session($pdo, $from, $calleeUserId, $virtualE164, $ext, 'voice');

    $callSid = 'CA' . bin2hex(random_bytes(10));
    $pdo->prepare("INSERT INTO beyond_telecom_calls (call_sid, caller_user_id, callee_user_id, from_number, to_number, gateway_extension, routing_mode, status, duration_seconds, notes, started_at) VALUES (?, 0, ?, ?, ?, ?, ?, 'ringing', 0, ?, ?)")
        ->execute([$callSid, $calleeUserId, $from, $virtualE164, $ext, $routingMode, 'Webhook routed via ' . BEYOND_GATEWAY_DISPLAY . ' → EXT ' . $ext, gmdate('Y-m-d H:i:s')]);

    if ($isXml) {
        header('Content-Type: text/xml; charset=utf-8');
        $greeting = htmlspecialchars((string)$targetLine['ivr_greeting'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
        echo '<?xml version="1.0" encoding="UTF-8"?><Response><Say>' . $greeting . '</Say></Response>';
        exit;
    }

    telecom_reply(200, [
        'status' => 'routed_to_webrtc_queue',
        'provider' => 'Beyond Gateway',
        'gateway' => BEYOND_GATEWAY_E164,
        'call_sid' => $callSid,
        'routing_mode' => $routingMode,
        'from' => $from,
        'virtual_number' => $virtualE164,
        'extension' => $ext,
        'greeting' => (string)$targetLine['ivr_greeting'],
    ]);
} catch (Throwable $e) {
    error_log('Beyond Phone voice webhook error: ' . $e->getMessage());
    // Always 200 so Telnyx does not retry-storm; the error is logged server-side.
    telecom_reply(200, ['ok' => false, 'error' => 'Voice webhook error: ' . $e->getMessage()]);
}
