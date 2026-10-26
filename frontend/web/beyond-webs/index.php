<?php
declare(strict_types=1);

require_once __DIR__ . '/../beyond-id/includes/session.php';
header('Cache-Control: no-store');
$profileCatalog = json_decode((string)file_get_contents(__DIR__ . '/machine-profiles.json'), true);
$machineProfiles = is_array($profileCatalog['profiles'] ?? null) ? $profileCatalog['profiles'] : [];
$flavourCatalog = json_decode((string)file_get_contents(__DIR__ . '/flavours.json'), true);
$releasedFlavours = is_array($flavourCatalog['flavours'] ?? null)
    ? array_values(array_filter($flavourCatalog['flavours'], static fn($flavour): bool => is_array($flavour) && ($flavour['released'] ?? false) === true))
    : [];

$host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
$configuredOrigin = rtrim((string)getenv('BEYOND_WEBS_ORIGIN'), '/');
$isDedicatedHost = in_array($host, ['host.beyondimagination.co.technology', 'hosting.beyondimagination.co.technology'], true);
$websOrigin = $configuredOrigin !== '' ? $configuredOrigin : ($isDedicatedHost ? 'https://host.beyondimagination.co.technology' : '');
$returnTo = $websOrigin !== '' ? $websOrigin . '/' : '/beyond-webs/';
$identityOrigin = 'https://beyondimagination.co.technology';

if (empty($_SESSION['user_id']) && !empty($_COOKIE['beyond_id_remember'])) {
    $dbBootstrap = __DIR__ . '/../beyond-id/includes/db.php';
    $remBootstrap = __DIR__ . '/../beyond-id/includes/remember-me.php';
    $fnBootstrap = __DIR__ . '/../beyond-id/includes/functions.php';
    if (is_file($dbBootstrap) && is_file($remBootstrap)) {
        require_once $dbBootstrap;
        require_once $fnBootstrap;
        require_once $remBootstrap;
        try {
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
                    $_SESSION['user'] = ['id'=>(int)$rememberedUser['id'],'email'=>$rememberedUser['email'],'role'=>$_SESSION['role']];
                    register_session($pdo, (int)$rememberedUser['id']);
                }
            }
        } catch (Throwable $e) {}
    }
}

$signedIn = !empty($_SESSION['user_id']);
if ($signedIn && empty($_SESSION['beyond_webs_csrf'])) $_SESSION['beyond_webs_csrf'] = bin2hex(random_bytes(24));
$name = trim((string)($_SESSION['name'] ?? ''));
if ($name === '') $name = strstr((string)($_SESSION['email'] ?? 'Builder'), '@', true) ?: 'Builder';
$loginUrl = $identityOrigin . '/beyond-id/auth/login.php?app=beyond-webs&return=' . rawurlencode($returnTo);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#c05621">
  <meta name="description" content="Configure an hourly VPS session on a machine with BIT OS installed. Choose your BIT OS flavour and session size with Beyond Webs.">
  <title>Beyond Webs - VPS session control</title>
  <link rel="stylesheet" href="assets/app.css?v=0.0.1">
  <link rel="stylesheet" href="assets/overrides.css?v=0.0.9">
