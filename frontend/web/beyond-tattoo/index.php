<?php
declare(strict_types=1);

header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

$httpHost = strtolower($_SERVER['HTTP_HOST'] ?? '');
if (str_starts_with($httpHost, 'design.') || (isset($_GET['view']) && $_GET['view'] === 'design') || isset($_GET['design'])) {
    require __DIR__ . '/design-portfolio.php';
    exit;
}

require_once __DIR__ . '/../includes/ecosystem.php';
require_once __DIR__ . '/../ai/includes/bootstrap.php';
require_once __DIR__ . '/includes/stencil-content.php';

// The public storefront uses its own compact navigation instead of the full OS shell.
$disableBeyondShell = true;
$pageTitle = 'Beyond Tattoo — AR Tattoo Camera, Healing Companion & Studio Stencils';
require __DIR__ . '/includes/header.php';

$csrf = csrf_token();
$stencilDay = bt_stencil_content();
$downloadFile = $stencilDay['package_url'];
$packImage = trim((string)($stencilDay['pack_image_url'] ?? '')) ?: $stencilDay['preview_url'];
$libraryAssets = bt_asset_library();
$libraryCatalog = bt_library_collections();
$homeCollectionSlugs = ['divine-realism', 'beyond-ancient', 'japanese-legends', 'dark-realism'];
$libraryCounts = [];
$libraryPreviews = [];
foreach ($libraryAssets as $asset) {
    $libraryCounts[$asset['collection_slug']] = ($libraryCounts[$asset['collection_slug']] ?? 0) + 1;
    $libraryPreviews[$asset['collection_slug']] ??= $asset['preview_url'];
}

// Keep the homepage package stage aligned with the public Autumn Ink release.
$dailyStylesheet = null;
$currentStylesheetSequence = null;
$stylesheetPosterUrl = '';
try {
    $stylesheetCatalog = json_decode(
        (string) file_get_contents(__DIR__ . '/data/autumn-ink-stylesheets.json'),
        true,
        512,
        JSON_THROW_ON_ERROR
    );
    $timezone = new DateTimeZone((string) ($stylesheetCatalog['campaign']['timezone'] ?? 'America/Vancouver'));
    $today = new DateTimeImmutable('today', $timezone);
    $campaignStart = new DateTimeImmutable((string) ($stylesheetCatalog['campaign']['start_date'] ?? ''), $timezone);
    $totalReleases = (int) ($stylesheetCatalog['campaign']['total_releases'] ?? 31);
    $daysIntoCampaign = (int) $campaignStart->diff($today)->format('%r%a');
    if ($daysIntoCampaign >= 0 && $daysIntoCampaign < $totalReleases) {
        $currentStylesheetSequence = $daysIntoCampaign + 1;
    }
    $poster = ltrim((string) ($stylesheetCatalog['campaign']['poster'] ?? ''), '/');
    if ($poster !== '' && is_file(__DIR__ . '/' . $poster)) {
        $stylesheetPosterUrl = bt_app_url($poster);
    }
    foreach ((array) ($stylesheetCatalog['releases'] ?? []) as $release) {
        if (!is_array($release) || empty($release['asset']) || empty($release['title'])) {
            continue;
        }
        $releaseDate = new DateTimeImmutable((string) ($release['date'] ?? ''), $timezone);
        $asset = ltrim((string) $release['asset'], '/');
        if ($currentStylesheetSequence === (int) ($release['sequence'] ?? 0)
            && $releaseDate <= $today
            && is_file(__DIR__ . '/' . $asset)) {
            $dailyStylesheet = [
                'sequence' => max(1, (int) ($release['sequence'] ?? 1)),
                'title' => (string) $release['title'],
                'asset_url' => bt_app_url($asset),
            ];
        }
    }
} catch (Throwable $e) {
    // Stencil fallback
}

