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
    $isGuest = !empty($user['is_guest']);

    if ($method === 'GET') {
        $numbers = telecom_user_numbers($pdo, $userId, true);
        $esims = $isGuest ? [] : telecom_user_esims($pdo, $userId);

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

        // Only show the personal history of a signed-in account.
        $hasPersonalHistory = !empty($user['is_bearer']) || (int)($_SESSION['user_id'] ?? 0) === $userId;
        $histStmt = $pdo->prepare("SELECT * FROM beyond_telecom_calls WHERE caller_user_id = ? OR callee_user_id = ? ORDER BY id DESC LIMIT 40");
        $histStmt->execute([$userId, $userId]);
        $callHistory = [];
        foreach (($hasPersonalHistory ? $histStmt->fetchAll(PDO::FETCH_ASSOC) : []) as $c) {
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
        $contStmt = $pdo->prepare("SELECT * FROM beyond_telecom_contacts WHERE user_id = ? AND phone_number NOT IN ('+16135550100', '+16135550199') ORDER BY name ASC");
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
                'architecture' => 'Beyond Gateway · Toll-Free +1 (833) 777-0504 · CAN/US West +1 (236) 482-0613 · CAN/US East +1 (613) 304-7810',
                'upcoming_regions' => ['US West', 'US East'],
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
            'trial_esim' => telecom_trial_esim_config($pdo, $userId),
            'esims' => $esims,
            'usage' => telecom_usage_summary($pdo, $userId, $esims),
            'active_calls' => $activeCalls,
            'call_history' => $callHistory,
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
    if ($isGuest && in_array($action, [
        'generate_number', 'create_number', 'provision_esim', 'order_esim',
        'set_primary_number', 'update_line_settings', 'release_number',
    ], true)) {
        telecom_reply(401, ['error' => 'Sign in with Beyond ID to manage eSIM profiles and phone lines.']);
    }

    if ($action === 'voice_token' || $action === 'webrtc_token') {
        $tok = telecom_telnyx_webrtc_token($userId);
        if ($tok === null || empty($tok['token'])) {
            $token = telecom_telnyx_client_token($pdo, $userId);
            telecom_reply(200, ['token' => $token]);
        }
        telecom_reply(200, ['token' => $tok['token'], 'webrtc' => $tok]);
    }

    if ($action === 'generate_number' || $action === 'create_number') {
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM beyond_telecom_numbers WHERE user_id = ? AND status = 'active'");
        $countStmt->execute([$userId]);
        if ((int)$countStmt->fetchColumn() >= 10) {
            telecom_reply(400, ['error' => 'Maximum of 10 active virtual numbers reached per account.']);
        }

        $areaCode = trim((string)($input['area_code'] ?? '250'));
        $label = substr(trim((string)($input['label'] ?? 'Business Line')), 0, 60) ?: 'Virtual Line';
        $rawLineType = strtolower(trim((string)($input['line_type'] ?? '')));
        if (in_array($rawLineType, ['standard', 'business', 'disposable', 'personal'], true)) {
            $lineType = $rawLineType;
        } elseif (stripos($label, 'personal') !== false) {
            $lineType = 'personal';
        } else {
            $lineType = 'standard';
        }
        $customFirst3 = trim((string)($input['custom_first3'] ?? ''));
        $preferredSuffix = trim((string)($input['custom_last4'] ?? $input['preferred_extension'] ?? $input['extension'] ?? ''));
        $simType = trim((string)($input['sim_type'] ?? 'esim'));

        $created = telecom_provision_number($pdo, $userId, $areaCode, $label, $lineType, $preferredSuffix, $customFirst3, $simType);
        telecom_reply(200, [
            'message' => 'Provisioned ' . strtoupper($created['sim_type'] ?? 'eSIM') . ' line ' . $created['formatted_number'] . ' (EXT ' . $created['extension'] . ') — $2.00 CAD fee.',
            'number' => $created,
            'numbers' => telecom_user_numbers($pdo, $userId, false),
        ]);
    }

    if ($action === 'check_port_eligibility') {
        telecom_reply(501, [
            'error' => 'Number port eligibility checks are not available yet. No check was performed and no fee was charged.',
        ]);
    }

    if ($action === 'submit_port_in') {
        telecom_reply(501, [
            'error' => 'Number port requests are not available yet. No request was submitted and no fee was charged.',
        ]);
    }

    if ($action === 'provision_esim' || $action === 'order_esim') {
        $planCode = trim((string)($input['plan_code'] ?? 'mx_ca_us_3gb_30d'));
        $requestedPlan = null;
        foreach (telecom_megaesim_catalogue() as $cataloguePlan) {
            if ($cataloguePlan['plan_code'] === $planCode) {
                $requestedPlan = $cataloguePlan;
                break;
            }
        }
        if ($requestedPlan === null) {
            telecom_reply(404, ['error' => 'Unknown eSIM plan. No order was placed.']);
        }
        if (empty($requestedPlan['orderable'])) {
            telecom_reply(409, ['error' => 'This plan is currently a pricing estimate and cannot be activated yet. No order was placed.']);
        }
        $linkedNumber = trim((string)($input['linked_number'] ?? ''));
        $numbers = telecom_user_numbers($pdo, $userId, true);
        if ($linkedNumber === '' && !empty($numbers)) {
            $linkedNumber = $numbers[0]['e164_number'];
        }
        if (!in_array($linkedNumber, array_column($numbers, 'e164_number'), true)) {
            telecom_reply(400, ['error' => 'Choose a line available in My Lines.']);
        }
        $esim = telecom_megaesim_provision($pdo, $userId, $planCode, $linkedNumber);
        telecom_reply(200, [
            'message' => 'Provisioned MegaEsim Data Plan (' . $esim['plan_name'] . ' · Order ' . $esim['order_id'] . ') via BIT Reseller Sandbox.',
            'esim' => $esim,
            'esims' => telecom_user_esims($pdo, $userId),
        ]);
    }

    if ($action === 'claim_trial_esim') {
        $region = trim((string)($input['region'] ?? ''));
        $trial = telecom_trial_esim_claim($pdo, $userId, $region);
        telecom_reply(200, [
            'message' => 'Fresh single-use trial eSIM QR assigned! Scan it in Settings → Cellular → Add eSIM.',
            'trial_esim' => $trial,
        ]);
    }

    if ($action === 'accept_base_rate') {
        $currentMonth = gmdate('Y-m');
        telecom_bind_gateway_session($pdo, $currentMonth, $userId, BEYOND_GATEWAY_E164, '0000', 'base_rate_opt_in');
        $esims = $isGuest ? [] : telecom_user_esims($pdo, $userId);
        telecom_reply(200, [
            'message' => 'Standard base rate ($0.02 CAD/min · $0.02 CAD/SMS) accepted for ' . $currentMonth . '.',
            'usage' => telecom_usage_summary($pdo, $userId, $esims),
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
        if (!telecom_is_admin()) {
            $numbers = array_values(array_filter($numbers, static fn(array $line): bool =>
                $line['e164_number'] !== BEYOND_TOLLFREE_E164));
        }
        if ($numbers === []) {
            telecom_reply(409, ['error' => 'No outbound calling line is available.']);
        }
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

        $rawDigits = preg_replace('/\D+/', '', $rawTarget) ?? '';
        $matchedInternal = (strlen($rawDigits) === 4) ? telecom_lookup_destination($pdo, $rawTarget) : null;
        $now = gmdate('Y-m-d H:i:s');
        $callSid = 'CA' . bin2hex(random_bytes(10));
        if (is_array($matchedInternal)) {
            telecom_reply(501, ['error' => 'Internal 4-digit extension calls are not available until SIP endpoints are provisioned.']);
        }

        // Outbound calls use the Telnyx WebRTC client for a two-way media path.
        telecom_enforce_pstn_quota($pdo, $userId, 'minutes');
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

        $officeE164 = defined('BEYOND_HEAD_OFFICE_E164') ? BEYOND_HEAD_OFFICE_E164 : '+12364820613';
        $outboundCallerId = $officeE164;
        $candFrom = (string)($selectedLine['e164_number'] ?? '');
        if ($candFrom !== '' && (in_array($candFrom, ['+12364820613', '+16042586909', '+18337770504', '+16133047810', BEYOND_US_EAST_E164], true) || !preg_match('/^\+1\d{3}(?:555|304)\d{4}$/', $candFrom))) {
            $outboundCallerId = $candFrom;
        }
        $callerName = (string)($selectedLine['caller_name'] ?? telecom_line_caller_name($selectedLine, telecom_is_admin(), (string)($user['name'] ?? '')));

        $transport = trim((string)($input['transport'] ?? ''));
        if ($transport === 'webrtc_client') {
            $notes = ($outboundCallerId === '+18337770504')
                ? ('Incoming call from Beyond User · Toll-Free ' . BEYOND_TOLLFREE_DISPLAY . ' (EXT ' . $selectedLine['extension'] . ')')
                : ('Live 2-Way WebRTC via Beyond West Gateway (CAN/US West) ' . BEYOND_GATEWAY_DISPLAY . ' (EXT ' . $selectedLine['extension'] . ')');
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
                    'caller_name' => $callerName,
                    'to_number' => $toE164,
                    'to_formatted' => telecom_format_display($toE164),
                    'gateway_extension' => $selectedLine['extension'],
                    'routing_mode' => 'outbound_webrtc',
                    'time_limit_seconds' => $isGuest ? 60 : null,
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
            'from_display_name' => mb_substr($callerName, 0, 15, 'UTF-8'),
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

        $notes = 'Ringing via Beyond West Gateway (CAN/US West) ' . BEYOND_GATEWAY_DISPLAY . ' (EXT ' . $selectedLine['extension'] . ')';
        $ccidMarker = $telnyxCcid !== '' ? 'telnyx_ccid:' . $telnyxCcid : null;
        $ins = $pdo->prepare("INSERT INTO beyond_telecom_calls (call_sid, caller_user_id, callee_user_id, from_number, to_number, gateway_extension, routing_mode, status, duration_seconds, sdp_offer, ice_candidates, notes, started_at) VALUES (?, ?, 0, ?, ?, ?, 'outbound_gateway', 'ringing', 0, NULL, ?, ?, ?)");
        $ins->execute([
            $callSid,
            $userId,
            $outboundCallerId,
            $toE164,
            $selectedLine['extension'],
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
                'caller_name' => $callerName,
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

    if ($action === 'update_call_state') {
        $callSid = trim((string)($input['call_sid'] ?? ''));
        $status = trim((string)($input['status'] ?? ''));
        $duration = max(0, (int)($input['duration_seconds'] ?? 0));
        $activeStatuses = ['queued', 'ringing', 'in_progress'];
        $allowedStatuses = ['ringing', 'in_progress', 'completed', 'missed', 'failed'];
        if ($callSid === '' || !in_array($status, $allowedStatuses, true)) {
            telecom_reply(400, ['error' => 'A valid call ID and call status are required.']);
        }

        $find = $pdo->prepare('SELECT status, started_at FROM beyond_telecom_calls WHERE call_sid = ? AND caller_user_id = ? LIMIT 1');
        $find->execute([$callSid, $userId]);
        $call = $find->fetch(PDO::FETCH_ASSOC);
        if (!is_array($call)) {
            telecom_reply(404, ['error' => 'Call not found.']);
        }
        if (!in_array((string)$call['status'], $activeStatuses, true)) {
            telecom_reply(200, ['call_sid' => $callSid, 'status' => (string)$call['status']]);
        }

        if ($status === 'ringing' && (string)$call['status'] === 'in_progress') {
            telecom_reply(200, ['call_sid' => $callSid, 'status' => 'in_progress']);
        }
        $endedAt = in_array($status, ['completed', 'missed', 'failed'], true) ? gmdate('Y-m-d H:i:s') : null;
        $update = $pdo->prepare("UPDATE beyond_telecom_calls SET status = ?, duration_seconds = ?, ended_at = ? WHERE call_sid = ? AND caller_user_id = ? AND status IN ('queued', 'ringing', 'in_progress')");
        $update->execute([$status, $duration, $endedAt, $callSid, $userId]);
        telecom_reply(200, ['call_sid' => $callSid, 'status' => $status]);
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

        if (is_array($call) && in_array((string)$call['status'], ['queued', 'ringing', 'in_progress'], true)) {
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
            $upd = $pdo->prepare("UPDATE beyond_telecom_calls SET status = ?, duration_seconds = ?, ended_at = ? WHERE call_sid = ? AND status IN ('queued', 'ringing', 'in_progress')");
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
