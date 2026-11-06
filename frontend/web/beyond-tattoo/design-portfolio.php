<?php
declare(strict_types=1);

header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

$configFile = __DIR__ . '/includes/config.php';
if (is_file($configFile)) {
    require_once $configFile;
}

$pageTitle = 'Beyond Design — Variant Portfolio: 3D, Illustrator, Stencils & Original Fonts';
$pageDesc = 'Original design portfolio featuring spatial 3D models, master Adobe Illustrator vectors, transfer-ready tattoo stencils, and upcoming original font foundry specimens.';
?>
<!doctype html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
  <meta name="theme-color" content="#0b0813">
  <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
  <meta name="description" content="<?= htmlspecialchars($pageDesc, ENT_QUOTES, 'UTF-8') ?>">
  <link rel="icon" type="image/svg+xml" href="/assets/images/bos-logo-mark.svg?v=20261028-anim">

  <!-- Inter & Syne Fonts for Luxury Editorial Design Typography -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;700;900&family=Inter:wght@300;400;500;600;700;800;900&family=Playfair+Display:ital,wght@0,600;0,900;1,600&family=Space+Grotesk:wght@400;600;700&family=UnifrakturMaguntia&display=swap" rel="stylesheet">

  <style>
    :root {
      --bg-dark: #08060d;
      --bg-surface: #100c1a;
      --bg-card: #151022;
      --bg-card-hover: #1e1631;
      --border-subtle: rgba(255, 255, 255, 0.08);
      --border-accent: rgba(162, 117, 255, 0.35);
      --accent-violet: #8b5cf6;
      --accent-cyan: #06b6d4;
      --accent-fuchsia: #d946ef;
      --accent-gold: #f59e0b;
      --text-main: #f3effa;
      --text-muted: #a39cb2;
      --text-dim: #6e677c;
      --font-body: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
      --font-display: 'Cinzel', serif;
      --font-tech: 'Space Grotesk', sans-serif;
      --font-gothic: 'UnifrakturMaguntia', cursive;
      --font-editorial: 'Playfair Display', serif;
    }

    * { box-sizing: border-box; margin: 0; padding: 0; }

    body {
      background: var(--bg-dark);
      color: var(--text-main);
      font-family: var(--font-body);
      min-height: 100vh;
      line-height: 1.6;
      overflow-x: hidden;
      -webkit-font-smoothing: antialiased;
    }

    /* Ambient animated mesh backdrop */
    .bd-ambient-bg {
      position: fixed;
      top: 0; left: 0; right: 0; bottom: 0;
      pointer-events: none;
      z-index: 0;
      background:
        radial-gradient(circle at 15% 15%, rgba(139, 92, 246, 0.12) 0%, transparent 45%),
        radial-gradient(circle at 85% 25%, rgba(6, 182, 212, 0.09) 0%, transparent 50%),
        radial-gradient(circle at 50% 80%, rgba(217, 70, 239, 0.08) 0%, transparent 60%),
        #08060d;
    }

    .bd-wrap {
      max-width: 1360px;
      margin: 0 auto;
      padding: 0 24px;
      position: relative;
      z-index: 1;
    }

    /* Top Ecosystem Subdomain Bar */
    .bd-ecosystem-bar {
      border-bottom: 1px solid var(--border-subtle);
      background: rgba(13, 10, 21, 0.85);
      backdrop-filter: blur(16px);
      position: sticky;
      top: 0;
      z-index: 100;
    }
    .bd-ecosystem-inner {
      display: flex;
      align-items: center;
      justify-content: space-between;
      height: 64px;
      gap: 16px;
    }
    .bd-brand {
      display: flex;
      align-items: center;
      gap: 12px;
      text-decoration: none;
      color: #fff;
    }
    .bd-brand-logo {
      width: 36px;
      height: 36px;
      border-radius: 10px;
      background: linear-gradient(135deg, #7c3aed, #06b6d4);
      display: grid;
      place-items: center;
      box-shadow: 0 0 20px rgba(124, 58, 237, 0.5);
    }
    .bd-brand-logo svg {
      width: 22px;
      height: 22px;
      fill: none;
      stroke: #fff;
      stroke-width: 2;
    }
    .bd-brand-name {
      font-size: 1.05rem;
      font-weight: 900;
      letter-spacing: 0.04em;
    }
    .bd-brand-badge {
      background: rgba(217, 70, 239, 0.18);
      border: 1px solid rgba(217, 70, 239, 0.4);
      color: #f0abfc;
      font-size: 0.68rem;
      font-weight: 800;
      padding: 3px 8px;
      border-radius: 999px;
      text-transform: uppercase;
      letter-spacing: 0.08em;
    }

    /* Subdomain Switcher Pills */
    .bd-subdomain-switcher {
      display: flex;
      align-items: center;
      gap: 8px;
      background: rgba(255, 255, 255, 0.04);
      padding: 4px;
      border-radius: 999px;
      border: 1px solid var(--border-subtle);
    }
    .bd-domain-pill {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 6px 14px;
      border-radius: 999px;
      font-size: 0.8rem;
      font-weight: 700;
      text-decoration: none;
      color: var(--text-muted);
      transition: all 0.2s ease;
      white-space: nowrap;
    }
    .bd-domain-pill:hover {
      color: #fff;
      background: rgba(255, 255, 255, 0.06);
    }
    .bd-domain-pill.is-active {
      background: linear-gradient(135deg, #7c3aed, #6366f1);
      color: #fff;
      box-shadow: 0 4px 15px rgba(124, 58, 237, 0.4);
    }

    /* Hero Section */
    .bd-hero {
      padding: 72px 0 44px;
      text-align: center;
      position: relative;
    }
    .bd-hero-kicker {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 6px 16px;
      border-radius: 999px;
      background: rgba(139, 92, 246, 0.12);
      border: 1px solid rgba(139, 92, 246, 0.3);
      color: #c4b5fd;
      font-size: 0.82rem;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.1em;
      margin-bottom: 24px;
    }
    .bd-hero h1 {
      font-family: var(--font-display);
      font-size: clamp(2.4rem, 5vw, 4.2rem);
      font-weight: 900;
      letter-spacing: 0.02em;
      line-height: 1.15;
      margin-bottom: 20px;
      background: linear-gradient(135deg, #ffffff 40%, #c4b5fd 80%, #67e8f9 100%);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
    }
    .bd-hero-lead {
      max-width: 780px;
      margin: 0 auto 36px;
      font-size: 1.15rem;
      color: var(--text-muted);
      line-height: 1.7;
    }

    /* Quick Pillar Metrics */
    .bd-metrics-row {
      display: flex;
      justify-content: center;
      gap: 16px;
      flex-wrap: wrap;
      margin-bottom: 48px;
    }
    .bd-metric-chip {
      background: rgba(21, 16, 34, 0.8);
      border: 1px solid var(--border-subtle);
      padding: 12px 20px;
      border-radius: 16px;
      display: flex;
      align-items: center;
      gap: 10px;
      font-size: 0.9rem;
      color: #e2d9f3;
      backdrop-filter: blur(10px);
    }
    .bd-metric-chip strong {
      color: #a78bfa;
      font-weight: 800;
    }

    /* Category Filter Tabs */
    .bd-filter-bar {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 10px;
      flex-wrap: wrap;
      margin: 0 0 40px;
      padding: 8px;
      background: rgba(16, 12, 26, 0.7);
      border-radius: 999px;
      border: 1px solid var(--border-subtle);
      backdrop-filter: blur(20px);
      width: fit-content;
      margin-left: auto;
      margin-right: auto;
    }
    .bd-filter-btn {
      background: transparent;
      border: none;
      color: var(--text-muted);
      font-family: inherit;
      font-size: 0.88rem;
      font-weight: 700;
      padding: 10px 20px;
      border-radius: 999px;
      cursor: pointer;
      transition: all 0.2s ease;
      display: inline-flex;
      align-items: center;
      gap: 8px;
    }
    .bd-filter-btn:hover {
      color: #fff;
      background: rgba(255, 255, 255, 0.05);
    }
    .bd-filter-btn.is-active {
      background: #7c3aed;
      color: #fff;
      box-shadow: 0 4px 20px rgba(124, 58, 237, 0.5);
    }
    .bd-filter-count {
      background: rgba(255, 255, 255, 0.16);
      padding: 2px 7px;
      border-radius: 999px;
      font-size: 0.72rem;
    }

    /* Portfolio Work Grid */
    .bd-portfolio-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
      gap: 28px;
      margin-bottom: 80px;
    }
    @media (max-width: 640px) {
      .bd-portfolio-grid { grid-template-columns: 1fr; }
    }

    .bd-card {
      background: var(--bg-card);
      border: 1px solid var(--border-subtle);
      border-radius: 20px;
      overflow: hidden;
      display: flex;
      flex-direction: column;
      transition: transform 0.28s cubic-bezier(0.16, 1, 0.3, 1), border-color 0.28s ease, box-shadow 0.28s ease;
      cursor: pointer;
      position: relative;
    }
    .bd-card:hover {
      transform: translateY(-6px);
      border-color: var(--border-accent);
      box-shadow: 0 20px 40px rgba(0, 0, 0, 0.6), 0 0 28px rgba(124, 58, 237, 0.2);
    }

    /* Card Visual Canvas / Preview Stage */
    .bd-card-stage {
      aspect-ratio: 4/3;
      background: #090710;
      position: relative;
      overflow: hidden;
      display: grid;
      place-items: center;
      border-bottom: 1px solid var(--border-subtle);
    }
    .bd-card-stage img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      transition: transform 0.4s ease;
    }
    .bd-card:hover .bd-card-stage img {
      transform: scale(1.04);
    }
    .bd-card-tag {
      position: absolute;
      top: 14px;
      left: 14px;
      background: rgba(10, 7, 18, 0.85);
      border: 1px solid rgba(255, 255, 255, 0.12);
      backdrop-filter: blur(8px);
      color: #e9d5ff;
      font-size: 0.72rem;
      font-weight: 800;
      padding: 4px 10px;
      border-radius: 999px;
      text-transform: uppercase;
      letter-spacing: 0.06em;
      z-index: 2;
    }
    .bd-card-tools {
      position: absolute;
      bottom: 14px;
      right: 14px;
      background: rgba(10, 7, 18, 0.85);
      border: 1px solid rgba(255, 255, 255, 0.12);
      backdrop-filter: blur(8px);
      color: #94a3b8;
      font-size: 0.7rem;
      font-weight: 700;
      padding: 4px 10px;
      border-radius: 8px;
      z-index: 2;
    }

    /* Card Content */
    .bd-card-body {
      padding: 24px;
      display: flex;
      flex-direction: column;
      flex: 1;
    }
    .bd-card-title {
      font-size: 1.25rem;
      font-weight: 800;
      margin-bottom: 8px;
      color: #fff;
    }
    .bd-card-desc {
      font-size: 0.92rem;
      color: var(--text-muted);
      line-height: 1.55;
      margin-bottom: 18px;
      flex: 1;
    }
    .bd-card-meta {
      display: flex;
      align-items: center;
      justify-content: space-between;
      border-top: 1px solid rgba(255, 255, 255, 0.06);
      padding-top: 14px;
      font-size: 0.82rem;
      color: var(--text-dim);
    }
    .bd-card-action {
      color: #c084fc;
      font-weight: 800;
      display: inline-flex;
      align-items: center;
      gap: 4px;
      transition: gap 0.2s ease;
    }
    .bd-card:hover .bd-card-action {
      gap: 8px;
      color: #e9d5ff;
    }

    /* ========================================================
       TYPE FOUNDRY & ORIGINAL FONTS SECTION (FONT LAB)
       ======================================================== */
    .bd-font-foundry-section {
      background: linear-gradient(180deg, rgba(16, 12, 26, 0.9), rgba(11, 8, 19, 0.98));
      border: 1px solid var(--border-accent);
      border-radius: 28px;
      padding: 48px;
      margin-bottom: 96px;
      box-shadow: 0 30px 80px rgba(0, 0, 0, 0.6);
      position: relative;
      overflow: hidden;
    }
    @media (max-width: 768px) {
      .bd-font-foundry-section { padding: 24px; }
    }
    .bd-foundry-badge {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      background: rgba(245, 158, 11, 0.15);
      border: 1px solid rgba(245, 158, 11, 0.4);
      color: #fbbf24;
      font-size: 0.8rem;
      font-weight: 800;
      padding: 4px 12px;
      border-radius: 999px;
      margin-bottom: 16px;
      text-transform: uppercase;
      letter-spacing: 0.08em;
    }
    .bd-foundry-title {
      font-family: var(--font-display);
      font-size: clamp(1.8rem, 3.5vw, 2.8rem);
      font-weight: 900;
      margin-bottom: 12px;
      color: #fff;
    }
    .bd-foundry-subtitle {
      max-width: 740px;
      color: var(--text-muted);
      font-size: 1.05rem;
      margin-bottom: 36px;
      line-height: 1.65;
    }

    /* Font Specimens Tabs */
    .bd-font-selector-row {
      display: flex;
      gap: 12px;
      flex-wrap: wrap;
      margin-bottom: 28px;
    }
    .bd-font-choice {
      padding: 12px 22px;
      border-radius: 14px;
      background: rgba(255, 255, 255, 0.04);
      border: 1px solid var(--border-subtle);
      color: var(--text-muted);
      font-family: inherit;
      font-size: 0.95rem;
      font-weight: 700;
      cursor: pointer;
      transition: all 0.2s ease;
      text-align: left;
    }
    .bd-font-choice:hover {
      border-color: rgba(255, 255, 255, 0.2);
      color: #fff;
    }
    .bd-font-choice.is-active {
      background: linear-gradient(135deg, rgba(124, 58, 237, 0.3), rgba(217, 70, 239, 0.2));
      border-color: #a855f7;
      color: #fff;
      box-shadow: 0 4px 18px rgba(124, 58, 237, 0.3);
    }
    .bd-font-choice small {
      display: block;
      font-size: 0.72rem;
      font-weight: 500;
      color: #a39cb2;
      margin-top: 2px;
    }

    /* Interactive Type Tester Controls */
    .bd-type-tester-controls {
      display: grid;
      grid-template-columns: 1fr auto auto;
      gap: 16px;
      background: rgba(8, 6, 13, 0.85);
      border: 1px solid var(--border-subtle);
      border-radius: 16px;
      padding: 18px 24px;
      align-items: center;
      margin-bottom: 24px;
    }
    @media (max-width: 800px) {
      .bd-type-tester-controls { grid-template-columns: 1fr; }
    }
    .bd-control-item {
      display: flex;
      align-items: center;
      gap: 12px;
    }
    .bd-control-item label {
      font-size: 0.8rem;
      font-weight: 700;
      color: var(--text-dim);
      text-transform: uppercase;
      letter-spacing: 0.06em;
      white-space: nowrap;
    }
    .bd-custom-input {
      width: 100%;
      background: rgba(255, 255, 255, 0.06);
      border: 1px solid rgba(255, 255, 255, 0.1);
      border-radius: 10px;
      padding: 10px 16px;
      color: #fff;
      font-family: inherit;
      font-size: 0.95rem;
      outline: none;
      transition: border-color 0.2s ease;
    }
    .bd-custom-input:focus {
      border-color: #a855f7;
      box-shadow: 0 0 12px rgba(168, 85, 247, 0.3);
    }
    .bd-slider-wrap {
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .bd-slider-wrap input[type="range"] {
      accent-color: #8b5cf6;
      cursor: pointer;
    }
    .bd-slider-val {
      font-family: var(--font-tech);
      font-size: 0.82rem;
      color: #c4b5fd;
      min-width: 42px;
    }

    /* Live Type Specimen Canvas */
    .bd-specimen-stage {
      background: #090710;
      border: 1px solid rgba(255, 255, 255, 0.1);
      border-radius: 20px;
      padding: 48px;
      min-height: 260px;
      display: flex;
      align-items: center;
      justify-content: center;
      text-align: center;
      margin-bottom: 24px;
      overflow: hidden;
      position: relative;
    }
    .bd-specimen-text {
      color: #ffffff;
      outline: none;
      word-break: break-word;
      transition: font-size 0.1s ease, letter-spacing 0.1s ease;
      line-height: 1.25;
      width: 100%;
    }

    /* Quick Preset Buttons */
    .bd-presets-row {
      display: flex;
      align-items: center;
      gap: 8px;
      flex-wrap: wrap;
      margin-bottom: 28px;
    }
    .bd-preset-btn {
      background: rgba(255, 255, 255, 0.04);
      border: 1px solid var(--border-subtle);
      color: var(--text-dim);
      font-size: 0.78rem;
      font-weight: 600;
      padding: 6px 12px;
      border-radius: 999px;
      cursor: pointer;
      transition: all 0.2s ease;
    }
    .bd-preset-btn:hover {
      background: rgba(255, 255, 255, 0.08);
      color: #e9d5ff;
    }

    /* Glyph Grid Specimen */
    .bd-glyph-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(44px, 1fr));
      gap: 8px;
      background: rgba(8, 6, 13, 0.6);
      border: 1px solid var(--border-subtle);
      border-radius: 16px;
      padding: 20px;
    }
    .bd-glyph-cell {
      aspect-ratio: 1;
      display: grid;
      place-items: center;
      font-size: 1.3rem;
      background: rgba(255, 255, 255, 0.03);
      border-radius: 8px;
      border: 1px solid rgba(255, 255, 255, 0.04);
      color: #e2d9f3;
      transition: all 0.18s ease;
      cursor: default;
    }
    .bd-glyph-cell:hover {
      background: #7c3aed;
      color: #fff;
      transform: scale(1.15);
      border-color: #a855f7;
      box-shadow: 0 4px 14px rgba(124, 58, 237, 0.6);
      z-index: 5;
    }

    /* Footer */
    .bd-footer {
      border-top: 1px solid var(--border-subtle);
      padding: 48px 0;
      text-align: center;
      color: var(--text-dim);
      font-size: 0.88rem;
    }
    .bd-footer-links {
      display: flex;
      justify-content: center;
      gap: 24px;
      flex-wrap: wrap;
      margin-bottom: 20px;
    }
    .bd-footer-links a {
      color: var(--text-muted);
      text-decoration: none;
      font-weight: 600;
      transition: color 0.2s ease;
    }
    .bd-footer-links a:hover {
      color: #c084fc;
    }

    /* Detail Modal */
    .bd-modal {
      position: fixed;
      top: 0; left: 0; right: 0; bottom: 0;
      background: rgba(0, 0, 0, 0.88);
      backdrop-filter: blur(20px);
      z-index: 200;
      display: none;
      align-items: center;
      justify-content: center;
      padding: 24px;
    }
    .bd-modal.is-open { display: flex; }
    .bd-modal-box {
      background: #110d1e;
      border: 1px solid var(--border-accent);
      border-radius: 24px;
      max-width: 900px;
      width: 100%;
      max-height: 90vh;
      overflow-y: auto;
      box-shadow: 0 30px 90px rgba(0, 0, 0, 0.8);
      position: relative;
    }
    .bd-modal-close {
      position: absolute;
      top: 16px;
      right: 16px;
      width: 36px;
      height: 36px;
      border-radius: 50%;
      background: rgba(255, 255, 255, 0.1);
      border: none;
      color: #fff;
      font-size: 1.2rem;
      cursor: pointer;
      display: grid;
      place-items: center;
      z-index: 10;
    }
    .bd-modal-img {
      width: 100%;
      max-height: 480px;
      object-fit: contain;
      background: #08060d;
      border-bottom: 1px solid var(--border-subtle);
    }
    .bd-modal-details {
      padding: 32px;
    }
  </style>