$featuredDateBadge = strtoupper($stencilDay['display_date'] ?? '');
if (!empty($stencilDay['iso_date'])) {
    try {
        $featuredDateBadge = strtoupper((new DateTimeImmutable($stencilDay['iso_date']))->format('M j, Y'));
    } catch (Throwable $e) {
        // Fallback display date
    }
}
?>
<style>
/* App Landing Styles */
.bt-landing-hero {
  position: relative;
  padding: 56px 0 36px;
  background: radial-gradient(circle at 50% 0%, rgba(122, 63, 242, 0.22), transparent 70%),
              radial-gradient(circle at 80% 30%, rgba(56, 217, 150, 0.12), transparent 50%),
              #0f0c14;
  border-bottom: 1px solid rgba(255, 255, 255, 0.08);
  overflow: hidden;
}
.bt-landing-hero-inner {
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  max-width: 960px;
  margin: 0 auto;
}
.bt-badge-pill {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 6px 16px;
  border-radius: 999px;
  background: rgba(162, 117, 255, 0.16);
  border: 1px solid rgba(162, 117, 255, 0.38);
  color: #d8c3ff;
  font-size: 0.8rem;
  font-weight: 800;
  letter-spacing: .08em;
  text-transform: uppercase;
  margin-bottom: 20px;
  backdrop-filter: blur(8px);
}
.bt-landing-hero h1 {
  font-size: clamp(2.4rem, 5.5vw, 4.2rem);
  font-weight: 900;
  line-height: 1.08;
  color: #fff;
  letter-spacing: -0.03em;
  margin: 0 0 18px;
}
.bt-landing-hero h1 strong {
  background: linear-gradient(135deg, #fff 30%, #caa4ff 70%, #68e8b2 100%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
}
.bt-landing-hero-desc {
  font-size: clamp(1.05rem, 2vw, 1.25rem);
  color: #c5bcd2;
  line-height: 1.6;
  max-width: 720px;
  margin: 0 auto 28px;
}
.bt-hero-cta-group {
  display: flex;
  gap: 14px;
  justify-content: center;
  flex-wrap: wrap;
  margin-bottom: 36px;
}
.bt-hero-stats {
  display: flex;
  gap: 28px;
  justify-content: center;
  flex-wrap: wrap;
  padding-top: 22px;
  border-top: 1px solid rgba(255, 255, 255, 0.08);
  width: 100%;
}
.bt-hero-stat-item {
  display: flex;
  flex-direction: column;
  gap: 2px;
  text-align: center;
}
.bt-hero-stat-item b {
  font-size: 1.35rem;
  font-weight: 900;
  color: #fff;
}
.bt-hero-stat-item span {
  font-size: 0.76rem;
  text-transform: uppercase;
  letter-spacing: .06em;
  color: #9d8fb2;
  font-weight: 700;
}

/* App Core Modules Grid */
.bt-app-modules {
  padding: 40px 0 20px;
}
.bt-app-modules-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(310px, 1fr));
  gap: 20px;
}
.bt-app-card {
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  padding: 28px;
  border-radius: 24px;
  background: rgba(23, 18, 31, 0.88);
  border: 1px solid rgba(255, 255, 255, 0.1);
  box-shadow: 0 18px 45px rgba(0, 0, 0, 0.4);
  transition: transform .2s ease, border-color .2s ease;
}
.bt-app-card:hover {
  transform: translateY(-3px);
  border-color: rgba(162, 117, 255, 0.4);
}
.bt-app-card-tag {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 4px 12px;
  border-radius: 999px;
  font-size: 0.72rem;
  font-weight: 900;
  letter-spacing: .07em;
  text-transform: uppercase;
  width: fit-content;
  margin-bottom: 14px;
}
.bt-tag-violet {
  background: rgba(162, 117, 255, 0.18);
  border: 1px solid rgba(162, 117, 255, 0.4);
  color: #dac7ff;
}
.bt-tag-emerald {
  background: rgba(56, 217, 150, 0.16);
  border: 1px solid rgba(56, 217, 150, 0.4);
  color: #7ef5c2;
}
.bt-tag-gold {
  background: rgba(222, 182, 92, 0.16);
  border: 1px solid rgba(222, 182, 92, 0.4);
  color: #f7dda6;
}
.bt-app-card h3 {
  font-size: 1.45rem;
  font-weight: 900;
  color: #fff;
  margin: 0 0 10px;
  line-height: 1.25;
}
.bt-app-card p {
  font-size: 0.92rem;
  color: #c7bcd5;
  line-height: 1.55;
  margin: 0 0 22px;
}
.bt-app-card-actions {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}

