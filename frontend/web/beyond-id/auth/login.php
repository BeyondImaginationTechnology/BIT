<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/social-auth.php';
require_once __DIR__ . '/../includes/remember-me.php';
require_once __DIR__ . '/../includes/db.php';

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$returnTo = (string)($_SESSION['beyond_return_to'] ?? '');
$requestedReturn = (string)($_GET['return'] ?? '');
if ($requestedReturn !== '') {
    $returnTo = safe_return_path($requestedReturn, '');
    if ($returnTo !== '') $_SESSION['beyond_return_to'] = $returnTo;
}

// If already signed in, redirect directly to return destination or dashboard
if (!empty($_SESSION['user_id']) && beyond_refresh_browser_identity($pdo)) {
    $destination = safe_return_path($returnTo !== '' ? $returnTo : ($_SESSION['beyond_return_to'] ?? null), '../dashboard/');
    unset($_SESSION['beyond_return_to']);
    header('Location: ' . $destination);
    exit;
}

// Auto-restore session from 30-day remember token if cookie exists
if (empty($_SESSION['user_id']) && !empty($_COOKIE['beyond_id_remember'])) {
    $rememberedUserId = beyondRememberRestore($pdo);
    if ($rememberedUserId && $rememberedUserId > 0) {
        $remStmt = $pdo->prepare("SELECT * FROM users WHERE id=? AND status='active' LIMIT 1");
        $remStmt->execute([$rememberedUserId]);
        $rememberedUser = $remStmt->fetch(PDO::FETCH_ASSOC);
        if ($rememberedUser) {
            $_SESSION['user_id'] = (int)$rememberedUser['id'];
            $_SESSION['email'] = (string)$rememberedUser['email'];
            $_SESSION['name'] = (string)($rememberedUser['name'] ?? trim(($rememberedUser['first_name'] ?? '') . ' ' . ($rememberedUser['last_name'] ?? '')));
            $_SESSION['role'] = (string)($rememberedUser['role'] ?? 'user');
            $_SESSION['locale'] = (string)($rememberedUser['preferred_locale'] ?? 'en');
            $_SESSION['user'] = ['id'=>(int)$rememberedUser['id'],'email'=>$rememberedUser['email'],'role'=>$_SESSION['role']];
            register_session($pdo, (int)$rememberedUser['id']);

            $destination = safe_return_path($returnTo !== '' ? $returnTo : ($_SESSION['beyond_return_to'] ?? null), '../dashboard/');
            unset($_SESSION['beyond_return_to']);
            header('Location: ' . $destination);
            exit;
        }
    }
}

$experiences = [
    'beyond-catering' => ['Beyond Catering', 'Your restaurant command center', '🍽️', '#ff7a18', '#ffb347'],
    'beyond-math' => ['Beyond Math', 'Learn, solve and earn bit$', '🧮', '#19c6ff', '#7357ff'],
    'coding-school' => ['Coding School', 'Build coding skills one project at a time', '💻', '#6d4aff', '#20b8d8'],
    'dailybreath' => ['DailyBreath', 'A quiet space for faith and wellness', '🌿', '#76a83b', '#3d7d55'],
    'beyond-baby-names' => ['Beyond Baby Names', 'Continue your name discovery', '♡', '#9d4edd', '#ff6cae'],
    'beyond-health' => ['Beyond Health', 'Your connected wellness journey', '♥', '#ff2638', '#a50017'],
    'beyond-tv' => ['Beyond TV', 'Your channels, lists and discoveries', '📺', '#8b3dff', '#247bff'],
    'beyond-french' => ['Beyond French', 'Your daily language journey', '🇫🇷', '#1f6fff', '#ef3340'],
    'beyond-tattoo' => ['Beyond Tattoo', 'Your story, art and healing journey', '✦', '#9238ff', '#ee42b7'],
    'beyond-space' => ['Beyond Space', 'Return to the universe', '🚀', '#3b82f6', '#8b5cf6'],
    'beyond-ancient' => ['Beyond Ancient', 'Step back into living history', '🏺', '#d9a441', '#704214'],
    'beyond-health/beyond-skate' => ['Beyond Skate', 'Learn tricks, upload tries and keep progressing', '🛹', '#28b9ff', '#9658ff'],
    'api-hub' => ['Beyond API Hub', 'Build on the Beyond ecosystem', '</>', '#08b6a3', '#246bfe'],
    'beyond-ai' => ['Jaguar AI', 'Intelligence built beyond', 'J', '#b34cff', '#f65daa'],
    'jaguar' => ['Llama Jaguar', 'AI fuel for the BIT ecosystem', 'J', '#8f38f4', '#e83bc7'],
    'beyond-os' => ['BIT OS', 'Continue securely to BIT OS', 'B', '#6d66ff', '#e044a7'],
    'bit-os' => ['BIT OS', 'Continue securely to BIT OS', 'B', '#6d66ff', '#e044a7'],
    'beyond-webs' => ['Beyond Webs', 'Your BIT OS cloud seat', 'B', '#6d9dff', '#a268ff'],
    'beyond-phone' => ['Beyond Phone', 'Cloud VoIP, Virtual Lines & MegaEsim Data', '📞', '#00e5ff', '#7c4dff'],
    'beyond-messages' => ['Beyond Messages', 'Instant Cloud SMS & Gateway Inbox', '💬', '#00e5ff', '#6d66ff'],
];

