<?php
declare(strict_types=1);

if (!defined('BIT_ROOT')) {
    define('BIT_ROOT', dirname(__DIR__, 3));
    define('BIT_FRONTEND', BIT_ROOT . DIRECTORY_SEPARATOR . 'frontend');
    define('BIT_BACKEND', BIT_ROOT . DIRECTORY_SEPARATOR . 'backend');
    define('BIT_LIB', BIT_ROOT . DIRECTORY_SEPARATOR . 'lib');
}

$webRoot = BIT_FRONTEND . '/web';
if (!is_dir($webRoot)) {
    $webRoot = dirname(__DIR__, 3) . '/frontend/web';
}

$beyondSessionBootstrap = $webRoot . '/beyond-id/includes/session.php';
if (is_file($beyondSessionBootstrap)) {
    require_once $beyondSessionBootstrap;
} elseif (session_status() !== PHP_SESSION_ACTIVE) {
    $secure = !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off';
    $thirtyDays = 2592000;
    session_name('BEYOND_ID');
    $varDir = dirname(__DIR__, 3) . '/var/sessions';
    if (!is_dir($varDir)) {
        $varDir = dirname(__DIR__, 4) . '/var/sessions';
    }
    if (is_dir($varDir) && is_writable($varDir)) {
        @ini_set('session.save_path', $varDir);
        @session_save_path($varDir);
    }
    @ini_set('session.gc_maxlifetime', (string)$thirtyDays);
    @ini_set('session.gc_probability', '1');
    @ini_set('session.gc_divisor', '100');
    @ini_set('session.cookie_lifetime', (string)$thirtyDays);
    @session_set_cookie_params([
        'lifetime' => $thirtyDays,
        'path' => '/',
        'domain' => '.beyondimagination.co.technology',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    @session_start();
}

$beyondFunctionsBootstrap = $webRoot . '/beyond-id/includes/functions.php';
if (is_file($beyondFunctionsBootstrap)) {
    require_once $beyondFunctionsBootstrap;
}

if (empty($_SESSION['user_id'])) {
    $beyondRememberBootstrap = $webRoot . '/beyond-id/includes/remember-me.php';
    if (is_file($beyondRememberBootstrap) && !empty($_COOKIE['beyond_id_remember'])) {
        require_once $beyondRememberBootstrap;
        try {
            $db = beyond_db();
            $rememberedUserId = beyondRememberRestore($db);
            if ($rememberedUserId && $rememberedUserId > 0) {
                $remStmt = $db->prepare("SELECT * FROM users WHERE id=? AND status='active' LIMIT 1");
                $remStmt->execute([$rememberedUserId]);
                $rememberedUser = $remStmt->fetch(PDO::FETCH_ASSOC);
                if ($rememberedUser) {
                    $_SESSION['user_id'] = (int)$rememberedUser['id'];
                    $_SESSION['email'] = (string)$rememberedUser['email'];
                    $_SESSION['name'] = (string)($rememberedUser['name'] ?? trim(($rememberedUser['first_name'] ?? '') . ' ' . ($rememberedUser['last_name'] ?? '')));
                    $_SESSION['role'] = (string)($rememberedUser['role'] ?? 'user');
                    $_SESSION['locale'] = (string)($rememberedUser['preferred_locale'] ?? 'en');
                    $_SESSION['user'] = ['id'=>(int)$rememberedUser['id'],'email'=>$rememberedUser['email'],'role'=>$_SESSION['role']];
                    register_session($db, (int)$rememberedUser['id']);
                }
            }
        } catch (Throwable $e) {}
    }
}
if (!function_exists('e')) {
    function e(?string $value): string {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

function beyond_base_path(): string {
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');

    $documentRoot = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $projectRoot = realpath(defined('BIT_FRONTEND') ? BIT_FRONTEND . '/web' : __DIR__ . '/../../frontend/web');
    if (is_string($documentRoot) && is_string($projectRoot)) {
        $documentRoot = rtrim(str_replace('\\', '/', $documentRoot), '/');
        $projectRoot = rtrim(str_replace('\\', '/', $projectRoot), '/');
        $documentRootLower = strtolower($documentRoot);
        $projectRootLower = strtolower($projectRoot);
        if ($projectRootLower === $documentRootLower || str_starts_with($projectRootLower, $documentRootLower . '/')) {
            $relativeRoot = trim(substr($projectRoot, strlen($documentRoot)), '/');
            return $relativeRoot === '' ? '' : '/' . $relativeRoot;
        }
    }

    $known = ['/beyond-phone/','/beyond-messages/','/app-store/','/academy/','/coding-school/','/beyond-id/','/beyond-math/','/beyond-french/','/dailybreath/','/beyond-health/','/beyond-tv/','/beyond-media/','/beyond-music/','/beyond-games/','/beyond-jobs/','/beyond-radio/','/beyond-casino/','/beyond-skate/','/beyond-catering/','/beyond-kitchen/','/beyond-baby-names/','/beyond-tattoo/','/beyond-space/','/beyond-ancient/','/beyond-careers/','/beyond-sell/','/beyond-market/','/beyond-finance/','/beyond-investing/','/dashboard/','/admin/','/api-hub/'];
    foreach ($known as $marker) {
        $position = strpos($script, $marker);
        if ($position !== false) return substr($script, 0, $position);
    }
    return rtrim(dirname($script), '/.');
}

function beyond_url(string $path = ''): string {
    $host = strtolower(preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')) ?? '');
    if ($host === 'phone.beyondimagination.co.technology') {
        return 'https://beyondimagination.co.technology/' . ltrim($path, '/');
    }
    return rtrim(beyond_base_path(), '/') . '/' . ltrim($path, '/');
}
function beyond_return_url(): string { $uri = $_SERVER['REQUEST_URI'] ?? beyond_url(); return str_starts_with($uri, '/') ? $uri : beyond_url(); }

function beyond_app_icon(string $appName): string {
    $webRoot = BIT_FRONTEND . '/web';
    if (!is_dir($webRoot)) $webRoot = dirname(__DIR__, 3) . '/frontend/web';

    $fallback = 'assets/icons/app-store/beyond-imagination.jpg';
    $key = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $appName), '-'));
    $aliases = [
        'dailybreath' => 'daily-breath',
        'daily-breath' => 'daily-breath',
        'health' => 'beyond-health',
        'tv' => 'beyond-tv',
        'music' => 'beyond-music',
        'audio' => 'beyond-music',
        'beyond-audio' => 'beyond-music',
        'beyond-radio' => 'beyond-music',
        'french' => 'beyond-french',
        'ancient' => 'beyond-ancient',
        'space' => 'beyond-space',
        'baby-names' => 'beyond-baby-names',
        'tattoo' => 'beyond-tattoo',
        'beyond-imagination-technology' => 'beyond-os',
    ];
    $slug = $aliases[$key] ?? $key;
    if ($slug === 'beyond-id') {
        return beyond_url('assets/icons/beyond-id-mark.svg');
    }
    if ($slug === 'beyond-phone' || $slug === 'phone') {
        return beyond_url('assets/icons/beyond-phone.svg?v=20261207-1');
    }
    if ($slug === 'beyond-os' || $slug === 'beyond-imagination' || $slug === '') {
        return beyond_url('assets/images/bos-logo-mark.svg?v=20261206-5pillars');
    }
    if ($slug === 'daily-breath') {
        $dailyBreathIcon = 'dailybreath/assets/icons/dailybreath-mark-v2.png';
        return is_file($webRoot . '/' . $dailyBreathIcon)
            ? beyond_url($dailyBreathIcon . '?v=20260903-1')
            : (is_file($webRoot . '/' . $fallback) ? beyond_url($fallback) : '');
    }
    if ($slug === 'beyond-music') {
        $musicIcon = 'assets/icons/beyond-music-192.png';
        return is_file($webRoot . '/' . $musicIcon) ? beyond_url($musicIcon) : (is_file($webRoot . '/' . $fallback) ? beyond_url($fallback) : '');
    }
    $supported = ['beyond-os','beyond-id','daily-breath','beyond-health','beyond-tv','beyond-french','beyond-ancient','beyond-space','beyond-baby-names','beyond-tattoo'];
    if (!in_array($slug, $supported, true)) {
        return is_file($webRoot . '/' . $fallback) ? beyond_url($fallback) : '';
    }
    $versioned = [
        'beyond-baby-names' => 'beyond-baby-names-v2-192.webp?v=20260717-3',
        'beyond-tattoo' => 'beyond-tattoo-v2-192.webp?v=20260717-3',
    ];
    $file = $versioned[$slug] ?? ($slug . '-192.webp');
    $diskFile = preg_replace('/\?.*$/', '', $file);
    if (!is_file($webRoot . '/assets/icons/' . $diskFile)) {
        return is_file($webRoot . '/' . $fallback) ? beyond_url($fallback) : '';
    }
    return beyond_url('assets/icons/' . $file);
}

function beyond_splash_assets_markup(): string {
    return '<link rel="stylesheet" href="' . e(beyond_url('assets/css/beyond-splash.css?v=20260828-1')) . '">'
        . '<script src="' . e(beyond_url('assets/js/beyond-splash.js?v=20260904-1')) . '" defer></script>';
}

function beyond_inject_splash_assets(string $html): string {
    if (stripos($html, '</head>') === false || str_contains($html, 'beyond-splash.js') || str_contains($html, 'data-beyond-splash="off"')) {
        return $html;
    }
    return preg_replace('/<\/head>/i', beyond_splash_assets_markup() . '</head>', $html, 1) ?? $html;
}

function require_beyond_id(): void {
    if (empty($_SESSION['user_id']) && !empty($_COOKIE['beyond_id_remember'])) {
        try {
            $db = beyond_db();
            $webRoot = defined('BIT_FRONTEND') ? BIT_FRONTEND . '/web' : dirname(__DIR__, 3) . '/frontend/web';
            $rememberBootstrap = $webRoot . '/beyond-id/includes/remember-me.php';
            if (is_file($rememberBootstrap)) {
                require_once $rememberBootstrap;
                $uid = beyondRememberRestore($db);
                if ($uid && $uid > 0) {
                    $uStmt = $db->prepare("SELECT * FROM users WHERE id=? AND status='active' LIMIT 1");
                    $uStmt->execute([$uid]);
                    $u = $uStmt->fetch(PDO::FETCH_ASSOC);
                    if ($u) {
                        $_SESSION['user_id'] = (int)$u['id'];
                        $_SESSION['email'] = (string)$u['email'];
                        $_SESSION['name'] = (string)($u['name'] ?? trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? '')));
                        $_SESSION['role'] = (string)($u['role'] ?? 'user');
                        $_SESSION['locale'] = (string)($u['preferred_locale'] ?? 'en');
                        $_SESSION['user'] = ['id'=>(int)$u['id'],'email'=>$u['email'],'role'=>$_SESSION['role']];
                        register_session($db, (int)$u['id']);
                    }
                }
            }
        } catch (Throwable $e) {}
    }
    if (empty($_SESSION['user_id']) || !beyond_refresh_browser_identity(beyond_db())) {
        $_SESSION['beyond_return_to'] = beyond_return_url();
        header('Location: ' . beyond_url('beyond-id/auth/login.php?required=1'));
        exit;
    }
}

function beyond_db(): PDO {
    $webRoot = BIT_FRONTEND . '/web';
    if (!is_dir($webRoot)) $webRoot = dirname(__DIR__, 3) . '/frontend/web';

    $databaseBootstrap = $webRoot . '/beyond-id/includes/db.php';
    if (!is_file($databaseBootstrap)) {
        throw new RuntimeException('Beyond ID database bootstrap is not installed.');
    }
    require $databaseBootstrap;
    if (!isset($pdo) || !$pdo instanceof PDO) {
        throw new RuntimeException('Beyond ID database bootstrap did not provide a PDO connection.');
    }
    return $pdo;
}

function beyond_wallet(): array {
    $wallet = ['balance'=>0,'currency'=>'BITS','status'=>'pending'];
    if (empty($_SESSION['user_id'])) return $wallet;
    try {
        $pdo = beyond_db();
        $insert = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite'
            ? "INSERT OR IGNORE INTO beyond_wallets(user_id,balance,currency,status) VALUES(?,0,'BITS','active')"
            : "INSERT IGNORE INTO beyond_wallets(user_id,balance,currency,status) VALUES(?,0,'BITS','active')";
        $pdo->prepare($insert)->execute([(int)$_SESSION['user_id']]);
        $stmt = $pdo->prepare('SELECT balance,currency,status FROM beyond_wallets WHERE user_id=? LIMIT 1');
        $stmt->execute([(int)$_SESSION['user_id']]);
        $wallet = $stmt->fetch(PDO::FETCH_ASSOC) ?: $wallet;
    } catch (Throwable $exception) {
        error_log('Beyond Wallet unavailable: ' . $exception->getMessage());
    }
    return $wallet;
}