/* Compact Needle Bot Assistant Widget */
.bt-needle-compact-section {
  padding: 24px 0 40px;
}
.bt-needle-compact-box {
  max-width: 860px;
  margin: 0 auto;
  border-radius: 20px;
  background: linear-gradient(135deg, rgba(29, 21, 41, 0.94), rgba(18, 14, 25, 0.98));
  border: 1px solid rgba(162, 117, 255, 0.32);
  box-shadow: 0 20px 50px rgba(0, 0, 0, 0.5);
  padding: 24px;
}
.bt-needle-compact-header {
  display: flex;
  align-items: center;
  gap: 16px;
  padding-bottom: 16px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.08);
  margin-bottom: 16px;
}
.bt-needle-avatar-compact {
  width: 52px;
  height: 52px;
  border-radius: 50%;
  object-fit: cover;
  border: 2px solid #a275ff;
  box-shadow: 0 0 16px rgba(162, 117, 255, 0.45);
  flex-shrink: 0;
}
.bt-needle-compact-info {
  display: flex;
  flex-direction: column;
  gap: 2px;
  flex: 1;
  min-width: 0;
}
.bt-needle-compact-info-row {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
}
.bt-needle-compact-info h2 {
  font-size: 1.15rem;
  font-weight: 900;
  color: #fff;
  margin: 0;
}
.bt-needle-online-pill {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 2px 8px;
  border-radius: 999px;
  background: rgba(56, 217, 150, 0.16);
  border: 1px solid rgba(56, 217, 150, 0.4);
  color: #7ff0c0;
  font-size: 0.68rem;
  font-weight: 800;
  letter-spacing: .06em;
  text-transform: uppercase;
}
.bt-needle-online-pill::before {
  content: '';
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: #38d996;
  box-shadow: 0 0 8px #38d996;
}
.bt-needle-compact-info p {
  font-size: 0.85rem;
  color: #beb3ce;
  margin: 0;
}
.bt-needle-compact-suggestions {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
  margin-bottom: 14px;
}
.bt-compact-suggest-btn {
  background: rgba(255, 255, 255, 0.05);
  border: 1px solid rgba(255, 255, 255, 0.12);
  color: #d5c8e8;
  padding: 6px 12px;
  border-radius: 8px;
  font-size: 0.78rem;
  font-weight: 700;
  cursor: pointer;
  transition: all .15s ease;
}
.bt-compact-suggest-btn:hover {
  background: rgba(162, 117, 255, 0.22);
  border-color: rgba(162, 117, 255, 0.45);
  color: #fff;
}
.bt-needle-compact-feed {
  display: flex;
  flex-direction: column;
  gap: 12px;
  max-height: 220px;
  overflow-y: auto;
  margin-bottom: 14px;
  padding-right: 4px;
}
.bt-needle-compact-feed:empty {
  display: none;
}
.bt-needle-compact-feed .message {
  display: flex;
  gap: 10px;
  align-items: flex-start;
}
.bt-needle-compact-feed .message.user {
  flex-direction: row-reverse;
}
.bt-needle-compact-feed .avatar {
  width: 28px;
  height: 28px;
  border-radius: 50%;
  background: #2d2438;
  color: #fff;
  display: grid;
  place-items: center;
  font-size: 0.65rem;
  font-weight: 900;
  flex-shrink: 0;
}
.bt-needle-compact-feed .avatar img {
  width: 100%;
  height: 100%;
  border-radius: 50%;
  object-fit: cover;
}
.bt-needle-compact-feed .bubble {
  padding: 10px 14px;
  border-radius: 14px;
  font-size: 0.88rem;
  line-height: 1.5;
  max-width: 82%;
  word-break: break-word;
}
.bt-needle-compact-feed .message.user .bubble {
  background: #6a44c7;
  color: #fff;
  border-bottom-right-radius: 4px;
}
.bt-needle-compact-feed .message.assistant .bubble {
  background: rgba(255, 255, 255, 0.08);
  color: #ede6f5;
  border-bottom-left-radius: 4px;
}
.bt-needle-compact-composer {
  display: flex;
  align-items: center;
  gap: 8px;
  background: rgba(13, 10, 18, 0.8);
  border: 1px solid rgba(255, 255, 255, 0.16);
  border-radius: 14px;
  padding: 5px 6px 5px 14px;
}
.bt-needle-compact-composer:focus-within {
  border-color: #a275ff;
  box-shadow: 0 0 0 2px rgba(162, 117, 255, 0.28);
}
.bt-needle-compact-composer textarea {
  flex: 1;
  background: transparent;
  border: none;
  outline: none;
  color: #fff;
  font: inherit;
  font-size: 0.92rem;
  resize: none;
  padding: 6px 0;
  max-height: 120px;
}
.bt-needle-compact-send {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  background: #a275ff;
  color: #fff;
  border: none;
  font-size: 1.15rem;
  display: grid;
  place-items: center;
  cursor: pointer;
  transition: opacity .15s ease, background .15s ease;
  flex-shrink: 0;
}
.bt-needle-compact-send:hover:not(:disabled) {
  background: #b48eff;
}
.bt-needle-compact-send:disabled {
  opacity: .4;
  cursor: default;
}
.bt-needle-compact-footnote {
  display: block;
  margin-top: 8px;
  font-size: 0.72rem;
  color: #8c809e;
  text-align: center;
}

