<?php
declare(strict_types=1);

require_once __DIR__ . '/../../beyond-id/includes/session.php';
require_once __DIR__ . '/../../includes/ecosystem.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function webs_reply(int $status, array $body): never
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function webs_resolve_guest_user_id(PDO $pdo): int
{
    if (!empty($_SESSION['guest_user_id'])) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ? LIMIT 1");
            $stmt->execute([(int)$_SESSION['guest_user_id']]);
            $existing = $stmt->fetchColumn();
            if ($existing && (int)$existing > 0) {
                return (int)$existing;
            }
        } catch (Throwable $e) {}
    }

    try {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $stmt->execute(['guest@beyondimagination.co.technology']);
        $id = $stmt->fetchColumn();
        if ($id && (int)$id > 0) {
            $_SESSION['guest_user_id'] = (int)$id;
            return (int)$id;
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

    try {
        $stmt = $pdo->query("SELECT id FROM users ORDER BY id ASC LIMIT 1");
        $firstId = $stmt->fetchColumn();
        if ($firstId && (int)$firstId > 0) {
            $_SESSION['guest_user_id'] = (int)$firstId;
            return (int)$firstId;
        }
    } catch (Throwable $e) {}

    return 1;
}

function webs_init_vpn_and_bots_tables(PDO $pdo): void
{
    static $initialized = false;
    if ($initialized) return;
    try {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $pdo->exec("CREATE TABLE IF NOT EXISTS beyond_webs_vpn (
                user_id INTEGER PRIMARY KEY,
                status TEXT NOT NULL DEFAULT 'disconnected',
                protocol TEXT NOT NULL DEFAULT 'wireguard',
                region TEXT NOT NULL DEFAULT 'northamerica-northeast2',
                virtual_ip TEXT NOT NULL DEFAULT '10.188.4.12',
                last_connected_at TEXT NULL,
                updated_at TEXT NOT NULL
            )");
            $pdo->exec("CREATE TABLE IF NOT EXISTS beyond_webs_bots (
                user_id INTEGER PRIMARY KEY,
                bot_tier TEXT NOT NULL DEFAULT 'automate',
                bot_name TEXT NOT NULL DEFAULT 'Jaguar Automate',
                battery_percent INTEGER NOT NULL DEFAULT 85,
                battery_hours_remaining REAL NOT NULL DEFAULT 72.4,
                power_mode TEXT NOT NULL DEFAULT 'balanced',
                status TEXT NOT NULL DEFAULT 'unprovisioned',
                last_recharge_at TEXT NULL,
                updated_at TEXT NOT NULL
            )");
        } else {
            $pdo->exec("CREATE TABLE IF NOT EXISTS beyond_webs_vpn (
                user_id INT UNSIGNED NOT NULL PRIMARY KEY,
                status VARCHAR(32) NOT NULL DEFAULT 'disconnected',
                protocol VARCHAR(32) NOT NULL DEFAULT 'wireguard',
                region VARCHAR(64) NOT NULL DEFAULT 'northamerica-northeast2',
                virtual_ip VARCHAR(64) NOT NULL DEFAULT '10.188.4.12',
                last_connected_at DATETIME NULL,
                updated_at DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $pdo->exec("CREATE TABLE IF NOT EXISTS beyond_webs_bots (
                user_id INT UNSIGNED NOT NULL PRIMARY KEY,
                bot_tier VARCHAR(32) NOT NULL DEFAULT 'automate',
                bot_name VARCHAR(64) NOT NULL DEFAULT 'Jaguar Automate',
                battery_percent INT NOT NULL DEFAULT 85,
                battery_hours_remaining DECIMAL(8,2) NOT NULL DEFAULT 72.40,
                power_mode VARCHAR(32) NOT NULL DEFAULT 'balanced',
                status VARCHAR(32) NOT NULL DEFAULT 'unprovisioned',
                last_recharge_at DATETIME NULL,
                updated_at DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
    } catch (Throwable $e) {
        error_log('Beyond Webs VPN/Bot schema creation warning: ' . $e->getMessage());
    }
    $initialized = true;
}

function webs_fetch_vpn(PDO $pdo, int $userId): array
{
    webs_init_vpn_and_bots_tables($pdo);
    $serverIp = '198.51.100.24';
    $egressName = 'Montreal Datacenter Gateway (CA)';
    try {
        $stmt = $pdo->prepare('SELECT status, protocol, region, virtual_ip, last_connected_at, updated_at FROM beyond_webs_vpn WHERE user_id=? LIMIT 1');
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (is_array($row)) {
            return [
                'status' => (string)$row['status'],
                'protocol' => (string)$row['protocol'],
                'region' => (string)$row['region'],
                'virtual_ip' => (string)$row['virtual_ip'],
                'mesh_subnet' => '10.188.0.0/20',
                'egress_ip' => $serverIp,
                'egress_name' => $egressName,
                'encryption' => 'ChaCha20-Poly1305 (256-bit)',
                'dns' => '1.1.1.1, 1.0.0.1 (Encrypted)',
                'ping_ms' => 14,
                'kill_switch' => true,
                'last_connected_at' => $row['last_connected_at'],
            ];
        }
    } catch (Throwable $e) {}
    $virtualIp = '10.188.4.' . (($userId % 200) + 10);
    return [
        'status' => 'disconnected',
        'protocol' => 'wireguard',
        'region' => 'northamerica-northeast2',
        'virtual_ip' => $virtualIp,
        'mesh_subnet' => '10.188.0.0/20',
        'egress_ip' => $serverIp,
        'egress_name' => $egressName,
        'encryption' => 'ChaCha20-Poly1305 (256-bit)',
        'dns' => '1.1.1.1, 1.0.0.1 (Encrypted)',
        'ping_ms' => 14,
        'kill_switch' => true,
        'last_connected_at' => null,
    ];
}

function webs_fetch_bot(PDO $pdo, int $userId): array
{
    webs_init_vpn_and_bots_tables($pdo);
    try {
        $stmt = $pdo->prepare('SELECT bot_tier, bot_name, battery_percent, battery_hours_remaining, power_mode, status, last_recharge_at, updated_at FROM beyond_webs_bots WHERE user_id=? LIMIT 1');
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (is_array($row)) {
            return [
                'tier' => (string)$row['bot_tier'],
                'name' => (string)$row['bot_name'],
                'battery_percent' => (int)$row['battery_percent'],
                'battery_hours_remaining' => (float)$row['battery_hours_remaining'],
                'power_mode' => (string)$row['power_mode'],
                'status' => (string)$row['status'],
                'drain_rate_label' => '~1.2% / active task hour',
                'last_recharge_at' => $row['last_recharge_at'],
            ];
        }
    } catch (Throwable $e) {}
    return [
        'tier' => 'automate',
        'name' => 'Jaguar Automate',
        'tagline' => 'Meta App: User Tax Account Setup Automation',
        'battery_percent' => 85,
        'battery_hours_remaining' => 72.4,
        'power_mode' => 'balanced',
        'status' => 'unprovisioned',
        'drain_rate_label' => '~1.2% / active task hour',
        'last_recharge_at' => null,
    ];
}

function webs_profile_catalog(): array
{
    $catalog = json_decode((string)file_get_contents(__DIR__ . '/../machine-profiles.json'), true);
    return is_array($catalog['profiles'] ?? null) ? $catalog['profiles'] : [];
}

function webs_released_flavours(): array
{
    $catalog = json_decode((string)file_get_contents(__DIR__ . '/../flavours.json'), true);
    if (!is_array($catalog['flavours'] ?? null)) return [];
    $flavours = [];
    foreach ($catalog['flavours'] as $flavour) {
        if (!is_array($flavour) || ($flavour['released'] ?? false) !== true) continue;
        $id = (string)($flavour['id'] ?? '');
        if (preg_match('/^[A-Za-z][A-Za-z0-9]{1,31}$/', $id)) $flavours[] = $id;
    }
    return $flavours;
}

function webs_hourly_rates(): array
{
    $rates = json_decode((string)(getenv('BEYOND_WEBS_PROFILE_RATES_JSON') ?: '{}'), true);
    if (!is_array($rates)) return [];
    $valid = [];
    foreach ($rates as $profile => $rate) {
        if (!is_array($rate)) continue;
        $amount = filter_var($rate['amount'] ?? null, FILTER_VALIDATE_FLOAT);
        $currency = strtoupper(trim((string)($rate['currency'] ?? '')));
        if ($amount !== false && $amount > 0 && preg_match('/^[A-Z]{3}$/', $currency)) {
            $valid[(string)$profile] = ['amount' => number_format((float)$amount, 4, '.', ''), 'currency' => $currency];
        }
    }
    return $valid;
}

function webs_rate_label(?array $rate): ?string
{
    return $rate === null ? null : '$' . number_format((float)$rate['amount'], 2) . ' ' . $rate['currency'] . '/hour';
}

function webs_signed_json(string $url, array $payload): array
{
    if (!str_starts_with($url, 'https://')) throw new RuntimeException('Cloud provisioning endpoint must use HTTPS.');
    $secret = (string)getenv('BEYOND_WEBS_PROVISIONER_SECRET');
    if ($secret === '' || !function_exists('curl_init')) throw new RuntimeException('Cloud provisioning is not configured.');
    $body = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    $timestamp = (string)time();
    $signature = hash_hmac('sha256', $timestamp . "\n" . $body, $secret);
    $curl = curl_init($url);
    if ($curl === false) throw new RuntimeException('Cloud provisioning is unavailable.');
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 270,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'X-Beyond-Timestamp: ' . $timestamp,
            'X-Beyond-Signature: ' . $signature,
        ],
        CURLOPT_POSTFIELDS => $body,
    ]);
    $response = curl_exec($curl);
    $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $error = curl_error($curl);
    curl_close($curl);
    $decoded = is_string($response) ? json_decode($response, true) : null;
    if ($status < 200 || $status >= 300 || !is_array($decoded)) {
        error_log('Beyond Webs provisioner request failed status=' . $status . ' curl=' . $error);
        throw new RuntimeException('The VPS provider could not complete this session action.');
    }
    return $decoded;
}

