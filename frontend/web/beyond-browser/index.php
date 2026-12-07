<?php
declare(strict_types=1);

header('Cache-Control: no-store');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0d0a17">
  <title>Beyond Browser — Chromium Desktop &amp; Mobile, Beyond VPN Ready</title>
  <style>
    :root {
      --bg: #0d0a17;
      --surface: #17122b;
      --border: rgba(255, 255, 255, 0.1);
      --text: #f7f2ea;
      --muted: #a89f91;
      --accent: #c05621;
      --vpn: #10b981;
    }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      background: var(--bg);
      color: var(--text);
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }
    header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 18px 28px;
      border-bottom: 1px solid var(--border);
      background: rgba(18, 14, 30, 0.85);
    }
    .brand {
      display: flex;
      align-items: center;
      gap: 12px;
      text-decoration: none;
      color: #fff;
    }
    .logo {
      width: 36px;
      height: 36px;
      border-radius: 10px;
      background: var(--accent);
      display: grid;
      place-items: center;
      font-weight: 900;
      font-size: 18px;
    }
    nav {
      display: flex;
      gap: 12px;
      flex-wrap: wrap;
    }
    nav a {
      color: #d8cbbd;
      text-decoration: none;
      font-size: 13px;
      padding: 8px 14px;
      border-radius: 8px;
      border: 1px solid var(--border);
    }
    main {
      flex: 1;
      max-width: 980px;
      width: 100%;
      margin: 0 auto;
      padding: 56px 24px;
    }
    .hero {
      text-align: center;
      margin-bottom: 48px;
    }
    .badge {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 6px 14px;
      border-radius: 999px;
      background: rgba(16, 185, 129, 0.14);
      border: 1px solid var(--vpn);
      color: #6ee7b7;
      font-size: 12px;
      font-weight: 700;
      margin-bottom: 18px;
    }
    h1 {
      font-size: 42px;
      margin: 0 0 12px;
      letter-spacing: -0.02em;
    }
    .hero p {
      color: var(--muted);
      font-size: 16px;
      max-width: 620px;
      margin: 0 auto 28px;
      line-height: 1.6;
    }
    .actions {
      display: flex;
      gap: 12px;
      justify-content: center;
      flex-wrap: wrap;
    }
    .btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 14px 24px;
      border-radius: 12px;
      font-weight: 700;
      font-size: 15px;
      text-decoration: none;
    }
    .btn.primary {
      background: linear-gradient(145deg, var(--accent), #9c4215);
      color: #fff;
    }
    .btn.ghost {
      background: rgba(255, 255, 255, 0.05);
      color: var(--text);
      border: 1px solid var(--border);
    }
    .grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
      gap: 20px;
    }
    .card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 18px;
      padding: 26px;
    }
    .card h3 {
      margin: 0 0 8px;
      font-size: 18px;
    }
    .card p {
      margin: 0;
      color: var(--muted);
      font-size: 14px;
      line-height: 1.55;
    }
  </style>
</head>
<body>
  <header>
    <a href="./" class="brand">
      <span class="logo">B</span>
      <div>
        <strong>BEYOND BROWSER</strong>
      </div>
    </a>
    <nav>
      <a href="https://host.beyondimagination.co.technology/vpn.php">Beyond VPN ↗</a>
      <a href="https://beyondimagination.co.technology/os/">Beyond OS ↗</a>
    </nav>
  </header>

  <main>
    <section class="hero">
      <div class="badge">🛡️ Beyond VPN Ready · Chromium Engine</div>
      <h1>Beyond Browser</h1>
      <p>
        Chromium-based desktop browser for Windows, macOS, and Linux, plus native Android and iOS apps. Built with Google Search, private tabs, and 1-click Beyond VPN routing.
      </p>
      <div class="actions">
        <a href="/releases/beyond-browser/Beyond-Browser-Setup-1.0.0.exe" class="btn primary" download>
          🪟 Download for Windows (.exe)
        </a>
        <a href="https://host.beyondimagination.co.technology/vpn.php" class="btn ghost">
          🛡️ Open Beyond VPN
        </a>
      </div>
    </section>

    <section class="grid">
      <div class="card">
        <h3>🖥️ Desktop (Chromium)</h3>
        <p>Electron + Chromium multi-tab browser with Google Search, private sessions, DevTools, and SOCKS5 / Beyond VPN proxy support.</p>
      </div>
      <div class="card">
        <h3>📱 Android &amp; iOS</h3>
        <p>Native Android (Chromium WebView) and iOS (WKWebView via TestFlight) with 1-click Beyond VPN toggle.</p>
      </div>
      <div class="card">
        <h3>🛡️ Beyond VPN Ready</h3>
        <p>Route browser tabs through Beyond Webs Toronto Datacenter Proxy (northamerica-northeast2) or connect a WireGuard tunnel.</p>
      </div>
    </section>
  </main>
</body>
</html>
