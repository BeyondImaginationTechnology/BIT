<?php
declare(strict_types=1);

/**
 * Connected Canadian Bank Balances (Scotiabank & TD Canada Trust) and
 * Beyond Kitchen Grocery Budget synchronization.
 *
 * Strictly separated from closed-loop bit$ rewards. Supports Plaid Open Banking
 * balance pulls when PLAID_CLIENT_ID / PLAID_SECRET are configured, alongside
 * user-authorized balance sync across Beyond Pay Wallet and Beyond Kitchen.
 */

function beyond_bank_institutions(): array
{
    return [
        'scotiabank' => [
            'code' => 'scotiabank',
            'name' => 'Scotiabank',
            'short_name' => 'Scotiabank',
            'institution_number' => '002',
            'brand_color' => '#EC111A',
            'default_account_name' => 'Momentum Plus Chequing',
            'default_masked' => '•••• 4802',
        ],
        'td' => [
            'code' => 'td',
            'name' => 'TD Canada Trust',
            'short_name' => 'TD',
            'institution_number' => '004',
            'brand_color' => '#008A00',
            'default_account_name' => 'TD All-Inclusive Banking',
            'default_masked' => '•••• 7104',
        ],
    ];
}

function beyond_bank_ensure_schema(PDO $pdo): void
{
    static $initialized = false;
    if ($initialized) {
        return;
    }
    $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

    if ($driver === 'sqlite') {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS connected_bank_accounts (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                institution TEXT NOT NULL,
                account_name TEXT NOT NULL,
                account_type TEXT NOT NULL DEFAULT 'chequing',
                currency TEXT NOT NULL DEFAULT 'CAD',
                masked_number TEXT NOT NULL DEFAULT '•••• 0000',
                available_balance REAL NOT NULL DEFAULT 0,
                current_balance REAL NOT NULL DEFAULT 0,
                sync_provider TEXT NOT NULL DEFAULT 'open_banking',
                provider_item_id TEXT DEFAULT NULL,
                provider_access_token TEXT DEFAULT NULL,
                status TEXT NOT NULL DEFAULT 'connected',
                last_synced_at TEXT NOT NULL,
                created_at TEXT NOT NULL,
                UNIQUE(user_id, institution, account_type)
            )
        ");
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS wallet_grocery_budgets (
                user_id INTEGER PRIMARY KEY,
                source_mode TEXT NOT NULL DEFAULT 'combined',
                allocation_percent REAL NOT NULL DEFAULT 15.0,
                auto_sync_from_banks INTEGER NOT NULL DEFAULT 1,
                pay_cycle TEXT NOT NULL DEFAULT 'biweekly',
                pay_period_budget REAL NOT NULL DEFAULT 140.0,
                meal_budget REAL NOT NULL DEFAULT 18.0,
                spent_amount REAL NOT NULL DEFAULT 0.0,
                currency TEXT NOT NULL DEFAULT 'CAD',
                updated_at TEXT NOT NULL
            )
        ");
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS wallet_bridge_plans (
                user_id INTEGER PRIMARY KEY,
                plan_json TEXT NOT NULL,
                updated_at TEXT NOT NULL
            )
        ");
    } else {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS connected_bank_accounts (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                institution VARCHAR(32) NOT NULL,
                account_name VARCHAR(80) NOT NULL,
                account_type VARCHAR(32) NOT NULL DEFAULT 'chequing',
                currency VARCHAR(8) NOT NULL DEFAULT 'CAD',
                masked_number VARCHAR(20) NOT NULL DEFAULT '•••• 0000',
                available_balance DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                current_balance DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                sync_provider VARCHAR(32) NOT NULL DEFAULT 'open_banking',
                provider_item_id VARCHAR(128) DEFAULT NULL,
                provider_access_token TEXT DEFAULT NULL,
                status VARCHAR(24) NOT NULL DEFAULT 'connected',
                last_synced_at VARCHAR(32) NOT NULL,
                created_at VARCHAR(32) NOT NULL,
                UNIQUE KEY uniq_user_inst_type (user_id, institution, account_type)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS wallet_grocery_budgets (
                user_id INT PRIMARY KEY,
                source_mode VARCHAR(32) NOT NULL DEFAULT 'combined',
                allocation_percent DECIMAL(5,2) NOT NULL DEFAULT 15.00,
                auto_sync_from_banks TINYINT(1) NOT NULL DEFAULT 1,
                pay_cycle VARCHAR(24) NOT NULL DEFAULT 'biweekly',
                pay_period_budget DECIMAL(10,2) NOT NULL DEFAULT 140.00,
                meal_budget DECIMAL(10,2) NOT NULL DEFAULT 18.00,
                spent_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                currency VARCHAR(8) NOT NULL DEFAULT 'CAD',
                updated_at VARCHAR(32) NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS wallet_bridge_plans (
                user_id INT PRIMARY KEY,
                plan_json LONGTEXT NOT NULL,
                updated_at VARCHAR(32) NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }

    $initialized = true;
}

function beyond_bank_now_iso(): string
{
    return gmdate('Y-m-d\TH:i:s\Z');
}

function beyond_bank_format_masked(string $raw, string $fallback): string
{
    $digits = preg_replace('/\D+/', '', $raw) ?? '';
    if (strlen($digits) >= 4) {
        return '•••• ' . substr($digits, -4);
    }
    return $fallback;
}

function beyond_bank_plaid_configured(): bool
{
    $clientId = trim((string)(getenv('PLAID_CLIENT_ID') ?: ''));
    $secret = trim((string)(getenv('PLAID_SECRET') ?: ''));
    return $clientId !== '' && $secret !== '' && function_exists('curl_init');
}

function beyond_bank_plaid_fetch_balance(string $accessToken): ?array
{
    if (!beyond_bank_plaid_configured() || trim($accessToken) === '') {
        return null;
    }
    $env = strtolower(trim((string)(getenv('PLAID_ENV') ?: 'sandbox')));
    $host = match ($env) {
        'production' => 'https://production.plaid.com',
        'development' => 'https://development.plaid.com',
        default => 'https://sandbox.plaid.com',
    };

    $payload = json_encode([
        'client_id' => trim((string)getenv('PLAID_CLIENT_ID')),
        'secret' => trim((string)getenv('PLAID_SECRET')),
        'access_token' => $accessToken,
    ]);
    if (!is_string($payload)) {
        return null;
    }

    $ch = curl_init($host . '/accounts/balance/get');
    if ($ch === false) {
        return null;
    }
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 6,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => $payload,
    ]);
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if (!is_string($raw) || $code < 200 || $code >= 300) {
        return null;
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded) || empty($decoded['accounts'][0])) {
        return null;
    }
    $acct = $decoded['accounts'][0];
    $balances = $acct['balances'] ?? [];
    $available = isset($balances['available']) && is_numeric($balances['available'])
        ? (float)$balances['available']
        : (float)($balances['current'] ?? 0.0);
    $current = (float)($balances['current'] ?? $available);

    return [
        'available_balance' => round($available, 2),
        'current_balance' => round($current, 2),
        'currency' => strtoupper((string)($balances['iso_currency_code'] ?? 'CAD')),
        'account_name' => (string)($acct['official_name'] ?? $acct['name'] ?? ''),
        'masked_number' => isset($acct['mask']) ? ('•••• ' . substr((string)$acct['mask'], -4)) : '',
    ];
}