</head>
<body data-request-token="<?= htmlspecialchars((string)($_SESSION['beyond_webs_csrf'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
  <header class="site-header wrap">
    <a class="brand" href="<?= $websOrigin !== '' ? '/' : '/beyond-webs/' ?>" aria-label="Beyond Webs home"><span class="brand-mark">B</span><span>BEYOND <b>WEBS</b><small>VPS SESSION CONTROL</small></span></a>
    <nav aria-label="Primary navigation">
      <a href="#flavours">Flavours</a>
      <a href="#plans">Session sizes</a>
      <div class="vps-dropdown">
        <a href="#launch" class="vps-nav-link" aria-haspopup="true">
          <span>VPS</span><span class="vps-dropdown-arrow" aria-hidden="true">▾</span>
        </a>
        <div class="vps-dropdown-menu" role="menu">
          <a href="#launch" class="vps-dropdown-item" role="menuitem">
            <span class="vps-item-icon">☁️</span>
            <span class="vps-item-text">
              <strong>VPS Cloud Desktop</strong>
              <small>Configure & launch BIT OS</small>
            </span>
          </a>
          <a href="#vpn" class="vps-dropdown-item" role="menuitem">
            <span class="vps-item-icon">🛡️</span>
            <span class="vps-item-text">
              <strong>Beyond VPN</strong>
              <small>Encrypted private mesh tunnel</small>
            </span>
          </a>
          <a href="#bot-agent" class="vps-dropdown-item" role="menuitem">
            <span class="vps-item-icon">⚡</span>
            <span class="vps-item-text">
              <strong>AI Agents</strong>
              <small>Jaguar Automate tax setup</small>
            </span>
          </a>
        </div>
      </div>
      <a href="#tools">Tools</a>
      <a href="#requests">My request</a>
    </nav>
    <?php if ($signedIn): ?><a class="account" href="#requests"><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?> <span>↗</span></a><?php else: ?><a class="account" href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>">Sign in with Beyond ID <span>↗</span></a><?php endif; ?>
  </header>

  <main>
    <section class="hero wrap">
      <div class="hero-copy">
        <p class="eyebrow"><i></i> PERSONAL CLOUD WORKSTATIONS</p>
        <h1>Your Cloud Desktop.<br><em>Ready when you are.</em></h1>
        <p class="lede">Select your BIT OS edition and compute specs, then launch your dedicated workstation in the browser. Powered by Beyond ID with hourly billing.</p>
        <div class="hero-actions"><a class="button primary" href="#launch">Configure a request <span>→</span></a><a class="button ghost" href="#plans">Compare session sizes</a></div>
        <p class="identity"><span>✦</span> Flexible hourly compute · Access anytime with your Beyond ID.</p>
      </div>
      <div class="workspace-preview" aria-label="Illustrative VPS session configuration preview">
        <div class="preview-top"><span class="lights"><i></i><i></i><i></i></span><span>BIT OS · CLOUD DESKTOP</span><b id="previewState">NOT STARTED</b></div>
        <div class="preview-body">
          <aside><strong>B</strong><span class="selected">01</span><span>02</span><span>03</span></aside>
          <section>
            <div class="terminal-line"><span>SESSION SETUP</span> / VPS</div>

            <article class="session-card">
              <small>WORKSTATION CONFIGURATION</small>
              <strong><span id="previewFlavour">Home</span> <i>·</i> <span id="previewPlan">Build</span></strong>
              <div class="resource"><span>RAM</span><b id="previewRam">32 GB</b></div>
              <div class="resource"><span>CPU</span><b id="previewCpu">8 vCPUs</b></div>
              <div class="resource"><span>GPU</span><b id="previewGpu">GPU optional by capacity</b></div>
              <div class="resource"><span>STORAGE</span><b id="previewStorage">512 GB SSD</b></div>
              <p class="session-ready-pill">✦ Connected via private encrypted mesh</p>
            </article>
          </section>
        </div>

      </div>
    </section>

    <section class="proof wrap"><div><b><?= sprintf('%02d', count($releasedFlavours)) ?></b><span>released BIT OS editions</span></div><div><b>BY HOUR</b><span>Planned VPS billing</span></div><div><b>ID</b><span>Beyond ID sign-in</span></div></section>

    <section class="section wrap" id="flavours">
      <div class="section-head">
        <div>
          <p class="eyebrow">BIT OS Cloud Workstations</p>
          <h2>Choose your flavour. Launch in 1 click.</h2>
        </div>
        <p>All machines are pre-configured with the exact same unified 4 GB RAM specification on Google Cloud in Montreal with low-latency Direct VPC mesh networking.</p>
      </div>

      <div class="wizard-spec-banner">
        <div class="wizard-spec-left">
          <span class="wizard-spec-pill"><i class="vpn-dot"></i> 7/7 CLOUD VMS ONLINE</span>
          <span style="font-size:13px;color:var(--ink);font-weight:700;">Google Cloud Platform (northamerica-northeast2)</span>
        </div>
        <div class="wizard-spec-details">
          <span>RAM: <strong>4 GB Unified</strong></span>
          <span>vCPUs: <strong>2 Cores</strong></span>
          <span>Storage: <strong>20 GB SSD</strong></span>
          <span>Machine Type: <strong>e2-medium</strong></span>
        </div>
      </div>
      <div class="flavour-grid">
        <?php foreach ($releasedFlavours as $index => $flavour):
          $flavourId = (string)($flavour['id'] ?? '');
        ?>
          <button class="flavour<?= $flavourId === 'Home' ? ' selected' : '' ?>" data-flavour="<?= htmlspecialchars($flavourId, ENT_QUOTES, 'UTF-8') ?>" data-desc="<?= htmlspecialchars((string)($flavour['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"><b><?= sprintf('%02d', $index + 1) ?></b><span class="flavour-icon"><?= htmlspecialchars((string)($flavour['icon'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span><strong><?= htmlspecialchars($flavourId, ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars((string)($flavour['tagline'] ?? ''), ENT_QUOTES, 'UTF-8') ?></small></button>
        <?php endforeach; ?>
            </div>

      <!-- 1-Click Cloud Desktop Launch Bar -->
      <div class="vps-1click-bar">
        <div class="vps-1click-info">
          <strong>Selected Workstation: <span id="chosenFlavour" style="color:var(--terracotta);">Home</span> <span style="font-size:14px;color:var(--muted);font-weight:normal;">(4 GB RAM · 2 vCPUs · 20 GB SSD)</span></strong>
          <p id="flavourDescription">A comfortable personal desktop for everyday life.</p>
        </div>
        <div class="vps-1click-actions">
          <?php if ($signedIn): ?>
            <button class="button primary" id="quickLaunchVpsBtn" type="button">🚀 1-Click Launch Cloud Desktop <span>→</span></button>
            <button class="button ghost" id="saveSeatBtn" type="button">Save Session</button>
          <?php else: ?>
            <button class="button primary" id="guestLaunchVpsBtn" type="button">⚡ 1-Click Instant Guest Sign-In & Launch <span>→</span></button>
            <a class="button-guest" href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>">Sign in with Beyond ID <span>↗</span></a>
          <?php endif; ?>
        </div>
      </div>
      <p class="request-note" id="quickLaunchMessage" role="status" aria-live="polite" style="margin-top:12px;font-size:13px;color:var(--muted);"></p>
    </section>

    <section class="section plans-section" id="plans"><div class="wrap"><div class="section-head"><div><p class="eyebrow">Unified Specification</p><h2>One standard configuration per machine.</h2></div><p>Every BIT OS edition runs on dedicated Google Cloud Compute Engine infrastructure with identical memory and compute performance.</p></div><div class="plan-grid" style="grid-template-columns:1fr;max-width:760px;margin:0 auto;">
      <?php foreach ($machineProfiles as $index => $profile):
        $profileId = (string)($profile['id'] ?? 'Standard');
        $ram = (int)($profile['ram_gb'] ?? 4);
        $vcpus = (int)($profile['vcpus'] ?? 2);
        $ssd = (int)($profile['ssd_gb'] ?? 20);
        $storageLabel = $ssd . ' GB SSD';
      ?>
      <button class="plan selected" data-plan="<?= htmlspecialchars($profileId, ENT_QUOTES, 'UTF-8') ?>" data-ram="<?= $ram ?> GB" data-cpu="<?= $vcpus ?> vCPUs" data-gpu="none" data-storage="<?= htmlspecialchars($storageLabel, ENT_QUOTES, 'UTF-8') ?>">
        <span><?= sprintf('%02d', $index + 1) ?> / UNIFIED STANDARD INSTANCE</span><strong><?= htmlspecialchars($profileId, ENT_QUOTES, 'UTF-8') ?> (<?= $ram ?> GB RAM)</strong><p><?= htmlspecialchars((string)($profile['summary'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p><ul><?php foreach (($profile['included'] ?? []) as $item): ?><li><?= htmlspecialchars((string)$item, ENT_QUOTES, 'UTF-8') ?></li><?php endforeach; ?></ul>
      </button>
      <?php endforeach; ?>
    </div></div></section>

    <section class="section wrap tools-section" id="tools">
      <div class="section-head"><div><p class="eyebrow">VPS tools</p><h2>Pick a ready to work setup.</h2></div><p>Choose the tool environment you want on your session request. App and operating system compatibility is confirmed before a machine is offered.</p></div>
      <div class="mode-grid">
        <button class="mode selected" data-mode="developer"><span class="mode-number">01 / BUILD</span><span class="mode-icon">⌘</span><strong>Linux developer workstation</strong><p>Open a capable BIT OS machine with Code OSS, Git, Python, and terminal tools ready for your projects.</p><small>Code OSS · Git · Python · containers</small></button>
        <button class="mode" data-mode="creative"><span class="mode-number">02 / CREATE</span><span class="mode-icon">✦</span><strong>Linux creator workstation</strong><p>Start with Blender, Krita, GIMP, and Kdenlive preinstalled. Create with open formats and keep the work you make.</p><small>3D · illustration · images · video</small></button>
        <button class="mode" data-mode="gaming"><span class="mode-number">03 / PLAY</span><span class="mode-icon">⌁</span><strong>Linux game launcher</strong><p>Launch native Linux games including OpenTTD, 0 A.D., and The Battle for Wesnoth from the BIT OS game hub.</p><small>Strategy · simulation · multiplayer</small></button>
      </div>
      <p class="mode-note">These are requested Linux work modes. The app and its license notices will be included in the session image; game add-ons and user content may have separate terms.</p>
    </section>

    <section class="launch wrap" id="launch"><div class="launch-copy"><p class="eyebrow">VPS session request</p><h2>Review your configuration.</h2><p id="flavourDescription">A comfortable personal desktop for everyday life.</p><div class="chosen"><span id="chosenFlavour">Home</span><i></i><span id="chosenPlan">Build</span></div><div class="chosen"><span id="chosenMode">Developer workstation</span></div></div><div class="seat-summary"><div class="summary-top"><span>PROPOSED SESSION</span><b id="seatState">READY TO REQUEST</b></div><div class="resource"><span>RAM</span><strong id="ram">32 GB</strong></div><div class="resource"><span>CPU</span><strong id="cpu">8 vCPUs</strong></div><div class="resource"><span>GPU</span><strong id="gpu">GPU optional by capacity</strong></div><div class="resource"><span>STORAGE</span><strong id="storage">512 GB SSD</strong></div><div class="resource"><span>ACCESS</span><strong>Browser desktop · noVNC</strong></div><div class="resource"><span>USAGE</span><strong>Not started</strong></div><?php if ($signedIn): ?><button class="start-seat" id="startSeat">Save session request <span>→</span></button><?php else: ?><a class="start-seat" id="signInSeat" href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>">Continue with Beyond ID <span>→</span></a><?php endif; ?><p class="request-note" id="requestMessage" role="status" aria-live="polite">No charge or machine starts when you save a request.</p></div></section>

    <section class="requests-section" id="requests"><div class="wrap requests-grid"><div><p class="eyebrow">Beyond ID account</p><h2>My VPS request</h2><p>View your machine profile, metered usage, and protected browser desktop access here.</p></div><div class="request-card" id="requestCard"><?php if ($signedIn): ?><span class="request-kicker">CURRENT STATUS</span><strong id="accountStatus">Loading request…</strong><p id="accountDetails">Checking your Beyond ID account.</p><dl><div><dt>Request ID</dt><dd id="accountId">—</dd></div><div><dt>Requested</dt><dd id="accountDate">—</dd></div><div><dt>Browser desktop</dt><dd id="accountAccess">noVNC · pending provisioning</dd></div><div><dt>Hourly rate</dt><dd id="accountRate">Not configured</dd></div><div><dt>Metered use</dt><dd id="accountUsage">Not started</dd></div><div><dt>Usage estimate</dt><dd id="accountEstimate">—</dd></div></dl><p class="access-note">Compute time is metered by the hour. The session automatically stops at its runtime limit; its SSD stays attached and may continue to incur storage charges.</p><div class="session-controls" id="sessionControls" hidden><p id="sessionMessage" role="status" aria-live="polite"></p><button class="button primary" id="startVps" type="button" hidden>Start VPS session <span>→</span></button><button class="button primary" id="resumeVps" type="button" hidden>Resume VPS session <span>→</span></button><button class="button primary" id="openDesktop" type="button" hidden>Open BIT OS desktop <span>↗</span></button><button class="button" id="stopVps" type="button" hidden>Stop VPS session</button></div><?php else: ?><strong>Sign in to view your request</strong><p>Your saved VPS configuration will be linked to your Beyond ID.</p><a class="button primary" href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>">Continue with Beyond ID <span>→</span></a><?php endif; ?></div></div></section>

    <!-- Dedicated Beyond VPN Section -->
        <!-- Dedicated Beyond VPN Section -->
    <section class="section wrap vpn-section" id="vpn">
      <div class="section-head">
        <div>
          <p class="eyebrow">Beyond Webs Mesh & Web Gateway</p>
          <h2>Beyond VPN · 1-Click Setup & Download SaaS</h2>
        </div>
        <p>Zero-configuration private tunnel. Surf privately right inside your browser, or download pre-configured 1-click profiles for Windows, Mac, iOS, and Android.</p>
      </div>

      <div class="vpn-card-grid">
        <!-- Card 1: 1-Click Web VPN Surfer -->
        <div class="vpn-status-card">
          <div class="vpn-header-row">
            <span class="vpn-badge" id="vpnStatusBadge"><i class="vpn-dot"></i> <span id="vpnStatusText">DISCONNECTED</span></span>
            <span class="vpn-latency" id="vpnPingText">14 ms latency</span>
          </div>

          <div class="vpn-details-list">
            <div class="vpn-detail-item">
              <span>Assigned Virtual IP</span>
              <strong id="vpnVirtualIp">10.188.4.12 / 20</strong>
            </div>
            <div class="vpn-detail-item">
              <span>Cloud Egress</span>
              <strong>Montreal Datacenter (CA)</strong>
            </div>
            <div class="vpn-detail-item">
              <span>Mesh Subnet</span>
              <strong>10.188.0.0/20 (GCE VPC)</strong>
            </div>
            <div class="vpn-detail-item">
              <span>SSL Bypass</span>
              <strong class="text-emerald">Fortinet / Inspection Guard</strong>
            </div>
          </div>

          <div style="margin-bottom:14px;">
            <label style="font-size:13px;font-weight:700;color:var(--ink);">🚀 1-Click Web VPN Surfer (In-Browser Proxy):</label>
            <div class="vpn-surfer-input-group">
              <input type="text" id="vpnSurferUrl" class="vpn-surfer-url" placeholder="Enter any URL (e.g. https://www.playnow.com)" value="https://www.playnow.com">
              <button type="button" class="button primary" id="launchSurferBtn">Surf with Web VPN <span>→</span></button>
            </div>
            <div class="vpn-quick-pills">
              <span style="font-size:12px;color:var(--muted);display:inline-flex;align-items:center;">Quick 1-Click:</span>
              <a href="api/vpn-proxy.php?url=https://www.playnow.com" target="_blank" class="vpn-quick-pill">🎲 PlayNow.com</a>
              <a href="api/vpn-proxy.php?url=https://api.ipify.org?format=json" target="_blank" class="vpn-quick-pill">🔍 Check VPN IP</a>
              <a href="api/vpn-proxy.php?url=https://duckduckgo.com" target="_blank" class="vpn-quick-pill">🌐 DuckDuckGo</a>
              <a href="vpn.php" class="vpn-quick-pill" style="border-color:var(--terracotta);color:var(--terracotta);">📱 Standalone Web App ↗</a>
            </div>
          </div>

          <div class="vpn-actions-row">
            <button type="button" class="button primary" id="toggleVpnBtn">⚡ Connect Web VPN Tunnel <span>→</span></button>
            <a href="api/session.php?action=vpn-config&format=wireguard" class="button ghost" id="downloadWireguardBtn" download>Download .conf</a>
          </div>
          <p class="vpn-status-note" id="vpnMessage" role="status" aria-live="polite"></p>
        </div>

        <!-- Card 2: 1-Click Device Setup & Download SaaS -->
        <div class="vpn-guide-card">
          <span class="request-kicker">1-CLICK DEVICE SETUP SAAS</span>
          <h3>Pre-Configured Client Downloads</h3>
          <p style="font-size:14px;color:var(--muted);margin-bottom:18px;line-height:1.5;">Every download is automatically bound to your pre-configured keys. Zero manual configuration or IP setup needed.</p>

          <div class="vpn-saas-download-card">
            <h4>🪟 Windows 1-Click Auto-Installer</h4>
            <p>Single script that configures WireGuard and starts the tunnel automatically.</p>
            <a href="api/session.php?action=vpn-config&format=cmd" class="button primary" style="width:100%;justify-content:center;text-align:center;" download>
              ⬇️ Download 1-Click Windows (.cmd) <span>→</span>
            </a>
          </div>

          <div class="vpn-saas-download-card" style="margin-top:14px;">
            <h4>📱 iOS & Android Instant Connect</h4>
            <p>Scan with WireGuard mobile app to connect in 1 second.</p>
            <button type="button" class="button ghost" id="showQrBtn" style="width:100%;justify-content:center;">
              📱 Show Mobile QR Code <span>→</span>
            </button>
          </div>

          <div class="vpn-stat-pill" style="margin-top:18px;">
            <span>Encryption</span>
            <b>ChaCha20-Poly1305 · 256-bit</b>
          </div>
        </div>
      </div>
    </section>

    <!-- Dedicated Buy a Bot Agent Powered by Jaguar Section -->
    <section class="section wrap bot-agent-section" id="bot-agent">
      <div class="section-head">
        <div>
          <p class="eyebrow">Jaguar Automate · Meta App</p>
          <h2>Buy a Bot: Jaguar Automate</h2>
        </div>
        <p>A specialized autonomous AI meta app built directly into your BIT OS VPS. Automates complete user tax account registration (CRA, IRS, GST/HST), document OCR intake, bookkeeping ledger categorization, and compliance filings. Powered by Jaguar and metered visually by your agent's real-time battery life.</p>
      </div>

      <!-- Mascot & Visual Battery Usage Hero Card -->
      <div class="bot-mascot-hero">
        <div class="mascot-display-panel">
          <div class="battery-mascot" id="batteryMascot">
            <!-- Battery Cap / Terminal -->
            <div class="battery-cap"></div>
            <!-- Battery Outer Frame -->
            <div class="battery-casing">
              <!-- Animated Liquid Fluid / Energy Level -->
              <div class="battery-fluid" id="batteryFluid" style="height: 85%;">
                <div class="battery-bubble b1"></div>
                <div class="battery-bubble b2"></div>
                <div class="battery-bubble b3"></div>
              </div>
              <!-- Mascot Expressive Face & Core Symbol -->
              <div class="mascot-face" id="mascotFace">
                <div class="mascot-eyes" id="mascotEyes">^ ‿ ^</div>
                <div class="mascot-bolt" id="mascotBolt">⚡</div>
                <div class="mascot-percent" id="mascotPercent">85%</div>
              </div>
            </div>
          </div>
          <div class="mascot-meta">
            <h3 id="mascotBotName">Jaguar Automate</h3>
            <p class="mascot-mood" id="mascotMood">Status: Energetic & Ready for Tax Setup</p>
            <div class="battery-hours-pill">
              <span id="mascotHours">72.4</span> hours remaining
            </div>
          </div>
        </div>

        <div class="mascot-control-panel">
          <span class="request-kicker">REAL-TIME BATTERY VISUALIZATION & POWER CONTROLS</span>
          <h3>Tax Account Automation & Usage</h3>
          <p>Watch Jaguar Automate's battery mascot drain from <strong style="color: #22c55e;">Green (Full Capacity)</strong> to <strong style="color: #f59e0b;">Amber (Processing Return)</strong> to <strong style="color: #ef4444;">Red (Low Battery)</strong> as it registers tax accounts, ingests statements, and prepares compliance schedules.</p>

          <div class="power-mode-selector">
            <label>Agent Power Mode:</label>
            <div class="power-mode-buttons">
              <button type="button" class="power-btn" data-mode="eco" id="modeEco">Eco (Expense Watcher · 0.5x)</button>
              <button type="button" class="power-btn selected" data-mode="balanced" id="modeBalanced">Balanced (Tax Prep & Filing · 1.0x)</button>
              <button type="button" class="power-btn" data-mode="turbo" id="modeTurbo">Turbo (Multi-Entity Setup · 2.5x)</button>
            </div>
          </div>

          <div class="mascot-quick-actions">
            <?php if ($signedIn): ?>
              <button type="button" class="button ghost" id="drainTestBtn" title="Simulate tax account setup step to watch battery drain">Run Tax Setup Step (-15%) ⌁</button>
              <button type="button" class="button primary" id="rechargeBatteryBtn" title="Instantly recharge bot battery back to green">⚡ Recharge +100h Pack</button>
            <?php else: ?>
              <a class="button primary" href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>">Sign in with Beyond ID to Manage Automate <span>→</span></a>
            <?php endif; ?>
          </div>
          <p class="bot-status-note" id="botMessage" role="status" aria-live="polite"></p>
        </div>
      </div>

      <!-- Buy a Bot Agent Exclusive Catalog: Jaguar Automate Meta App -->
      <div class="bot-tier-grid single-agent-grid">
        <div class="bot-tier-card popular meta-app-card" data-tier="automate">
          <div class="popular-ribbon">EXCLUSIVE META APP</div>
          <div class="bot-tier-header">
            <span class="bot-tier-badge">AI META APPLICATION</span>
            <h3>Jaguar Automate</h3>
            <div class="bot-tier-price">$29<small>/month</small> <span>or $0.12/hr · included with BIT OS Pro</span></div>
          </div>
          <p class="bot-tier-summary"><strong>Autonomous User Tax Account Setup & Compliance Automation.</strong> Installs as a native meta app inside your remote BIT OS desktop to automate the entire lifecycle of corporate and personal tax administration.</p>
          
          <div class="tax-features-grid">
            <div class="tax-feature-item">
              <div class="tax-feature-icon">🏛️</div>
              <div>
                <strong>User Tax Account Setup</strong>
                <p>Automated registration and verification of CRA Business Numbers, GST/HST accounts, IRS EINs, and state/provincial sales tax IDs.</p>
              </div>
            </div>
            <div class="tax-feature-item">
              <div class="tax-feature-icon">📑</div>
              <div>
                <strong>Automated Document & Receipt OCR</strong>
                <p>Watches your BIT OS folders to parse PDF invoices, bank statements, T4/W-2/1099 slips, and automatically extracts itemized line items.</p>
              </div>
            </div>
            <div class="tax-feature-item">
              <div class="tax-feature-icon">⚖️</div>
              <div>
                <strong>Intelligent Bookkeeping & Deductions</strong>
                <p>Categorizes write-offs, amortizes assets, checks multi-jurisdiction nexus rules, and maintains audit-ready double-entry ledgers.</p>
              </div>
            </div>
            <div class="tax-feature-item">
              <div class="tax-feature-icon">🔒</div>
              <div>
                <strong>Cryptographic Filing & Remittance</strong>
                <p>Pre-fills quarterly and annual tax returns, calculates estimated liabilities, and generates tamper-evident submission packages.</p>
              </div>
            </div>
          </div>

          <ul class="bot-tier-features">
            <li><strong>350h Full Green Battery Included</strong> with visual drain mascot</li>
            <li>Native BIT OS Meta App daemon running 24/7 in background</li>
            <li>Encrypted local credentials vault (never leaves your VPS)</li>
            <li>Exportable standard CRA, IRS, TurboTax, and QuickBooks formats</li>
          </ul>

          <?php if ($signedIn): ?>
            <button type="button" class="button primary deploy-bot-btn" data-tier="automate">Deploy Jaguar Automate Meta App <span>→</span></button>
          <?php else: ?>
            <a class="button primary" href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>">Sign in to Deploy Jaguar Automate <span>→</span></a>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <section class="how" id="how"><div class="wrap"><p class="eyebrow">The VPS session flow</p><div class="how-grid"><h2>Choose. Request. Review.</h2><div><b>01</b><h3>Sign in</h3><p>Continue with Beyond ID to save your VPS request to your account.</p></div><div><b>02</b><h3>Configure</h3><p>Choose a BIT OS flavour and proposed session size.</p></div><div><b>03</b><h3>Save request</h3><p>Track your request in your account. No machine or hourly charges start yet.</p></div></div></div></section>
  </main>
  <footer class="wrap"><span>© <?= date('Y') ?> Beyond Imagination Technology</span><span>Beyond Webs v0.0.1 · BIT OS VPS sessions</span><nav class="app-legal-links" aria-label="Beyond Webs legal information"><a href="/legal/privacy.php?app=Beyond%20Webs">Privacy</a><a href="/legal/terms.php?app=Beyond%20Webs">Terms</a></nav></footer>
  <script src="assets/app.js?v=0.0.9"></script>

  <!-- Mobile QR Code Modal -->
  <div class="qr-modal-backdrop" id="qrModal">
    <div class="qr-modal-content">
      <button class="qr-modal-close" id="closeQrBtn" type="button">✖</button>
      <h3>Scan with WireGuard Mobile</h3>
      <p>Open WireGuard on your iPhone or Android, tap <b>+</b> ➔ <b>Scan from QR code</b>, and you're instantly protected.</p>
      <div style="background:#fff;padding:12px;border:1px solid #e7e5e4;border-radius:12px;display:inline-block;margin-bottom:16px;">
        <img id="qrImage" src="" alt="WireGuard Mobile QR Code" style="width:220px;height:220px;display:block;">
      </div>
      <div>
        <a href="api/session.php?action=vpn-config&format=wireguard" class="button ghost" download style="font-size:13px;">Download .conf instead</a>
      </div>
    </div>
  </div>

</body>
</html>