function beyond_format_bits(float $amount): string {
        return number_format((int)ceil(max(0, $amount)), 0, '.', ',');
}

function beyond_award_reward(int $userId,string $appSlug,string $activityType,string $activityId,float $amount,string $description): array {
    $amount=(float)(ceil(max(0,$amount) * 10 / 50) * 50);
    $result=['ok'=>false,'awarded'=>false,'amount'=>$amount,'balance'=>null,'message'=>''];
    if($userId<1||$amount<0.01||trim($activityId)==='')return $result;
    $appSlug=strtolower(trim((string)preg_replace('/[^a-z0-9-]+/i','-',$appSlug),'-'))?:'beyond-os';
    $activityType=strtolower(trim((string)preg_replace('/[^a-z0-9-]+/i','-',$activityType),'-'))?:'completion';
    $idempotency=sprintf('reward:v1:u%d:%s:%s:%s',$userId,substr($appSlug,0,28),substr($activityType,0,20),substr(hash('sha256',$activityId),0,24));
    try{
        $pdo=beyond_db();$driver=$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $insertIgnore=static fn(string $sql): string=>$driver==='sqlite'?preg_replace('/^INSERT\s+INTO/i','INSERT OR IGNORE INTO',$sql,1):preg_replace('/^INSERT\s+INTO/i','INSERT IGNORE INTO',$sql,1);
        $pdo->beginTransaction();
        $pdo->prepare($insertIgnore("INSERT INTO beyond_wallets(user_id,balance,currency,status) VALUES(?,0,'BITS','active')"))->execute([$userId]);
        $walletSql='SELECT id,balance,status FROM beyond_wallets WHERE user_id=? LIMIT 1'.($driver==='sqlite'?'':' FOR UPDATE');
        $walletStmt=$pdo->prepare($walletSql);$walletStmt->execute([$userId]);$wallet=$walletStmt->fetch(PDO::FETCH_ASSOC);
        if(!$wallet||($wallet['status']??'active')!=='active')throw new RuntimeException('Wallet is unavailable or not active.');
        $transaction=$pdo->prepare($insertIgnore("INSERT INTO beyond_wallet_transactions(wallet_id,amount,type,app_slug,description,idempotency_key) VALUES (?,?,'credit',?,?,?)"));
        $transaction->execute([(int)$wallet['id'],$amount,$appSlug,substr($description,0,255),$idempotency]);
        if($transaction->rowCount()===1){$pdo->prepare('UPDATE beyond_wallets SET balance=balance+? WHERE id=?')->execute([$amount,(int)$wallet['id']]);$result['awarded']=true;$result['balance']=(float)$wallet['balance']+$amount;$result['message']='+'.$amount.' bit$ earned.';}
        else{$result['balance']=(float)$wallet['balance'];$result['message']='Reward already collected.';}
        $pdo->commit();$result['ok']=true;
        $GLOBALS['beyond_wallet_override']=['balance'=>$result['balance'],'currency'=>'BITS','status'=>'active'];
    }catch(Throwable $exception){if(isset($pdo)&&$pdo instanceof PDO&&$pdo->inTransaction())$pdo->rollBack();error_log('Beyond reward unavailable: '.$exception->getMessage());$result['message']='Learning progress saved; wallet reward will be available to retry.';}
    return $result;
}

function beyond_notification_count(): int {
    if (empty($_SESSION['user_id'])) return 0;
    try { return unread_notification_count(beyond_db(), (int)$_SESSION['user_id']); } catch (Throwable $exception) { return 0; }
}

function beyond_track_app(string $appName): void {
    if (empty($_SESSION['user_id'])) return;
    $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $appName), '-'));
    try {
        $pdo = beyond_db();
        $now = date('Y-m-d H:i:s');
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $sql = 'INSERT INTO connected_apps(user_id,app_slug,permissions_json,last_used_at) VALUES(?,?,?,?) ON CONFLICT(user_id,app_slug) DO UPDATE SET last_used_at=excluded.last_used_at,revoked_at=NULL';
        } else {
            $sql = 'INSERT INTO connected_apps(user_id,app_slug,permissions_json,last_used_at) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE last_used_at=VALUES(last_used_at),revoked_at=NULL';
        }
        $pdo->prepare($sql)->execute([(int)$_SESSION['user_id'], $slug, json_encode(['profile:read','wallet:read']), $now]);
    } catch (Throwable $exception) {
    }
}

function beyond_nav_bootstrap(string $appName, ?array $wallet = null): array {
    $wallet ??= beyond_wallet();
    if (PHP_SAPI !== 'cli' && empty($GLOBALS['beyond_nav_started'])) {
        $GLOBALS['beyond_nav_started'] = true;
        ob_start(static function (string $html) use ($appName, $wallet): string {
            $html = beyond_inject_splash_assets($html);
            if (stripos($html, '<body') === false || str_contains($html, 'id="beyond-os-shell"')) return $html;
            $wallet = $GLOBALS['beyond_wallet_override'] ?? $wallet;
            $icon = beyond_app_icon($appName) ?: beyond_app_icon('Beyond Imagination Technology');
            if ($icon && stripos($html, 'rel="icon"') === false) {
                if (preg_match('/\.svg(?:\?|$)/i', $icon)) {
                    $iconType = 'image/svg+xml';
                } elseif (preg_match('/\.jpe?g(?:\?|$)/i', $icon)) {
                    $iconType = 'image/jpeg';
                } else {
                    $iconType = 'image/webp';
                }
                $tag = '<link rel="icon" type="' . $iconType . '" href="' . e($icon) . '">'
                    . '<link rel="alternate icon" type="image/png" href="' . e(beyond_url('assets/icons/beyond-os-transparent-192.png')) . '">'
                    . '<link rel="apple-touch-icon" href="' . e(beyond_url('assets/icons/beyond-os-transparent-192.png')) . '">';
                $html = preg_replace('/<\/head>/i', $tag . '</head>', $html, 1) ?? $html;
            }
            if (!str_contains($html, 'beyond-theme-default.js')) {
                $themeAssets = '<script src="' . e(beyond_url('assets/js/beyond-theme-default.js?v=20261205-locale')) . '" defer></script>'
                    . '<script src="' . e(beyond_url('assets/js/beyond-locales.js?v=20261205-locale')) . '" defer></script>'
                    . '<link rel="stylesheet" href="' . e(beyond_url('assets/css/beyond-dark-default.css?v=20261204-shell-editions')) . '">';
                $html = preg_replace('/<\/head>/i', $themeAssets . '</head>', $html, 1) ?? $html;
            }
            return preg_replace_callback(
                '/<body[^>]*>/i',
                static fn(array $match): string => $match[0] . beyond_shell_markup($appName, $wallet),
                $html,
                1
            ) ?? $html;
        });
    }
    return $wallet;
}

if (!function_exists('bos_page_end')) {
    function bos_page_end(): void {
        $app = (string)($GLOBALS['bos_page_app'] ?? 'Beyond OS');
        echo '<footer class="bos-legal-footer"><span>' . e($app) . ' · Beyond Imagination Technology</span><nav class="app-legal-links" aria-label="Beyond OS legal information"><a href="' . e(beyond_url('beyond-id/auth/privacy.php')) . '">Privacy</a><a href="' . e(beyond_url('beyond-id/auth/terms.php')) . '">Terms</a><a href="' . e(beyond_url('contact.php')) . '">Contact</a></nav></footer>';
        echo '<script src="' . e(beyond_url('assets/js/pwa-install.js')) . '" defer></script><script src="' . e(beyond_url('assets/js/visitor-analytics.js')) . '" defer></script></body></html>';
    }
}

function beyond_app_bootstrap(string $appName, bool $requireIdentity = true): array {
    if ($requireIdentity) {
        require_beyond_id();
    }
    beyond_track_app($appName);
    $wallet = beyond_wallet();
    header('X-Beyond-OS-Version: 2.4');
    header('X-Beyond-App: ' . preg_replace('/[^A-Za-z0-9 -]/', '', $appName));
    return beyond_nav_bootstrap($appName, $wallet);
}

