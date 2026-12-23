<?php
declare(strict_types=1);
$layoutFile = dirname(__DIR__, 3) . '/lib/core/includes/app-layout.php';
if (!is_file($layoutFile)) $layoutFile = dirname(__DIR__) . '/includes/app-layout.php';
if (is_file($layoutFile)) require_once $layoutFile;
$wallet = beyond_nav_bootstrap('Beyond Apps');
?>
<!doctype html>
<html lang="en" data-default-theme="light">
<head>
  <script>document.documentElement.dataset.theme='light';</script>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
  <meta name="theme-color" content="#f4f6fc">
  <title>Beyond Apps | Beyond OS</title>
  <meta name="description" content="Discover, explore, and launch every app in the Beyond ecosystem. Useful apps for wellness, learning, finance, creative tools, and games across Web, Desktop, iOS, and Android.">
  <link rel="canonical" href="https://beyondimagination.co.technology/beyond-apps/">
  <link rel="manifest" href="<?=e(beyond_url('manifest.webmanifest'))?>">
  <link rel="stylesheet" href="<?=e(beyond_url('assets/css/bos-21.css'))?>">
</head>
<body class="bos-page beyond-apps-page">
<main class="bos-main app-store-main beyond-apps-main">

  <!-- Hero Header -->
  <section class="bos-hero app-store-hero beyond-apps-hero">
    <div class="beyond-hero-content">
      <span class="bos-kicker beyond-hero-badge"><span class="beyond-pulse-dot"></span> Beyond Apps · Official Directory</span>
      <h1>Every possibility, connected.</h1>
      <p class="beyond-hero-sub">Explore the unified catalog of Beyond products. Daily wellness, multilingual education, digital commerce, original games, and desktop computing—seamlessly connected with your Beyond ID.</p>
      
      <div class="beyond-hero-highlights" aria-label="Ecosystem highlights">
        <span class="beyond-highlight-pill"><strong>30</strong> Apps &amp; Experiences</span>
        <span class="beyond-highlight-pill"><strong>4</strong> Platforms</span>
        <span class="beyond-highlight-pill"><strong>100%</strong> Free or Demo Ready</span>
        <span class="beyond-highlight-pill"><strong>bit$</strong> Ecosystem Rewards</span>
      </div>

      <div class="bos-actions">
        <a class="bos-btn" href="#catalog-tools">Browse All Apps ↓</a>
        <a class="bos-btn secondary" href="<?=e(beyond_url('beyond-id/dashboard/wallet.php'))?>">Open Wallet</a>
        <a class="bos-btn secondary" href="<?=e(beyond_url('beyond-market/'))?>">Marketplace</a>
        <a class="bos-btn secondary" href="<?=e(beyond_url('os/'))?>">BIT OS</a>
      </div>
    </div>
  </section>

  <!-- Platform Selector Tiles -->
  <section class="platform-tiles" aria-label="Filter apps by platform">
    <a href="#catalog-tools" data-platform-choice="Web" class="platform-tile is-selected" aria-label="Web applications">
      <div class="platform-tile-head">
        <span class="platform-tile-icon" aria-hidden="true">🌐</span>
        <span class="platform-tile-badge">Instant</span>
      </div>
      <strong>Web Apps</strong>
      <span>Open instantly in any browser</span>
      <small class="platform-tile-count">— apps</small>
    </a>
    <a href="#catalog-tools" data-platform-choice="Desktop" class="platform-tile" aria-label="Desktop applications">
      <div class="platform-tile-head">
        <span class="platform-tile-icon" aria-hidden="true">💻</span>
        <span class="platform-tile-badge">PC & Mac</span>
      </div>
      <strong>Desktop</strong>
      <span>Windows · macOS · Linux</span>
      <small class="platform-tile-count">— apps</small>
    </a>
    <a href="#catalog-tools" data-platform-choice="Apple" class="platform-tile" aria-label="Apple iOS applications">
      <div class="platform-tile-head">
        <span class="platform-tile-icon" aria-hidden="true">🍎</span>
        <span class="platform-tile-badge">iOS & iPad</span>
      </div>
      <strong>Apple</strong>
      <span>iPhone · iPad · App Store</span>
      <small class="platform-tile-count">— apps</small>
    </a>
    <a href="#catalog-tools" data-platform-choice="Google" class="platform-tile" aria-label="Android applications">
      <div class="platform-tile-head">
        <span class="platform-tile-icon" aria-hidden="true">🤖</span>
        <span class="platform-tile-badge">Android</span>
      </div>
      <strong>Google</strong>
      <span>Android · Play Store · APK</span>
      <small class="platform-tile-count">— apps</small>
    </a>
  </section>

  <!-- Spotlight Carousel / Showcase -->
  <section class="beyond-spotlight" aria-label="Spotlight applications">
    <div class="beyond-spotlight-heading">
      <span class="bos-kicker">Flagship Releases</span>
      <h2>Featured Spotlight</h2>
    </div>
    <div class="beyond-spotlight-grid">
      <article class="spotlight-card spotlight-browser">
        <div class="spotlight-visual">
          <img src="<?=e(beyond_url('assets/icons/app-store/beyond-browser.svg'))?>" alt="Beyond Browser logo" width="64" height="64">
        </div>
        <div class="spotlight-body">
          <span class="spotlight-tag">Desktop browser · BIT OS shell</span>
          <h3>Beyond Browser</h3>
          <p>Browse with the Beyond Imagination navigation shell, Jaguar address search, tabs, Favorites, and optional Beyond VPN.</p>
          <div class="spotlight-meta">
            <span class="spotlight-platform">Windows · macOS · Linux</span>
            <a class="spotlight-action" href="<?=e(beyond_url('beyond-browser/'))?>">Explore Browser →</a>
          </div>
        </div>
      </article>

      <article class="spotlight-card spotlight-dailybreath">
        <div class="spotlight-visual">
          <img src="<?=e(beyond_url('dailybreath/assets/icons/dailybreath-mark-v2.png'))?>" alt="DailyBreath logo" width="64" height="64">
        </div>
        <div class="spotlight-body">
          <span class="spotlight-tag">Live on iOS 2.4 · Wellness &amp; Mindfulness</span>
          <h3>DailyBreath</h3>
          <p>Now live on the Apple App Store (v2.4)! Complete multilingual Bible, Tanakh, and Quran sacred reading with Daily Breath TV, guided breathing, and private local reflections.</p>
          <div class="spotlight-meta">
            <span class="spotlight-platform">App Store · Web · Android</span>
            <a class="spotlight-action" href="<?=e(beyond_url('dailybreath/'))?>">Open DailyBreath →</a>
          </div>
        </div>
      </article>

      <article class="spotlight-card spotlight-phone">
        <div class="spotlight-visual">
          <img src="<?=e(beyond_url('assets/icons/app-store/beyond-phone.png'))?>" alt="Beyond Phone logo" width="64" height="64">
        </div>
        <div class="spotlight-body">
          <span class="spotlight-tag">Calls · Messages · Mobile data</span>
          <h3>Beyond Phone</h3>
          <p>Call, text, manage your number, and explore eSIM data plans through one connected phone workspace.</p>
          <div class="spotlight-meta">
            <span class="spotlight-platform">Web · Mobile</span>
            <a class="spotlight-action" href="<?=e(beyond_url('beyond-phone/'))?>">Open Beyond Phone →</a>
          </div>
        </div>
      </article>
    </div>
  </section>

  <!-- Category Jump Navigation -->
  <nav class="store-jump" aria-label="Browse app collections">
    <a href="#featured"><span>01</span>Live & Health</a>
    <a href="#learn"><span>02</span>Learn & Academies</a>
    <a href="#earn"><span>03</span>Earn & Commerce</a>
    <a href="#games"><span>04</span>Games & Arcades</a>
    <a href="#explore"><span>05</span>Explore & Media</a>
  </nav>

  <!-- Search & Filter Toolbar -->
  <section class="catalog-tools" id="catalog-tools" aria-label="Search and filter Beyond apps">
    <div class="catalog-search-wrap">
      <label class="catalog-search" for="appSearch">
        <span class="search-label-text">Search directory</span>
        <div class="search-input-box">
          <svg class="search-icon" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
          <input id="appSearch" type="search" placeholder="Search by app name, description, topic or keyword…" autocomplete="off" spellcheck="false">
          <button id="clearSearch" type="button" class="search-clear-btn" aria-label="Clear search" title="Clear">✕</button>
        </div>
      </label>
    </div>

    <div class="catalog-filters-wrap">
      <div class="catalog-filters" role="group" aria-label="Filter by platform">
        <button type="button" class="catalog-filter active" data-filter="all">All platforms</button>
        <button type="button" class="catalog-filter" data-filter="Web">Web</button>
        <button type="button" class="catalog-filter" data-filter="Desktop">Desktop</button>
        <button type="button" class="catalog-filter" data-filter="Apple">Apple</button>
        <button type="button" class="catalog-filter" data-filter="Google">Google</button>
      </div>
    </div>
    
    <div class="catalog-status-bar">
      <p class="catalog-result" id="catalogResult" aria-live="polite">Showing all 30 products</p>
      <button id="resetFilters" type="button" class="reset-filter-btn" style="display:none">Reset filters</button>
    </div>
  </section>

  <!-- Empty Search Results State -->
  <div id="noResults" class="catalog-empty-state" style="display:none" role="status">
    <span class="empty-icon">🔍</span>
    <h3>No matching apps found</h3>
    <p>Try searching for a different keyword or switch to another platform filter.</p>
    <button type="button" class="bos-btn secondary" id="clearAllFilters">Clear all filters</button>
  </div>

  <!-- Collection 1: Live & Daily Life -->
  <section class="bos-section" id="featured">
    <div class="bos-section-head">
      <span class="bos-kicker">01 · Live</span>
      <h2>Health, Wellness & Daily Life</h2>
      <p>Daily guidance, sacred reflection, culinary inspiration, and creative self-expression.</p>
    </div>
    <div class="bos-grid">
      <?=bos_app_card('DailyBreath','Bible, Torah, and Quran daily readings with complete local libraries, recovery, breathing, and private reflection.','dailybreath/','DB','Open web app','dailybreath/assets/icons/dailybreath-mark-v2.png')?>
      <?=bos_app_card('Beyond Kitchen','Discover a fresh daily recipe, search ingredients, adjust servings, and save favourites across web, iOS, and Android.','beyond-kitchen/','BK','Open app','beyond-kitchen/assets/kitchen-mark.svg')?>
      <?=bos_app_card('Beyond Health','Health tools for mindful vitals, body tracking, wellness routines and everyday personal care.','beyond-health/','BH','Open app','assets/icons/app-store/beyond-health.jpg')?>
      <?=bos_app_card('Beyond Tattoo','AI-assisted tattoo ideas, studio stencils, healing milestones and curated artist flash archives.','beyond-tattoo/','BT','Open app','assets/icons/app-store/beyond-tattoo.jpg')?>
      <?=bos_app_card('Baby Names','Explore thousands of baby names, origins, historical meanings, and smart couple matching.','beyond-baby-names/','BN','Open app','assets/icons/app-store/baby-names.jpg')?>
    </div>
  </section>

  <!-- Collection 2: Learn & Discovery -->
  <section class="bos-section" id="learn">
    <div class="bos-section-head">
      <span class="bos-kicker">02 · Learn</span>
      <h2>Education, Languages & Discovery</h2>
      <p>Interactive language lessons, mathematics academies, world civilizations, space exploration, and software engineering.</p>
    </div>
    <div class="bos-grid">
      <?=bos_app_card('French Academy','Daily lessons, four-language prerecorded audio, smart dictionary, and practice labs.','beyond-french/academy.php','BF','Open Academy','assets/icons/app-store/beyond-french.jpg')?>
      <?=bos_app_card('Math Academy','5 modules · 10 lessons each · interactive problem solving and step-by-step challenges.','beyond-math/academy.php','BM','Open Academy','beyond-math/assets/img/beyond-math-logo.webp')?>
      <?=bos_app_card('History Academy','50 narrated world-history lessons, 3D artifact labs, primary source analysis, and exams.','beyond-ancient/academy.php','BA','Open Academy','assets/icons/app-store/beyond-ancient.jpg')?>
      <?=bos_app_card('Space Academy','Astronomy lessons, 3D Solar System exploration, space missions, and celestial charts.','beyond-space/academy.php','BS','Open Academy','assets/icons/app-store/beyond-space.jpg')?>
      <?=bos_app_card('Coding Academy','Web, iOS, Android, SVG, game development and full-stack software pathways.','coding-school/','</>','Open Academy','@glyph')?>
    </div>
  </section>

  <!-- Collection 3: Earn & Commerce -->
  <section class="bos-section" id="earn">
    <div class="bos-section-head">
      <span class="bos-kicker">03 · Earn</span>
      <h2>Wallet &amp; Commerce</h2>
      <p>Manage ecosystem bit$, shop creator goods, and run your storefront.</p>
    </div>
    <div class="bos-grid">
      <?=bos_app_card('Beyond Wallet','Spend bit$, review ledger activity, monitor crypto addresses, and manage your Beyond finances.','beyond-id/dashboard/wallet.php','BW','Open Wallet','assets/icons/app-store/beyond-wallet.png')?>
      <?=bos_app_card('Beyond Marketplace','Discover, buy, and collect original creator assets, digital goods, and merchandise with bit$.','beyond-market/','MP','Open Market','assets/icons/app-store/beyond-marketplace.png')?>
      <?=bos_app_card('Beyond Sell','Creator merchant storefronts, product listings, bit$ checkouts, and customer orders.','beyond-sell/','$$$','Seller Tools','assets/icons/app-store/beyond-marketplace.png')?>
    </div>
  </section>

  <!-- Collection 4: Beyond Games -->
  <section class="bos-section" id="games">
    <div class="bos-section-head">
      <span class="bos-kicker">04 · Games</span>
      <h2>Original Instant-Play Games</h2>
      <p>Original Beyond games built for mobile, desktop, and web with unified profiles, achievements, and fair bit$ rewards.</p>
    </div>
    <div class="bos-grid">
      <?=bos_app_card('Beyond Games Hub','Explore the complete publisher catalogue, tournament lineups, and connected roadmap.','beyond-games/','🎮','Explore Games','@glyph')?>
      <?=bos_app_card('Bit Runner','Run through Beyond OS, recover bit$, dodge laser barriers, and defeat security viruses.','beyond-games/bit-runner.php','⚡','Play now','@glyph')?>
      <?=bos_app_card('Beyond Hoop','Fast-paced basketball arcade game with responsive shooting physics and streak combos.','beyond-games/beyond-hoop.php','🏀','Play now','@glyph')?>
      <?=bos_app_card("Zak’s Kitchen Rush",'Prepare timed Haitian and international orders, build combos, and upgrade the kitchen.','beyond-games/zaks-kitchen-rush.php','🍳','Play now','beyond-kitchen/assets/kitchen-mark.svg')?>
      <?=bos_app_card('French Quest','RPG-style language learning adventure. Battle word puzzles, earn bit$, and level up vocabulary.','beyond-games/french-quest.php','⚔️','Play now','assets/icons/app-store/beyond-french.jpg')?>
      <?=bos_app_card('Tattoo Master','A creative tattoo-studio simulator connected directly to Beyond Tattoo stencils.','beyond-games/game.php?slug=tattoo-master','✒️','View Game Plan','assets/icons/app-store/beyond-tattoo.jpg')?>
      <?=bos_locked_app_card('Beyond Skate','Tricks, custom parks, board designer, and daily community skating competitions.','🛹','@glyph')?>
      <?=bos_locked_app_card('Codebreaker Academy','Program robots with visual commands to escape procedural puzzle chambers.','🤖','@glyph')?>
      <?=bos_locked_app_card('Bit Drop','Polished physics-merging puzzle with instant daily play and bit$ milestones.','💎','@glyph')?>
    </div>
  </section>

  <!-- Collection 5: Explore & Create -->
  <section class="bos-section" id="explore">
    <div class="bos-section-head">
      <span class="bos-kicker">05 · Explore</span>
      <h2>Entertainment, Media & OS</h2>
      <p>Watch live streams, listen to audio vaults, create on-demand canvas products, and explore next-generation OS environments.</p>
    </div>
    <div class="bos-grid">
      <?=bos_app_card('Beyond TV','16 curated channels, verified streaming, on-demand video catalogue, and live broadcast schedule.','beyond-tv/','📺','Watch TV','beyond-tv/assets/img/beyond-tv-logo.webp')?>
      <?=bos_app_card('Beyond AI (Jaguar)','Jaguar AI for explaining concepts, teaching languages, and coding across the Beyond ecosystem.','ai/','🐆','Open Jaguar','ai/assets/jaguar-eye-v0.2.png')?>
      <?=bos_app_card('BIT OS','The unified Beyond operating environment for connected home, learning, creating, and organizational work.','os/','🖥️','Explore OS','os/assets/bit-os-logo-v1.png')?>
      <?=bos_app_card('Beyond Web (VPS)','High-performance VPS cloud computing sessions with BIT OS and developer tools pre-installed.','https://web.beyondimagination.co.technology/','☁️','Open VPS','@glyph')?>
      <?=bos_app_card('Beyond Music','Stream open catalogs, live lo-fi radio, and private offline audio vaults.','beyond-music/','🎵','Listen now','assets/icons/app-store/beyond-music.png')?>
      <?=bos_app_card('Beyond Media','Watch Beyond TV, preview private media, and access licensed creator downloads.','beyond-media/','🎬','Open Media','@glyph')?>
      <?=bos_app_card('Canvas Studio','Design custom apparel, mugs, posters, stickers, and physical products with in-browser tools.','beyond-market/#canvas-studio','🎨','Shop & Create','@glyph')?>
      <?=bos_app_card('Beyond Casino — Social Play','Demo bit$ games for entertainment only. No purchase necessary and no cash value.','beyond-casino/','🎲','Play Demo','@glyph')?>
    </div>
  </section>