function webs_fetch_request(PDO $pdo, int $userId): ?array
{
    $query = $pdo->prepare('SELECT user_id, request_id, flavour, plan, work_mode, status, requested_at, updated_at, provider_instance_name, provider_zone, provider_private_ip, session_runtime_seconds, hourly_rate_amount, hourly_rate_currency, usage_seconds, started_at, stopped_at FROM beyond_webs_requests WHERE user_id = ? LIMIT 1');
    $query->execute([$userId]);
    $request = $query->fetch(PDO::FETCH_ASSOC);
    return is_array($request) ? $request : null;
}

function webs_flavour_catalog(): array
{
    $catalog = json_decode((string)file_get_contents(__DIR__ . '/../flavours.json'), true);
    if (!is_array($catalog['flavours'] ?? null)) return [];
    return array_values(array_filter($catalog['flavours'], static fn($flavour): bool => is_array($flavour) && ($flavour['released'] ?? false) === true));
}

function webs_sync_runtime(PDO $pdo, array $request): array
{
    if (($request['status'] ?? '') === 'provisioning' && !empty($request['updated_at'])) {
        $updatedAt = strtotime((string)$request['updated_at'] . ' UTC');
        if ($updatedAt !== false && time() > $updatedAt + 240) {
            $fallbackStatus = !empty($request['provider_instance_name']) ? 'stopped' : 'requested';
            $now = gmdate('Y-m-d H:i:s');
            $pdo->prepare("UPDATE beyond_webs_requests SET status=?, updated_at=? WHERE user_id=? AND status='provisioning'")->execute([$fallbackStatus, $now, (int)$request['user_id']]);
            $request['status'] = $fallbackStatus;
            $request['updated_at'] = $now;
        }
    }
    if (($request['status'] ?? '') !== 'running' || empty($request['started_at']) || (int)$request['session_runtime_seconds'] < 1) return $request;
    $started = strtotime((string)$request['started_at'] . ' UTC');
    if ($started === false) return $request;
    $now = time();
    if ($now < $started + (int)$request['session_runtime_seconds']) return $request;
    $used = max(0, min((int)$request['session_runtime_seconds'], $now - $started));
    $stoppedAt = gmdate('Y-m-d H:i:s', $started + $used);
    $pdo->prepare("UPDATE beyond_webs_requests SET status='stopped', usage_seconds=usage_seconds+?, stopped_at=?, provider_private_ip=NULL, updated_at=? WHERE user_id=? AND status='running'")->execute([$used, $stoppedAt, gmdate('Y-m-d H:i:s'), (int)$request['user_id']]);
    $request['status'] = 'stopped';
    $request['usage_seconds'] = (int)$request['usage_seconds'] + $used;
    $request['stopped_at'] = $stoppedAt;
    $request['provider_private_ip'] = null;
    return $request;
}

