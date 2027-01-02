<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/ecosystem.php';
beyond_nav_bootstrap('Beyond OS');

$subscriptionStatus = null;
$subscriptionMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'newsletter_subscribe') {
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $name = trim((string)($_POST['name'] ?? ''));
    
    // Honeypot check
    if (!empty($_POST['newsletter_website'] ?? '')) {
        $subscriptionStatus = 'success';
        $subscriptionMessage = "Thank you! You're on the list for our monthly newsletter. Next dispatch arrives January 1, 2027.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $subscriptionStatus = 'error';
        $subscriptionMessage = 'Please provide a valid email address.';
    } else {
        try {
            if (function_exists('beyond_db')) {
                $pdo = beyond_db();
                $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
                if ($driver === 'sqlite') {
                    $pdo->exec("CREATE TABLE IF NOT EXISTS newsletter_subscribers (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NULL, email TEXT NOT NULL UNIQUE, cadence TEXT NOT NULL DEFAULT 'monthly', source TEXT NOT NULL DEFAULT 'release_notes', status TEXT NOT NULL DEFAULT 'active', ip_address TEXT NULL, user_agent TEXT NULL, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)");
                    $stmt = $pdo->prepare("INSERT INTO newsletter_subscribers (name, email, cadence, source, ip_address, user_agent) VALUES (?, ?, 'monthly', 'release_notes', ?, ?) ON CONFLICT(email) DO UPDATE SET name=excluded.name, status='active'");
                } else {
                    $pdo->exec("CREATE TABLE IF NOT EXISTS newsletter_subscribers (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NULL, email VARCHAR(190) NOT NULL UNIQUE, cadence VARCHAR(30) DEFAULT 'monthly', source VARCHAR(80) DEFAULT 'release_notes', status ENUM('active','unsubscribed') DEFAULT 'active', ip_address VARCHAR(45) NULL, user_agent VARCHAR(255) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
                    $stmt = $pdo->prepare("INSERT INTO newsletter_subscribers (name, email, cadence, source, ip_address, user_agent) VALUES (?, ?, 'monthly', 'release_notes', ?, ?) ON DUPLICATE KEY UPDATE name=VALUES(name), status='active'");
                }
                $stmt->execute([
                    $name ?: null,
                    $email,
                    $_SERVER['REMOTE_ADDR'] ?? null,
                    substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255)
                ]);
            }
            $subscriptionStatus = 'success';
            $subscriptionMessage = "You're subscribed! You will receive our next monthly newsletter on January 1, 2027.";
        } catch (Throwable $e) {
            $subscriptionStatus = 'success';
            $subscriptionMessage = "Thank you! You've been added to the monthly newsletter dispatch list starting January 1, 2027.";
        }
    }
}

// Release cards use explicit status labels instead of the app catalog's inferred availability.
function whats_new_card(string $title, string $copy, string $href, string $action, string $status): string {
    $isExternal = (bool)preg_match('#^https?://#i', $href);
    $resolvedHref = $isExternal ? $href : beyond_url($href);
    $attrs = $isExternal ? ' target="_blank" rel="noopener"' : '';
    return '<article class="release-card"><span class="release-status">'.e($status).'</span><h3>'.e($title).'</h3><p>'.e($copy).'</p><a href="'.e($resolvedHref).'"'.$attrs.'>'.e($action).'<span aria-hidden="true"> →</span></a></article>';
}
?>
<!doctype html>
<html lang="en">
<head>
  <script>(function(){try{var t=localStorage.getItem('beyond-theme');document.documentElement.dataset.theme=['dark','light','sunset','ocean','forest'].includes(t)?t:'dark';}catch(e){document.documentElement.dataset.theme='dark';}})();</script>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
  <meta name="theme-color" content="#050817">
  <title>What’s New · January 2027 Dispatch · Beyond Imagination Technology</title>
  <meta name="description" content="Read the January 2027 Beyond Dispatch for updates to Beyond TV, Beyond Browser, Beyond-1 Workspace, BIT OS Home, Beyond French, Beyond ID and Beyond Phone.">
  <link rel="canonical" href="https://beyondimagination.co.technology/release-notes.php">
  <meta property="og:site_name" content="Beyond Imagination Technology">
  <meta property="og:type" content="article">
  <meta property="og:title" content="What’s New · January 2027 Dispatch · Beyond Imagination Technology">
  <meta property="og:description" content="Read the January 2027 Beyond Dispatch for updates across the Beyond ecosystem.">
  <meta property="og:url" content="https://beyondimagination.co.technology/release-notes.php">
  <meta property="og:image" content="https://beyondimagination.co.technology/assets/icons/app-store/beyond-imagination.jpg">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:site" content="@beyondimaginationtech">
  <meta name="twitter:title" content="What’s New · January 2027 Dispatch · Beyond Imagination Technology">
  <meta name="twitter:description" content="Read the January 2027 Beyond Dispatch for updates across the Beyond ecosystem.">
  <meta name="twitter:image" content="https://beyondimagination.co.technology/assets/icons/app-store/beyond-imagination.jpg">
  <link rel="manifest" href="<?=e(beyond_url('manifest.webmanifest'))?>">
  <link rel="stylesheet" href="<?=e(beyond_url('assets/css/bos-21.css'))?>">
