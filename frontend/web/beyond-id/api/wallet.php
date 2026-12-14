<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/mobile-auth.php';
require_once __DIR__ . '/../includes/db.php';

$platformInclude = dirname(__DIR__, 4) . '/lib/core/includes/platform.php';
if (!is_file($platformInclude)) $platformInclude = dirname(__DIR__, 2) . '/includes/platform.php';
if (is_file($platformInclude)) require_once $platformInclude;

$cryptoInclude = __DIR__ . '/../includes/crypto-watch.php';
if (is_file($cryptoInclude)) require_once $cryptoInclude;

$cashInclude = __DIR__ . '/../includes/beyond-cash.php';
if (is_file($cashInclude)) require_once $cashInclude;

$marqetaInclude = __DIR__ . '/../includes/marqeta.php';
if (is_file($marqetaInclude)) require_once $marqetaInclude;

$bankSyncInclude = __DIR__ . '/../includes/bank-sync.php';
if (is_file($bankSyncInclude)) require_once $bankSyncInclude;

$requestOrigin = trim((string)($_SERVER['HTTP_ORIGIN'] ?? ''));
if ($requestOrigin !== '') {
    $originParts = parse_url($requestOrigin);
    $originScheme = strtolower((string)($originParts['scheme'] ?? ''));
    $originHost = strtolower((string)($originParts['host'] ?? ''));
    if ($originScheme === 'https' && ($originHost === 'beyondimagination.co.technology' || str_ends_with($originHost, '.beyondimagination.co.technology'))) {
        header('Access-Control-Allow-Origin: ' . $requestOrigin);
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Authorization, Content-Type, X-Beyond-App');
        header('Vary: Origin');
    }
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
if ($method === 'OPTIONS') {
    http_response_code(204);
    exit;
}
if (!in_array($method, ['GET', 'POST'], true)) {
    http_response_code(405);
    header('Allow: GET, POST');
    echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);
    exit;
}

$claims = null;
$userId = (int)($_SESSION['user_id'] ?? 0);

if (beyond_mobile_authorization_header() !== '') {
    try {
        $token = beyond_mobile_bearer_token();
        $audience = beyond_mobile_token_audience($token);
        $claimedAudience = trim((string)($_SERVER['HTTP_X_BEYOND_APP'] ?? ''));
        if ($claimedAudience !== '' && !hash_equals($audience, $claimedAudience)) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'authenticated' => false, 'error' => 'Mobile token is not valid for this app.']);
            exit;
        }
        $claims = beyond_mobile_verify_token($token, $audience, $pdo);
        beyond_mobile_require_scope($claims, 'wallet:read');
        $userId = (int)$claims['user_id'];
    } catch (Throwable $exception) {
        error_log('Beyond Wallet API token validation failed: ' . $exception->getMessage());
        http_response_code(401);
        header('WWW-Authenticate: Bearer realm="Beyond ID", error="invalid_token"');
        echo json_encode(['ok' => false, 'authenticated' => false, 'error' => 'Bearer token is invalid, expired, or revoked.']);
        exit;
    }
} elseif ($userId > 0 && !beyond_refresh_browser_identity($pdo)) {
    $userId = 0;
}

$defaultMarketAssets = [
    [
        'symbol' => 'BTC',
        'name' => 'Bitcoin',
        'kind' => 'Crypto',
        'price' => 68420.18,
        'change_percent' => 1.82,
        'is_watchlisted' => true,
        'note' => 'Large-cap crypto',
    ],
    [
        'symbol' => 'ETH',
        'name' => 'Ethereum',
        'kind' => 'Crypto',
        'price' => 3585.40,
        'change_percent' => -0.44,
        'is_watchlisted' => true,
        'note' => 'Smart contract network',
    ],
    [
        'symbol' => 'SOL',
        'name' => 'Solana',
        'kind' => 'Crypto',
        'price' => 172.91,
        'change_percent' => 2.16,
        'is_watchlisted' => false,
        'note' => 'High-throughput chain',
    ],
    [
        'symbol' => 'AAPL',
        'name' => 'Apple',
        'kind' => 'Stocks',
        'price' => 224.75,
        'change_percent' => 0.62,
        'is_watchlisted' => true,
        'note' => 'Consumer technology',
    ],
    [
        'symbol' => 'NVDA',
        'name' => 'NVIDIA',
        'kind' => 'Stocks',
        'price' => 119.34,
        'change_percent' => -1.14,
        'is_watchlisted' => true,
        'note' => 'AI infrastructure',
    ],
    [
        'symbol' => 'TSLA',
        'name' => 'Tesla',
        'kind' => 'Stocks',
        'price' => 238.09,
        'change_percent' => 1.03,
        'is_watchlisted' => false,
        'note' => 'EV and energy',
    ],
];

