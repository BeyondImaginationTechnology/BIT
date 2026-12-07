<?php
declare(strict_types=1);

require_once __DIR__ . '/../beyond-id/includes/session.php';
header('Cache-Control: no-store');

$host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
$configuredOrigin = rtrim((string)getenv('BEYOND_WEBS_ORIGIN'), '/');
$isDedicatedHost = in_array($host, ['host.beyondimagination.co.technology', 'hosting.beyondimagination.co.technology'], true);
$websOrigin = $configuredOrigin !== '' ? $configuredOrigin : ($isDedicatedHost ? 'https://host.beyondimagination.co.technology' : '');
$returnTo = $websOrigin !== '' ? $websOrigin . '/vpn.php' : '/beyond-webs/vpn.php';
$identityOrigin = 'https://beyondimagination.co.technology';

$signedIn = !empty($_SESSION['user_id']);
if (empty($_SESSION['beyond_webs_csrf'])) {
    $_SESSION['beyond_webs_csrf'] = bin2hex(random_bytes(24));
}
$csrf = (string)$_SESSION['beyond_webs_csrf'];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#c05621">
  <title>Beyond Web VPN - 1-Click SaaS & Cloud Gateway</title>
  <link rel="stylesheet" href="assets/app.css?v=0.0.1">
  <link rel="stylesheet" href="assets/overrides.css?v=0.1.1">
  <style>
    body {
      background: #0d0a17;
      color: #f7f2ea;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }
    .vpn-app-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 18px 32px;
      border-bottom: 1px solid rgba(255,255,255,0.08);
      background: rgba(18, 14, 30, 0.8);
      backdrop-filter: blur(16px);
    }
    .vpn-app-main {
      flex: 1;
      max-width: 1080px;
      margin: 0 auto;
      padding: 48px 24px;
      width: 100%;
      box-sizing: border-box;
    }
    .vpn-hero-switch-card {
      background: #17122b;
      border: 1px solid rgba(192, 86, 33, 0.35);
      border-radius: 24px;
      padding: 48px 32px;
      text-align: center;
      margin-bottom: 32px;
      box-shadow: 0 20px 60px rgba(0,0,0,0.4);
      position: relative;
      overflow: hidden;
    }
    .vpn-power-btn {
      width: 130px;
      height: 130px;
      border-radius: 50%;
      background: linear-gradient(145deg, #2a2044, #18122a);
      border: 3px solid rgba(192, 86, 33, 0.4);
      color: #fff;
      font-size: 42px;
      display: grid;
      place-items: center;
      margin: 0 auto 24px;
      cursor: pointer;
      transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
      box-shadow: 0 10px 30px rgba(0,0,0,0.5);
    }
    .vpn-power-btn:hover {
      transform: scale(1.06);
      border-color: #c05621;
      box-shadow: 0 0 35px rgba(192, 86, 33, 0.5);
    }
    .vpn-power-btn.active {
      background: linear-gradient(145deg, #059669, #047857);
      border-color: #10b981;
      box-shadow: 0 0 50px rgba(16, 185, 129, 0.6);
      animation: vpnPulse 2s infinite;
    }
    .vpn-grid-two {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 24px;
    }
    @media (max-width: 768px) {
      .vpn-grid-two {
        grid-template-columns: 1fr;
      }
    }
    .vpn-card {
      background: #17122b;
      border: 1px solid rgba(255,255,255,0.08);
      border-radius: 20px;
      padding: 32px;
    }
    .vpn-card h3 {
      font-size: 20px;
      margin-bottom: 8px;
      color: #fff;
    }
    .vpn-card p {
      font-size: 14px;
      color: #a89f91;
      line-height: 1.5;
      margin-bottom: 20px;
    }
  </style>
</head>
<body data-csrf="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
  <header class="vpn-app-header">
    <a href="./" style="display:flex;align-items:center;gap:12px;text-decoration:none;color:#fff;">
      <span style="width:36px;height:36px;border-radius:10px;background:#c05621;display:grid;place-items:center;font-weight:900;">B</span>
      <div>
        <strong style="font-size:16px;letter-spacing:0.04em;">BEYOND WEBS</strong>
        <small style="display:block;font-size:11px;color:#a89f91;letter-spacing:0.08em;">VPN WEB SAAS</small>
      </div>
    </a>
    <div style="display:flex;align-items:center;gap:12px;">
      <a href="https://beyondimagination.co.technology/beyond-browser/" style="color:#d8cbbd;text-decoration:none;font-size:13px;padding:8px 16px;border-radius:8px;border:1px solid rgba(255,255,255,0.1);">Beyond Browser ↗</a>
      <a href="./" style="color:#d8cbbd;text-decoration:none;font-size:13px;padding:8px 16px;border-radius:8px;border:1px solid rgba(255,255,255,0.1);">Back to VPS Desktops ↗</a>
      <span class="vpn-badge" id="appStatusBadge"><i class="vpn-dot"></i> <span id="appStatusText">DISCONNECTED</span></span>
    </div>
  </header>

  <main class="vpn-app-main">
    <div class="vpn-hero-switch-card">
      <button type="button" class="vpn-power-btn" id="appPowerBtn" title="Click to Connect/Disconnect">
        ⌁
      </button>
      <h1 style="font-size:32px;margin-bottom:8px;color:#fff;">Beyond Webs VPN</h1>
      <p style="color:#a89f91;font-size:15px;max-width:560px;margin:0 auto 24px;">
        1-Click zero-configuration mesh routing through Beyond Webs Toronto datacenter (<code>northamerica-northeast2</code> · <code>10.188.0.0/20</code>). Bypasses local firewall filters and SSL inspection.
      </p>

      <div style="display:inline-flex;gap:20px;flex-wrap:wrap;justify-content:center;background:rgba(0,0,0,0.3);padding:14px 28px;border-radius:14px;border:1px solid rgba(255,255,255,0.06);font-size:13px;">
        <div><span>Assigned Mesh IP:</span> <strong id="appVirtualIp" style="color:#c05621;">10.188.4.12</strong></div>
        <div><span>Datacenter Egress:</span> <strong style="color:#10b981;">Toronto, CA (northamerica-northeast2)</strong></div>
        <div><span>Latency:</span> <strong id="appLatency">14 ms</strong></div>
        <div><span>Encryption:</span> <strong style="color:#fff;">ChaCha20-Poly1305</strong></div>
      </div>
      <p id="appMessage" style="margin-top:16px;font-size:13px;color:#a89f91;" role="status"></p>
    </div>

    <div class="vpn-grid-two">
      <!-- 1-Click In-Browser Web Surfer -->
      <div class="vpn-card">
        <h3>🚀 1-Click Web Surfer (In-Browser Proxy)</h3>
        <p>Surf any blocked site instantly without installing software on your device. Requests route through our server datacenter IP.</p>

        <div style="display:flex;gap:10px;margin-bottom:14px;flex-wrap:wrap;">
          <select id="appRegionSelect" aria-label="VPN Region" style="padding:12px 14px;border-radius:12px;border:1px solid rgba(255,255,255,0.15);background:#0e0a1b;color:#fff;font-size:14px;outline:none;">
            <option value="toronto">🇨🇦 Toronto (CA)</option>
            <option value="montreal">🇨🇦 Montréal (CA)</option>
            <option value="us-east">🇺🇸 US East (SC)</option>
            <option value="us-west">🇺🇸 US West (OR)</option>
          </select>
          <input type="text" id="appSurferInput" class="vpn-surfer-url" placeholder="https://www.playnow.com" value="https://www.playnow.com" style="background:#0e0a1b;border-color:rgba(255,255,255,0.15);color:#fff;flex:1;min-width:200px;">
          <button type="button" class="button primary" id="appSurferBtn">Surf <span>→</span></button>
        </div>

        <div class="vpn-quick-pills">
          <span style="font-size:12px;color:#8da3bf;display:inline-flex;align-items:center;">Quick 1-Click:</span>
          <a href="api/vpn-proxy.php?url=https://www.playnow.com" target="_blank" class="vpn-quick-pill" style="background:rgba(255,255,255,0.05);color:#d8cbbd;">🎲 PlayNow.com</a>
          <a href="api/vpn-proxy.php?url=https://api.ipify.org?format=json" target="_blank" class="vpn-quick-pill" style="background:rgba(255,255,255,0.05);color:#d8cbbd;">🔍 Check VPN IP</a>
          <a href="api/vpn-proxy.php?url=https://duckduckgo.com" target="_blank" class="vpn-quick-pill" style="background:rgba(255,255,255,0.05);color:#d8cbbd;">🌐 DuckDuckGo</a>
        </div>
      </div>

      <!-- 1-Click Client Downloads -->
      <div class="vpn-card">
        <h3>⬇️ Pre-Configured 1-Click Downloads</h3>
        <p>Connect your entire PC, Mac, or phone with a single click. Pre-generated keys with zero manual setup.</p>

        <div style="display:flex;flex-direction:column;gap:12px;">
          <a href="api/session.php?action=vpn-config&format=cmd" class="button primary" style="justify-content:center;text-align:center;" download>
            🪟 Download 1-Click Windows (.cmd) <span>→</span>
          </a>
          <button type="button" class="button ghost" id="appShowQrBtn" style="justify-content:center;color:#fff;border-color:rgba(255,255,255,0.15);">
            📱 Show Mobile QR Code (iOS / Android) <span>→</span>
          </button>
          <a href="api/session.php?action=vpn-config&format=wireguard" class="button ghost" style="justify-content:center;color:#a89f91;border-color:rgba(255,255,255,0.1);" download>
            📥 Download WireGuard (.conf)
          </a>
        </div>
      </div>
    </div>
  </main>

  <!-- Mobile QR Code Modal -->
  <div class="qr-modal-backdrop" id="appQrModal">
    <div class="qr-modal-content" style="background:#17122b;color:#fff;">
      <button class="qr-modal-close" id="appCloseQrBtn" type="button" style="color:#fff;">✖</button>
      <h3 style="color:#fff;">Scan with WireGuard Mobile</h3>
      <p style="color:#a89f91;">Open WireGuard on your iPhone or Android, tap <b>+</b> ➔ <b>Scan from QR code</b>.</p>
      <div style="background:#fff;padding:12px;border-radius:12px;display:inline-block;margin-bottom:16px;">
        <img id="appQrImg" src="" alt="WireGuard Mobile QR Code" style="width:220px;height:220px;display:block;">
      </div>
      <div>
        <a href="api/session.php?action=vpn-config&format=wireguard" class="button ghost" download style="font-size:13px;color:#fff;border-color:rgba(255,255,255,0.2);">Download .conf instead</a>
      </div>
    </div>
  </div>

  <script>
    const csrf = document.body.dataset.csrf;
    const powerBtn = document.getElementById('appPowerBtn');
    const statusBadge = document.getElementById('appStatusBadge');
    const statusText = document.getElementById('appStatusText');
    const msg = document.getElementById('appMessage');

    async function toggleVpn() {
      powerBtn.disabled = true;
      msg.textContent = 'Updating mesh tunnel state…';
      try {
        const res = await fetch('api/session.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ csrf, action: 'vpn-toggle' })
        });
        const data = await res.json();
        const isConn = data.vpn && data.vpn.status === 'connected';
        powerBtn.classList.toggle('active', isConn);
        statusBadge.classList.toggle('connected', isConn);
        statusText.textContent = isConn ? 'CONNECTED' : 'DISCONNECTED';
        msg.textContent = data.message || (isConn ? 'Secure Beyond VPN tunnel active!' : 'Disconnected.');
      } catch (e) {
        msg.textContent = e.message;
      } finally {
        powerBtn.disabled = false;
      }
    }

    powerBtn.addEventListener('click', toggleVpn);

    document.getElementById('appSurferBtn').addEventListener('click', () => {
      let url = document.getElementById('appSurferInput').value.trim() || 'https://www.playnow.com';
      const region = document.getElementById('appRegionSelect')?.value || 'toronto';
      window.open(`api/vpn-proxy.php?region=${encodeURIComponent(region)}&url=${encodeURIComponent(url)}`, '_blank');
    });

    const qrModal = document.getElementById('appQrModal');
    const qrImg = document.getElementById('appQrImg');
    document.getElementById('appShowQrBtn').addEventListener('click', async () => {
      qrModal.classList.add('active');
      try {
        const res = await fetch('api/session.php?action=vpn-config&format=raw');
        const data = await res.json();
        qrImg.src = `https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=${encodeURIComponent(data.config || '')}`;
      } catch (_) {
        qrImg.src = `https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=${encodeURIComponent('https://host.beyondimagination.co.technology/api/session.php?action=vpn-config')}`;
      }
    });
    document.getElementById('appCloseQrBtn').addEventListener('click', () => qrModal.classList.remove('active'));
    qrModal.addEventListener('click', (e) => { if (e.target === qrModal) qrModal.classList.remove('active'); });

    // Fetch initial status
    fetch('api/session.php?action=vpn-status').then(r => r.json()).then(data => {
      if (data.vpn) {
        const isConn = data.vpn.status === 'connected';
        powerBtn.classList.toggle('active', isConn);
        statusBadge.classList.toggle('connected', isConn);
        statusText.textContent = isConn ? 'CONNECTED' : 'DISCONNECTED';
        if (data.vpn.virtual_ip) document.getElementById('appVirtualIp').textContent = data.vpn.virtual_ip;
      }
    }).catch(() => {});
  </script>
</body>
</html>
