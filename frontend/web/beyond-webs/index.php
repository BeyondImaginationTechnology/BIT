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
  <meta name="theme-color" content="#080518">
  <meta name="description" content="Launch BIT OS cloud environments in your browser: Mobile Touch Linux with Waydroid & Google Play Store, or dedicated Home, Gaming, Cyber, and Creator workstations.">
  <title>BIT OS Cloud Workstations &amp; Mobile Linux</title>
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <meta name="apple-mobile-web-app-title" content="BIT OS Cloud">
  <link rel="manifest" href="/manifest.json">
  <link rel="apple-touch-icon" href="/assets/images/default-astronaut-avatar.png">
  <link rel="icon" type="image/png" href="/assets/images/icon-192.png">
  <link rel="stylesheet" href="assets/app.css?v=0.0.1">
  <link rel="stylesheet" href="assets/overrides.css?v=0.2.2">
</head>
<body data-request-token="<?= htmlspecialchars((string)($_SESSION['beyond_webs_csrf'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
  <header class="site-header">
    <a class="brand" href="<?= $websOrigin !== '' ? '/' : '/beyond-webs/' ?>" aria-label="Beyond Webs home"><span class="brand-mark">B</span><span>BEYOND <b>WEBS</b><small>VPS SESSION CONTROL</small></span></a>
    <nav class="desktop-nav" aria-label="Primary navigation">
      <a href="https://beyondimagination.co.technology/" class="nav-home-link" title="Back to Beyond Imagination Home"><span>🏠</span> Home</a>
      <a href="https://os.beyondimagination.co.technology/" title="Explore All BIT OS Editions">OS</a>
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
        </div>
      </div>
      <a href="#vpn">VPN</a>
      <a href="#flavours">Workstations</a>
    </nav>
    <div class="header-right">
      <?php if ($signedIn): ?><a class="account" href="#requests"><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?> <span>↗</span></a><?php else: ?><a class="account" href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>">Sign in with Beyond ID <span>↗</span></a><?php endif; ?>
      <button class="mobile-menu-toggle" id="mobileMenuBtn" aria-label="Toggle Navigation Menu" type="button">
        <span></span>
        <span></span>
        <span></span>
      </button>
    </div>
  </header>

  <!-- Mobile Navigation Drawer -->
  <div class="mobile-drawer-backdrop" id="mobileDrawerBackdrop"></div>
  <aside class="mobile-drawer" id="mobileDrawer" aria-label="Mobile Navigation Drawer">
    <div class="mobile-drawer-header">
      <div class="brand"><span class="brand-mark">B</span><span>BEYOND <b>WEBS</b></span></div>
      <button class="mobile-drawer-close" id="mobileDrawerClose" aria-label="Close Navigation Menu" type="button">✕</button>
    </div>
    <nav class="mobile-drawer-nav">
      <a href="https://beyondimagination.co.technology/" class="drawer-link"><span>🏠</span> Home</a>
      <a href="https://os.beyondimagination.co.technology/" class="drawer-link"><span>💻</span> OS Editions</a>
      <a href="#flavours" class="drawer-link"><span>🎨</span> Flavours</a>
      <a href="#plans" class="drawer-link"><span>⚡</span> Session Sizes</a>
      <a href="#launch" class="drawer-link drawer-highlight"><span>☁️</span> VPS Cloud Desktop</a>
      <a href="#vpn" class="drawer-link drawer-highlight"><span>🛡️</span> Beyond VPN Tunnel</a>
      <a href="#how" class="drawer-link"><span>ℹ️</span> How it Works</a>
      <div class="drawer-account-section">
        <?php if ($signedIn): ?>
          <a class="account" href="#requests" style="width:100%;justify-content:center;"><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?> <span>↗</span></a>
        <?php else: ?>
          <a class="button primary" href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>" style="width:100%;justify-content:center;">Sign in with Beyond ID <span>↗</span></a>
        <?php endif; ?>
      </div>
    </nav>
  </aside>

  <main>
    <section class="hero wrap">
      <div class="hero-copy">
        <p class="eyebrow"><i></i> PERSONAL CLOUD WORKSTATIONS &amp; MOBILE LINUX</p>
        <h1>Your Cloud OS.<br><em>Ready when you are.</em></h1>
        <p class="lede">Launch dedicated BIT OS environments in seconds directly in your mobile or desktop browser. Test native Android apps with Google Play Store, or deploy high-performance creator and gaming workstations.</p>
        <div class="hero-actions">
          <button class="button primary" id="heroLaunchBtn" type="button">🚀 1-Click Launch Workstation <span>→</span></button>
          <button class="button ghost" id="heroMobileBtn" type="button" style="border-color:var(--cyan);color:var(--cyan);background:rgba(69,231,255,0.08);">📱 Mobile OS &amp; Play Store <span>→</span></button>
          <a class="button ghost" href="#flavours">All Editions</a>
        </div>
        <p class="identity"><span>✦</span> Direct low-latency VPC compute in Toronto (northamerica-northeast2) · Access anytime with your Beyond ID.</p>
      </div>
      <div class="workspace-preview" aria-label="Illustrative VPS session configuration preview">
        <div class="preview-top"><span class="lights"><i></i><i></i><i></i></span><span>BIT OS · CLOUD ENVIRONMENT</span><b id="previewState">ONLINE · READY</b></div>
        <div class="preview-body">
          <aside><strong>B</strong><span class="selected">01</span><span>02</span><span>03</span></aside>
          <section>
            <div class="terminal-line"><span>ACTIVE ENVIRONMENT</span> / VPS</div>

            <article class="session-card">
              <small>WORKSTATION CONFIGURATION</small>
              <strong><span id="previewFlavour">Home</span> <i>·</i> <span id="previewPlan">Build</span></strong>
              <div class="resource"><span>RAM</span><b id="previewRam">12 GB</b></div>
              <div class="resource"><span>CPU</span><b id="previewCpu">6 vCPUs (KVM)</b></div>
              <div class="resource"><span>GPU</span><b id="previewGpu">VirtIO-VGA Accelerated</b></div>
              <div class="resource"><span>STORAGE</span><b id="previewStorage">50 GB SSD</b></div>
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
        <p>Unified high-performance Google Cloud N1 Intel Xeon runner in Toronto (northamerica-northeast2) with hardware nested virtualization (Intel VT-x /dev/kvm), dedicated 6 vCPUs and 12 GB RAM per guest, and instant sub-second flavor switching.</p>
      </div>

      <div class="wizard-spec-banner">
        <div class="wizard-spec-left">
          <span class="wizard-spec-pill"><i class="vpn-dot"></i> HIGH-PERFORMANCE KVM RUNNER</span>
          <span style="font-size:13px;color:var(--ink);font-weight:700;">Google Cloud Platform (northamerica-northeast2)</span>
        </div>
        <div class="wizard-spec-details">
          <span>Guest RAM: <strong>12 GB High-Speed</strong></span>
          <span>vCPUs: <strong>6 KVM Cores</strong></span>
          <span>Graphics: <strong>VirtIO-VGA 2D/3D</strong></span>
          <span>Audio: <strong>Intel HDA Duplex</strong></span>
          <span>Host: <strong>n1-standard-8 (Intel VT-x)</strong></span>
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
      <div class="vps-1click-bar" id="home-workstation">
        <div class="vps-1click-info">
          <strong>Selected Workstation: <span id="chosenFlavour" style="color:var(--terracotta);">Home</span> <span style="font-size:14px;color:var(--muted);font-weight:normal;">(12 GB RAM · 6 KVM vCPUs · VirtIO-VGA · 50 GB SSD)</span></strong>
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
      <button class="plan selected" data-plan="<?= htmlspecialchars($profileId, ENT_QUOTES, 'UTF-8') ?>" data-ram="<?= $ram ?> GB" data-cpu="<?= $vcpus ?> vCPUs" data-gpu="VirtIO-VGA Accelerated" data-storage="<?= htmlspecialchars($storageLabel, ENT_QUOTES, 'UTF-8') ?>">
        <span><?= sprintf('%02d', $index + 1) ?> / UNIFIED STANDARD INSTANCE</span><strong><?= htmlspecialchars($profileId, ENT_QUOTES, 'UTF-8') ?> (<?= $ram ?> GB RAM)</strong><p><?= htmlspecialchars((string)($profile['summary'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p><ul><?php foreach (($profile['included'] ?? []) as $item): ?><li><?= htmlspecialchars((string)$item, ENT_QUOTES, 'UTF-8') ?></li><?php endforeach; ?></ul>
      </button>
      <?php endforeach; ?>
    </div></div></section>

        <!-- Straight-Forward Active Cloud Workstation Panel -->
    <section class="section wrap" id="active-session">
      <div class="vps-1click-bar" style="background:#1c1533;border:1px solid rgba(192,86,33,0.35);padding:32px;border-radius:20px;box-shadow:0 15px 40px rgba(0,0,0,0.3);">
        <div class="vps-1click-info">
          <div style="display:inline-flex;align-items:center;gap:8px;background:rgba(16,185,129,0.15);color:#10b981;font-size:12px;font-weight:700;letter-spacing:0.05em;padding:5px 12px;border-radius:999px;width:fit-content;margin-bottom:8px;">
            <i class="vpn-dot" style="background:#10b981;box-shadow:0 0 10px #10b981;"></i> CLOUD WORKSTATION READY
          </div>
          <strong style="font-size:22px;color:#fff;">Dedicated <span id="currentFlavourTitle" style="color:var(--terracotta);">Home</span> Desktop (Toronto GCP)</strong>
          <p style="color:#a89f91;font-size:14px;margin-top:4px;">Direct low-latency browser access via noVNC. 6 KVM vCPUs · 12 GB RAM · VirtIO-VGA · Intel HDA Audio · Direct VPC (10.188.0.3).</p>
        </div>
        <div class="vps-1click-actions">
          <button class="button primary" id="directLaunchDesktopBtn" type="button" style="padding:14px 26px;font-size:15px;">
            🚀 Open BIT OS Desktop <span>↗</span>
          </button>
        </div>
      </div>
    </section>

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
              <strong>Toronto Datacenter (CA · northamerica-northeast2)</strong>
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

    <section class="how" id="how"><div class="wrap"><p class="eyebrow">1-Click Cloud Workstations</p><div class="how-grid"><h2>Choose. Connect. Work.</h2><div><b>01</b><h3>Select Edition</h3><p>Pick Home, Gaming, Creator, Cyber, Core, Academy, or Sentinel.</p></div><div><b>02</b><h3>1-Click Launch</h3><p>Instantly connect to your dedicated cloud workstation in Toronto.</p></div><div><b>03</b><h3>Full Control</h3><p>Enjoy low-latency high-performance compute directly in your browser.</p></div></div></div></section>
  </main>
  <footer class="wrap"><span>© <?= date('Y') ?> Beyond Imagination Technology</span><span>Beyond Webs v0.0.1 · BIT OS VPS sessions</span><nav class="app-legal-links" aria-label="Beyond Webs legal information"><a href="/legal/privacy.php?app=Beyond%20Webs">Privacy</a><a href="/legal/terms.php?app=Beyond%20Webs">Terms</a></nav></footer>
  <script src="assets/app.js?v=<?= filemtime(__DIR__ . '/assets/app.js') ?>"></script>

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
