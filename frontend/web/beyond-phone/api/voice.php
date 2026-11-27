<?php
declare(strict_types=1);

require_once __DIR__ . '/telecom-core.php';

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    telecom_reply(405, ['error' => 'Method not allowed.']);
}

try {
    $pdo = beyond_db();
    telecom_init_schema($pdo);
    $user = telecom_resolve_user($pdo, true);
    $userId = (int)$user['user_id'];

    if ($method === 'GET') {
        $numbers = telecom_user_numbers($pdo, $userId, true);
        $esims = telecom_user_esims($pdo, $userId, $numbers);

        // Auto-expire stale ringing calls older than 60 seconds
        $staleCutoff = gmdate('Y-m-d H:i:s', time() - 60);
        try {
            $pdo->prepare("UPDATE beyond_telecom_calls SET status = 'missed', ended_at = ? WHERE status IN ('ringing', 'queued') AND started_at < ?")
                ->execute([gmdate('Y-m-d H:i:s'), $staleCutoff]);
        } catch (Throwable $e) {}

        // Active calls
        $activeStmt = $pdo->prepare("SELECT * FROM beyond_telecom_calls WHERE (caller_user_id = ? OR callee_user_id = ?) AND status IN ('queued', 'ringing', 'in_progress') ORDER BY id DESC LIMIT 10");
        $activeStmt->execute([$userId, $userId]);
        $activeCalls = [];
        foreach ($activeStmt->fetchAll(PDO::FETCH_ASSOC) as $c) {
            $activeCalls[] = [
                'call_sid' => (string)$c['call_sid'],
                'caller_user_id' => (int)$c['caller_user_id'],
                'callee_user_id' => (int)$c['callee_user_id'],
                'from_number' => (string)$c['from_number'],
                'from_formatted' => telecom_format_display((string)$c['from_number']),
                'to_number' => (string)$c['to_number'],
                'to_formatted' => telecom_format_display((string)$c['to_number']),
                'gateway_extension' => (string)$c['gateway_extension'],
                'routing_mode' => (string)$c['routing_mode'],
                'status' => (string)$c['status'],
                'direction' => ((int)$c['callee_user_id'] === $userId && (int)$c['caller_user_id'] !== $userId) ? 'inbound' : 'outbound',
                'sdp_offer' => $c['sdp_offer'],
                'sdp_answer' => $c['sdp_answer'],
                'ice_candidates' => $c['ice_candidates'],
                'notes' => (string)$c['notes'],
                'started_at' => (string)$c['started_at'],
            ];
        }

        // Call history
        $histStmt = $pdo->prepare("SELECT * FROM beyond_telecom_calls WHERE caller_user_id = ? OR callee_user_id = ? ORDER BY id DESC LIMIT 40");
        $histStmt->execute([$userId, $userId]);
        $callHistory = [];
        foreach ($histStmt->fetchAll(PDO::FETCH_ASSOC) as $c) {
            $isInbound = ((int)$c['callee_user_id'] === $userId && (int)$c['caller_user_id'] !== $userId);
            $callHistory[] = [
                'id' => (int)$c['id'],
                'call_sid' => (string)$c['call_sid'],
                'from_number' => (string)$c['from_number'],
                'from_formatted' => telecom_format_display((string)$c['from_number']),
                'to_number' => (string)$c['to_number'],
                'to_formatted' => telecom_format_display((string)$c['to_number']),
                'gateway_extension' => (string)$c['gateway_extension'],
                'routing_mode' => (string)$c['routing_mode'],
                'direction' => $isInbound ? 'inbound' : 'outbound',
                'status' => (string)$c['status'],
                'duration_seconds' => (int)$c['duration_seconds'],
                'notes' => (string)$c['notes'],
                'started_at' => (string)$c['started_at'],
                'ended_at' => $c['ended_at'],
            ];
        }

        // Active gateway smart-matching sessions
        $sessStmt = $pdo->prepare("SELECT * FROM beyond_telecom_sessions WHERE user_id = ? ORDER BY last_activity_at DESC LIMIT 20");
        $sessStmt->execute([$userId]);
        $sessions = [];
        foreach ($sessStmt->fetchAll(PDO::FETCH_ASSOC) as $s) {
            $sessions[] = [
                'id' => (int)$s['id'],
                'gateway_number' => (string)$s['gateway_number'],
                'gateway_display' => BEYOND_GATEWAY_DISPLAY,
                'external_number' => (string)$s['external_number'],
                'external_formatted' => telecom_format_display((string)$s['external_number']),
                'virtual_number' => (string)$s['virtual_number'],
                'virtual_formatted' => telecom_format_display((string)$s['virtual_number']),
                'extension' => (string)$s['extension'],
                'channel' => (string)$s['channel'],
                'last_activity_at' => (string)$s['last_activity_at'],
            ];
        }

        // Contacts
        $contStmt = $pdo->prepare("SELECT * FROM beyond_telecom_contacts WHERE user_id = ? ORDER BY name ASC");
        $contStmt->execute([$userId]);
        $contacts = [];
        foreach ($contStmt->fetchAll(PDO::FETCH_ASSOC) as $ct) {
            $contacts[] = [
                'id' => (int)$ct['id'],
                'name' => (string)$ct['name'],
                'phone_number' => (string)$ct['phone_number'],
                'formatted_number' => telecom_format_display((string)$ct['phone_number']),
                'extension' => (string)$ct['extension'],
                'notes' => (string)$ct['notes'],
            ];
        }

        $megaKey = telecom_megaesim_key();
        $isAdmin = telecom_is_admin();

        telecom_reply(200, [
            'user' => $user,
            'is_admin' => $isAdmin,
            'gateway' => [
                'provider' => 'Beyond Carrier Switchboard',
                'server_region' => 'CAN/US West & Toll-Free',
                'e164_number' => BEYOND_GATEWAY_E164,
                'formatted_number' => BEYOND_GATEWAY_DISPLAY,
                'hyphen_number' => BEYOND_GATEWAY_HYPHEN,
                'tollfree_e164' => BEYOND_TOLLFREE_E164,
                'tollfree_formatted' => BEYOND_TOLLFREE_DISPLAY,
                'can_east_pending_e164' => BEYOND_CAN_EAST_PENDING_E164,
                'can_east_pending_formatted' => BEYOND_CAN_EAST_PENDING_DISPLAY,
                'status' => 'active',
                'architecture' => 'Beyond Gateway · Toll-Free +1 (833) 777-0504 · CAN/US West +1 (604) 258-6909 · CAN/US East +1 (613) 304-7810 (Pending Port)',
                'upcoming_regions' => ['CAN/US East +1 (613) 304-7810 (Pending Port)', 'US West', 'US East'],
                'voice_webhook_url' => 'https://beyondimagination.co.technology/beyond-phone/api/webhook-voice.php',
                'sms_webhook_url' => 'https://beyondimagination.co.technology/beyond-messages/api/webhook-sms.php',
                'concurrent_capacity' => 'Unlimited WebRTC Channels',
                'routing_modes' => [
                    'ivr_extension' => 'Outside caller dials ' . BEYOND_TOLLFREE_DISPLAY . ' or ' . BEYOND_GATEWAY_DISPLAY . ' and enters 4-digit extension',
                    'smart_match' => 'Outside caller ID is matched to active session queue automatically',
                    'internal_webrtc' => 'Direct app-to-app 10-digit E.164 or 4-digit extension HD WebRTC audio',
                ],
            ],
            'megaesim' => [
                'provider' => 'MegaEsim Reseller Console',
                'label' => 'BIT',
                'mode' => 'TEST (Sandbox eSIMs, No Charges)',
                'key_masked' => substr($megaKey, 0, 14) . '****************',
                'status' => 'active',
            ],
            'area_codes' => telecom_area_codes(),
            'numbers' => $numbers,
            'esim_catalogue' => telecom_megaesim_catalogue(),
            'esims' => $esims,
            'active_calls' => $activeCalls,
            'call_history' => $isAdmin ? $callHistory : [],
            'gateway_sessions' => $isAdmin ? $sessions : [],
            'contacts' => $contacts,
        ]);
    }

    // POST actions
    $rawInput = file_get_contents('php://input');
    $input = json_decode((string)$rawInput, true);
    if (!is_array($input)) {
        $input = $_POST;
    }

    $action = trim((string)($input['action'] ?? ''));

    if ($action === 'webrtc_token') {
        $tok = telecom_telnyx_webrtc_token($userId);
        if ($tok === null) {
            telecom_reply(503, ['error' => 'Telnyx WebRTC softphone token could not be issued.']);
        }
        telecom_reply(200, ['webrtc' => $tok]);
    }

    if ($action === 'update_call_status') {
        $callSid = trim((string)($input['call_sid'] ?? ''));
        $newStatus = trim((string)($input['status'] ?? ''));
        $notes = substr(trim((string)($input['notes'] ?? '')), 0, 240);
        if ($callSid === '' || !in_array($newStatus, ['ringing', 'in_progress', 'completed', 'missed'], true)) {
            telecom_reply(400, ['error' => 'Invalid call status update.']);
        }
        if ($notes !== '') {
            $pdo->prepare('UPDATE beyond_telecom_calls SET status = ?, notes = ? WHERE call_sid = ? AND (caller_user_id = ? OR callee_user_id = ?)')
                ->execute([$newStatus, $notes, $callSid, $userId, $userId]);
        } else {
            $pdo->prepare('UPDATE beyond_telecom_calls SET status = ? WHERE call_sid = ? AND (caller_user_id = ? OR callee_user_id = ?)')
                ->execute([$newStatus, $callSid, $userId, $userId]);
        }
        telecom_reply(200, ['ok' => true, 'call_sid' => $callSid, 'status' => $newStatus]);
    }

    if ($action === 'generate_number' || $action === 'create_number') {
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM beyond_telecom_numbers WHERE user_id = ? AND status = 'active'");
        $countStmt->execute([$userId]);
        if ((int)$countStmt->fetchColumn() >= 10) {
            telecom_reply(400, ['error' => 'Maximum of 10 active virtual numbers reached per account.']);
        }

        $areaCode = trim((string)($input['area_code'] ?? '236'));
        $label = substr(trim((string)($input['label'] ?? 'Business Line')), 0, 60) ?: 'Virtual Line';
        $lineType = in_array(($input['line_type'] ?? ''), ['standard', 'business', 'disposable'], true)
            ? (string)$input['line_type']
            : 'standard';
        $preferredSuffix = trim((string)($input['preferred_extension'] ?? $input['extension'] ?? ''));

        $created = telecom_provision_number($pdo, $userId, $areaCode, $label, $lineType, $preferredSuffix);
        telecom_reply(200, [
            'message' => 'Generated 10-digit virtual number ' . $created['formatted_number'] . ' (EXT ' . $created['extension'] . ') on Beyond Gateway ' . BEYOND_GATEWAY_DISPLAY . '.',
            'number' => $created,
            'numbers' => telecom_user_numbers($pdo, $userId, false),
        ]);
    }

    if ($action === 'provision_esim' || $action === 'order_esim') {
        $planCode = trim((string)($input['plan_code'] ?? 'mx_ca_us_5gb_30d'));
        $linkedNumber = trim((string)($input['linked_number'] ?? ''));
        $numbers = telecom_user_numbers($pdo, $userId, true);
        if ($linkedNumber === '' && !empty($numbers)) {
            $linkedNumber = $numbers[0]['e164_number'];
        }
        $esim = telecom_megaesim_provision($pdo, $userId, $planCode, $linkedNumber);
        telecom_reply(200, [
            'message' => 'Provisioned MegaEsim Data Plan (' . $esim['plan_name'] . ' · Order ' . $esim['order_id'] . ') via BIT Reseller Sandbox.',
            'esim' => $esim,
            'esims' => telecom_user_esims($pdo, $userId, $numbers),
        ]);
    }

    if ($action === 'set_primary_number') {
        $numberId = (int)($input['number_id'] ?? 0);
        $check = $pdo->prepare("SELECT id FROM beyond_telecom_numbers WHERE id = ? AND user_id = ? AND status = 'active' LIMIT 1");
        $check->execute([$numberId, $userId]);
        if (!$check->fetchColumn()) {
            telecom_reply(404, ['error' => 'Virtual line not found.']);
        }
        $pdo->prepare("UPDATE beyond_telecom_numbers SET is_primary = 0 WHERE user_id = ?")->execute([$userId]);
        $pdo->prepare("UPDATE beyond_telecom_numbers SET is_primary = 1 WHERE id = ? AND user_id = ?")->execute([$numberId, $userId]);
        telecom_reply(200, [
            'message' => 'Primary outbound line updated.',
            'numbers' => telecom_user_numbers($pdo, $userId, false),
        ]);
    }

    if ($action === 'update_line_settings') {
        $numberId = (int)($input['number_id'] ?? 0);
        $label = substr(trim((string)($input['label'] ?? 'Virtual Line')), 0, 60) ?: 'Virtual Line';
        $greeting = substr(trim((string)($input['ivr_greeting'] ?? '')), 0, 240) ?: 'Connecting your call.';
        $forwardMode = in_array(($input['forward_mode'] ?? ''), ['webrtc_queue', 'voicemail', 'auto_attendant'], true)
            ? (string)$input['forward_mode']
            : 'webrtc_queue';

        $upd = $pdo->prepare("UPDATE beyond_telecom_numbers SET label = ?, ivr_greeting = ?, forward_mode = ? WHERE id = ? AND user_id = ?");
        $upd->execute([$label, $greeting, $forwardMode, $numberId, $userId]);
        telecom_reply(200, [
            'message' => 'Virtual line routing & IVR settings saved.',
            'numbers' => telecom_user_numbers($pdo, $userId, false),
        ]);
    }

    if ($action === 'release_number') {
        $numberId = (int)($input['number_id'] ?? 0);
        $numbers = telecom_user_numbers($pdo, $userId, false);
        if (count($numbers) <= 1) {
            telecom_reply(400, ['error' => 'You must keep at least one active virtual number on your account.']);
        }
        $pdo->prepare("UPDATE beyond_telecom_numbers SET status = 'released', is_primary = 0 WHERE id = ? AND user_id = ?")->execute([$numberId, $userId]);
        $remaining = telecom_user_numbers($pdo, $userId, true);
        if (!empty($remaining) && !in_array(true, array_column($remaining, 'is_primary'), true)) {
            $pdo->prepare("UPDATE beyond_telecom_numbers SET is_primary = 1 WHERE id = ?")->execute([$remaining[0]['id']]);
        }
        telecom_reply(200, [
            'message' => 'Virtual number released from your pool.',
            'numbers' => telecom_user_numbers($pdo, $userId, true),
        ]);
    }

    if ($action === 'start_call') {
        $numbers = telecom_user_numbers($pdo, $userId, true);
        $fromNumber = trim((string)($input['from_number'] ?? ''));
        $selectedLine = $numbers[0];
        foreach ($numbers as $n) {
            if ($n['e164_number'] === $fromNumber || $n['is_primary']) {
                $selectedLine = $n;
                if ($n['e164_number'] === $fromNumber) {
                    break;
                }
            }
        }

        $rawTarget = trim((string)($input['to_number'] ?? ''));
        if ($rawTarget === '') {
            telecom_reply(400, ['error' => 'Enter a 10-digit number or 4-digit extension to dial.']);
        }

        $matchedInternal = telecom_lookup_destination($pdo, $rawTarget);
        $now = gmdate('Y-m-d H:i:s');
        $callSid = 'CA' . bin2hex(random_bytes(10));
        $sdpOffer = isset($input['sdp_offer']) ? (string)$input['sdp_offer'] : null;

        if (is_array($matchedInternal)) {
            $toE164 = (string)$matchedInternal['e164_number'];
            $calleeUserId = (int)$matchedInternal['user_id'];
            $ext = (string)$matchedInternal['extension'];
            $isSystemBot = ($calleeUserId === 0);
            $initialStatus = $isSystemBot ? 'in_progress' : 'ringing';
            $notes = $isSystemBot
                ? 'Connected to ' . $matchedInternal['label'] . ' (HD WebRTC Audio Bridge)'
                : 'Internal WebRTC call to EXT ' . $ext;

            $ins = $pdo->prepare("INSERT INTO beyond_telecom_calls (call_sid, caller_user_id, callee_user_id, from_number, to_number, gateway_extension, routing_mode, status, duration_seconds, sdp_offer, notes, started_at) VALUES (?, ?, ?, ?, ?, ?, 'internal_webrtc', ?, 0, ?, ?, ?)");
            $ins->execute([
                $callSid,
                $userId,
                $calleeUserId,
                $selectedLine['e164_number'],
                $toE164,
                $ext,
                $initialStatus,
                $sdpOffer,
                $notes,
                $now,
            ]);

            telecom_reply(200, [
                'message' => $notes,
                'call' => [
                    'call_sid' => $callSid,
                    'from_number' => $selectedLine['e164_number'],
                    'from_formatted' => $selectedLine['formatted_number'],
                    'to_number' => $toE164,
                    'to_formatted' => telecom_format_display($toE164),
                    'gateway_extension' => $ext,
                    'routing_mode' => 'internal_webrtc',
                    'status' => $initialStatus,
                    'duration_seconds' => 0,
                    'is_bot_line' => $isSystemBot,
                    'bot_greeting' => $isSystemBot
                        ? ($ext === '0100'
                            ? 'Welcome to the Beyond Phone Switchboard on Beyond Gateway ' . BEYOND_GATEWAY_DISPLAY . '. Your virtual line ' . $selectedLine['formatted_number'] . ' (Extension ' . $selectedLine['extension'] . ') is active and ready to route calls.'
                            : 'Beyond Echo Audio Test Line connected. Microphone and WebRTC audio streams are operating normally.')
                        : (string)$matchedInternal['ivr_greeting'],
                    'notes' => $notes,
                    'started_at' => $now,
                ],
            ]);
        }

        // External number routed via Beyond Vancouver Head Office Gateway (+1-604-258-6909)
        $toE164 = telecom_normalize_e164($rawTarget);
        if ($toE164 === '') {
            telecom_reply(400, ['error' => 'Invalid phone number or extension format.']);
        }

        telecom_bind_gateway_session(
            $pdo,
            $toE164,
            $userId,
            $selectedLine['e164_number'],
            $selectedLine['extension'],
            'voice'
        );

        $officeE164 = defined('BEYOND_HEAD_OFFICE_E164') ? BEYOND_HEAD_OFFICE_E164 : '+16042586909';
        $outboundCallerId = $officeE164;
        if (!empty($selectedLine['e164_number']) && in_array($selectedLine['e164_number'], ['+16042586909', '+12364820613', '+18337770504'], true)) {
            $outboundCallerId = $selectedLine['e164_number'];
        }

        $transport = trim((string)($input['transport'] ?? ''));
        if ($transport === 'webrtc_client') {
            $notes = 'Live 2-Way WebRTC via Beyond Vancouver Gateway (CAN West) ' . BEYOND_GATEWAY_DISPLAY . ' (EXT ' . $selectedLine['extension'] . ')';
            $ins = $pdo->prepare("INSERT INTO beyond_telecom_calls (call_sid, caller_user_id, callee_user_id, from_number, to_number, gateway_extension, routing_mode, status, duration_seconds, notes, started_at) VALUES (?, ?, 0, ?, ?, ?, 'outbound_webrtc', 'ringing', 0, ?, ?)");
            $ins->execute([
                $callSid,
                $userId,
                $outboundCallerId,
                $toE164,
                $selectedLine['extension'],
                $notes,
                $now,
            ]);
            telecom_reply(200, [
                'message' => $notes,
                'call' => [
                    'call_sid' => $callSid,
                    'from_number' => $outboundCallerId,
                    'from_formatted' => telecom_format_display($outboundCallerId),
                    'to_number' => $toE164,
                    'to_formatted' => telecom_format_display($toE164),
                    'gateway_extension' => $selectedLine['extension'],
                    'routing_mode' => 'outbound_webrtc',
                    'status' => 'ringing',
                    'duration_seconds' => 0,
                    'is_bot_line' => false,
                    'bot_greeting' => null,
                    'notes' => $notes,
                    'started_at' => $now,
                ],
            ]);
        }

        $connectionId = trim((string)telecom_config('telnyx_connection_id', BEYOND_TELNYX_DEFAULT_CONNECTION_ID));
        if ($connectionId === '') {
            telecom_reply(503, ['error' => 'Outbound calling is unavailable: Telnyx connection is not configured.']);
        }
        $telnyxCcid = '';
        $telnyxResp = telecom_telnyx_dispatch('calls', [
            'connection_id' => $connectionId,
            'to' => $toE164,
            'from' => $outboundCallerId,
            'timeout_secs' => 45,
            'client_state' => base64_encode('outbound:' . $userId),
        ]);
        if ($telnyxResp === null || isset($telnyxResp['errors'])) {
            $errDetail = (string)($telnyxResp['errors'][0]['detail'] ?? 'Telnyx carrier gateway rejected the call.');
            telecom_reply(502, ['error' => 'Beyond Vancouver Gateway call failed: ' . $errDetail]);
        }
        $telnyxCcid = (string)($telnyxResp['data']['call_control_id'] ?? '');
        if ($telnyxCcid === '') {
            telecom_reply(502, ['error' => 'Beyond Vancouver Gateway did not return a call control ID; the call was not placed.']);
        }
        $callSid = 'CA' . substr(sha1($telnyxCcid), 0, 30);

        $notes = 'Ringing via Beyond Vancouver Gateway (CAN West) ' . BEYOND_GATEWAY_DISPLAY . ' (EXT ' . $selectedLine['extension'] . ')';
        $ccidMarker = $telnyxCcid !== '' ? 'telnyx_ccid:' . $telnyxCcid : null;
        $ins = $pdo->prepare("INSERT INTO beyond_telecom_calls (call_sid, caller_user_id, callee_user_id, from_number, to_number, gateway_extension, routing_mode, status, duration_seconds, sdp_offer, ice_candidates, notes, started_at) VALUES (?, ?, 0, ?, ?, ?, 'outbound_gateway', 'ringing', 0, ?, ?, ?, ?)");
        $ins->execute([
            $callSid,
            $userId,
            $outboundCallerId,
            $toE164,
            $selectedLine['extension'],
            $sdpOffer,
            $ccidMarker,
            $notes,
            $now,
        ]);

        telecom_reply(200, [
            'message' => $notes,
            'call' => [
                'call_sid' => $callSid,
                'from_number' => $outboundCallerId,
                'from_formatted' => telecom_format_display($outboundCallerId),
                'to_number' => $toE164,
                'to_formatted' => telecom_format_display($toE164),
                'gateway_extension' => $selectedLine['extension'],
                'routing_mode' => 'outbound_gateway',
                'status' => 'ringing',
                'duration_seconds' => 0,
                'is_bot_line' => false,
                'bot_greeting' => null,
                'notes' => $notes,
                'started_at' => $now,
            ],
        ]);
    }

    if ($action === 'simulate_gateway_call') {
        if (!telecom_is_admin()) {
            telecom_reply(403, ['error' => 'Administrator access required for gateway switchboard simulation.']);
        }
        $numbers = telecom_user_numbers($pdo, $userId, true);
        $externalCaller = telecom_normalize_e164((string)($input['external_caller'] ?? '+14165558290'));
        if ($externalCaller === '') {
            $externalCaller = '+14165558290';
        }
        $routingType = (string)($input['routing_type'] ?? 'gateway_extension');
        $targetExt = preg_replace('/\D+/', '', (string)($input['extension'] ?? '')) ?? '';

        $targetLine = $numbers[0];
        if ($routingType === 'gateway_smart_match') {
            $matchedSession = telecom_match_gateway_session($pdo, $externalCaller);
            if (is_array($matchedSession)) {
                foreach ($numbers as $n) {
                    if ($n['e164_number'] === $matchedSession['virtual_number']) {
                        $targetLine = $n;
                        break;
                    }
                }
            }
        } elseif ($targetExt !== '') {
            foreach ($numbers as $n) {
                if ($n['extension'] === $targetExt) {
                    $targetLine = $n;
                    break;
                }
            }
        }

        telecom_bind_gateway_session(
            $pdo,
            $externalCaller,
            $userId,
            $targetLine['e164_number'],
            $targetLine['extension'],
            'voice'
        );

        $now = gmdate('Y-m-d H:i:s');
        $callSid = 'CA' . bin2hex(random_bytes(10));
        $modeLabel = ($routingType === 'gateway_smart_match')
            ? 'Smart Session Match on Telnyx ' . BEYOND_GATEWAY_DISPLAY . ' → EXT ' . $targetLine['extension']
            : 'Outside Caller dialed Telnyx ' . BEYOND_GATEWAY_DISPLAY . ' + entered EXT ' . $targetLine['extension'];

        $ins = $pdo->prepare("INSERT INTO beyond_telecom_calls (call_sid, caller_user_id, callee_user_id, from_number, to_number, gateway_extension, routing_mode, status, duration_seconds, notes, started_at) VALUES (?, 0, ?, ?, ?, ?, ?, 'ringing', 0, ?, ?)");
        $ins->execute([
            $callSid,
            $userId,
            $externalCaller,
            $targetLine['e164_number'],
            $targetLine['extension'],
            $routingType === 'gateway_smart_match' ? 'gateway_smart_match' : 'gateway_extension',
            $modeLabel,
            $now,
        ]);

        telecom_reply(200, [
            'message' => 'Incoming Beyond Gateway call ringing on ' . $targetLine['formatted_number'] . ' (EXT ' . $targetLine['extension'] . ')!',
            'call' => [
                'call_sid' => $callSid,
                'from_number' => $externalCaller,
                'from_formatted' => telecom_format_display($externalCaller),
                'to_number' => $targetLine['e164_number'],
                'to_formatted' => $targetLine['formatted_number'],
                'gateway_extension' => $targetLine['extension'],
                'routing_mode' => $routingType === 'gateway_smart_match' ? 'gateway_smart_match' : 'gateway_extension',
                'status' => 'ringing',
                'direction' => 'inbound',
                'notes' => $modeLabel,
                'started_at' => $now,
            ],
        ]);
    }

    if ($action === 'answer_call') {
        $callSid = trim((string)($input['call_sid'] ?? ''));
        $sdpAnswer = isset($input['sdp_answer']) ? (string)$input['sdp_answer'] : null;
        $upd = $pdo->prepare("UPDATE beyond_telecom_calls SET status = 'in_progress', sdp_answer = COALESCE(?, sdp_answer) WHERE call_sid = ? AND (callee_user_id = ? OR caller_user_id = ?)");
        $upd->execute([$sdpAnswer, $callSid, $userId, $userId]);
        telecom_reply(200, ['message' => 'Call bridged via WebRTC.', 'call_sid' => $callSid, 'status' => 'in_progress']);
    }

    if ($action === 'signal_webrtc') {
        $callSid = trim((string)($input['call_sid'] ?? ''));
        $sdpOffer = isset($input['sdp_offer']) ? (string)$input['sdp_offer'] : null;
        $sdpAnswer = isset($input['sdp_answer']) ? (string)$input['sdp_answer'] : null;
        $ice = isset($input['ice_candidates']) ? (string)$input['ice_candidates'] : null;

        $upd = $pdo->prepare("UPDATE beyond_telecom_calls SET sdp_offer = COALESCE(?, sdp_offer), sdp_answer = COALESCE(?, sdp_answer), ice_candidates = COALESCE(?, ice_candidates) WHERE call_sid = ? AND (caller_user_id = ? OR callee_user_id = ?)");
        $upd->execute([$sdpOffer, $sdpAnswer, $ice, $callSid, $userId, $userId]);
        telecom_reply(200, ['message' => 'WebRTC signaling frame synced.', 'call_sid' => $callSid]);
    }

    if ($action === 'end_call') {
        $callSid = trim((string)($input['call_sid'] ?? ''));
        $duration = max(0, (int)($input['duration_seconds'] ?? 0));
        $now = gmdate('Y-m-d H:i:s');

        $stmt = $pdo->prepare("SELECT * FROM beyond_telecom_calls WHERE call_sid = ? LIMIT 1");
        $stmt->execute([$callSid]);
        $call = $stmt->fetch(PDO::FETCH_ASSOC);

        if (is_array($call)) {
            if (!empty($call['ice_candidates']) && str_starts_with((string)$call['ice_candidates'], 'telnyx_ccid:')) {
                $ccid = substr((string)$call['ice_candidates'], strlen('telnyx_ccid:'));
                if ($ccid !== '') {
                    telecom_telnyx_dispatch('calls/' . rawurlencode($ccid) . '/actions/hangup', []);
                }
            }
            if ($duration === 0 && !empty($call['started_at']) && $call['status'] === 'in_progress') {
                $startedTs = strtotime((string)$call['started_at'] . ' UTC');
                if ($startedTs !== false) {
                    $duration = max(1, time() - $startedTs);
                }
            }
            $finalStatus = $call['status'] === 'in_progress' ? 'completed' : 'missed';
            $upd = $pdo->prepare("UPDATE beyond_telecom_calls SET status = ?, duration_seconds = ?, ended_at = ? WHERE call_sid = ?");
            $upd->execute([$finalStatus, $duration, $now, $callSid]);
        }

        telecom_reply(200, ['message' => 'Call ended.', 'call_sid' => $callSid, 'duration_seconds' => $duration]);
    }

    if ($action === 'save_contact') {
        $name = substr(trim((string)($input['name'] ?? '')), 0, 80);
        $phone = telecom_normalize_e164((string)($input['phone_number'] ?? ''));
        $ext = preg_replace('/\D+/', '', (string)($input['extension'] ?? '')) ?? '';
        $notes = substr(trim((string)($input['notes'] ?? '')), 0, 200);

        if ($name === '' || $phone === '') {
            telecom_reply(400, ['error' => 'Contact name and valid phone number are required.']);
        }

        $ins = $pdo->prepare("INSERT INTO beyond_telecom_contacts (user_id, name, phone_number, extension, notes, created_at) VALUES (?, ?, ?, ?, ?, ?)");
        $ins->execute([$userId, $name, $phone, $ext, $notes, gmdate('Y-m-d H:i:s')]);
        telecom_reply(200, ['message' => 'Contact added to Beyond Telecom directory.']);
    }

    telecom_reply(400, ['error' => 'Unknown Beyond Phone voice action.']);
} catch (Throwable $e) {
    error_log('Beyond Phone Voice API error: ' . $e->getMessage());
    telecom_reply(500, ['error' => 'Voice switchboard service encountered an error: ' . $e->getMessage()]);
}