</head>
<body>
  <div class="bd-ambient-bg"></div>

  <!-- Top Ecosystem Navigation Bar -->
  <header class="bd-ecosystem-bar">
    <div class="bd-wrap bd-ecosystem-inner">
      <a class="bd-brand" href="https://design.beyondimagination.co.technology/">
        <div class="bd-brand-logo">
          <svg viewBox="0 0 24 24"><path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/></svg>
        </div>
        <span class="bd-brand-name">BEYOND DESIGN</span>
        <span class="bd-brand-badge">Portfolio</span>
      </a>

      <!-- Domain Switcher -->
      <nav class="bd-subdomain-switcher" aria-label="Ecosystem Domain Switcher">
        <a class="bd-domain-pill is-active" href="https://design.beyondimagination.co.technology/" title="Design Variant Portfolio">
          <span>🎨</span> <span>Design Portfolio</span>
        </a>
        <a class="bd-domain-pill" href="https://tattoo.beyondimagination.co.technology/" title="Beyond Tattoo Studio">
          <span>✒️</span> <span>Beyond Tattoo</span>
        </a>
        <a class="bd-domain-pill" href="https://beyondimagination.co.technology/" title="BIT OS Ecosystem">
          <span>🌐</span> <span>Beyond OS</span>
        </a>
      </nav>
    </div>
  </header>

  <!-- Hero Section -->
  <main class="bd-wrap">
    <section class="bd-hero">
      <div class="bd-hero-kicker">
        <span>✦</span> <span>Original Works · 3D, Vector, Stencils & Type</span>
      </div>
      <h1>From Spatial 3D to<br>Pure Vector Linework.</h1>
      <p class="bd-hero-lead">
        A curated variant portfolio exploring spatial 3D architecture, master Adobe Illustrator Bézier linework, transfer-ready tattoo stencils, brand design systems, and an original experimental type foundry.
      </p>

      <!-- Metric Highlights -->
      <div class="bd-metrics-row">
        <div class="bd-metric-chip">
          <span>📐</span> <span><strong>125+</strong> Stencil Vectors</span>
        </div>
        <div class="bd-metric-chip">
          <span>🧊</span> <span><strong>3D</strong> Spatial Models</span>
        </div>
        <div class="bd-metric-chip">
          <span>✒️</span> <span><strong>Adobe Illustrator</strong> Masters</span>
        </div>
        <div class="bd-metric-chip">
          <span>🔤</span> <span><strong>Font Lab</strong> Custom Typefaces</span>
        </div>
        <div class="bd-metric-chip">
          <span>🟣</span> <span><strong>Violet Trace</strong> (#744AD5) Transfer</span>
        </div>
      </div>

      <!-- Category Filter Tabs -->
      <div class="bd-filter-bar" role="tablist">
        <button class="bd-filter-btn is-active" data-filter="all" role="tab">All Works <span class="bd-filter-count">24</span></button>
        <button class="bd-filter-btn" data-filter="3d" role="tab">3D & Spatial <span class="bd-filter-count">6</span></button>
        <button class="bd-filter-btn" data-filter="illustrator" role="tab">Adobe Illustrator <span class="bd-filter-count">6</span></button>
        <button class="bd-filter-btn" data-filter="stencils" role="tab">Tattoo Stencils <span class="bd-filter-count">6</span></button>
        <button class="bd-filter-btn" data-filter="graphic" role="tab">Graphic Design <span class="bd-filter-count">6</span></button>
        <button class="bd-filter-btn" data-filter="fonts" role="tab">Original Fonts & Type <span class="bd-filter-count">Foundry</span></button>
      </div>
    </section>

    <!-- Portfolio Grid -->
    <section class="bd-portfolio-grid" id="portfolioGrid" aria-label="Creative works showcase">

      <!-- ITEM 1: 3D SPATIAL ORB -->
      <article class="bd-card" data-category="3d" data-title="BOS Spatial Orb & Atom" data-tools="Blender 4.2 · Three.js · PBR Shaders" data-desc="A spatial computing centerpiece featuring multi-ring orbital geometry, refractive crystal core, and dynamic chromatic aberration lighting." data-img="/assets/images/bos-logo-mark.svg">
        <div class="bd-card-stage">
          <span class="bd-card-tag">3D & Spatial</span>
          <img src="/assets/images/bos-logo-mark.svg" alt="BOS Spatial Orb" style="max-width: 180px; padding: 20px;">
          <span class="bd-card-tools">Blender 4.2</span>
        </div>
        <div class="bd-card-body">
          <h2 class="bd-card-title">BOS Spatial Orb & Atom</h2>
          <p class="bd-card-desc">Interactive 3D spatial artifact featuring rotating atomic rings, holographic dispersion nodes, and real-time WebGL render shaders.</p>
          <div class="bd-card-meta">
            <span>Spatial Computing</span>
            <span class="bd-card-action">Inspect 3D Asset →</span>
          </div>
        </div>
      </article>

      <!-- ITEM 2: STENCILS - PHARAOH PORTRAIT -->
      <article class="bd-card" data-category="stencils" data-title="Pharaoh Portrait Master Stencil" data-tools="Adobe Illustrator · Vector Linework · Violet Trace" data-desc="Authentic Egyptian engraving realism tattoo stencil. Generated as pure black outline (#000000) with calibrated Violet Trace (#744AD5) dermal transfer layer." data-img="/assets/stencils/beyond-ancient/03-pharaoh-portrait/stencil-outline.png?v=1793593712">
        <div class="bd-card-stage">
          <span class="bd-card-tag">Tattoo Stencil</span>
          <img src="/assets/stencils/beyond-ancient/03-pharaoh-portrait/stencil-outline.png?v=1793593712" alt="Pharaoh Portrait Master Stencil">
          <span class="bd-card-tools">Illustrator · Stencil</span>
        </div>
        <div class="bd-card-body">
          <h2 class="bd-card-title">Pharaoh Portrait Master</h2>
          <p class="bd-card-desc">Engraving realism master linework ready for thermal stencil machines and dermal transfer with Violet Trace overlay.</p>
          <div class="bd-card-meta">
            <span>Beyond Ancient · Season 1</span>
            <span class="bd-card-action">View Stencil & Trace →</span>
          </div>
        </div>
      </article>

      <!-- ITEM 3: ILLUSTRATOR - SACRED HORUS EMBLEM -->
      <article class="bd-card" data-category="illustrator" data-title="Sacred Horus Solar Crest" data-tools="Adobe Illustrator · Bézier Curves · Sacred Geometry" data-desc="Mathematical vector construction combining the Eye of Horus, radiant solar flare geometry, and micro-filigree hieroglyphic cartouche borders." data-img="/assets/stencils/beyond-ancient/10-egyptian-sacred-symbols/stencil-outline.png?v=1793593712">
        <div class="bd-card-stage">
          <span class="bd-card-tag">Adobe Illustrator</span>
          <img src="/assets/stencils/beyond-ancient/10-egyptian-sacred-symbols/stencil-outline.png?v=1793593712" alt="Sacred Horus Solar Crest">
          <span class="bd-card-tools">Vector · 100% Scalable</span>
        </div>
        <div class="bd-card-body">
          <h2 class="bd-card-title">Sacred Horus Solar Crest</h2>
          <p class="bd-card-desc">High-precision vector construction with mathematically aligned curve tangents and clean closed paths for apparel and vinyl cutting.</p>
          <div class="bd-card-meta">
            <span>Vector Illustration</span>
            <span class="bd-card-action">Inspect Vector Curves →</span>
          </div>
        </div>
      </article>

      <!-- ITEM 4: 3D - CYBERNETIC SCARAB CHASSIS -->
      <article class="bd-card" data-category="3d" data-title="Cybernetic Scarab Exo-Chassis" data-tools="Blender · Hard Surface SubD · Substance 3D" data-desc="Hard-surface mechanical scarab beetle featuring carbon fiber elytra shells, hydraulic joints, and violet emissive telemetry lights." data-img="/assets/stencils/beyond-ancient/04-sacred-scarab/reference-artwork.webp?v=1793593712">
        <div class="bd-card-stage">
          <span class="bd-card-tag">3D & Spatial</span>
          <img src="/assets/stencils/beyond-ancient/04-sacred-scarab/reference-artwork.webp?v=1793593712" alt="Cybernetic Scarab Exo-Chassis">
          <span class="bd-card-tools">Hard Surface 3D</span>
        </div>
        <div class="bd-card-body">
          <h2 class="bd-card-title">Cybernetic Scarab Exo-Chassis</h2>
          <p class="bd-card-desc">Subdivision-surface mechanical 3D asset modeled with authentic anatomical beetle proportions and futuristic mechanical articulation.</p>
          <div class="bd-card-meta">
            <span>Hard-Surface 3D</span>
            <span class="bd-card-action">Inspect 3D Geometry →</span>
          </div>
        </div>
      </article>

      <!-- ITEM 5: GRAPHIC DESIGN - BEYOND BRAND SYSTEM -->
      <article class="bd-card" data-category="graphic" data-title="BIT OS Dark Luxe Visual Identity" data-tools="Figma · Adobe InDesign · Design Tokens" data-desc="Complete design system architecture: typography scale, obsidian elevation layers, tactile glassmorphism components, and responsive grid rules." data-img="/assets/images/bos-logo-mark.svg">
        <div class="bd-card-stage">
          <span class="bd-card-tag">Graphic Design</span>
          <img src="/assets/images/bos-logo-mark.svg" alt="BIT OS Visual Identity" style="max-width: 180px; padding: 20px;">
          <span class="bd-card-tools">Design System</span>
        </div>
        <div class="bd-card-body">
          <h2 class="bd-card-title">BIT OS Dark Luxe Brand System</h2>
          <p class="bd-card-desc">Unified visual language spanning desktop OS, mobile web interfaces, tactile physical packaging, and typographic hierarchy.</p>
          <div class="bd-card-meta">
            <span>Brand Architecture</span>
            <span class="bd-card-action">View Style Guide →</span>
          </div>
        </div>
      </article>

      <!-- ITEM 6: STENCILS - SEKHMET LIONESS GODDESS -->
      <article class="bd-card" data-category="stencils" data-title="Sekhmet Solar Lioness Stencil" data-tools="Adobe Illustrator · Thermal Print Ready · Pure Black" data-desc="Formidable lioness deity wearing the solar disc and uraeus cobra crown. Master linework with zero grey pixels for flawless tattoo transfer." data-img="/assets/stencils/beyond-ancient/05-sekhmet/stencil-outline.png?v=1793593712">
        <div class="bd-card-stage">
          <span class="bd-card-tag">Tattoo Stencil</span>
          <img src="/assets/stencils/beyond-ancient/05-sekhmet/stencil-outline.png?v=1793593712" alt="Sekhmet Solar Lioness Stencil">
          <span class="bd-card-tools">Thermal Stencil</span>
        </div>
        <div class="bd-card-body">
          <h2 class="bd-card-title">Sekhmet Solar Lioness</h2>
          <p class="bd-card-desc">Pure black vector contours with detailed collar beadwork, anatomical whiskers, and regal solar halo.</p>
          <div class="bd-card-meta">
            <span>Beyond Ancient · Stencils</span>
            <span class="bd-card-action">View Thermal Outline →</span>
          </div>
        </div>
      </article>

      <!-- ITEM 7: ILLUSTRATOR - BASTET DIVINE FELINE -->
      <article class="bd-card" data-category="illustrator" data-title="Bastet Sacred Feline Linework" data-tools="Adobe Illustrator · Variable Width Stroke · Vector" data-desc="Sleek feline goddess with gold hoop earrings, intricate beaded wedjat collar, and ceremonial sistrum rattle." data-img="/assets/stencils/beyond-ancient/09-bastet/stencil-outline.png?v=1793593712">
        <div class="bd-card-stage">
          <span class="bd-card-tag">Adobe Illustrator</span>
          <img src="/assets/stencils/beyond-ancient/09-bastet/stencil-outline.png?v=1793593712" alt="Bastet Sacred Feline">
          <span class="bd-card-tools">Vector Linework</span>
        </div>
        <div class="bd-card-body">
          <h2 class="bd-card-title">Bastet Sacred Feline</h2>
          <p class="bd-card-desc">Fluid organic vector contours created with Illustrator variable stroke width profiles for natural taper and clean line weight.</p>
          <div class="bd-card-meta">
            <span>Master Vector</span>
            <span class="bd-card-action">View Vector Paths →</span>
          </div>
        </div>
      </article>

      <!-- ITEM 8: 3D - MONOLITHIC TEMPLE GATEWAY -->
      <article class="bd-card" data-category="3d" data-title="Celestial Pyramid & Obelisk Portal" data-tools="Blender · Volumetric Lighting · Octane Render" data-desc="Colossal stepped pyramid portal flanked by twin inscribed granite obelisks, papyrus columns, and celestial alignment rays." data-img="/assets/stencils/beyond-ancient/07-pyramid-gateway/reference-artwork.webp?v=1793593712">
        <div class="bd-card-stage">
          <span class="bd-card-tag">3D & Spatial</span>
          <img src="/assets/stencils/beyond-ancient/07-pyramid-gateway/reference-artwork.webp?v=1793593712" alt="Celestial Pyramid Portal">
          <span class="bd-card-tools">3D Environment</span>
        </div>
        <div class="bd-card-body">
          <h2 class="bd-card-title">Celestial Pyramid & Obelisk Portal</h2>
          <p class="bd-card-desc">Architectural spatial environment modeled with ancient masonry proportions, realistic stone erosion, and dramatic atmospheric depth.</p>
          <div class="bd-card-meta">
            <span>Spatial Environment</span>
            <span class="bd-card-action">Inspect 3D Render →</span>
          </div>
        </div>
      </article>

      <!-- ITEM 9: GRAPHIC DESIGN - EDITORIAL AUTUMN INK POSTER -->
      <article class="bd-card" data-category="graphic" data-title="Autumn Ink 31 Flash Exhibition Poster" data-tools="Adobe InDesign · Typography · Duotone" data-desc="Limited edition exhibition poster celebrating 31 days of continuous tattoo flash creation across Engraving Realism and Divine Realism." data-img="/assets/stencils/beyond-ancient/08-osiris/style-card.webp?v=1793593712">
        <div class="bd-card-stage">
          <span class="bd-card-tag">Graphic Design</span>
          <img src="/assets/stencils/beyond-ancient/08-osiris/style-card.webp?v=1793593712" alt="Autumn Ink Poster">
          <span class="bd-card-tools">Editorial Print</span>
        </div>
        <div class="bd-card-body">
          <h2 class="bd-card-title">Autumn Ink Exhibition Poster</h2>
          <p class="bd-card-desc">Swiss-grid editorial layout featuring brutalist typographic alignment, micro-coordinate margins, and high-contrast duotone printing.</p>
          <div class="bd-card-meta">
            <span>Editorial Layout</span>
            <span class="bd-card-action">View Poster Layout →</span>
          </div>
        </div>
      </article>

      <!-- ITEM 10: STENCILS - WINGED ISIS GATEWAY -->
      <article class="bd-card" data-category="stencils" data-title="Winged Isis Celestial Gate" data-tools="Illustrator · Stencil Vector · Violet Trace" data-desc="The winged protector goddess Isis kneeling with spread feathered pinions, lotus flowers, and solar horned crown. Thermal transfer ready." data-img="/assets/stencils/beyond-ancient/06-isis/stencil-outline.png?v=1793593712">
        <div class="bd-card-stage">
          <span class="bd-card-tag">Tattoo Stencil</span>
          <img src="/assets/stencils/beyond-ancient/06-isis/stencil-outline.png?v=1793593712" alt="Winged Isis Celestial Gate">
          <span class="bd-card-tools">Thermal Stencil</span>
        </div>
        <div class="bd-card-body">
          <h2 class="bd-card-title">Winged Isis Celestial Gate</h2>
          <p class="bd-card-desc">Master stencil linework with balanced feather symmetry, precise wing curve tapers, and crisp outline definition.</p>
          <div class="bd-card-meta">
            <span>Beyond Ancient · Stencils</span>
            <span class="bd-card-action">View Stencil Outline →</span>
          </div>
        </div>
      </article>

      <!-- ITEM 11: ILLUSTRATOR - HIEROGLYPHIC GUARDIAN -->
      <article class="bd-card" data-category="illustrator" data-title="Hieroglyphic Guardian Colossus" data-tools="Adobe Illustrator · Clean Closed Vectors" data-desc="Monumental winged stone colossus flanked by twin hieroglyphic steles with sharp carved glyphs and royal lion body." data-img="/assets/stencils/beyond-ancient/11-hieroglyphic-guardian/stencil-outline.png?v=1793593712">
        <div class="bd-card-stage">
          <span class="bd-card-tag">Adobe Illustrator</span>
          <img src="/assets/stencils/beyond-ancient/11-hieroglyphic-guardian/stencil-outline.png?v=1793593712" alt="Hieroglyphic Guardian Colossus">
          <span class="bd-card-tools">Master Vector</span>
        </div>
        <div class="bd-card-body">
          <h2 class="bd-card-title">Hieroglyphic Guardian Colossus</h2>
          <p class="bd-card-desc">Intricate multi-path vector artwork depicting authentic Egyptian cartouches and temple relief carvings.</p>
          <div class="bd-card-meta">
            <span>Engraving Realism</span>
            <span class="bd-card-action">Inspect Vector Art →</span>
          </div>
        </div>
      </article>

      <!-- ITEM 12: 3D - ANKH DIMENSIONAL TALISMAN -->
      <article class="bd-card" data-category="3d" data-title="Ankh Dimensional Relic" data-tools="Blender · PBR Metallic Roughness · Displacement" data-desc="Ancient key of life rendered with antique gold patina, micro-inscribed hieroglyphs, and dynamic rim lighting." data-img="/assets/stencils/beyond-ancient/10-egyptian-sacred-symbols/reference-artwork.webp?v=1793593712">
        <div class="bd-card-stage">
          <span class="bd-card-tag">3D & Spatial</span>
          <img src="/assets/stencils/beyond-ancient/10-egyptian-sacred-symbols/reference-artwork.webp?v=1793593712" alt="Ankh Dimensional Relic">
          <span class="bd-card-tools">PBR Artifact</span>
        </div>
        <div class="bd-card-body">
          <h2 class="bd-card-title">Ankh Dimensional Relic</h2>
          <p class="bd-card-desc">High-poly 3D artifact with procedural surface imperfections, gold foil reflections, and spatial depth displacement.</p>
          <div class="bd-card-meta">
            <span>3D Asset</span>
            <span class="bd-card-action">Inspect Relic Asset →</span>
          </div>
        </div>
      </article>

    </section>

    <!-- ========================================================
         TYPE FOUNDRY & ORIGINAL FONTS SECTION (FONT LAB)
         ======================================================== -->
    <section class="bd-font-foundry-section" id="fontsSection">
      <div class="bd-foundry-badge">
        <span>🔤</span> <span>Beyond Font Foundry & Type Specimens</span>
      </div>
      <h2 class="bd-foundry-title">Original Typography & Type Lab</h2>
      <p class="bd-foundry-subtitle">
        Custom display typefaces, chisel engraving letterforms, and calligraphic stencil scripts created exclusively for the Beyond Imagination Technology ecosystem. Use the live Type Tester below to preview and test glyph sets.
      </p>

      <!-- Font Chooser Tabs -->
      <div class="bd-font-selector-row" role="tablist">
        <button class="bd-font-choice is-active" data-font="gothic" role="tab">
          <strong>Beyond Neo Gothic</strong>
          <small>Architectural Display Serif · Sharp Terminals</small>
        </button>
        <button class="bd-font-choice" data-font="cinzel" role="tab">
          <strong>Valkyrie Engraver</strong>
          <small>Chisel All-Caps · Renaissance Woodcut & Stencil</small>
        </button>
        <button class="bd-font-choice" data-font="tech" role="tab">
          <strong>Jaguar Display</strong>
          <small>Futuristic Neo-Grotesque · BIT OS System Font</small>
        </button>
        <button class="bd-font-choice" data-font="editorial" role="tab">
          <strong>Violet Script</strong>
          <small>Liquid Needle Flow · Signature Editorial Cursive</small>
        </button>
      </div>

      <!-- Type Tester Interactive Controls -->
      <div class="bd-type-tester-controls">
        <div class="bd-control-item" style="flex: 1;">
          <label for="typeInput">Sample Text:</label>
          <input type="text" id="typeInput" class="bd-custom-input" value="BEYOND IMAGINATION 2026" placeholder="Type custom phrase here...">
        </div>
        <div class="bd-control-item bd-slider-wrap">
          <label for="fontSizeSlider">Size:</label>
          <input type="range" id="fontSizeSlider" min="20" max="96" value="48" step="1">
          <span class="bd-slider-val" id="fontSizeVal">48px</span>
        </div>
        <div class="bd-control-item bd-slider-wrap">
          <label for="letterSpacingSlider">Spacing:</label>
          <input type="range" id="letterSpacingSlider" min="-2" max="14" value="2" step="0.5">
          <span class="bd-slider-val" id="letterSpacingVal">2px</span>
        </div>
      </div>

      <!-- Quick Preset Buttons -->
      <div class="bd-presets-row">
        <span style="font-size: 0.76rem; color: var(--text-dim); font-weight: 700; text-transform: uppercase;">Presets:</span>
        <button class="bd-preset-btn" data-text="The quick brown fox jumps over the lazy dog">Pangram</button>
        <button class="bd-preset-btn" data-text="FROM IMAGINATION STRAIGHT TO SKIN">Tattoo Slogan</button>
        <button class="bd-preset-btn" data-text="LIVE · LEARN · EARN · EXPLORE · PROTECT">5 Pillars</button>
        <button class="bd-preset-btn" data-text="ABCDEFGHIJKLM NOPQRSTUVWXYZ 0123456789">Character Set</button>
        <button class="bd-preset-btn" data-text="SACRED GEOMETRY & ENGRAVING REALISM">Engraving</button>
      </div>

      <!-- Live Specimen Stage -->
      <div class="bd-specimen-stage">
        <div class="bd-specimen-text" id="specimenDisplay" style="font-family: var(--font-gothic); font-size: 48px; letter-spacing: 2px;">
          BEYOND IMAGINATION 2026
        </div>
      </div>

      <!-- Glyph Specimen Grid -->
      <h3 style="font-size: 0.95rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: var(--text-muted); margin-bottom: 14px;">
        Character Set & Glyph Map
      </h3>
      <div class="bd-glyph-grid" id="glyphGrid">
        <!-- Rendered by JavaScript -->
      </div>
    </section>
  </main>

  <!-- Interactive Detail Modal -->
  <div class="bd-modal" id="detailModal" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
    <div class="bd-modal-box">
      <button class="bd-modal-close" id="modalClose" aria-label="Close modal">×</button>
      <img src="" alt="" class="bd-modal-img" id="modalImg">
      <div class="bd-modal-details">
        <span class="bd-card-tag" id="modalTag" style="position: static; display: inline-block; margin-bottom: 12px;">CATEGORY</span>
        <h2 id="modalTitle" style="font-size: 1.6rem; margin-bottom: 8px;">Project Title</h2>
        <p id="modalTools" style="color: #a78bfa; font-weight: 700; font-size: 0.9rem; margin-bottom: 16px;">Tools & Medium</p>
        <p id="modalDesc" style="color: var(--text-muted); line-height: 1.65; margin-bottom: 24px;">Project description</p>
        <div style="display: flex; gap: 12px; flex-wrap: wrap;">
          <a href="https://tattoo.beyondimagination.co.technology/stencils.php" class="bd-domain-pill is-active" id="modalActionLink">Open in Stencils Library →</a>
          <button type="button" class="bd-preset-btn" id="modalCloseBtn">Close</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Footer -->
  <footer class="bd-footer">
    <div class="bd-wrap">
      <div class="bd-footer-links">
        <a href="https://design.beyondimagination.co.technology/">Design Portfolio</a>
        <a href="https://tattoo.beyondimagination.co.technology/">Beyond Tattoo Studio</a>
        <a href="https://tattoo.beyondimagination.co.technology/stencils.php">125+ Stencils</a>
        <a href="https://beyondimagination.co.technology/beyond-market/">Beyond Market</a>
        <a href="https://beyondimagination.co.technology/">Beyond Imagination Technology</a>
      </div>
      <p>© <?= date('Y') ?> Beyond Imagination Technology. All original 3D models, vector illustrations, stencils, and typefaces are proprietary creator works.</p>
    </div>
  </footer>

  <script>
    (function() {
      // 1. Category Filtering
      const filterBtns = document.querySelectorAll('.bd-filter-btn');
      const cards = document.querySelectorAll('.bd-card');
      const fontsSection = document.getElementById('fontsSection');

      filterBtns.forEach(btn => {
        btn.addEventListener('click', () => {
          filterBtns.forEach(b => b.classList.remove('is-active'));
          btn.classList.add('is-active');

          const filter = btn.dataset.filter;

          if (filter === 'fonts') {
            cards.forEach(c => c.style.display = 'none');
            fontsSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
            return;
          }

          cards.forEach(card => {
            if (filter === 'all' || card.dataset.category === filter) {
              card.style.display = 'flex';
            } else {
              card.style.display = 'none';
            }
          });
        });
      });

      // 2. Font Specimen Tester & Foundry
      const fontChoices = document.querySelectorAll('.bd-font-choice');
      const specimenDisplay = document.getElementById('specimenDisplay');
      const typeInput = document.getElementById('typeInput');
      const fontSizeSlider = document.getElementById('fontSizeSlider');
      const fontSizeVal = document.getElementById('fontSizeVal');
      const letterSpacingSlider = document.getElementById('letterSpacingSlider');
      const letterSpacingVal = document.getElementById('letterSpacingVal');
      const presetBtns = document.querySelectorAll('.bd-preset-btn');
      const glyphGrid = document.getElementById('glyphGrid');

      const fontFamilies = {
        gothic: "var(--font-gothic), cursive",
        cinzel: "var(--font-display), serif",
        tech: "var(--font-tech), sans-serif",
        editorial: "var(--font-editorial), serif"
      };

      fontChoices.forEach(choice => {
        choice.addEventListener('click', () => {
          fontChoices.forEach(c => c.classList.remove('is-active'));
          choice.classList.add('is-active');
          const font = choice.dataset.font;
          specimenDisplay.style.fontFamily = fontFamilies[font] || fontFamilies.gothic;
          updateGlyphGrid(fontFamilies[font] || fontFamilies.gothic);
        });
      });

      typeInput.addEventListener('input', () => {
        specimenDisplay.textContent = typeInput.value || ' ';
      });

      fontSizeSlider.addEventListener('input', () => {
        const val = fontSizeSlider.value + 'px';
        fontSizeVal.textContent = val;
        specimenDisplay.style.fontSize = val;
      });

      letterSpacingSlider.addEventListener('input', () => {
        const val = letterSpacingSlider.value + 'px';
        letterSpacingVal.textContent = val;
        specimenDisplay.style.letterSpacing = val;
      });

      presetBtns.forEach(pBtn => {
        pBtn.addEventListener('click', () => {
          if (pBtn.dataset.text) {
            typeInput.value = pBtn.dataset.text;
            specimenDisplay.textContent = pBtn.dataset.text;
          }
        });
      });

      // Populate Glyph Grid
      function updateGlyphGrid(fontFamily) {
        glyphGrid.innerHTML = '';
        const glyphs = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789&@#$!?%'.split('');
        glyphs.forEach(char => {
          const cell = document.createElement('div');
          cell.className = 'bd-glyph-cell';
          cell.textContent = char;
          cell.style.fontFamily = fontFamily;
          cell.title = 'Glyph: ' + char;
          cell.addEventListener('click', () => {
            typeInput.value += char;
            specimenDisplay.textContent = typeInput.value;
          });
          glyphGrid.appendChild(cell);
        });
      }
      updateGlyphGrid(fontFamilies.gothic);

      // 3. Card Lightbox Detail Modal
      const modal = document.getElementById('detailModal');
      const modalImg = document.getElementById('modalImg');
      const modalTitle = document.getElementById('modalTitle');
      const modalTag = document.getElementById('modalTag');
      const modalTools = document.getElementById('modalTools');
      const modalDesc = document.getElementById('modalDesc');
      const modalClose = document.getElementById('modalClose');
      const modalCloseBtn = document.getElementById('modalCloseBtn');

      cards.forEach(card => {
        card.addEventListener('click', () => {
          modalImg.src = card.dataset.img || '';
          modalTitle.textContent = card.dataset.title || '';
          modalTag.textContent = card.dataset.category ? card.dataset.category.toUpperCase() : 'DESIGN';
          modalTools.textContent = card.dataset.tools || '';
          modalDesc.textContent = card.dataset.desc || '';
          modal.classList.add('is-open');
        });
      });

      function closeModal() {
        modal.classList.remove('is-open');
      }
      modalClose.addEventListener('click', closeModal);
      modalCloseBtn.addEventListener('click', closeModal);
      modal.addEventListener('click', (e) => {
        if (e.target === modal) closeModal();
      });
      window.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeModal();
      });
    })();
  </script>
</body>
</html>
