<?php
declare(strict_types=1);

require_once __DIR__ . '/../../beyond-id/includes/session.php';
require_once __DIR__ . '/../../includes/ecosystem.php';
require_once __DIR__ . '/../../beyond-id/includes/functions.php';

function telecom_notify_account(PDO $pdo, int $userId, string $kind): void
{
    if ($userId <= 0) return;
    $notification = match ($kind) {
        'call' => ['call_notifications', 'Missed call', 'You have a missed call in Beyond Phone.', '/beyond-phone/#call-history-panel'],
        'sms' => ['sms_notifications', 'New text message', 'You have a new message in Beyond Messages.', '/beyond-messages/'],
        default => null,
    };
    if ($notification === null) return;
    [$preference, $title, $body, $url] = $notification;
    try {
        $stmt = $pdo->prepare("SELECT $preference FROM user_preferences WHERE user_id = ? AND in_app_notifications = 1");
        $stmt->execute([$userId]);
        if ((int)$stmt->fetchColumn() === 1) create_notification($pdo, $userId, $title, $body, $url);
    } catch (Throwable $exception) {
        error_log('Could not create telecom notification.');
    }
}

const BEYOND_HEAD_OFFICE_E164 = '+12364820613';
const BEYOND_HEAD_OFFICE_DISPLAY = '+1 (236) 482-0613';
const BEYOND_GATEWAY_E164 = '+12364820613';
const BEYOND_GATEWAY_DISPLAY = '+1 (236) 482-0613';
const BEYOND_GATEWAY_HYPHEN = '+1-236-482-0613';
const BEYOND_TOLLFREE_E164 = '+18337770504';
const BEYOND_TOLLFREE_DISPLAY = '+1 (833) 777-0504';
const BEYOND_TOLLFREE_HYPHEN = '+1-833-777-0504';
const BEYOND_PERSONAL_MAIN_E164 = '+16042586909';
const BEYOND_PERSONAL_MAIN_DISPLAY = '+1 (604) 258-6909';
const BEYOND_CAN_EAST_PENDING_E164 = '+16133047810';
const BEYOND_CAN_EAST_PENDING_DISPLAY = '+1 (613) 304-7810';
const BEYOND_US_EAST_E164 = '+17868504670';
const BEYOND_MEGAESIM_DEFAULT_KEY = 'mx_test_ee19495100b43fef35a7c07e4206a1046faa22d9';
const BEYOND_TELNYX_DEFAULT_KEY = 'KEY01A217F0395AD2C116B3E1020C50195A_ZBCt8a7am6czHAYZ7S43PO';
const BEYOND_TELNYX_DEFAULT_CONNECTION_ID = '3101708124050949959';
const BEYOND_TELNYX_DEFAULT_MESSAGING_PROFILE_ID = '4001a217-f3af-45bb-bf49-acceba9d1088';
const BEYOND_TELNYX_DEFAULT_WEBRTC_CONNECTION_ID = '3102607687175636245';
const BEYOND_TELNYX_DEFAULT_WEBRTC_CREDENTIAL_ID = '7849927b-c898-4cbc-9585-8ef7ba2baa9e';
const BEYOND_TELNYX_DEFAULT_WEBRTC_SIP_USER = 'gencredafyx5ipBNJinE4de2gXTtrtTi3MVMroevduKcTdvHm';

function telecom_config(string $key, mixed $default = ''): mixed
{
    if (function_exists('beyond_config')) {
        $val = beyond_config('beyond_phone.' . $key, null);
        if ($val !== null && $val !== '') {
            return $val;
        }
    }
    $envKey = 'BEYOND_PHONE_' . strtoupper($key);
    $envVal = getenv($envKey);
    if ($envVal !== false && $envVal !== '') {
        return $envVal;
    }
    return $default;
}

function telecom_megaesim_key(): string
{
    $configured = trim((string)telecom_config('megaesim_api_key', BEYOND_MEGAESIM_DEFAULT_KEY));
    return $configured !== '' ? $configured : BEYOND_MEGAESIM_DEFAULT_KEY;
}

function telecom_is_admin(): bool
{
    if (empty($_SESSION['user_id'])) {
        return false;
    }
    $role = strtolower(trim((string)($_SESSION['role'] ?? '')));
    if (in_array($role, ['admin', 'super_admin'], true)) {
        return true;
    }
    $email = strtolower(trim((string)($_SESSION['email'] ?? '')));
    return in_array($email, [
        'rosiergreg@gmail.com',
        'admin@beyondimagination.co.technology',
        'greg@beyondimagination.co.technology',
        'support@beyondimagination.co.technology',
    ], true);
}

function telecom_reply(int $status, array $body): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function telecom_line_caller_name(array $line, bool $isAdmin, string $userName = ''): string
{
    $lineType = strtolower(trim((string)($line['line_type'] ?? '')));
    if (in_array($lineType, ['personal', 'direct'], true)) {
        if ($isAdmin) {
            return "Gr\u{00E9}goire Rosier";
        }
        $clean = trim($userName);
        return $clean !== '' ? $clean : 'Beyond Phone';
    }
    return 'Beyond Phone';
}

function telecom_area_codes(): array
{
    return [
        ['code' => '833', 'region' => 'Customer Service Toll-Free · US & Canada (Active)', 'country' => 'US'],
        ['code' => '236', 'region' => 'West Gateway · CAN/US West (+1 236-482-0613 Active)', 'country' => 'CA'],
        ['code' => '613', 'region' => 'East Gateway · CAN/US East (+1 613-304-7810 Active)', 'country' => 'CA'],
        ['code' => '604', 'region' => 'Metro Vancouver & BC · CAN West, CA', 'country' => 'CA'],
        ['code' => '250', 'region' => 'Victoria & BC Interior · CAN West, CA', 'country' => 'CA'],
        ['code' => '778', 'region' => 'Metro Vancouver & BC · CAN West, CA', 'country' => 'CA'],
        ['code' => '416', 'region' => 'Toronto Metro / Canada East, ON, CA', 'country' => 'CA'],
        ['code' => '514', 'region' => 'Montreal / Canada East, QC, CA', 'country' => 'CA'],
        ['code' => '403', 'region' => 'Calgary / CAN West, AB, CA', 'country' => 'CA'],
        ['code' => '310', 'region' => 'Los Angeles / US West, CA', 'country' => 'US'],
        ['code' => '415', 'region' => 'San Francisco / US West, CA', 'country' => 'US'],
        ['code' => '212', 'region' => 'New York City / US East, NY', 'country' => 'US'],
        ['code' => '305', 'region' => 'Miami / US East, FL', 'country' => 'US'],
    ];
}

function telecom_normalize_e164(string $raw): string
{
    $digits = preg_replace('/\D+/', '', $raw) ?? '';
    if (strlen($digits) === 4) {
        return '+1613555' . $digits;
    }
    if (strlen($digits) === 10) {
        return '+1' . $digits;
    }
    if (strlen($digits) === 11 && str_starts_with($digits, '1')) {
        return '+' . $digits;
    }
    if (strlen($digits) >= 7) {
        return '+' . $digits;
    }
    return '';
}

function telecom_format_display(string $e164): string
{
    $digits = preg_replace('/\D+/', '', $e164) ?? '';
    if (strlen($digits) === 11 && str_starts_with($digits, '1')) {
        $area = substr($digits, 1, 3);
        $prefix = substr($digits, 4, 3);
        $line = substr($digits, 7, 4);
        return sprintf('+1 (%s) %s-%s', $area, $prefix, $line);
    }
    if (strlen($digits) === 10) {
        return sprintf('+1 (%s) %s-%s', substr($digits, 0, 3), substr($digits, 3, 3), substr($digits, 6, 4));
    }
    return $e164;
}