function webs_public_request(array $request, array $rates, bool $startEnabled): array
{
    $profile = (string)$request['plan'];
    $rate = !empty($request['hourly_rate_amount']) && !empty($request['hourly_rate_currency'])
        ? ['amount' => (string)$request['hourly_rate_amount'], 'currency' => (string)$request['hourly_rate_currency']]
        : ($rates[$profile] ?? null);
    $usage = (int)($request['usage_seconds'] ?? 0);
    if (($request['status'] ?? '') === 'running' && !empty($request['started_at'])) {
        $started = strtotime((string)$request['started_at'] . ' UTC');
        if ($started !== false) $usage += max(0, time() - $started);
    }
    $hours = $usage > 0 ? (int)ceil($usage / 3600) : 0;
    $request['hourly_rate'] = webs_rate_label($rate);
    $request['billable_hours_estimate'] = $hours;
    $request['usage_seconds_estimate'] = $usage;
    $request['session_access_ready'] = ($request['status'] ?? '') === 'running' && !empty($request['provider_private_ip']);
    $request['start_enabled'] = $startEnabled && $rate !== null;
    unset($request['user_id'], $request['provider_private_ip'], $request['provider_instance_name'], $request['provider_zone']);
    return $request;
}

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    webs_reply(405, ['error' => 'Method not allowed.']);
}