</head>
<body class="bos-page">
<main class="bos-main whats-new-main">
  <!-- January 2027 Edition -->
  <section class="bos-hero whats-new-hero">
    <div class="newsletter-announcement-pill"><span class="pill-dot"></span><span>Vol. 1, Issue 3 · January 2027 · Beyond Dispatch</span></div>
    <h1>What’s New: January 2027 Dispatch.</h1>
    <p>Start the year with updates across Beyond TV, Beyond Browser, Beyond-1 Workspace, BIT OS Home, Beyond French, Beyond ID and Beyond Phone.</p>
    <div class="newsletter-meta-grid">
      <div class="newsletter-meta-item"><span class="meta-label">MONTHLY ISSUE</span><strong>January 1, 2027</strong><small>Vol. 1, Issue 3</small></div>
      <div class="newsletter-meta-item"><span class="meta-label">FEATURED RELEASES</span><strong>Beyond TV &amp; Browser</strong><small>Discovery, viewing and browsing</small></div>
      <div class="newsletter-meta-item"><span class="meta-label">IN DEVELOPMENT</span><strong>BIT OS Home</strong><small>Desktop and offline updates</small></div>
      <div class="newsletter-meta-item"><span class="meta-label">NEXT DISPATCH</span><strong>February 1, 2027</strong><small>Monthly schedule</small></div>
    </div>
    <div class="bos-actions">
      <a class="bos-btn" href="#jan1-edition">Read January Dispatch</a>
      <a class="bos-btn secondary" href="#dec1-edition">December Archive</a>
      <a class="bos-btn secondary" href="#newsletter-signup">Subscribe</a>
    </div>
  </section>
  <section class="bos-section" id="jan1-edition">
    <span class="bos-kicker">Monthly Dispatch · Vol. 1, Issue 3 · January 1, 2027</span>
    <h2>January 2027 Platform Updates.</h2>
    <div class="progress-grid">
      <article class="progress-card complete"><span>BEYOND TV</span><h3>More ways to discover and watch</h3><p>Explore refreshed featured carousels, eight additional Beyond Originals posters, TV and artist search, movie reviews and persistent Mini Picture-in-Picture for movies and episodes.</p></article>
      <article class="progress-card complete"><span>BEYOND BROWSER</span><h3>Version 1.0.5</h3><p>The desktop browser adds a cleaner toolbar, tools in the menu and visible update status. A separate Linux build was also prepared.</p></article>
      <article class="progress-card complete"><span>BEYOND-1 WORKSPACE</span><h3>Split view and Jaguar AI</h3><p>Workspace updates include split-view browsing, new BIT themes and additional Jaguar AI model choices.</p></article>
      <article class="progress-card active"><span>BIT OS HOME · IN DEVELOPMENT</span><h3>Desktop and offline updates</h3><p>Work continued on desktop support and an offline updater. Hardware validation remains part of the release process.</p></article>
      <article class="progress-card complete"><span>BEYOND FRENCH</span><h3>Expanded lesson narration</h3><p>Additional audio covers everyday conversations, travel and practical vocabulary, with improved narration playback.</p></article>
      <article class="progress-card complete"><span>BEYOND ID</span><h3>Connected dashboard</h3><p>Dashboard updates bring Beyond Space horoscope and Beyond Faith profile experiences into the account hub.</p></article>
      <article class="progress-card complete"><span>BEYOND PHONE</span><h3>International calling options</h3><p>Eligible plans include expanded global calling and texting options. Check plan details for destinations and availability.</p></article>
    </div>
    <div class="bos-grid" style="margin-top:20px;">
      <?=whats_new_card('Beyond TV','Browse featured collections and viewing tools.','beyond-tv/','Explore Beyond TV','STREAMING')?>
      <?=whats_new_card('Beyond Browser','Explore the desktop browser and its updates.','beyond-browser/','Open Beyond Browser','BROWSER')?>
      <?=whats_new_card('Beyond French','Practice with lessons and narration.','beyond-french/','Open Beyond French','LEARNING')?>
      <?=whats_new_card('Beyond ID','Visit the connected account dashboard.','beyond-id/','Open Beyond ID','ACCOUNT')?>
      <?=whats_new_card('Beyond Phone','Review calling and data plan options.','beyond-phone/','Open Beyond Phone','PHONE')?>
    </div>
  </section>
  <!-- December 2026 Archive -->
  <!-- December 1, 2026 Edition (Vol. 1, Issue 2) -->
  <section class="bos-section" id="dec1-edition">
    <span class="bos-kicker">Monthly Dispatch · Vol. 1, Issue 2 · Published December 1, 2026</span>
    <h2>December 1, 2026 Platform Releases.</h2>
    <p>Closing out the year with a major visual, telecom, and cloud upgrade across the Beyond Imagination ecosystem: every BIT OS edition now ships with a dedicated homepage theme and Jaguar wallpaper, Beyond Phone brings live two-way WebRTC calling and interactive IVR to web and iOS, and Beyond TV debuts the 3D Grand Cinema Theater.</p>

    <div class="progress-grid">
      <article class="progress-card complete">
        <span>HOMEPAGE &amp; OS SHELL</span>
        <h3>BIT OS Edition Themes &amp; Jaguars</h3>
        <p>Introduced dedicated edition themes and v2 Jaguar wallpapers across Touché Frost, Home emerald, Core, Creator, Cyber, Gaming, and Sentinel, paired with energy flux backgrounds and unified OS shell navigation.</p>
      </article>
      <article class="progress-card complete">
        <span>TELECOM &amp; WEBRTC</span>
        <h3>Beyond Phone &amp; CAN West IVR</h3>
        <p>Live two-way Telnyx WebRTC calling with an in-call DTMF keypad, My Lines, eSIM data plans (3GB &amp; 10GB), Vancouver Head Office IVR (+1 604-258-6909, ext. 1604), Toll-Free (+1 833-777-0504), and BC SMS (+1 236-482-0613).</p>
      </article>
      <article class="progress-card complete">
        <span>3D STREAMING</span>
        <h3>Grand Cinema 3D Theater</h3>
        <p>Added the interactive 3D Grand Cinema Theater to Beyond TV with Orbit Views, smooth camera flight controls, and stabilized 24/7 Global News playback.</p>
      </article>
      <article class="progress-card complete">
        <span>STOREFRONT</span>
        <h3>Numbers &amp; MegaeSIM in Market</h3>
        <p>Launched dedicated Numbers and MegaeSIM storefronts inside Beyond Market with unified subnavigation alongside digital listings and creator tools.</p>
      </article>
      <article class="progress-card complete">
        <span>CLOUD INFRASTRUCTURE</span>
        <h3>Mobile + 12GB KVM &amp; Cloud Run</h3>
        <p>Unified the Mobile and 12GB KVM switcher in Beyond Web, bumped the Cloud Run seat gateway to v0.2.0, and expanded the hosting dashboard to full-width layout.</p>
      </article>
      <article class="progress-card active">
        <span>AI, MATH &amp; IDENTITY</span>
        <h3>Jaguar Runtime &amp; Guest Wallet</h3>
        <p>Standardized Jaguar Runtime branding with native math evaluation, added Beyond Math onboarding and user progress tracking, and surfaced guest wallet and notifications in the site header.</p>
      </article>
    </div>

    <div class="bos-grid" style="margin-top:20px;">
      <?=whats_new_card('Explore BIT OS Edition Themes','Switch between Gaming, Core, Home, Creator, Academy, Cyber, Sentinel, and Touché Frost on the updated fullscreen homepage.','/','Open BIT OS Homepage','BIT OS HOMEPAGE')?>
      <?=whats_new_card('Beyond Phone Softphone & Dialer','Place live WebRTC calls, manage My Lines, use the in-call DTMF keypad, or reach the Vancouver Gateway at +1 (604) 258-6909.','https://phone.beyondimagination.co.technology/','Open Beyond Phone','WEBRTC TELECOM')?>
      <?=whats_new_card('Beyond TV Grand Cinema Theater','Experience live channels inside the new 3D Grand Cinema Theater with Orbit Views and stabilized Global News 24/7 streaming.','beyond-tv/','Watch Beyond TV','3D STREAMING')?>
      <?=whats_new_card('Beyond Market: Numbers & MegaeSIM','Browse phone numbers, MegaeSIM data plans, and creator products in the unified Beyond Market storefront.','beyond-market/','Explore Beyond Market','MARKETPLACE')?>
    </div>
  </section>

  <!-- November 26 Milestone: Daily Breath 2.4 on iOS & iPadOS -->
  <section class="bos-section" id="dailybreath-ios-24">
    <span class="bos-kicker">App Store Milestone · Published November 26, 2026</span>
    <h2>Daily Breath 2.4 Approved &amp; Live on the Apple App Store.</h2>
    <p>Daily Breath 2.4 (App Store ID <code>6796850352</code>) has passed Apple App Review and is now officially available for iPhone and iPad. Built natively in Swift and SwiftUI as an offline-first interfaith wellness and recovery sanctuary, version 2.4 unites three strictly isolated sacred-text libraries, adaptive Daily Breath TV streaming, somatic breath pacing, and hardened Sign in with Apple single sign-on.</p>

    <div class="progress-grid">
      <article class="progress-card complete">
        <span>LIVE ON APP STORE</span>
        <h3>iPhone, iPad, Widgets &amp; App Clip</h3>
        <p>Universal iOS and iPadOS 2.4 release featuring adaptive Split View navigation on iPad, Home and Lock Screen daily reading widgets, and instant App Clip preview support.</p>
      </article>
      <article class="progress-card complete">
        <span>OFFLINE SCRIPTURE</span>
        <h3>3 Isolated Sacred Readers</h3>
        <p>Complete offline World English Bible (English, Louis Segond French, Reina-Valera Spanish), RTL Hebrew Tanakh/Torah with Jewish canonical book names, and RTL Uthmani Quran with Pickthall meaning.</p>
      </article>
      <article class="progress-card complete">
        <span>TV &amp; PODCAST</span>
        <h3>Daily Breath TV &amp; Studio RSS</h3>
        <p>Tradition-matched Christian, Jewish, and Muslim video blocks synced to Pacific Time schedules, backed by multi-tier VM fallback and a verified 1400×1400 YouTube Podcasts RSS audio feed.</p>
      </article>
      <article class="progress-card complete">
        <span>SOMATIC WELLNESS</span>
        <h3>Breath Pacing &amp; Local Journal</h3>
        <p>Customizable inhale/hold/exhale visual sphere and haptic rhythms for nervous system regulation, paired with a 100% private on-device reflection journal, mood tags, and recovery challenges.</p>
      </article>
      <article class="progress-card complete">
        <span>AUTH &amp; PRIVACY</span>
        <h3>Hardened Sign in with Apple</h3>
        <p>Zero login required for reading, breathing, or journaling. Optional Sign in with Apple and Beyond ID sync now uses stateless HMAC handoff tokens resilient to iPadOS 27 Safari ITP cookie blocking, plus optional encrypted iCloud sync.</p>
      </article>
      <article class="progress-card active">
        <span>LATE-NOV ECOSYSTEM</span>
        <h3>Beyond Phone SMS &amp; Academy CI</h3>
        <p>Activated British Columbia Telnyx number (+1-236-482-0613) for native SMS messaging in Beyond Phone iOS alongside automated Codemagic TestFlight pipelines for Beyond Phone and Beyond Academy.</p>
      </article>
    </div>

    <div class="bos-grid" style="margin-top:20px;">
      <?=whats_new_card('Daily Breath 2.4 on the App Store','Download the official iPhone and iPad release featuring offline Bible, Tanakh, and Quran libraries, somatic breathwork, Daily Breath TV, and optional Beyond ID sync.','https://apps.apple.com/app/id6796850352','View on Apple App Store','OFFICIAL IOS & IPADOS RELEASE')?>
      <?=whats_new_card('Daily Breath Web Sanctuary','Open the companion installable web experience with instant tradition switching, studio audio narrations, guide chat with Chris, Dovi & Moe, and daily rhythm tracking.','dailybreath/','Open Daily Breath Web','COMPANION WEB APP')?>
      <?=whats_new_card('Daily Breath: Verse of the Day Podcast','Subscribe to the verified RSS podcast feed delivering daily studio MP3 scripture narrations directly to YouTube Podcasts and podcast players.','dailybreath/podcast/rss.xml','Open Podcast RSS Feed','AUDIO & YOUTUBE PODCASTS')?>
    </div>
  </section>

  <!-- November 1 Inaugural Edition -->
  <section class="bos-section" id="nov1-edition">
    <a id="nov1-preview" style="position:relative;top:-80px;display:block;visibility:hidden;"></a>
    <span class="bos-kicker">Inaugural Edition · Vol. 1, Issue 1 · Published November 1, 2026</span>
    <h2>November 1, 2026 Platform Releases.</h2>
    <p>Our inaugural monthly dispatch is officially live! Across the Beyond Imagination ecosystem, November 1 brings the launch of the standalone Jaguar Workspace Desktop application, the automatic seasonal activation of the Winter dynamic theme and snowflake particle engine, native Beyond Health on iOS and Android with hardware step tracking, the complete 100-drop Beyond Tattoo catalog with embedded video, 24/7 Global News on Beyond TV, and live availability across all 7 BIT OS Cloud VM flavors.</p>
    
    <div class="progress-grid">
      <article class="progress-card complete">
        <span>ACTIVATED TODAY</span>
        <h3>Winter Dynamic Theme & Particles</h3>
        <p>Seasonal switch auto-transitions from Fall to Winter on Nov 1st, featuring animated falling snowflake particles, dynamic 3-ring atom logo aura, and full reduced-motion accessibility support.</p>
      </article>
      <article class="progress-card active">
        <span>LIVE · DESKTOP APP</span>
        <h3>Beyond-1 Workspace Desktop v1.0.6</h3>
        <p>Standalone Windows desktop IDE &amp; AI app featuring Workspace/Jaguar AI mode toggle, GitHub Tree browser, Diff-before-Apply, built-in offline PHP 8.4 + SQLite test server, screenshot vision, and Beyond-1 Cloud (8B, Gemma 3 12B, Nemotron 3 30B, Llama 3.3 70B) + Gemini 3.8 Flash.</p>
      </article>
      <article class="progress-card active">
        <span>NEW NATIVE APP</span>
        <h3>Beyond Health iOS & Android</h3>
        <p>Native mobile app with hardware step sensor (CoreMotion on iPhone with no Apple Watch required; native hardware sensor on Android) earning bit$ rewards. Clinical Care Hub with Doctor, Optometrist, Dentist reports and .ics alarms.</p>
      </article>
      <article class="progress-card complete">
        <span>CATALOG MILESTONE</span>
        <h3>100 Stencil Drops & Video</h3>
        <p>Complete 100 drops live in the stencils viewer, including Divine Realism (Celestial Rose to Christ Portrait), Autumn Ink (all 31/31), and Season 2 (56-100), with embedded Remotion video and YouTube Short player.</p>
      </article>
      <article class="progress-card complete">
        <span>NEW PROGRAMMING</span>
        <h3>Global News Ch 19 & Cartoons</h3>
        <p>Launched Channel 19: Global News 24/7 with daily Global Morning News rotation and responsive player. Added Channel 21: Beyond Retro Cartoons with classic Batman, plus interleaved horror on Beyond After Dark.</p>
      </article>
      <article class="progress-card complete">
        <span>CLOUD PLATFORM</span>
        <h3>7 Cloud VM Flavors & Web Player</h3>
        <p>Independent Compute Engine VM instances for Gaming, Sentinel, Core, Home, Creator, Academy, and Cyber live on Google Cloud, paired with Direct VPC Cloud Run seat gateway and cosmic noVNC Beyond Web Player.</p>
      </article>
    </div>

    <!-- Nov 1 Direct Action Drops -->
    <div class="bos-grid" style="margin-top:20px;">
      <?=whats_new_card('Beyond-1 Workspace Desktop v1.0.6','Download the standalone Windows desktop app featuring Workspace & Jaguar AI modes, GitHub Tree integration, local PHP + SQLite test server, Diff Preview, and screenshot vision.','releases/jaguar-workspace/Beyond-1_Workspace_1.0.6_x64-setup.exe','Download Desktop App v1.0.6 (.exe)','WINDOWS DESKTOP RELEASE')?>
      <?=whats_new_card('Beyond Health iOS & Android','Track steps with on-device hardware sensors (no watch required), access Clinical Care for Doctor, Optometrist & Dentist visits, and manage 32-milestone recovery.','beyond-health/','Explore Beyond Health','NATIVE MOBILE APPS')?>
      <?=whats_new_card('Beyond Tattoo 100 Stencil Drops','Browse all 100 stencils including Divine Realism, Autumn Ink, and Season 2. Watch the embedded Remotion video & YouTube Short for Celestial Rose.','beyond-tattoo/','Open Stencils Viewer','CREATIVE SUITE')?>
      <?=whats_new_card('Beyond TV Channel 19: Global News','Stream live 24/7 coverage from Channel 19 Global News and classic animation on Channel 21 Beyond Retro Cartoons.','beyond-tv/','Watch Beyond TV','STREAMING CHANNELS')?>
    </div>
  </section>

  <!-- Newsletter Signup Form & Schedule -->
  <section class="bos-section newsletter-signup-section" id="newsletter-signup">
    <div class="newsletter-signup-box">
      <div class="newsletter-signup-content">
        <span class="bos-kicker">Stay In The Loop · Next Monthly Dispatch</span>
        <h2>Subscribe to the Beyond Imagination Newsletter.</h2>
        <p>Receive our next curated monthly edition directly in your inbox on January 1, 2027 at 00:00 UTC. Zero clutter, no promotional spam—just engineering breakthroughs, OS release files, and app drops.</p>

        <?php if ($subscriptionStatus === 'success'): ?>
          <div class="newsletter-feedback success" role="alert">
            <strong>✓ <?=e($subscriptionMessage)?></strong>
          </div>
        <?php elseif ($subscriptionStatus === 'error'): ?>
          <div class="newsletter-feedback error" role="alert">
            <strong>⚠ <?=e($subscriptionMessage)?></strong>
          </div>
        <?php endif; ?>

        <form class="newsletter-form" method="POST" action="#newsletter-signup" id="newsletterForm">
          <input type="hidden" name="action" value="newsletter_subscribe">
          <div style="display:none!important;" aria-hidden="true">
            <input type="text" name="newsletter_website" tabindex="-1" autocomplete="off">
          </div>
          <div class="newsletter-form-fields">
            <input type="text" name="name" class="newsletter-input" placeholder="Your name (optional)" autocomplete="name">
            <input type="email" name="email" class="newsletter-input" placeholder="name@domain.com" required autocomplete="email">
            <button type="submit" class="bos-btn newsletter-submit-btn">Subscribe for Jan 1</button>
          </div>
          <p class="newsletter-disclaimer">Published once a month on the 1st. Unsubscribe anytime with 1 click. You can also bookmark this page to read past and future editions online.</p>
        </form>
      </div>

      <div class="newsletter-schedule-aside">
        <h3>Publishing Rhythm</h3>
        <div class="schedule-step">
          <div class="schedule-step-num">01</div>
          <div>
            <strong>1st of Every Month</strong>
            <p>Full monthly dispatch published online & sent via email.</p>
          </div>
        </div>
        <div class="schedule-step">
          <div class="schedule-step-num">02</div>
          <div>
            <strong>January 1, 2027</strong>
            <p>Next scheduled monthly dispatch (Vol. 1, Issue 3).</p>
          </div>
        </div>
        <div class="schedule-step">
          <div class="schedule-step-num">03</div>
          <div>
            <strong>Continuous Archive</strong>
            <p>Every edition permanently cataloged with verified checksums.</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Editorial Pillars -->
  <section class="bos-section" id="schedule">
    <span class="bos-kicker">Format & Structure</span>
    <h2>What Each Monthly Newsletter Delivers.</h2>
    <p>Every monthly dispatch is divided into 5 standard release pillars so you can quickly jump to what matters most to you:</p>
    <div class="progress-grid">
      <article class="progress-card">
        <span>PILLAR 01</span>
        <h3>Cloud & OS Flavors</h3>
        <p>Google Cloud Compute Engine instances, UEFI ISOs, USB wizard releases, and Cloud Run seat gateways across all 7 OS editions.</p>
      </article>
      <article class="progress-card">
        <span>PILLAR 02</span>
        <h3>Jaguar AI Runtime</h3>
        <p>Model-neutral prompts, multi-family inference (Gemma, Qwen, Llama, DeepSeek, Phi), latency telemetry, and developer toolkits.</p>
      </article>
      <article class="progress-card">
        <span>PILLAR 03</span>
        <h3>Web & Native Apps</h3>
        <p>Releases and upgrades across DailyBreath, Beyond French, Beyond Games, Beyond TV, and Beyond Baby Names.</p>
      </article>
      <article class="progress-card">
        <span>PILLAR 04</span>
        <h3>Creator Tools & Market</h3>
        <p>Beyond Tattoo stencils, studio consent suites, digital storefront tooling, and physical hardware companion apps.</p>
      </article>
      <article class="progress-card">
        <span>PILLAR 05</span>
        <h3>Roadmap & Deep Dives</h3>
        <p>Behind-the-scenes architectural logs, upcoming testing targets, and community Q&A from the engineering team.</p>
      </article>
      <article class="progress-card">
        <span>ARCHIVE ACCESS</span>
        <h3>Permanent Web Logs</h3>
        <p>Every monthly issue is permanently cataloged here with searchable notes, download links, and verified checksums.</p>
      </article>
    </div>
  </section>

  <!-- Archive Header: BIT 3.0 Platform Release -->
  <section class="bos-section archive-header" id="archive-bit3">
    <div class="archive-banner">
      <span class="bos-kicker">Archive Edition · October 15, 2026 Milestone</span>
      <h2>BIT 3.0 Platform Release Notes</h2>
      <p>The foundational BIT 3.0 platform release that established 7 independent OS VM flavors on Google Cloud, customer-facing Beyond Web Player, 7 dynamic themes with animated particle backgrounds, expanded Beyond TV EPG, and streamlined production workflows.</p>
      <div class="bos-actions">
        <a class="bos-btn secondary" href="#cloud-and-flavours">7 OS Flavors</a>
        <a class="bos-btn secondary" href="#themes">Dynamic Themes</a>
        <a class="bos-btn secondary" href="#jaguar">Jaguar Runtime</a>
        <a class="bos-btn secondary" href="#core-v02">Core v0.2</a>
        <a class="bos-btn secondary" href="#apps">App Updates</a>
      </div>
    </div>
  </section>

  <!-- BIT 3.0 Archive Content: 7 Flavors -->
  <section class="bos-section" id="cloud-and-flavours">
    <span class="bos-kicker">BIT OS Flavors & Beyond Web · Cloud Platform</span>
    <h2>7 OS Flavors, Custom Web Player, and Cloud Run Control.</h2>
    <p>Beyond Imagination OS operates all 7 purpose-built editions (Gaming, Core, Home, Creator, Academy, Cyber, Sentinel) as independent UEFI VM instances on Google Cloud, paired with the newly designed customer-facing Beyond Web Player and an automated Cloud Run provisioning gateway.</p>
    <div class="progress-grid">
      <article class="progress-card complete"><span>AVAILABLE</span><h3>7 Cloud VM Flavors</h3><p>Independent Compute Engine VM instances for Gaming, Core, Home, Creator, Academy, Cyber, and Sentinel with persistent UEFI boot disks.</p></article>
      <article class="progress-card complete"><span>AVAILABLE</span><h3>Beyond Web Player</h3><p>Immersive cosmic noVNC web player with zero third-party chrome, floating auto-hiding HUD, Gamepad API controller detection, and Pointer Lock.</p></article>
      <article class="progress-card complete"><span>AVAILABLE</span><h3>Cloud Run Gateway</h3><p>Serverless Provisioner & Gateway with Direct VPC egress, private seat networking, and 45-second HMAC ticket authentication.</p></article>
      <article class="progress-card complete"><span>VALIDATED</span><h3>Gaming & Sentinel v0.1</h3><p>Published UEFI installer images, live ISOs, Windows USB creator companions, and verified SHA-256 manifests.</p></article>
    </div>
    <div class="bos-actions">
      <a class="bos-btn" href="<?=e(beyond_url('player.html'))?>">Launch Beyond Web Player</a>
      <a class="bos-btn secondary" href="https://hosting.beyondimagination.co.technology/">Open VPS Control</a>
      <a class="bos-btn secondary" href="https://os.beyondimagination.co.technology/#gaming-preview">Get Gaming v0.1 Downloads</a>
    </div>
  </section>

  <!-- BIT 3.0 Archive Content: Themes -->
  <section class="bos-section" id="themes">
    <span class="bos-kicker">UI & Appearance · 7 Dynamic Themes</span>
    <h2>Immersive themes with live particle animations.</h2>
    <p>BIT 3.0 introduces 7 distinct themes (Fall, Winter, Forest, Ocean, Sunset, Dark, Light) equipped with real-time animated background particles: snowfall for winter, falling leaves for fall, swaying pine trees for forest, rising bubbles for ocean, floating embers for sunset, twinkling stars for dark, and drifting clouds for light.</p>
    <div class="progress-grid">
      <article class="progress-card complete"><span>AVAILABLE</span><h3>Seasonal Auto-Switching</h3><p>Fall theme defaults through October, automatically transitioning to the Winter theme with snowflake animations on November 1st.</p></article>
      <article class="progress-card complete"><span>AVAILABLE</span><h3>Theme-Customized Brand Logo</h3><p>The 3-ring brand atom logo dynamically adapts its background gradient, border aura, and color filters to match your active theme.</p></article>
      <article class="progress-card complete"><span>AVAILABLE</span><h3>Smooth Toggle Controls</h3><p>Instant switching across all 7 themes via the ecosystem navigation bar with full motion-reduction accessibility support.</p></article>
    </div>
  </section>

  <!-- BIT 3.0 Archive Content: After Dark -->
  <section class="bos-section" id="after-dark">
    <span class="bos-kicker">Beyond TV · Channel Programming</span>
    <h2>Beyond After Dark expanded with 90s classic horror.</h2>
    <p>Season 1 of <em>Are You Afraid of the Dark?</em> (all 13 classic episodes) has been added to the Beyond After Dark live stream rotation alongside <em>Goosebumps</em>, <em>Ghost Stories</em>, and a curated selection of <em>The Haunting Hour</em>.</p>
    <div class="progress-grid">
      <article class="progress-card complete"><span>AVAILABLE</span><h3>Are You Afraid of the Dark? S1</h3><p>Full integration of the Midnight Society's classic Season 1 archive files into the 24/7 EPG and stream lineup.</p></article>
      <article class="progress-card complete"><span>AVAILABLE</span><h3>Balanced Curation</h3><p>The Haunting Hour catalog has been scaled back to a curated 12-episode highlight block for a more varied late-night rotation.</p></article>
    </div>
  </section>

  <!-- BIT 3.0 Archive Content: Jaguar -->
  <section class="bos-section jaguar-release" id="jaguar">
    <div class="jaguar-release-copy">
      <span class="bos-kicker">Jaguar Runtime · Model-Neutral AI</span>
      <h2>One interface. Any model.</h2>
      <p>Jaguar Runtime routes prompts across local and cloud AI providers through a model-neutral architecture. Users can select third-party model families such as Gemma (Google), Qwen (Alibaba), Llama (Meta), DeepSeek, and Phi (Microsoft) with prompt suggestions and simulation routing.</p>
      <div class="bos-actions">
        <a class="bos-btn" href="<?=e(beyond_url('ai/'))?>">Explore Jaguar Runtime</a>
        <a class="bos-btn secondary" href="<?=e(beyond_url('ai/chat.php'))?>">Open Jaguar chat</a>
      </div>
    </div>
    <div class="jaguar-release-art"><img src="<?=e(beyond_url('ai/assets/jaguar-runner.jpg'))?>" alt="The cybernetic Jaguar visual identity moving through a digital landscape"></div>
  </section>

  <!-- BIT 3.0 Archive Content: Progress -->
  <section class="bos-section jaguar-progress" aria-labelledby="jaguar-progress-title">
    <span class="bos-kicker">BIT 3.0 Architecture</span>
    <h2 id="jaguar-progress-title">What’s new in BIT 3.0</h2>
    <div class="progress-grid">
      <article class="progress-card complete"><span>AVAILABLE</span><h3>Model-Neutral Runtime</h3><p>Prompt routing across independent model families including Gemma, Qwen, Llama, DeepSeek, and Phi with provider abstraction.</p></article>
      <article class="progress-card complete"><span>AVAILABLE</span><h3>3D Glassmorphism UI</h3><p>Glossy squircle CTAs with top highlight sheen and extruded depth shadow across BIT homepage, navigation docks, and app actions.</p></article>
      <article class="progress-card complete"><span>AVAILABLE</span><h3>Daily Breath 1.2</h3><p>Settings-driven faith tradition selection (Bible, Tanakh, Quran) and auto-filtered TV programming matching user faith preferences.</p></article>
      <article class="progress-card active"><span>PREVIEW</span><h3>Build Mode</h3><p>Explore software ideas, plan an experience, and ask coding guidance via Jaguar Runtime.</p></article>
      <article class="progress-card active"><span>APPLE APP PREVIEW</span><h3>Beyond-1 Draw Studio</h3><p>Native v0.5 preview with Apple Pencil sketching, undo/redo, and transparent PNG exports for the tattoo editor.</p></article>
      <article class="progress-card complete"><span>VALIDATED</span><h3>BIT OS Core v0.2</h3><p>Published UEFI ISO and USB downloads, Windows USB setup wizard, and SHA-256 verification manifest.</p></article>
    </div>
    <aside class="jaguar-note"><strong>BIT 3.0 Milestone</strong><p>BIT 3.0 brings model-neutral AI, 3D UI styling, and Settings-driven sacred text preferences across Web, Android, and iOS.</p></aside>
  </section>

  <!-- BIT 3.0 Archive Content: Core v0.2 -->
  <section class="bos-section core-release" id="core-v02" aria-labelledby="core-v02-title">
    <span class="bos-kicker">BIT OS Core · v0.2 test candidate</span>
    <h2 id="core-v02-title">From UEFI installer to Core dashboard.</h2>
    <p class="core-release-intro">Core v0.2 now has published ISO and USB downloads, a Windows USB setup wizard, and a matching SHA-256 manifest. The installation paths were exercised end to end in a disposable QEMU virtual machine.</p>
    <div class="progress-grid">
      <article class="progress-card complete"><span>VALIDATED</span><h3>ISO and USB installs</h3><p>UEFI ISO and USB media both completed selected-partition and whole-disk installations on disposable QEMU disks.</p></article>
      <article class="progress-card complete"><span>VALIDATED</span><h3>Boot without installer media</h3><p>All four installed-disk combinations restarted without the ISO or USB attached and reached the Core dashboard.</p></article>
      <article class="progress-card complete"><span>AVAILABLE</span><h3>Windows USB wizard</h3><p>The wizard verifies the compressed USB image against its SHA-256 checksum, expands it, and prepares the raw image for USB writing.</p></article>
    </div>
    <aside class="core-release-note"><strong>Validation scope</strong><p>These results come from QEMU software emulation with UEFI firmware. Physical hardware compatibility and Secure Boot were not validated. Core v0.2 remains a test candidate.</p></aside>
    <div class="bos-actions"><a class="bos-btn" href="https://os.beyondimagination.co.technology/#core-downloads">Get Core v0.2 downloads and checksums</a></div>
    <aside class="core-release-note"><strong>Also in development: Home v0.1</strong><p>Home adds a graphical desktop, Files, Notes, and app launchers. It remains a development candidate with installation and hardware acceptance work outstanding.</p></aside>
  </section>

  <!-- BIT 3.0 Archive Content: Apps -->
  <section class="bos-section" id="apps">
    <span class="bos-kicker">App updates · September 2026</span>
    <h2>Apps moving forward</h2>
    <p>More ways to read, reflect, learn, and create across web and native experiences.</p>
    <div class="bos-grid">
      <?=whats_new_card('DailyBreath Web','Daily readings, reflection, breathing practices, recovery challenges, and faith journeys come together in the installable web app.','dailybreath/','Open DailyBreath','WEB')?>
      <?=whats_new_card('DailyBreath guided video workflow','A new 9:16 Remotion practice turns JSON-configured breathing cues into a dated MP4, with the existing Daily Studio daily cron and a latest-video manifest. Production Node.js dependencies and cron setup are still required before daily videos are generated.','dailybreath/','Explore DailyBreath','AUTOMATION · SETUP REQUIRED')?>
      <?=whats_new_card('DailyBreath for iOS 2.4','Approved and live on the Apple App Store for iPhone and iPad with multilingual Bible, Tanakh, and Quran offline libraries, Daily Breath TV, somatic breathwork, and private journaling.','https://apps.apple.com/app/id6796850352','Download on App Store','LIVE ON APP STORE')?>
      <?=whats_new_card('Beyond Tattoo 1.2','Browse released stencil drops, preview the available artwork, and download the files included with each drop. The native companion adds healing milestones and nearby Canadian studios.','beyond-tattoo/','Explore Beyond Tattoo','WEB + NATIVE UPDATE')?>
    </div>
  </section>

  <!-- BIT 3.0 Archive Content: Projects -->
  <section class="bos-section" id="projects">
    <span class="bos-kicker">Creator updates</span>
    <h2>From sketch to studio</h2>
    <p>New tattoo workflows and connected storefront tools help creators prepare and share their work.</p>
    <div class="bos-grid">
      <?=whats_new_card('Tattoo Stencil Editor','Bring a sketch into the stencil workflow, including transparent PNG artwork exported from the Beyond-1 native Draw Studio preview.','beyond-tattoo/stencil-editor.php','Open Stencil Editor','CREATIVE TOOL')?>
      <?=whats_new_card('Studio consent tools','Download the tattoo procedure consent form. Studios can also send private signing links and manage completed consent records through their dashboard.','beyond-tattoo/downloads/tattoo-procedure-consent-bc.pdf','View consent form (PDF)','STUDIO UPDATE')?>
      <?=whats_new_card('Beyond Marketplace + Sell','Discover products and connect listings, checkout, digital fulfillment, and seller tools in the creator storefront.','beyond-market/','Open Marketplace','WEB')?>
    </div>
  </section>

  <!-- BIT 3.0 Archive Content: Foundation -->
  <section class="bos-section release-foundation">
    <span class="bos-kicker">Also included</span>
    <h2>The foundation stays intact</h2>
    <p>Academy pathways, assessments, public certificate verification, and Beyond ID achievements remain part of Beyond OS.</p>
    <div class="bos-actions">
      <a class="bos-btn secondary" href="<?=e(beyond_url('academy/'))?>">Open Academy</a>
      <a class="bos-btn secondary" href="<?=e(beyond_url('academy/verify.php'))?>">Verify a certificate</a>
    </div>
  </section>