function telecom_init_schema(PDO $pdo): void
{
    static $initialized = false;
    if ($initialized) {
        return;
    }

    $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    $isSqlite = ($driver === 'sqlite');

    if ($isSqlite) {
        $pdo->exec("CREATE TABLE IF NOT EXISTS beyond_telecom_numbers (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            e164_number TEXT NOT NULL UNIQUE,
            formatted_number TEXT NOT NULL,
            area_code TEXT NOT NULL DEFAULT '613',
            extension TEXT NOT NULL UNIQUE,
            label TEXT NOT NULL DEFAULT 'Primary Line',
            line_type TEXT NOT NULL DEFAULT 'standard',
            is_primary INTEGER NOT NULL DEFAULT 0,
            ivr_greeting TEXT NOT NULL DEFAULT 'You have reached a Beyond Phone virtual line. Connecting now.',
            forward_mode TEXT NOT NULL DEFAULT 'webrtc_queue',
            status TEXT NOT NULL DEFAULT 'active',
            created_at TEXT NOT NULL
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS beyond_telecom_sessions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            gateway_number TEXT NOT NULL,
            external_number TEXT NOT NULL,
            user_id INTEGER NOT NULL,
            virtual_number TEXT NOT NULL,
            extension TEXT NOT NULL,
            channel TEXT NOT NULL DEFAULT 'both',
            last_activity_at TEXT NOT NULL
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS beyond_telecom_calls (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            call_sid TEXT NOT NULL UNIQUE,
            caller_user_id INTEGER NOT NULL DEFAULT 0,
            callee_user_id INTEGER NOT NULL DEFAULT 0,
            from_number TEXT NOT NULL,
            to_number TEXT NOT NULL,
            gateway_extension TEXT NOT NULL DEFAULT '',
            routing_mode TEXT NOT NULL DEFAULT 'internal_webrtc',
            status TEXT NOT NULL DEFAULT 'ringing',
            duration_seconds INTEGER NOT NULL DEFAULT 0,
            sdp_offer TEXT NULL,
            sdp_answer TEXT NULL,
            ice_candidates TEXT NULL,
            notes TEXT NOT NULL DEFAULT '',
            started_at TEXT NOT NULL,
            ended_at TEXT NULL
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS beyond_telecom_sip_credentials (
            user_id INTEGER PRIMARY KEY,
            credential_id TEXT NOT NULL UNIQUE,
            created_at TEXT NOT NULL
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS beyond_telecom_messages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            message_sid TEXT NOT NULL UNIQUE,
            sender_user_id INTEGER NOT NULL DEFAULT 0,
            recipient_user_id INTEGER NOT NULL DEFAULT 0,
            from_number TEXT NOT NULL,
            to_number TEXT NOT NULL,
            gateway_extension TEXT NOT NULL DEFAULT '',
            routing_mode TEXT NOT NULL DEFAULT 'internal_network',
            channel TEXT NOT NULL DEFAULT 'sms',
            direction TEXT NOT NULL DEFAULT 'outbound',
            body TEXT NOT NULL,
            status TEXT NOT NULL DEFAULT 'delivered',
            created_at TEXT NOT NULL
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS beyond_telecom_contacts (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            name TEXT NOT NULL,
            phone_number TEXT NOT NULL,
            extension TEXT NOT NULL DEFAULT '',
            notes TEXT NOT NULL DEFAULT '',
            created_at TEXT NOT NULL
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS beyond_telecom_esims (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            order_id TEXT NOT NULL UNIQUE,
            plan_code TEXT NOT NULL,
            plan_name TEXT NOT NULL,
            region TEXT NOT NULL,
            data_gb REAL NOT NULL DEFAULT 5.0,
            data_used_gb REAL NOT NULL DEFAULT 0.1,
            validity_days INTEGER NOT NULL DEFAULT 30,
            iccid TEXT NOT NULL,
            lpa_code TEXT NOT NULL,
            linked_number TEXT NOT NULL DEFAULT '',
            status TEXT NOT NULL DEFAULT 'active',
            mode TEXT NOT NULL DEFAULT 'sandbox',
            created_at TEXT NOT NULL,
            expires_at TEXT NOT NULL
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS beyond_telecom_trial_pool (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            lpa_code TEXT NOT NULL UNIQUE,
            label TEXT NOT NULL DEFAULT '',
            status TEXT NOT NULL DEFAULT 'available',
            claimed_by_key TEXT NOT NULL DEFAULT '',
            claimed_at TEXT NOT NULL DEFAULT '',
            created_at TEXT NOT NULL
        )");
    } else {
        $pdo->exec("CREATE TABLE IF NOT EXISTS beyond_telecom_numbers (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            e164_number VARCHAR(24) NOT NULL UNIQUE,
            formatted_number VARCHAR(32) NOT NULL,
            area_code VARCHAR(8) NOT NULL DEFAULT '613',
            extension VARCHAR(12) NOT NULL UNIQUE,
            label VARCHAR(64) NOT NULL DEFAULT 'Primary Line',
            line_type VARCHAR(24) NOT NULL DEFAULT 'standard',
            is_primary TINYINT(1) NOT NULL DEFAULT 0,
            ivr_greeting VARCHAR(255) NOT NULL DEFAULT 'You have reached a Beyond Phone virtual line. Connecting now.',
            forward_mode VARCHAR(32) NOT NULL DEFAULT 'webrtc_queue',
            status VARCHAR(24) NOT NULL DEFAULT 'active',
            created_at DATETIME NOT NULL,
            INDEX idx_user_id (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS beyond_telecom_sessions (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            gateway_number VARCHAR(24) NOT NULL,
            external_number VARCHAR(24) NOT NULL,
            user_id INT UNSIGNED NOT NULL,
            virtual_number VARCHAR(24) NOT NULL,
            extension VARCHAR(12) NOT NULL,
            channel VARCHAR(16) NOT NULL DEFAULT 'both',
            last_activity_at DATETIME NOT NULL,
            INDEX idx_ext_lookup (external_number, last_activity_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS beyond_telecom_calls (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            call_sid VARCHAR(48) NOT NULL UNIQUE,
            caller_user_id INT UNSIGNED NOT NULL DEFAULT 0,
            callee_user_id INT UNSIGNED NOT NULL DEFAULT 0,
            from_number VARCHAR(24) NOT NULL,
            to_number VARCHAR(24) NOT NULL,
            gateway_extension VARCHAR(12) NOT NULL DEFAULT '',
            routing_mode VARCHAR(32) NOT NULL DEFAULT 'internal_webrtc',
            status VARCHAR(24) NOT NULL DEFAULT 'ringing',
            duration_seconds INT UNSIGNED NOT NULL DEFAULT 0,
            sdp_offer MEDIUMTEXT NULL,
            sdp_answer MEDIUMTEXT NULL,
            ice_candidates MEDIUMTEXT NULL,
            notes VARCHAR(255) NOT NULL DEFAULT '',
            started_at DATETIME NOT NULL,
            ended_at DATETIME NULL,
            INDEX idx_caller (caller_user_id),
            INDEX idx_callee (callee_user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS beyond_telecom_sip_credentials (
            user_id INT UNSIGNED NOT NULL PRIMARY KEY,
            credential_id VARCHAR(64) NOT NULL UNIQUE,
            created_at DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS beyond_telecom_messages (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            message_sid VARCHAR(48) NOT NULL UNIQUE,
            sender_user_id INT UNSIGNED NOT NULL DEFAULT 0,
            recipient_user_id INT UNSIGNED NOT NULL DEFAULT 0,
            from_number VARCHAR(24) NOT NULL,
            to_number VARCHAR(24) NOT NULL,
            gateway_extension VARCHAR(12) NOT NULL DEFAULT '',
            routing_mode VARCHAR(32) NOT NULL DEFAULT 'internal_network',
            channel VARCHAR(24) NOT NULL DEFAULT 'sms',
            direction VARCHAR(16) NOT NULL DEFAULT 'outbound',
            body TEXT NOT NULL,
            status VARCHAR(24) NOT NULL DEFAULT 'delivered',
            created_at DATETIME NOT NULL,
            INDEX idx_sender (sender_user_id),
            INDEX idx_recipient (recipient_user_id),
            INDEX idx_numbers (from_number, to_number)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS beyond_telecom_contacts (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            name VARCHAR(96) NOT NULL,
            phone_number VARCHAR(24) NOT NULL,
            extension VARCHAR(12) NOT NULL DEFAULT '',
            notes VARCHAR(255) NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL,
            INDEX idx_contact_user (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS beyond_telecom_esims (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            order_id VARCHAR(64) NOT NULL UNIQUE,
            plan_code VARCHAR(48) NOT NULL,
            plan_name VARCHAR(96) NOT NULL,
            region VARCHAR(64) NOT NULL,
            data_gb DECIMAL(8,2) NOT NULL DEFAULT 5.00,
            data_used_gb DECIMAL(8,2) NOT NULL DEFAULT 0.10,
            validity_days INT UNSIGNED NOT NULL DEFAULT 30,
            iccid VARCHAR(32) NOT NULL,
            lpa_code VARCHAR(192) NOT NULL,
            linked_number VARCHAR(24) NOT NULL DEFAULT '',
            status VARCHAR(24) NOT NULL DEFAULT 'active',
            mode VARCHAR(24) NOT NULL DEFAULT 'sandbox',
            created_at DATETIME NOT NULL,
            expires_at DATETIME NOT NULL,
            INDEX idx_esim_user (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS beyond_telecom_trial_pool (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            lpa_code VARCHAR(255) NOT NULL UNIQUE,
            label VARCHAR(120) NOT NULL DEFAULT '',
            status VARCHAR(24) NOT NULL DEFAULT 'available',
            claimed_by_key VARCHAR(96) NOT NULL DEFAULT '',
            claimed_at DATETIME NULL,
            created_at DATETIME NOT NULL,
            INDEX idx_trial_status (status),
            INDEX idx_trial_claimer (claimed_by_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    try {
        if ($driver === 'sqlite') {
            $cols = $pdo->query("PRAGMA table_info(beyond_telecom_messages)")->fetchAll(PDO::FETCH_COLUMN, 1);
            if (!in_array('channel', $cols, true)) {
                $pdo->exec("ALTER TABLE beyond_telecom_messages ADD COLUMN channel TEXT NOT NULL DEFAULT 'sms'");
            }
        } else {
            $colCheck = $pdo->query("SHOW COLUMNS FROM beyond_telecom_messages LIKE 'channel'")->fetch();
            if (!$colCheck) {
                $pdo->exec("ALTER TABLE beyond_telecom_messages ADD COLUMN channel VARCHAR(24) NOT NULL DEFAULT 'sms' AFTER routing_mode");
            }
        }
    } catch (Throwable $e) {}

    telecom_seed_system_lines($pdo);
    $initialized = true;
}

function telecom_seed_system_lines(PDO $pdo): void
{
    $now = gmdate('Y-m-d H:i:s');
    $systemLines = [
        [
            'user_id' => 0,
            'e164' => '+18337770504',
            'formatted' => '+1 (833) 777-0504',
            'area_code' => '833',
            'extension' => '0504',
            'label' => 'Beyond Customer Service (Toll-Free)',
            'line_type' => 'system',
        ],
        [
            'user_id' => 0,
            'e164' => '+12364820613',
            'formatted' => '+1 (236) 482-0613',
            'area_code' => '236',
            'extension' => '0613',
            'label' => 'Beyond West Gateway (CAN/US West)',
            'line_type' => 'system',
        ],
        [
            'user_id' => 0,
            'e164' => '+16133047810',
            'formatted' => '+1 (613) 304-7810',
            'area_code' => '613',
            'extension' => '7810',
            'label' => 'Beyond East Gateway (CAN/US East)',
            'line_type' => 'system',
        ],
    ];

    foreach ($systemLines as $line) {
        try {
            $stmt = $pdo->prepare('SELECT id FROM beyond_telecom_numbers WHERE e164_number = ? LIMIT 1');
            $stmt->execute([$line['e164']]);
            if (!$stmt->fetchColumn()) {
                $ins = $pdo->prepare('INSERT INTO beyond_telecom_numbers (user_id, e164_number, formatted_number, area_code, extension, label, line_type, is_primary, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 0, \'active\', ?)');
                $ins->execute([
                    $line['user_id'],
                    $line['e164'],
                    $line['formatted'],
                    $line['area_code'],
                    $line['extension'],
                    $line['label'],
                    $line['line_type'],
                    $now,
                ]);
            }
        } catch (Throwable $e) {}
    }
}

function telecom_resolve_guest_user_id(PDO $pdo): int
{
    if (!empty($_SESSION['guest_user_id'])) {
        return (int)$_SESSION['guest_user_id'];
    }
    try {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $stmt->execute(['guest@beyondimagination.co.technology']);
        $id = (int)$stmt->fetchColumn();
        if ($id > 0) {
            $_SESSION['guest_user_id'] = $id;
            return $id;
        }
    } catch (Throwable $e) {}

    try {
        $now = gmdate('Y-m-d H:i:s');
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash, role, status, created_at, updated_at) VALUES ('Beyond Guest', 'guest@beyondimagination.co.technology', '', 'user', 'active', ?, ?)");
        $stmt->execute([$now, $now]);
        $newId = (int)$pdo->lastInsertId();
        if ($newId > 0) {
            $_SESSION['guest_user_id'] = $newId;
            return $newId;
        }
    } catch (Throwable $e) {}

    return 0;
}

function telecom_resolve_user(PDO $pdo, bool $allowGuestFallback = true): array
{
    $userId = (int)($_SESSION['user_id'] ?? 0);
    $isBearer = false;

    $authHeader = trim((string)($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? ''));
    if (stripos($authHeader, 'Bearer ') === 0) {
        $mobileAuthFile = __DIR__ . '/../../beyond-id/includes/mobile-auth.php';
        if (is_file($mobileAuthFile)) {
            require_once $mobileAuthFile;
            try {
                $token = trim(substr($authHeader, 7));
                $audience = trim((string)($_SERVER['HTTP_X_BEYOND_APP'] ?? ''));
                if ($audience === '') {
                    $audience = beyond_mobile_token_audience($token);
                }
                $claims = beyond_mobile_verify_token($token, $audience, $pdo);
                $userId = (int)($claims['user_id'] ?? 0);
                $isBearer = $userId > 0;
            } catch (Throwable $e) {
                if (!$allowGuestFallback) {
                    telecom_reply(401, ['error' => 'Invalid or expired Beyond ID mobile token.']);
                }
            }
        }
    }

    if ($userId < 1 && $allowGuestFallback) {
        $userId = telecom_resolve_guest_user_id($pdo);
        if ($userId > 0) {
            return [
                'user_id' => $userId,
                'name' => 'Beyond Guest',
                'email' => 'guest@beyondimagination.co.technology',
                'role' => 'user',
                'is_bearer' => false,
                'is_guest' => true,
            ];
        }
    }

    if ($userId < 1) {
        telecom_reply(401, ['error' => 'Sign in with Beyond ID to access Beyond Phone & Messages.']);
    }

    $name = trim((string)($_SESSION['name'] ?? ''));
    $email = trim((string)($_SESSION['email'] ?? ''));
    $role = trim((string)($_SESSION['role'] ?? ''));
    if ($name === '' || $email === '' || $role === '') {
        try {
            $stmt = $pdo->prepare('SELECT name, email, role FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([$userId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (is_array($row)) {
                $name = trim((string)($row['name'] ?? '')) ?: 'Beyond Operator';
                $email = trim((string)($row['email'] ?? ''));
                $role = trim((string)($row['role'] ?? ''));
            }
        } catch (Throwable $e) {}
    }

    if ($userId > 0) {
        if ($isBearer) {
            $_SESSION['user_id'] = $userId;
        }
        if ($name !== '' && empty($_SESSION['name'])) $_SESSION['name'] = $name;
        if ($email !== '' && empty($_SESSION['email'])) $_SESSION['email'] = $email;
        if ($role !== '' && empty($_SESSION['role'])) $_SESSION['role'] = $role;
    }

    return [
        'user_id' => $userId,
        'name' => $name !== '' ? $name : 'Beyond Operator',
        'email' => $email,
        'role' => $role,
        'is_bearer' => $isBearer,
    ];
}

function telecom_provision_number(
    PDO $pdo,
    int $userId,
    string $areaCode = '613',
    string $label = 'Primary Line',
    string $lineType = 'standard',
    string $preferredSuffix = '',
    string $customFirst3 = '',
    string $simType = 'esim'
): array {
    $validCodes = array_column(telecom_area_codes(), 'code');
    if (!in_array($areaCode, $validCodes, true)) {
        $areaCode = '613';
    }

    $preferredDigits = preg_replace('/\D+/', '', $preferredSuffix) ?? '';
    $first3Digits = preg_replace('/\D+/', '', $customFirst3) ?? '';
    $validFirst3 = (strlen($first3Digits) === 3 && !in_array($first3Digits[0], ['0', '1'], true)) ? $first3Digits : '';
    $simType = in_array(strtolower($simType), ['esim', 'physical'], true) ? strtolower($simType) : 'esim';
    $extension = '';
    $e164 = '';

    for ($attempt = 0; $attempt < 40; $attempt++) {
        if ($attempt === 0 && strlen($preferredDigits) === 4 && !in_array($preferredDigits, ['0000', '0100', '0199', '9911', '1195'], true)) {
            $candExt = $preferredDigits;
        } else {
            $candExt = (string)random_int(1000, 9998);
            if (in_array($candExt, ['0100', '0199', '9911', '1195'], true)) {
                continue;
            }
        }

        // Standard 10-digit E.164 format (+1 + AreaCode + custom/gateway NXX + 4-digit extension)
        $exchange = ($attempt === 0 && $validFirst3 !== '') ? $validFirst3 : (($attempt % 2 === 0) ? '555' : '304');
        $candE164 = '+1' . $areaCode . $exchange . $candExt;

        $check = $pdo->prepare('SELECT COUNT(*) FROM beyond_telecom_numbers WHERE e164_number = ? OR extension = ?');
        $check->execute([$candE164, $candExt]);
        if ((int)$check->fetchColumn() === 0) {
            $extension = $candExt;
            $e164 = $candE164;
            break;
        }
    }

    if ($e164 === '' || $extension === '') {
        throw new RuntimeException('Unable to allocate a unique 10-digit virtual number and 4-digit extension.');
    }

    $formatted = telecom_format_display($e164);
    $now = gmdate('Y-m-d H:i:s');

    $existingStmt = $pdo->prepare('SELECT COUNT(*) FROM beyond_telecom_numbers WHERE user_id = ? AND status = \'active\'');
    $existingStmt->execute([$userId]);
    $isPrimary = ((int)$existingStmt->fetchColumn() === 0) ? 1 : 0;

    $ins = $pdo->prepare('INSERT INTO beyond_telecom_numbers (user_id, e164_number, formatted_number, area_code, extension, label, line_type, is_primary, ivr_greeting, forward_mode, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, \'webrtc_queue\', \'active\', ?)');
    $greeting = "Welcome to Beyond Phone on Beyond Gateway " . BEYOND_GATEWAY_DISPLAY . ". Connecting you to extension {$extension}.";
    $ins->execute([
        $userId,
        $e164,
        $formatted,
        $areaCode,
        $extension,
        $label !== '' ? $label : 'Virtual Line',
        $lineType,
        $isPrimary,
        $greeting,
        $now,
    ]);

    $id = (int)$pdo->lastInsertId();

    return [
        'id' => $id,
        'user_id' => $userId,
        'e164_number' => $e164,
        'formatted_number' => $formatted,
        'area_code' => $areaCode,
        'extension' => $extension,
        'label' => $label,
        'line_type' => $lineType,
        'sim_type' => $simType,
        'fee_cad' => 2.00,
        'is_primary' => (bool)$isPrimary,
        'ivr_greeting' => $greeting,
        'forward_mode' => 'webrtc_queue',
        'status' => 'active',
        'gateway_number' => BEYOND_GATEWAY_E164,
        'gateway_display' => BEYOND_GATEWAY_DISPLAY,
        'gateway_dial_string' => BEYOND_GATEWAY_DISPLAY . ' ,, ' . $extension,
        'created_at' => $now,
    ];
}

function telecom_user_numbers(PDO $pdo, int $userId, bool $autoCreateFirst = true): array
{
    $stmt = $pdo->prepare('SELECT * FROM beyond_telecom_numbers WHERE user_id = ? AND status = \'active\' ORDER BY is_primary DESC, id ASC');
    $stmt->execute([$userId]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $userExt = !empty($rows) && !empty($rows[0]['extension']) ? (string)$rows[0]['extension'] : '0613';
    $realRows = [];
    $seenE164 = [];
    $isAdmin = telecom_is_admin();

    foreach ($rows as $row) {
        $e164 = (string)$row['e164_number'];
        if ((!$isAdmin && $e164 === BEYOND_PERSONAL_MAIN_E164) || preg_match('/^\+1\d{3}555\d{4}$/', $e164)) {
            continue;
        }
        $seenE164[$e164] = true;
        $realRows[] = $row;
    }

    $userName = trim((string)($_SESSION['name'] ?? ''));
    $carrierGateways = [
        [
            'id' => 900005,
            'e164_number' => BEYOND_US_EAST_E164,
            'formatted_number' => '+1 (786) 850-4670',
            'area_code' => '786',
            'extension' => '4670',
            'label' => 'Beyond US East Gateway (North Dade, FL)',
            'line_type' => 'carrier',
            'port_status' => 'active',
            'is_primary' => empty($realRows),
        ],
        [
            'id' => 900001,
            'e164_number' => BEYOND_HEAD_OFFICE_E164,
            'formatted_number' => BEYOND_HEAD_OFFICE_DISPLAY,
            'area_code' => '236',
            'extension' => '0613',
            'label' => 'Beyond West Gateway (CAN/US West)',
            'line_type' => 'carrier',
            'port_status' => 'active',
            'is_primary' => false,
        ],
        [
            'id' => 900004,
            'e164_number' => BEYOND_CAN_EAST_PENDING_E164,
            'formatted_number' => BEYOND_CAN_EAST_PENDING_DISPLAY,
            'area_code' => '613',
            'extension' => '7810',
            'label' => 'Beyond East Gateway (CAN/US East)',
            'line_type' => 'carrier',
            'port_status' => 'active',
            'is_primary' => false,
        ],
        [
            'id' => 900002,
            'e164_number' => BEYOND_TOLLFREE_E164,
            'formatted_number' => BEYOND_TOLLFREE_DISPLAY,
            'area_code' => '833',
            'extension' => '0504',
            'label' => 'Beyond Customer Service (Toll-Free)',
            'line_type' => 'toll_free',
            'port_status' => 'active',
            'is_primary' => false,
        ],
    ];

    if ($isAdmin) {
        $carrierGateways[] = [
            'id' => 900003,
            'e164_number' => BEYOND_PERSONAL_MAIN_E164,
            'formatted_number' => BEYOND_PERSONAL_MAIN_DISPLAY,
            'area_code' => '604',
            'extension' => '1604',
            'label' => 'Personal Main Line',
            'line_type' => 'personal',
            'port_status' => 'active',
            'is_primary' => false,
        ];
    }

    $result = [];
    foreach ($carrierGateways as $gw) {
        if (isset($seenE164[$gw['e164_number']])) {
            continue;
        }
        $result[] = [
            'id' => $gw['id'],
            'user_id' => $userId,
            'e164_number' => $gw['e164_number'],
            'formatted_number' => $gw['formatted_number'],
            'area_code' => $gw['area_code'],
            'extension' => $gw['extension'],
            'label' => $gw['label'],
            'line_type' => $gw['line_type'],
            'caller_name' => telecom_line_caller_name($gw, $isAdmin, $userName),
            'port_status' => $gw['port_status'],
            'is_primary' => $gw['is_primary'],
            'ivr_greeting' => 'Welcome to Beyond Phone on ' . $gw['formatted_number'] . '.',
            'forward_mode' => 'webrtc_queue',
            'status' => 'active',
            'gateway_number' => BEYOND_GATEWAY_E164,
            'gateway_display' => BEYOND_GATEWAY_DISPLAY,
            'gateway_dial_string' => $gw['formatted_number'] . ' ,, ' . $gw['extension'],
            'created_at' => gmdate('Y-m-d H:i:s'),
        ];
    }

    foreach ($realRows as $row) {
        $ext = (string)$row['extension'];
        $e164 = (string)$row['e164_number'];
        $result[] = [
            'id' => (int)$row['id'],
            'user_id' => (int)$row['user_id'],
            'e164_number' => $e164,
            'formatted_number' => (string)$row['formatted_number'],
            'area_code' => (string)$row['area_code'],
            'extension' => $ext,
            'label' => (string)$row['label'],
            'line_type' => (string)$row['line_type'],
            'caller_name' => telecom_line_caller_name($row, $isAdmin, $userName),
            'port_status' => 'active',
            'is_primary' => (int)$row['is_primary'] === 1,
            'ivr_greeting' => (string)$row['ivr_greeting'],
            'forward_mode' => (string)$row['forward_mode'],
            'status' => (string)$row['status'],
            'gateway_number' => BEYOND_GATEWAY_E164,
            'gateway_display' => BEYOND_GATEWAY_DISPLAY,
            'gateway_dial_string' => BEYOND_GATEWAY_DISPLAY . ' ,, ' . $ext,
            'created_at' => (string)$row['created_at'],
        ];
    }
    return $result;
}

function telecom_recent_messages(PDO $pdo, int $userId, int $limit, bool $smsOnly = false): array
{
    $smsFilter = $smsOnly ? "AND (LOWER(TRIM(channel)) = 'sms'
        OR (COALESCE(LOWER(TRIM(channel)), '') NOT IN ('sms', 'whatsapp', 'ig_dm', 'fb_dm', 'beyond_dm')
            AND COALESCE(LOWER(TRIM(routing_mode)), '') NOT IN ('whatsapp_cloud', 'meta_ig_dm', 'meta_fb_dm', 'beyond_dm')))" : '';
    $stmt = $pdo->prepare("SELECT * FROM beyond_telecom_messages
        WHERE (sender_user_id = ? OR recipient_user_id = ?)
          AND from_number NOT IN ('+16135550100', '+16135550199')
          AND to_number NOT IN ('+16135550100', '+16135550199')
          $smsFilter
        ORDER BY id DESC LIMIT $limit");
    $stmt->execute([$userId, $userId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function telecom_lookup_destination(PDO $pdo, string $targetInput): ?array
{
    $trimmed = trim($targetInput);
    $digits = preg_replace('/\D+/', '', $trimmed) ?? '';

    if (strlen($digits) === 4) {
        $stmt = $pdo->prepare('SELECT * FROM beyond_telecom_numbers WHERE extension = ? AND status = \'active\' LIMIT 1');
        $stmt->execute([$digits]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (is_array($row)) {
            return $row;
        }
    }

    $e164 = telecom_normalize_e164($trimmed);
    if ($e164 !== '') {
        $stmt = $pdo->prepare('SELECT * FROM beyond_telecom_numbers WHERE e164_number = ? AND status = \'active\' LIMIT 1');
        $stmt->execute([$e164]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (is_array($row)) {
            return $row;
        }
    }

    return null;
}

function telecom_bind_gateway_session(
    PDO $pdo,
    string $externalE164,
    int $userId,
    string $virtualE164,
    string $extension,
    string $channel = 'both',
    string $gatewayNumber = BEYOND_GATEWAY_E164
): void {
    $now = gmdate('Y-m-d H:i:s');
    $stmt = $pdo->prepare('SELECT id FROM beyond_telecom_sessions WHERE external_number = ? AND virtual_number = ? AND user_id = ? AND channel = ? AND gateway_number = ? LIMIT 1');
    $stmt->execute([$externalE164, $virtualE164, $userId, $channel, $gatewayNumber]);
    $existingId = (int)$stmt->fetchColumn();

    if ($existingId > 0) {
        $upd = $pdo->prepare('UPDATE beyond_telecom_sessions SET last_activity_at = ? WHERE id = ?');
        $upd->execute([$now, $existingId]);
    } else {
        $ins = $pdo->prepare('INSERT INTO beyond_telecom_sessions (gateway_number, external_number, user_id, virtual_number, extension, channel, last_activity_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $ins->execute([$gatewayNumber, $externalE164, $userId, $virtualE164, $extension, $channel, $now]);
    }
}

function telecom_match_gateway_session(PDO $pdo, string $externalE164): ?array
{
    $stmt = $pdo->prepare("SELECT * FROM beyond_telecom_sessions WHERE external_number = ? AND channel IN ('voice', 'both') ORDER BY last_activity_at DESC, id DESC LIMIT 1");
    $stmt->execute([$externalE164]);
    $session = $stmt->fetch(PDO::FETCH_ASSOC);
    return is_array($session) ? $session : null;
}

/**
 * Optional Telnyx v2 API dispatch when telnyx_api_key is configured
 */
function telecom_telnyx_dispatch(string $endpoint, array $payload): ?array
{
    $apiKey = trim((string)telecom_config('telnyx_api_key', BEYOND_TELNYX_DEFAULT_KEY));
    if ($apiKey === '') {
        error_log('Beyond Phone: telnyx_api_key missing from beyond_phone config; Telnyx command skipped: ' . $endpoint);
        return null;
    }
    if (!function_exists('curl_init')) {
        error_log('Beyond Phone: PHP cURL extension unavailable; Telnyx command skipped: ' . $endpoint);
        return null;
    }
    $url = 'https://api.telnyx.com/v2/' . ltrim($endpoint, '/');
    $ch = curl_init($url);
    if ($ch === false) {
        return null;
    }
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 12,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
        ],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_SLASHES),
    ]);
    $raw = curl_exec($ch);
    curl_close($ch);
    $decoded = is_string($raw) ? json_decode($raw, true) : null;
    return is_array($decoded) ? $decoded : null;
}

function telecom_telnyx_webrtc_sip_uri(): string
{
    $sipUser = trim((string)telecom_config('telnyx_webrtc_sip_user', BEYOND_TELNYX_DEFAULT_WEBRTC_SIP_USER));
    return $sipUser !== '' ? 'sip:' . $sipUser . '@sip.telnyx.com' : '';
}

function telecom_telnyx_webrtc_token(int $userId): ?array
{
    $apiKey = trim((string)telecom_config('telnyx_api_key', BEYOND_TELNYX_DEFAULT_KEY));
    $credId = trim((string)telecom_config('telnyx_webrtc_credential_id', BEYOND_TELNYX_DEFAULT_WEBRTC_CREDENTIAL_ID));
    $sipUser = trim((string)telecom_config('telnyx_webrtc_sip_user', BEYOND_TELNYX_DEFAULT_WEBRTC_SIP_USER));
    $connId = trim((string)telecom_config('telnyx_webrtc_connection_id', BEYOND_TELNYX_DEFAULT_WEBRTC_CONNECTION_ID));
    if ($apiKey === '' || $credId === '' || !function_exists('curl_init')) {
        return null;
    }

    $url = 'https://api.telnyx.com/v2/telephony_credentials/' . rawurlencode($credId) . '/token';
    $ch = curl_init($url);
    if ($ch === false) {
        return null;
    }
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 12,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
        ],
        CURLOPT_POSTFIELDS => '{}',
    ]);
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    if ($code < 200 || $code >= 300 || !is_string($raw) || trim($raw) === '') {
        error_log('Beyond Phone: Telnyx WebRTC token request failed HTTP=' . $code . ' user=' . $userId);
        return null;
    }

    return [
        'token' => trim($raw),
        'connection_id' => $connId,
        'sip_username' => $sipUser,
        'sip_uri' => $sipUser !== '' ? 'sip:' . $sipUser . '@sip.telnyx.com' : '',
        'caller_id' => BEYOND_HEAD_OFFICE_E164,
        'caller_name' => 'Beyond Vancouver Gateway',
    ];
}

function telecom_telnyx_client_token(PDO $pdo, int $userId): string
{
    $tok = telecom_telnyx_webrtc_token($userId);
    if (is_array($tok) && !empty($tok['token'])) {
        return (string)$tok['token'];
    }
    $connectionId = trim((string)telecom_config('telnyx_credential_connection_id', BEYOND_TELNYX_DEFAULT_WEBRTC_CONNECTION_ID));
    if ($connectionId === '') {
        telecom_reply(503, ['error' => 'Beyond Voice WebRTC is not configured. Add a SIP Credential Connection to Beyond Phone settings.']);
    }

    $lookup = $pdo->prepare('SELECT credential_id FROM beyond_telecom_sip_credentials WHERE user_id = ? LIMIT 1');
    $lookup->execute([$userId]);
    $credentialId = (string)($lookup->fetchColumn() ?: '');

    if ($credentialId === '') {
        $credential = telecom_telnyx_dispatch('telephony_credentials', [
            'connection_id' => $connectionId,
            'name' => 'beyond-phone-user-' . $userId,
        ]);
        $credentialId = trim((string)($credential['data']['id'] ?? ''));
        if ($credentialId === '') {
            error_log('Beyond Phone: Telnyx WebRTC credential provisioning failed for user ' . $userId);
            telecom_reply(502, ['error' => 'Could not provision a Beyond Voice WebRTC credential. Check the SIP connection and API permissions.']);
        }

        $insert = $pdo->prepare('INSERT IGNORE INTO beyond_telecom_sip_credentials (user_id, credential_id, created_at) VALUES (?, ?, ?)');
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $insert = $pdo->prepare('INSERT OR IGNORE INTO beyond_telecom_sip_credentials (user_id, credential_id, created_at) VALUES (?, ?, ?)');
        }
        $insert->execute([$userId, $credentialId, gmdate('Y-m-d H:i:s')]);
        $lookup->execute([$userId]);
        $credentialId = (string)($lookup->fetchColumn() ?: '');
    }

    if ($credentialId === '') {
        telecom_reply(502, ['error' => 'Could not load the Beyond Voice WebRTC credential.']);
    }

    $tokenResponse = telecom_telnyx_dispatch(
        'telephony_credentials/' . rawurlencode($credentialId) . '/token',
        []
    );
    $token = trim((string)($tokenResponse['data']['token'] ?? $tokenResponse['token'] ?? ''));
    if ($token === '') {
        error_log('Beyond Phone: Telnyx WebRTC token generation failed for user ' . $userId);
        telecom_reply(502, ['error' => 'Could not generate a Beyond Voice WebRTC session token.']);
    }

    return $token;
}

/**
 * MegaEsim Reseller Catalogue & Sandbox Provisioning
 * Uses Reseller Key: mx_test_ee19495100b43fef35a7c07e4206a1046faa22d9
 */
function telecom_megaesim_catalogue(): array
{
    $plans = [
        [
            'plan_code' => 'beyond_talk_text_30d',
            'name' => 'Canada & US Talk & Text + Number',
            'region' => 'Canada & United States (Wi-Fi / Existing Data)',
            'data_gb' => 0.0,
            'validity_days' => 30,
            'minutes_limit' => 75,
            'sms_limit' => 50,
            'base_price' => 0.00,
            'retail_override' => 5.00,
            'talk_text' => 'Includes Dedicated # · CA/US Talk & Text Included + Unlimited App-to-App',
            'mode' => 'LIVE VOIP',
        ],
        [
            'plan_code' => 'mx_ca_us_unlimited_1d',
            'name' => 'Daily Unlimited Data Pass',
            'region' => 'Canada & United States (5G/LTE)',
            'data_gb' => -1.0,
            'validity_days' => 1,
            'minutes_limit' => 0,
            'sms_limit' => 0,
            'base_price' => 2.20,
            'retail_override' => 5.00,
            'talk_text' => 'Unlimited 24h High-Speed Data · Unlimited App-to-App Calls & Text',
            'mode' => 'LIVE eSIM',
        ],
        [
            'plan_code' => 'mx_ca_us_3gb_30d',
            'name' => 'North America Talk & Text + 3GB Data',
            'region' => 'Canada & United States (5G/LTE)',
            'data_gb' => 3.0,
            'validity_days' => 30,
            'minutes_limit' => 75,
            'sms_limit' => 40,
            'base_price' => 5.22,
            'retail_override' => 15.00,
            'talk_text' => 'Includes Dedicated # · CA/US Talk & Text Included + Unlimited App-to-App',
            'mode' => 'LIVE eSIM',
        ],
        [
            'plan_code' => 'mx_ca_3gb_unlimited_30d',
            'name' => 'Canada Unlimited Talk & Text + 3GB Data',
            'region' => 'Canada & United States (5G/LTE)',
            'data_gb' => 3.0,
            'validity_days' => 30,
            'minutes_limit' => 1000,
            'sms_limit' => 500,
            'base_price' => 5.22,
            'retail_override' => 25.00,
            'talk_text' => 'Includes Dedicated # · CA/US Talk & Text Included + Unlimited App-to-App',
            'mode' => 'LIVE eSIM',
        ],
        [
            'plan_code' => 'mx_ca_10gb_30d',
            'name' => 'Coast-to-Coast 10GB Talk & Text',
            'region' => 'Nationwide (5G/LTE)',
            'data_gb' => 10.0,
            'validity_days' => 30,
            'minutes_limit' => 150,
            'sms_limit' => 75,
            'base_price' => 16.10,
            'retail_override' => 35.00,
            'talk_text' => 'Includes Dedicated # · CA/US Talk & Text Included + Unlimited App-to-App',
            'mode' => 'LIVE eSIM',
        ],
        [
            'plan_code' => 'mx_ca_20gb_30d',
            'name' => 'Coast-to-Coast 20GB Talk & Text',
            'region' => 'Nationwide (5G/LTE)',
            'data_gb' => 20.0,
            'validity_days' => 30,
            'minutes_limit' => 150,
            'sms_limit' => 75,
            'base_price' => 16.10,
            'retail_override' => 50.00,
            'orderable' => false,
            'mode' => 'ESTIMATED PRICE',
            'talk_text' => 'Includes Dedicated # · CA/US Talk & Text Included + Unlimited App-to-App',
        ],
        [
            'plan_code' => 'mx_ca_coast_50gb_30d',
            'name' => 'Coast-to-Coast 50GB Talk & Text',
            'region' => 'Nationwide (5G/LTE)',
            'data_gb' => 50.0,
            'validity_days' => 30,
            'minutes_limit' => 150,
            'sms_limit' => 75,
            'base_price' => 32.00,
            'retail_override' => 75.00,
            'orderable' => false,
            'mode' => 'ESTIMATED PRICE',
            'talk_text' => 'Includes Dedicated # · CA/US Talk & Text Included + Unlimited App-to-App',
        ],
        [
            'plan_code' => 'mx_ca_50gb_30d',
            'name' => 'Canada US Pro Unlimited Data + Talk & Text',
            'region' => 'United States (5G/LTE)',
            'data_gb' => -1.0,
            'validity_days' => 30,
            'minutes_limit' => 3000,
            'sms_limit' => 1500,
            'base_price' => 92.29,
            'retail_override' => 80.00,
            'regular_override' => 100.00,
            'talk_text' => 'Unlimited 5G/LTE Data · Includes Dedicated # · CA/US Talk & Text Included + App-to-App',
            'mode' => 'LIVE eSIM',
        ],
    ];
    $usdToCad = 1.4266;
    $didMonthlyCad = 1.43; // $1.00 USD/mo Telnyx DID lease
    $stripeRate = 0.029;
    $stripeFixedCad = 0.30;
    foreach ($plans as &$p) {
        if (isset($p['retail_override'])) {
            $markedUp = (float)$p['retail_override'];
            unset($p['retail_override']);
        } else {
            $cadCost = ($p['base_price'] * $usdToCad) + $didMonthlyCad;
            $withMarkupAndStripe = ($cadCost * 1.30 + $stripeFixedCad) / (1 - $stripeRate);
            $markedUp = (float)ceil($withMarkupAndStripe);
        }
        if (isset($p['regular_override'])) {
            $p['regular_usd'] = (float)$p['regular_override'];
            unset($p['regular_override']);
        }
        $p['price_usd'] = $markedUp;
        $p['retail_usd'] = $markedUp;
        $p['currency'] = 'USD';
        $p['orderable'] = (bool)($p['orderable'] ?? true);
    }
    unset($p);
    return $plans;
}

function telecom_parse_lpa_fields(string $lpaCode): array
{
    $parts = explode('$', trim($lpaCode));
    return [
        'smdp_address' => $parts[1] ?? 'rsp.megaesim.com',
        'activation_code' => $parts[2] ?? '',
    ];
}

function telecom_megaesim_provision(PDO $pdo, int $userId, string $planCode, string $linkedNumber = ''): array
{
    $catalogue = telecom_megaesim_catalogue();
    $selected = $catalogue[0];
    foreach ($catalogue as $item) {
        if ($item['plan_code'] === $planCode) {
            $selected = $item;
            break;
        }
    }

    $apiKey = telecom_megaesim_key();
    $baseUrl = rtrim((string)telecom_config('megaesim_base_url', 'https://megaesim.com/api/v1'), '/');
    $remoteOrder = null;

    if ($apiKey !== '' && function_exists('curl_init')) {
        try {
            $ch = curl_init($baseUrl . '/orders');
            if ($ch !== false) {
                curl_setopt_array($ch, [
                    CURLOPT_POST => true,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_CONNECTTIMEOUT => 4,
                    CURLOPT_TIMEOUT => 8,
                    CURLOPT_HTTPHEADER => [
                        'Content-Type: application/json',
                        'Accept: application/json',
                        'Authorization: Bearer ' . $apiKey,
                        'X-API-Key: ' . $apiKey,
                    ],
                    CURLOPT_POSTFIELDS => json_encode([
                        'package_id' => $selected['plan_code'],
                        'quantity' => 1,
                        'mode' => 'test',
                        'label' => 'BIT',
                    ], JSON_UNESCAPED_SLASHES),
                ]);
                $resp = curl_exec($ch);
                $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
                curl_close($ch);
                if ($code >= 200 && $code < 300 && is_string($resp)) {
                    $decoded = json_decode($resp, true);
                    if (is_array($decoded)) {
                        $remoteOrder = $decoded;
                    }
                }
            }
        } catch (Throwable $e) {}
    }

    $orderId = (string)($remoteOrder['order_id'] ?? $remoteOrder['id'] ?? ('MX-LIVE-' . strtoupper(bin2hex(random_bytes(4)))));
    $iccid = (string)($remoteOrder['iccid'] ?? ('8901260' . random_int(100000000000, 999999999999)));
    $activationToken = strtoupper(bin2hex(random_bytes(8)));
    $smdpRemote = (string)($remoteOrder['smdp_address'] ?? $remoteOrder['smdp'] ?? 'rsp.megaesim.com');
    $matchingIdRemote = (string)($remoteOrder['activation_code'] ?? $remoteOrder['matching_id'] ?? $activationToken);
    $lpaCode = (string)($remoteOrder['lpa'] ?? $remoteOrder['qr_code_text'] ?? ("LPA:1\${$smdpRemote}\${$matchingIdRemote}"));
    $lpaParts = telecom_parse_lpa_fields($lpaCode);
    $dataUsedGb = isset($remoteOrder['data_used_gb']) ? (float)$remoteOrder['data_used_gb'] : 0.05;
    $status = (string)($remoteOrder['status'] ?? 'active');
    $modeLabel = is_array($remoteOrder) ? 'live' : 'active';

    $now = gmdate('Y-m-d H:i:s');
    $expiresAt = gmdate('Y-m-d H:i:s', time() + ((int)$selected['validity_days'] * 86400));

    $ins = $pdo->prepare('INSERT INTO beyond_telecom_esims (user_id, order_id, plan_code, plan_name, region, data_gb, data_used_gb, validity_days, iccid, lpa_code, linked_number, status, mode, created_at, expires_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $ins->execute([
        $userId,
        $orderId,
        $selected['plan_code'],
        $selected['name'],
        $selected['region'],
        $selected['data_gb'],
        $dataUsedGb,
        $selected['validity_days'],
        $iccid,
        $lpaCode,
        $linkedNumber,
        $status,
        $modeLabel,
        $now,
        $expiresAt,
    ]);

    return [
        'id' => (int)$pdo->lastInsertId(),
        'order_id' => $orderId,
        'plan_code' => $selected['plan_code'],
        'plan_name' => $selected['name'],
        'region' => $selected['region'],
        'data_gb' => (float)$selected['data_gb'],
        'data_used_gb' => $dataUsedGb,
        'validity_days' => (int)$selected['validity_days'],
        'iccid' => $iccid,
        'lpa_code' => $lpaCode,
        'smdp_address' => $lpaParts['smdp_address'],
        'activation_code' => $lpaParts['activation_code'],
        'linked_number' => $linkedNumber,
        'linked_formatted' => $linkedNumber !== '' ? telecom_format_display($linkedNumber) : 'Unassigned',
        'status' => $status,
        'mode' => $modeLabel,
        'api_key_prefix' => substr($apiKey, 0, 15) . '...',
        'created_at' => $now,
        'expires_at' => $expiresAt,
    ];
}

function telecom_user_esims(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare('SELECT * FROM beyond_telecom_esims WHERE user_id = ? ORDER BY id DESC');
    $stmt->execute([$userId]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $list = [];
    foreach ($rows as $r) {
        $linkedRaw = (string)$r['linked_number'];
        if (preg_match('/^\+1\d{3}555\d{4}$/', $linkedRaw)) {
            $linkedRaw = BEYOND_HEAD_OFFICE_E164;
        }
        $lpaParts = telecom_parse_lpa_fields((string)$r['lpa_code']);
        $list[] = [
            'id' => (int)$r['id'],
            'order_id' => (string)$r['order_id'],
            'plan_code' => (string)$r['plan_code'],
            'plan_name' => (string)$r['plan_name'],
            'region' => (string)$r['region'],
            'data_gb' => (float)$r['data_gb'],
            'data_used_gb' => (float)$r['data_used_gb'],
            'validity_days' => (int)$r['validity_days'],
            'iccid' => (string)$r['iccid'],
            'lpa_code' => (string)$r['lpa_code'],
            'smdp_address' => $lpaParts['smdp_address'],
            'activation_code' => $lpaParts['activation_code'],
            'linked_number' => $linkedRaw,
            'linked_formatted' => $linkedRaw !== '' ? telecom_format_display($linkedRaw) : 'Unassigned',
            'status' => (string)$r['status'],
            'mode' => (string)$r['mode'] === 'sandbox' ? 'active' : (string)$r['mode'],
            'created_at' => (string)$r['created_at'],
            'expires_at' => (string)$r['expires_at'],
        ];
    }
    return $list;
}

/**
 * Compute current billing-month PSTN voice, PSTN SMS, and eSIM data usage
 * plus break-even fair-use throttle status for the user's active plan.
 */
function telecom_usage_summary(PDO $pdo, int $userId, ?array $esims = null): array
{
    if ($esims === null) {
        $esims = telecom_user_esims($pdo, $userId);
    }

    $catalogue = [];
    foreach (telecom_megaesim_catalogue() as $plan) {
        $catalogue[$plan['plan_code']] = $plan;
    }

    $activePlan = $catalogue['beyond_talk_text_30d'];
    $dataUsedGb = 0.0;
    $dataLimitGb = 0.0;
    $bestRank = -1;

    foreach ($esims as $esim) {
        if (($esim['status'] ?? '') !== 'active') {
            continue;
        }
        $code = (string)($esim['plan_code'] ?? '');
        $planMeta = $catalogue[$code] ?? null;
        $rank = $planMeta ? ((int)($planMeta['minutes_limit'] ?? 0) + (int)($planMeta['sms_limit'] ?? 0)) : 0;
        if ($planMeta && $rank >= $bestRank) {
            $bestRank = $rank;
            $activePlan = $planMeta;
        }
        $gb = (float)($esim['data_gb'] ?? 0);
        if ($gb < 0) {
            $dataLimitGb = -1.0;
        } elseif ($dataLimitGb >= 0) {
            $dataLimitGb += $gb;
        }
        $dataUsedGb += (float)($esim['data_used_gb'] ?? 0);
    }

    $periodStart = gmdate('Y-m-01 00:00:00');
    $resetsAt = gmdate('Y-m-01', strtotime('first day of next month UTC'));

    $callStmt = $pdo->prepare("SELECT COALESCE(SUM(duration_seconds), 0) FROM beyond_telecom_calls WHERE (caller_user_id = ? OR callee_user_id = ?) AND routing_mode != 'internal_network' AND started_at >= ?");
    $callStmt->execute([$userId, $userId, $periodStart]);
    $totalSec = (int)$callStmt->fetchColumn();
    $minutesUsed = $totalSec > 0 ? (int)ceil($totalSec / 60) : 0;

    $smsStmt = $pdo->prepare("SELECT COUNT(*) FROM beyond_telecom_messages WHERE (sender_user_id = ? OR recipient_user_id = ?) AND channel = 'sms' AND routing_mode != 'internal_network' AND created_at >= ?");
    $smsStmt->execute([$userId, $userId, $periodStart]);
    $smsUsed = (int)$smsStmt->fetchColumn();

    $minutesLimit = (int)($activePlan['minutes_limit'] ?? 75);
    $smsLimit = (int)($activePlan['sms_limit'] ?? 50);
    $isAdmin = telecom_is_admin();

    $currentMonth = gmdate('Y-m');
    $optStmt = $pdo->prepare("SELECT id FROM beyond_telecom_sessions WHERE user_id = ? AND channel = 'base_rate_opt_in' AND external_number = ? LIMIT 1");
    $optStmt->execute([$userId, $currentMonth]);
    $baseRateAccepted = (bool)$optStmt->fetchColumn();

    $minutesPct = $minutesLimit > 0 ? min(100, (int)round(($minutesUsed / $minutesLimit) * 100)) : ($minutesUsed > 0 ? 100 : 0);
    $smsPct = $smsLimit > 0 ? min(100, (int)round(($smsUsed / $smsLimit) * 100)) : ($smsUsed > 0 ? 100 : 0);
    $dataPct = $dataLimitGb < 0 ? 100 : ($dataLimitGb > 0 ? min(100, (int)round(($dataUsedGb / $dataLimitGb) * 100)) : 0);

    $minutesAtLimit = !$isAdmin && $minutesUsed >= $minutesLimit;
    $smsAtLimit = !$isAdmin && $smsUsed >= $smsLimit;
    $minutesNear = !$isAdmin && !$minutesAtLimit && $minutesPct >= 80;
    $smsNear = !$isAdmin && !$smsAtLimit && $smsPct >= 80;

    return [
        'plan_code' => (string)$activePlan['plan_code'],
        'plan_name' => (string)$activePlan['name'],
        'period_start' => $periodStart,
        'resets_at' => $resetsAt,
        'is_admin' => $isAdmin,
        'overage_rate_cad' => 0.02,
        'base_rate_accepted' => $baseRateAccepted,
        'base_rate_active' => $baseRateAccepted && ($minutesAtLimit || $smsAtLimit),
        'minutes_used' => $minutesUsed,
        'minutes_limit' => $minutesLimit,
        'minutes_pct' => $minutesPct,
        'minutes_near_limit' => $minutesNear,
        'minutes_throttled' => $minutesAtLimit && !$baseRateAccepted,
        'sms_used' => $smsUsed,
        'sms_limit' => $smsLimit,
        'sms_pct' => $smsPct,
        'sms_near_limit' => $smsNear,
        'sms_throttled' => $smsAtLimit && !$baseRateAccepted,
        'data_used_gb' => round($dataUsedGb, 2),
        'data_limit_gb' => round($dataLimitGb, 2),
        'data_pct' => $dataPct,
    ];
}

/**
 * Throttle outbound PSTN voice or SMS once the user's break-even monthly quota is reached,
 * unless they have accepted the standard base rate ($0.02 CAD/min & $0.02 CAD/SMS).
 * App-to-App Beyond Phone calls and Beyond DM / WhatsApp / IG / FB messages are never throttled.
 */
function telecom_enforce_pstn_quota(PDO $pdo, int $userId, string $kind): void
{
    $usage = telecom_usage_summary($pdo, $userId);
    if ($usage['is_admin']) {
        return;
    }
    if ($kind === 'minutes' && $usage['minutes_throttled']) {
        telecom_reply(429, [
            'error' => sprintf(
                'You have reached your %s threshold (%d/%d mins). Accept the standard base rate ($0.02 CAD/min) via SMS/Profile or choose a Top-Up Plan to continue PSTN calling (App-to-App remains unlimited).',
                $usage['plan_name'],
                $usage['minutes_used'],
                $usage['minutes_limit']
            ),
            'requires_base_rate_accept' => true,
            'usage' => $usage,
        ]);
    }
    if ($kind === 'sms' && $usage['sms_throttled']) {
        telecom_reply(429, [
            'error' => sprintf(
                'You have reached your %s threshold (%d/%d SMS). Accept the standard base rate ($0.02 CAD/SMS) via SMS/Profile or choose a Top-Up Plan to continue PSTN texting (App-to-App & WhatsApp remain unlimited).',
                $usage['plan_name'],
                $usage['sms_used'],
                $usage['sms_limit']
            ),
            'requires_base_rate_accept' => true,
            'usage' => $usage,
        ]);
    }
}

/**
 * Sync rotating single-use Free Trial eSIM LPAs from live.php into DB pool,
 * check freshness (only unclaimed LPAs are fresh), and return visitor status.
 */
function telecom_trial_visitor_key(int $userId): string
{
    $sid = session_id();
    if ($userId > 0 && !isset($_SESSION['beyond_guest_id'])) {
        return 'user:' . $userId;
    }
    if ($sid !== '') {
        return 'sid:' . substr(hash('sha256', $sid), 0, 24);
    }
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    return 'ip:' . substr(hash('sha256', $ip), 0, 24);
}

function telecom_trial_esim_sync_pool(PDO $pdo): void
{
    $pool = telecom_config('trial_esim_pool', []);
    if (!is_array($pool)) {
        $pool = [];
    }
    $single = trim((string)telecom_config('trial_esim_lpa', ''));
    if ($single !== '' && !in_array($single, $pool, true)) {
        array_unshift($pool, $single);
    }
    if (empty($pool)) {
        return;
    }
    $isSqlite = ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite');
    $sql = $isSqlite
        ? "INSERT OR IGNORE INTO beyond_telecom_trial_pool (lpa_code, label, status, created_at) VALUES (?, 'Free Trial eSIM', 'available', ?)"
        : "INSERT IGNORE INTO beyond_telecom_trial_pool (lpa_code, label, status, created_at) VALUES (?, 'Free Trial eSIM', 'available', ?)";
    $stmt = $pdo->prepare($sql);
    $now = gmdate('Y-m-d H:i:s');
    foreach ($pool as $rawLpa) {
        $lpa = trim((string)$rawLpa);
        if ($lpa !== '') {
            $stmt->execute([$lpa, $now]);
        }
    }
}

function telecom_trial_esim_config(?PDO $pdo = null, int $userId = 0): array
{
    $freshRemaining = 0;
    $claimedLpa = '';
    if ($pdo instanceof PDO) {
        telecom_trial_esim_sync_pool($pdo);
        $freshRemaining = (int)$pdo->query("SELECT COUNT(*) FROM beyond_telecom_trial_pool WHERE status = 'available'")->fetchColumn();
        $vkey = telecom_trial_visitor_key($userId);
        $cutoff = gmdate('Y-m-d H:i:s', time() - 7 * 86400);
        $cStmt = $pdo->prepare("SELECT lpa_code FROM beyond_telecom_trial_pool WHERE claimed_by_key = ? AND claimed_at >= ? ORDER BY id DESC LIMIT 1");
        $cStmt->execute([$vkey, $cutoff]);
        $claimedLpa = trim((string)($cStmt->fetchColumn() ?: ''));
    }

    $parts = $claimedLpa !== '' ? telecom_parse_lpa_fields($claimedLpa) : ['smdp_address' => '', 'activation_code' => ''];
    return [
        'enabled' => true,
        'title' => trim((string)telecom_config('trial_esim_title', 'Free 1 GB · 7-Day Trial')) ?: 'Free 1 GB · 7-Day Trial',
        'subtitle' => trim((string)telecom_config('trial_esim_subtitle', 'Need emergency data? Pick CA, EU, or Global (US)')) ?: 'Need emergency data? Pick CA, EU, or Global (US)',
        'lpa_code' => $claimedLpa,
        'smdp_address' => $parts['smdp_address'],
        'activation_code' => $parts['activation_code'],
        'fresh_remaining' => $freshRemaining,
        'already_claimed' => $claimedLpa !== '',
        'source_url' => 'https://esimdb.com/canada',
    ];
}

/**
 * Push a Beyond-1 / Beyond ID in-app alert into user_notifications
 * when the user has in_app_notifications and the specific channel preference enabled.
 */
function telecom_notify_user_alert(PDO $pdo, int $userId, string $prefKey, string $type, string $title, string $body, string $actionUrl = '/beyond-phone/'): void
{
    if ($userId <= 0 || !in_array($prefKey, ['call_notifications', 'sms_notifications'], true)) {
        return;
    }
    try {
        $prefStmt = $pdo->prepare("SELECT in_app_notifications, {$prefKey} FROM user_preferences WHERE user_id = ? LIMIT 1");
        $prefStmt->execute([$userId]);
        $prefs = $prefStmt->fetch(PDO::FETCH_ASSOC);
        if (!$prefs || (int)($prefs['in_app_notifications'] ?? 0) !== 1 || (int)($prefs[$prefKey] ?? 0) !== 1) {
            return;
        }
        $ins = $pdo->prepare('INSERT INTO user_notifications (user_id, type, title, body, action_url, created_at) VALUES (?, ?, ?, ?, ?, ?)');
        $ins->execute([$userId, $type, $title, $body, $actionUrl, gmdate('Y-m-d H:i:s')]);
    } catch (Throwable $e) {
        // Non-fatal if user_notifications/user_preferences is unavailable
    }
}

function telecom_trial_esim_claim(PDO $pdo, int $userId, string $region = ''): array
{
    telecom_trial_esim_sync_pool($pdo);
    $vkey = telecom_trial_visitor_key($userId);
    $cutoff = gmdate('Y-m-d H:i:s', time() - 7 * 86400);

    $existingStmt = $pdo->prepare("SELECT lpa_code FROM beyond_telecom_trial_pool WHERE claimed_by_key = ? AND claimed_at >= ? ORDER BY id DESC LIMIT 1");
    $existingStmt->execute([$vkey, $cutoff]);
    $existingLpa = trim((string)($existingStmt->fetchColumn() ?: ''));
    if ($existingLpa !== '') {
        return telecom_trial_esim_config($pdo, $userId);
    }

    $regionHint = match (strtoupper(trim($region))) {
        'CA', 'CAD' => '16F5QBS',
        'EU' => '1M01AR7',
        'US', 'GLOBAL' => '1OL4AXI',
        default => '',
    };

    $pdo->beginTransaction();
    try {
        $row = null;
        if ($regionHint !== '') {
            $hintStmt = $pdo->prepare("SELECT id, lpa_code FROM beyond_telecom_trial_pool WHERE status = 'available' AND lpa_code LIKE ? ORDER BY id ASC LIMIT 1");
            $hintStmt->execute(['%' . $regionHint . '%']);
            $row = $hintStmt->fetch(PDO::FETCH_ASSOC) ?: null;
        }
        if (!$row) {
            $nextStmt = $pdo->query("SELECT id, lpa_code FROM beyond_telecom_trial_pool WHERE status = 'available' ORDER BY id ASC LIMIT 1");
            $row = $nextStmt->fetch(PDO::FETCH_ASSOC) ?: null;
        }
        if (!$row) {
            $pdo->rollBack();
            telecom_reply(404, ['error' => 'All fresh free trial eSIMs have been claimed. Add more LPAs to trial_esim_pool in live.php or check esimdb.com/canada.']);
        }
        $upd = $pdo->prepare("UPDATE beyond_telecom_trial_pool SET status = 'claimed', claimed_by_key = ?, claimed_at = ? WHERE id = ? AND status = 'available'");
        $upd->execute([$vkey, gmdate('Y-m-d H:i:s'), (int)$row['id']]);
        if ($upd->rowCount() < 1) {
            $pdo->rollBack();
            telecom_reply(409, ['error' => 'That trial eSIM was just claimed by another visitor. Please click again for the next fresh QR.']);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return telecom_trial_esim_config($pdo, $userId);
}
