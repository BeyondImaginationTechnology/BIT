<?php
declare(strict_types=1);
require __DIR__ . '/../includes/auth-check.php';
$uid = (int)$_SESSION['user_id'];
$preferencesOnly = ($_GET['view'] ?? '') === 'preferences';
$pageTitle = $preferencesOnly ? 'Preferences' : 'Settings';
$message = '';
$error = '';
$locales = ['en'=>'English','fr'=>'Français','ht'=>'Kreyòl Ayisyen','en-JM'=>'Jamaica · English / Patois','es-DO'=>'República Dominicana · Español', 'es'=>'Español','de'=>'Deutsch','pt'=>'Português','zh'=>'中文','ja'=>'日本語'];
$themes = ['system' => 'Use device setting', 'light' => 'Core (light)', 'dark' => 'Gaming (dark)', 'forest' => 'Home', 'winter' => 'Touché', 'ocean' => 'Cyber', 'sunset' => 'Creator', 'fall' => 'Academy', 'sentinel' => 'Sentinel'];
$timezones = DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC);
$isSqlite = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
try {
    $insert = $isSqlite ? 'INSERT OR IGNORE INTO user_preferences(user_id) VALUES(?)' : 'INSERT IGNORE INTO user_preferences(user_id) VALUES(?)';
    $pdo->prepare($insert)->execute([$uid]);
} catch (Throwable $exception) {
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf'] ?? null)) {
        $error = 'Session expired. Please try again.';
    } elseif (!is_string($_POST['timezone'] ?? null) || !in_array($_POST['timezone'], $timezones, true)) {
        $error = 'Choose a valid time zone.';
    } else {
        $locale = is_string($_POST['locale'] ?? null) && array_key_exists($_POST['locale'], $locales) ? $_POST['locale'] : 'en';
        $theme = in_array($_POST['theme'] ?? 'system', array_keys($themes), true) ? $_POST['theme'] : 'system';
        try {
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE users SET preferred_locale=?,timezone=? WHERE id=?')->execute([$locale, $_POST['timezone'], $uid]);
            $pdo->prepare('UPDATE user_preferences SET theme=?,email_notifications=?,in_app_notifications=?,marketing_emails=?,call_notifications=?,sms_notifications=? WHERE user_id=?')->execute([$theme, isset($_POST['email_notifications']) ? 1 : 0, isset($_POST['in_app_notifications']) ? 1 : 0, isset($_POST['marketing_emails']) ? 1 : 0, isset($_POST['call_notifications']) ? 1 : 0, isset($_POST['sms_notifications']) ? 1 : 0, $uid]);
            $pdo->commit();
            $_SESSION['locale'] = $locale;
            $message = 'Preferences saved for your Beyond ID.';
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = 'Unable to save preferences.';
        }
    }
}
$preferences = ['preferred_locale'=>'en','timezone'=>'America/Vancouver','theme'=>'system','email_notifications'=>1,'in_app_notifications'=>1,'marketing_emails'=>0,'call_notifications'=>0,'sms_notifications'=>0];
try {
    $stmt = $pdo->prepare('SELECT u.preferred_locale,u.timezone,p.theme,p.email_notifications,p.in_app_notifications,p.marketing_emails,p.call_notifications,p.sms_notifications FROM users u LEFT JOIN user_preferences p ON p.user_id=u.id WHERE u.id=?');
    $stmt->execute([$uid]);
    $preferences = array_merge($preferences, array_filter($stmt->fetch(PDO::FETCH_ASSOC) ?: [], static fn($value) => $value !== null));
} catch (Throwable $exception) {
}
?>
<!doctype html><html lang="en" data-theme="light" data-default-theme="light"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= e($pageTitle) ?> | Beyond ID</title><link rel="stylesheet" href="../assets/css/admin-v2.css?v=2.1.4"><style>label{display:block;margin:15px 0 7px;font-weight:800}.toggle{display:flex;gap:10px;align-items:flex-start;padding:13px 0}.toggle input[type=checkbox]{flex:0 0 1rem;width:1rem;height:1rem;min-height:0;padding:0;margin:4px 0 0;accent-color:#007caf}.toggle span{min-width:0}.toggle small{font-weight:500}.msg,.err{padding:12px;border-radius:12px}.msg{background:#dcfce7;color:#166534}.err{background:#fee2e2;color:#991b1b}fieldset{min-width:0;border:1px solid var(--line,#dfe2ee);border-radius:16px;padding:16px;margin:0 0 16px}legend{padding:0 8px;font-weight:800}fieldset select{max-width:100%}.settings-hub{margin-bottom:18px}.settings-links{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:10px;margin:16px 0 0}.settings-links a{display:block;padding:14px;border:1px solid var(--line,#c9d1df);border-radius:12px;color:inherit;text-decoration:none}.settings-links a:hover,.settings-links a:focus-visible{outline:2px solid currentColor;outline-offset:2px}.settings-links small{display:block;margin-top:5px;font-weight:400}</style></head><body data-os-editions><main class="content" style="max-width:850px;margin:auto"><p><a class="app-back" href="index.php">Dashboard</a></p><?php if (!$preferencesOnly): ?>
<section class="card settings-hub" aria-labelledby="account-settings-title">
    <h1 id="account-settings-title">Settings</h1>
    <p>Manage your Beyond ID, connected apps, and how Beyond works for you.</p>
    <nav class="settings-links" aria-label="Account settings">
        <a href="profile.php"><strong>Profile and identity</strong><small>Picture, personal details, public profile, and Jaguar AI guidance.</small></a>
        <a href="#preferences"><strong>Preferences</strong><small>Language, time zone, themes, and weather.</small></a>
        <a href="security.php"><strong>Security and sign-in</strong><small>Password, sign-in methods, and browser sessions.</small></a>
        <a href="connected-apps.php"><strong>Connected apps</strong><small>Review the apps linked to your Beyond ID.</small></a>
        <a href="#notification-preferences"><strong>Notification preferences</strong><small>Choose which alerts and emails you receive.</small></a>
        <a href="notifications.php"><strong>Notification inbox</strong><small>Review recent account alerts and updates.</small></a>
    </nav>
</section>
<?php else: ?>
<p><a class="app-back" href="settings.php">All settings</a></p>
<?php endif; ?>
<div class="card" id="preferences"><?php if ($preferencesOnly): ?><h1>Preferences</h1><?php else: ?><h2>Preferences</h2><?php endif; ?><?php if ($message): ?><p class="msg" role="status"><?= e($message) ?></p><?php endif; ?><?php if ($error): ?><p class="err" role="alert"><?= e($error) ?></p><?php endif; ?><form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><fieldset><legend>Language and time</legend><label for="settings-locale">Language and locale</label><select id="settings-locale" name="locale"><?php foreach ($locales as $value=>$label): ?><option value="<?= e($value) ?>" <?= $preferences['preferred_locale']===$value?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select><label for="settings-timezone">Time zone</label>
<select id="settings-timezone" name="timezone">
<?php foreach ($timezones as $zone): ?>
<option value="<?= e($zone) ?>" <?= $preferences['timezone'] === $zone ? 'selected' : '' ?>><?= e(str_replace('_', ' ', $zone)) ?></option>
<?php endforeach; ?>
</select></fieldset><fieldset><legend>Appearance</legend><label for="settings-theme">Theme preference</label><select id="settings-theme" name="theme"><?php foreach ($themes as $value=>$label): ?><option value="<?= $value ?>" <?= $preferences['theme']===$value?'selected':'' ?>><?= $label ?></option><?php endforeach; ?></select></fieldset><fieldset id="notification-preferences"><legend>Notifications</legend><label class="toggle"><input type="checkbox" name="in_app_notifications" <?= $preferences['in_app_notifications']?'checked':'' ?>><span><strong>In-app notifications</strong><br><small>Rewards, security notices, and app updates.</small></span></label><label class="toggle"><input type="checkbox" name="email_notifications" <?= $preferences['email_notifications']?'checked':'' ?>><span><strong>Account emails</strong></span></label><label class="toggle"><input type="checkbox" name="marketing_emails" <?= $preferences['marketing_emails']?'checked':'' ?>><span><strong>Product news</strong></span></label><?php foreach (['call_notifications' => 'Missed calls', 'sms_notifications' => 'Incoming SMS'] as $key => $label): ?><label class="toggle"><input type="checkbox" name="<?= e($key) ?>" <?= $preferences[$key] ? 'checked' : '' ?>><span><?= e($label) ?><br><small>Show alerts in Beyond ID notifications.</small></span></label><?php endforeach; ?></fieldset><button type="submit">Save preferences</button></form>
<form id="weather-settings" hidden>
    <fieldset>
        <legend>Dashboard weather</legend>
        <label class="toggle"><input id="weather-visible" type="checkbox" checked><span>Show Vancouver weather</span></label>
        <label for="weather-unit">Temperature unit</label>
        <select id="weather-unit"><option value="C">Celsius</option><option value="F">Fahrenheit</option></select>
        <p><small>Saved in this browser. Weather data by <a href="https://open-meteo.com/">Open-Meteo</a>.</small></p>
        <button type="submit">Save weather settings</button>
        <p id="weather-settings-status" role="status"></p>
    </fieldset>
</form>
<section aria-labelledby="connected-apps-title">
    <h2 id="connected-apps-title">Connected apps</h2>
    <p>Review which apps use your Beyond ID and manage their access.</p>
    <a class="app-back" href="connected-apps.php">Manage connected apps</a>
</section>
</div></main>
<?php if ($message !== ''): ?>
<script>
try {
    const preference = <?= json_encode($preferences['theme']) ?>;
    const theme = preference === 'system' ? (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light') : preference;
    localStorage.setItem('beyond-theme', theme);
    document.documentElement.dataset.theme = theme;
} catch {}
</script>
<?php endif; ?>
<script>
(() => {
    const form = document.getElementById('weather-settings');
    const visible = document.getElementById('weather-visible');
    const unit = document.getElementById('weather-unit');
    const status = document.getElementById('weather-settings-status');
    const key = 'beyond-dashboard-weather';
    try {
        const saved = JSON.parse(localStorage.getItem(key)) || {};
        visible.checked = saved.visible !== false;
        unit.value = saved.unit === 'F' ? 'F' : 'C';
    } catch {}
    form.hidden = false;
    form.addEventListener('submit', event => {
        event.preventDefault();
        try {
            localStorage.setItem(key, JSON.stringify({ visible: visible.checked, unit: unit.value }));
            status.textContent = 'Weather settings saved.';
        } catch {
            status.textContent = 'This browser could not save weather settings.';
        }
    });
})();
</script><?php require __DIR__ . '/../includes/dashboard-footer.php'; ?><script src="/assets/js/visitor-analytics.js" defer></script></body></html>