function beyond_shell_markup(string $appName, array $wallet): string {
    $shellHost = strtolower(preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')) ?? '');
    $idHost = $shellHost === 'beyondimagination.co.technology' || str_ends_with($shellHost, '.beyondimagination.co.technology')
        ? 'https://id.beyondimagination.co.technology'
        : '';
    $idDashboardHref = $idHost !== '' ? $idHost . '/beyond-id/dashboard/' : beyond_url('beyond-id/dashboard/');
    $idLoginHref = $idHost !== '' ? $idHost . '/beyond-id/auth/login.php' : beyond_url('beyond-id/auth/login.php');

    $signedIn = !empty($_SESSION['user_id']);
    $app = e($appName);
    $home = e($shellHost === 'id.beyondimagination.co.technology'
        ? 'https://beyondimagination.co.technology/'
        : beyond_url());
    $homeIcon = '<span class="bos-logo-mark" aria-hidden="true"><img src="' . e(beyond_url('assets/images/bos-logo-mark.svg?v=20261206-5pillars')) . '" alt=""></span>';
    $currentIconPath = beyond_app_icon($appName);
    $currentIcon = $currentIconPath ? '<img class="bos-current-icon" src="' . e($currentIconPath) . '" alt="">' : '';
    $appIdentity = strcasecmp(trim($appName), 'Beyond OS') === 0
        || strcasecmp(trim($appName), 'Beyond Imagination Technology') === 0
        ? ''
        : '<span class="bos-app-label">/</span>' . $currentIcon . '<strong class="bos-app">' . $app . '</strong>';
    $siteNavigation = '';
    if (true) {
        $siteNavItems = [
            ['Web', beyond_url('beyond-browser/'), 'web', [
                ['Beyond Browser', beyond_url('beyond-browser/'), '🌐', 'Browse the web'],
                ['BIT OS', 'https://os.beyondimagination.co.technology/', '💿', 'Explore OS editions'],
                ['Jaguar AI', beyond_url('ai/'), '⚡', 'Chat and create with AI'],
                ['Cloud Desktop', 'https://web.beyondimagination.co.technology/', '☁️', 'Open Beyond Web'],
                ['Hosting', 'https://web.beyondimagination.co.technology/#hosting', '🖥️', 'Web hosting & domains'],
                ['VPN/VPS', 'https://web.beyondimagination.co.technology/vpn.php', '🛡️', 'Encrypted VPN & cloud VPS'],
                ['Cloud Storage', 'https://web.beyondimagination.co.technology/#storage', '💾', 'Encrypted cloud storage'],
            ]],
            ['Play', beyond_url('beyond-tv/'), 'play', [
                ['Beyond TV', beyond_url('beyond-tv/'), '📺', 'Shows and live channels'],
                ['Beyond Games', beyond_url('beyond-games/'), '🎮', 'Play original games'],
                ['Beyond Play', beyond_url('beyond-play/'), '🕹️', 'Your game library'],
                ['Beyond Media', beyond_url('beyond-media/'), '🎬', 'Movies, music & radio'],
                ['Beyond Library', beyond_url('beyond-library/'), '📚', 'Books, comics & archives'],
            ]],
            ['Learn', beyond_url('academy/'), 'learn', [
                ['Beyond Academy', beyond_url('academy/'), '🎓', 'Courses and certificates'],
                ['Coding School', beyond_url('coding-school/'), '💻', 'Build practical skills'],
                ['Beyond French', beyond_url('beyond-french/'), '🇫🇷', 'Language lessons'],
            ]],
            ['Earn', beyond_url('beyond-market/'), 'earn', [
                ['Beyond Market', beyond_url('beyond-market/'), '🛍️', 'Shop and trade in'],
                ['Sell on Beyond', beyond_url('beyond-market/sell.php'), '💼', 'Creator selling'],
                ['Wallet', beyond_url('beyond-id/dashboard/wallet.php'), '💰', 'Your bit$ and rewards'],
            ]],
            ['Live', 'https://phone.beyondimagination.co.technology/', 'live', [
                ['Beyond Phone', 'https://phone.beyondimagination.co.technology/', '📞', 'Calls and mobile service'],
                ['Beyond Messages', beyond_url('beyond-messages/'), '💬', 'Texts and conversations'],
                ['Beyond Health', beyond_url('beyond-health/'), '💚', 'Health and wellbeing'],
                ['Beyond Kitchen', beyond_url('beyond-kitchen/'), '🍽️', 'Food and everyday life'],
            ]],
            ['Protect', 'https://web.beyondimagination.co.technology/vpn.php', 'protect', [
                ['Beyond VPN', 'https://web.beyondimagination.co.technology/vpn.php', '🛡️', 'Private connections'],
                ['Cyber OS', 'https://os.beyondimagination.co.technology/#cyber', '🔐', 'Security tools'],
                ['Sentinel OS', 'https://os.beyondimagination.co.technology/#sentinel', '🏛️', 'Fleet protection'],
            ]],
        ];
        $siteNavLinks = '';
        foreach ($siteNavItems as [$label, $href, $section, $menuItems]) {
            $linkClass = 'bos-site-nav-link bos-site-nav-' . e($section);
            if ($menuItems !== []) {
                $menuId = 'bos-nav-menu-' . e($section);
                $menuLinks = '';
                foreach ($menuItems as [$menuLabel, $menuHref, $menuIcon, $menuDescription]) {
                    $menuLinks .= '<a class="nav-dropdown-item" href="' . e($menuHref) . '" role="menuitem"><span class="nav-item-icon" aria-hidden="true">' . e($menuIcon) . '</span><span class="nav-item-text"><strong>' . e($menuLabel) . '</strong><small>' . e($menuDescription) . '</small></span></a>';
                }
                $link = '<div class="bos-nav-dropdown bos-site-nav-' . e($section) . '" data-section="' . e($section) . '"><div class="bos-nav-heading">'
                    . '<a class="' . $linkClass . '" href="' . e($href) . '" aria-haspopup="true" aria-controls="' . $menuId . '">' . e($label) . '</a>'
                    . '<button class="bos-nav-toggle" type="button" aria-label="Show ' . e($label) . ' links" aria-haspopup="true" aria-controls="' . $menuId . '" aria-expanded="false"><span aria-hidden="true">▾</span></button>'
                    . '</div><div class="bos-nav-menu" id="' . $menuId . '" role="menu" aria-label="' . e($label) . ' links">' . $menuLinks . '</div></div>';
            } else {
                $link = '<a class="' . $linkClass . '" href="' . e($href) . '">' . e($label) . '</a>';
            }
            $siteNavLinks .= $link;
        }
        $siteNavigation = '<button class="bos-sections-toggle" type="button" aria-label="Open sections menu" aria-controls="bos-sections" aria-expanded="false"><span aria-hidden="true">&#9776;</span></button><nav id="bos-sections" class="bos-site-nav" aria-label="Beyond Imagination sections">' . $siteNavLinks . '</nav>';
    }

    if ($signedIn) {
        $emailRaw = (string)($_SESSION['email'] ?? 'Member');
        $nameRaw = trim((string)($_SESSION['name'] ?? '')) ?: strtok($emailRaw, '@');
        $email = e($emailRaw);
        $displayName = e($nameRaw ?: 'Member');
        $avatar = e(strtoupper(substr($nameRaw ?: $emailRaw ?: 'B', 0, 1)));
        $avatarUrl = '';
        try {
            $avatarStmt = beyond_db()->prepare('SELECT avatar FROM profiles WHERE user_id = ? LIMIT 1');
            $avatarStmt->execute([(int)$_SESSION['user_id']]);
            $avatarCandidate = trim((string)($avatarStmt->fetchColumn() ?: ''));
            if ($avatarCandidate !== '' && preg_match('#^(?:https?://|/)#i', $avatarCandidate)) {
                $avatarUrl = e($avatarCandidate);
            }
        } catch (Throwable $exception) {
            $avatarUrl = '';
        }
        $avatarMarkup = $avatarUrl !== ''
            ? '<span class="bos-avatar"><img src="' . $avatarUrl . '" alt=""></span>'
            : '<span class="bos-avatar bos-avatar-default"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M4 22v-2a8 8 0 0 1 16 0v2"/></svg></span>';
        $balance = beyond_format_bits((float)($wallet['balance'] ?? 0));
        $unread = beyond_notification_count();
        $accountActions = '<span class="bos-account-cluster"><a class="bos-icon-action bos-notifications" href="' . e(beyond_url('beyond-id/dashboard/notifications.php')) . '" aria-label="Notifications"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4"/></svg>' . ($unread ? '<span class="bos-badge">' . $unread . '</span>' : '') . '</a>'
            . '<a class="bos-action bos-bits" href="' . e(beyond_url('beyond-id/dashboard/wallet.php')) . '"><i aria-hidden="true">b</i><span>' . $balance . ' bit$</span></a>'
            . '<details class="bos-account"><summary aria-label="Open Beyond ID account menu">' . $avatarMarkup . '<span class="bos-account-name">' . $displayName . '</span><svg class="bos-chevron" viewBox="0 0 16 16" aria-hidden="true"><path d="m4 6 4 4 4-4"/></svg></summary><div class="bos-account-menu"><div class="bos-account-identity">' . $avatarMarkup . '<span><strong>' . $displayName . '</strong><small>' . $email . '</small></span></div><a href="' . e($idDashboardHref) . '">Beyond ID dashboard <span>→</span></a><a href="' . e(beyond_url('beyond-id/dashboard/wallet.php')) . '">Wallet <span>' . $balance . ' bit$</span></a><a class="bos-signout" href="' . e(beyond_url('beyond-id/auth/logout.php')) . '">Sign out</a></div></details></span>';
    } else {
        $balance = beyond_format_bits(0);
        $reqHost = strtolower(preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')) ?? '');
        $shellLoginHref = ($reqHost === 'phone.beyondimagination.co.technology')
            ? 'https://beyondimagination.co.technology/beyond-id/auth/login.php?app=beyond-phone&return=' . rawurlencode('https://phone.beyondimagination.co.technology/')
            : beyond_url('beyond-id/auth/login.php');
        $accountActions = '<span class="bos-account-cluster"><a class="bos-icon-action bos-notifications" href="' . e(beyond_url('beyond-id/dashboard/notifications.php')) . '" aria-label="Notifications"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4"/></svg><span class="bos-badge">0</span></a>'
            . '<a class="bos-action bos-bits" href="' . e(beyond_url('beyond-id/dashboard/wallet.php')) . '"><i aria-hidden="true">b</i><span>' . $balance . ' bit$</span></a>'
            . '<a class="bos-action bos-create" href="' . e($shellLoginHref) . '">Beyond ID</a></span>';
    }

    $localeControl = '<label class="bos-locale" title="Choose language"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3.2 3 14.8 0 18M12 3c-3 3.2-3 14.8 0 18"/></svg><span class="bos-sr-only">Language</span><select class="bos-locale-picker" aria-label="Choose language"><option value="en">English</option><option value="fr">Français</option><option value="ht">Kreyòl</option><option value="es">Español</option><option value="de">Deutsch</option><option value="pt">Português</option><option value="zh">中文</option><option value="ja">日本語</option></select></label>';
    $themeControl = '<button class="theme-toggle bos-theme-toggle" type="button" aria-label="Switch theme" title="Switch theme">🧊</button>';
    $navTools = '<span class="bos-tool-cluster bos-tool-cluster-direct">' . $localeControl . $themeControl . '</span>'
        . '<details class="bos-utility-menu"><summary aria-label="Open display preferences" title="Display preferences"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/></svg></summary><div class="bos-tool-cluster">' . $localeControl . $themeControl . '</div></details>';
    $searchAction = '<div class="bos-search-wrap" id="bosSearchWrap">'
        . '<form class="bos-search-form" action="' . e(beyond_url('beyond-apps/')) . '" method="get" role="search">'
        . '<div class="bos-search-pill">'
        . '<svg class="bos-search-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>'
        . '<input class="bos-search-input" id="bosSearchInput" type="search" name="q" placeholder="Search Beyond..." autocomplete="off" spellcheck="false" aria-label="Search Beyond apps or ask Jaguar Runtime">'
        . '<kbd class="bos-search-kbd" title="Press / to search" aria-hidden="true">/</kbd>'
        . '</div>'
        . '<div class="bos-search-dropdown" id="bosSearchDropdown" role="listbox" aria-label="Search suggestions" hidden></div>'
        . '</form>'
        . '</div>';
    $appStoreAction = '<a class="bos-action bos-app-store" href="' . e(beyond_url('beyond-apps/')) . '" title="Beyond Apps" aria-label="Beyond Apps"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/></svg><span class="bos-app-store-label">Beyond Apps</span><b aria-hidden="true">→</b></a>';

    return '<style>
@import url("https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&display=swap");
#beyond-os-shell{position:relative;top:auto;z-index:100;min-height:64px;padding:max(9px,env(safe-area-inset-top)) 16px 9px;background:rgba(7,8,16,.9);color:#fff;border-bottom:1px solid rgba(255,255,255,.12);backdrop-filter:blur(24px) saturate(1.3);font:600 13px/1.3 "Space Grotesk",Inter,system-ui,sans-serif;box-shadow:0 10px 35px rgba(0,0,0,.18)}
#beyond-os-shell *{box-sizing:border-box}#beyond-os-shell a{color:inherit;text-decoration:none}
.bos-development-notice{position:relative;z-index:99;display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:6px 10px;min-height:38px;padding:8px 16px;border-bottom:1px solid rgba(251,191,36,.3);background:linear-gradient(90deg,rgba(251,191,36,.1),rgba(245,158,11,.17),rgba(251,191,36,.1));color:#fde68a;font:600 12px/1.4 "Space Grotesk",Inter,system-ui,sans-serif;text-align:center}
.bos-development-notice strong{color:#fff1b8;font-weight:800}
.bos-development-icon{flex:0 0 auto;font-size:13px}
.bos-beta-countdown{display:inline-flex;align-items:center;gap:4px;padding:2px 8px;border-radius:999px;border:1px solid rgba(251,191,36,.38);background:rgba(251,191,36,.14);color:#fff1b8;font-size:11px;font-weight:700;font-variant-numeric:tabular-nums;white-space:nowrap}
html[data-theme="light"] .bos-development-notice{border-color:rgba(180,83,9,.24);background:linear-gradient(90deg,#fffbeb,#fef3c7,#fffbeb);color:#78350f}
html[data-theme="light"] .bos-development-notice strong{color:#7c2d12}
html[data-theme="light"] .bos-beta-countdown{border-color:rgba(180,83,9,.28);background:rgba(245,158,11,.16);color:#7c2d12}
@media(max-width:560px){.bos-development-notice{font-size:11px;padding:8px 12px}}
#beyond-os-shell .bos-row{width:100%;max-width:none;min-width:0;margin:auto;display:flex;align-items:center;gap:12px}
#beyond-os-shell .bos-home{color:#a5b4fc;font-weight:900;letter-spacing:.04em;display:flex;align-items:center;gap:8px;flex:0 0 auto;white-space:nowrap}
#beyond-os-shell .bos-home-label{display:inline-flex;font-size:15px;line-height:1;font-weight:700;letter-spacing:-.045em;background:linear-gradient(100deg,#fff 0 52%,#f05ab8 76%,#9b82ff);background-clip:text;-webkit-background-clip:text;color:transparent}
#beyond-os-shell .bos-site-nav{display:flex;align-items:center;justify-content:flex-start;flex:1 1 0;flex-wrap:nowrap;gap:12px;min-width:0;margin-left:auto;overflow-x:auto;overflow-y:hidden;overscroll-behavior-x:contain;scrollbar-width:thin;scrollbar-color:rgba(190,170,255,.55) transparent}
#beyond-os-shell .bos-site-nav::-webkit-scrollbar{height:3px}
#beyond-os-shell .bos-site-nav::-webkit-scrollbar-thumb{background:rgba(190,170,255,.55);border-radius:3px}
#beyond-os-shell .bos-nav-dropdown{flex:0 0 auto}
#beyond-os-shell .bos-nav-heading{display:flex;align-items:center}
#beyond-os-shell .bos-site-nav-link{flex:0 0 auto;padding:8px 3px;color:#eef0ff!important;font-size:11px;font-weight:800;white-space:nowrap;text-decoration:underline!important;text-decoration-color:var(--bos-site-nav-underline,#a78bfa)!important;text-decoration-thickness:2px!important;text-underline-offset:5px!important;text-decoration-skip-ink:auto}
#beyond-os-shell .bos-site-nav-link:hover,#beyond-os-shell .bos-site-nav-link:focus-visible{color:#fff!important;text-decoration-thickness:3px!important}
#beyond-os-shell .bos-nav-toggle{display:inline-grid;width:20px;height:30px;place-items:center;padding:0;border:0;background:transparent;color:var(--bos-site-nav-underline,#a78bfa);font:700 11px/1 "Space Grotesk",Inter,system-ui,sans-serif;cursor:pointer}
#beyond-os-shell .bos-nav-toggle:hover,#beyond-os-shell .bos-nav-toggle:focus-visible{color:#fff}
#beyond-os-shell .bos-nav-toggle:focus-visible{outline:2px solid #fff;outline-offset:1px;border-radius:4px}
#beyond-os-shell .bos-nav-menu{position:absolute;top:100%;left:0;z-index:1001;display:none;width:min(310px,calc(100vw - 24px));max-height:min(65vh,480px);overflow-y:auto;padding:7px;border:1px solid rgba(255,255,255,.16);border-radius:14px;background:rgba(12,13,25,.98);color:#fff;box-shadow:0 18px 45px rgba(0,0,0,.5);backdrop-filter:blur(20px);flex-direction:column;gap:3px}
#beyond-os-shell .bos-nav-menu:before{content:"";position:absolute;top:-7px;left:0;right:0;height:8px}
#beyond-os-shell .bos-nav-dropdown.is-open .bos-nav-menu{display:flex}
@media(hover:hover){#beyond-os-shell .bos-nav-dropdown:hover .bos-nav-menu{display:flex}}
#beyond-os-shell .bos-nav-menu .nav-dropdown-item{display:flex;align-items:center;gap:10px;padding:9px 10px;border:1px solid transparent;border-radius:9px;color:#fff;text-decoration:none}
#beyond-os-shell .bos-nav-menu .nav-dropdown-item:hover,#beyond-os-shell .bos-nav-menu .nav-dropdown-item:focus-visible{background:rgba(148,115,255,.18);border-color:rgba(190,170,255,.3);transform:translateX(2px)}
#beyond-os-shell .bos-nav-menu .nav-item-icon{flex:0 0 24px;text-align:center;font-size:17px}
#beyond-os-shell .bos-nav-menu .nav-item-text{display:flex;min-width:0;flex-direction:column;gap:2px}
#beyond-os-shell .bos-nav-menu .nav-item-text strong{color:#fff!important;font-size:11px;line-height:1.25}
#beyond-os-shell .bos-nav-menu .nav-item-text small{color:rgba(255,255,255,.75)!important;font-size:10px;line-height:1.3}
#beyond-os-shell .bos-site-nav-phone{--bos-site-nav-underline:#ef4444}
#beyond-os-shell .bos-site-nav-academy{--bos-site-nav-underline:#ffd16b}
#beyond-os-shell .bos-site-nav-tv{--bos-site-nav-underline:#f2469d}
#beyond-os-shell .bos-site-nav-games{--bos-site-nav-underline:#a855f7}
#beyond-os-shell .bos-site-nav-vpn{--bos-site-nav-underline:#86e9ca}
#beyond-os-shell .bos-site-nav-ai{--bos-site-nav-underline:#fbbf24}
#beyond-os-shell .bos-site-nav-os{--bos-site-nav-underline:#83a7ff}
#beyond-os-shell .bos-site-nav-market{--bos-site-nav-underline:#448cff}
#beyond-os-shell .bos-site-nav-news{--bos-site-nav-underline:#51db78}
#beyond-os-shell .bos-site-nav-web{--bos-site-nav-underline:#83a7ff}
#beyond-os-shell .bos-site-nav-play{--bos-site-nav-underline:#f2469d}
#beyond-os-shell .bos-site-nav-learn{--bos-site-nav-underline:#ffd16b}
#beyond-os-shell .bos-site-nav-earn{--bos-site-nav-underline:#448cff}
#beyond-os-shell .bos-site-nav-live{--bos-site-nav-underline:#51db78}
#beyond-os-shell .bos-site-nav-protect{--bos-site-nav-underline:#a78bfa}
html[data-theme="light"] #beyond-os-shell .bos-site-nav-link{color:#172554!important}
html[data-theme="light"] #beyond-os-shell .bos-site-nav-link:hover,html[data-theme="light"] #beyond-os-shell .bos-site-nav-link:focus-visible{color:#1d4ed8!important}
html[data-theme="light"] #beyond-os-shell .bos-site-nav-web{--bos-site-nav-underline:#1d4ed8}
html[data-theme="light"] #beyond-os-shell .bos-site-nav-play{--bos-site-nav-underline:#be185d}
html[data-theme="light"] #beyond-os-shell .bos-site-nav-learn{--bos-site-nav-underline:#92400e}
html[data-theme="light"] #beyond-os-shell .bos-site-nav-earn{--bos-site-nav-underline:#1e40af}
html[data-theme="light"] #beyond-os-shell .bos-site-nav-live{--bos-site-nav-underline:#166534}
html[data-theme="light"] #beyond-os-shell .bos-site-nav-protect{--bos-site-nav-underline:#6d28d9}
#beyond-os-shell .bos-home img,#beyond-os-shell .bos-current-icon{width:30px;height:30px;border-radius:99px;object-fit:cover;border:1px solid rgba(255,255,255,.18)}
#beyond-os-shell .bos-logo-mark{position:relative;display:grid;place-items:center;width:38px;height:38px;flex:0 0 38px;min-width:38px;overflow:visible;background:transparent!important;border:none!important;box-shadow:none!important}
#beyond-os-shell .bos-logo-mark img{display:block;width:36px;height:36px;border:0;border-radius:0;object-fit:contain;filter:drop-shadow(0 0 10px rgba(154,109,255,.45))}
#beyond-os-shell .bos-app{white-space:nowrap;flex-shrink:0}
#beyond-os-shell .bos-actions{min-width:0;margin-left:auto;display:flex;align-items:center;gap:8px;flex-shrink:0}
#beyond-os-shell .bos-site-nav + .bos-actions{margin-left:8px}
#beyond-os-shell .bos-action{min-height:40px;display:flex;align-items:center;gap:7px;padding:8px 12px;border:1px solid rgba(255,255,255,.13);border-radius:999px;background:rgba(255,255,255,.055);color:#fff;font:700 12px/1 "Space Grotesk",Inter,system-ui,sans-serif;letter-spacing:-.015em;transition:transform .2s ease,border-color .2s ease,background .2s ease}
#beyond-os-shell .bos-action:hover,#beyond-os-shell .bos-action:focus-visible{transform:translateY(-1px);border-color:rgba(190,170,255,.48);background:rgba(255,255,255,.1)}
#beyond-os-shell .bos-search-wrap{position:relative;flex:0 1 175px;min-width:110px;width:175px;transition:width .25s ease}
#beyond-os-shell .bos-search-wrap:focus-within{width:220px}
#beyond-os-shell .bos-search-form{position:relative;width:100%;margin:0;padding:0}
#beyond-os-shell .bos-search-pill{position:relative;min-height:40px;display:flex;align-items:center;gap:7px;padding:0 12px;border:1px solid rgba(255,255,255,.16);border-radius:999px;background:rgba(255,255,255,.055);background-image:linear-gradient(165deg,rgba(255,255,255,.14),rgba(255,255,255,.02) 44%,rgba(0,0,0,.16));color:#fff;box-shadow:inset 0 1px rgba(255,255,255,.24),inset 0 -3px 5px rgba(2,3,12,.32),0 5px 0 rgba(2,3,12,.28),0 12px 22px rgba(0,0,0,.2);transition:border-color .2s ease,box-shadow .2s ease,background .2s ease,transform .2s ease}
#beyond-os-shell .bos-search-pill:hover{border-color:rgba(190,170,255,.45);background:rgba(255,255,255,.08);transform:translateY(-1px);box-shadow:inset 0 1px rgba(255,255,255,.35),inset 0 -2px 4px rgba(2,3,12,.24),0 7px 0 rgba(2,3,12,.22),0 16px 26px rgba(75,58,181,.28)}
#beyond-os-shell .bos-search-pill:focus-within{border-color:rgba(190,170,255,.75);background:rgba(255,255,255,.1);box-shadow:inset 0 1px rgba(255,255,255,.4),0 0 16px rgba(168,130,255,.35),0 6px 0 rgba(2,3,12,.25)}
#beyond-os-shell .bos-search-icon{width:15px;height:15px;flex:0 0 15px;fill:none;stroke:currentColor;stroke-width:2.2;stroke-linecap:round;stroke-linejoin:round;color:#c7bdfa;pointer-events:none}
#beyond-os-shell .bos-search-input{width:100%;height:38px;padding:0;border:none;outline:none;background:transparent;color:#fff;font:600 12px/1 "Space Grotesk",Inter,system-ui,sans-serif;letter-spacing:-.01em}
#beyond-os-shell .bos-search-input::placeholder{color:rgba(255,255,255,.5);font-weight:500}
#beyond-os-shell .bos-search-input::-webkit-search-cancel-button{cursor:pointer;filter:invert(1) opacity(0.6)}
#beyond-os-shell .bos-search-kbd{display:inline-grid;place-items:center;min-width:18px;height:18px;padding:0 4px;border:1px solid rgba(255,255,255,.2);border-radius:4px;background:rgba(255,255,255,.08);color:rgba(255,255,255,.6);font:700 10px/1 monospace;pointer-events:none;user-select:none}
#beyond-os-shell .bos-search-wrap:focus-within .bos-search-kbd{display:none}
#beyond-os-shell .bos-search-dropdown{position:absolute;left:0;right:0;top:calc(100% + 8px);z-index:1002;max-height:360px;overflow-y:auto;overscroll-behavior:contain;padding:7px;border:1px solid rgba(255,255,255,.16);border-radius:16px;background:rgba(12,13,25,.97);backdrop-filter:blur(24px);box-shadow:0 24px 60px rgba(0,0,0,.6);scrollbar-width:thin}
#beyond-os-shell .bos-search-dropdown[hidden]{display:none!important}
#beyond-os-shell .bos-search-group-title{padding:7px 9px 4px;font-size:9.5px;font-weight:800;letter-spacing:.12em;text-transform:uppercase;color:rgba(255,255,255,.45)}
#beyond-os-shell .bos-search-item{display:flex;align-items:center;gap:10px;padding:8px 10px;border-radius:10px;color:#fff;text-decoration:none;cursor:pointer;font-size:12px;transition:background .15s ease,color .15s ease}
#beyond-os-shell .bos-search-item-title,#beyond-os-shell .bos-search-footer,#beyond-os-shell .bos-account-menu>a{text-decoration:underline;text-decoration-color:#a78bfa;text-decoration-thickness:1px;text-underline-offset:3px;text-decoration-skip-ink:auto}
#beyond-os-shell .bos-search-item:hover,#beyond-os-shell .bos-search-item.is-selected{background:rgba(148,115,255,.18);color:#fff}
#beyond-os-shell .bos-search-item-icon{display:inline-grid;place-items:center;width:24px;height:24px;border-radius:6px;background:rgba(255,255,255,.07);font-size:13px;flex:0 0 24px}
#beyond-os-shell .bos-search-item-info{display:flex;flex-direction:column;min-width:0;flex:1 1 auto}
#beyond-os-shell .bos-search-item-title{font-weight:700;line-height:1.2;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
#beyond-os-shell .bos-search-item-sub{font-size:10px;line-height:1.2;color:rgba(255,255,255,.55);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:2px}
#beyond-os-shell .bos-search-item-arrow{font-size:12px;color:rgba(255,255,255,.35);flex:0 0 auto;transition:transform .15s ease}
#beyond-os-shell .bos-search-item:hover .bos-search-item-arrow,#beyond-os-shell .bos-search-item.is-selected .bos-search-item-arrow{color:#fff;transform:translateX(2px)}
#beyond-os-shell .bos-search-footer{margin-top:5px;padding:8px 10px 5px;border-top:1px solid rgba(255,255,255,.08);font-size:10.5px;color:#a5b4fc;display:flex;align-items:center;justify-content:space-between;text-decoration:none}
#beyond-os-shell .bos-search-footer:hover{color:#c4b5fd}
#beyond-os-shell .bos-app-store{position:relative;isolation:isolate;min-height:42px;padding:0 16px;background:linear-gradient(105deg,#526dff 0%,#8658f6 48%,#e950aa 100%);border-color:rgba(255,255,255,.2);font-weight:700;box-shadow:0 10px 28px rgba(94,72,255,.32),inset 0 1px rgba(255,255,255,.25);overflow:hidden}#beyond-os-shell .bos-app-store:before{content:"";position:absolute;z-index:-1;inset:-80% 45% -80% -20%;background:linear-gradient(100deg,transparent,rgba(255,255,255,.24),transparent);transform:skewX(-18deg)}#beyond-os-shell .bos-app-store:hover:before{animation:bos-app-shine .8s ease forwards}@keyframes bos-app-shine{to{transform:translateX(220%) skewX(-18deg)}}#beyond-os-shell .bos-app-store svg{width:17px;height:17px;fill:none;stroke:currentColor;stroke-width:1.7}#beyond-os-shell .bos-app-store b{font-size:14px}#beyond-os-shell .bos-app-store-label{display:inline-block;white-space:nowrap}

#beyond-os-shell .bos-create{background:linear-gradient(100deg,#586cff,#ef4897);border-color:rgba(255,255,255,.15)}#beyond-os-shell .bos-bits{color:#ffe17a;background:rgba(255,198,54,.07);border-color:rgba(255,216,122,.18)}#beyond-os-shell .bos-bits i{display:grid;width:20px;height:20px;place-items:center;border-radius:50%;background:linear-gradient(145deg,#ffe68a,#c98913);color:#352100;font:800 11px/1 Georgia,serif;box-shadow:0 0 14px rgba(255,197,58,.22)}
html[data-theme="sunset"] #beyond-os-shell{background:rgba(57,20,47,.95);border-color:rgba(255,204,176,.2)}html[data-theme="sunset"] #beyond-os-shell .bos-action,html[data-theme="sunset"] #beyond-os-shell .bos-locale,html[data-theme="sunset"] #beyond-os-shell .bos-theme-toggle{background:rgba(112,43,76,.46);border-color:rgba(255,208,180,.25)}html[data-theme="sunset"] #beyond-os-shell .bos-search-pill{background:rgba(112,43,76,.46);border-color:rgba(255,208,180,.25)}html[data-theme="sunset"] #beyond-os-shell .bos-search-icon{color:#ff8a62}html[data-theme="sunset"] #beyond-os-shell .bos-search-dropdown{background:rgba(45,16,38,.97);border-color:rgba(255,138,98,.3)}html[data-theme="sunset"] #beyond-os-shell .bos-search-item:hover,html[data-theme="sunset"] #beyond-os-shell .bos-search-item.is-selected{background:rgba(255,138,98,.18);color:#ffe4dd}html[data-theme="sunset"] #beyond-os-shell .bos-search-footer{color:#ff8a62}html[data-theme="sunset"] #beyond-os-shell .bos-app-store{background:linear-gradient(110deg,#ff8a62,#a83e81);box-shadow:0 8px 24px rgba(255,108,92,.25)}
html[data-theme="fall"] #beyond-os-shell{background:rgba(47,25,16,.95);border-color:rgba(242,184,75,.2)}html[data-theme="fall"] #beyond-os-shell .bos-home-label{background:linear-gradient(100deg,#fff0cf 0%,#ffb257 58%,#f16b37 100%);background-clip:text;-webkit-background-clip:text;color:transparent}html[data-theme="fall"] #beyond-os-shell .bos-logo-mark{background:transparent!important;border:none!important;box-shadow:none!important}html[data-theme="fall"] #beyond-os-shell .bos-logo-mark img{filter:sepia(.7) saturate(1.8) hue-rotate(330deg) brightness(1.1) drop-shadow(0 0 8px rgba(255,150,50,.7))!important}
html[data-theme="winter"] #beyond-os-shell .bos-logo-mark img{filter:saturate(1.5) hue-rotate(-65deg) brightness(1.1) drop-shadow(0 0 8px rgba(56,189,248,.75))!important}
html[data-theme="winter"] #beyond-os-shell{background:rgba(12,26,48,.94);border-color:rgba(56,189,248,.22)}html[data-theme="winter"] #beyond-os-shell .bos-action,html[data-theme="winter"] #beyond-os-shell .bos-search-pill{background:rgba(20,42,74,.52);border-color:rgba(125,211,252,.24)}html[data-theme="winter"] #beyond-os-shell .bos-search-icon{color:#38bdf8}html[data-theme="winter"] #beyond-os-shell .bos-search-dropdown{background:rgba(10,22,40,.97);border-color:rgba(56,189,248,.28)}
html[data-theme="forest"] #beyond-os-shell .bos-logo-mark img{filter:saturate(1.6) hue-rotate(-130deg) brightness(1.05) drop-shadow(0 0 8px rgba(52,211,153,.7))!important}
html[data-theme="forest"] #beyond-os-shell{background:rgba(16,28,22,.94);border-color:rgba(114,198,140,.22)}html[data-theme="forest"] #beyond-os-shell .bos-action,html[data-theme="forest"] #beyond-os-shell .bos-search-pill{background:rgba(26,43,33,.55);border-color:rgba(114,198,140,.24)}html[data-theme="forest"] #beyond-os-shell .bos-search-icon{color:#72c68c}html[data-theme="forest"] #beyond-os-shell .bos-search-dropdown{background:rgba(12,22,17,.97);border-color:rgba(114,198,140,.28)}
html[data-theme="ocean"] #beyond-os-shell .bos-logo-mark img{filter:saturate(1.55) hue-rotate(-85deg) brightness(1.05) drop-shadow(0 0 8px rgba(35,181,211,.7))!important}
html[data-theme="ocean"] #beyond-os-shell{background:rgba(7,30,46,.94);border-color:rgba(96,225,194,.22)}html[data-theme="ocean"] #beyond-os-shell .bos-action,html[data-theme="ocean"] #beyond-os-shell .bos-search-pill{background:rgba(13,48,68,.55);border-color:rgba(96,225,194,.24)}html[data-theme="ocean"] #beyond-os-shell .bos-search-icon{color:#60e1c2}html[data-theme="ocean"] #beyond-os-shell .bos-search-dropdown{background:rgba(6,24,38,.97);border-color:rgba(35,181,211,.3)}
html[data-theme="sunset"] #beyond-os-shell .bos-logo-mark img{filter:saturate(1.65) hue-rotate(65deg) brightness(1.05) drop-shadow(0 0 8px rgba(255,111,97,.7))!important}
html[data-theme="dark"] #beyond-os-shell .bos-logo-mark img{filter:saturate(1.35) hue-rotate(0deg) drop-shadow(0 0 8px rgba(139,92,246,.7))!important}
html[data-theme="light"] #beyond-os-shell .bos-logo-mark img{filter:saturate(1.35) hue-rotate(-15deg) drop-shadow(0 0 6px rgba(99,78,255,.5))!important}html[data-theme="fall"] #beyond-os-shell .bos-action{background:rgba(102,52,28,.46);border-color:rgba(241,174,84,.25)}html[data-theme="fall"] #beyond-os-shell .bos-locale,html[data-theme="fall"] #beyond-os-shell .bos-theme-toggle{background:transparent;border:0;color:#fce7d2}html[data-theme="fall"] #beyond-os-shell .bos-search-pill{background:rgba(102,52,28,.46);border-color:rgba(241,174,84,.25)}html[data-theme="fall"] #beyond-os-shell .bos-search-icon{color:#f1b344}html[data-theme="fall"] #beyond-os-shell .bos-search-pill:hover,html[data-theme="fall"] #beyond-os-shell .bos-search-pill:focus-within{border-color:rgba(241,174,84,.55);box-shadow:0 0 16px rgba(232,131,39,.32),inset 0 1px rgba(255,255,255,.3)}html[data-theme="fall"] #beyond-os-shell .bos-search-dropdown{background:rgba(38,18,12,.97);border-color:rgba(241,174,84,.3)}html[data-theme="fall"] #beyond-os-shell .bos-search-item:hover,html[data-theme="fall"] #beyond-os-shell .bos-search-item.is-selected{background:rgba(232,131,39,.2);color:#ffe6cf}html[data-theme="fall"] #beyond-os-shell .bos-search-footer{color:#f1b344}html[data-theme="fall"] #beyond-os-shell .bos-app-store{background:linear-gradient(110deg,#d8562c,#e88327 57%,#f1b344);box-shadow:0 8px 24px rgba(201,83,30,.28)}
html[data-theme="light"] #beyond-os-shell{background:rgba(255,255,255,.94);color:#0f172a;border-color:rgba(30,40,75,.15);box-shadow:0 10px 30px rgba(45,55,90,.08)}html[data-theme="light"] #beyond-os-shell .bos-home{color:#4338ca}html[data-theme="light"] #beyond-os-shell .bos-home-label{background:linear-gradient(100deg,#1e1b4b 0 52%,#c026d3 76%,#4f46e5);background-clip:text;-webkit-background-clip:text;color:transparent}html[data-theme="light"] #beyond-os-shell .bos-action{background:rgba(15,23,42,.05);border-color:rgba(30,40,75,.16);color:#0f172a}html[data-theme="light"] #beyond-os-shell .bos-action:hover{background:rgba(15,23,42,.1);border-color:rgba(67,56,202,.4)}html[data-theme="light"] #beyond-os-shell .bos-search-pill{background:rgba(15,23,42,.05);border-color:rgba(30,40,75,.16);color:#0f172a;box-shadow:inset 0 1px rgba(255,255,255,.8),0 2px 6px rgba(0,0,0,.04)}html[data-theme="light"] #beyond-os-shell .bos-search-icon{color:#4f46e5}html[data-theme="light"] #beyond-os-shell .bos-search-input{color:#0f172a}html[data-theme="light"] #beyond-os-shell .bos-search-input::placeholder{color:#64748b}html[data-theme="light"] #beyond-os-shell .bos-search-kbd{border-color:rgba(30,40,75,.15);background:rgba(15,23,42,.07);color:#64748b}html[data-theme="light"] #beyond-os-shell .bos-search-dropdown{background:#ffffff;border-color:rgba(30,40,75,.16);box-shadow:0 20px 60px rgba(0,0,0,.15);color:#0f172a}html[data-theme="light"] #beyond-os-shell .bos-search-group-title{color:#94a3b8}html[data-theme="light"] #beyond-os-shell .bos-search-item{color:#0f172a}html[data-theme="light"] #beyond-os-shell .bos-search-item:hover,html[data-theme="light"] #beyond-os-shell .bos-search-item.is-selected{background:rgba(79,70,229,.08);color:#4338ca}html[data-theme="light"] #beyond-os-shell .bos-search-item-sub{color:#64748b}html[data-theme="light"] #beyond-os-shell .bos-search-item-arrow{color:#94a3b8}html[data-theme="light"] #beyond-os-shell .bos-search-footer{border-top-color:rgba(30,40,75,.1);color:#4338ca}html[data-theme="light"] #beyond-os-shell .bos-locale,html[data-theme="light"] #beyond-os-shell .bos-theme-toggle{color:#0f172a}html[data-theme="light"] #beyond-os-shell .bos-tool-cluster,html[data-theme="light"] #beyond-os-shell .bos-account-cluster{border-color:rgba(30,40,75,.14);background:rgba(15,23,42,.04)}html[data-theme="light"] #beyond-os-shell .bos-icon-action{color:#0f172a}html[data-theme="light"] #beyond-os-shell .bos-account summary{color:#0f172a}html[data-theme="light"] #beyond-os-shell .bos-account-menu{background:#ffffff;border-color:rgba(30,40,75,.16);box-shadow:0 20px 60px rgba(0,0,0,.15);color:#0f172a}html[data-theme="light"] #beyond-os-shell .bos-account-identity{border-color:rgba(30,40,75,.1)}html[data-theme="light"] #beyond-os-shell .bos-account-identity small{color:#475569}html[data-theme="light"] #beyond-os-shell .bos-account-menu>a{color:#0f172a}html[data-theme="light"] #beyond-os-shell .bos-account-menu>a:hover{background:rgba(15,23,42,.05)}html[data-theme="light"] #beyond-os-shell .bos-bits{color:#854d0e;background:rgba(245,158,11,.12);border-color:rgba(217,119,6,.28)}
#beyond-os-shell .bos-tool-cluster,#beyond-os-shell .bos-account-cluster{display:flex;align-items:center;gap:4px;padding:3px;border:1px solid rgba(255,255,255,.1);border-radius:999px;background:rgba(255,255,255,.035);box-shadow:inset 0 1px rgba(255,255,255,.04)}#beyond-os-shell .bos-utility-menu{display:none}
#beyond-os-shell .bos-icon-action{position:relative;display:grid;width:38px;height:38px;place-items:center;border-radius:50%;color:#e9ebf5;transition:background .2s ease,color .2s ease}#beyond-os-shell .bos-icon-action:hover,#beyond-os-shell .bos-icon-action:focus-visible{background:rgba(255,255,255,.1);color:#fff}#beyond-os-shell .bos-icon-action svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
#beyond-os-shell .bos-avatar{width:36px;height:36px;border-radius:50%;display:grid;place-items:center;overflow:hidden;background:linear-gradient(135deg,#5b8cff,#e9449f);font-weight:900;flex:0 0 36px;border:1px solid rgba(210,197,255,.65);box-shadow:0 0 0 3px rgba(123,91,255,.12),0 7px 18px rgba(0,0,0,.24)}#beyond-os-shell .bos-avatar img{display:block;width:100%;height:100%;object-fit:cover;border:0;border-radius:50%}.bos-badge{position:absolute;right:-1px;top:-2px;display:inline-grid;place-items:center;min-width:17px;height:17px;padding:0 4px;border:2px solid #0b0c15;border-radius:999px;background:#ff4676;color:#fff;font-size:9px;font-weight:800}
#beyond-os-shell .bos-locale,#beyond-os-shell .bos-theme-toggle{position:relative;z-index:2;width:36px;height:36px;flex:0 0 36px;display:grid;place-items:center;padding:0;border:0;border-radius:50%;background:transparent;color:#e9ebf5;cursor:pointer;touch-action:manipulation;pointer-events:auto;font:600 15px/1 system-ui,sans-serif}#beyond-os-shell .bos-locale:hover,#beyond-os-shell .bos-theme-toggle:hover{background:rgba(255,255,255,.09);color:#fff}#beyond-os-shell .bos-locale>svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round}
#beyond-os-shell .bos-locale select{position:absolute;inset:0;width:100%;height:100%;opacity:0;cursor:pointer}#beyond-os-shell .bos-sr-only{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0)}
#beyond-os-shell .bos-account{position:relative}#beyond-os-shell .bos-account summary{display:flex;align-items:center;gap:8px;min-height:40px;padding:2px 8px 2px 2px;border-radius:999px;cursor:pointer;list-style:none}#beyond-os-shell .bos-account summary::-webkit-details-marker{display:none}#beyond-os-shell .bos-account summary:hover{background:rgba(255,255,255,.07)}#beyond-os-shell .bos-account-name{max-width:94px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:11px;font-weight:700}#beyond-os-shell .bos-chevron{width:13px;height:13px;fill:none;stroke:currentColor;stroke-width:1.8;transition:transform .2s ease}#beyond-os-shell .bos-account[open] .bos-chevron{transform:rotate(180deg)}
#beyond-os-shell .bos-account-menu{position:absolute;right:0;top:48px;z-index:1000;width:250px;padding:9px;border:1px solid rgba(255,255,255,.14);border-radius:20px;background:rgba(12,13,25,.97);backdrop-filter:blur(24px);box-shadow:0 24px 70px rgba(0,0,0,.52)}#beyond-os-shell .bos-account-identity{display:flex;align-items:center;gap:11px;padding:9px 9px 13px;margin-bottom:5px;border-bottom:1px solid rgba(255,255,255,.09)}#beyond-os-shell .bos-account-identity span:last-child{min-width:0}#beyond-os-shell .bos-account-identity strong,#beyond-os-shell .bos-account-identity small{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}#beyond-os-shell .bos-account-identity small{margin-top:3px;color:#969eb4;font-size:10px}#beyond-os-shell .bos-account-menu>a{display:flex;align-items:center;justify-content:space-between;padding:10px 11px;border-radius:11px;font-size:11px}#beyond-os-shell .bos-account-menu>a:hover{background:rgba(255,255,255,.07)}#beyond-os-shell .bos-account-menu .bos-signout{margin-top:5px;color:#ff9bb3;border-top:1px solid rgba(255,255,255,.08);border-radius:0 0 11px 11px}
@media(max-width:1320px){#beyond-os-shell .bos-home-label{display:none}}
@media(max-width:1180px){#beyond-os-shell .bos-row{gap:6px}#beyond-os-shell .bos-site-nav{gap:4px}#beyond-os-shell .bos-site-nav-link{font-size:10px;padding-left:2px;padding-right:2px}#beyond-os-shell .bos-actions{gap:5px}#beyond-os-shell .bos-search-wrap{width:140px}#beyond-os-shell .bos-search-wrap:focus-within{width:170px}#beyond-os-shell .bos-app-store{padding-left:9px;padding-right:9px}}
@media(max-width:920px){#beyond-os-shell .bos-account-name,#beyond-os-shell .bos-app-store b{display:none}#beyond-os-shell .bos-search-wrap{width:110px}#beyond-os-shell .bos-search-wrap:focus-within{width:145px}#beyond-os-shell .bos-site-nav{gap:3px}#beyond-os-shell .bos-site-nav-link{font-size:9px}}
@media(max-width:760px){#beyond-os-shell{width:100%;max-width:100vw;padding-left:7px;padding-right:7px}#beyond-os-shell .bos-row{gap:5px}#beyond-os-shell .bos-home-label,#beyond-os-shell .bos-app-label,#beyond-os-shell .bos-app{display:none}#beyond-os-shell .bos-current-icon{display:block;flex:0 0 30px}#beyond-os-shell .bos-action{min-height:38px;padding:6px 8px}#beyond-os-shell .bos-actions{gap:5px}#beyond-os-shell .bos-app-store{width:auto;padding:6px 12px;justify-content:center}#beyond-os-shell .bos-app-store-label{display:inline;font-size:12px}#beyond-os-shell .bos-account summary{padding-right:2px}#beyond-os-shell .bos-search-wrap{width:38px;transition:width .2s ease}#beyond-os-shell .bos-search-wrap.is-expanded,#beyond-os-shell .bos-search-wrap:focus-within{width:160px}#beyond-os-shell .bos-search-pill{min-height:38px;padding:0 10px;justify-content:center}#beyond-os-shell .bos-search-input{width:0;opacity:0;transition:width .2s ease,opacity .2s ease}#beyond-os-shell .bos-search-wrap.is-expanded .bos-search-input,#beyond-os-shell .bos-search-wrap:focus-within .bos-search-input{width:100%;opacity:1}#beyond-os-shell .bos-search-kbd{display:none}#beyond-os-shell .bos-search-dropdown{width:260px;right:0;left:auto}#beyond-os-shell .bos-site-nav{order:3;flex:1 0 100%;flex-wrap:wrap;justify-content:flex-start;overflow:visible;padding:2px 2px 4px}#beyond-os-shell .bos-site-nav-link{font-size:11px;padding:8px 5px}}
@media(max-width:560px){#beyond-os-shell .bos-home,#beyond-os-shell .bos-action{min-height:44px}#beyond-os-shell .bos-tool-cluster-direct{display:none}#beyond-os-shell .bos-utility-menu{position:relative;display:block}#beyond-os-shell .bos-utility-menu summary{display:grid;width:44px;height:44px;place-items:center;border:1px solid rgba(255,255,255,.16);border-radius:50%;background:rgba(255,255,255,.055);color:#e9ebf5;cursor:pointer;list-style:none}#beyond-os-shell .bos-utility-menu summary::-webkit-details-marker{display:none}#beyond-os-shell .bos-utility-menu summary:hover,#beyond-os-shell .bos-utility-menu summary:focus-visible{background:rgba(255,255,255,.12);color:#fff}#beyond-os-shell .bos-utility-menu summary svg{width:19px;height:19px;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round}#beyond-os-shell .bos-utility-menu>.bos-tool-cluster{position:absolute;right:0;top:50px;display:none;gap:5px;padding:4px;background:rgba(12,13,25,.98);border-color:rgba(255,255,255,.16);box-shadow:0 18px 45px rgba(0,0,0,.42)}#beyond-os-shell .bos-utility-menu[open]>.bos-tool-cluster{display:flex}#beyond-os-shell .bos-utility-menu .bos-locale,#beyond-os-shell .bos-utility-menu .bos-theme-toggle{width:44px;height:44px;flex-basis:44px}}
@media(max-width:520px){#beyond-os-shell .bos-bits{display:none}#beyond-os-shell .bos-tool-cluster,#beyond-os-shell .bos-account-cluster{gap:2px;padding:2px}#beyond-os-shell .bos-search-wrap.is-expanded,#beyond-os-shell .bos-search-wrap:focus-within{width:130px}#beyond-os-shell .bos-search-dropdown{width:min(calc(100vw - 20px),260px);right:-40px}}
@media(max-width:430px){#beyond-os-shell .bos-row{gap:4px}#beyond-os-shell .bos-current-icon{display:none}#beyond-os-shell .bos-home img{width:28px;height:28px}#beyond-os-shell .bos-locale,#beyond-os-shell .bos-theme-toggle{display:grid;width:34px;height:34px;flex-basis:34px}#beyond-os-shell .bos-utility-menu .bos-locale,#beyond-os-shell .bos-utility-menu .bos-theme-toggle{width:44px;height:44px;flex-basis:44px}#beyond-os-shell .bos-app-store{width:auto;min-width:58px;min-height:44px;padding:6px 9px;justify-content:center}#beyond-os-shell .bos-app-store-label{display:inline;font-size:11px}#beyond-os-shell .bos-avatar{width:32px;height:32px;flex-basis:32px}}
@media(max-width:760px){#beyond-os-shell .bos-search-wrap{display:none!important}}
html[data-theme="light"] #beyond-os-shell .bos-utility-menu summary{
  color:#203246;
  background:#eef2f6;
  border-color:#bdc9d5;
}
html[data-theme="light"] #beyond-os-shell .bos-utility-menu>.bos-tool-cluster{
  background:#f7f9fc;
  border-color:#bdc9d5;
}
@media(max-width:760px){#beyond-os-shell .bos-row{flex-wrap:nowrap}#beyond-os-shell .bos-site-nav{order:0;flex:1 1 0%;min-width:0;margin-left:0;flex-wrap:nowrap;justify-content:flex-start;overflow-x:auto;overflow-y:hidden;padding:2px 0 5px;scrollbar-width:none;-ms-overflow-style:none;overscroll-behavior-x:contain}#beyond-os-shell .bos-site-nav::-webkit-scrollbar{display:none}#beyond-os-shell .bos-site-nav+.bos-actions{flex:0 0 auto;margin-left:0}#beyond-os-shell .bos-app-store{width:42px;min-width:42px;padding:6px;justify-content:center}#beyond-os-shell .bos-app-store-label{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%);white-space:nowrap}#beyond-os-shell .bos-nav-menu{position:fixed;top:auto;left:0;right:auto}}
/* Raised, tactile controls for the global top bar. */
#beyond-os-shell .bos-action,#beyond-os-shell .bos-search-pill,#beyond-os-shell .bos-tool-cluster,#beyond-os-shell .bos-account summary{border-color:rgba(255,255,255,.24);box-shadow:inset 0 1px rgba(255,255,255,.28),inset 0 -3px 5px rgba(2,3,12,.32),0 5px 0 rgba(2,3,12,.28),0 12px 22px rgba(0,0,0,.2)}
#beyond-os-shell .bos-action,#beyond-os-shell .bos-account summary{background-image:linear-gradient(165deg,rgba(255,255,255,.14),rgba(255,255,255,.02) 44%,rgba(0,0,0,.16))}
#beyond-os-shell .bos-app-store{box-shadow:inset 0 1px rgba(255,255,255,.38),inset 0 -3px 5px rgba(58,19,100,.32),0 5px 0 rgba(40,15,87,.34),0 13px 25px rgba(94,72,255,.34)}
#beyond-os-shell .bos-action:hover,#beyond-os-shell .bos-action:focus-visible,#beyond-os-shell .bos-account summary:hover{transform:translateY(-2px);box-shadow:inset 0 1px rgba(255,255,255,.4),inset 0 -2px 4px rgba(2,3,12,.24),0 7px 0 rgba(2,3,12,.22),0 17px 28px rgba(75,58,181,.32)}
#beyond-os-shell .bos-action:active,#beyond-os-shell .bos-account summary:active{transform:translateY(3px);box-shadow:inset 0 3px 6px rgba(2,3,12,.42),0 2px 0 rgba(2,3,12,.25)}
@media(prefers-reduced-motion:reduce){#beyond-os-shell .bos-action,#beyond-os-shell .bos-account summary{transition:none}}
/* Keep section links readable in one swipeable row at every viewport width. */
#beyond-os-shell .bos-site-nav{gap:12px;scroll-padding-inline:8px}
#beyond-os-shell .bos-site-nav-link{font-size:12px;padding:10px 4px}
/* Replace the section row with a menu whenever its links no longer fit. */
#beyond-os-shell .bos-row{flex-wrap:nowrap!important}
#beyond-os-shell .bos-site-nav{justify-content:flex-end;overflow:visible;flex:1 1 0;margin-left:auto}
#beyond-os-shell .bos-sections-toggle{display:none;flex:0 0 44px;width:44px;height:44px;margin-left:auto;border:1px solid rgba(255,255,255,.16);border-radius:50%;background:rgba(255,255,255,.055);color:#fff;font-size:21px;cursor:pointer}
#beyond-os-shell .bos-sections-toggle:focus-visible{outline:2px solid #c6b7ff;outline-offset:2px}
#beyond-os-shell.bos-nav-compact .bos-sections-toggle{display:grid;place-items:center}
#beyond-os-shell.bos-nav-compact .bos-site-nav{display:none;position:absolute;top:calc(100% - 1px);right:8px;left:auto;width:min(360px,calc(100vw - 16px));max-height:min(75vh,600px);overflow-y:auto;padding:10px;margin:0;border:1px solid rgba(255,255,255,.16);border-radius:14px;background:#0c0d19;box-shadow:0 18px 45px rgba(0,0,0,.5);z-index:1002}
/* Start the scrollable column at the top so expanded sections cannot clip its first link. */
#beyond-os-shell.bos-nav-compact.bos-sections-open .bos-site-nav{display:flex;flex-direction:column;justify-content:flex-start;align-items:stretch;gap:2px}
#beyond-os-shell.bos-nav-compact .bos-nav-heading{justify-content:space-between}
#beyond-os-shell.bos-nav-compact .bos-site-nav-link{display:block;flex:1;padding:11px 10px;font-size:13px}
#beyond-os-shell.bos-nav-compact .bos-nav-toggle{width:44px;height:44px}
#beyond-os-shell.bos-nav-compact .bos-nav-menu{position:static!important;width:100%;max-height:none;margin:0 0 5px;padding:4px;border:0;box-shadow:none;background:rgba(255,255,255,.04)}
@media(hover:hover){#beyond-os-shell.bos-nav-compact .bos-nav-dropdown:not(.is-open):hover .bos-nav-menu{display:none}}
</style><nav id="beyond-os-shell" aria-label="Beyond Imagination Technology navigation"><div class="bos-row"><a class="bos-home" href="' . $home . '" aria-label="Beyond Imagination Technology" title="Beyond Imagination Technology">' . $homeIcon . '<span class="bos-home-label">BEYOND IMAGINATION TECHNOLOGY</span></a>' . $appIdentity . $siteNavigation . '<div class="bos-actions">' . $searchAction . $appStoreAction . $navTools . $accountActions . '</div></div></nav>'
    . '<div class="bos-development-notice" role="status" aria-live="polite"><span class="bos-development-icon" aria-hidden="true">⚠</span><span><strong>Under development:</strong> Some pages and features may be incomplete or change while we work on updates. Thanks for your patience.</span><span class="bos-beta-countdown" data-bos-beta-countdown></span></div>'
    . '<script>
(function(){
  var betaEl = document.querySelector("[data-bos-beta-countdown]");
  if (betaEl) {
    var betaDates = [
      { label: "Beta Pre-Release (Jan 1)", ts: Date.parse("2027-01-01T08:00:00Z") },
      { label: "Beta Soft Release (Feb 1)", ts: Date.parse("2027-02-01T08:00:00Z") },
      { label: "Seed & Marketing (Oct 1)", ts: Date.parse("2027-10-01T07:00:00Z") }
    ];
    function updateBetaCountdown() {
      var now = Date.now(), target = null;
      for (var i = 0; i < betaDates.length; i++) {
        if (betaDates[i].ts > now) { target = betaDates[i]; break; }
      }
      if (!target) { betaEl.textContent = "BETA LIVE"; return; }
      var secs = Math.floor((target.ts - now) / 1000);
      var d = Math.floor(secs / 86400), h = Math.floor((secs % 86400) / 3600), m = Math.floor((secs % 3600) / 60), s = secs % 60;
      betaEl.textContent = target.label + " · " + (d > 0 ? d + "d " + h + "h " + m + "m " + s + "s" : h + "h " + m + "m " + s + "s");
    }
    updateBetaCountdown();
    setInterval(function(){ if (!document.hidden) updateBetaCountdown(); }, 1000);
  }
  var shell = document.getElementById("beyond-os-shell");
  if (!shell) return;

  function initializeSiteMenus() {
    var nav = shell.querySelector(".bos-site-nav");
    if (!nav) return;
    var sectionsToggle = shell.querySelector(".bos-sections-toggle");

    function closeSections() {
      shell.classList.remove("bos-sections-open");
      sectionsToggle.setAttribute("aria-expanded", "false");
      nav.querySelectorAll(".bos-nav-dropdown.is-open").forEach(function(item) { setExpanded(item, false); });
    }

    function fitSections() {
      var wasCompact = shell.classList.contains("bos-nav-compact");
      shell.classList.remove("bos-nav-compact");
      var gap = parseFloat(getComputedStyle(nav).columnGap) || 0;
      var items = Array.prototype.slice.call(nav.children);
      var required = items.reduce(function(total, item) { return total + item.getBoundingClientRect().width; }, 0) + Math.max(0, items.length - 1) * gap;
      var compact = required > nav.clientWidth + 1;
      shell.classList.toggle("bos-nav-compact", compact);
      if (wasCompact !== compact) closeSections();
    }

    sectionsToggle.addEventListener("click", function(event) {
      event.stopPropagation();
      var opening = !shell.classList.contains("bos-sections-open");
      if (!opening) { closeSections(); return; }
      shell.classList.add("bos-sections-open");
      sectionsToggle.setAttribute("aria-expanded", "true");
    });

    function setExpanded(item, expanded) {
      if (expanded) positionMenu(item);
      item.classList.toggle("is-open", expanded);
      var toggle = item.querySelector(".bos-nav-toggle");
      var link = item.querySelector(".bos-site-nav-link");
      var menu = item.querySelector(".bos-nav-menu");
      if (toggle) toggle.setAttribute("aria-expanded", expanded ? "true" : "false");
      if (link) link.setAttribute("aria-expanded", expanded ? "true" : "false");
      if (!expanded && menu) {
        menu.style.top = "";
        menu.style.left = "";
        menu.style.right = "";
      }
    }

    function positionMobileMenu(item, menu) {
      var rect = item.getBoundingClientRect();
      var menuHeight = menu.offsetHeight;
      var top = rect.bottom + 5;
      if (top + menuHeight > window.innerHeight - 8) {
        top = Math.max(8, rect.top - menuHeight - 5);
      }
      var left = Math.max(8, Math.min(rect.left, window.innerWidth - menu.offsetWidth - 8));
      menu.style.top = top + "px";
      menu.style.left = left + "px";
      menu.style.right = "auto";
    }

    function positionMenu(item) {
      var menu = item.querySelector(".bos-nav-menu");
      if (!menu) return;
      var shellRect = shell.getBoundingClientRect();
      var itemRect = item.getBoundingClientRect();
      var width = Math.min(310, window.innerWidth - 24);
      menu.style.top = (itemRect.bottom - shellRect.top) + "px";
      menu.style.left = (Math.max(12, Math.min(itemRect.left, window.innerWidth - width - 12)) - shellRect.left) + "px";
    }

    nav.querySelectorAll(".bos-nav-dropdown").forEach(function(item) {
      var link = item.querySelector(".bos-site-nav-link");
      var toggle = item.querySelector(".bos-nav-toggle");
      var menu = item.querySelector(".bos-nav-menu");
      if (!toggle || !menu || !menu.querySelector(".nav-dropdown-item")) {
        if (toggle) toggle.remove();
        if (menu) menu.remove();
        if (link) {
          link.removeAttribute("aria-haspopup");
          link.removeAttribute("aria-controls");
        }
        return;
      }

      item.addEventListener("mouseenter", function() { positionMenu(item); });
      toggle.addEventListener("focus", function() { positionMenu(item); });

      toggle.addEventListener("click", function(event) {
        event.stopPropagation();
        var opening = !item.classList.contains("is-open");
        nav.querySelectorAll(".bos-nav-dropdown.is-open").forEach(function(openItem) {
          setExpanded(openItem, false);
        });
        setExpanded(item, opening);
        if (opening && !shell.classList.contains("bos-nav-compact") && window.matchMedia && window.matchMedia("(max-width: 760px)").matches) {
          positionMobileMenu(item, menu);
        }
      });
      menu.addEventListener("click", function(event) {
        if (event.target.closest("a")) setExpanded(item, false);
      });
    });

    nav.addEventListener("scroll", function() {
      nav.querySelectorAll(".bos-nav-dropdown.is-open").forEach(function(item) { setExpanded(item, false); });
    }, { passive: true });
    window.addEventListener("resize", function() {
      fitSections();
      nav.querySelectorAll(".bos-nav-dropdown.is-open").forEach(function(item) {
        if (window.matchMedia && window.matchMedia("(max-width: 760px)").matches) {
          positionMobileMenu(item, item.querySelector(".bos-nav-menu"));
        } else {
          positionMenu(item);
        }
      });
    });

    document.addEventListener("click", function(event) {
      if (!nav.contains(event.target)) {
        closeSections();
        nav.querySelectorAll(".bos-nav-dropdown.is-open").forEach(function(item) {
          setExpanded(item, false);
        });
      }
    });
    document.addEventListener("keydown", function(event) {
      if (event.key !== "Escape") return;
      var openItem = nav.querySelector(".bos-nav-dropdown.is-open");
      if (!openItem) {
        if (shell.classList.contains("bos-sections-open")) { closeSections(); sectionsToggle.focus(); }
        return;
      }
      setExpanded(openItem, false);
      var toggle = openItem.querySelector(".bos-nav-toggle");
      if (toggle) toggle.focus();
    });
    fitSections();
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(fitSections);
    if (window.ResizeObserver) {
      var actions = shell.querySelector(".bos-actions");
      if (actions) new ResizeObserver(fitSections).observe(actions);
    }
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initializeSiteMenus, { once: true });
  } else {
    initializeSiteMenus();
  }
})();
</script>'
    . '<script>
(function(){
  var wrap = document.getElementById("bosSearchWrap");
  if (!wrap) return;
  var input = document.getElementById("bosSearchInput");
  var dropdown = document.getElementById("bosSearchDropdown");
  if (!input || !dropdown) return;

  var placeholderHints = [["Search Beyond...", "Beyond..."], ["Ask Jaguar Runtime...", "Ask Jaguar..."]];
  var hintIndex = 0;
  var textMeasure = document.createElement("canvas").getContext("2d");
  var reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)");
  function updatePlaceholder() {
    var hint = placeholderHints[hintIndex];
    var placeholder = hint[0];
    if (textMeasure) {
      var style = getComputedStyle(input);
      textMeasure.font = style.fontWeight + " " + style.fontSize + " " + style.fontFamily;
      if (input.clientWidth < Math.ceil(textMeasure.measureText(placeholder).width) + 2) placeholder = hint[1];
    }
    if (input.placeholder !== placeholder) {
      input.setAttribute("data-i18n-placeholder", placeholder);
      input.placeholder = placeholder;
    }
  }
  updatePlaceholder();
  if (window.ResizeObserver) new ResizeObserver(updatePlaceholder).observe(input);
  else window.addEventListener("resize", updatePlaceholder);
  if (document.fonts) document.fonts.ready.then(updatePlaceholder);
  window.setInterval(function() {
    if (document.hidden || reducedMotion.matches || input.value || document.activeElement === input) return;
    hintIndex = (hintIndex + 1) % placeholderHints.length;
    updatePlaceholder();
  }, 4200);

  var chatUrl = "' . e(beyond_url('ai/chat.php')) . '";
  function askJaguar(query) {
    try {
      if (new URL(chatUrl, window.location.href).origin === window.location.origin) {
        sessionStorage.setItem("beyond_shell_jaguar_question", query.slice(0, 8000));
        window.location.assign(chatUrl);
        return;
      }
    } catch (error) {}
    window.location.assign(chatUrl + "?prompt=" + encodeURIComponent(query.slice(0, 8000)) + "&autosend=1");
  }

  var catalog = [
    { title: "Beyond Apps", desc: "Official directory of 30+ apps", url: "' . e(beyond_url('beyond-apps/')) . '", icon: "🛍️", k: "apps directory store catalog download" },
    { title: "Beyond Phone", desc: "CAN West Gateway +1 (604) · VoIP & calls", url: "https://phone.beyondimagination.co.technology/", icon: "📞", k: "phone beyond phone voip call dialer gateway vancouver 604 can west" },
    { title: "Beyond Messages", desc: "2-way carrier SMS & texting inbox", url: "' . e(beyond_url('beyond-messages/')) . '", icon: "💬", k: "messages sms text messaging carrier inbox" },
    { title: "Virtual Phone Numbers", desc: "Dedicated CA/US & toll-free lines ($1/mo)", url: "' . e(beyond_url('beyond-market/numbers/')) . '", icon: "🔢", k: "virtual numbers phone number 604 613 toll free" },
    { title: "MegaeSIM Roaming", desc: "Instant 5G global travel data eSIMs", url: "' . e(beyond_url('beyond-market/esim/')) . '", icon: "🌐", k: "esim megaesim travel data 5g roaming" },
    { title: "Beyond TV", desc: "24/7 continuous stream & guides", url: "' . e(beyond_url('beyond-tv/')) . '", icon: "📺", k: "television tv video stream cartoons movies" },
    { title: "Live TV Channels", desc: "Free streaming channels & feeds", url: "' . e(beyond_url('beyond-tv/live-tv.php')) . '", icon: "🔴", k: "channels live tv broadcast" },
    { title: "Browse Shows & Movies", desc: "Cinema stream & on-demand", url: "' . e(beyond_url('beyond-tv/browse.php')) . '", icon: "🎬", k: "shows movies cinema series" },
    { title: "Beyond Games", desc: "Connected arcade & game universe", url: "' . e(beyond_url('beyond-games/')) . '", icon: "🕹️", k: "games arcade play runner hoop" },
    { title: "Bit Runner", desc: "Cyberpunk endless runner game", url: "' . e(beyond_url('beyond-games/bit-runner.php')) . '", icon: "🏃", k: "bit runner action arcade highscore" },
    { title: "Beyond Hoop", desc: "Physics arcade basketball", url: "' . e(beyond_url('beyond-games/beyond-hoop.php')) . '", icon: "🏀", k: "hoop basketball sports arcade" },
    { title: "French Quest RPG", desc: "Language learning fantasy RPG", url: "' . e(beyond_url('beyond-games/french-quest.php')) . '", icon: "⚔️", k: "french quest rpg adventure game" },
    { title: "Zak\'s Kitchen Rush", desc: "Fast culinary management game", url: "' . e(beyond_url('beyond-games/zaks-kitchen-rush.php')) . '", icon: "🍳", k: "kitchen rush cooking game food" },
    { title: "Beyond Tattoo", desc: "AR tattoo studio, stencils & healing", url: "' . e(beyond_url('beyond-tattoo/')) . '", icon: "✒️", k: "tattoo beyond tattoo stencils ar camera needle bot ink flash body art healing studios" },
    { title: "Beyond Tattoo Stencils", desc: "125+ pure black vector & violet stencils", url: "' . e(beyond_url('beyond-tattoo/stencils.php')) . '", icon: "📐", k: "tattoo stencils flash linework violet trace vector engraving realism divine ancient autumn ink library" },
    { title: "AR Tattoo Camera", desc: "Live body stencil preview & try-on", url: "' . e(beyond_url('beyond-tattoo/ar-preview.php')) . '", icon: "📷", k: "ar camera tattoo preview body try on live snapchat stencil" },
    { title: "Needle Bot AI", desc: "AI tattoo consultant & style ideas", url: "' . e(beyond_url('beyond-tattoo/needle-bot.php')) . '", icon: "🤖", k: "needle bot ai tattoo assistant prompt ideas generator" },
    { title: "Tattoo Healing Companion", desc: "30-day dermal recovery milestones", url: "' . e(beyond_url('beyond-tattoo/healing.php')) . '", icon: "🩺", k: "healing aftercare recovery 30 day dermal skin care tattoo" },
    { title: "Beyond Design", desc: "3D, Illustrator, stencils & font portfolio", url: "https://design.beyondimagination.co.technology/", icon: "🎨", k: "design beyond design portfolio 3d illustrator stencils graphic typography fonts lettering" },
    { title: "Tattoo Master", desc: "Precision stencil tracing arcade game", url: "' . e(beyond_url('beyond-games/tattoo-master.php')) . '", icon: "🖋️", k: "tattoo master game arcade play stencil trace pressure client" },
    { title: "Beyond Academy", desc: "Accredited certificate pathways", url: "' . e(beyond_url('academy/')) . '", icon: "🎓", k: "academy education learning courses tracks" },
    { title: "Verify Certificate", desc: "Cryptographic credential verify", url: "' . e(beyond_url('academy/verify.php')) . '", icon: "📜", k: "verify certificate credentials validate diploma" },
    { title: "Beyond Coding School", desc: "Web, Rust, game engines & AI", url: "' . e(beyond_url('coding-school/')) . '", icon: "💻", k: "coding school programming rust python web" },
    { title: "Beyond Math Academy", desc: "Calculus, Linear Algebra & MPT", url: "' . e(beyond_url('beyond-math/academy.php')) . '", icon: "📐", k: "math academy calculus algebra formulas" },
    { title: "Beyond French Academy", desc: "Audio lessons & vocabulary", url: "' . e(beyond_url('beyond-french/academy.php')) . '", icon: "🇫🇷", k: "french language lessons vocabulary" },
    { title: "Beyond Space Academy", desc: "50 interactive astronomy modules", url: "' . e(beyond_url('beyond-space/academy.php')) . '", icon: "🌌", k: "space astronomy planets cosmos nasa" },
    { title: "DailyBreath", desc: "Multilingual Scripture & wellness", url: "' . e(beyond_url('dailybreath/')) . '", icon: "🌿", k: "dailybreath wellness scripture meditate pray bible tanakh quran" },
    { title: "Daily Scripture", desc: "Sacred texts, audio & verse of day", url: "' . e(beyond_url('dailybreath/bible.php')) . '", icon: "📖", k: "bible scripture psalm verses sacred" },
    { title: "Jaguar AI", desc: "Autonomous intelligence & LLM runtime", url: "' . e(beyond_url('ai/')) . '", icon: "⚡", k: "ai jaguar intelligence llm model runtime" },
    { title: "Jaguar Chat", desc: "Multi-turn reasoning assistant", url: "' . e(beyond_url('ai/chat.php')) . '", icon: "💬", k: "chat jaguar assistant reasoning conversation prompt" },
    { title: "Jaguar Code Studio", desc: "Interactive coding & tests", url: "' . e(beyond_url('ai/code.php')) . '", icon: "💻", k: "code studio syntax programming prompt" },
    { title: "BIT OS", desc: "Sovereign Linux desktop editions", url: "https://os.beyondimagination.co.technology/", icon: "💿", k: "os operating system linux desktop iso" },
    { title: "VPS Cloud Desktop", desc: "1-Click BIT OS cloud workstations", url: "https://web.beyondimagination.co.technology/", icon: "☁️", k: "vps cloud desktop workstation host" },
    { title: "Beyond VPN", desc: "Encrypted browser surfer & tunnel", url: "https://web.beyondimagination.co.technology/vpn.php", icon: "🛡️", k: "vpn mesh tunnel privacy encrypted" },
    { title: "Beyond Browser", desc: "Chromium desktop & mobile browser, Beyond VPN ready", url: "' . e(beyond_url('beyond-browser/')) . '", icon: "🌐", k: "browser chromium desktop mobile vpn google" },
    { title: "Beyond Market", desc: "Creator marketplace & extensions", url: "' . e(beyond_url('beyond-market/')) . '", icon: "🛍️", k: "market marketplace shop creator commerce" },
    { title: "Wallpapers 4K", desc: "Ultra-HD wallpaper gallery", url: "' . e(beyond_url('beyond-market/#wallpapers')) . '", icon: "🎨", k: "wallpapers art backgrounds 4k" },
    { title: "Beyond ID Wallet", desc: "Centralized bit$ ecosystem rewards", url: "' . e(beyond_url('beyond-id/dashboard/wallet.php')) . '", icon: "💰", k: "wallet bit$ rewards balance earnings" },
    { title: "Beyond ID Dashboard", desc: "Unified account & profile controls", url: "' . e($idDashboardHref) . '", icon: "🆔", k: "id beyond id profile account login security" },
    { title: "Beyond Kitchen", desc: "Recipes, culture & nutritional scaling", url: "' . e(beyond_url('beyond-kitchen/')) . '", icon: "🍲", k: "kitchen recipes cooking haitian food" },
    { title: "Beyond Baby Names", desc: "Global names & cultural origins", url: "' . e(beyond_url('beyond-baby-names/')) . '", icon: "👶", k: "baby names origins cultural meanings" },
    { title: "What\'s New", desc: "Ecosystem release notes & updates", url: "' . e(beyond_url('release-notes.php')) . '", icon: "✨", k: "what is new updates releases changelog notes" },
    { title: "Help & Support", desc: "Guides, FAQs & community help", url: "' . e(beyond_url('help-center.php')) . '", icon: "❓", k: "help support faq contact documentation" }
  ];
  var tvTitles = ' . (static function (): string {
      $tvPath = dirname(__DIR__, 3) . '/frontend/web/beyond-tv/data/catalog.json';
      $tvRaw = is_file($tvPath) ? json_decode((string)@file_get_contents($tvPath), true) : [];
      if (!is_array($tvRaw)) return '[]';
      $out = [];
      foreach ($tvRaw as $t) {
          $s = (string)($t['slug'] ?? '');
          $n = (string)($t['title'] ?? '');
          if ($s === '' || $n === '') continue;
          $y = (string)($t['year'] ?? '');
          $g = (string)($t['genre'] ?? '');
          $castStr = is_array($t['cast'] ?? null) ? implode(' ', $t['cast']) : (string)($t['cast'] ?? '');
          $out[] = [
              'title' => $n,
              'desc' => trim(($t['type'] ?? '') === 'movie' ? "Movie" : "TV Show") . ($y !== '' ? " · {$y}" : '') . ($g !== '' ? " · {$g}" : ''),
              'url' => beyond_url('beyond-tv/title.php?slug=' . urlencode($s)),
              'icon' => (string)($t['icon'] ?? '🎬'),
              'k' => strtolower($n . ' ' . $y . ' ' . $g . ' ' . $castStr . ' beyond tv'),
          ];
      }
      return json_encode($out, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?: '[]';
  })() . ';
  catalog = catalog.concat(tvTitles);

  var selectedIndex = -1;

  function render(items, query) {
    if (!items.length && !query) {
      dropdown.hidden = true;
      dropdown.innerHTML = "";
      return;
    }
    var html = "<div class=\"bos-search-group-title\">" + (query ? "Search Results" : "Quick Destinations") + "</div>";
    if (!items.length) {
      html += "<div style=\"padding:12px;text-align:center;font-size:11px;color:rgba(255,255,255,.6)\">No direct matches</div>";
    } else {
      for (var i = 0; i < items.length; i++) {
        var it = items[i];
        html += "<a class=\"bos-search-item\" href=\"" + it.url + "\" data-index=\"" + i + "\" role=\"option\">"
          + "<span class=\"bos-search-item-icon\">" + it.icon + "</span>"
          + "<span class=\"bos-search-item-info\">"
          + "<strong class=\"bos-search-item-title\">" + it.title + "</strong>"
          + "<small class=\"bos-search-item-sub\">" + it.desc + "</small>"
          + "</span>"
          + "<span class=\"bos-search-item-arrow\" aria-hidden=\"true\">→</span>"
          + "</a>";
      }
    }
    if (query) {
      html += "<a class=\"bos-search-footer\" data-ask-jaguar href=\"" + chatUrl + "?prompt=" + encodeURIComponent(query.slice(0, 8000))
        + "\"><span>Ask Jaguar Runtime</span>" + (items.length ? "" : "<span>↵ Enter</span>") + "</a>";
    } else {
      html += "<a class=\"bos-search-footer\" href=\"' . e(beyond_url('beyond-apps/')) . '\">Open Beyond Apps Directory</a>";
    }

    dropdown.innerHTML = html;
    dropdown.hidden = false;
    selectedIndex = -1;
  }

  function filter(query) {
    var q = (query || "").trim().toLowerCase();
    if (!q) return catalog.slice(0, 6);
    var matched = [];
    for (var i = 0; i < catalog.length; i++) {
      var item = catalog[i];
      if (item.title.toLowerCase().indexOf(q) !== -1 ||
          item.desc.toLowerCase().indexOf(q) !== -1 ||
          item.k.indexOf(q) !== -1) {
        matched.push(item);
        if (matched.length >= 7) break;
      }
    }
    return matched;
  }

  input.form.addEventListener("submit", function(event) {
    var query = input.value.trim();
    if (!query) return;
    event.preventDefault();
    var matches = filter(query);
    if (matches.length) window.location.assign((matches[selectedIndex] || matches[0]).url);
    else askJaguar(query);
  });

  dropdown.addEventListener("click", function(event) {
    if (!event.target.closest("[data-ask-jaguar]") || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    askJaguar(input.value.trim());
  });

  input.addEventListener("input", function() {
    render(filter(input.value), input.value.trim());
  });

  input.addEventListener("focus", function() {
    wrap.classList.add("is-expanded");
    render(filter(input.value), input.value.trim());
  });

  document.addEventListener("click", function(e) {
    if (!wrap.contains(e.target)) {
      dropdown.hidden = true;
      wrap.classList.remove("is-expanded");
      selectedIndex = -1;
    }
  });

  input.addEventListener("keydown", function(e) {
    if (e.isComposing) return;
    var items = dropdown.querySelectorAll(".bos-search-item");
    if (e.key === "ArrowDown") {
      e.preventDefault();
      if (!items.length) return;
      selectedIndex = (selectedIndex + 1) % items.length;
      for (var i = 0; i < items.length; i++) {
        items[i].classList.toggle("is-selected", i === selectedIndex);
      }
      if (items[selectedIndex] && items[selectedIndex].scrollIntoView) {
        items[selectedIndex].scrollIntoView({ block: "nearest" });
      }
    } else if (e.key === "ArrowUp") {
      e.preventDefault();
      if (!items.length) return;
      selectedIndex = (selectedIndex - 1 + items.length) % items.length;
      for (var j = 0; j < items.length; j++) {
        items[j].classList.toggle("is-selected", j === selectedIndex);
      }
      if (items[selectedIndex] && items[selectedIndex].scrollIntoView) {
        items[selectedIndex].scrollIntoView({ block: "nearest" });
      }
    } else if (e.key === "Escape") {
      dropdown.hidden = true;
      input.blur();
      wrap.classList.remove("is-expanded");
    }
  });

  document.addEventListener("keydown", function(e) {
    if (e.key === "/" && document.activeElement !== input) {
      var tag = document.activeElement ? document.activeElement.tagName : "";
      if (tag !== "INPUT" && tag !== "TEXTAREA" && tag !== "SELECT" && !(document.activeElement && document.activeElement.isContentEditable)) {
        e.preventDefault();
        input.focus();
        if (input.select) input.select();
      }
    }
  });
})();
</script>';
}

function render_beyond_bar(string $appName, array $wallet = []): void { echo beyond_shell_markup($appName, $wallet ?: beyond_wallet()); }