$experience = ['Beyond ID', 'One account for BIT OS and Beyond apps', 'B', '#6d66ff', '#e044a7'];
$requestedApp = strtolower(trim((string)($_GET['app'] ?? '')));
if ($requestedApp !== '' && isset($experiences[$requestedApp])) $experience = $experiences[$requestedApp];
foreach ($experiences as $slug => $candidate) {
    if (str_contains($returnTo, '/' . $slug . '/')) {
        $experience = $candidate;
        break;
    }
}
if (str_contains($returnTo, '/ai/')) $experience = $experiences['beyond-ai'];
if (str_contains($returnTo, '/os/')) $experience = $experiences['bit-os'];

require_once __DIR__ . '/../includes/db.php';

[$product, $tagline, $mark, $accent, $accent2] = $experience;
$isBeyondFrench = $product === 'Beyond French';
$returnDestination = str_contains($returnTo, '/auth/instagram-complete.php') ? 'Instagram connection' : $product;
$error = (string)($_SESSION['oauth_error'] ?? '');
unset($_SESSION['oauth_error']);

$showEmailForm = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    if ($email !== '' && $password !== '') {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        $hashed = (string)($user['password_hash'] ?? $user['password'] ?? '');
        if ($user && ($password === $hashed || password_verify($password, $hashed))) {
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['email'] = (string)$user['email'];
            $_SESSION['name'] = (string)($user['name'] ?? trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')));
            $_SESSION['role'] = (string)($user['role'] ?? 'user');
            $_SESSION['user'] = ['id' => (int)$user['id'], 'email' => (string)$user['email'], 'role' => $_SESSION['role']];
            if (in_array($user['email'], ['rosiergreg@gmail.com', 'admin@beyondimagination.co.technology'], true)) {
                $_SESSION['role'] = 'super_admin';
                try { $pdo->prepare("UPDATE users SET role='super_admin' WHERE id=?")->execute([$user['id']]); } catch (Throwable $e) {}
            }
            register_session($pdo, (int)$user['id']);
            beyondRememberForget($pdo);
            beyondRememberIssue($pdo, (int)$user['id']);
            try { $pdo->prepare('UPDATE users SET last_login_at=?,last_login_ip=? WHERE id=?')->execute([date('Y-m-d H:i:s'), $_SERVER['REMOTE_ADDR'] ?? null, $user['id']]); } catch (Throwable $exception) {}
            log_activity($pdo, (int)$user['id'], 'email_login');
            $destination = safe_return_path($_SESSION['beyond_return_to'] ?? null, '../dashboard/');
            unset($_SESSION['beyond_return_to']);
            header('Location: ' . $destination);
            exit;
        } else {
            $error = 'Invalid email address or password.';
            $showEmailForm = true;
        }
    }
}