/* Sign In Header Button */
.bt-sign-in-btn {
  background: #190f2b !important;
  border: 1.5px solid #7c3aed !important;
  color: #ffffff !important;
  font-weight: 800 !important;
  padding: 0 18px !important;
  min-height: 40px !important;
  display: inline-flex !important;
  align-items: center !important;
  border-radius: 999px !important;
  text-decoration: none !important;
  box-shadow: 0 4px 12px rgba(25, 15, 43, 0.2) !important;
  transition: all .2s ease !important;
}
.bt-sign-in-btn:hover {
  background: #7c3aed !important;
  border-color: #a78bfa !important;
  color: #ffffff !important;
  box-shadow: 0 0 18px rgba(124, 58, 237, 0.6) !important;
}
</style>

<main class="bt-storefront" id="top">
  <div class="bt-announcement" aria-label="Store highlights">
    <div class="bt-wrap bt-announcement-inner">
      <span>📷 Snapchat-style AR Tattoo Camera</span>
      <span>🩺 30-Day Healing Companion</span>
      <span>✦ Studio-ready stencil library</span>
      <span>Autumn Ink · Oct 1</span>
      <span>Season 2 · 56–100</span>
    </div>
  </div>

  <header class="bt-site-header">
    <div class="bt-wrap bt-site-header-inner">
      <a class="bt-brand" href="#top" aria-label="Beyond Tattoo home">
        <span class="bt-brand-mark" aria-hidden="true">
          <svg viewBox="0 0 64 64" role="img"><ellipse cx="32" cy="32" rx="25" ry="10"/><ellipse cx="32" cy="32" rx="25" ry="10" transform="rotate(60 32 32)"/><ellipse cx="32" cy="32" rx="25" ry="10" transform="rotate(120 32 32)"/><circle cx="32" cy="32" r="4"/></svg>
        </span>
        <span><strong>BEYOND</strong><b>TATTOO</b></span>
      </a>

      <nav class="bt-desktop-nav" aria-label="Beyond Tattoo navigation">
        <a class="is-active" href="#top">Home</a>
        <a href="ar-preview.php">AR Camera</a>
        <a href="healing.php">Healing Companion</a>
        <a href="tattoo-generator.php">Idea generator</a>
        <a href="stencils.php">Stencils</a>
        <a href="https://design.beyondimagination.co.technology/">Design Portfolio</a>
        <a href="stylesheets.php">Stylesheets</a>
        <a href="collections.php">Collections</a>
        <a href="tools.php">Tools</a>
        <a href="studios.php">Studios</a>
      </nav>

      <div class="bt-header-actions">
        <a class="bt-header-download" href="ar-preview.php">Open AR Camera</a>
        <a class="bt-sign-in-btn" href="login.php">Sign in</a>
        <details class="bt-mobile-menu">
          <summary aria-label="Open menu">☰</summary>
          <div>
            <a href="login.php" style="font-weight:900;color:#c39bfb;">Sign in</a>
            <a href="ar-preview.php">AR Tattoo Camera</a>
            <a href="healing.php">Healing Companion</a>
            <a href="stencils.php">Stencils</a>
            <a href="tattoo-generator.php">Idea generator</a>
            <a href="stylesheets.php">Stylesheets</a>
            <a href="collections.php">Collections</a>
            <a href="tools.php">Tools</a>
            <a href="studios.php">Studios</a>
            <a href="about.php">About</a>
          </div>
        </details>
      </div>
    </div>
  </header>

  <!-- Modern App Landing Hero Section -->
  <section class="bt-landing-hero">
    <div class="bt-wrap bt-landing-hero-inner">
      <div class="bt-badge-pill">✦ The All-In-One Tattoo Studio App</div>
      <h1>From Imagination<br><strong>Straight to Skin.</strong></h1>
      <p class="bt-landing-hero-desc">
        Explore 125+ pure black vector stencils, preview designs on your body in real time with the Snapchat-style AR Camera, shape ideas with Needle Bot AI, and manage your 30-day dermal recovery.
      </p>

      <div class="bt-hero-cta-group">
        <a class="bt-glow-button" href="stencils.php" style="padding:14px 28px;font-size:1rem;">Explore 125+ Stencils →</a>
        <a class="bt-outline-button" href="ar-preview.php" style="padding:14px 24px;font-size:1rem;">📷 Launch AR Camera</a>
        <a class="bt-outline-button" href="healing.php" style="padding:14px 24px;font-size:1rem;">🩺 Healing Companion</a>
      </div>

      <div class="bt-hero-stats">
        <div class="bt-hero-stat-item"><b>125+</b><span>Verified Stencils</span></div>
        <div class="bt-hero-stat-item"><b>31</b><span>Flash Stylesheets</span></div>
        <div class="bt-hero-stat-item"><b>Live AR</b><span>Pose Tracking</span></div>
        <div class="bt-hero-stat-item"><b>30-Day</b><span>Clinical Healing</span></div>
      </div>
    </div>
  </section>

  <!-- App Core Modules Grid -->
  <section class="bt-app-modules">
    <div class="bt-wrap bt-app-modules-grid">
      <!-- Module 1: AR Camera -->
      <article class="bt-app-card">
        <div>
          <span class="bt-app-card-tag bt-tag-violet">📷 Real-Time Augmented Reality</span>
          <h3>Snapchat-Style AR Tattoo Placement</h3>
          <p>
            Swipe through the circular stencil lens carousel, switch instantly between Violet Stencil, Fresh Red Ink, and Healed Ink blend modes, and anchor directly to your body with ML pose tracking.
          </p>
        </div>
        <div class="bt-app-card-actions">
          <a class="bt-glow-button" href="ar-preview.php">Launch AR Camera →</a>
          <a class="bt-outline-button" href="stencil-camera.php">Violet Trace Maker</a>
        </div>
      </article>

      <!-- Module 2: 30-Day Healing -->
      <article class="bt-app-card">
        <div>
          <span class="bt-app-card-tag bt-tag-emerald">🩺 Medical-Grade Aftercare</span>
          <h3>30-Day Dermal Recovery Companion</h3>
          <p>
            Track your 5-phase healing from Day 0 Plasma Shield through Silver Skin. Complete daily care routines for Bits, run the "Is My Tattoo Normal?" health check, and log private evolution photos.
          </p>
        </div>
        <div class="bt-app-card-actions">
          <a class="bt-glow-button" href="healing.php">Open Healing Companion →</a>
          <a class="bt-outline-button" href="my-tattoos.php">My Tracked Tattoos</a>
        </div>
      </article>

      <!-- Module 3: Stencil & Flash Library -->
      <article class="bt-app-card">
        <div>
          <span class="bt-app-card-tag bt-tag-gold">⚡ Production Master Files</span>
          <h3>Pure Black Vector Stencils &amp; Flash</h3>
          <p>
            Every stencil is isolated on pure white (#FFFFFF) with zero gray wash, paired with a high-contrast Violet Trace transfer file, 1:1 scale print-ready PDF, and full placement mockups.
          </p>
        </div>
        <div class="bt-app-card-actions">
          <a class="bt-glow-button" href="stencils.php">Browse Stencils →</a>
          <a class="bt-outline-button" href="stylesheets.php">Autumn Ink Flash</a>
        </div>
      </article>
    </div>
  </section>

  <!-- Compact Needle Bot Studio Assistant Widget -->
  <section class="bt-needle-compact-section" id="needle-bot">
    <div class="bt-wrap">
      <div class="bt-needle-compact-box">
        <div class="bt-needle-compact-header">
          <img class="bt-needle-avatar-compact" src="<?= e(bt_app_url('assets/img/needle-bot-v2.png')) ?>" alt="Needle Bot">
          <div class="bt-needle-compact-info">
            <div class="bt-needle-compact-info-row">
              <h2>Needle Bot AI</h2>
              <span class="bt-needle-online-pill">Studio Assistant</span>
            </div>
            <p>Tattoo concept development, stencil line advice, and studio guidance.</p>
          </div>
        </div>

        <div class="bt-needle-compact-suggestions" id="suggestions">
          <button type="button" class="bt-compact-suggest-btn bt-suggestion-btn">Help me plan a tattoo concept</button>
          <button type="button" class="bt-compact-suggest-btn bt-suggestion-btn">How can I get cleaner lines from my image?</button>
          <button type="button" class="bt-compact-suggest-btn bt-suggestion-btn">Generate a 6-piece tattoo direction</button>
          <button type="button" class="bt-compact-suggest-btn bt-suggestion-btn">Create an Autumn Ink flash concept</button>
        </div>

        <div class="bt-needle-compact-feed" id="messages" aria-live="polite"></div>

        <div id="error" style="color:#ff8585;font-size:0.8rem;margin-bottom:8px;" role="status"></div>

        <form class="bt-needle-compact-composer" id="form">
          <textarea id="prompt" rows="1" maxlength="8000" placeholder="Ask Needle Bot anything about tattoo concepts, stencils, or aftercare…" aria-label="Message Needle Bot" required></textarea>
          <button class="bt-needle-compact-send" id="send" aria-label="Send message">↑</button>
        </form>
        <small class="bt-needle-compact-footnote">Local on-device session. Chat responses are generated in real time.</small>
      </div>
    </div>
  </section>

  <!-- Stencil of the Day Spotlight -->
  <section class="bt-daily-section" id="stencils">
    <div class="bt-wrap bt-daily-card">
      <div class="bt-daily-art">
        <img src="<?= e($stencilDay['preview_url']) ?>?v=<?= e((string)($stencilDay['updated_at'] ?: '1')) ?>" alt="<?= e($stencilDay['title']) ?> stencil preview">
        <span class="bt-stencil-day-orb">Stencil<br>of the<br>day</span>
        <span class="bt-image-date"><?= e($featuredDateBadge) ?></span>
      </div>
      <div class="bt-daily-copy">
        <p class="bt-purple-kicker">Stencil of the day</p>
        <h2><?= e($stencilDay['title']) ?></h2>
        <p class="bt-collection-tag"><?= e($stencilDay['collection']) ?></p>
        <div class="bt-daily-features">
          <span>◇ <?= e($stencilDay['description']) ?></span>
          <span>✦ Easy-transfer clean lines</span>
          <span>▣ Verified print-ready master</span>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
          <a class="bt-glow-button" href="ar-preview.php?stencil=<?= rawurlencode($stencilDay['preview_url']) ?>&amp;title=<?= rawurlencode($stencilDay['title']) ?>">Try in AR Camera</a>
          <a class="bt-outline-button" href="stencils.php">Open stencil details</a>
        </div>
        <small>Approved studio asset · Release details and formats</small>
      </div>
    </div>
  </section>

  <!-- Stylesheet of the Day Spotlight -->
  <section class="bt-daily-section" id="stylesheet-of-day" style="padding-top:0">
    <div class="bt-wrap bt-daily-card">
      <div class="bt-daily-art" style="background:#faf8f5">
        <img src="<?= e($dailyStylesheet['asset_url'] ?? bt_app_url('assets/stylesheets/autumn-ink-01-pumpkin-harvest.png')) ?>?v=3.0.5" alt="Today’s Autumn Ink Stylesheet: <?= e($dailyStylesheet['title'] ?? 'Pumpkin Harvest') ?>" style="object-fit:contain;background:#faf8f5">
        <span class="bt-stencil-day-orb">Stylesheet<br>of the<br>day</span>
        <span class="bt-image-date">OCTOBER 1 · AUTUMN INK</span>
      </div>
      <div class="bt-daily-copy">
        <p class="bt-purple-kicker">Today’s Autumn Ink Stylesheet</p>
        <h2><?= e($dailyStylesheet['title'] ?? 'Pumpkin Harvest') ?></h2>
        <p class="bt-collection-tag">12-Piece Coordinated Flash Sheet</p>
        <div class="bt-daily-features">
          <span>✦ 12 original autumn harvest &amp; Halloween motifs</span>
          <span>◇ Sticker-sheet separation for clean tattoo transfer</span>
          <span>▣ High-resolution 1200×1600 master flash sheet</span>
        </div>
        <a class="bt-glow-button bt-full-button" href="stylesheets.php#stylesheet-01">Open 12-piece stylesheet &amp; download</a>
        <small>Approved Autumn Ink daily flash sheet · Print-ready asset</small>
      </div>
    </div>
  </section>

  <!-- Explore Collections Section -->
  <section class="bt-collections-section" id="collections">
    <div class="bt-wrap bt-section-frame">
      <div class="bt-section-heading-row">
        <h2>Explore collections</h2>
        <a href="stencils.php">View all →</a>
      </div>
      <div class="bt-collection-grid-new">
        <?php foreach ($homeCollectionSlugs as $slug): $collection = $libraryCatalog[$slug]; $actualCount = $libraryCounts[$slug] ?? 0; ?>
          <a class="bt-collection-tile" href="<?= $actualCount > 0 ? 'collections.php#' : 'stencils.php#' ?><?= e($slug) ?>" aria-label="Explore the <?= e($collection['name']) ?> collection">
            <img src="<?= e($libraryPreviews[$slug] ?? $collection['image']) ?>" alt="<?= e($collection['name']) ?> collection artwork">
            <span class="bt-collection-date"><?= $slug === 'divine-realism' ? 'Season 1 · ' : '' ?><?= e($collection['dates']) ?></span>
            <div><h3><?= e($collection['name']) ?></h3><p><?= $actualCount > 0 ? e((string)$actualCount) . ' verified ' . ($actualCount === 1 ? 'asset' : 'assets') : e((string)$collection['count']) . ' scheduled designs' ?></p></div>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- Studio Platform Section -->
  <section class="bt-studio-product" aria-labelledby="studio-product-title">
    <div class="bt-wrap bt-studio-product-shell">
      <div class="bt-studio-product-copy">
        <p class="bt-gold-kicker">BEYOND TATTOO FOR STUDIOS</p>
        <h2 id="studio-product-title">Run the shop.<br><strong>Grow the roster.</strong></h2>
        <p>Beyond Tattoo gives shop owners one focused workspace for artist recruiting, studio discovery and production-ready stencil resources—all connected to an existing Beyond ID.</p>
        <div class="bt-main-actions">
          <a class="bt-glow-button" href="login.php">Sign in to Studio</a>
          <a class="bt-outline-button" href="stencils.php">Browse release calendar</a>
          <a class="bt-outline-button" href="about.php">See how it works</a>
        </div>
        <small>No separate Tattoo account required.</small>
      </div>
      <div class="bt-studio-product-grid">
        <article><span>01</span><b>Studio profile</b><p>Keep your shop identity and service area current.</p></article>
        <article><span>02</span><b>Artist recruiting</b><p>Post opportunities and build a stronger roster.</p></article>
        <article><span>03</span><b>Stencil production</b><p>Use clean, transfer-ready assets in real workflows.</p></article>
        <article><span>04</span><b>Beyond network</b><p>Help clients discover the people behind the shop.</p></article>
      </div>
    </div>
  </section>

  <!-- Core Values -->
  <section class="bt-values-section" id="about">
    <div class="bt-wrap bt-values-grid">
      <div><b>🎁</b><span><strong>Daily releases</strong><small>Fresh public stencil drops</small></span></div>
      <div><b>◇</b><span><strong>Premium quality</strong><small>Professional high-detail files</small></span></div>
      <div><b>✍</b><span><strong>For studios</strong><small>Built for real shop workflows</small></span></div>
      <div><b>◎</b><span><strong>Community driven</strong><small>Part of the Beyond ecosystem</small></span></div>
    </div>
  </section>

  <footer class="bt-store-footer">
    <div class="bt-wrap bt-store-footer-grid">
      <div class="bt-footer-brand">
        <span class="bt-brand-mark" aria-hidden="true">
          <svg viewBox="0 0 64 64"><ellipse cx="32" cy="32" rx="25" ry="10"/><ellipse cx="32" cy="32" rx="25" ry="10" transform="rotate(60 32 32)"/><ellipse cx="32" cy="32" rx="25" ry="10" transform="rotate(120 32 32)"/><circle cx="32" cy="32" r="4"/></svg>
        </span>
        <div><strong>Beyond Tattoo</strong><small>Beyond imagination. Beyond limits.</small></div>
      </div>
      <div class="bt-footer-links">
        <a href="https://beyondimagination.co.technology/">Beyond OS</a>
        <a href="ar-preview.php">AR Tattoo Camera</a>
        <a href="healing.php">Healing Companion</a>
        <a href="stencils.php">Browse release calendar</a>
        <a href="login.php">Sign in</a>
        <a href="https://beyondimagination.co.technology/legal/terms.php?app=Beyond%20Tattoo">Terms</a>
        <a href="https://beyondimagination.co.technology/legal/privacy.php?app=Beyond%20Tattoo">Privacy</a>
      </div>
    </div>
  </footer>

  <a class="bt-mobile-sticky-download" href="ar-preview.php">Open AR Tattoo Camera</a>
</main>

<script>
'use strict';
const csrf = <?= json_encode($csrf) ?>;
const messagesEl = document.getElementById('messages');
const form = document.getElementById('form');
const input = document.getElementById('prompt');
const send = document.getElementById('send');
const errorEl = document.getElementById('error');
let history = [];
let proof = null;
let language = 'en';

function add(role, text) {
  const row = document.createElement('div');
  row.className = 'message ' + role;
  const avatar = document.createElement('div');
  avatar.className = 'avatar';
  if (role === 'assistant') {
    const portrait = document.createElement('img');
    portrait.src = <?= json_encode(bt_app_url('assets/img/needle-bot-v2.png')) ?>;
    portrait.alt = '';
    avatar.append(portrait);
  } else {
    avatar.textContent = 'You';
  }
  const bubble = document.createElement('div');
  bubble.className = 'bubble';
  bubble.textContent = text;
  row.append(avatar, bubble);
  messagesEl.append(row);
  messagesEl.scrollTop = messagesEl.scrollHeight;
  return bubble;
}

async function challenge() {
  const res = await fetch('api/needle-bot-challenge.php', { cache: 'no-store', credentials: 'same-origin' });
  const data = await res.json();
  if (!res.ok || !data.challenge) throw Error(data.error || 'Security check unavailable.');
  for (let i = 0; i < 3000000; i++) {
    if (String(i).length > 12) break;
    if (new RegExp('^0{' + Math.ceil(data.difficulty / 4) + '}').test(await digest(data.challenge + ':' + i))) {
      return { challenge: data.challenge, counter: String(i) };
    }
    if (i % 400 === 0) await new Promise(resolve => setTimeout(resolve, 0));
  }
  throw Error('Security check could not finish. Try again.');
}

async function digest(value) {
  const hash = await crypto.subtle.digest('SHA-256', new TextEncoder().encode(value));
  return Array.from(new Uint8Array(hash), b => b.toString(16).padStart(2, '0')).join('');
}

if (form) {
  form.addEventListener('submit', async event => {
    event.preventDefault();
    const text = input.value.trim();
    if (!text || send.disabled) return;
    input.value = '';
    errorEl.textContent = '';
    add('user', text);
    history.push({ role: 'user', content: text });
    send.disabled = true;
    const thinking = add('assistant', 'Needle Bot is thinking…');
    try {
      proof = <?= !empty($_SESSION['user_id']) ? 'null' : 'await challenge()' ?>;
      const response = await fetch('api/needle-bot-chat.php', {
        method: 'POST',
        credentials: 'same-origin',
        cache: 'no-store',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
        body: JSON.stringify({ language, messages: history, proof })
      });
      const data = await response.json();
      if (!response.ok) throw Error(data.error || 'Needle Bot is unavailable.');
      thinking.textContent = data.message;
      history.push({ role: 'assistant', content: data.message });
    } catch (err) {
      thinking.textContent = '';
      thinking.closest('.message')?.remove();
      history.pop();
      errorEl.textContent = err instanceof Error ? err.message : 'Needle Bot could not reply.';
      input.value = text;
    } finally {
      proof = null;
      send.disabled = false;
      input.focus();
    }
  });

  document.querySelectorAll('.bt-suggestion-btn').forEach(button => {
    button.addEventListener('click', () => {
      input.value = button.textContent;
      input.focus();
    });
  });
}
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