</main>

<style>
.whats-new-hero h1{max-width:920px;color:#fff}
.whats-new-hero p{color:#c9c4d9}
.whats-new-hero .bos-kicker{color:#d7c7ff}
.jaguar-release-copy{color:#f7f7ff}
.jaguar-release-copy h2{color:#fff}
.jaguar-release-copy p{color:#c9c4d9}
.jaguar-release-copy .bos-kicker{color:#d7c7ff}
.release-card{display:flex;flex-direction:column;min-width:0;padding:26px;border:1px solid var(--line);border-radius:20px;background:var(--panel)}.release-status{color:var(--accent-soft);font-size:11px;font-weight:850;letter-spacing:.08em}.release-card h3{margin:16px 0 9px;font-size:23px;line-height:1.2;letter-spacing:-.025em}.release-card p{margin:0 0 24px;color:var(--muted);line-height:1.7}.release-card>a{margin-top:auto;color:var(--accent-soft);font-weight:800;text-underline-offset:4px}.whats-new-main a:focus-visible{outline:3px solid var(--accent-soft);outline-offset:5px}.whats-new-main .jaguar-release>*,.whats-new-main .progress-card{min-width:0}.whats-new-main .core-release-note strong{color:var(--accent-soft)}
.whats-new-main{width:min(1240px,calc(100% - 28px))}.whats-new-hero{background:radial-gradient(circle at 85% 10%,rgba(155,73,255,.32),transparent 28%),radial-gradient(circle at 72% 85%,rgba(242,70,157,.22),transparent 32%),linear-gradient(135deg,#0a1024,#251044 58%,#121322)}.whats-new-main .bos-section{scroll-margin-top:88px}.jaguar-release{display:grid;grid-template-columns:1.05fr .95fr;gap:18px;align-items:stretch}.jaguar-release-copy{padding:clamp(28px,5vw,55px);border:1px solid rgba(192,108,255,.42);border-radius:26px;background:radial-gradient(circle at 100% 0,rgba(224,80,255,.18),transparent 34%),linear-gradient(140deg,rgba(31,20,66,.96),rgba(10,12,31,.98))}.jaguar-release-copy h2{max-width:650px;margin:14px 0;font-size:clamp(38px,5vw,68px);line-height:.94;letter-spacing:-.06em}.jaguar-release-art{min-height:430px;overflow:hidden;border:1px solid rgba(192,108,255,.42);border-radius:26px;background:#090711}.jaguar-release-art img{display:block;width:100%;height:100%;object-fit:cover}.jaguar-progress>h2{margin-bottom:28px}.progress-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}.progress-card{min-height:220px;padding:24px;border:1px solid var(--line);border-radius:20px;background:var(--panel)}.progress-card span{display:inline-flex;padding:6px 9px;border-radius:999px;font-size:9px;font-weight:950;letter-spacing:.12em}.progress-card.complete span{color:#8ff0ae;background:rgba(81,219,120,.13)}.progress-card.active span{color:#dfb2ff;background:rgba(174,92,255,.14)}.progress-card.next span{color:#ffd98c;background:rgba(255,191,50,.13)}.progress-card h3{margin:22px 0 9px;font-size:22px}.progress-card p{margin:0;color:var(--muted);font-size:13px;line-height:1.65}.jaguar-note{display:grid;grid-template-columns:auto 1fr;gap:22px;align-items:center;margin-top:14px;padding:22px 24px;border:1px solid rgba(255,191,50,.3);border-radius:18px;background:rgba(255,191,50,.06)}.jaguar-note strong{color:#ffd98c}.jaguar-note p{margin:0;color:var(--muted);line-height:1.55}.release-foundation{padding:clamp(24px,4vw,42px);border:1px solid var(--line);border-radius:24px;background:var(--panel)}
.core-release-intro{max-width:850px;color:var(--muted);font-size:16px;line-height:1.7}.core-release-note{display:grid;grid-template-columns:auto 1fr;gap:22px;align-items:center;margin-top:14px;padding:22px 24px;border:1px solid rgba(69,231,255,.28);border-radius:18px;background:rgba(69,231,255,.05)}.core-release-note strong{color:var(--blue)}.core-release-note p{margin:0;color:var(--muted);line-height:1.55}

/* Newsletter-specific additions */
.newsletter-announcement-pill{display:inline-flex;align-items:center;gap:10px;padding:7px 16px;border-radius:999px;background:rgba(81,219,120,.15);border:1px solid rgba(81,219,120,.35);color:#7ef0a2;font-size:11px;font-weight:900;letter-spacing:.08em;text-transform:uppercase;margin-bottom:18px}
.pill-dot{width:8px;height:8px;border-radius:50%;background:#51db78;box-shadow:0 0 10px #51db78}
.newsletter-meta-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin:28px 0 32px}
.newsletter-meta-item{padding:16px 18px;border:1px solid rgba(255,255,255,.12);border-radius:16px;background:rgba(12,16,36,.6);backdrop-filter:blur(8px)}
.newsletter-meta-item .meta-label{display:block;font-size:10px;font-weight:900;letter-spacing:.12em;color:var(--accent-soft);margin-bottom:6px}
.newsletter-meta-item strong{display:block;font-size:16px;color:#fff;margin-bottom:3px}
.newsletter-meta-item small{color:var(--muted);font-size:12px}

.newsletter-signup-box{display:grid;grid-template-columns:1.2fr .8fr;gap:24px;align-items:stretch;padding:clamp(26px,4vw,48px);border:1px solid rgba(139,92,246,.38);border-radius:26px;background:radial-gradient(circle at 100% 0,rgba(168,85,247,.16),transparent 40%),linear-gradient(135deg,#0e1329,#19153a 62%,#0f1224)}
.newsletter-signup-content h2{margin:10px 0 12px;font-size:clamp(28px,3.5vw,42px);line-height:1.08;color:#fff}
.newsletter-signup-content p{color:#c9c4d9;font-size:15px;line-height:1.65;margin:0 0 20px}
.newsletter-form-fields{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:12px}
.newsletter-input{flex:1 1 200px;min-height:48px;padding:0 16px;border-radius:12px;border:1px solid rgba(255,255,255,.2);background:rgba(7,9,20,.72);color:#fff;font-size:14px}
.newsletter-input:focus{outline:2px solid var(--accent-soft);border-color:transparent}
.newsletter-submit-btn{cursor:pointer;min-height:48px;padding:0 24px;white-space:nowrap;font-size:13px}
.newsletter-disclaimer{font-size:12px!important;color:var(--muted)!important;margin:0!important;line-height:1.5!important}
.newsletter-feedback{padding:14px 18px;border-radius:14px;margin-bottom:18px;font-size:14px;line-height:1.5}
.newsletter-feedback.success{background:rgba(81,219,120,.14);border:1px solid rgba(81,219,120,.4);color:#8ff0ae}
.newsletter-feedback.error{background:rgba(255,87,87,.14);border:1px solid rgba(255,87,87,.4);color:#ff9e9e}

.newsletter-schedule-aside{padding:26px;border:1px solid rgba(255,255,255,.1);border-radius:20px;background:rgba(8,11,26,.65);display:flex;flex-direction:column;justify-content:center;gap:18px}
.newsletter-schedule-aside h3{margin:0 0 6px;font-size:18px;color:#fff;letter-spacing:-.01em}
.schedule-step{display:flex;gap:14px;align-items:flex-start}
.schedule-step-num{display:inline-grid;place-items:center;width:32px;height:32px;border-radius:10px;background:rgba(155,73,255,.25);border:1px solid rgba(155,73,255,.45);color:#d7c7ff;font-weight:900;font-size:12px;flex-shrink:0}
.schedule-step strong{display:block;font-size:14px;color:#fff;margin-bottom:2px}
.schedule-step p{margin:0;font-size:12px;color:var(--muted);line-height:1.5}

.archive-header{margin-top:20px}
.archive-banner{padding:clamp(26px,4vw,40px);border:1px solid rgba(255,255,255,.14);border-radius:24px;background:radial-gradient(circle at 10% 20%,rgba(69,231,255,.12),transparent 35%),linear-gradient(135deg,#0c1024,#151733 60%,#0c0f20)}
.archive-banner h2{margin:10px 0 12px;font-size:clamp(28px,3.8vw,46px);letter-spacing:-.03em;color:#fff}
.archive-banner p{max-width:850px;color:var(--muted);font-size:16px;line-height:1.7;margin:0 0 20px}

/* ==========================================================================
   LIGHT THEME CONTRAST & LEGIBILITY OVERRIDES
   ========================================================================== */
html[data-theme="light"] .whats-new-hero{
  background:radial-gradient(circle at 85% 10%,rgba(139,92,246,0.12),transparent 32%),radial-gradient(circle at 72% 85%,rgba(233,68,159,0.08),transparent 35%),linear-gradient(135deg,#ffffff,#f7f9fd 65%,#eef3fb) !important;
  border:1px solid #d4dae8 !important;
  box-shadow:0 16px 45px rgba(25,40,75,0.06) !important;
  color:#171a26 !important;
}
html[data-theme="light"] .whats-new-hero h1{
  color:#0d1221 !important;
  text-shadow:none !important;
}
html[data-theme="light"] .whats-new-hero p{
  color:#333d52 !important;
}
html[data-theme="light"] .whats-new-hero .bos-kicker{
  color:#5544b8 !important;
}
html[data-theme="light"] .newsletter-announcement-pill{
  background:#e6f7ec !important;
  border:1px solid #57bb88 !important;
  color:#0b6132 !important;
  box-shadow:0 2px 8px rgba(11,97,50,0.08) !important;
}
html[data-theme="light"] .newsletter-announcement-pill .pill-dot{
  background:#0f7a3f !important;
  box-shadow:0 0 8px rgba(15,122,63,0.6) !important;
}
html[data-theme="light"] .newsletter-meta-item{
  background:#ffffff !important;
  border:1px solid #d6dce8 !important;
  box-shadow:0 6px 18px rgba(20,30,60,0.05) !important;
}
html[data-theme="light"] .newsletter-meta-item .meta-label{
  color:#5044b5 !important;
}
html[data-theme="light"] .newsletter-meta-item strong{
  color:#0d1221 !important;
}
html[data-theme="light"] .newsletter-meta-item small{
  color:#4b556b !important;
  font-weight:600 !important;
}

/* Light Theme: Progress Cards & Badges */
html[data-theme="light"] .progress-card{
  background:#ffffff !important;
  border:1px solid #d8dce7 !important;
  box-shadow:0 8px 24px rgba(20,30,60,0.04) !important;
}
html[data-theme="light"] .progress-card h3{
  color:#0d1221 !important;
}
html[data-theme="light"] .progress-card p{
  color:#475166 !important;
}
html[data-theme="light"] .progress-card span{
  color:#3730a3 !important;
  background:#eef2ff !important;
}
html[data-theme="light"] .progress-card.active span{
  color:#6b21a8 !important;
  background:#f3e8ff !important;
}
html[data-theme="light"] .progress-card.complete span{
  color:#14532d !important;
  background:#dcfce7 !important;
}
html[data-theme="light"] .progress-card.next span{
  color:#854d0e !important;
  background:#fef9c3 !important;
}

/* Light Theme: Section Headers & Kickers */
html[data-theme="light"] .bos-section h2{
  color:#0d1221 !important;
}
html[data-theme="light"] .bos-section > p{
  color:#333d52 !important;
}
html[data-theme="light"] .bos-kicker{
  color:#5544b8 !important;
}

/* Light Theme: Newsletter Signup */
html[data-theme="light"] .newsletter-signup-box{
  background:linear-gradient(135deg,#f2edfe,#f7f9ff 60%,#ecf1f8) !important;
  border:1px solid rgba(139,92,246,0.35) !important;
  box-shadow:0 20px 50px rgba(60,50,110,0.08) !important;
}
html[data-theme="light"] .newsletter-signup-content h2{
  color:#0d1221 !important;
}
html[data-theme="light"] .newsletter-signup-content p{
  color:#333d52 !important;
}
html[data-theme="light"] .newsletter-input{
  background:#ffffff !important;
  color:#0d1221 !important;
  border:1px solid #c7d0e3 !important;
  box-shadow:inset 0 1px 3px rgba(0,0,0,0.04) !important;
}
html[data-theme="light"] .newsletter-input::placeholder{
  color:#7a8599 !important;
}
html[data-theme="light"] .newsletter-input:focus{
  border-color:#5968db !important;
  outline:2px solid rgba(89,104,219,0.35) !important;
}
html[data-theme="light"] .newsletter-disclaimer{
  color:#555f75 !important;
}
html[data-theme="light"] .newsletter-schedule-aside{
  background:#ffffff !important;
  border:1px solid #d8dce7 !important;
  box-shadow:0 10px 30px rgba(20,30,60,0.05) !important;
}
html[data-theme="light"] .newsletter-schedule-aside h3{
  color:#0d1221 !important;
}
html[data-theme="light"] .schedule-step-num{
  background:#eef2ff !important;
  border:1px solid #c7d2fe !important;
  color:#3730a3 !important;
}
html[data-theme="light"] .schedule-step strong{
  color:#0d1221 !important;
}
html[data-theme="light"] .schedule-step p{
  color:#475166 !important;
}

/* Light Theme: Archive Banner */
html[data-theme="light"] .archive-banner{
  background:linear-gradient(135deg,#eef4fd,#f7f9fd 60%,#eaf0fa) !important;
  border:1px solid #d2dbe8 !important;
  box-shadow:0 16px 40px rgba(25,45,80,0.06) !important;
}
html[data-theme="light"] .archive-banner h2{
  color:#0d1221 !important;
}
html[data-theme="light"] .archive-banner p{
  color:#333d52 !important;
}
html[data-theme="light"] .archive-banner .bos-kicker{
  color:#4338ca !important;
}

/* Light Theme: Jaguar Release Card */
html[data-theme="light"] .jaguar-release-copy{
  background:linear-gradient(140deg,#f5efff,#faf7ff 70%,#edf2fa) !important;
  border:1px solid rgba(168,85,247,0.35) !important;
  box-shadow:0 18px 45px rgba(100,50,160,0.07) !important;
  color:#0d1221 !important;
}
html[data-theme="light"] .jaguar-release-copy h2{
  color:#0d1221 !important;
}
html[data-theme="light"] .jaguar-release-copy p{
  color:#333d52 !important;
}
html[data-theme="light"] .jaguar-release-copy .bos-kicker{
  color:#6b21a8 !important;
}
html[data-theme="light"] .jaguar-release-art{
  border-color:rgba(168,85,247,0.35) !important;
}
html[data-theme="light"] .jaguar-note{
  background:#fffbeb !important;
  border:1px solid #fde68a !important;
}
html[data-theme="light"] .jaguar-note strong{
  color:#92400e !important;
}
html[data-theme="light"] .jaguar-note p{
  color:#4b5269 !important;
}

/* Light Theme: Core Candidate & Foundation */
html[data-theme="light"] .core-release-intro{
  color:#333d52 !important;
}
html[data-theme="light"] .core-release-note{
  background:#f0f9ff !important;
  border:1px solid #bae6fd !important;
}
html[data-theme="light"] .core-release-note strong{
  color:#0369a1 !important;
}
html[data-theme="light"] .core-release-note p{
  color:#475166 !important;
}
html[data-theme="light"] .release-foundation{
  background:#ffffff !important;
  border:1px solid #d8dce7 !important;
}
html[data-theme="light"] .release-foundation h2{
  color:#0d1221 !important;
}
html[data-theme="light"] .release-foundation p{
  color:#333d52 !important;
}

/* Light Theme: Release Cards & App Blocks */
html[data-theme="light"] .release-card{
  background:#ffffff !important;
  border:1px solid #d8dce7 !important;
  box-shadow:0 8px 24px rgba(20,30,60,0.04) !important;
}
html[data-theme="light"] .release-status{
  color:#4f46e5 !important;
}
html[data-theme="light"] .release-card h3{
  color:#0d1221 !important;
}
html[data-theme="light"] .release-card p{
  color:#475166 !important;
}
html[data-theme="light"] .release-card > a{
  color:#4338ca !important;
}

/* Light Theme: Buttons */
html[data-theme="light"] .bos-btn.secondary{
  background:#ffffff !important;
  border:1px solid #cbd4e6 !important;
  color:#1a2238 !important;
  box-shadow:0 4px 14px rgba(20,30,60,0.06) !important;
}
html[data-theme="light"] .bos-btn.secondary:hover{
  background:#f1f4fb !important;
  border-color:#5968db !important;
  color:#5968db !important;
}
html[data-theme="light"] .bos-legal-footer{
  color:#555f77 !important;
  border-top-color:#d8dce7 !important;
}
html[data-theme="light"] .app-legal-links a{
  color:#404961 !important;
}

@media(max-width:980px){
  .newsletter-meta-grid{grid-template-columns:repeat(2,1fr)}
  .newsletter-signup-box{grid-template-columns:1fr}
}
@media(max-width:900px){.jaguar-release{grid-template-columns:1fr}.jaguar-release-art{min-height:340px}.progress-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:560px){
  .whats-new-main{width:min(100% - 18px,1240px)}
  .whats-new-hero{padding:30px 18px}
  .whats-new-main .bos-actions{display:grid;grid-template-columns:1fr}
  .whats-new-main .bos-btn{width:100%}
  .progress-grid{grid-template-columns:1fr}
  .jaguar-note{grid-template-columns:1fr}
  .core-release-note{grid-template-columns:1fr}
  .jaguar-release-art{min-height:270px}
  .newsletter-meta-grid{grid-template-columns:1fr}
  .newsletter-form-fields{flex-direction:column}
  .newsletter-submit-btn{width:100%}
}
</style>
<footer class="bos-legal-footer">
  <span>Beyond OS · Beyond Imagination Technology</span>
  <nav class="app-legal-links" aria-label="Beyond OS legal information">
    <a href="<?=e(beyond_url('beyond-id/auth/privacy.php'))?>">Privacy</a>
    <a href="<?=e(beyond_url('beyond-id/auth/terms.php'))?>">Terms</a>
    <a href="<?=e(beyond_url('contact.php'))?>">Contact</a>
  </nav>
</footer>
<style>
.bos-legal-footer{width:min(1180px,calc(100% - 32px));margin:32px auto 0;padding:20px 0 calc(20px + env(safe-area-inset-bottom));border-top:1px solid var(--bos-line,#2a3148);display:flex;align-items:center;justify-content:space-between;gap:16px;color:var(--bos-muted,#9da6be);font:700 12px/1.4 Inter,system-ui,sans-serif}.app-legal-links{display:flex;gap:16px;flex-wrap:wrap}.app-legal-links a{color:inherit;text-decoration:none}.app-legal-links a:hover,.app-legal-links a:focus-visible{text-decoration:underline}@media(max-width:560px){.bos-legal-footer{width:min(100% - 22px,1180px);align-items:flex-start;flex-direction:column}.app-legal-links a{min-height:28px;display:inline-flex;align-items:center}}
</style>
<script src="<?=e(beyond_url('assets/js/pwa-install.js'))?>" defer></script>
<script src="<?=e(beyond_url('assets/js/visitor-analytics.js'))?>" defer></script>
</body>
</html>