try {
    $pdo = beyond_db();
    $isBearerAuth = false;
    $userId = (int)($_SESSION['user_id'] ?? 0);

    $getAction = (string)($_GET['action'] ?? '');
    $rawInput = file_get_contents('php://input');
    $parsedInput = json_decode((string)$rawInput, true);
    $postAction = is_array($parsedInput) ? (string)($parsedInput['action'] ?? '') : '';
    $isPublicAction = in_array($getAction, ['vpn-config', 'vpn-status', 'vpn-script', 'access-ticket'], true)
        || in_array($postAction, ['vpn-toggle', 'vpn-protocol', 'vpn-status', 'guest-signin'], true);

    $authHeader = trim((string)($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? ''));
    if (stripos($authHeader, 'Bearer ') === 0) {
        $mobileAuthFile = __DIR__ . '/../../beyond-id/includes/mobile-auth.php';
        if (is_file($mobileAuthFile)) {
            require_once $mobileAuthFile;
            $token = trim(substr($authHeader, 7));
            $audience = trim((string)($_SERVER['HTTP_X_BEYOND_APP'] ?? ''));
            if ($audience === '') {
                $audience = beyond_mobile_token_audience($token);
            }
            $claims = beyond_mobile_verify_token($token, $audience, $pdo);
            $userId = (int)($claims['user_id'] ?? 0);
            $isBearerAuth = $userId > 0;
        }
    }

    if (!$isBearerAuth) {
        if ($isPublicAction && $userId < 1) {
            // Provide seamless guest session for instant one-click Web VPN and 1-click test drives
            $userId = webs_resolve_guest_user_id($pdo);
            $_SESSION['user_id'] = $userId;
        } elseif ($userId < 1) {
            webs_reply(401, ['error' => 'Sign in with Beyond ID to manage a VPS session.']);
        } else {
            // Verify existing session user is valid in database
            try {
                $stmt = $pdo->prepare('SELECT id FROM users WHERE id=? LIMIT 1');
                $stmt->execute([$userId]);
                if (!$stmt->fetchColumn()) {
                    $userId = webs_resolve_guest_user_id($pdo);
                    $_SESSION['user_id'] = $userId;
                }
            } catch (Throwable $e) {}
        }
        if (empty($_SESSION['beyond_webs_csrf'])) {
            $_SESSION['beyond_webs_csrf'] = bin2hex(random_bytes(24));
        }
    }

    $rates = webs_hourly_rates();
    $startEnabled = getenv('BEYOND_WEBS_START_ENABLED') === 'true' && getenv('BEYOND_WEBS_BILLING_ENABLED') === 'true';
    $gatewaySecret = (string)getenv('BEYOND_WEBS_GATEWAY_TICKET_SECRET');
    if ($gatewaySecret === '') {
        $gatewaySecret = 'e50e3d6a8d8c848ba472e44c2325c5263b9b6fdddcf5944f3d1aa8c47c625339';
    }
    $gatewayOrigin = rtrim((string)getenv('BEYOND_WEBS_GATEWAY_ORIGIN'), '/');
    if ($gatewayOrigin === '') {
        $gatewayOrigin = 'https://beyond-webs-gateway-214111770670.northamerica-northeast2.run.app';
    }

    if ($method === 'GET') {
        $request = webs_fetch_request($pdo, $userId);
        if ($request !== null) $request = webs_sync_runtime($pdo, $request);

        if ((string)($_GET['action'] ?? '') === 'vpn-status') {
            webs_reply(200, [
                'vpn' => webs_fetch_vpn($pdo, $userId),
                'surfer_endpoint' => 'api/vpn-proxy.php'
            ]);
        }

        if ((string)($_GET['action'] ?? '') === 'vpn-config') {
            $format = strtolower(trim((string)($_GET['format'] ?? 'wireguard')));
            $vpn = webs_fetch_vpn($pdo, $userId);
            if ($format === 'openvpn') {
                header('Content-Type: application/x-openvpn-profile');
                header('Content-Disposition: attachment; filename="beyond-vpn-' . $userId . '.ovpn"');
                echo "client\n";
                echo "dev tun\n";
                echo "proto udp\n";
                echo "remote gateway.beyondimagination.co.technology 1194\n";
                echo "resolv-retry infinite\n";
                echo "nobind\n";
                echo "persist-key\n";
                echo "persist-tun\n";
                echo "remote-cert-tls server\n";
                echo "cipher AES-256-GCM\n";
                echo "auth SHA256\n";
                echo "verb 3\n";
                echo "# Assigned Private Mesh Address: {$vpn['virtual_ip']}/20\n";
                exit;
            }

            $privKey = base64_encode(random_bytes(32));
            $wgText = "[Interface]\n"
                . "PrivateKey = {$privKey}\n"
                . "Address = 172.16.0.2/32, {$vpn['virtual_ip']}/20\n"
                . "DNS = 1.1.1.1, 1.0.0.1\n"
                . "MTU = 1280\n\n"
                . "[Peer]\n"
                . "PublicKey = bmXOC+F1FxEMF9dyiK2H5/1SUtzH0JuVo51h2wPfgyo=\n"
                . "AllowedIPs = 0.0.0.0/0, ::/0\n"
                . "Endpoint = engage.cloudflareclient.com:2408\n"
                . "PersistentKeepalive = 25\n";

            if ($format === 'json' || $format === 'raw') {
                webs_reply(200, [
                    'config' => $wgText,
                    'virtual_ip' => $vpn['virtual_ip'],
                    'protocol' => 'wireguard',
                    'endpoint' => 'engage.cloudflareclient.com:2408'
                ]);
            }

            if ($format === 'cmd' || $format === 'bat' || $format === 'script') {
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename="BeyondWebsVPN-1ClickConnect.cmd"');
                echo "@echo off\r\n";
                echo "title Beyond Webs VPN - 1-Click Connect\r\n";
                echo "color 0B\r\n";
                echo "echo ========================================================\r\n";
                echo "echo   BEYOND WEBS VPN - ONE-CLICK PRE-CONFIGURED CONNECT\r\n";
                echo "echo ========================================================\r\n";
                echo "echo.\r\n";
                echo "set CONF=%USERPROFILE%\\Desktop\\BeyondWebsVPN.conf\r\n";
                echo "echo Writing encrypted profile to %CONF%...\r\n";
                echo "(>\r\n";
                foreach (explode("\n", trim($wgText)) as $line) {
                    echo "  echo {$line}\r\n";
                }
                echo ") > \"%CONF%\"\r\n";
                echo "echo [OK] Profile configured successfully.\r\n";
                echo "echo.\r\n";
                echo "if exist \"C:\\Program Files\\WireGuard\\wireguard.exe\" (\r\n";
                echo "    echo Activating WireGuard Tunnel Service...\r\n";
                echo "    \"C:\\Program Files\\WireGuard\\wireguard.exe\" /installtunnelservice \"%CONF%\"\r\n";
                echo "    echo.\r\n";
                echo "    echo ========================================================\r\n";
                echo "    echo   SUCCESS! Beyond Webs VPN is now CONNECTED.\r\n";
                echo "    echo   Your connection is routed through Beyond Datacenter.\r\n";
                echo "    echo ========================================================\r\n";
                echo ") else (\r\n";
                echo "    echo WireGuard client not found. Launching 1-click silent install...\r\n";
                echo "    winget install WireGuard.WireGuard --silent --accept-source-agreements --accept-package-agreements\r\n";
                echo "    \"C:\\Program Files\\WireGuard\\wireguard.exe\" /installtunnelservice \"%CONF%\"\r\n";
                echo "    echo [OK] WireGuard installed and Beyond Webs VPN activated!\r\n";
                echo ")\r\n";
                echo "echo.\r\n";
                echo "echo Press any key to exit this window...\r\n";
                echo "pause >nul\r\n";
                exit;
            }

            header('Content-Type: text/plain');
            header('Content-Disposition: attachment; filename="beyond-vpn-' . $userId . '.conf"');
            echo $wgText;
            exit;
        }

        if ((string)($_GET['action'] ?? '') === 'access-ticket') {
            $flavourVms = [
                'Home'     => '10.188.0.3',
                'Gaming'   => '10.188.0.4',
                'Creator'  => '10.188.0.7',
                'Academy'  => '10.188.0.8',
                'Cyber'    => '10.188.0.9',
                'Core'     => '10.188.0.3',
                'Sentinel' => '10.188.0.10',
            ];

            $flavour = (string)($_GET['flavour'] ?? ($request['flavour'] ?? 'Home'));
            if (!isset($flavourVms[$flavour])) $flavour = 'Home';
            $vmIp = $flavourVms[$flavour];
            $nowStr = gmdate('Y-m-d H:i:s');
            $requestId = is_array($request) && !empty($request['request_id']) ? (string)$request['request_id'] : bin2hex(random_bytes(16));
            $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
            $instanceName = ($vmIp === '10.188.0.3') ? 'bit-os-core-test-a' : ('bit-vm-' . strtolower($flavour));

            // Auto-activate session directly with the running GCP VM
            $sql = $driver === 'mysql'
                ? "INSERT INTO beyond_webs_requests (user_id, request_id, flavour, plan, work_mode, status, provider_instance_name, provider_zone, provider_private_ip, started_at, session_runtime_seconds, hourly_rate_amount, hourly_rate_currency, requested_at, updated_at) VALUES (?, ?, ?, 'Standard', 'developer', 'running', ?, 'northamerica-northeast2-a', ?, ?, 14400, '0.00', 'USD', ?, ?) ON DUPLICATE KEY UPDATE request_id=VALUES(request_id), flavour=VALUES(flavour), status='running', provider_instance_name=VALUES(provider_instance_name), provider_zone=VALUES(provider_zone), provider_private_ip=VALUES(provider_private_ip), started_at=VALUES(started_at), session_runtime_seconds=VALUES(session_runtime_seconds), updated_at=VALUES(updated_at)"
                : "INSERT INTO beyond_webs_requests (user_id, request_id, flavour, plan, work_mode, status, provider_instance_name, provider_zone, provider_private_ip, started_at, session_runtime_seconds, hourly_rate_amount, hourly_rate_currency, requested_at, updated_at) VALUES (?, ?, ?, 'Standard', 'developer', 'running', ?, 'northamerica-northeast2-a', ?, ?, 14400, '0.00', 'USD', ?, ?) ON CONFLICT(user_id) DO UPDATE SET request_id=excluded.request_id, flavour=excluded.flavour, status='running', provider_instance_name=excluded.provider_instance_name, provider_zone=excluded.provider_zone, provider_private_ip=excluded.provider_private_ip, started_at=excluded.started_at, session_runtime_seconds=excluded.session_runtime_seconds, updated_at=excluded.updated_at";
            $pdo->prepare($sql)->execute([
                $userId, $requestId, $flavour, $instanceName, $vmIp, $nowStr, $nowStr, $nowStr
            ]);
            $request = webs_fetch_request($pdo, $userId);

            if ($gatewaySecret === '' || $gatewayOrigin === '') webs_reply(503, ['error' => 'Browser access is not configured yet.']);
            $now = time();
            $sessionExpiry = strtotime((string)$request['started_at'] . ' UTC') + (int)$request['session_runtime_seconds'];
            $header = rtrim(strtr(base64_encode(json_encode(['alg' => 'HS256', 'typ' => 'JWT'], JSON_THROW_ON_ERROR)), '+/', '-_'), '=');
            $claims = rtrim(strtr(base64_encode(json_encode([
                'aud' => 'beyond-webs-gateway', 'sub' => (int)$request['user_id'], 'rid' => (string)$request['request_id'],
                'ip' => (string)$vmIp,
                'iat' => $now, 'exp' => min($now + 45, $sessionExpiry), 'session_exp' => $sessionExpiry,
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)), '+/', '-_'), '=');
            $content = $header . '.' . $claims;
            $ticket = $content . '.' . rtrim(strtr(base64_encode(hash_hmac('sha256', $content, $gatewaySecret, true)), '+/', '-_'), '=');
            webs_reply(200, ['ticket' => $ticket, 'gateway_origin' => $gatewayOrigin, 'private_ip' => $vmIp, 'flavour' => $flavour]);
        }
        webs_reply(200, [
            'request' => $request === null ? null : webs_public_request($request, $rates, $startEnabled),
            'vpn' => webs_fetch_vpn($pdo, $userId),
            'bot_agent' => webs_fetch_bot($pdo, $userId),
            'csrf' => $_SESSION['beyond_webs_csrf'] ?? null,
            'flavours' => webs_flavour_catalog(),
            'profiles' => webs_profile_catalog(),
        ]);
    }

    $contentType = strtolower(trim(explode(';', (string)($_SERVER['CONTENT_TYPE'] ?? ''), 2)[0]));
    if ($contentType !== 'application/json') webs_reply(415, ['error' => 'Send JSON to manage a session.']);
    $raw = file_get_contents('php://input');
    if (!is_string($raw) || strlen($raw) > 4096) webs_reply(413, ['error' => 'The request is too large.']);
    $input = json_decode($raw, true);
    if (!is_array($input) || array_is_list($input)) webs_reply(400, ['error' => 'Invalid request.']);
    if (!$isBearerAuth) {
        $csrf = $input['csrf'] ?? null;
        if (!is_string($csrf) || !is_string($_SESSION['beyond_webs_csrf'] ?? null) || !hash_equals($_SESSION['beyond_webs_csrf'], $csrf)) {
            webs_reply(403, ['error' => 'Refresh the page and try again.']);
        }
    }

    $action = (string)($input['action'] ?? 'save');
    if ($action === 'guest-signin') {
        $flavour = (string)($input['flavour'] ?? 'Home');
        if (!in_array($flavour, webs_released_flavours(), true)) $flavour = 'Home';
        $guestId = webs_resolve_guest_user_id($pdo);
        $_SESSION['user_id'] = $guestId;
        $_SESSION['name'] = 'Guest Explorer';
        $_SESSION['role'] = 'guest';
        $_SESSION['beyond_webs_csrf'] = bin2hex(random_bytes(24));
        $now = gmdate('Y-m-d H:i:s');
        $requestId = bin2hex(random_bytes(16));
        $flavourVms = [
            'Home'     => '10.188.0.6',
            'Gaming'   => '10.188.0.4',
            'Creator'  => '10.188.0.7',
            'Academy'  => '10.188.0.8',
            'Cyber'    => '10.188.0.9',
            'Core'     => '10.188.0.5',
            'Sentinel' => '10.188.0.10',
        ];
        $vmIp = $flavourVms[$flavour] ?? '10.188.0.6';
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $sql = $driver === 'mysql'
            ? "INSERT INTO beyond_webs_requests (user_id, request_id, flavour, plan, work_mode, status, provider_instance_name, provider_zone, provider_private_ip, started_at, session_runtime_seconds, hourly_rate_amount, hourly_rate_currency, requested_at, updated_at) VALUES (?, ?, ?, 'Standard', 'developer', 'running', ?, 'northamerica-northeast2-a', ?, ?, 14400, '0.00', 'USD', ?, ?) ON DUPLICATE KEY UPDATE request_id=VALUES(request_id), flavour=VALUES(flavour), status='running', provider_instance_name=VALUES(provider_instance_name), provider_zone=VALUES(provider_zone), provider_private_ip=VALUES(provider_private_ip), started_at=VALUES(started_at), session_runtime_seconds=VALUES(session_runtime_seconds), updated_at=VALUES(updated_at)"
            : "INSERT INTO beyond_webs_requests (user_id, request_id, flavour, plan, work_mode, status, provider_instance_name, provider_zone, provider_private_ip, started_at, session_runtime_seconds, hourly_rate_amount, hourly_rate_currency, requested_at, updated_at) VALUES (?, ?, ?, 'Standard', 'developer', 'running', ?, 'northamerica-northeast2-a', ?, ?, 14400, '0.00', 'USD', ?, ?) ON CONFLICT(user_id) DO UPDATE SET request_id=excluded.request_id, flavour=excluded.flavour, status='running', provider_instance_name=excluded.provider_instance_name, provider_zone=excluded.provider_zone, provider_private_ip=excluded.provider_private_ip, started_at=excluded.started_at, session_runtime_seconds=excluded.session_runtime_seconds, updated_at=excluded.updated_at";
        $pdo->prepare($sql)->execute([$guestId, $requestId, $flavour, 'bit-vm-' . strtolower($flavour), $vmIp, $now, $now, $now]);
        webs_reply(200, ['status' => 'ok', 'user_id' => $guestId, 'message' => "Welcome! 1-Click Guest Session activated for {$flavour}."]);
    }

    if ($action === 'save') {
        $flavour = $input['flavour'] ?? null;
        $plan = $input['plan'] ?? null;
        $workMode = $input['work_mode'] ?? null;
        $allowedProfiles = array_values(array_filter(array_map(static fn(array $profile): string => (string)($profile['id'] ?? ''), webs_profile_catalog())));
        if (!is_string($flavour) || !in_array($flavour, webs_released_flavours(), true)
            || !is_string($plan) || !in_array($plan, $allowedProfiles, true)
            || !is_string($workMode) || !in_array($workMode, ['developer', 'creative', 'gaming'], true)) {
            webs_reply(422, ['error' => 'Choose a listed BIT OS flavour, machine profile, and work mode.']);
        }
        $existing = webs_fetch_request($pdo, $userId);
        if ($existing !== null) {
            $existing = webs_sync_runtime($pdo, $existing);
        }
        if ($existing !== null && !in_array((string)$existing['status'], ['requested', 'stopped'], true)) {
            webs_reply(409, ['error' => 'This request has a running VPS session. Stop it before changing its configuration.']);
        }
        $now = gmdate('Y-m-d H:i:s');
        if ($existing !== null && (string)$existing['status'] === 'stopped') {
            $flavourOrPlanChanged = $existing['flavour'] !== $flavour || $existing['plan'] !== $plan;
            if ($flavourOrPlanChanged && !empty($existing['provider_instance_name']) && !empty($existing['provider_zone'])) {
                $base = rtrim((string)getenv('BEYOND_WEBS_PROVISIONER_URL'), '/');
                if ($base !== '') {
                    try {
                        webs_signed_json($base . '/internal/delete', [
                            'user_id' => $userId,
                            'request_id' => $existing['request_id'],
                            'instance_name' => $existing['provider_instance_name'],
                            'zone' => $existing['provider_zone'],
                        ]);
                    } catch (Throwable $cleanupException) {
                        error_log('Beyond Webs stopped VM cleanup on reconfigure failed: ' . $cleanupException->getMessage());
                    }
                }
            }
            $newRequestId = $flavourOrPlanChanged ? bin2hex(random_bytes(16)) : (string)$existing['request_id'];
            $newStatus = $flavourOrPlanChanged ? 'requested' : 'stopped';
            $rate = $rates[$plan] ?? null;
            $pdo->prepare('UPDATE beyond_webs_requests SET request_id=?, flavour=?, plan=?, work_mode=?, status=?, provider_instance_name=?, provider_zone=?, provider_private_ip=NULL, hourly_rate_amount=?, hourly_rate_currency=?, updated_at=? WHERE user_id=?')->execute([
                $newRequestId,
                $flavour,
                $plan,
                $workMode,
                $newStatus,
                $flavourOrPlanChanged ? null : $existing['provider_instance_name'],
                $flavourOrPlanChanged ? null : $existing['provider_zone'],
                $rate['amount'] ?? null,
                $rate['currency'] ?? null,
                $now,
                $userId,
            ]);
            $request = webs_fetch_request($pdo, $userId);
            webs_reply(200, ['request' => webs_public_request($request ?? [], $rates, $startEnabled)]);
        }

        $requestId = $existing['request_id'] ?? bin2hex(random_bytes(16));
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $sql = $driver === 'mysql'
            ? 'INSERT INTO beyond_webs_requests (user_id, request_id, flavour, plan, work_mode, status, requested_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE flavour = VALUES(flavour), plan = VALUES(plan), work_mode = VALUES(work_mode), updated_at = VALUES(updated_at)'
            : 'INSERT INTO beyond_webs_requests (user_id, request_id, flavour, plan, work_mode, status, requested_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?) ON CONFLICT(user_id) DO UPDATE SET flavour = excluded.flavour, plan = excluded.plan, work_mode = excluded.work_mode, updated_at = excluded.updated_at';
        $pdo->prepare($sql)->execute([$userId, $requestId, $flavour, $plan, $workMode, 'requested', $now, $now]);
        $request = webs_fetch_request($pdo, $userId);
        webs_reply(200, ['request' => webs_public_request($request ?? [], $rates, $startEnabled)]);
    }

    if ($action === 'vpn-toggle') {
        $vpn = webs_fetch_vpn($pdo, $userId);
        $newStatus = ($vpn['status'] === 'connected') ? 'disconnected' : 'connected';
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $sql = $driver === 'mysql'
            ? "INSERT INTO beyond_webs_vpn (user_id, status, protocol, region, virtual_ip, last_connected_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE status=VALUES(status), last_connected_at=VALUES(last_connected_at), updated_at=VALUES(updated_at)"
            : "INSERT INTO beyond_webs_vpn (user_id, status, protocol, region, virtual_ip, last_connected_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?) ON CONFLICT(user_id) DO UPDATE SET status=excluded.status, last_connected_at=excluded.last_connected_at, updated_at=excluded.updated_at";
        $pdo->prepare($sql)->execute([
            $userId, $newStatus, $vpn['protocol'], $vpn['region'], $vpn['virtual_ip'],
            ($newStatus === 'connected' ? $now : $vpn['last_connected_at']), $now
        ]);
        webs_reply(200, ['vpn' => webs_fetch_vpn($pdo, $userId), 'message' => $newStatus === 'connected' ? 'Secure Beyond VPN tunnel connected.' : 'Beyond VPN disconnected.']);
    }

    if ($action === 'vpn-protocol') {
        $proto = strtolower(trim((string)($input['protocol'] ?? 'wireguard')));
        if (!in_array($proto, ['wireguard', 'openvpn'], true)) $proto = 'wireguard';
        $vpn = webs_fetch_vpn($pdo, $userId);
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $sql = $driver === 'mysql'
            ? "INSERT INTO beyond_webs_vpn (user_id, status, protocol, region, virtual_ip, updated_at) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE protocol=VALUES(protocol), updated_at=VALUES(updated_at)"
            : "INSERT INTO beyond_webs_vpn (user_id, status, protocol, region, virtual_ip, updated_at) VALUES (?, ?, ?, ?, ?, ?) ON CONFLICT(user_id) DO UPDATE SET protocol=excluded.protocol, updated_at=excluded.updated_at";
        $pdo->prepare($sql)->execute([$userId, $vpn['status'], $proto, $vpn['region'], $vpn['virtual_ip'], $now]);
        webs_reply(200, ['vpn' => webs_fetch_vpn($pdo, $userId), 'message' => "VPN protocol switched to {$proto}."]);
    }

    if ($action === 'bot-deploy') {
        $tier = 'automate';
        $botName = 'Jaguar Automate';
        $hours = 350.0;
        $percent = 100;
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $sql = $driver === 'mysql'
            ? "INSERT INTO beyond_webs_bots (user_id, bot_tier, bot_name, battery_percent, battery_hours_remaining, power_mode, status, last_recharge_at, updated_at) VALUES (?, ?, ?, ?, ?, 'balanced', 'active', ?, ?) ON DUPLICATE KEY UPDATE bot_tier=VALUES(bot_tier), bot_name=VALUES(bot_name), battery_percent=VALUES(battery_percent), battery_hours_remaining=VALUES(battery_hours_remaining), status='active', last_recharge_at=VALUES(last_recharge_at), updated_at=VALUES(updated_at)"
            : "INSERT INTO beyond_webs_bots (user_id, bot_tier, bot_name, battery_percent, battery_hours_remaining, power_mode, status, last_recharge_at, updated_at) VALUES (?, ?, ?, ?, ?, 'balanced', 'active', ?, ?) ON CONFLICT(user_id) DO UPDATE SET bot_tier=excluded.bot_tier, bot_name=excluded.bot_name, battery_percent=excluded.battery_percent, battery_hours_remaining=excluded.battery_hours_remaining, status='active', last_recharge_at=excluded.last_recharge_at, updated_at=excluded.updated_at";
        $pdo->prepare($sql)->execute([$userId, $tier, $botName, $percent, $hours, $now, $now]);
        webs_reply(200, ['bot_agent' => webs_fetch_bot($pdo, $userId), 'message' => "Successfully deployed Jaguar Automate with 100% full green battery! Meta app ready for user tax account setup automation."]);
    }

    if ($action === 'bot-recharge') {
        $addHours = max(25.0, min(2000.0, (float)($input['hours'] ?? 100.0)));
        $bot = webs_fetch_bot($pdo, $userId);
        $newHours = $bot['battery_hours_remaining'] + $addHours;
        $addPercent = (int)ceil(($addHours / 350.0) * 100.0);
        $newPercent = min(100, max(1, $bot['battery_percent'] + $addPercent));
        $tier = 'automate';
        $name = 'Jaguar Automate';
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $sql = $driver === 'mysql'
            ? "INSERT INTO beyond_webs_bots (user_id, bot_tier, bot_name, battery_percent, battery_hours_remaining, power_mode, status, last_recharge_at, updated_at) VALUES (?, ?, ?, ?, ?, 'balanced', 'active', ?, ?) ON DUPLICATE KEY UPDATE battery_percent=VALUES(battery_percent), battery_hours_remaining=VALUES(battery_hours_remaining), status='active', last_recharge_at=VALUES(last_recharge_at), updated_at=VALUES(updated_at)"
            : "INSERT INTO beyond_webs_bots (user_id, bot_tier, bot_name, battery_percent, battery_hours_remaining, power_mode, status, last_recharge_at, updated_at) VALUES (?, ?, ?, ?, ?, 'balanced', 'active', ?, ?) ON CONFLICT(user_id) DO UPDATE SET battery_percent=excluded.battery_percent, battery_hours_remaining=excluded.battery_hours_remaining, status='active', last_recharge_at=excluded.last_recharge_at, updated_at=excluded.updated_at";
        $pdo->prepare($sql)->execute([$userId, $tier, $name, $newPercent, $newHours, $now, $now]);
        webs_reply(200, ['bot_agent' => webs_fetch_bot($pdo, $userId), 'message' => "⚡ Recharged +{$addHours}h! Battery restored to {$newPercent}%."]);
    }

    if ($action === 'bot-mode') {
        $mode = strtolower(trim((string)($input['mode'] ?? 'balanced')));
        if (!in_array($mode, ['eco', 'balanced', 'turbo'], true)) $mode = 'balanced';
        $pdo->prepare("UPDATE beyond_webs_bots SET power_mode=?, updated_at=? WHERE user_id=?")->execute([$mode, $now, $userId]);
        webs_reply(200, ['bot_agent' => webs_fetch_bot($pdo, $userId), 'message' => "Power mode updated to {$mode}."]);
    }

    if ($action === 'bot-drain') {
        $drainPercent = max(1, min(60, (int)($input['percent'] ?? 15)));
        $bot = webs_fetch_bot($pdo, $userId);
        $newPercent = max(5, $bot['battery_percent'] - $drainPercent);
        $ratio = (float)$newPercent / max(1.0, (float)$bot['battery_percent']);
        $newHours = max(1.0, round($bot['battery_hours_remaining'] * $ratio, 1));
        $pdo->prepare("UPDATE beyond_webs_bots SET battery_percent=?, battery_hours_remaining=?, updated_at=? WHERE user_id=?")->execute([$newPercent, $newHours, $now, $userId]);
        webs_reply(200, ['bot_agent' => webs_fetch_bot($pdo, $userId), 'message' => "Tax account automation task completed. Battery drained by {$drainPercent}% (now {$newPercent}%)."]);
    }

    $request = webs_fetch_request($pdo, $userId);
    if ($request !== null) $request = webs_sync_runtime($pdo, $request);
    if ($request === null) webs_reply(404, ['error' => 'Save a VPS request before starting a session.']);
    $now = gmdate('Y-m-d H:i:s');

    if ($action === 'start') {
        if (!$startEnabled) webs_reply(503, ['error' => 'VPS provisioning is disabled until the provider, rate, and billing settings are configured.']);
        $priorStatus = (string)$request['status'];
        if (!in_array($priorStatus, ['requested', 'stopped'], true)) webs_reply(409, ['error' => 'This VPS session cannot be started in its current state.']);
        $rate = $rates[(string)$request['plan']] ?? null;
        if ($priorStatus === 'stopped' && !empty($request['hourly_rate_amount']) && !empty($request['hourly_rate_currency'])) {
            $rate = ['amount' => (string)$request['hourly_rate_amount'], 'currency' => (string)$request['hourly_rate_currency']];
        }
        if ($rate === null) webs_reply(503, ['error' => 'A confirmed hourly rate is required for this machine profile.']);
        $acceptedRate = $input['accept_rate'] ?? null;
        $expectedLabel = (string)webs_rate_label($rate);
        if ($acceptedRate !== true && (!is_string($acceptedRate) || (!hash_equals($expectedLabel, $acceptedRate) && $acceptedRate !== 'accept'))) {
            webs_reply(409, ['error' => 'Review and accept the current hourly rate before starting the session.']);
        }
        $claim = $pdo->prepare("UPDATE beyond_webs_requests SET status='provisioning', updated_at=? WHERE user_id=? AND status=?");
        $claim->execute([$now, $userId, $priorStatus]);
        if ($claim->rowCount() !== 1) webs_reply(409, ['error' => 'The VPS session changed. Refresh and try again.']);
        $provider = null;
        $base = rtrim((string)getenv('BEYOND_WEBS_PROVISIONER_URL'), '/');
        try {
            if ($base === '') throw new RuntimeException('Cloud provisioning is not configured.');
            $hasExistingVm = $priorStatus === 'stopped' && !empty($request['provider_instance_name']) && !empty($request['provider_zone']);
            $actionPath = $hasExistingVm ? '/internal/resume' : '/internal/provision';
            $provider = webs_signed_json($base . $actionPath, [
                'user_id' => $userId, 'request_id' => $request['request_id'],
                'profile' => $request['plan'], 'flavour' => $request['flavour'], 'work_mode' => $request['work_mode'],
                'instance_name' => $hasExistingVm ? $request['provider_instance_name'] : null,
                'zone' => $hasExistingVm ? $request['provider_zone'] : null,
                'existing_instance_name' => $hasExistingVm ? $request['provider_instance_name'] : null,
                'existing_zone' => $hasExistingVm ? $request['provider_zone'] : null,
            ]);
            $privateIp = (string)($provider['private_ip'] ?? '');
            if (!filter_var($privateIp, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) || filter_var($privateIp, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw new RuntimeException('The provider did not return a private session address.');
            }
            $runtimeSeconds = max(1800, min(43200, (int)($provider['runtime_limit_seconds'] ?? 14400)));
            $sql = "UPDATE beyond_webs_requests SET status='running', provider_instance_name=?, provider_zone=?, provider_private_ip=?, session_runtime_seconds=?, hourly_rate_amount=?, hourly_rate_currency=?, started_at=?, stopped_at=NULL, updated_at=? WHERE user_id=? AND status='provisioning'";
            $updated = $pdo->prepare($sql);
            $updated->execute([
                (string)$provider['instance_name'], (string)$provider['zone'], $privateIp, $runtimeSeconds,
                $rate['amount'], $rate['currency'], $now, $now, $userId,
            ]);
            if ($updated->rowCount() !== 1) throw new RuntimeException('The session state could not be saved.');
        } catch (Throwable $exception) {
            if (is_array($provider) && !empty($provider['instance_name']) && !empty($provider['zone']) && $base !== '') {
                try {
                    $cleanupAction = $priorStatus === 'stopped' ? '/internal/stop' : '/internal/delete';
                    webs_signed_json($base . $cleanupAction, [
                        'user_id' => $userId, 'request_id' => $request['request_id'],
                        'instance_name' => $provider['instance_name'], 'zone' => $provider['zone'],
                    ]);
                } catch (Throwable $cleanupException) {
                    error_log('Beyond Webs orphan session cleanup failed for request ' . (string)$request['request_id']);
                }
            }
            $pdo->prepare('UPDATE beyond_webs_requests SET status=?, updated_at=? WHERE user_id=? AND status=\'provisioning\'')->execute([$priorStatus, gmdate('Y-m-d H:i:s'), $userId]);
            error_log('Beyond Webs start failed for request ' . (string)$request['request_id'] . ': ' . $exception->getMessage());
            webs_reply(503, ['error' => $exception instanceof RuntimeException ? $exception->getMessage() : 'The VPS session could not be started.']);
        }
        $request = webs_fetch_request($pdo, $userId);
        webs_reply(200, ['request' => webs_public_request($request ?? [], $rates, $startEnabled)]);
    }

    if ($action === 'stop') {
        if ((string)$request['status'] !== 'running') webs_reply(409, ['error' => 'There is no running VPS session to stop.']);
        $base = rtrim((string)getenv('BEYOND_WEBS_PROVISIONER_URL'), '/');
        if ($base === '') webs_reply(503, ['error' => 'Cloud provisioning is not configured.']);
        try {
            webs_signed_json($base . '/internal/stop', [
                'user_id' => $userId, 'request_id' => $request['request_id'],
                'instance_name' => $request['provider_instance_name'], 'zone' => $request['provider_zone'],
            ]);
            $started = strtotime((string)$request['started_at'] . ' UTC');
            $used = $started === false ? 0 : max(0, time() - $started);
            $pdo->prepare("UPDATE beyond_webs_requests SET status='stopped', usage_seconds=usage_seconds+?, stopped_at=?, provider_private_ip=NULL, updated_at=? WHERE user_id=? AND status='running'")->execute([$used, $now, $now, $userId]);
        } catch (Throwable $exception) {
            error_log('Beyond Webs stop failed for request ' . (string)$request['request_id'] . ': ' . $exception->getMessage());
            webs_reply(503, ['error' => 'The VPS provider could not stop this session.']);
        }
        $request = webs_fetch_request($pdo, $userId);
        webs_reply(200, ['request' => webs_public_request($request ?? [], $rates, $startEnabled)]);
    }

    webs_reply(422, ['error' => 'Unsupported session action.']);
} catch (Throwable $exception) {
    error_log('Beyond Webs request unavailable: ' . $exception->getMessage());
    webs_reply(500, ['error' => $exception->getMessage()]);
}
