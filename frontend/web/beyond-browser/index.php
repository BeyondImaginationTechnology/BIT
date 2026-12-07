<?php
declare(strict_types=1);

header('Cache-Control: no-store');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#060914">
  <title>Beyond Browser — Explore Beyond Boundaries</title>
  <style>
    :root {
      --bg: #060914;
      --surface: #0b1022;
      --surface-2: #111833;
      --border: rgba(255, 255, 255, 0.1);
      --text: #f7f8ff;
      --muted: #9aa5c4;
      --orange: #ff6b2b;
      --orange-deep: #d94e14;
      --blue: #3b82f6;
      --cyan: #22d3ee;
    }

    * { box-sizing: border-box; }
    html { scroll-behavior: smooth; }

    body {
      margin: 0;
      background:
        radial-gradient(circle at 22% 18%, rgba(255, 107, 43, 0.12), transparent 36%),
        radial-gradient(circle at 78% 24%, rgba(34, 211, 238, 0.12), transparent 38%),
        linear-gradient(180deg, #060914 0%, #04060e 100%);
      color: var(--text);
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      min-height: 100vh;
      overflow-x: hidden;
    }

    .wrap {
      width: min(1200px, calc(100% - 40px));
      margin-inline: auto;
    }

    /* Header */
    header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 20px;
      padding: 20px 0;
    }

    .brand {
      display: inline-flex;
      align-items: center;
      gap: 12px;
      text-decoration: none;
      color: #fff;
      font-weight: 800;
      letter-spacing: 0.04em;
      font-size: 16px;
    }

    .logo {
      width: 34px;
      height: 34px;
      border-radius: 10px;
      background: linear-gradient(135deg, var(--orange), var(--cyan));
      display: grid;
      place-items: center;
      font-weight: 900;
      font-size: 18px;
      color: #fff;
      box-shadow: 0 0 20px rgba(255, 107, 43, 0.35);
    }

    .brand-cyan {
      color: var(--cyan);
    }

    .nav-links {
      display: flex;
      align-items: center;
      gap: 26px;
    }

    .nav-links a {
      color: var(--muted);
      text-decoration: none;
      font-size: 14px;
      font-weight: 500;
      transition: color 0.15s ease;
    }

    .nav-links a:hover {
      color: #fff;
    }

    .nav-download {
      padding: 9px 20px;
      border-radius: 10px;
      border: 1px solid rgba(255, 107, 43, 0.7);
      background: rgba(255, 107, 43, 0.08);
      color: #fff;
      text-decoration: none;
      font-size: 13px;
      font-weight: 700;
      box-shadow: 0 0 18px rgba(34, 211, 238, 0.18);
    }

    /* Hero */
    .hero {
      display: grid;
      grid-template-columns: 1.05fr 0.95fr;
      align-items: center;
      gap: 44px;
      padding: 44px 0 64px;
    }

    h1 {
      margin: 0 0 16px;
      font-size: clamp(38px, 5vw, 58px);
      line-height: 1.06;
      letter-spacing: -0.03em;
      font-weight: 800;
    }

    .grad-orange {
      background: linear-gradient(90deg, #ff7e47, #ffb088);
      -webkit-background-clip: text;
      background-clip: text;
      color: transparent;
    }

    .grad-cyan {
      background: linear-gradient(90deg, #67e8f9, #22d3ee);
      -webkit-background-clip: text;
      background-clip: text;
      color: transparent;
    }

    .hero-sub {
      margin: 0 0 28px;
      color: var(--muted);
      font-size: 17px;
      line-height: 1.6;
      max-width: 500px;
    }

    .cta-row {
      display: flex;
      align-items: center;
      gap: 14px;
      flex-wrap: wrap;
      margin-bottom: 16px;
    }

    .btn-win {
      display: inline-flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 13px 28px;
      border-radius: 12px;
      background: linear-gradient(135deg, var(--orange), var(--orange-deep));
      color: #fff;
      text-decoration: none;
      font-weight: 800;
      font-size: 16px;
      box-shadow: 0 10px 30px rgba(255, 107, 43, 0.35);
      transition: transform 0.15s ease;
    }

    .btn-win:hover {
      transform: translateY(-2px);
    }

    .btn-win small {
      font-size: 11px;
      font-weight: 500;
      opacity: 0.9;
      margin-top: 2px;
    }

    .btn-other {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      padding: 18px 24px;
      border-radius: 12px;
      border: 1px solid rgba(59, 130, 246, 0.45);
      background: rgba(15, 23, 42, 0.7);
      color: #dbeafe;
      text-decoration: none;
      font-weight: 700;
      font-size: 15px;
    }

    .btn-other:hover {
      border-color: var(--cyan);
      color: #fff;
    }

    .platform-note {
      font-size: 13px;
      color: var(--muted);
      margin: 0 0 34px;
    }

    /* 3 Feature Cards */
    .feature-cards {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 14px;
    }

    .f-card {
      padding: 18px;
      border-radius: 16px;
      background: rgba(11, 16, 34, 0.85);
      border: 1px solid var(--border);
    }

    .f-card.orange {
      border-color: rgba(255, 107, 43, 0.55);
      box-shadow: 0 0 24px rgba(255, 107, 43, 0.1);
    }

    .f-card.blue {
      border-color: rgba(59, 130, 246, 0.55);
      box-shadow: 0 0 24px rgba(59, 130, 246, 0.1);
    }

    .f-card.cyan {
      border-color: rgba(34, 211, 238, 0.55);
      box-shadow: 0 0 24px rgba(34, 211, 238, 0.1);
    }

    .f-icon {
      width: 34px;
      height: 34px;
      border-radius: 9px;
      display: grid;
      place-items: center;
      font-size: 17px;
      margin-bottom: 12px;
      background: rgba(255, 255, 255, 0.06);
    }

    .f-card h3 {
      margin: 0;
      font-size: 15px;
      line-height: 1.35;
      font-weight: 700;
    }

    /* Right Layered Browser Mockup */
    .mockup-stage {
      position: relative;
      min-height: 410px;
    }

    .win-back {
      position: relative;
      border-radius: 16px;
      background: #0d1224;
      border: 1px solid rgba(255, 255, 255, 0.12);
      box-shadow: 0 24px 60px rgba(0, 0, 0, 0.65);
      overflow: hidden;
    }

    .win-bar {
      display: flex;
      align-items: center;
      gap: 8px;
      padding: 10px 14px;
      background: #080b18;
      border-bottom: 1px solid var(--border);
      font-size: 11px;
      color: var(--muted);
    }

    .dots {
      display: flex;
      gap: 5px;
      margin-right: 6px;
    }

    .dots span {
      width: 9px;
      height: 9px;
      border-radius: 50%;
      background: #ef4444;
    }
    .dots span:nth-child(2) { background: #f59e0b; }
    .dots span:nth-child(3) { background: #10b981; }

    .tab-pill {
      padding: 4px 10px;
      border-radius: 7px;
      background: rgba(255, 255, 255, 0.06);
      color: #fff;
    }

    .win-omnibox {
      margin: 10px 14px;
      padding: 8px 12px;
      border-radius: 999px;
      background: #060914;
      border: 1px solid var(--border);
      font-size: 12px;
      color: var(--muted);
    }

    .win-front {
      margin: 10px 14px 16px 36px;
      border-radius: 14px;
      background: #0b1022;
      border: 1px solid rgba(34, 211, 238, 0.35);
      padding: 18px;
      box-shadow: 0 18px 40px rgba(0, 0, 0, 0.6);
    }

    .vpn-chip {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 5px 12px;
      border-radius: 999px;
      background: rgba(16, 185, 129, 0.15);
      border: 1px solid #10b981;
      color: #6ee7b7;
      font-size: 11px;
      font-weight: 700;
      margin-bottom: 12px;
    }

    .win-front h4 {
      margin: 0 0 6px;
      font-size: 16px;
    }

    .win-front p {
      margin: 0 0 14px;
      font-size: 12px;
      color: var(--muted);
    }

    .mock-stats {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 10px;
    }

    .mock-stat {
      padding: 10px;
      border-radius: 10px;
      background: rgba(255, 255, 255, 0.04);
      border: 1px solid var(--border);
      font-size: 11px;
      color: var(--muted);
    }

    .mock-stat strong {
      display: block;
      font-size: 14px;
      color: #fff;
      margin-top: 2px;
    }

    /* Other Platforms Section */
    .platforms {
      padding: 28px 0 72px;
      border-top: 1px solid var(--border);
    }

    .platforms h2 {
      font-size: 22px;
      margin: 0 0 18px;
    }

    .plat-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 14px;
    }

    .plat-card {
      padding: 20px;
      border-radius: 14px;
      background: var(--surface);
      border: 1px solid var(--border);
    }

    .plat-card h3 {
      margin: 0 0 6px;
      font-size: 16px;
    }

    .plat-card p {
      margin: 0;
      font-size: 13px;
      color: var(--muted);
      line-height: 1.5;
    }

    @media (max-width: 920px) {
      .hero { grid-template-columns: 1fr; }
      .nav-links { display: none; }
      .feature-cards { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>
  <div class="wrap">
    <header>
      <a href="./" class="brand">
        <span class="logo">B</span>
        <span>BEYOND <span class="brand-cyan">BROWSER</span></span>
      </a>
      <nav class="nav-links" aria-label="Beyond Browser navigation">
        <a href="#features">Features</a>
        <a href="#security">Security</a>
        <a href="https://host.beyondimagination.co.technology/vpn.php">VPN</a>
        <a href="https://beyondimagination.co.technology/">Ecosystem</a>
        <a href="https://beyondimagination.co.technology/help-center.php">Support</a>
      </nav>
      <a href="/releases/beyond-browser/Beyond-Browser-Setup-1.0.0.exe" class="nav-download" download>Download</a>
    </header>

    <main>
      <section class="hero">
        <div>
          <h1>
            Explore <span class="grad-orange">Beyond</span> <span class="grad-cyan">Boundaries</span>
          </h1>
          <p class="hero-sub">
            The ultra-fast, secure, and privacy-first Chromium browser with built-in Beyond VPN. Free forever.
          </p>

          <div class="cta-row">
            <a href="/releases/beyond-browser/Beyond-Browser-Setup-1.0.0.exe" class="btn-win" download>
              <span>Download for Windows (.exe)</span>
              <small>Windows 10/11 · v1.0.0</small>
            </a>
            <a href="#platforms" class="btn-other">Other Platforms</a>
          </div>

          <p class="platform-note">
            Also available for macOS, Linux, Android, and iOS
          </p>

          <div class="feature-cards" id="features">
            <div class="f-card orange">
              <div class="f-icon">🛡️</div>
              <h3>Built-in<br>Beyond VPN</h3>
            </div>
            <div class="f-card blue">
              <div class="f-icon">🚀</div>
              <h3>Chromium Speed<br>&amp; Extensions</h3>
            </div>
            <div class="f-card cyan" id="security">
              <div class="f-icon">🔒</div>
              <h3>Absolute Privacy<br>&amp; Security</h3>
            </div>
          </div>
        </div>

        <div class="mockup-stage" aria-hidden="true">
          <div class="win-back">
            <div class="win-bar">
              <div class="dots"><span></span><span></span><span></span></div>
              <span class="tab-pill">Beyond Browser</span>
              <span>Private Tab</span>
              <span>VPN</span>
            </div>
            <div class="win-omnibox">🔒 https://beyondimagination.co.technology/beyond-browser/</div>
            <div class="win-front">
              <div class="vpn-chip">● VPN Dashboard · Protected</div>
              <h4>Beyond VPN Ready</h4>
              <p>1-click Montreal Datacenter proxy &amp; custom SOCKS5/WireGuard tunnel support built directly into every tab.</p>
              <div class="mock-stats">
                <div class="mock-stat">Engine<strong>Chromium</strong></div>
                <div class="mock-stat">Search<strong>Google</strong></div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <section class="platforms" id="platforms">
        <h2>Other Platforms</h2>
        <div class="plat-grid">
          <div class="plat-card">
            <h3>🍎 macOS &amp; 🐧 Linux</h3>
            <p>Build <code>.dmg</code> or <code>.AppImage</code> from <code>frontend/desktop/BeyondBrowser/</code> with <code>npm run build:mac</code> or <code>npm run build:linux</code>.</p>
          </div>
          <div class="plat-card">
            <h3>🤖 Android</h3>
            <p>Native Chromium <code>WebView</code> browser with 1-click Beyond VPN toggle in <code>frontend/android/BeyondBrowserAndroid/</code>.</p>
          </div>
          <div class="plat-card">
            <h3>📱 iOS (TestFlight)</h3>
            <p>Native SwiftUI + <code>WKWebView</code> browser built via Codemagic (<code>ios-beyond-browser-testflight</code>).</p>
          </div>
        </div>
      </section>
    </main>
  </div>
</body>
</html>