</main>

<style>
/* Beyond Apps Premium Polish Styles */
/* The directory uses light cards in every OS edition. Keep their text and page
   surface on the same light palette while the shared shell follows the edition. */
body.bos-page.beyond-apps-page{
  --bg:#f4f6fc;
  --panel:#ffffff;
  --text:#171a26;
  --muted:#475569;
  --line:#d8dce7;
  --primary:#5968db;
  --accent:#d13a87;
  --pink:#d13a87;
  --surface-strong:#ffffff;
  --surface-deep:#eef1f7;
  --theme-glow:rgba(89,104,219,.13);
  --accent-soft:#5b50a7;
  --on-primary:#ffffff;
  background:radial-gradient(circle at 82% 0,var(--theme-glow),transparent 32rem),var(--bg);
  color:var(--text);
}
.beyond-apps-main{width:min(1360px,calc(100% - 28px));margin:auto;padding-bottom:80px}
html[data-theme] body.bos-page.beyond-apps-page .beyond-apps-hero{
  position:relative;
  isolation:isolate;
  overflow:hidden;
  padding:clamp(32px,5vw,60px);
  background:radial-gradient(circle at 88% 12%,rgba(139,92,246,.22),transparent 38%),radial-gradient(circle at 10% 90%,rgba(233,68,159,.16),transparent 32%),linear-gradient(135deg,#ffffff 0%,#f0f3ff 56%,#faeef5 100%)!important;
  border:1px solid rgba(139,92,246,.22)!important;
  border-top:1.5px solid #ffffff!important;
  border-radius:28px!important;
  box-shadow:0 24px 70px rgba(48,59,106,.1)!important;
  color:#171a26!important;
}
.beyond-hero-content{position:relative;z-index:2;max-width:880px}
html[data-theme] body.bos-page.beyond-apps-page .beyond-hero-badge{
  display:inline-flex;
  align-items:center;
  gap:8px;
  padding:6px 14px;
  border:1px solid rgba(112,103,232,.3);
  border-radius:999px;
  background:rgba(255,255,255,.9);
  backdrop-filter:blur(10px);
  color:#5b4ce0!important;
  font-size:11px;
  font-weight:900;
  letter-spacing:.08em;
  text-transform:uppercase;
  box-shadow:0 4px 12px rgba(112,103,232,.12);
}
.beyond-pulse-dot{
  width:8px;
  height:8px;
  border-radius:50%;
  background:#10b981;
  box-shadow:0 0 0 4px rgba(16,185,129,.24);
  animation:beyond-pulse 2s infinite ease-in-out;
}
@keyframes beyond-pulse{
  0%,100%{transform:scale(1);opacity:1}
  50%{transform:scale(1.25);opacity:.7}
}
html[data-theme] body.bos-page.beyond-apps-page .beyond-apps-hero h1{
  margin:16px 0 12px;
  font-size:clamp(36px,5.5vw,68px);
  font-weight:800;
  line-height:1.02;
  letter-spacing:-.045em;
  background:linear-gradient(135deg,#151828 0%,#3b2d68 60%,#7c3aed 100%);
  background-clip:text;
  -webkit-background-clip:text;
  color:transparent!important;
  -webkit-text-fill-color:transparent;
  text-shadow:none!important;
}
html[data-theme] body.bos-page.beyond-apps-page .beyond-hero-sub{
  font-size:clamp(15px,1.8vw,18px);
  line-height:1.55;
  color:#475569!important;
  margin:0 0 22px;
}
.beyond-hero-highlights{
  display:flex;
  flex-wrap:wrap;
  gap:9px;
  margin-bottom:24px;
}
html[data-theme] body.bos-page.beyond-apps-page .beyond-highlight-pill{
  display:inline-flex;
  align-items:center;
  gap:6px;
  padding:7px 13px;
  border:1px solid rgba(148,163,184,.42);
  border-radius:999px;
  background:rgba(255,255,255,.86);
  backdrop-filter:blur(8px);
  font-size:12px;
  color:#1e293b!important;
}
html[data-theme] body.bos-page.beyond-apps-page .beyond-highlight-pill strong{color:#6d28d9!important;font-weight:800}
html[data-theme] body.bos-page.beyond-apps-page .beyond-apps-hero .bos-btn:not(.secondary){
  color:#ffffff!important;
}
html[data-theme] body.bos-page.beyond-apps-page .beyond-apps-hero .bos-btn.secondary{
  background:rgba(255,255,255,.92)!important;
  color:#0f172a!important;
  border:1px solid rgba(30,40,75,.18)!important;
  border-top-color:#ffffff!important;
  box-shadow:inset 0 1.5px 1px #ffffff,inset 0 -1px 2px rgba(45,55,90,.08),0 4px 14px rgba(45,55,90,.1)!important;
  text-shadow:none!important;
}
html[data-theme] body.bos-page.beyond-apps-page .beyond-apps-hero .bos-btn.secondary:hover{
  background:#ffffff!important;
  color:#0f172a!important;
  border-color:rgba(124,58,237,.55)!important;
  box-shadow:inset 0 2px 1.5px #ffffff,0 8px 22px rgba(124,58,237,.16)!important;
}

/* Platform Tiles */
.platform-tiles{
  display:grid;
  grid-template-columns:repeat(4,minmax(0,1fr));
  gap:14px;
  margin:28px 0 22px;
}
.platform-tile{
  position:relative;
  display:flex;
  flex-direction:column;
  min-height:116px;
  padding:20px;
  border:1px solid #d8ddea;
  border-radius:22px;
  background:rgba(255,255,255,.82);
  color:#1e2438;
  text-decoration:none;
  box-shadow:0 8px 24px rgba(48,59,106,.05);
  transition:transform .2s ease,border-color .2s ease,box-shadow .2s ease,background .2s ease;
  overflow:hidden;
}
.platform-tile:hover,.platform-tile:focus-visible{
  transform:translateY(-3px);
  border-color:#7c3aed;
  box-shadow:0 14px 32px rgba(124,58,237,.14);
}
.platform-tile.is-selected{
  border-color:#7c3aed;
  background:linear-gradient(155deg,#ffffff 0%,#f5f3ff 100%);
  box-shadow:0 12px 28px rgba(124,58,237,.18),inset 0 0 0 1px #7c3aed;
}
.platform-tile-head{
  display:flex;
  align-items:center;
  justify-content:space-between;
  margin-bottom:10px;
}
.platform-tile-icon{font-size:26px;line-height:1}
.platform-tile-badge{
  display:inline-flex;
  align-items:center;
  padding:3px 8px;
  border-radius:999px;
  font-size:10px;
  font-weight:800;
  letter-spacing:.04em;
  background:#eef2ff;
  color:#4f46e5;
  text-transform:uppercase;
}
.platform-tile strong{font-size:18px;font-weight:800;letter-spacing:-.02em}
.platform-tile span{margin-top:4px;color:#64748b;font-size:12px;line-height:1.3}
.platform-tile-count{
  display:inline-block;
  margin-top:10px;
  font-size:11px;
  font-weight:850;
  color:#7c3aed;
}

/* Spotlight Carousel / Showcase */
.beyond-spotlight{
  margin:28px 0 34px;
  padding:26px;
  border:1px solid #e2e8f0;
  border-radius:26px;
  background:linear-gradient(160deg,#ffffff,#f8f9ff);
  box-shadow:0 12px 36px rgba(48,59,106,.06);
}
.beyond-spotlight-heading{margin-bottom:18px}
.beyond-spotlight-heading h2{margin:4px 0 0;font-size:clamp(22px,3vw,30px);letter-spacing:-.03em}
.beyond-spotlight-grid{
  display:grid;
  grid-template-columns:repeat(3,minmax(0,1fr));
  gap:16px;
}
.spotlight-card{
  display:flex;
  flex-direction:column;
  padding:20px;
  border:1px solid rgba(226,232,240,.9);
  border-radius:20px;
  background:#ffffff;
  box-shadow:0 8px 22px rgba(48,59,106,.05);
  transition:transform .2s ease,border-color .2s ease,box-shadow .2s ease;
}
.spotlight-card:hover{
  transform:translateY(-3px);
  border-color:#7c3aed;
  box-shadow:0 14px 30px rgba(124,58,237,.12);
}
.spotlight-visual{
  display:grid;
  place-items:center;
  width:64px;
  height:64px;
  margin-bottom:14px;
  border-radius:18px;
  overflow:hidden;
  background:#f8fafc;
  border:1px solid #e2e8f0;
}
.spotlight-visual img{display:block;width:100%;height:100%;object-fit:cover}
.spotlight-tag{
  display:inline-block;
  color:#7c3aed;
  font-size:10px;
  font-weight:900;
  letter-spacing:.08em;
  text-transform:uppercase;
  margin-bottom:6px;
}
.spotlight-body h3{margin:0 0 6px;font-size:19px;letter-spacing:-.02em}
.spotlight-body p{margin:0 0 16px;color:#64748b;font-size:13px;line-height:1.45}
.spotlight-meta{
  display:flex;
  align-items:center;
  justify-content:space-between;
  margin-top:auto;
  gap:8px;
  padding-top:14px;
  border-top:1px solid #f1f5f9;
}
.spotlight-platform{font-size:11px;font-weight:700;color:#94a3b8}
.spotlight-action{
  font-size:12px;
  font-weight:850;
  color:#7c3aed;
  text-decoration:none;
  transition:transform .2s ease;
}
.spotlight-action:hover{transform:translateX(2px)}

/* Quick Jump Category Nav */
.store-jump{
  display:flex;
  gap:9px;
  flex-wrap:wrap;
  margin:20px 0 14px;
}
.store-jump a{
  display:inline-flex;
  align-items:center;
  gap:8px;
  min-height:42px;
  padding:0 16px;
  border:1px solid #d8ddea;
  border-radius:999px;
  background:rgba(255,255,255,.8);
  color:#252c43;
  text-decoration:none;
  font-size:12px;
  font-weight:800;
  box-shadow:0 4px 12px rgba(48,59,106,.05);
  transition:border-color .2s,box-shadow .2s,transform .2s;
}
.store-jump a:hover,.store-jump a:focus-visible{
  border-color:#7c3aed;
  box-shadow:0 8px 20px rgba(124,58,237,.15);
  transform:translateY(-2px);
}
.store-jump span{color:#7c3aed;font-size:10px;font-weight:900;letter-spacing:.06em}

/* Catalog Toolbar */
.catalog-tools{
  display:grid;
  grid-template-columns:1.2fr 1fr;
  align-items:center;
  gap:16px;
  margin:24px 0 14px;
  padding:20px 22px;
  border:1px solid #d8ddea;
  border-radius:24px;
  background:rgba(255,255,255,.85);
  box-shadow:0 10px 30px rgba(48,59,106,.06);
}
.catalog-search-wrap{min-width:0}
.catalog-search{display:grid;gap:6px}
.search-label-text{font-size:11px;font-weight:900;color:#334155;text-transform:uppercase;letter-spacing:.08em}
.search-input-box{
  position:relative;
  display:flex;
  align-items:center;
  min-height:46px;
  border:1px solid #cbd5e1;
  border-radius:14px;
  background:#ffffff;
  padding:0 12px;
  transition:border-color .2s,box-shadow .2s;
}
.search-input-box:focus-within{
  border-color:#7c3aed;
  box-shadow:0 0 0 3px rgba(124,58,237,.16);
}
.search-icon{color:#94a3b8;flex-shrink:0;margin-right:10px}
.search-input-box input{
  width:100%;
  border:0;
  outline:0;
  background:transparent;
  color:#1e293b;
  font:14px Inter,system-ui,sans-serif;
}
.search-clear-btn{
  border:0;
  background:transparent;
  color:#94a3b8;
  font-size:14px;
  cursor:pointer;
  padding:4px 6px;
  display:none;
}
.search-clear-btn.is-active{display:block}
.catalog-filters{
  display:flex;
  justify-content:flex-end;
  gap:7px;
  flex-wrap:wrap;
}
.catalog-filter{
  min-height:40px;
  padding:0 15px;
  border:1px solid #cbd5e1;
  border-radius:999px;
  background:#ffffff;
  color:#475569;
  font:800 12px Inter,system-ui,sans-serif;
  cursor:pointer;
  transition:all .18s ease;
}
.catalog-filter:hover,.catalog-filter:focus-visible{
  border-color:#7c3aed;
  color:#7c3aed;
}
.catalog-filter.active{
  border-color:#7c3aed;
  background:#7c3aed;
  color:#ffffff;
  box-shadow:0 6px 16px rgba(124,58,237,.25);
}
.catalog-status-bar{
  grid-column:1/-1;
  display:flex;
  align-items:center;
  justify-content:space-between;
  margin-top:2px;
  padding-top:10px;
  border-top:1px solid #f1f5f9;
}
.catalog-result{margin:0;font-size:12px;font-weight:700;color:#64748b}
.reset-filter-btn{
  border:0;
  background:transparent;
  color:#7c3aed;
  font-size:12px;
  font-weight:800;
  cursor:pointer;
  text-decoration:underline;
}

/* Empty State */
.catalog-empty-state{
  text-align:center;
  padding:50px 20px;
  margin:30px 0;
  border:2px dashed #cbd5e1;
  border-radius:24px;
  background:rgba(255,255,255,.6);
}
.catalog-empty-state .empty-icon{font-size:42px;display:block;margin-bottom:12px}
.catalog-empty-state h3{margin:0 0 6px;font-size:22px}
.catalog-empty-state p{margin:0 0 20px;color:#64748b}

/* Sections & Cards */
.app-store-main .bos-section{
  --collection:#7c3aed;
  position:relative;
  scroll-margin-top:90px;
  margin-top:48px;
  padding:32px 30px;
  border:1px solid color-mix(in srgb,var(--collection) 22%,#d8ddea);
  border-radius:26px;
  background:radial-gradient(circle at 92% 8%,color-mix(in srgb,var(--collection) 10%,transparent),transparent 28%),rgba(255,255,255,.65);
  backdrop-filter:blur(10px);
  box-shadow:0 18px 45px rgba(48,59,106,.06);
}
.app-store-main .bos-section:nth-of-type(2){--collection:#3b82f6}
.app-store-main .bos-section:nth-of-type(3){--collection:#ec4899}
.app-store-main .bos-section:nth-of-type(4){--collection:#f59e0b}
.app-store-main .bos-section:nth-of-type(5){--collection:#10b981}

.app-store-main .bos-section-head{margin-bottom:18px}
.app-store-main .bos-section-head h2{margin:5px 0 6px;font-size:clamp(26px,3.8vw,38px);letter-spacing:-.035em}
.app-store-main .bos-section-head p{max-width:760px;margin:0;color:#64748b;font-size:14px;line-height:1.5}

.app-store-main .bos-grid{
  display:grid;
  grid-template-columns:repeat(3,minmax(0,1fr));
  gap:16px;
}
html[data-theme] body.bos-page.beyond-apps-page .app-store-main .bos-card{
  position:relative;
  isolation:isolate;
  display:grid;
  grid-template-columns:auto 1fr;
  align-items:start;
  gap:16px;
  min-height:144px;
  padding:18px 18px 16px;
  border:1px solid #e2e8f0!important;
  border-top:1.5px solid #ffffff!important;
  border-radius:20px!important;
  background:#ffffff!important;
  color:#0f172a!important;
  box-shadow:0 8px 24px rgba(35,48,84,.06)!important;
  text-decoration:none;
  transition:transform .22s ease,border-color .22s ease,box-shadow .22s ease;
  overflow:hidden;
}
html[data-theme] body.bos-page.beyond-apps-page .app-store-main .bos-card:hover,
html[data-theme] body.bos-page.beyond-apps-page .app-store-main .bos-card:focus-visible{
  transform:translateY(-4px);
  background:#ffffff!important;
  border-color:var(--collection)!important;
  box-shadow:0 16px 36px color-mix(in srgb,var(--collection) 18%,transparent)!important;
}
.app-store-main .bos-card-icon{
  width:52px;
  height:52px;
  border-radius:16px;
  display:grid;
  place-items:center;
  font-size:20px;
  font-weight:900;
  background:#f1f5f9;
  color:#1e293b;
  box-shadow:inset 0 1px rgba(255,255,255,.8);
  border:1px solid rgba(226,232,240,.9);
  flex-shrink:0;
}
.app-store-main .bos-card-glyph{
  background:linear-gradient(145deg,color-mix(in srgb,var(--collection) 14%,#fff),#f8fafc);
  color:var(--collection);
  font-size:22px;
}
.app-store-main .bos-card-brand-icon{padding:4px;background:#ffffff}
.app-store-main .bos-card-brand-icon img{display:block;width:100%;height:100%;object-fit:cover;border-radius:12px}
html[data-theme] body.bos-page.beyond-apps-page .app-store-main .bos-card strong{
  display:block;
  font-size:16px;
  font-weight:800;
  letter-spacing:-.02em;
  color:#0f172a!important;
  text-shadow:none!important;
}
html[data-theme] body.bos-page.beyond-apps-page .app-store-main .bos-card p{
  margin:5px 0 12px;
  color:#475569!important;
  font-size:12.5px;
  line-height:1.45;
}
.app-store-main .bos-card-meta{
  display:flex;
  align-items:center;
  gap:8px;
  flex-wrap:wrap;
  margin-top:auto;
}
.app-store-main .bos-card-status-chip,
.app-store-main .bos-card-platforms{
  display:inline-flex;
  align-items:center;
  min-height:22px;
  padding:0 9px;
  border-radius:999px;
  font-size:9.5px;
  font-weight:850;
  letter-spacing:.04em;
  text-transform:uppercase;
}
.app-store-main .bos-card-status-chip{
  background:#fef3c7;
  color:#92400e;
}
.app-store-main .bos-card-status-chip.is-live{
  background:#dcfce7;
  color:#166534;
}
.app-store-main .bos-card-platforms{
  background:#f1f5f9;
  color:#475569;
}
.app-store-main .bos-card-status{
  position:absolute;
  right:16px;
  top:18px;
  font-size:11.5px;
  font-weight:850;
  color:var(--collection);
}
.app-store-main .bos-card-locked{
  opacity:.65;
  cursor:not-allowed;
}
.app-store-main .bos-card-locked:hover{
  transform:none;
  border-color:#e2e8f0;
  box-shadow:none;
}
.app-store-main .bos-card.is-hidden{display:none!important}

/* Themes Integration */
html[data-theme="sunset"] .beyond-apps-hero{
  background:radial-gradient(circle at 88% 12%,rgba(255,138,98,.28),transparent 38%),linear-gradient(135deg,#4d193d 0%,#28102d 60%,#180b20 100%);
  border-color:rgba(255,180,150,.2);
  color:#fff;
}
html[data-theme="sunset"] .beyond-apps-hero h1{
  background:linear-gradient(135deg,#ffffff 0%,#ffb48f 60%,#ff7a8a 100%);
  background-clip:text;
  -webkit-background-clip:text;
  color:transparent;
}
html[data-theme="sunset"] .beyond-hero-sub{color:#e8c7dc}
html[data-theme="sunset"] .beyond-hero-badge{background:rgba(50,17,61,.7);border-color:rgba(255,180,150,.3);color:#ff9e80}
html[data-theme="sunset"] .beyond-highlight-pill{background:rgba(50,17,61,.6);border-color:rgba(255,180,150,.25);color:#fde8f2}
html[data-theme="sunset"] .platform-tile{background:rgba(60,22,60,.75);border-color:rgba(255,180,150,.2);color:#fff}
html[data-theme="sunset"] .platform-tile strong{color:#fff}
html[data-theme="sunset"] .platform-tile span{color:#d3b4ca}
html[data-theme="sunset"] .beyond-spotlight{background:rgba(50,17,61,.85);border-color:rgba(255,180,150,.2)}
html[data-theme="sunset"] .spotlight-card{background:rgba(70,25,70,.8);border-color:rgba(255,180,150,.18);color:#fff}
html[data-theme="sunset"] .spotlight-body p{color:#d3b4ca}
html[data-theme="sunset"] .catalog-tools{background:rgba(50,17,61,.85);border-color:rgba(255,180,150,.2)}
html[data-theme="sunset"] .search-input-box{background:rgba(30,10,35,.8);border-color:rgba(255,180,150,.25)}
html[data-theme="sunset"] .search-input-box input{color:#fff}
html[data-theme="sunset"] .catalog-filter{background:rgba(70,25,70,.8);border-color:rgba(255,180,150,.2);color:#fde8f2}
html[data-theme="sunset"] .app-store-main .bos-section{background:rgba(45,15,48,.8);border-color:rgba(255,180,150,.2)}
html[data-theme="sunset"] .app-store-main .bos-card{background:rgba(65,22,65,.8);border-color:rgba(255,180,150,.18);color:#fff}
html[data-theme="sunset"] .app-store-main .bos-card strong{color:#fff}
html[data-theme="sunset"] .app-store-main .bos-card p{color:#d3b4ca}
html[data-theme="sunset"] .store-jump a{background:rgba(65,22,65,.8);border-color:rgba(255,180,150,.2);color:#fff}

/* Responsive Breakpoints */
@media(max-width:1150px){
  .beyond-spotlight-grid{grid-template-columns:1fr}
  .app-store-main .bos-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@media(max-width:850px){
  .platform-tiles{grid-template-columns:repeat(2,minmax(0,1fr))}
  .catalog-tools{grid-template-columns:1fr}
  .catalog-filters{justify-content:flex-start}
}
@media(max-width:580px){
  .beyond-apps-main{width:min(100% - 16px,1360px)}
  .beyond-apps-hero{padding:26px 18px}
  .beyond-apps-hero h1{font-size:36px}
  .platform-tiles{grid-template-columns:1fr}
  .app-store-main .bos-grid{grid-template-columns:1fr}
  .app-store-main .bos-card{min-height:120px}
}
</style>

<script>
window.addEventListener('DOMContentLoaded', () => {
  const cards = [...document.querySelectorAll('.app-store-main .bos-card')];
  const search = document.getElementById('appSearch');
  const clearSearch = document.getElementById('clearSearch');
  const result = document.getElementById('catalogResult');
  const noResults = document.getElementById('noResults');
  const resetFilters = document.getElementById('resetFilters');
  const clearAllFilters = document.getElementById('clearAllFilters');
  const platformButtons = document.querySelectorAll('.catalog-filter');
  const platformTiles = document.querySelectorAll('[data-platform-choice]');

  platformTiles.forEach(tile => {
    const platform = tile.dataset.platformChoice;
    const count = cards.filter(card => (card.dataset.platforms || '').split('|').includes(platform)).length;
    const label = tile.querySelector('.platform-tile-count');
    if (label) label.textContent = `${count} app${count === 1 ? '' : 's'}`;
  });

  let activePlatform = 'all';

  function render() {
    const query = (search?.value || '').trim().toLowerCase();
    let visibleCount = 0;

    cards.forEach(card => {
      const cardPlatforms = (card.dataset.platforms || '').split('|');
      const matchesPlatform = activePlatform === 'all' || cardPlatforms.includes(activePlatform);
      const textContent = card.textContent.toLowerCase();
      const matchesQuery = !query || textContent.includes(query);
      const show = matchesPlatform && matchesQuery;
      
      card.classList.toggle('is-hidden', !show);
      if (show) visibleCount++;
    });

    // Check collections visibility
    document.querySelectorAll('.app-store-main .bos-section').forEach(section => {
      const visibleCardsInSection = section.querySelectorAll('.bos-card:not(.is-hidden)').length;
      section.style.display = visibleCardsInSection === 0 ? 'none' : '';
    });

    // Update clear button
    if (clearSearch) {
      clearSearch.classList.toggle('is-active', query.length > 0);
    }

    // Update result counter
    if (result) {
      const platformLabel = activePlatform === 'all' ? 'All platforms' : activePlatform;
      if (query) {
        result.textContent = `Showing ${visibleCount} app${visibleCount === 1 ? '' : 's'} matching "${query}" (${platformLabel})`;
      } else {
        result.textContent = `Showing ${visibleCount} product${visibleCount === 1 ? '' : 's'} on ${platformLabel}`;
      }
    }

    // Toggle empty state
    if (noResults) {
      noResults.style.display = visibleCount === 0 ? 'block' : 'none';
    }

    // Reset button visibility
    const isFiltered = activePlatform !== 'all' || query.length > 0;
    if (resetFilters) {
      resetFilters.style.display = isFiltered ? 'inline-block' : 'none';
    }
  }

  // Filter click handler
  platformButtons.forEach(button => {
    button.addEventListener('click', () => {
      activePlatform = button.dataset.filter || 'all';
      platformButtons.forEach(btn => btn.classList.toggle('active', btn === button));
      
      // Sync platform tiles
      platformTiles.forEach(tile => {
        tile.classList.toggle('is-selected', tile.dataset.platformChoice === activePlatform);
      });

      render();
    });
  });

  // Platform tile click handler
  platformTiles.forEach(tile => {
    tile.addEventListener('click', (e) => {
      const chosen = tile.dataset.platformChoice;
      if (chosen) {
        activePlatform = chosen;
        platformButtons.forEach(btn => {
          btn.classList.toggle('active', btn.dataset.filter === chosen);
        });
        platformTiles.forEach(item => item.classList.toggle('is-selected', item === tile));
        render();
      }
    });
  });

  // Search input handlers
  search?.addEventListener('input', render);
  
  clearSearch?.addEventListener('click', () => {
    if (search) search.value = '';
    render();
    search?.focus();
  });

  function resetAll() {
    if (search) search.value = '';
    activePlatform = 'all';
    platformButtons.forEach(btn => btn.classList.toggle('active', btn.dataset.filter === 'all'));
    platformTiles.forEach(tile => tile.classList.remove('is-selected'));
    render();
  }

  resetFilters?.addEventListener('click', resetAll);
  clearAllFilters?.addEventListener('click', resetAll);

  // Initial render
  render();

  const urlParams = new URLSearchParams(window.location.search);
  const qParam = urlParams.get('q');
  if (qParam && search) {
    search.value = qParam;
    render();
    const catalogTools = document.getElementById('catalog-tools');
    if (catalogTools) {
      setTimeout(() => {
        catalogTools.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }, 120);
    }
  }
});
</script>

<?php bos_page_end(); ?>
