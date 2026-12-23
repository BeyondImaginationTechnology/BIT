<?php
declare(strict_types=1);

$ecosystemFile = __DIR__ . '/../includes/ecosystem.php';
if (is_file($ecosystemFile)) {
    require_once $ecosystemFile;
}

$signedIn = !empty($_SESSION['user_id']);
$userName = (string)($_SESSION['name'] ?? ($_SESSION['user']['name'] ?? 'Member'));
$loginUrl = '/beyond-id/auth/login.php?return_to=' . rawurlencode('/beyond-data/');
$logoutUrl = '/beyond-id/auth/logout.php?return_to=' . rawurlencode('/beyond-data/');
$phoneUrl = '/beyond-phone/';
$messagesUrl = '/beyond-messages/';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Beyond Data — Instant 5G/LTE eSIMs &amp; Global Data Plans across 130+ countries.">
  <link rel="icon" type="image/png" href="/beyond-phone/assets/beyond-phone-icon.png?v=20261207-1">
  <link rel="apple-touch-icon" href="/beyond-phone/assets/beyond-phone-icon.png?v=20261207-1">
  <title>Beyond Data — Instant 5G/LTE eSIMs &amp; Global Data Plans</title>
  <link rel="stylesheet" href="/beyond-phone/assets/beyond-phone-20261206.css?v=20261217-2">
</head>
<body data-signed-in="<?= $signedIn ? '1' : '0' ?>" data-messages-api-url="/beyond-messages/api/messages.php">
  <header class="topbar wrap">
    <a class="brand" href="/beyond-data/" aria-label="Beyond Data Home">
      <span class="brand-icon"><img src="/beyond-phone/assets/beyond-phone-icon.png?v=20261207-1" alt="" width="34" height="34" style="border-radius:8px"></span>
      <span class="brand-text">
        <strong>BEYOND <b>DATA</b> <span class="beta-badge">5G eSIM</span></strong>
        <small>Instant 5G/LTE eSIMs · 130+ Countries</small>
      </span>
    </a>

    <nav class="primary-nav" aria-label="Beyond Data Navigation">
      <a href="#plans-esim-panel" aria-current="page">Data Plans</a>
      <a href="#numbers-panel">My eSIMs</a>
      <a href="<?= htmlspecialchars($phoneUrl, ENT_QUOTES, 'UTF-8') ?>">📞 Beyond Phone</a>
      <a href="<?= htmlspecialchars($messagesUrl, ENT_QUOTES, 'UTF-8') ?>">💬 Messages</a>
    </nav>

    <div class="user-controls">
      <button type="button" id="btnRegionPrefs" class="btn btn-outline btn-sm" title="Region &amp; Currency Preferences"><span id="regionPrefsLabel">🇨🇦 CAD</span></button>
      <?php if ($signedIn): ?>
        <span class="user-badge"><?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?></span>
        <a class="btn btn-outline btn-sm" href="<?= htmlspecialchars($logoutUrl, ENT_QUOTES, 'UTF-8') ?>">Sign out</a>
      <?php else: ?>
        <a class="btn btn-outline btn-sm" href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>">Sign in with Beyond ID</a>
      <?php endif; ?>
    </div>
  </header>

  <main class="wrap" style="padding-top:18px;padding-bottom:48px;">
    <section id="plans-esim-panel" class="card">
      <div class="card-header">
        <div>
          <span class="eyebrow">5G / LTE WIRELESS DATA · INSTANT DIGITAL SIM</span>
          <h2>International Data Plans</h2>
        </div>
        <div class="plan-term-toggle" id="planTermToggle" role="group" aria-label="Billing Term">
          <button type="button" class="plan-term-btn" data-term="1">1 Mo</button>
          <button type="button" class="plan-term-btn" data-term="3">3 Mo <span class="term-save">-10%</span></button>
          <button type="button" class="plan-term-btn" data-term="6">6 Mo <span class="term-save">-15%</span></button>
          <button type="button" class="plan-term-btn is-active" data-term="12">12 Mo <span class="term-save">-25%</span></button>
        </div>
        <?php if ($signedIn): ?>
          <button type="button" id="btnToggleEsimForm" class="btn btn-accent btn-sm">+ Activate eSIM Profile</button>
        <?php else: ?>
          <a class="btn btn-accent btn-sm" href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>">Sign in to manage eSIMs</a>
        <?php endif; ?>
      </div>

      <div id="dataPlansGrid" class="device-grid" style="margin-top:16px;"></div>
    </section>

    <section id="numbers-panel" class="card" style="margin-top:20px;">
      <div class="card-header">
        <div>
          <span class="eyebrow">ACTIVE DIGITAL SIMS</span>
          <h2>My eSIM Profiles</h2>
        </div>
      </div>
      <div id="esimList" class="esim-grid">
        <p class="muted">Sign in with Beyond ID to view or activate your eSIM QR profiles.</p>
      </div>
    </section>
  </main>

  <script src="/beyond-phone/assets/beyond-phone-20261206-3.js?v=20261217-2"></script>
</body>
</html>