$defaultWeeklyMicroIdeas = [
    [
        'id' => 'weekly-btc-5',
        'asset_symbol' => 'BTC',
        'title' => '$5 Bitcoin starter',
        'weekly_amount' => 5,
        'risk_level' => 'High',
        'reason' => 'Tiny recurring exposure to the largest crypto asset without pretending volatility is small.',
    ],
    [
        'id' => 'weekly-aapl-10',
        'asset_symbol' => 'AAPL',
        'title' => '$10 fractional stock idea',
        'weekly_amount' => 10,
        'risk_level' => 'Medium',
        'reason' => 'A familiar large-cap stock can be easier for new investors to follow and learn from.',
    ],
    [
        'id' => 'weekly-eth-5',
        'asset_symbol' => 'ETH',
        'title' => '$5 smart-contract watch',
        'weekly_amount' => 5,
        'risk_level' => 'High',
        'reason' => 'A small amount keeps the learning cost low while tracking crypto network cycles.',
    ],
];

$usdCadRate = 1.37;

if ($method === 'GET') {
    if ($userId <= 0) {
        echo json_encode([
            'ok' => true,
            'authenticated' => false,
            'bits_per_usd' => 1000,
            'usd_cad_rate' => $usdCadRate,
            'market_assets' => $defaultMarketAssets,
            'weekly_micro_ideas' => $defaultWeeklyMicroIdeas,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    $wallet = [
        'balance' => 0.0,
        'currency' => 'BITS',
        'status' => 'active',
        'lifetime_earned' => 0.0,
        'lifetime_spent' => 0.0,
    ];
    $walletId = 0;
    try {
        $wStmt = $pdo->prepare('SELECT id, balance, currency, status FROM beyond_wallets WHERE user_id=? LIMIT 1');
        $wStmt->execute([$userId]);
        $walletRow = $wStmt->fetch(PDO::FETCH_ASSOC);
        if ($walletRow) {
            $walletId = (int)$walletRow['id'];
            $wallet['balance'] = (float)$walletRow['balance'];
            $wallet['currency'] = (string)($walletRow['currency'] ?: 'BITS');
            $wallet['status'] = (string)($walletRow['status'] ?: 'active');
        }
    } catch (Throwable $e) {
        error_log('Beyond Wallet API wallet load: ' . $e->getMessage());
    }

    $transactions = [];
    $lifetimeEarned = 0.0;
    $lifetimeSpent = 0.0;
    if ($walletId > 0) {
        try {
            $tStmt = $pdo->prepare('SELECT id, app_slug, description, amount, type, created_at FROM beyond_wallet_transactions WHERE wallet_id=? ORDER BY created_at DESC LIMIT 50');
            $tStmt->execute([$walletId]);
            $rawTx = $tStmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rawTx as $row) {
                $amount = (float)($row['amount'] ?? 0);
                if (($row['type'] ?? '') === 'credit') {
                    $lifetimeEarned += abs($amount);
                } else {
                    $lifetimeSpent += abs($amount);
                }
                $transactions[] = [
                    'id' => (string)$row['id'],
                    'app_name' => (string)($row['app_slug'] ?: 'Beyond ID'),
                    'description' => (string)($row['description'] ?: 'Ecosystem transaction'),
                    'amount_bits' => abs($amount),
                    'kind' => ($row['type'] ?? '') === 'credit' ? 'credit' : 'debit',
                    'created_at' => (string)$row['created_at'],
                ];
            }
        } catch (Throwable $e) {
            error_log('Beyond Wallet API transactions load: ' . $e->getMessage());
        }
    }
    $wallet['lifetime_earned'] = $lifetimeEarned;
    $wallet['lifetime_spent'] = $lifetimeSpent;

    $cashAccounts = [];
    if (function_exists('beyond_cash_accounts')) {
        try {
            $cashMap = beyond_cash_accounts($pdo, $userId);
            foreach ($cashMap as $account) {
                $cashAccounts[] = [
                    'currency' => (string)($account['currency'] ?? 'CAD'),
                    'available_balance' => (float)($account['available_balance'] ?? 0),
                    'pending_balance' => (float)($account['pending_balance'] ?? 0),
                    'status' => (string)($account['status'] ?? 'pending_provider'),
                    'provider' => $account['provider'] ?? null,
                ];
            }
        } catch (Throwable $e) {
            error_log('Beyond Wallet API cash accounts: ' . $e->getMessage());
        }
    }

    $cardProgram = [
        'environment' => 'off',
        'cardholder_status' => null,
        'last_four' => null,
        'issuer_note' => 'Peoples Trust planned, subject to approval',
    ];
    if (function_exists('beyond_card_program_state')) {
        try {
            $cardState = beyond_card_program_state($pdo, $userId);
            $mqConfig = $cardState['config'] ?? [];
            $customer = $cardState['customer'] ?? null;
            $cards = $cardState['cards'] ?? [];
            $primaryCard = $cards[0] ?? null;

            $cardProgram['environment'] = (string)($mqConfig['environment'] ?? 'off');
            $cardProgram['cardholder_status'] = $customer ? strtoupper((string)($customer['provider_status'] ?? 'ACTIVE')) : null;
            $cardProgram['last_four'] = $primaryCard ? (string)($primaryCard['last_four'] ?? null) : null;
            if ($cardProgram['environment'] === 'production') {
                $cardProgram['issuer_note'] = 'Peoples Trust · production issuer';
            }
        } catch (Throwable $e) {
            error_log('Beyond Wallet API card program: ' . $e->getMessage());
        }
    }

    $cryptoAccounts = [];
    try {
        $cStmt = $pdo->prepare('SELECT id, network, label, public_address, created_at FROM crypto_watch_accounts WHERE user_id=? ORDER BY created_at DESC');
        $cStmt->execute([$userId]);
        $cryptoRows = $cStmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($cryptoRows as $row) {
            $cryptoAccounts[] = [
                'id' => (string)$row['id'],
                'network' => (string)$row['network'],
                'label' => (string)$row['label'],
                'public_address' => (string)$row['public_address'],
                'display_balance' => 'Watch-only',
                'created_at' => (string)$row['created_at'],
            ];
        }
    } catch (Throwable $e) {
        error_log('Beyond Wallet API crypto watch: ' . $e->getMessage());
    }

    $bankAccounts = [];
    $groceryBudget = null;
    $bridgePlan = null;
    if (function_exists('beyond_bank_accounts_state')) {
        try {
            $bankAccounts = beyond_bank_accounts_state($pdo, $userId);
            if (function_exists('beyond_grocery_budget_state')) {
                $groceryBudget = beyond_grocery_budget_state($pdo, $userId, $bankAccounts, false);
            }
            if (function_exists('beyond_bridge_plan_state')) {
                $bridgePlan = beyond_bridge_plan_state($pdo, $userId);
            }
        } catch (Throwable $e) {
            error_log('Beyond Wallet API bank sync: ' . $e->getMessage());
        }
    }

    $userProfile = null;
    try {
        $uStmt = $pdo->prepare('SELECT u.id, u.name, u.first_name, u.last_name, u.email, p.display_name FROM users u LEFT JOIN profiles p ON p.user_id = u.id WHERE u.id = ? LIMIT 1');
        $uStmt->execute([$userId]);
        $uRow = $uStmt->fetch(PDO::FETCH_ASSOC);
        if ($uRow) {
            $includeEmail = $claims === null || in_array('email:read', $claims['scopes'] ?? [], true);
            $userProfile = [
                'id' => (int)($uRow['id'] ?? $userId),
                'name' => (string)($uRow['name'] ?? ''),
                'first_name' => (string)($uRow['first_name'] ?? ''),
                'last_name' => (string)($uRow['last_name'] ?? ''),
                'display_name' => (string)($uRow['display_name'] ?? ''),
                'email' => $includeEmail ? (string)($uRow['email'] ?? '') : null,
            ];
        }
    } catch (Throwable $e) {
        error_log('Beyond Wallet API profile load: ' . $e->getMessage());
    }

    echo json_encode([
        'ok' => true,
        'authenticated' => true,
        'user_id' => $userId,
        'user' => $userProfile,
        'bits_per_usd' => 1000,
        'usd_cad_rate' => $usdCadRate,
        'rewards' => $wallet,
        'cash_accounts' => $cashAccounts,
        'bank_accounts' => $bankAccounts,
        'grocery_budget' => $groceryBudget,
        'bridge_plan' => $bridgePlan,
        'card_program' => $cardProgram,
        'crypto_accounts' => $cryptoAccounts,
        'transactions' => $transactions,
        'market_assets' => $defaultMarketAssets,
        'weekly_micro_ideas' => $defaultWeeklyMicroIdeas,
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

// POST actions require authenticated user
if ($userId <= 0) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'authenticated' => false, 'error' => 'Authentication required.']);
    exit;
}
if ($claims !== null) {
    try {
        beyond_mobile_require_scope($claims, 'wallet:write');
    } catch (Throwable $e) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Token lacks wallet:write scope.']);
        exit;
    }
}

$rawInput = (string)file_get_contents('php://input');
$body = json_decode($rawInput, true);
if (!is_array($body)) $body = $_POST;

$action = strtolower(trim((string)($body['action'] ?? '')));

try {
    if ($action === 'add_crypto') {
        $network = strtoupper(trim((string)($body['network'] ?? '')));
        $address = trim((string)($body['public_address'] ?? ''));
        $label = trim((string)($body['label'] ?? ''));

        $supportedNetworks = function_exists('beyond_crypto_networks') ? beyond_crypto_networks() : ['BTC' => [], 'ETH' => [], 'SOL' => []];
        if (!isset($supportedNetworks[$network])) {
            throw new InvalidArgumentException('Unsupported crypto network.');
        }
        if (function_exists('beyond_crypto_valid_address') && !beyond_crypto_valid_address($network, $address)) {
            throw new InvalidArgumentException('Invalid public address for ' . $network . '.');
        }

        $label = substr($label !== '' ? $label : $network . ' wallet', 0, 80);
        $hash = hash('sha256', strtolower($address));

        $stmt = $pdo->prepare('INSERT INTO crypto_watch_accounts (user_id, network, label, public_address, address_hash) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$userId, $network, $label, $address, $hash]);
        $newId = (int)$pdo->lastInsertId();

        echo json_encode([
            'ok' => true,
            'message' => 'Watch-only wallet added.',
            'account' => [
                'id' => (string)$newId,
                'network' => $network,
                'label' => $label,
                'public_address' => $address,
                'display_balance' => 'Watch-only',
            ],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'remove_crypto') {
        $accountId = (int)($body['account_id'] ?? 0);
        if ($accountId <= 0) throw new InvalidArgumentException('Account ID is required.');

        $stmt = $pdo->prepare('DELETE FROM crypto_watch_accounts WHERE id=? AND user_id=?');
        $stmt->execute([$accountId, $userId]);

        echo json_encode(['ok' => true, 'message' => 'Watch-only wallet removed.'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'card_enroll') {
        if (!function_exists('beyond_card_enroll')) {
            throw new RuntimeException('Card services are not currently available.');
        }
        $customer = beyond_card_enroll($pdo, $userId);
        echo json_encode([
            'ok' => true,
            'message' => 'Cardholder enrolled.',
            'provider_status' => (string)($customer['provider_status'] ?? 'PENDING'),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'card_issue') {
        if (!function_exists('beyond_card_issue')) {
            throw new RuntimeException('Card services are not currently available.');
        }
        $card = beyond_card_issue($pdo, $userId);
        echo json_encode([
            'ok' => true,
            'message' => 'Card issued.',
            'last_four' => (string)($card['last_four'] ?? ''),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'card_sync') {
        if (!function_exists('beyond_card_sync')) {
            throw new RuntimeException('Card services are not currently available.');
        }
        beyond_card_sync($pdo, $userId);
        echo json_encode(['ok' => true, 'message' => 'Card synchronized.'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'connect_bank' || $action === 'update_bank_balance') {
        if (!function_exists('beyond_bank_connect_or_update')) {
            throw new RuntimeException('Bank sync service is not available.');
        }
        $result = beyond_bank_connect_or_update($pdo, $userId, $body);
        echo json_encode([
            'ok' => true,
            'message' => 'Bank balance synced.',
            'bank_accounts' => $result['bank_accounts'],
            'grocery_budget' => $result['grocery_budget'],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'sync_banks') {
        if (!function_exists('beyond_bank_sync_all')) {
            throw new RuntimeException('Bank sync service is not available.');
        }
        $result = beyond_bank_sync_all($pdo, $userId);
        echo json_encode([
            'ok' => true,
            'message' => 'Connected Scotiabank and TD balances synchronized.',
            'bank_accounts' => $result['bank_accounts'],
            'grocery_budget' => $result['grocery_budget'],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'disconnect_bank') {
        if (!function_exists('beyond_bank_disconnect')) {
            throw new RuntimeException('Bank sync service is not available.');
        }
        $target = (string)($body['institution'] ?? $body['account_id'] ?? '');
        if (trim($target) === '') {
            throw new InvalidArgumentException('Specify an institution or account ID to disconnect.');
        }
        $result = beyond_bank_disconnect($pdo, $userId, $target);
        echo json_encode([
            'ok' => true,
            'message' => 'Bank account disconnected.',
            'bank_accounts' => $result['bank_accounts'],
            'grocery_budget' => $result['grocery_budget'],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'save_grocery_budget') {
        if (!function_exists('beyond_grocery_budget_save')) {
            throw new RuntimeException('Grocery budget service is not available.');
        }
        $budget = beyond_grocery_budget_save($pdo, $userId, $body);
        echo json_encode([
            'ok' => true,
            'message' => 'Kitchen grocery budget updated.',
            'grocery_budget' => $budget,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'save_bridge_plan') {
        if (!function_exists('beyond_bridge_plan_save')) {
            throw new RuntimeException('Bridge plan service is not available.');
        }
        $plan = beyond_bridge_plan_save($pdo, $userId, $body);
        echo json_encode([
            'ok' => true,
            'message' => 'Signed-in bridge budget plan saved.',
            'bridge_plan' => $plan,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    throw new InvalidArgumentException('Unknown wallet action: ' . $action);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}