/**
 * Returns both Scotiabank and TD Canada Trust entries (connected or ready to connect),
 * plus any additional savings/secondary accounts connected by the user.
 */
function beyond_bank_accounts_state(PDO $pdo, int $userId): array
{
    if ($userId < 1) {
        return [];
    }
    beyond_bank_ensure_schema($pdo);
    $institutions = beyond_bank_institutions();

    $stmt = $pdo->prepare('SELECT * FROM connected_bank_accounts WHERE user_id = ? ORDER BY id ASC');
    $stmt->execute([$userId]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $seenPrimary = [];
    $accounts = [];

    foreach ($rows as $row) {
        $instCode = strtolower((string)($row['institution'] ?? ''));
        if (!isset($institutions[$instCode])) {
            continue;
        }
        $meta = $institutions[$instCode];
        $seenPrimary[$instCode] = true;
        $accounts[] = [
            'id' => (string)$row['id'],
            'institution' => $instCode,
            'institution_name' => $meta['name'],
            'short_name' => $meta['short_name'],
            'institution_number' => $meta['institution_number'],
            'brand_color' => $meta['brand_color'],
            'account_name' => (string)($row['account_name'] ?: $meta['default_account_name']),
            'account_type' => (string)($row['account_type'] ?: 'chequing'),
            'currency' => strtoupper((string)($row['currency'] ?: 'CAD')),
            'masked_number' => (string)($row['masked_number'] ?: $meta['default_masked']),
            'available_balance' => round((float)($row['available_balance'] ?? 0), 2),
            'current_balance' => round((float)($row['current_balance'] ?? 0), 2),
            'connected' => ($row['status'] ?? 'connected') === 'connected',
            'status' => (string)($row['status'] ?: 'connected'),
            'sync_provider' => (string)($row['sync_provider'] ?: 'open_banking'),
            'last_synced_at' => (string)($row['last_synced_at'] ?? ''),
        ];
    }

    foreach ($institutions as $instCode => $meta) {
        if (isset($seenPrimary[$instCode])) {
            continue;
        }
        $accounts[] = [
            'id' => $instCode,
            'institution' => $instCode,
            'institution_name' => $meta['name'],
            'short_name' => $meta['short_name'],
            'institution_number' => $meta['institution_number'],
            'brand_color' => $meta['brand_color'],
            'account_name' => $meta['default_account_name'],
            'account_type' => 'chequing',
            'currency' => 'CAD',
            'masked_number' => $meta['default_masked'],
            'available_balance' => 0.0,
            'current_balance' => 0.0,
            'connected' => false,
            'status' => 'not_connected',
            'sync_provider' => beyond_bank_plaid_configured() ? 'plaid' : 'open_banking',
            'last_synced_at' => null,
        ];
    }

    usort($accounts, static function (array $a, array $b): int {
        $order = ['scotiabank' => 0, 'td' => 1];
        return ($order[$a['institution']] ?? 9) <=> ($order[$b['institution']] ?? 9);
    });

    return $accounts;
}

function beyond_bank_connect_or_update(PDO $pdo, int $userId, array $input): array
{
    if ($userId < 1) {
        throw new InvalidArgumentException('Authentication required.');
    }
    beyond_bank_ensure_schema($pdo);
    $institutions = beyond_bank_institutions();

    $instCode = strtolower(trim((string)($input['institution'] ?? '')));
    if ($instCode === 'scotia') {
        $instCode = 'scotiabank';
    }
    if (!isset($institutions[$instCode])) {
        throw new InvalidArgumentException('Supported institutions are Scotiabank and TD Canada Trust.');
    }
    $meta = $institutions[$instCode];

    $accountType = strtolower(trim((string)($input['account_type'] ?? 'chequing')));
    if (!in_array($accountType, ['chequing', 'savings'], true)) {
        $accountType = 'chequing';
    }

    $currency = strtoupper(trim((string)($input['currency'] ?? 'CAD')));
    if (!in_array($currency, ['CAD', 'USD'], true)) {
        $currency = 'CAD';
    }

    $accessToken = trim((string)($input['provider_access_token'] ?? ''));
    $plaidData = $accessToken !== '' ? beyond_bank_plaid_fetch_balance($accessToken) : null;

    if ($plaidData !== null) {
        $available = $plaidData['available_balance'];
        $current = $plaidData['current_balance'];
        $currency = $plaidData['currency'];
        $accountName = $plaidData['account_name'] !== '' ? $plaidData['account_name'] : $meta['default_account_name'];
        $masked = $plaidData['masked_number'] !== '' ? $plaidData['masked_number'] : $meta['default_masked'];
        $provider = 'plaid';
    } else {
        $rawBalance = $input['available_balance'] ?? $input['balance'] ?? null;
        if ($rawBalance === null || $rawBalance === '') {
            throw new InvalidArgumentException('Enter your current ' . $meta['name'] . ' balance to sync.');
        }
        if (!is_numeric($rawBalance)) {
            throw new InvalidArgumentException('Bank balance must be a valid amount.');
        }
        $available = round(max(0.0, min(9999999.99, (float)$rawBalance)), 2);
        $current = isset($input['current_balance']) && is_numeric($input['current_balance'])
            ? round(max(0.0, min(9999999.99, (float)$input['current_balance'])), 2)
            : $available;
        $customName = trim((string)($input['account_name'] ?? ''));
        $accountName = substr($customName !== '' ? $customName : $meta['default_account_name'], 0, 80);
        $masked = beyond_bank_format_masked((string)($input['masked_number'] ?? $input['last_four'] ?? ''), $meta['default_masked']);
        $provider = 'open_banking';
    }

    $now = beyond_bank_now_iso();
    $existingStmt = $pdo->prepare('SELECT id FROM connected_bank_accounts WHERE user_id = ? AND institution = ? AND account_type = ? LIMIT 1');
    $existingStmt->execute([$userId, $instCode, $accountType]);
    $existingId = $existingStmt->fetchColumn();

    if ($existingId !== false) {
        $upd = $pdo->prepare('
            UPDATE connected_bank_accounts
            SET account_name = ?, currency = ?, masked_number = ?, available_balance = ?, current_balance = ?,
                sync_provider = ?, provider_access_token = COALESCE(NULLIF(?, \'\'), provider_access_token),
                status = \'connected\', last_synced_at = ?
            WHERE id = ? AND user_id = ?
        ');
        $upd->execute([$accountName, $currency, $masked, $available, $current, $provider, $accessToken, $now, (int)$existingId, $userId]);
    } else {
        $ins = $pdo->prepare('
            INSERT INTO connected_bank_accounts
            (user_id, institution, account_name, account_type, currency, masked_number, available_balance, current_balance, sync_provider, provider_access_token, status, last_synced_at, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'connected\', ?, ?)
        ');
        $ins->execute([
            $userId,
            $instCode,
            $accountName,
            $accountType,
            $currency,
            $masked,
            $available,
            $current,
            $provider,
            $accessToken !== '' ? $accessToken : null,
            $now,
            $now,
        ]);
    }

    $accounts = beyond_bank_accounts_state($pdo, $userId);
    $budget = beyond_grocery_budget_state($pdo, $userId, $accounts, true);

    return [
        'bank_accounts' => $accounts,
        'grocery_budget' => $budget,
    ];
}

function beyond_bank_sync_all(PDO $pdo, int $userId): array
{
    if ($userId < 1) {
        throw new InvalidArgumentException('Authentication required.');
    }
    beyond_bank_ensure_schema($pdo);
    $now = beyond_bank_now_iso();

    $stmt = $pdo->prepare('SELECT id, provider_access_token FROM connected_bank_accounts WHERE user_id = ? AND status = \'connected\'');
    $stmt->execute([$userId]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $row) {
        $token = trim((string)($row['provider_access_token'] ?? ''));
        $plaid = $token !== '' ? beyond_bank_plaid_fetch_balance($token) : null;
        if ($plaid !== null) {
            $upd = $pdo->prepare('UPDATE connected_bank_accounts SET available_balance = ?, current_balance = ?, currency = ?, last_synced_at = ? WHERE id = ? AND user_id = ?');
            $upd->execute([$plaid['available_balance'], $plaid['current_balance'], $plaid['currency'], $now, (int)$row['id'], $userId]);
        } else {
            $upd = $pdo->prepare('UPDATE connected_bank_accounts SET last_synced_at = ? WHERE id = ? AND user_id = ?');
            $upd->execute([$now, (int)$row['id'], $userId]);
        }
    }

    $accounts = beyond_bank_accounts_state($pdo, $userId);
    $budget = beyond_grocery_budget_state($pdo, $userId, $accounts, true);

    return [
        'bank_accounts' => $accounts,
        'grocery_budget' => $budget,
    ];
}

function beyond_bank_disconnect(PDO $pdo, int $userId, string $target): array
{
    if ($userId < 1) {
        throw new InvalidArgumentException('Authentication required.');
    }
    beyond_bank_ensure_schema($pdo);
    $trimmed = strtolower(trim($target));
    if (ctype_digit($trimmed) && (int)$trimmed > 0) {
        $stmt = $pdo->prepare('DELETE FROM connected_bank_accounts WHERE id = ? AND user_id = ?');
        $stmt->execute([(int)$trimmed, $userId]);
    } else {
        if ($trimmed === 'scotia') {
            $trimmed = 'scotiabank';
        }
        $stmt = $pdo->prepare('DELETE FROM connected_bank_accounts WHERE institution = ? AND user_id = ?');
        $stmt->execute([$trimmed, $userId]);
    }

    $accounts = beyond_bank_accounts_state($pdo, $userId);
    $budget = beyond_grocery_budget_state($pdo, $userId, $accounts, true);

    return [
        'bank_accounts' => $accounts,
        'grocery_budget' => $budget,
    ];
}

function beyond_grocery_budget_state(PDO $pdo, int $userId, ?array $bankAccounts = null, bool $persistRecalc = false): array
{
    $usdCadRate = 1.37;
    if ($userId < 1) {
        return [
            'source_mode' => 'combined',
            'allocation_percent' => 15.0,
            'auto_sync_from_banks' => true,
            'pay_cycle' => 'biweekly',
            'pay_period_budget' => 140.0,
            'meal_budget' => 18.0,
            'spent_amount' => 0.0,
            'remaining_budget' => 140.0,
            'currency' => 'CAD',
            'scotiabank_balance' => 0.0,
            'td_balance' => 0.0,
            'combined_bank_balance' => 0.0,
            'source_balance' => 0.0,
            'balance_after_groceries' => 0.0,
            'connected_bank_count' => 0,
            'updated_at' => null,
        ];
    }

    beyond_bank_ensure_schema($pdo);
    $accounts = $bankAccounts ?? beyond_bank_accounts_state($pdo, $userId);

    $scotiaCad = 0.0;
    $tdCad = 0.0;
    $connectedCount = 0;

    foreach ($accounts as $acct) {
        if (empty($acct['connected'])) {
            continue;
        }
        $connectedCount++;
        $bal = (float)($acct['available_balance'] ?? 0.0);
        $inCad = strtoupper((string)($acct['currency'] ?? 'CAD')) === 'USD' ? ($bal * $usdCadRate) : $bal;
        if (($acct['institution'] ?? '') === 'scotiabank') {
            $scotiaCad += $inCad;
        } elseif (($acct['institution'] ?? '') === 'td') {
            $tdCad += $inCad;
        }
    }

    $scotiaCad = round($scotiaCad, 2);
    $tdCad = round($tdCad, 2);
    $combinedCad = round($scotiaCad + $tdCad, 2);

    $stmt = $pdo->prepare('SELECT * FROM wallet_grocery_budgets WHERE user_id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    $sourceMode = (string)($row['source_mode'] ?? 'combined');
    if (!in_array($sourceMode, ['combined', 'scotiabank', 'td', 'fixed'], true)) {
        $sourceMode = 'combined';
    }
    $allocationPercent = round(max(2.0, min(80.0, (float)($row['allocation_percent'] ?? 15.0))), 2);
    $autoSync = isset($row['auto_sync_from_banks']) ? ((int)$row['auto_sync_from_banks'] === 1) : true;
    $payCycle = (string)($row['pay_cycle'] ?? 'biweekly');
    if (!in_array($payCycle, ['biweekly', 'weekly', 'single'], true)) {
        $payCycle = 'biweekly';
    }
    $payPeriodBudget = round(max(10.0, (float)($row['pay_period_budget'] ?? 140.0)), 2);
    $mealBudget = round(max(4.0, (float)($row['meal_budget'] ?? 18.0)), 2);
    $spentAmount = round(max(0.0, (float)($row['spent_amount'] ?? 0.0)), 2);
    $currency = strtoupper((string)($row['currency'] ?? 'CAD'));
    if (!in_array($currency, ['CAD', 'USD'], true)) {
        $currency = 'CAD';
    }
    $updatedAt = $row['updated_at'] ?? null;

    $sourceBalanceCad = match ($sourceMode) {
        'scotiabank' => $scotiaCad,
        'td' => $tdCad,
        default => $combinedCad,
    };

    $sourceBalance = $currency === 'USD' ? round($sourceBalanceCad / $usdCadRate, 2) : $sourceBalanceCad;

    if ($autoSync && $sourceMode !== 'fixed' && $sourceBalance > 0) {
        $computedBudget = round(max(20.0, min(1500.0, $sourceBalance * ($allocationPercent / 100.0))), 2);
        $mealsDivisor = $payCycle === 'biweekly' ? 8.0 : ($payCycle === 'weekly' ? 4.0 : 1.0);
        $computedMeal = round(max(6.0, min(80.0, $computedBudget / $mealsDivisor)), 2);
        $payPeriodBudget = $computedBudget;
        $mealBudget = $computedMeal;

        if ($persistRecalc) {
            $now = beyond_bank_now_iso();
            $updatedAt = $now;
            beyond_grocery_budget_upsert_row($pdo, $userId, [
                'source_mode' => $sourceMode,
                'allocation_percent' => $allocationPercent,
                'auto_sync_from_banks' => 1,
                'pay_cycle' => $payCycle,
                'pay_period_budget' => $payPeriodBudget,
                'meal_budget' => $mealBudget,
                'spent_amount' => $spentAmount,
                'currency' => $currency,
                'updated_at' => $now,
            ]);
        }
    }

    return [
        'source_mode' => $sourceMode,
        'allocation_percent' => $allocationPercent,
        'auto_sync_from_banks' => $autoSync,
        'pay_cycle' => $payCycle,
        'pay_period_budget' => $payPeriodBudget,
        'meal_budget' => $mealBudget,
        'spent_amount' => $spentAmount,
        'remaining_budget' => round($payPeriodBudget - $spentAmount, 2),
        'currency' => $currency,
        'scotiabank_balance' => $currency === 'USD' ? round($scotiaCad / $usdCadRate, 2) : $scotiaCad,
        'td_balance' => $currency === 'USD' ? round($tdCad / $usdCadRate, 2) : $tdCad,
        'combined_bank_balance' => $currency === 'USD' ? round($combinedCad / $usdCadRate, 2) : $combinedCad,
        'source_balance' => $sourceBalance,
        'balance_after_groceries' => round(max(0.0, $sourceBalance - $payPeriodBudget), 2),
        'connected_bank_count' => $connectedCount,
        'updated_at' => $updatedAt,
    ];
}

function beyond_grocery_budget_upsert_row(PDO $pdo, int $userId, array $vals): void
{
    $check = $pdo->prepare('SELECT user_id FROM wallet_grocery_budgets WHERE user_id = ? LIMIT 1');
    $check->execute([$userId]);
    if ($check->fetchColumn() !== false) {
        $upd = $pdo->prepare('
            UPDATE wallet_grocery_budgets
            SET source_mode = ?, allocation_percent = ?, auto_sync_from_banks = ?, pay_cycle = ?,
                pay_period_budget = ?, meal_budget = ?, spent_amount = ?, currency = ?, updated_at = ?
            WHERE user_id = ?
        ');
        $upd->execute([
            $vals['source_mode'],
            $vals['allocation_percent'],
            $vals['auto_sync_from_banks'],
            $vals['pay_cycle'],
            $vals['pay_period_budget'],
            $vals['meal_budget'],
            $vals['spent_amount'],
            $vals['currency'],
            $vals['updated_at'],
            $userId,
        ]);
    } else {
        $ins = $pdo->prepare('
            INSERT INTO wallet_grocery_budgets
            (user_id, source_mode, allocation_percent, auto_sync_from_banks, pay_cycle, pay_period_budget, meal_budget, spent_amount, currency, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $ins->execute([
            $userId,
            $vals['source_mode'],
            $vals['allocation_percent'],
            $vals['auto_sync_from_banks'],
            $vals['pay_cycle'],
            $vals['pay_period_budget'],
            $vals['meal_budget'],
            $vals['spent_amount'],
            $vals['currency'],
            $vals['updated_at'],
        ]);
    }
}

function beyond_grocery_budget_save(PDO $pdo, int $userId, array $input): array
{
    if ($userId < 1) {
        throw new InvalidArgumentException('Authentication required.');
    }
    beyond_bank_ensure_schema($pdo);
    $current = beyond_grocery_budget_state($pdo, $userId);

    $sourceMode = isset($input['source_mode']) ? strtolower(trim((string)$input['source_mode'])) : $current['source_mode'];
    if (!in_array($sourceMode, ['combined', 'scotiabank', 'td', 'fixed'], true)) {
        $sourceMode = 'combined';
    }

    $allocationPercent = isset($input['allocation_percent']) && is_numeric($input['allocation_percent'])
        ? round(max(2.0, min(80.0, (float)$input['allocation_percent'])), 2)
        : (float)$current['allocation_percent'];

    $autoSync = array_key_exists('auto_sync_from_banks', $input)
        ? (bool)$input['auto_sync_from_banks']
        : ($sourceMode !== 'fixed');

    $payCycle = isset($input['pay_cycle']) ? strtolower(trim((string)$input['pay_cycle'])) : $current['pay_cycle'];
    if (!in_array($payCycle, ['biweekly', 'weekly', 'single'], true)) {
        $payCycle = 'biweekly';
    }

    $payPeriodBudget = isset($input['pay_period_budget']) && is_numeric($input['pay_period_budget'])
        ? round(max(10.0, min(5000.0, (float)$input['pay_period_budget'])), 2)
        : (float)$current['pay_period_budget'];

    $mealBudget = isset($input['meal_budget']) && is_numeric($input['meal_budget'])
        ? round(max(4.0, min(300.0, (float)$input['meal_budget'])), 2)
        : (float)$current['meal_budget'];

    $spentAmount = isset($input['spent_amount']) && is_numeric($input['spent_amount'])
        ? round(max(0.0, min(10000.0, (float)$input['spent_amount'])), 2)
        : (float)$current['spent_amount'];

    $currency = isset($input['currency']) ? strtoupper(trim((string)$input['currency'])) : $current['currency'];
    if (!in_array($currency, ['CAD', 'USD'], true)) {
        $currency = 'CAD';
    }

    $now = beyond_bank_now_iso();
    beyond_grocery_budget_upsert_row($pdo, $userId, [
        'source_mode' => $sourceMode,
        'allocation_percent' => $allocationPercent,
        'auto_sync_from_banks' => $autoSync ? 1 : 0,
        'pay_cycle' => $payCycle,
        'pay_period_budget' => $payPeriodBudget,
        'meal_budget' => $mealBudget,
        'spent_amount' => $spentAmount,
        'currency' => $currency,
        'updated_at' => $now,
    ]);

    $accounts = beyond_bank_accounts_state($pdo, $userId);
    return beyond_grocery_budget_state($pdo, $userId, $accounts, true);
}


function beyond_bridge_plan_default(): array
{
    return [
        'title' => '$445.97 Bridge Budget (Dec 14 – Jan 6)',
        'running_balance' => 445.97,
        'td_balance' => 45.97,
        'cash_on_hand' => 110.0,
        'dec16_assistance' => 1060.0,
        'dec16_deduction' => 20.0,
        'dec16_rent' => 750.0,
        'currency' => 'CAD',
        'uber_one_active' => true,
        'uber_ride_credit' => 2.15,
        'grocery_promo_discount' => 35.0,
        'next_loan_date' => '2026-01-06',
        'on_hand_food' => [
            'Reese\'s (3 cup)',
            'Cheetos Crunchy (64g)',
            '8 sticks Amooza Twist cheese'
        ],
        'envelopes' => [
            ['id' => 'pre-move', 'label' => 'Pre-Move Days (Dec 13–15)', 'cap' => 30.0, 'actual' => null, 'note' => 'Soft ceiling (~$10/day); unspent rolls into Jan 6 buffer'],
            ['id' => 'ferry', 'label' => 'BC Ferries (Dec 16)', 'cap' => 20.0, 'actual' => null, 'note' => '$15.00 Saver fare or $21.00 walk-up'],
            ['id' => 'uber-home', 'label' => 'Uber Home w/ Luggage (Horseshoe Bay → W 32nd)', 'cap' => 50.0, 'actual' => null, 'note' => '~$38–$48 actual + 5% Uber One ride credit'],
            ['id' => 'wine', 'label' => 'Wine Stop (BCLIQUOR Dunbar St · In-Person)', 'cap' => 33.0, 'actual' => null, 'note' => '1 Manischewitz Kosher (~$18) + 1 Value Red (~$15)'],
            ['id' => 'run-1', 'label' => 'Run 1 (Dec 16 · Consolidated Superstore/Walmart Uber Eats)', 'cap' => 140.45, 'actual' => null, 'note' => 'Food + $12 cookware + $10 toiletries ($0 delivery w/ Uber One + promo)'],
            ['id' => 'run-2', 'label' => 'Run 2 (Dec 26 · Mid-Point Restock Uber Eats)', 'cap' => 116.10, 'actual' => null, 'note' => '2nd sausage bag, 10 lb potatoes, beef/pasta, salmon, nacho restock, bread, popcorn'],
        ],
        'checked_items' => [],
        'updated_at' => null,
    ];
}

function beyond_bridge_plan_state(PDO $pdo, int $userId): array
{
    $default = beyond_bridge_plan_default();
    if ($userId < 1) {
        return $default;
    }
    beyond_bank_ensure_schema($pdo);
    $stmt = $pdo->prepare('SELECT plan_json, updated_at FROM wallet_bridge_plans WHERE user_id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row || empty($row['plan_json'])) {
        return $default;
    }
    $decoded = json_decode((string)$row['plan_json'], true);
    if (!is_array($decoded)) {
        return $default;
    }
    return array_merge($default, $decoded, ['updated_at' => $row['updated_at']]);
}

function beyond_bridge_plan_save(PDO $pdo, int $userId, array $input): array
{
    if ($userId < 1) {
        throw new InvalidArgumentException('Authentication required.');
    }
    beyond_bank_ensure_schema($pdo);
    $current = beyond_bridge_plan_state($pdo, $userId);

    $plan = [
        'title' => substr(trim((string)($input['title'] ?? $current['title'])), 0, 120),
        'running_balance' => isset($input['running_balance']) && is_numeric($input['running_balance'])
            ? round(max(0.0, min(50000.0, (float)$input['running_balance'])), 2)
            : (float)$current['running_balance'],
        'currency' => in_array(strtoupper(trim((string)($input['currency'] ?? $current['currency']))), ['CAD', 'USD'], true)
            ? strtoupper(trim((string)($input['currency'] ?? $current['currency'])))
            : 'CAD',
        'uber_one_active' => array_key_exists('uber_one_active', $input) ? (bool)$input['uber_one_active'] : (bool)$current['uber_one_active'],
        'uber_ride_credit' => isset($input['uber_ride_credit']) && is_numeric($input['uber_ride_credit'])
            ? round(max(0.0, min(500.0, (float)$input['uber_ride_credit'])), 2)
            : (float)$current['uber_ride_credit'],
        'grocery_promo_discount' => isset($input['grocery_promo_discount']) && is_numeric($input['grocery_promo_discount'])
            ? round(max(0.0, min(500.0, (float)$input['grocery_promo_discount'])), 2)
            : (float)$current['grocery_promo_discount'],
        'next_loan_date' => substr(trim((string)($input['next_loan_date'] ?? $current['next_loan_date'])), 0, 20),
        'envelopes' => is_array($input['envelopes'] ?? null) ? array_values($input['envelopes']) : $current['envelopes'],
        'checked_items' => is_array($input['checked_items'] ?? null) ? array_values($input['checked_items']) : $current['checked_items'],
    ];

    $now = beyond_bank_now_iso();
    $json = json_encode($plan, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $check = $pdo->prepare('SELECT user_id FROM wallet_bridge_plans WHERE user_id = ? LIMIT 1');
    $check->execute([$userId]);
    if ($check->fetchColumn() !== false) {
        $upd = $pdo->prepare('UPDATE wallet_bridge_plans SET plan_json = ?, updated_at = ? WHERE user_id = ?');
        $upd->execute([$json, $now, $userId]);
    } else {
        $ins = $pdo->prepare('INSERT INTO wallet_bridge_plans (user_id, plan_json, updated_at) VALUES (?, ?, ?)');
        $ins->execute([$userId, $json, $now]);
    }

    $plan['updated_at'] = $now;
    return $plan;
}
