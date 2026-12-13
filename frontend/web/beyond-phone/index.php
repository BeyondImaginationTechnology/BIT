<?php
declare(strict_types=1);

require_once __DIR__ . '/../beyond-id/includes/session.php';
require_once __DIR__ . '/../includes/ecosystem.php';
beyond_nav_bootstrap('Beyond Phone');
header('Cache-Control: no-store');

$requestHost = strtolower(preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')) ?? '');
$isPhoneSubdomain = $requestHost === 'phone.beyondimagination.co.technology';
$phoneHomeUrl = $isPhoneSubdomain ? '/' : '/beyond-phone/';
$messagesAppUrl = $isPhoneSubdomain ? '#sms' : '/beyond-messages/';
$messagesApiUrl = $isPhoneSubdomain ? '/api/messages.php' : '/beyond-messages/api/messages.php';
$messagesScriptUrl = ($isPhoneSubdomain ? 'https://beyondimagination.co.technology' : '')
    . '/beyond-messages/assets/app.js?v=phone-device-5';

$signedIn = !empty($_SESSION['user_id']);
$userName = trim((string)($_SESSION['name'] ?? ''));
if ($userName === '') {
    $userName = strstr((string)($_SESSION['email'] ?? 'Operator'), '@', true) ?: 'Operator';
}
$adminRole = strtolower(trim((string)($_SESSION['role'] ?? '')));
$adminEmail = strtolower(trim((string)($_SESSION['email'] ?? '')));
$isAdmin = $signedIn && (
    in_array($adminRole, ['admin', 'super_admin'], true) ||
    in_array($adminEmail, [
        'rosiergreg@gmail.com',
        'admin@beyondimagination.co.technology',
        'greg@beyondimagination.co.technology',
        'support@beyondimagination.co.technology',
    ], true)
);
$loginReturnUrl = $isPhoneSubdomain ? 'https://phone.beyondimagination.co.technology/' : $phoneHomeUrl;
$loginPath = '/beyond-id/auth/login.php?app=beyond-phone&return=' . rawurlencode($loginReturnUrl);
$loginUrl = $isPhoneSubdomain ? 'https://beyondimagination.co.technology' . $loginPath : $loginPath;
$logoutUrl = ($isPhoneSubdomain ? 'https://beyondimagination.co.technology' : '')
    . '/beyond-id/auth/logout.php?from=beyond-phone';
$adminTelecomUrl = ($isPhoneSubdomain ? 'https://beyondimagination.co.technology' : '') . '/beyond-id/admin/telecom.php';
$dialPrefill = htmlspecialchars(trim((string)($_GET['dial'] ?? '')), ENT_QUOTES, 'UTF-8');
$linePrefill = htmlspecialchars(trim((string)($_GET['line'] ?? '')), ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0b132b">
  <meta name="description" content="Beyond Data — Instant 5G/LTE eSIMs, Global Data Plans &amp; Bonus Calling/Messages.">
  <link rel="icon" type="image/png" href="assets/beyond-phone-icon.png?v=20261207-1">
  <link rel="apple-touch-icon" href="assets/beyond-phone-icon.png?v=20261207-1">
  <link rel="manifest" href="/beyond-phone/manifest.webmanifest?v=20261207-1">
  <title>Beyond Data — Instant 5G/LTE eSIMs, Global Data Plans &amp; Bonus Calling</title>
  <link rel="stylesheet" href="assets/beyond-phone-20261206.css?v=20261207-10">
  <link rel="stylesheet" href="assets/device.css?v=2.1">
</head>
<body data-dial-prefill="<?= $dialPrefill ?>" data-line-prefill="<?= $linePrefill ?>"
  data-prefill-to="<?= $dialPrefill ?>" data-prefill-line="<?= $linePrefill ?>"
  data-signed-in="<?= $signedIn ? '1' : '0' ?>"
  data-messages-api-url="<?= htmlspecialchars($messagesApiUrl, ENT_QUOTES, 'UTF-8') ?>">
  <header class="topbar wrap">
    <a class="brand" href="<?= htmlspecialchars($phoneHomeUrl, ENT_QUOTES, 'UTF-8') ?>" aria-label="Beyond Data Home">
      <span class="brand-icon"><img src="assets/beyond-phone-icon.png?v=20261207-1" alt="" width="34" height="34" style="border-radius:8px"></span>
      <span class="brand-text">
        <strong>BEYOND <b>DATA</b> <span class="beta-badge">5G eSIM</span></strong>
        <small>Instant 5G/LTE eSIMs · 130+ Countries · Bonus Dialer &amp; Messages</small>
      </span>
    </a>

    <nav class="primary-nav" aria-label="Beyond Data Navigation">
      <a href="#plans-esim-panel" aria-current="page">Data Plans</a>
      <a href="#numbers-panel">eSIMs</a>
      <div class="phone-mode-switch" role="group" aria-label="Bonus Calling and Messages">
        <a href="#dialer-panel" class="phone-mode-link" title="Bonus Free Calling Dialer">📞 Dialer</a>
        <a href="<?= htmlspecialchars($messagesAppUrl, ENT_QUOTES, 'UTF-8') ?>" class="phone-mode-link" data-sms-mode-link title="Bonus Messages app">💬 Messages</a>
      </div>
      <?php if ($signedIn): ?><a href="#call-history-panel">Call history</a><?php endif; ?>
      <a href="#buy-sell-panel">Trade In</a>
      <a href="#repair-unlock-panel">Repair &amp; Unlock</a>
      <?php if ($isAdmin): ?>
        <a href="<?= htmlspecialchars($adminTelecomUrl, ENT_QUOTES, 'UTF-8') ?>" class="admin-nav-link" title="Beyond Admin Switchboard &amp; Call History">⚙ Admin</a>
      <?php endif; ?>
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

  <?php if ($isAdmin): ?>
    <div class="wrap">
      <div class="admin-switchboard-bar">
        <span><strong>Administrator Console:</strong> Gateway Switchboard, IVR Simulator, and Call History telemetry live inside Beyond Admin.</span>
        <a href="<?= htmlspecialchars($adminTelecomUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline btn-sm">Open Switchboard &amp; Call History ↗</a>
      </div>
    </div>
  <?php endif; ?>

  <!-- Incoming Call Alert Bar -->
  <div id="incomingCallBanner" class="incoming-banner hidden" role="alert">
    <div class="incoming-info">
      <span class="pulse-ring"></span>
      <div>
        <strong id="incomingCallerLabel">Incoming Call...</strong>
        <small id="incomingRouteSub">Routed via Beyond West Gateway (+1-236-482-0613 · CAN/US West)</small>
      </div>
    </div>
    <div class="incoming-actions">
      <button type="button" id="btnAnswerIncoming" class="btn btn-success">Answer Call</button>
      <button type="button" id="btnDeclineIncoming" class="btn btn-danger">Decline</button>
    </div>
  </div>

  <main class="wrap main-grid">
    <!-- Left Column: Dialer & Keypad -->
    <section id="dialer-panel" class="card softphone-card" aria-label="WebRTC Softphone Dialer">
<div class="device-modes" role="group" aria-label="Phone mode"><button type="button" data-device-mode="dialer" aria-pressed="true">Dialer</button><button type="button" data-device-mode="sms" aria-pressed="false">Text / SMS</button></div><div id="device-dialer">
      <div class="card-header">
        <div>
          <span class="eyebrow">LIVE BEYOND PHONE</span>
          <h2><?= $signedIn ? 'Free Calling Dialer' : 'Always Free Phone' ?></h2>
        </div>
        <span id="callStateBadge" class="status-badge status-ready">READY</span>
      </div>

      <div class="caller-id-selector">
        <div class="gateway-selector-head">
          <label for="outboundGatewayBtn">Outbound Gateway &amp; Caller ID</label>
          <span class="gateway-key-hint">Global Calling · 30+ Country Codes</span>
        </div>
        <select id="outboundLineSelect" class="hidden" aria-hidden="true"></select>
        <div id="outboundGatewayDropdown" class="gateway-model-picker">
          <button type="button" id="outboundGatewayBtn" class="gateway-model-trigger" aria-haspopup="listbox" aria-expanded="false">
            <span class="gateway-trigger-left">
              <span class="gateway-status-dot"></span>
              <span id="outboundGatewayLabel" class="gateway-trigger-title">+1 (786) 850-4670 · Beyond US East Gateway</span>
            </span>
            <span class="gateway-trigger-right">
              <span id="outboundGatewayPill" class="gateway-status-pill pill-ready">Ready</span>
              <span class="gateway-chevron" aria-hidden="true">▾</span>
            </span>
          </button>
          <div id="outboundGatewayMenu" class="gateway-model-menu hidden" role="listbox" aria-label="Beyond Gateways and International Country Codes"></div>
        </div>
      </div>

      <div class="dial-display-box">
        <input type="text" id="dialInput" class="dial-input" placeholder="+1 (236) 482-0613" autocomplete="off">
        <button type="button" id="btnBackspace" class="backspace-btn" title="Backspace" aria-label="Backspace">⌫</button>
      </div>
      <div class="dial-hint" id="dialHint"><?= $signedIn ? 'Call US and Canada numbers with your included free minutes. Plan limits apply.' : 'Call any US or Canada number free for 1 minute—no sign-up needed. Sign in for your own number &amp; full calling.' ?> <a href="<?= htmlspecialchars($messagesAppUrl, ENT_QUOTES, 'UTF-8') ?>" data-sms-mode-link style="color:#38bdf8">Open SMS messages</a>.</div>
      <p class="dial-hint">Planned US East gateway: +1 (786) 850-4670 (North Dade, Florida).</p>

      <!-- Active Call HUD -->
      <div id="activeCallHud" class="active-call-hud hidden">
        <div class="hud-top">
          <span id="hudRoutingBadge" class="route-tag">LIVE BEYOND PHONE</span>
          <span id="hudTimer" class="hud-timer">00:00</span>
        </div>
        <div id="hudRemoteNumber" class="hud-remote">+1 (833) 777-0504</div>
        <div id="hudNotes" class="hud-notes">HD Beyond Phone Voice Active</div>
        <div class="audio-visualizer" id="audioVisualizer" aria-hidden="true">
          <span></span><span></span><span></span><span></span><span></span><span></span><span></span><span></span>
        </div>
        <div class="hud-controls">
          <button type="button" id="btnToggleMute" class="btn btn-secondary btn-sm">🎤 Mute</button>
          <button type="button" id="btnToggleHold" class="btn btn-secondary btn-sm">⏸ Hold</button>
          <button type="button" id="btnToggleSpeaker" class="btn btn-secondary btn-sm">🔊 Speaker</button>
        </div>
      </div>

      <!-- 12-Key DTMF Pad -->
      <div class="keypad-grid" role="group" aria-label="Telephone Keypad">
        <button type="button" class="key-btn" data-digit="1"><strong>1</strong><small>OO</small></button>
        <button type="button" class="key-btn" data-digit="2"><strong>2</strong><small>ABC</small></button>
        <button type="button" class="key-btn" data-digit="3"><strong>3</strong><small>DEF</small></button>
        <button type="button" class="key-btn" data-digit="4"><strong>4</strong><small>GHI</small></button>
        <button type="button" class="key-btn" data-digit="5"><strong>5</strong><small>JKL</small></button>
        <button type="button" class="key-btn" data-digit="6"><strong>6</strong><small>MNO</small></button>
        <button type="button" class="key-btn" data-digit="7"><strong>7</strong><small>PQRS</small></button>
        <button type="button" class="key-btn" data-digit="8"><strong>8</strong><small>TUV</small></button>
        <button type="button" class="key-btn" data-digit="9"><strong>9</strong><small>WXYZ</small></button>
        <button type="button" class="key-btn" data-digit="*"><strong>*</strong><small>EXT</small></button>
        <button type="button" class="key-btn" data-digit="0"><strong>0</strong><small>+</small></button>
        <button type="button" class="key-btn" data-digit="#"><strong>#</strong><small>SEND</small></button>
      </div>

      <div class="call-action-row">
        <button type="button" id="btnPlaceCall" class="btn btn-call">📞 Place Voice Call</button>
        <button type="button" id="btnHangupCall" class="btn btn-hangup hidden">✖ End Call</button>
      </div>

      <div class="quick-test-lines">
        <span>Quick Actions:</span>
        <a class="chip-btn" href="<?= htmlspecialchars($messagesAppUrl, ENT_QUOTES, 'UTF-8') ?>" data-sms-mode-link style="text-decoration:none">💬 Open Messages</a>
        <a class="chip-btn" href="#voicemail-panel">📬 Voicemail</a>
        <button type="button" class="chip-btn" data-quick-dial="+18337770504">Support (+1 833-777-0504)</button>
      </div>
    </div><div id="device-sms" hidden>
<h2>Text / SMS</h2>
<label for="activeLineSelect">Send from</label><select id="activeLineSelect" class="input-select"></select>
<label for="newRecipientInput">Recipient</label>
<div class="device-recipient"><input id="newRecipientInput" type="tel" class="input-text" placeholder="Phone number or extension"><button id="btnStartThread" type="button" class="btn btn-secondary">Open</button></div>
<div class="device-log-heading"><h3>Conversations</h3><button id="btnRefreshSms" type="button" class="chip-btn">Refresh</button></div>
<div id="threadsList" aria-label="Conversations"></div>
<small id="chatLineEyebrow"></small><h3 id="chatPeerTitle">Select a conversation</h3>
<a id="btnCallPeerInPhone" href="<?= htmlspecialchars($phoneHomeUrl, ENT_QUOTES, 'UTF-8') ?>" class="chip-btn">Call this number</a>
<div id="chatMessagesBox" role="log" aria-label="Message history" aria-live="polite"></div>
<form id="sendSmsForm"><label for="channelSelect">Channel</label><select id="channelSelect" class="input-select" style="margin-bottom:8px"><option value="sms">💬 SMS / MMS</option><option value="whatsapp">🟢 WhatsApp</option><option value="ig_dm">📸 Instagram DM</option><option value="fb_dm">🔵 Messenger</option><option value="beyond_dm">✨ Beyond DM</option></select><label for="smsBodyInput">Message</label><textarea id="smsBodyInput" rows="3" class="input-text" placeholder="Write a message"></textarea><button type="submit" class="btn btn-primary">Send Message</button></form>
</div>    </section>

    <!-- Right Column: Plans & eSIM (Top), Numbers, Buy/Sell, Repair & Unlock -->
    <div class="workspace-col">
      <!-- 1. Plans & eSIM (Data-First Flagship) -->
      <section id="plans-esim-panel" class="card">
        <div class="card-header">
          <div>
            <span class="eyebrow">5G / LTE WIRELESS DATA · INSTANT DIGITAL SIM</span>
            <h2>Data Plans</h2>
          </div>
          <div class="plan-term-toggle" id="planTermToggle" role="group" aria-label="Billing Term">
            <button type="button" class="plan-term-btn is-active" data-term="1">1 Mo</button>
            <button type="button" class="plan-term-btn" data-term="3">3 Mo <span class="term-save">-10%</span></button>
            <button type="button" class="plan-term-btn" data-term="6">6 Mo <span class="term-save">-15%</span></button>
            <button type="button" class="plan-term-btn" data-term="12">12 Mo <span class="term-save">-25%</span></button>
          </div>
          <?php if ($signedIn): ?>
            <button type="button" id="btnToggleEsimForm" class="btn btn-accent btn-sm">+ Activate eSIM Profile</button>
          <?php else: ?>
            <a class="btn btn-accent btn-sm" href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>">Sign in to manage eSIMs</a>
          <?php endif; ?>
        </div>

        <form id="provisionEsimForm" class="provision-form hidden">
          <div class="form-row">
            <div class="form-group">
              <label for="esimPlanSelect">Select Data Plan</label>
              <select id="esimPlanSelect" class="input-select"></select>
            </div>
            <div class="form-group">
              <label for="esimLinkedLine">Pair with Beyond Phone Line</label>
              <select id="esimLinkedLine" class="input-select"></select>
            </div>
          </div>
          <div class="form-actions">
            <button type="submit" class="btn btn-accent">Generate eSIM Profile (ICCID + LPA)</button>
            <button type="button" id="btnCancelEsim" class="btn btn-outline">Cancel</button>
          </div>
        </form>

        <div class="sub-header">
          <h3>5G / LTE Data + Talk &amp; Text Plans</h3>
          <small>1 Phone #, All Your Devices · Instant eSIM activation across Canada, US &amp; 130+ countries.</small>
        </div>
        <div id="dataPlansGrid" class="device-grid"></div>
        <figure style="margin:20px 0">
          <img src="assets/beyond-phone-plan-pricing-20261206.svg" width="1600" height="1100" alt="Beyond Phone plan price estimates: 3GB $15, 10GB $35, 20GB $50, 50GB $75, and Canada US Pro unlimited data $80 promotional price, with estimated 3, 6, and 12 month prepaid rates." style="display:block;width:100%;height:auto;border:1px solid #2b3d53;border-radius:16px">
        </figure>

        <div class="sub-header">
          <h3>Your eSIM Profiles</h3>
          <small>Live eSIM ICCID, SM-DP+ server, activation LPA, and data usage profiles.</small>
        </div>
        <div id="esimsList" class="numbers-grid" style="margin-bottom:20px"></div>

        <div class="rates-strip">
          <span><strong>Standard CA/US Pay-As-You-Go:</strong> $0.02 CAD/min Voice · $0.02 CAD/SMS Text · <strong>Global Calling (130+ Countries)</strong> Included on 10GB+ Plans · <strong>$0.00</strong> App-to-App</span>
        </div>
      </section>

      <!-- 2. Numbers -->
      <?php if ($signedIn): ?>
      <section id="call-history-panel" class="card">
        <div class="card-header"><h2>Call history</h2></div>
        <div id="callHistoryList" style="overflow-x:auto">Loading call history…</div>
      </section>
      <?php endif; ?>
      <section id="voicemail-panel" class="card">
        <div class="card-header"><h2>Voicemail</h2></div>
        <p>Voicemail playback isn’t available in Beyond Phone yet.</p>
      </section>
      <section id="numbers-panel" class="card">
        <div class="card-header">
          <div>
            <span class="eyebrow">GET A NUMBER</span>
            <h2>eSIMs</h2>
          </div>
          <div style="display:flex;gap:8px;flex-wrap:wrap">
            <button type="button" class="btn btn-outline btn-sm" disabled>⇄ Port-In (Coming Soon)</button>
            <?php if ($signedIn): ?>
              <button type="button" id="btnToggleProvisionForm" class="btn btn-primary btn-sm">+ Get Number ($2 CAD)</button>
            <?php else: ?>
              <a class="btn btn-primary btn-sm" href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>">Sign in to manage lines</a>
            <?php endif; ?>
          </div>
        </div>

        <form id="provisionNumberForm" class="provision-form hidden">
          <div class="form-row">
            <div class="form-group">
              <label for="provCountry">Country</label>
              <select id="provCountry" class="input-select">
                <option value="CA" selected>Canada</option>
                <option value="US">United States</option>
              </select>
            </div>
            <div class="form-group">
              <label for="provAreaCode">Area Code</label>
              <select id="provAreaCode" class="input-select"></select>
            </div>
            <div class="form-group">
              <label for="provFirst3">Custom First 3 (Optional)</label>
              <input type="text" id="provFirst3" class="input-text" placeholder="e.g. 258" maxlength="3" inputmode="numeric">
            </div>
            <div class="form-group">
              <label for="provCustomExt">Custom Last 4 (Optional)</label>
              <input type="text" id="provCustomExt" class="input-text" placeholder="e.g. 7810" maxlength="4" inputmode="numeric">
            </div>
            <div class="form-group">
              <label for="provSimType">SIM Type</label>
              <select id="provSimType" class="input-select">
                <option value="esim">eSIM (Instant Digital Activation)</option>
                <option value="physical">Physical SIM (Shipped Card)</option>
              </select>
            </div>
          </div>
          <p class="section-lead" id="provisionSimShippingNote">Physical SIM card: $5 CAD · Canada shipping: Free.</p>
          <div class="form-actions" style="align-items:center;justify-content:space-between;flex-wrap:wrap">
            <span class="fee-badge">New Number Fee: <strong>$2.00 CAD</strong></span>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
              <button type="submit" class="btn btn-primary">Provision Number + SIM</button>
              <button type="button" id="btnCancelProvision" class="btn btn-outline">Cancel</button>
            </div>
          </div>
        </form>

        <p class="empty-state">Number porting is not available yet. No eligibility checks, transfer requests, or fees are processed.</p>

        <div id="numbersList" class="numbers-grid"></div>
      </section>

      <!-- 3. Buy / Sell Phone -->
      <section id="buy-sell-panel" class="card">
        <div class="card-header">
          <div>
            <span class="eyebrow">BEYOND MOBILE MARKETPLACE</span>
            <h2>Trade In</h2>
          </div>
          <a href="/market/" class="btn btn-outline btn-sm">Browse Beyond Market ↗</a>
        </div>

        <div class="device-grid">
          <article class="device-card">
            <div class="device-head">
              <strong>iPhone 16 Pro · Factory Unlocked</strong>
              <span class="ext-pill">5G · Dual eSIM</span>
            </div>
            <p class="device-meta">256 GB · Unlocked for Canada, US &amp; Global eSIM roaming. Ready for Beyond Phone &amp; Messages.</p>
            <div class="device-foot">
              <strong class="device-price">$1,199 CAD</strong>
              <button type="button" class="btn btn-primary btn-sm" data-buy-device="iPhone 16 Pro (256GB Unlocked)">Reserve</button>
            </div>
          </article>

          <article class="device-card">
            <div class="device-head">
              <strong>Samsung Galaxy S25 · Unlocked</strong>
              <span class="ext-pill">5G · eSIM + Nano</span>
            </div>
            <p class="device-meta">256 GB · North American unlocked 5G bands with dual-SIM standby.</p>
            <div class="device-foot">
              <strong class="device-price">$949 CAD</strong>
              <button type="button" class="btn btn-primary btn-sm" data-buy-device="Samsung Galaxy S25 (256GB Unlocked)">Reserve</button>
            </div>
          </article>

          <article class="device-card">
            <div class="device-head">
              <strong>Google Pixel 9 · Unlocked</strong>
              <span class="ext-pill">5G · Clean OS</span>
            </div>
            <p class="device-meta">128 GB · Factory unlocked with native eSIM support for Canada &amp; US travel.</p>
            <div class="device-foot">
              <strong class="device-price">$779 CAD</strong>
              <button type="button" class="btn btn-primary btn-sm" data-buy-device="Google Pixel 9 (128GB Unlocked)">Reserve</button>
            </div>
          </article>
        </div>

        <form id="tradeInForm" class="provision-form" style="margin-top:16px;margin-bottom:0">
          <div class="sub-header">
            <h3>Sell or Trade In Your Phone</h3>
            <small>Get an instant buyback estimate in CAD or Beyond Market credit.</small>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label for="tradeBrand">Device Model</label>
              <select id="tradeBrand" class="input-select">
                <option value="620">Apple iPhone (14 / 15 / 16 Series)</option>
                <option value="480">Samsung Galaxy (S23 / S24 / S25)</option>
                <option value="390">Google Pixel (8 / 9 Series)</option>
                <option value="220">Other Unlocked 5G Smartphone</option>
              </select>
            </div>
            <div class="form-group">
              <label for="tradeStorage">Storage</label>
              <select id="tradeStorage" class="input-select">
                <option value="1.0">128 GB</option>
                <option value="1.15">256 GB</option>
                <option value="1.3">512 GB / 1 TB</option>
              </select>
            </div>
            <div class="form-group">
              <label for="tradeCondition">Condition</label>
              <select id="tradeCondition" class="input-select">
                <option value="1.0">Mint / Flawless</option>
                <option value="0.82">Good (Light Wear)</option>
                <option value="0.55">Fair (Cracked Glass / Wear)</option>
              </select>
            </div>
          </div>
          <div class="form-actions" style="align-items:center;justify-content:space-between;flex-wrap:wrap">
            <div id="tradeInQuoteOutput" class="quote-result">Estimated Offer: <strong>$620 CAD</strong></div>
            <button type="submit" class="btn btn-accent btn-sm">Lock In Buyback Quote</button>
          </div>
        </form>
      </section>

      <!-- 4. Repair & Unlock -->
      <section id="repair-unlock-panel" class="card">
        <div class="card-header">
          <div>
            <span class="eyebrow">DEVICE CARE · CARRIER IMEI UNLOCK</span>
            <h2>Repair &amp; Unlock</h2>
          </div>
          <span class="ext-pill">Same-Day Repair · All CA/US Carriers</span>
        </div>

        <div class="device-grid" style="margin-bottom:16px">
          <article class="device-card">
            <div class="device-head">
              <strong>Screen / OLED Replacement</strong>
              <span class="ext-pill">From $119</span>
            </div>
            <p class="device-meta">OEM-grade OLED &amp; TrueTone glass replacement for iPhone, Galaxy, and Pixel devices with 90-day warranty.</p>
            <div class="device-foot">
              <small style="color:#94a3b8">Est. 45–60 mins</small>
              <button type="button" class="btn btn-outline btn-sm" data-book-repair="Screen / OLED Replacement">Book Repair</button>
            </div>
          </article>

          <article class="device-card">
            <div class="device-head">
              <strong>Battery &amp; Charging Port</strong>
              <span class="ext-pill">From $69</span>
            </div>
            <p class="device-meta">High-cycle battery swaps, USB-C / Lightning port micro-soldering, and water-damage diagnostics.</p>
            <div class="device-foot">
              <small style="color:#94a3b8">Est. 30–45 mins</small>
              <button type="button" class="btn btn-outline btn-sm" data-book-repair="Battery / Charging Port Repair">Book Repair</button>
            </div>
          </article>

          <article class="device-card">
            <div class="device-head">
              <strong>Back Glass &amp; Camera Lens</strong>
              <span class="ext-pill">From $89</span>
            </div>
            <p class="device-meta">Laser back-glass restoration, MagSafe coil replacement, and sapphire camera lens repairs.</p>
            <div class="device-foot">
              <small style="color:#94a3b8">Same-day service</small>
              <button type="button" class="btn btn-outline btn-sm" data-book-repair="Back Glass / Camera Repair">Book Repair</button>
            </div>
          </article>
        </div>

        <form id="unlockCheckForm" class="provision-form" style="margin-bottom:0">
          <div class="sub-header">
            <h3>Carrier Phone Unlock &amp; BYOD IMEI Check</h3>
            <small>Dial <code>*#06#</code> on your phone to get your 15-digit IMEI for permanent SIM/eSIM unlock &amp; compatibility check.</small>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label for="unlockImei">15-Digit Device IMEI</label>
              <input type="text" id="unlockImei" class="input-text" placeholder="e.g. 353912108472915" maxlength="17" autocomplete="off">
            </div>
            <div class="form-group">
              <label for="unlockCarrier">Original Carrier</label>
              <select id="unlockCarrier" class="input-select">
                <option value="Rogers / Fido (Canada)">Rogers / Fido (Canada)</option>
                <option value="Bell / Virgin Plus (Canada)">Bell / Virgin Plus (Canada)</option>
                <option value="Telus / Koodo (Canada)">Telus / Koodo (Canada)</option>
                <option value="Freedom Mobile (Canada)">Freedom Mobile (Canada)</option>
                <option value="AT&amp;T (United States)">AT&amp;T (United States)</option>
                <option value="T-Mobile (United States)">T-Mobile (United States)</option>
                <option value="Verizon (United States)">Verizon (United States)</option>
              </select>
            </div>
          </div>
          <div class="form-actions" style="align-items:center;gap:14px;flex-wrap:wrap">
            <button type="submit" class="btn btn-primary">🔓 Check IMEI &amp; Request Unlock</button>
            <div id="unlockStatusResult" class="quote-result"></div>
          </div>
        </form>
      </section>
    </div>
  </main>

  <!-- Pop-up Wizard Modal for Get Number & Port Number -->
  <div id="lineWizardModal" class="wizard-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="wizardTitle">
    <div class="wizard-dialog">
      <div class="wizard-header">
        <div>
          <span class="eyebrow" id="wizardEyebrow">BEYOND PHONE PROVISIONING WIZARD</span>
          <h3 id="wizardTitle">Get a New Number + SIM</h3>
        </div>
        <button type="button" id="btnCloseWizard" class="wizard-close" aria-label="Close wizard">✕</button>
      </div>

      <div class="wizard-steps" id="wizardStepsBar">
        <span class="wizard-step-pill active" data-step-pill="1">1. Configure</span>
        <span class="wizard-step-pill" data-step-pill="2">2. SIM &amp; Details</span>
        <span class="wizard-step-pill" data-step-pill="3">3. Confirm</span>
      </div>

      <!-- Get Number Wizard Body -->
      <div id="wizardGetNumberBody" class="wizard-body">
        <div class="wizard-pane" data-wiz-pane="1">
          <div class="form-row">
            <div class="form-group">
              <label for="wizCountry">Country</label>
              <select id="wizCountry" class="input-select">
                <option value="CA" selected>Canada</option>
                <option value="US">United States</option>
              </select>
            </div>
            <div class="form-group">
              <label for="wizAreaCode">Area Code</label>
              <select id="wizAreaCode" class="input-select"></select>
            </div>
            <div class="form-group">
              <label for="wizFirst3">Custom First 3 (Optional)</label>
              <input type="text" id="wizFirst3" class="input-text" placeholder="e.g. 258" maxlength="3" inputmode="numeric">
            </div>
            <div class="form-group">
              <label for="wizLast4">Custom Last 4 (Optional)</label>
              <input type="text" id="wizLast4" class="input-text" placeholder="e.g. 7810" maxlength="4" inputmode="numeric">
            </div>
            <div class="form-group">
              <label for="wizLineLabel">Line Label</label>
              <input type="text" id="wizLineLabel" class="input-text" value="Personal Line" placeholder="e.g. Work, Personal">
            </div>
          </div>
          <div class="wizard-preview-box" id="wizNumberPreview">Preview: +1 (236) 304-XXXX</div>
        </div>

        <div class="wizard-pane hidden" data-wiz-pane="2">
          <div class="form-group" style="margin-bottom:12px">
            <label for="wizSimType">Select SIM Type</label>
            <select id="wizSimType" class="input-select">
              <option value="esim">eSIM — Instant Digital QR / LPA Activation</option>
              <option value="physical">Physical SIM — Mailed 3-in-1 SIM Card</option>
            </select>
          </div>
          <div class="fee-callout">
            <span>New Number Provisioning Fee</span>
            <strong>$2.00 CAD</strong>
          </div>
          <p class="section-lead" id="wizSimShippingNote">Physical SIM card: $5 CAD · Canada shipping: Free.</p>
        </div>

        <div class="wizard-pane hidden" data-wiz-pane="3">
          <div class="wizard-summary-box" id="wizGetSummary"></div>
          <div class="fee-callout hidden" id="physicalSimFee" style="margin-top:12px">
            <span>Physical SIM (if selected)</span>
            <strong>$5.00 CAD</strong>
          </div>
          <div class="fee-callout hidden" id="shippingFee" style="margin-top:8px">
            <span id="wizShippingLabel">Canada Shipping</span>
            <strong>Free</strong>
          </div>
          <div class="fee-callout" style="margin-top:8px">
            <span>One-Time Activation Fee</span>
            <strong>$2.00 CAD</strong>
          </div>
        </div>
      </div>

      <div class="wizard-footer">
        <button type="button" id="btnWizBack" class="btn btn-outline hidden">← Back</button>
        <div style="margin-left:auto;display:flex;gap:8px">
          <button type="button" id="btnWizNext" class="btn btn-primary">Next →</button>
          <button type="button" id="btnWizFinish" class="btn btn-accent hidden">Confirm &amp; Provision</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Guest Region, Currency & Terms/Privacy Consent Modal -->
  <div id="guestOnboardingModal" class="wizard-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="guestModalTitle">
    <div class="wizard-dialog">
      <div class="wizard-header">
        <div>
          <span class="eyebrow">WELCOME TO BEYOND PHONE</span>
          <h3 id="guestModalTitle">Choose Region &amp; Currency</h3>
        </div>
      </div>
      <div class="wizard-body">
        <p class="section-lead" style="margin-bottom:12px">Select your preferred region and currency. We save your preferences in cookies so you won't be asked again.</p>
        <div class="form-row">
          <div class="form-group">
            <label for="guestRegionSelect">Region</label>
            <select id="guestRegionSelect" class="input-select">
              <option value="CA">🇨🇦 Canada (CAD)</option>
              <option value="US">🇺🇸 United States (USD)</option>
            </select>
          </div>
        </div>
        <label class="guest-consent-box">
          <input type="checkbox" id="guestTermsCheckbox">
          <span>I agree to the <a href="/beyond-id/auth/terms.php" target="_blank" rel="noopener">Terms &amp; Conditions</a> and <a href="/beyond-id/auth/privacy.php" target="_blank" rel="noopener">Privacy Policy</a>, and consent to saving my region/currency preferences in cookies.</span>
        </label>
        <div id="guestConsentError" class="hidden" style="color:#f87171;font-size:0.82rem;margin-top:8px">Please accept the Terms &amp; Conditions and Privacy Policy to continue.</div>
      </div>
      <div class="wizard-footer">
        <div style="margin-left:auto">
          <button type="button" id="btnGuestSavePrefs" class="btn btn-accent">Save Preferences &amp; Continue</button>
        </div>
      </div>
    </div>
  </div>

  <audio id="remoteAudio" autoplay playsinline style="display:none"></audio>
  <div id="toastNotice" class="toast hidden" role="status"></div>
  <script src="https://cdn.jsdelivr.net/npm/@telnyx/webrtc@2.28.2/lib/bundle.js"></script>
          <script src="assets/beyond-phone-20261206-3.js?v=20261207-10"></script>
  <script src="<?= htmlspecialchars($messagesScriptUrl, ENT_QUOTES, 'UTF-8') ?>"></script>
  <script src="assets/device.js?v=1.3"></script>
  <style>
    #beyond-os-shell .bos-row { flex-wrap: nowrap !important; gap: 10px !important; }
    #beyond-os-shell .bos-home { flex: 0 0 auto !important; }
    #beyond-os-shell .bos-site-nav { order: 0 !important; flex: 1 1 0% !important; min-width: 0 !important; width: auto !important; margin: 0 4px !important; padding-top: 0 !important; overflow-x: auto !important; overflow-y: hidden !important; justify-content: flex-start !important; gap: 10px !important; }
    #beyond-os-shell .bos-actions { flex: 0 0 auto !important; }
    @media (max-width: 1280px) {
      #beyond-os-shell .bos-search-wrap { width: 130px !important; }
      #beyond-os-shell .bos-site-nav { gap: 8px !important; }
    }
  </style>
  <script>
    (function(){
      var img = document.querySelector('#beyond-os-shell .bos-current-icon img') || document.querySelector('#beyond-os-shell img.bos-current-icon');
      if (img) img.src = 'assets/beyond-phone-icon.png?v=20261207-1';
    })();
  </script>
</body>
</html>
