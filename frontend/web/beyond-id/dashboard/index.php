<?php
require __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../../beyond-phone/api/telecom-core.php';

$uid = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_faith_tradition') {
    if (verify_csrf_token($_POST['csrf'] ?? null)) {
        $nextFaith = strtolower(trim((string)($_POST['faith_tradition'] ?? 'bible')));
        if (!in_array($nextFaith, ['bible', 'torah', 'quran'], true)) {
            $nextFaith = 'bible';
        }
        $_SESSION['beyond_faith_tradition'] = $nextFaith;
        try {
            $isSqlite = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
            $insertIgnore = $isSqlite
                ? 'INSERT OR IGNORE INTO profiles (user_id) VALUES (?)'
                : 'INSERT IGNORE INTO profiles (user_id) VALUES (?)';
            $pdo->prepare($insertIgnore)->execute([$uid]);
            $pdo->prepare('UPDATE profiles SET faith_tradition=? WHERE user_id=?')->execute([$nextFaith, $uid]);
        } catch (Throwable $ignored) {
            // Keep session preference if profiles.faith_tradition migration has not run yet.
        }
    }
    header('Location: index.php');
    exit;
}

try {
    $stmt = $pdo->prepare('SELECT u.first_name,u.last_name,u.email,u.role,u.email_verified,u.timezone,p.display_name,p.interests,p.goals,p.profile_completed_at,p.username,p.public_profile_enabled,p.creator_verified_at,p.seller_verified_at FROM users u LEFT JOIN profiles p ON p.user_id=u.id WHERE u.id=? LIMIT 1');
    $stmt->execute([$uid]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Throwable $exception) {
    $stmt = $pdo->prepare('SELECT first_name,last_name,email,role,email_verified,timezone FROM users WHERE id=?');
    $stmt->execute([$uid]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    $user['profile_completed_at'] = null;
    $user['display_name'] = null;
}

if (!$user) {
    session_destroy();
    header('Location: ../auth/login.php');
    exit;
}

$name = $user['display_name'] ?: ($user['first_name'] ?: 'there');
$complete = !empty($user['profile_completed_at']);
$balance = 0;
$unreadCount = unread_notification_count($pdo, $uid);

try {
    $wallet = $pdo->prepare('SELECT balance FROM beyond_wallets WHERE user_id=?');
    $wallet->execute([$uid]);
    $balance = (float)$wallet->fetchColumn();
} catch (Throwable $exception) {
}

header('Cache-Control: private, no-store');
$phoneLines = [];
try {
    $phoneLines = telecom_user_numbers($pdo, $uid, false);
    usort($phoneLines, static fn(array $a, array $b): int => $b['is_primary'] <=> $a['is_primary']);
} catch (Throwable $exception) {
    // Phone lines may not be available for every installation.
}
$missedCalls = null;
try {
    $missed = $pdo->prepare("SELECT COUNT(*) FROM beyond_telecom_calls
        WHERE callee_user_id = ? AND caller_user_id <> ? AND status = 'missed' AND started_at >= ?");
    $missed->execute([$uid, $uid, gmdate('Y-m-d H:i:s', time() - 7 * 86400)]);
    $missedCalls = (int)$missed->fetchColumn();
} catch (Throwable $exception) {
    // Phone history may not be available for every installation.
}
$recentSms = null;
try {
    $recentSms = telecom_recent_messages($pdo, $uid, 3, true);
} catch (Throwable $exception) {
    // A dashboard can still load if Messages has not been set up.
}

$orderCount = null;
try {
    $orders = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE buyer_id = ?');
    $orders->execute([$uid]);
    $orderCount = (int)$orders->fetchColumn();
} catch (Throwable $exception) {
    // Keep the order history shortcut available when the count cannot load.
}

$academyBadges = [];
try {
    $certInclude = dirname(__DIR__, 4) . '/lib/core/includes/academy-certificates.php';
    if (!is_file($certInclude)) $certInclude = dirname(__DIR__, 2) . '/includes/academy-certificates.php';
    if (is_file($certInclude)) require_once $certInclude;
    $academyBadges = academy_badges($uid);
} catch (Throwable $exception) {
}

$badges = beyond_badges_for_user($user, $user, $academyBadges);
$publicUrl = !empty($user['username']) ? '/u/' . rawurlencode((string)$user['username']) : '';

$faithTradition = strtolower(trim((string)($_SESSION['beyond_faith_tradition'] ?? 'bible')));
try {
    $faithStmt = $pdo->prepare('SELECT faith_tradition FROM profiles WHERE user_id=? LIMIT 1');
    $faithStmt->execute([$uid]);
    $dbFaith = strtolower(trim((string)$faithStmt->fetchColumn()));
    if (in_array($dbFaith, ['bible', 'torah', 'quran'], true)) {
        $faithTradition = $dbFaith;
        $_SESSION['beyond_faith_tradition'] = $faithTradition;
    }
} catch (Throwable $ignored) {
}
if (!in_array($faithTradition, ['bible', 'torah', 'quran'], true)) {
    $faithTradition = 'bible';
}

$dailyVerse = [
    'text' => 'Be still, and know that I am God.',
    'reference' => 'Psalm 46:10',
];
try {
    $verseHelper = dirname(__DIR__, 2) . '/dailybreath/includes/verse-of-day.php';
    $sacredHelper = dirname(__DIR__, 2) . '/dailybreath/includes/sacred-text.php';
    if (is_file($sacredHelper)) require_once $sacredHelper;
    if (is_file($verseHelper)) {
        require_once $verseHelper;
        $loadedVerse = dailybreath_interfaith_verse_of_day($pdo, $faithTradition, 'en', date('Y-m-d'));
        if (!empty($loadedVerse['text'])) {
            $dailyVerse = $loadedVerse;
        }
    }
} catch (Throwable $ignored) {
}
$faithRtl = in_array($faithTradition, ['torah', 'quran'], true);
?>
<!doctype html>
<html lang="en" data-theme="light" data-default-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Home | Beyond ID</title>
<style>
*{box-sizing:border-box}body{margin:0;background:radial-gradient(circle at 90% 0,#e9e3ff,transparent 30%),#f7f8fc;color:#202231;font-family:system-ui}.shell{max-width:1180px;margin:auto;padding:22px}.top{display:flex;align-items:center;justify-content:space-between;gap:15px;padding:8px 0 30px}.brand{font-weight:900}.actions{min-width:0;display:flex;gap:9px;overflow-x:auto;scrollbar-width:none}.actions::-webkit-scrollbar{display:none}.btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:11px 15px;border-radius:13px;background:#fff;color:#292b3b;border:1px solid #dfe1ea;box-shadow:0 5px 18px rgba(37,39,68,.06);text-decoration:none;font-weight:800}.primary{color:#fff;border:0;background:linear-gradient(90deg,#5b6dff,#a044f2,#e9449f)}.hero{display:grid;grid-template-columns:1.25fr .75fr;gap:16px}.welcome,.panel,.app{border:1px solid #e0e2ea;background:#fff;box-shadow:0 18px 55px rgba(45,47,78,.08)}.welcome{padding:32px;border-radius:28px}.welcome h1{font-size:clamp(42px,7vw,72px);letter-spacing:-.06em;line-height:.95;margin:10px 0}.muted{color:#6f7284}.wallet{padding:28px;border-radius:28px;color:#fff;background:linear-gradient(145deg,#182c55,#6f2b82 58%,#c93574);box-shadow:0 18px 55px rgba(98,43,137,.18)}.wallet strong{font-size:46px;display:block;margin:18px 0}.progress{height:9px;border-radius:99px;background:#e5e6ee;overflow:hidden;margin:18px 0}.progress span{display:block;width:<?= $complete ? '100' : '45' ?>%;height:100%;background:linear-gradient(90deg,#65c7ff,#b66cff,#ff64aa)}.quick{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-top:16px}.panel{padding:18px;border-radius:20px;text-decoration:none;color:inherit}.panel strong{display:block;font-size:30px;line-height:1}.panel span{color:#6f7284;font-size:12px;font-weight:850}.badges{display:flex;gap:8px;flex-wrap:wrap;margin-top:18px}.badge{display:inline-flex;min-height:32px;align-items:center;padding:7px 10px;border-radius:999px;background:#f1efff;color:#5542c8;font-size:12px;font-weight:850}.section{margin-top:30px}.section-head{display:flex;justify-content:space-between;align-items:end;gap:12px}.section h2{font-size:28px;margin:4px 0 0}.grid{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}.app{min-height:145px;padding:20px;border-radius:20px;color:#202231;text-decoration:none;display:flex;flex-direction:column;justify-content:space-between}.app:hover{border-color:#8d7cff;box-shadow:0 14px 34px rgba(89,72,193,.12)}.mark{display:grid;place-items:center;width:44px;height:44px;border-radius:14px;background:#f1efff;color:#5848b4;font-weight:900}.app small{color:#707386}.status{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.dot{width:9px;height:9px;border-radius:999px;background:#17a56b}@media(max-width:760px){.shell{width:100%;max-width:100vw;padding:16px;overflow:hidden}.hero,.quick{grid-template-columns:1fr}.grid{grid-template-columns:repeat(2,1fr)}.welcome,.wallet{padding:23px}.top{align-items:flex-start;padding-bottom:22px;flex-direction:column}.actions{width:100%;padding-bottom:4px}.btn{flex:0 0 auto}.brand{font-size:14px}}@media(max-width:520px){.grid{grid-template-columns:1fr}.welcome h1{font-size:44px}}
body.id-dashboard{--base:#f4f7fc;--surface:#fff;--ink:#172334;--quiet:#526176;--accent:#316396;--edge:color-mix(in srgb, var(--ink) 17%, transparent);color:var(--ink);background:radial-gradient(ellipse at top right,color-mix(in srgb,var(--accent) 20%,transparent),transparent 55%),var(--base)}html:where([data-theme]:not([data-theme=light])) body.id-dashboard{--base:#101622;--surface:#192335;--ink:#f3f7ff;--quiet:#c0ccde;--accent:#97bbff;background:radial-gradient(ellipse at top right,#97bbff33,transparent 55%),var(--base)}html[data-theme=forest] body.id-dashboard{--surface:#172a21;--accent:#8ce8b7}html[data-theme=winter] body.id-dashboard{--accent:#a6edf9}html[data-theme=ocean] body.id-dashboard{--surface:#102a35;--accent:#81e6d2}html[data-theme=fall] body.id-dashboard{--surface:#30231a;--accent:#ffd18a}html[data-theme=sunset] body.id-dashboard{--surface:#352039;--accent:#ffc2aa}html[data-theme=dark] body.id-dashboard{--accent:#d9b8ff}html[data-theme=sentinel] body.id-dashboard{--surface:#2a1822;--accent:#ffadb6}.id-dashboard .shell{max-width:1440px}.id-dashboard :is(.welcome,.wallet,.panel,.app,.account-shortcuts a,.widget,.btn){background:var(--surface);color:var(--ink);border:1px solid var(--edge)}.id-dashboard :is(.muted,.app small,.panel span,.account-shortcuts small,.widget p,.widget time){color:var(--quiet)}.id-dashboard :is(.mark,.badge,.btn.primary){background:color-mix(in srgb,var(--accent) 15%,var(--surface));color:var(--accent)}.id-dashboard .actions .btn.admin{background:#ffd27d;color:#382306;border-color:#e5a435}.id-dashboard .actions .btn.admin:hover{background:#ffe4a8}.id-dashboard .actions .btn.market-link{background:#a7ead1;color:#103a2e;border-color:#67c3a2}.id-dashboard .actions .btn.orders-link{background:#b9e5ff;color:#16364a;border-color:#7ab9df}.id-dashboard .actions .btn.academy-link{background:#decaff;color:#3b225a;border-color:#ae91db}.id-dashboard .actions .btn.settings-link{background:#fff;color:#172334;border-color:#dfe1ea}.id-dashboard .actions :is(.market-link,.orders-link,.academy-link):hover{filter:brightness(1.08)}.id-dashboard a:focus-visible{outline:2px solid var(--accent);outline-offset:3px}.id-dashboard .hero{grid-template-columns:minmax(0,1fr)}.id-dashboard .welcome{background:linear-gradient(115deg,var(--surface),color-mix(in srgb,var(--accent) 13%,var(--surface)))}html[data-theme]:not([data-theme=light]) .id-dashboard :is(.widget,.app){background:linear-gradient(145deg,color-mix(in srgb,var(--accent) 11%,var(--surface)),var(--surface) 75%);border-color:color-mix(in srgb,var(--accent) 26%,var(--surface))}html[data-theme]:not([data-theme=light]) .id-dashboard .app:is(:hover,:focus-visible){border-color:var(--accent)}html[data-theme]:not([data-theme=light]) .id-dashboard .welcome{background:linear-gradient(115deg,var(--surface),color-mix(in srgb,var(--accent) 24%,var(--surface)));border-color:color-mix(in srgb,var(--accent) 32%,var(--surface));box-shadow:0 18px 55px #0003}.id-dashboard .welcome h1{font-size:clamp(34px,5vw,60px);overflow-wrap:anywhere}.id-dashboard .widget-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.35fr) repeat(2,minmax(0,1fr));gap:16px;margin:16px 0}.id-dashboard .widget{min-width:0;border-radius:22px;padding:22px}.id-dashboard .widget h2{margin:0 0 8px;font-size:21px}.id-dashboard .widget p{margin:0 0 16px}.id-dashboard .sms-preview{list-style:none;padding:0;margin:0 0 12px}.id-dashboard .sms-preview li{border-top:1px solid var(--edge);padding:8px 0}.id-dashboard .sms-preview small{display:block;color:var(--quiet);overflow:hidden;white-space:nowrap;text-overflow:ellipsis}.id-dashboard .widget .wallet-value{display:block;font-size:32px;margin-bottom:10px}.id-dashboard .section-head{margin-bottom:12px}@media(max-width:1100px){.id-dashboard .widget-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:640px){.id-dashboard .widget-grid{grid-template-columns:1fr}.id-dashboard .quick{grid-template-columns:repeat(2,minmax(0,1fr))}}.id-dashboard .today-strip{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin-top:22px;padding-top:18px;border-top:1px solid var(--edge)}.id-dashboard .today-strip :is(time,span,small){display:block;color:var(--quiet)}@media(max-width:520px){.id-dashboard .today-strip{grid-template-columns:1fr;gap:10px}}</style>
<script defer src="/assets/js/beyond-id-dashboard.js?v=20261206-min"></script>
</head>
<body class="id-dashboard" data-os-editions>
<main class="shell">
    <header class="top">
        <div class="brand">BEYOND ID · <?= e(require __DIR__ . '/../config/version.php') ?></div>
        <div class="actions">
            <?php if (in_array(strtolower((string)($user['role'] ?? '')), ['admin','super_admin'], true)): ?><a class="btn admin" href="../admin/index.php">Admin</a><?php endif; ?>
            <?php if ($publicUrl): ?><a class="btn" href="<?= e($publicUrl) ?>">Public profile</a><?php endif; ?>
            <a class="btn market-link" href="settings.php?view=preferences">Preferences</a>
            <a class="btn orders-link" href="/beyond-sell/orders.php">My orders</a>
            <a class="btn" href="horoscope.php">Horoscope</a>
            <a class="btn academy-link" href="profile.php">Profile</a>
            <a class="btn settings-link" href="settings.php">Settings</a>

        </div>
    </header>

    <section class="hero">
        <div class="welcome">
            <span class="muted">YOUR BEYOND HOME</span>
            <h1>Welcome, <?= e($name) ?>.</h1>
            <p class="muted">Manage your profile, security, and connected apps for BIT OS and Beyond.</p>
            <div class="badges"><?php foreach (array_slice($badges, 0, 6) as $badge): ?><span class="badge"><?= e($badge['label']) ?></span><?php endforeach; ?></div>
            <?php if (!$complete): ?>
                <div class="progress"><span></span></div>
                <p><strong>Profile 45% complete</strong> - Complete onboarding to earn 1,000 bit$.</p>
                <a class="btn primary" href="profile.php">Continue profile</a>

            <?php endif; ?>
            <div class="today-strip">
                <div><strong>Beyond Calendar</strong><time id="dashboard-date"></time></div>
                <div><strong>Your time</strong><time id="dashboard-time" data-time-zone="<?= e((string)($user['timezone'] ?? '')) ?>"></time></div>
                <div id="dashboard-weather-widget"><strong>Vancouver weather</strong><span id="dashboard-weather">Checking temperature…</span></div>
            </div>
        </div>
    </section>

    <section class="widget-grid" aria-label="Everyday apps">
        <article class="widget">
            <h2>Beyond Phone</h2>
            <?php if ($phoneLines): ?>
                <ul class="sms-preview" aria-label="Your active phone lines">
                    <?php foreach ($phoneLines as $line): ?>
                        <li><strong><?= e((string)$line['e164_number']) ?></strong><?= $line['is_primary'] ? ' · Primary' : '' ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p><a href="/beyond-phone/#numbers-panel">View or set up your lines</a></p>
            <?php endif; ?>
            <?php if ($missedCalls > 0): ?>
                <p><strong><?= $missedCalls ?></strong> missed <?= $missedCalls === 1 ? 'call' : 'calls' ?> in the last 7 days</p>
            <?php endif; ?>
            <a class="btn primary" href="/beyond-phone/#dialer-panel">Open dialer</a>
            <a class="btn" href="/beyond-phone/#call-history-panel">Call log</a>
            <?php if ($phoneLines): ?><a class="btn" href="/beyond-phone/#numbers-panel">My Lines</a><?php endif; ?>
        </article>
        <article class="widget">
            <h2>Recent SMS</h2>
            <?php if ($recentSms): ?>
                <ul class="sms-preview">
                    <?php foreach ($recentSms as $message): ?>
                        <li>
                            <strong><?= e((string)$message['from_number']) ?> → <?= e((string)$message['to_number']) ?></strong>
                            <small><?= e((string)$message['body']) ?></small>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p><?= $recentSms === null ? 'Recent texts are unavailable.' : 'No recent texts yet.' ?></p>
            <?php endif; ?>
            <a class="btn" href="/beyond-messages/">Open messages</a>
        </article>
        <article class="widget">
            <h2>Beyond Wallet</h2>
            <strong class="wallet-value" id="dashboard-balance" data-bits="<?= e((string)$balance) ?>"><?= number_format($balance, 2) ?> BIT$</strong>
            <p id="dashboard-balance-label">Available rewards</p>
            <a class="btn" href="wallet.php">Open wallet</a>
        </article>
        <article class="widget">
            <h2>Beyond Orders</h2>
            <?php if ($orderCount === 0): ?>
                <p>No Beyond Market orders yet.</p>
            <?php elseif ($orderCount !== null): ?>
                <p><?= $orderCount ?> <?= $orderCount === 1 ? 'order' : 'orders' ?> in your history</p>
            <?php else: ?>
                <p>View purchases, shipment status, and downloads.</p>
            <?php endif; ?>
            <a class="btn orders-link" href="/beyond-sell/orders.php">View orders</a>
        </article>
        <article class="widget">
            <h2>Beyond Health</h2>
            <p>Health profile (age, blood type), past-year water &amp; YTD trackers.</p>
            <a class="btn primary" href="health.php">Open Health Hub</a>
            <a class="btn" href="/beyond-health/">Full Health App</a>
        </article>
        <article class="widget" id="beyond-faith-widget">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:8px">
                <h2 style="margin:0">Beyond Faith</h2>
                <small style="color:var(--quiet);font-weight:700">Daily Breath</small>
            </div>
            <form method="post" style="margin-bottom:12px">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="save_faith_tradition">
                <label style="display:block;font-size:12px;color:var(--quiet);font-weight:700;margin-bottom:4px" for="dashboard-faith-select">Faith profile</label>
                <select id="dashboard-faith-select" name="faith_tradition" onchange="this.form.submit()" style="width:100%;padding:8px 10px;border-radius:10px;border:1px solid var(--edge);background:var(--base);color:var(--ink);font-weight:600">
                    <option value="bible" <?= $faithTradition === 'bible' ? 'selected' : '' ?>>Christian · Bible (Chris)</option>
                    <option value="torah" <?= $faithTradition === 'torah' ? 'selected' : '' ?>>Jewish · Torah / Tanakh (Dovi)</option>
                    <option value="quran" <?= $faithTradition === 'quran' ? 'selected' : '' ?>>Muslim · Quran (Moe)</option>
                </select>
            </form>
            <blockquote style="margin:0 0 14px;padding:12px 14px;border-radius:14px;background:color-mix(in srgb,var(--accent) 8%,var(--surface));border:1px solid var(--edge)">
                <p style="margin:0 0 6px;color:var(--ink);font-size:14px;line-height:1.45"<?= $faithRtl ? ' dir="rtl"' : '' ?>><?= e((string)($dailyVerse['text'] ?? '')) ?></p>
                <strong style="font-size:12px;color:var(--accent)"><?= e((string)($dailyVerse['reference'] ?? '')) ?></strong>
            </blockquote>
            <a class="btn primary" href="/dailybreath/?faith=<?= e($faithTradition) ?>">Open Daily Breath</a>
            <a class="btn" href="profile.php#faith-profile">Faith Profile</a>
        </article>
        <article class="widget">
            <h2>Beyond Space · Horoscope</h2>
            <p>Daily cosmic reading, sun sign finder, and sign compatibility from Beyond Space.</p>
            <a class="btn primary" href="horoscope.php">Open Horoscope Hub</a>
            <a class="btn" href="/beyond-space/#horoscope">Full Beyond Space App</a>
        </article>
    </section>

</main>
<?php require __DIR__ . '/../includes/dashboard-footer.php'; ?><script src="/assets/js/visitor-analytics.js" defer></script></body>
</html>