$version = require __DIR__ . '/../config/version.php';

$providers = [
    'google' => ['Google'],
    'github' => ['GitHub'],
    'apple' => ['Apple'],
    'x' => ['X'],
];

$providerAssetDirectory = dirname(__DIR__, 2) . '/assets/icons/';
$githubLogo = 'data:image/png;base64,' . base64_encode((string)file_get_contents($providerAssetDirectory . 'github-invertocat-white.png'));
$appleLogo = 'data:image/png;base64,' . base64_encode((string)file_get_contents($providerAssetDirectory . 'apple-continue-button.png'));
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Sign in to <?= e($product) ?> | Beyond ID</title>
<meta name="robots" content="noindex, nofollow">
<style>
:root{--a:<?= e($accent) ?>;--b:<?= e($accent2) ?>}*{box-sizing:border-box}body{margin:0;min-height:100vh;color:#fff;font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif;background:radial-gradient(circle at 15% 12%,color-mix(in srgb,var(--a) 25%,transparent),transparent 34%),radial-gradient(circle at 85% 82%,color-mix(in srgb,var(--b) 22%,transparent),transparent 36%),#070711}.page{position:relative;min-height:100vh;display:grid;grid-template-columns:1.05fr .95fr;max-width:1260px;margin:auto;padding:34px}.back{position:absolute;top:34px;left:34px;z-index:5;display:inline-flex;align-items:center;min-height:44px;padding:11px 15px;border:1px solid rgba(255,255,255,.24);border-radius:999px;background:rgba(7,7,17,.52);backdrop-filter:blur(10px);color:#fff;text-decoration:none;font-weight:850;white-space:nowrap}.os{position:absolute;top:46px;right:34px;z-index:5;font-size:13px;font-weight:900;letter-spacing:.12em;white-space:nowrap;text-shadow:0 2px 12px rgba(0,0,0,.65)}.story{display:flex;flex-direction:column;justify-content:center;padding:30px 5vw 30px 20px}.mark{width:82px;height:82px;border-radius:26px;background:linear-gradient(135deg,var(--a),var(--b));display:grid;place-items:center;font-size:34px}.story h1{font-size:clamp(50px,7vw,84px);line-height:.94;letter-spacing:-.06em;margin:25px 0 18px}.story h1 span{display:block;color:var(--a)}.story p{font-size:20px;color:#c5c5d5;line-height:1.55}.side{display:grid;place-items:center;padding:30px}.card{width:min(100%,480px);padding:34px;border:1px solid #383849;border-radius:28px;background:rgba(17,17,31,.92);box-shadow:0 24px 80px rgba(0,0,0,.2)}.card h2{font-size:34px;margin:0}.sub{margin:8px 0 22px;color:#a9a9bd;line-height:1.5}.providers{display:grid;gap:12px}.provider{display:flex;align-items:center;justify-content:center;gap:12px;width:100%;min-height:52px;padding:13px 18px;border:1px solid #44445a;border-radius:14px;color:#fff;text-decoration:none;font-size:15px;font-weight:850;line-height:1.2}.provider-icon{display:grid;width:22px;place-items:center;font-size:17px;font-weight:900}.provider-icon img{display:block;width:22px;height:22px;object-fit:contain}.provider.google{border-color:#ddd;background:#fff;color:#202124}.provider.instagram{border-color:#d62976;background:linear-gradient(90deg,#833ab4,#fd1d1d,#fcb045)}.provider.github{border-color:#4b4b58;background:#24242d}.provider.x{border-color:#777;background:#000;color:#fff}.provider.apple{padding:0;border:0;background:transparent}.provider.apple img{display:block;width:min(100%,375px);height:auto}.provider.apple.disabled{border:0;background:transparent}.provider.disabled{border-color:#45455a;background:#262638;color:#b9b9ca;cursor:not-allowed;opacity:.72}.setup-note{margin:18px 0 0;color:#8f8fa3;font-size:12px;line-height:1.5;text-align:center}.legal{margin:22px 0 0;padding-top:18px;border-top:1px solid #343447;color:#8f8fa3;font-size:12px;line-height:1.55;text-align:center}.legal a{color:#c4b5fd}.error{padding:12px;margin:0 0 16px;border-radius:12px;background:#641b29}.daily-actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:24px}.daily-actions a{display:inline-flex;align-items:center;justify-content:center;min-height:48px;padding:12px 18px;border-radius:999px;color:#fff;text-decoration:none;font-size:13px;font-weight:950}.daily-actions .test-bible{background:linear-gradient(90deg,var(--a),var(--b))}.daily-actions .read-verse{border:1px solid #44445a;background:#151523}.daily-note{color:#a9a9bd;font-size:12px;line-height:1.5}@media(max-width:820px){.page{grid-template-columns:1fr;padding:20px}.back{top:18px;left:20px;min-height:40px;padding:8px 12px;font-size:13px}.os{top:29px;right:20px;font-size:11px}.story{padding:72px 8px 10px}.story h1{font-size:clamp(46px,14vw,64px)}.side{padding:10px 0 28px}.card{padding:25px}}
</style>
<style>.providers{width:min(100%,375px);margin-inline:auto}.provider{width:100%}.provider.apple img{width:100%;height:auto}.signup{margin:16px 0 0;color:#a9a9bd;font-size:14px;text-align:center}.signup a,.account-links a{display:inline-flex;min-height:44px;align-items:center;color:#c4b5fd;font-weight:800;text-decoration:none}.signup a:hover,.account-links a:hover{text-decoration:underline}.account-links{display:flex;justify-content:center;gap:18px;flex-wrap:wrap;margin-top:8px;font-size:13px}.return-note,.linking-note{margin:14px 0 0;color:#a9a9bd;font-size:13px;line-height:1.5;text-align:center}.provider:focus-visible,.signup a:focus-visible,.account-links a:focus-visible,.legal a:focus-visible{outline:3px solid #c4b5fd;outline-offset:3px;border-radius:5px}@media(max-width:480px){.page{padding:14px}.card{padding:22px 18px;border-radius:22px}.card h2{font-size:29px}.side{padding:10px 0 22px}.provider{min-height:52px}.legal{font-size:12px;line-height:1.6}.account-links{gap:12px}}@media(prefers-reduced-motion:reduce){*,*::before,*::after{scroll-behavior:auto!important;transition:none!important;animation:none!important}}</style>
</head>
<body>
<main class="page">
<a class="back" href="../../" aria-label="Back to home">← Back to Home</a>
<div class="os">BEYOND ID <?= e($version) ?></div>
<section class="story">
<div class="mark"><?= e($mark) ?></div>
<?php if ($isBeyondFrench): ?>
<h1>Welcome to <span>Beyond French</span></h1>
<p>Learn French as a guest, then use Beyond ID to sync your progress across devices. All Academy lessons are free in the 1.2 beta.</p>
<div class="daily-actions"><a class="test-bible" href="../../beyond-french/dictionary.php">Open free Dictionary + Bible</a><a class="read-verse" href="../../beyond-french/">Back to Beyond French</a></div>
<p class="daily-note">No Beyond ID is required for written translation, dictionary search, pronunciation guides, or Bible access.</p>
<?php else: ?>
<h1>Welcome to <span>Beyond ID</span></h1>
<p><?= e($tagline) ?>. Keep your profile and progress connected across the experiences you use.</p>
<?php endif; ?>
</section>
<section class="side">
<div class="card">
<h2>Sign in</h2>
<p class="sub">Choose Google, GitHub, Apple, or X. First-time sign-in creates a Beyond ID or connects to one with the same verified email.</p>
<?php if ($returnTo !== ''): ?><p class="return-note">After sign-in, you’ll return to <?= e($returnDestination) ?>.</p><?php endif; ?>
<?php if ($error): ?><div class="error" role="alert" aria-live="assertive"><?= e($error) ?></div><?php endif; ?>
<?php if (isset($_GET['password_changed'])): ?><p class="return-note" role="status">Password updated. Sign in again on your devices.</p><?php endif; ?>
<div class="providers">
<?php foreach ($providers as $provider => [$label]): ?>
<?php $icon = match ($provider) {
    'github' => '<img src="' . $githubLogo . '" alt="">',
    'apple' => '<img src="' . $appleLogo . '" alt="Continue with Apple">',
    'x' => '𝕏',
    default => 'G',
}; ?>
<?php if (beyond_social_enabled($provider)): ?>
<a class="provider <?= e($provider) ?>" href="oauth-start.php?provider=<?= e($provider) ?>&amp;return=<?= rawurlencode($returnTo) ?>"><?php if ($provider === 'apple'): ?><?= $icon ?><?php else: ?><span class="provider-icon" aria-hidden="true"><?= $icon ?></span>Continue with <?= e($label) ?><?php endif; ?></a>
<?php else: ?>
<span class="provider <?= e($provider) ?> disabled" aria-disabled="true"><?php if ($provider === 'apple'): ?><?= $icon ?><?php else: ?><span class="provider-icon" aria-hidden="true"><?= $icon ?></span>Continue with <?= e($label) ?><?php endif; ?></span>
<?php endif; ?>
<?php endforeach; ?>
<button type="button" class="provider email" id="email-toggle-btn" onclick="toggleEmailForm()" style="background:#262638;border:1px solid #4a4a62;color:#fff;cursor:pointer;width:100%;font-size:15px;font-weight:850;">
    <span class="provider-icon" aria-hidden="true">✉️</span>Continue with Email
</button>
</div>

<form class="email-form" id="email-form" method="post" action="login.php" style="display:<?= $showEmailForm ? 'block' : 'none' ?>;margin-top:16px;">
    <div class="form-group" style="margin-bottom:12px;">
        <label for="email" style="display:block;margin-bottom:6px;font-size:13px;font-weight:700;color:#c5c5d5;">Email Address</label>
        <input type="email" id="email" name="email" required placeholder="you@example.com" value="<?= htmlspecialchars((string)($_POST['email'] ?? '')) ?>" style="width:100%;padding:12px 14px;border:1px solid #44445a;border-radius:12px;background:#131322;color:#fff;font-size:15px;outline:none;">
    </div>
    <div class="form-group" style="margin-bottom:16px;">
        <label for="password" style="display:block;margin-bottom:6px;font-size:13px;font-weight:700;color:#c5c5d5;">Password</label>
        <input type="password" id="password" name="password" required placeholder="••••••••" style="width:100%;padding:12px 14px;border:1px solid #44445a;border-radius:12px;background:#131322;color:#fff;font-size:15px;outline:none;">
    </div>
    <button type="submit" class="provider" style="background:linear-gradient(135deg,var(--a),var(--b));border:none;cursor:pointer;font-weight:850;font-size:15px;width:100%;">Sign In with Password</button>
</form>

<script>
function toggleEmailForm() {
    const form = document.getElementById('email-form');
    const btn = document.getElementById('email-toggle-btn');
    if (form.style.display === 'none') {
        form.style.display = 'block';
        btn.style.display = 'none';
        document.getElementById('email')?.focus();
    } else {
        form.style.display = 'none';
        btn.style.display = 'flex';
    }
}
</script>
<?php if (array_filter(array_keys($providers), static fn(string $provider): bool => !beyond_social_enabled($provider))): ?>
<p class="setup-note">Unavailable providers will activate when their app credentials are configured.</p>
<?php endif; ?>
<p class="signup">New to Beyond ID? <a href="register.php">Create an account</a></p>
<p class="linking-note">A provider with the same verified email as an existing Beyond ID connects to that account. A different email, including Apple’s private relay address, may create a separate account.</p>
<nav class="account-links" aria-label="Account help"><a href="forgot-password.php">Forgot password?</a></nav>
<p class="legal">By continuing, you agree to the <a href="terms.php">Terms</a> and acknowledge the <a href="privacy.php">Privacy Policy</a>.</p>
</div>
</section>
</main>
<script src="/assets/js/visitor-analytics.js" defer></script>
</body>
</html>
