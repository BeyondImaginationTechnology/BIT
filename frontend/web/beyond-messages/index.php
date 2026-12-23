<?php
declare(strict_types=1);

require_once __DIR__ . '/../beyond-id/includes/session.php';
require_once __DIR__ . '/../includes/ecosystem.php';
beyond_nav_bootstrap('Beyond Messages');
header('Cache-Control: no-store');

$signedIn = !empty($_SESSION['user_id']);
$userName = trim((string)($_SESSION['name'] ?? ''));
if ($userName === '') {
    $userName = strstr((string)($_SESSION['email'] ?? 'Operator'), '@', true) ?: 'Operator';
}
$loginUrl = '/beyond-id/auth/login.php?app=beyond-messages&return=' . rawurlencode('/beyond-messages/');
$prefillTo = htmlspecialchars(trim((string)($_GET['to'] ?? '')), ENT_QUOTES, 'UTF-8');
$prefillLine = htmlspecialchars(trim((string)($_GET['line'] ?? '')), ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#06141f">
  <meta name="description" content="Beyond Messages — Multi-Line Cloud SMS Inbox with toll-free and regional gateways.">
  <title>Beyond Messages — Cloud SMS &amp; Telnyx Gateway Inbox</title>
  <link rel="stylesheet" href="assets/app.css?v=1.3.0">
</head>
<body data-prefill-to="<?= $prefillTo ?>" data-prefill-line="<?= $prefillLine ?>"
  data-messages-api-url="/beyond-messages/api/messages.php">
  <header class="topbar wrap">
    <a class="brand" href="/beyond-messages/" aria-label="Beyond Messages Home">
      <span class="brand-icon">💬</span>
      <span class="brand-text">
        <strong>BEYOND <b>MESSAGES</b></strong>
        <small>MULTI-LINE SMS &amp; TELNYX GATEWAY ROUTER</small>
      </span>
    </a>

    <nav class="primary-nav" aria-label="Beyond Messages Navigation">
      <div class="phone-mode-switch" role="group" aria-label="Switch between phone and SMS">
        <a href="/beyond-phone/" class="phone-mode-link" data-phone-mode-link title="Open Beyond Phone Dialer">📞 Phone</a>
        <a href="#inbox-workspace" class="phone-mode-link" aria-current="page">💬 SMS</a>
      </div>
      <a href="#gateway-sms-simulator">Telnyx SMS Simulator</a>
    </nav>

    <div class="user-controls">
      <span class="gateway-pill" id="smsGatewayPill">Default SMS Gateway: +1 (833) 777-0504</span>
      <?php if ($signedIn): ?>
        <span class="user-badge"><?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?></span>
      <?php else: ?>
        <a class="btn btn-outline btn-sm" href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>">Sign in with Beyond ID</a>
      <?php endif; ?>
    </div>
  </header>

  <main class="wrap">
    <!-- Top Control Strip: Active Virtual Line Filter + Compose New Thread -->
    <section class="control-strip card">
      <div class="line-filter-box">
        <label for="activeLineSelect">Active Virtual SMS Line &amp; Extension</label>
        <select id="activeLineSelect" class="input-select"></select>
      </div>
      <div class="new-thread-box">
        <label for="newRecipientInput">Start New Conversation (10-Digit E.164 or 4-Digit EXT)</label>
        <div class="inline-row">
          <input type="text" id="newRecipientInput" class="input-text" placeholder="Phone number or 4-digit extension" value="<?= $prefillTo ?>">
          <button type="button" id="btnStartThread" class="btn btn-primary">New Thread</button>
          <button type="button" id="btnQuickProvisionSmsLine" class="btn btn-outline">+ New 10-Digit Line</button>
        </div>
      </div>
    </section>

    <!-- Main Messaging Workspace: Left Thread Sidebar + Right Live Chat -->
    <section id="inbox-workspace" class="messaging-grid">
      <aside class="card threads-sidebar" aria-label="Conversation Threads">
        <div class="sidebar-header">
          <h2>Conversations</h2>
          <button type="button" id="btnRefreshSms" class="btn btn-outline btn-sm">↻ Sync</button>
          <button type="button" id="btnClearSmsInbox" class="btn btn-outline btn-sm">Clear SMS inbox</button>
        </div>
        <div id="threadsList" class="threads-list"></div>
      </aside>

      <section class="card chat-panel" aria-label="Active SMS Conversation">
        <div class="chat-header">
          <div>
            <span class="eyebrow" id="chatLineEyebrow">VIRTUAL LINE INBOX</span>
            <h2 id="chatPeerTitle">Select or start an SMS conversation</h2>
          </div>
          <div class="chat-header-actions">
            <a id="btnCallPeerInPhone" href="/beyond-phone/" class="btn btn-secondary btn-sm">📞 Call in Beyond Phone</a>
          </div>
        </div>

        <div id="chatMessagesBox" class="chat-messages"></div>

        <form id="sendSmsForm" class="chat-composer">
          <select id="channelSelect" class="input-select" aria-label="Messaging Channel" style="max-width:170px">
            <option value="sms">💬 SMS / MMS</option>
            <option value="whatsapp">🟢 WhatsApp</option>
            <option value="ig_dm">📸 Instagram DM</option>
            <option value="fb_dm">🔵 Messenger</option>
            <option value="beyond_dm">✨ Beyond DM</option>
          </select>
          <input type="text" id="smsBodyInput" class="input-text" placeholder="Type a message (SMS, WhatsApp, IG/FB DM, or Beyond DM)..." autocomplete="off">
          <button type="submit" class="btn btn-primary">Send ➤</button>
        </form>
      </section>
    </section>

    <!-- Single-Number Telnyx SMS Gateway Router & Simulator -->
    <section id="gateway-sms-simulator" class="card simulator-section">
      <div class="card-header">
        <div>
          <span class="eyebrow">SINGLE-NUMBER TELNYX SMS GATEWAY (+1-236-482-0613)</span>
          <h2>Test Incoming SMS Keyword &amp; Sticky Session Routing</h2>
        </div>
        <span class="gateway-tag">Webhook: /beyond-messages/api/webhook-sms.php</span>
      </div>

      <p class="sim-desc">
        When an outside mobile phone texts your single Telnyx number <strong>+1 (236) 482-0613</strong>, Beyond Messages routes it to the right user's inbox using either a <strong>4-digit extension keyword</strong> (e.g. <code>@7810 Hello</code>) or <strong>Active Sticky Session matching</strong> (no code needed once a conversation is active).
      </p>

      <form id="simulateSmsForm" class="sim-grid">
        <div>
          <label for="simSmsSender">Outside Sender Phone (E.164)</label>
          <input type="text" id="simSmsSender" class="input-text" value="+1 (416) 555-8290">
        </div>
        <div>
          <label for="simSmsBody">Incoming SMS Body to +1-236-482-0613</label>
          <input type="text" id="simSmsBody" class="input-text" value="@7810 Hey! Testing incoming Telnyx Gateway SMS routing.">
        </div>
        <div class="sim-btn-col">
          <button type="submit" class="btn btn-accent">⚡ Simulate Incoming Gateway SMS</button>
        </div>
      </form>
    </section>
  </main>

  <div id="toastNotice" class="toast hidden" role="status"></div>
  <script src="assets/app.js?v=1.3.2"></script>
</body>
</html>
