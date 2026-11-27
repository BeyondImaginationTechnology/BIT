<?php
declare(strict_types=1);

require_once __DIR__ . '/../beyond-id/includes/session.php';
header('Cache-Control: no-store');

$signedIn = !empty($_SESSION['user_id']);
$userName = trim((string)($_SESSION['name'] ?? ''));
if ($userName === '') {
    $userName = strstr((string)($_SESSION['email'] ?? 'Operator'), '@', true) ?: 'Operator';
}
$loginUrl = '/beyond-id/auth/login.php?app=beyond-phone&return=' . rawurlencode('/beyond-phone/');
$dialPrefill = htmlspecialchars(trim((string)($_GET['dial'] ?? '')), ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0b132b">
  <meta name="description" content="Beyond Phone — Beyond Vancouver Gateway (+1-604-258-6909, CAN West Server), Cloud VoIP Softphone, and MegaEsim Data Plans.">
  <title>Beyond Phone — Beyond Vancouver Gateway (CAN West) &amp; VoIP</title>
  <link rel="stylesheet" href="assets/app.css?v=1.1.0">
</head>
<body data-dial-prefill="<?= $dialPrefill ?>">
  <header class="topbar wrap">
    <a class="brand" href="/beyond-phone/" aria-label="Beyond Phone Home">
      <span class="brand-icon">📞</span>
      <span class="brand-text">
        <strong>BEYOND <b>PHONE</b></strong>
        <small>BEYOND VANCOUVER GATEWAY · CAN WEST SERVER</small>
      </span>
    </a>

    <nav class="primary-nav" aria-label="Beyond Telecom Navigation">
      <a href="#dialer-panel" class="active">Softphone</a>
      <a href="#numbers-panel">Generated Numbers</a>
      <a href="#esim-panel">MegaEsim Data Plans</a>
      <a href="#gateway-panel">CAN West Gateway</a>
      <a href="#history-panel">Call Log</a>
      <a href="/beyond-messages/" class="companion-link" title="Open Separate SMS App">💬 Beyond Messages (SMS App) ↗</a>
    </nav>

    <div class="user-controls">
      <span class="gateway-pill" id="gatewayStatusPill">CAN West Server: +1 (604) 258-6909 · ACTIVE</span>
      <?php if ($signedIn): ?>
        <span class="user-badge"><?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?></span>
      <?php else: ?>
        <a class="btn btn-outline btn-sm" href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>">Sign in with Beyond ID</a>
      <?php endif; ?>
    </div>
  </header>

  <!-- Incoming Call Alert Bar -->
  <div id="incomingCallBanner" class="incoming-banner hidden" role="alert">
    <div class="incoming-info">
      <span class="pulse-ring"></span>
      <div>
        <strong id="incomingCallerLabel">Incoming Call...</strong>
        <small id="incomingRouteSub">Routed via Beyond Vancouver Gateway (+1-604-258-6909 · CAN West)</small>
      </div>
    </div>
    <div class="incoming-actions">
      <button type="button" id="btnAnswerIncoming" class="btn btn-success">Answer (WebRTC)</button>
      <button type="button" id="btnDeclineIncoming" class="btn btn-danger">Decline</button>
    </div>
  </div>

  <main class="wrap main-grid">
    <!-- Left Column: WebRTC Softphone & Dialer -->
    <section id="dialer-panel" class="card softphone-card" aria-label="WebRTC Softphone Dialer">
      <div class="card-header">
        <div>
          <span class="eyebrow">CAN WEST SERVER · +1 (604) 258-6909</span>
          <h2>Softphone &amp; Keypad</h2>
        </div>
        <span id="callStateBadge" class="status-badge status-ready">READY</span>
      </div>

      <div class="caller-id-selector">
        <label for="outboundLineSelect">Outbound Caller ID &amp; Extension</label>
        <select id="outboundLineSelect" class="input-select"></select>
      </div>

      <div class="dial-display-box">
        <input type="text" id="dialInput" class="dial-input" placeholder="+1 (604) 258-6909 or EXT 0199" autocomplete="off">
        <button type="button" id="btnBackspace" class="backspace-btn" title="Backspace" aria-label="Backspace">⌫</button>
      </div>
      <div class="dial-hint" id="dialHint">Dial any 10-digit E.164 number or 4-digit internal extension (try <code>0100</code> or <code>0199</code>).</div>

      <!-- Active Call HUD -->
      <div id="activeCallHud" class="active-call-hud hidden">
        <div class="hud-top">
          <span id="hudRoutingBadge" class="route-tag">INTERNAL WEBRTC</span>
          <span id="hudTimer" class="hud-timer">00:00</span>
        </div>
        <div id="hudRemoteNumber" class="hud-remote">+1 (613) 555-0199</div>
        <div id="hudNotes" class="hud-notes">HD WebRTC Voice Stream Active</div>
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
        <span>Quick Test Dial:</span>
        <button type="button" class="chip-btn" data-quick-dial="0100">Switchboard IVR (0100)</button>
        <button type="button" class="chip-btn" data-quick-dial="0199">Echo Audio Test (0199)</button>
      </div>
    </section>

    <!-- Right Column: Number Provisioning, MegaEsim Data Plans, Telnyx Switchboard, Call History -->
    <div class="workspace-col">
      <!-- Generated 10-Digit E.164 Numbers & Extensions -->
      <section id="numbers-panel" class="card">
        <div class="card-header">
          <div>
            <span class="eyebrow">PROGRAMMATIC DID ORCHESTRATION</span>
            <h2>Your Generated 10-Digit Numbers &amp; Gateway Extensions</h2>
          </div>
          <button type="button" id="btnToggleProvisionForm" class="btn btn-primary btn-sm">+ Generate New Number</button>
        </div>

        <form id="provisionNumberForm" class="provision-form hidden">
          <div class="form-row">
            <div class="form-group">
              <label for="provAreaCode">Area Code (E.164 Region)</label>
              <select id="provAreaCode" class="input-select"></select>
            </div>
            <div class="form-group">
              <label for="provLabel">Line Label</label>
              <input type="text" id="provLabel" class="input-text" placeholder="e.g. Sales Desk, Disposable Alias" value="Business Line">
            </div>
            <div class="form-group">
              <label for="provLineType">Line Type</label>
              <select id="provLineType" class="input-select">
                <option value="standard">Standard Direct Line</option>
                <option value="business">Business Queue Line</option>
                <option value="disposable">Disposable / Masked Line</option>
              </select>
            </div>
            <div class="form-group">
              <label for="provCustomExt">Custom 4-Digit EXT (Optional)</label>
              <input type="text" id="provCustomExt" class="input-text" placeholder="e.g. 7810" maxlength="4">
            </div>
          </div>
          <div class="form-actions">
            <button type="submit" class="btn btn-primary">Provision 10-Digit Number + Extension</button>
            <button type="button" id="btnCancelProvision" class="btn btn-outline">Cancel</button>
          </div>
        </form>

        <div id="numbersList" class="numbers-grid"></div>
      </section>

      <!-- MegaEsim Mobile Data Plans & eSIM Provisioning -->
      <section id="esim-panel" class="card">
        <div class="card-header">
          <div>
            <span class="eyebrow">MEGAESIM RESELLER API · LABEL: BIT (SANDBOX ACTIVE)</span>
            <h2>Mobile eSIM Data Plans for VoIP &amp; Roaming</h2>
          </div>
          <button type="button" id="btnToggleEsimForm" class="btn btn-accent btn-sm">+ Activate eSIM Data Plan</button>
        </div>

        <form id="provisionEsimForm" class="provision-form hidden">
          <div class="form-row">
            <div class="form-group">
              <label for="esimPlanSelect">Select MegaEsim Catalogue Plan</label>
              <select id="esimPlanSelect" class="input-select"></select>
            </div>
            <div class="form-group">
              <label for="esimLinkedLine">Pair with Generated Phone Number</label>
              <select id="esimLinkedLine" class="input-select"></select>
            </div>
          </div>
          <div class="form-actions">
            <button type="submit" class="btn btn-accent">Issue eSIM Profile (ICCID + LPA)</button>
            <button type="button" id="btnCancelEsim" class="btn btn-outline">Cancel</button>
          </div>
        </form>

        <div id="esimsList" class="numbers-grid"></div>
      </section>

      <!-- Beyond Vancouver Gateway (CAN West Server) Switchboard & Live Call Queue -->
      <section id="gateway-panel" class="card">
        <div class="card-header">
          <div>
            <span class="eyebrow">CAN WEST SERVER · +1 (604) 258-6909 · ACTIVE</span>
            <h2>Beyond Vancouver Gateway Switchboard</h2>
          </div>
          <span class="gateway-tag">CAN West Active · +1 (604) 258-6909</span>
        </div>

        <div class="gateway-architecture-strip">
          <div class="arch-node">
            <strong>Outside Caller</strong>
            <small>Dials CAN West +1 (604) 258-6909 or Toll-Free +1 (833) 777-0504</small>
          </div>
          <div class="arch-arrow">➔</div>
          <div class="arch-node arch-highlight">
            <strong>Beyond Vancouver Gateway</strong>
            <small>CAN West Server · Toll-Free +1 (833) 777-0504 Active · Expansion: CAN East (613) · US West · US East</small>
          </div>
          <div class="arch-arrow">➔</div>
          <div class="arch-node">
            <strong>Your WebRTC Softphone</strong>
            <small>Rings your 10-digit line &amp; EXT</small>
          </div>
        </div>

        <div class="simulator-box">
          <div>
            <h3>Test Incoming Beyond Vancouver Gateway Call (+1-604-258-6909)</h3>
            <p>Simulate an outside mobile/landline caller dialing your <strong>CAN West Server (+1-604-258-6909)</strong> and routing into your WebRTC queue.</p>
          </div>
          <div class="sim-controls">
            <input type="text" id="simExternalCaller" class="input-text" value="+1 (416) 555-8290" placeholder="Outside Caller E.164">
            <select id="simRoutingType" class="input-select">
              <option value="gateway_extension">Route by 4-Digit IVR Extension</option>
              <option value="gateway_smart_match">Route by Smart Session Caller-ID Match</option>
            </select>
            <select id="simTargetExt" class="input-select"></select>
            <button type="button" id="btnSimulateIncoming" class="btn btn-accent">⚡ Ring My Softphone Now</button>
          </div>
        </div>

        <div class="sub-header">
          <h3>Active Smart-Matching Beyond Gateway Sessions</h3>
          <small>Outside callers automatically pinned to your virtual number when they call or text +1-604-258-6909</small>
        </div>
        <div id="gatewaySessionsList" class="table-wrap"></div>
      </section>

      <!-- Call History & Directory -->
      <section id="history-panel" class="card">
        <div class="card-header">
          <div>
            <span class="eyebrow">SWITCHBOARD TELEMETRY</span>
            <h2>Call History &amp; Quick Actions</h2>
          </div>
          <button type="button" id="btnRefreshVoice" class="btn btn-outline btn-sm">↻ Refresh</button>
        </div>
        <div id="callHistoryList" class="table-wrap"></div>
      </section>
    </div>
  </main>

  <div id="toastNotice" class="toast hidden" role="status"></div>
  <audio id="remoteAudio" autoplay playsinline style="display:none"></audio>
  <script src="https://cdn.jsdelivr.net/npm/@telnyx/webrtc@2.28.2/lib/bundle.js"></script>
  <script src="assets/app.js?v=1.2.0"></script>
</body>
</html>
