<?php
declare(strict_types=1);

$layoutFile = dirname(__DIR__, 3) . '/lib/core/includes/app-layout.php';
if (!is_file($layoutFile)) $layoutFile = dirname(__DIR__) . '/includes/app-layout.php';
if (is_file($layoutFile)) require_once $layoutFile;

$certFile = dirname(__DIR__, 3) . '/lib/core/includes/academy-certificates.php';
if (!is_file($certFile)) $certFile = dirname(__DIR__) . '/includes/academy-certificates.php';
if (is_file($certFile)) require_once $certFile;

$wallet = beyond_nav_bootstrap('Beyond Academy');

// Check user login status for learner dashboard prompt
$isLoggedIn = !empty($_SESSION['user_id']);
$userStats = null;
if ($isLoggedIn && function_exists('academy_progress')) {
    $userId = (int)$_SESSION['user_id'];
    $courses = academy_courses();
    $completedCount = 0;
    $certCount = 0;
    foreach ($courses as $slug => $c) {
        $p = academy_progress($userId, $slug);
        $completedCount += (int)($p['completed'] ?? 0);
        if (!empty($p['credential'])) $certCount++;
    }
    $userStats = [
        'lessons' => $completedCount,
        'certificates' => $certCount,
        'badges' => function_exists('academy_badges') ? count(academy_badges($userId)) : 0
    ];
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
  <meta name="theme-color" content="#11152b">
  <title>Beyond Academy | Beyond OS</title>
  <meta name="description" content="Verified certificate pathways, university entrance prep, and interactive learning across Beyond OS.">
  <link rel="canonical" href="https://beyondimagination.co.technology/academy/">
  <meta property="og:site_name" content="Beyond Academy">
  <meta property="og:type" content="website">
  <meta property="og:title" content="Beyond Academy | Beyond OS">
  <meta property="og:description" content="Verified certificate pathways, university entrance prep, and interactive learning across Beyond OS.">
  <meta property="og:url" content="https://beyondimagination.co.technology/academy/">
  <meta property="og:image" content="https://beyondimagination.co.technology/assets/icons/app-store/beyond-imagination.jpg">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:site" content="@beyondimaginationtech">
  <meta name="twitter:title" content="Beyond Academy | Beyond OS">
  <meta name="twitter:description" content="Verified certificate pathways, university entrance prep, and interactive learning across Beyond OS.">
  <meta name="twitter:image" content="https://beyondimagination.co.technology/assets/icons/app-store/beyond-imagination.jpg">
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@type": "EducationalOrganization",
    "name": "Beyond Academy",
    "url": "https://beyondimagination.co.technology/academy/",
    "description": "Verified certificate pathways, university entrance prep, and interactive learning across Beyond OS.",
    "parentOrganization": {
      "@type": "Organization",
      "name": "Beyond Imagination Technology",
      "url": "https://beyondimagination.co.technology/"
    }
  }
  </script>
  <link rel="stylesheet" href="<?=e(beyond_url('assets/css/bos-21.css?v=20261022-5'))?>">
  <link rel="stylesheet" href="<?=e(beyond_url('assets/css/bit-3d-glass.css?v=20261102-1'))?>">
  <link rel="stylesheet" href="<?=e(beyond_url('assets/css/academy-certificates.css?v=20261102-1'))?>">
</head>
<body class="bos-page">
<main class="bos-main academy-main">

  <!-- Hero Section -->
  <header class="bos-hero academy-hero-lead" id="top">
    <div class="academy-hero-lead__badge">
      <span class="bos-kicker">Beyond Academy · Knowledge Campus</span>
      <?php if ($userStats): ?>
        <a class="academy-user-pill" href="<?=e(beyond_url('academy/dashboard.php'))?>">
          <span class="pill-dot"></span>
          <span>My Progress: <b><?=$userStats['lessons']?>/15</b> lessons · <b><?=$userStats['certificates']?></b> certs</span>
        </a>
      <?php else: ?>
        <a class="academy-user-pill" href="<?=e(beyond_url('beyond-id/auth/login.php?app=academy'))?>">
          <span>Sign in with <b>Beyond ID</b> to save credentials</span>
        </a>
      <?php endif; ?>
    </div>
    <h1>Learn with purpose.<br>Prove real skills.</h1>
    <p>Beyond Academy brings together verified skill certification pathways, university entrance mathematics, language immersion, space exploration, and developer education — backed by public Beyond ID cryptographic certificates.</p>
    <div class="academy-hero-metrics">
      <div class="academy-metric-chip">
        <strong>3</strong>
        <span>Verified Pathways</span>
      </div>
      <div class="academy-metric-chip">
        <strong>6</strong>
        <span>Subject Campuses</span>
      </div>
      <div class="academy-metric-chip">
        <strong>80%+</strong>
        <span>Assessment Pass Rate</span>
      </div>
      <div class="academy-metric-chip">
        <strong>BVC</strong>
        <span>Beyond ID Verification</span>
      </div>
    </div>
    <div class="bos-actions">
      <a class="bos-btn" href="#certificates">Explore Certificate Pathways ↓</a>
      <a class="bos-btn secondary" href="<?=e(beyond_url('academy/dashboard.php'))?>">Learner Dashboard</a>
      <a class="bos-btn secondary" href="<?=e(beyond_url('academy/verify.php'))?>">Verify Credential ↗</a>
    </div>
  </header>

  <!-- Section 1: Certificate Pathways -->
  <section class="bos-section" id="certificates" aria-labelledby="cert-title">
    <div class="bos-section-head">
      <span class="bos-kicker">Verified Skill Certification</span>
      <h2 id="cert-title">Three pathways. Verifiable proof of mastery.</h2>
      <p>Every pathway is self-paced with guided instruction, interactive browser labs, automated knowledge checks, a scored final assessment (80%+ required), and a publicly verifiable Beyond ID certificate.</p>
    </div>

    <div class="bos-grid academy-pathway-grid">
      <article class="pathway-showcase-card" style="--card-accent:#51db78">
        <div class="pathway-card-top">
          <span class="pathway-icon" aria-hidden="true">∑</span>
          <span class="pathway-badge">Foundations</span>
        </div>
        <h3>Essential Math</h3>
        <p>Master everyday numbers, percentages, fractions, unit measurement, geometric reasoning, and step-by-step problem decomposition.</p>
        <ul class="pathway-skills">
          <li>5 interactive lessons</li>
          <li>Practice calculators</li>
          <li>Scored assessment</li>
        </ul>
        <div class="pathway-card-action">
          <a class="bos-btn" href="<?=e(beyond_url('academy/pathway.php?course=essential-math'))?>">Start Math Pathway →</a>
        </div>
      </article>

      <article class="pathway-showcase-card" style="--card-accent:#448cff">
        <div class="pathway-card-top">
          <span class="pathway-icon" aria-hidden="true">&lt;/&gt;</span>
          <span class="pathway-badge">Developer</span>
        </div>
        <h3>Web Development Foundations</h3>
        <p>Build accessible, responsive web interfaces with semantic HTML5, modern CSS Grid/Flexbox, DOM events, and safe developer security habits.</p>
        <ul class="pathway-skills">
          <li>5 lessons + live sandbox</li>
          <li>Landing page capstone</li>
          <li>Beyond ID badge</li>
        </ul>
        <div class="pathway-card-action">
          <a class="bos-btn" href="<?=e(beyond_url('academy/pathway.php?course=web-development-foundations'))?>">Start Web Pathway →</a>
        </div>
      </article>

      <article class="pathway-showcase-card" style="--card-accent:#ffbf32">
        <div class="pathway-card-top">
          <span class="pathway-icon" aria-hidden="true">$</span>
          <span class="pathway-badge">Practical Life</span>
        </div>
        <h3>Personal Finance Foundations</h3>
        <p>Practical personal finance: needs vs. wants budgeting, compound savings, interest calculation, debt management, and fraud protection.</p>
        <ul class="pathway-skills">
          <li>5 decision-driven lessons</li>
          <li>Budgeting simulator</li>
          <li>Scored assessment</li>
        </ul>
        <div class="pathway-card-action">
          <a class="bos-btn" href="<?=e(beyond_url('academy/pathway.php?course=personal-finance-foundations'))?>">Start Finance Pathway →</a>
        </div>
      </article>
    </div>
  </section>

  <!-- Section 2: Dedicated Subject Academies -->
  <section class="bos-section" id="academies" aria-labelledby="academies-title">
    <div class="bos-section-head">
      <span class="bos-kicker">Connected Learning Campuses</span>
      <h2 id="academies-title">Explore Specialized Academies</h2>
      <p>Immersive interactive learning environments spanning university STEM, language fluency, history, theology, and developer engineering.</p>
    </div>

    <div class="bos-grid academy-campus-grid">
      <?=bos_app_card('Beyond Math Academy','Calculus I/II, Discrete Math, Linear Algebra, and BC University Entrance (MPT) prep with live visual graphers.','beyond-math/academy.php','BM','Open Math Academy','beyond-math/assets/img/beyond-math-logo.webp')?>
      <?=bos_app_card('Beyond Coding School','Web architecture, Rust desktop apps, game engines, and Jaguar Runtime Adapter engineering.','coding-school/','CODE','Open Coding School','@atom')?>
      <?=bos_app_card('Beyond French Academy','Daily audio lessons, four-language tutor guides (French, Patois, Kreyòl, Spanish), and conversation challenges.','beyond-french/academy.php','BF','Open French Academy','assets/icons/app-store/beyond-french.jpg')?>
      <?=bos_app_card('Beyond Space Academy','50 narrated astronomy lessons, interactive orbital mission labs, saved progress, and module exams.','beyond-space/academy.php','BS','Open Space Academy','assets/icons/app-store/beyond-space.jpg')?>
      <?=bos_app_card('Beyond Ancient Academy','World archaeology, primary source analysis, ancient Nile and Mediterranean civilizations, and artifact labs.','beyond-ancient/academy.php','BA','Open Ancient Academy','assets/icons/app-store/beyond-ancient.jpg')?>
      <?=bos_app_card('DailyBreath Scripture Academy','Multi-tradition wisdom pathways (Bible, Tanakh, Quran) featuring narrated lessons and reflective checks.','dailybreath/academy.php','DB','Open Academy','assets/icons/app-store/daily-breath.jpg')?>
    </div>
  </section>

  <!-- Section 3: Beyond-1 Workspace + Developer AI Bridge -->
  <section class="academy-workspace-feature" aria-labelledby="workspace-bridge-title">
    <div class="academy-workspace-feature__content">
      <span class="bos-kicker">Desktop &amp; AI Integration</span>
      <h2 id="workspace-bridge-title">Code along with Beyond-1 Workspace &amp; Jaguar Runtime</h2>
      <p>Take your coding lessons straight into production. Use the <strong>Beyond-1 Workspace</strong> desktop IDE to edit project code, manage files, and route AI prompts through the <strong>Jaguar Runtime Adapter</strong> to your local GPU (`:8088`), Ollama, or Cloud AI.</p>
      <div class="bos-actions">
        <a class="bos-btn" href="<?=e(beyond_url('ai/'))?>">Explore Jaguar Runtime →</a>
        <a class="bos-btn secondary" href="<?=e(beyond_url('releases/jaguar-workspace/Beyond-1_Workspace_1.0.0_x64-setup.exe'))?>" download>Download Windows Setup (.exe) ⤓</a>
      </div>
    </div>
    <div class="academy-workspace-feature__callout">
      <div class="code-pill">
        <span class="dot green"></span>
        <span class="dot amber"></span>
        <span class="dot purple"></span>
        <code>beyond-1 --runtime jaguar</code>
      </div>
      <div class="feature-bullets">
        <div><strong>Monaco Editor</strong><small>Multi-tab syntax highlighting &amp; file explorer</small></div>
        <div><strong>Integrated Shell</strong><small>Run compiler tests &amp; scripts inside IDE</small></div>
        <div><strong>Jaguar Adapter</strong><small>Explain, Build, and Code modes with LoRA</small></div>
      </div>
    </div>
  </section>

  <!-- Section 4: Operating System Distribution -->
  <section class="bos-section" id="os-distribution" aria-labelledby="os-title">
    <div class="bos-section-head">
      <span class="bos-kicker">Beyond OS Edition</span>
      <h2 id="os-title">Beyond Academy OS</h2>
      <p>A dedicated, distraction-free educational operating system environment built for students, schools, and self-learners.</p>
    </div>

    <div class="bos-card academy-os-card">
      <div class="bos-card-icon" style="background:rgba(255,209,107,.15);color:#ffd16b">🎓</div>
      <div style="flex:1">
        <strong>academyOS · Dedicated Learning System</strong>
        <p>Includes preloaded offline mathematics visualizers, language practice labs, coding sandboxes, and offline encyclopedias.</p>
      </div>
      <div class="bos-card-actions" style="display:flex;gap:8px;flex-wrap:wrap">
        <a class="bos-btn secondary" href="/releases/academy/0.1/academyOS.exe" download style="font-size:12px;min-height:38px;padding:0 14px">Windows Wizard (.exe) ⤓</a>
        <a class="bos-btn secondary" href="/os/#academy" style="font-size:12px;min-height:38px;padding:0 14px">OS Details →</a>
      </div>
    </div>
  </section>

  <!-- Section 5: Verification & Integrity Banner -->
  <section class="bos-hero academy-closing-banner">
    <span class="bos-kicker">Cryptographic Proof &amp; Beyond ID</span>
    <h2>Verifiable skills. Permanent recognition.</h2>
    <p>Every certificate issued by Beyond Academy carries a unique Credential ID (`BVC-XXXXXX...`) queryable via our public registry. Connect with potential collaborators, employers, and peers with confidence.</p>
    <div class="bos-actions">
      <a class="bos-btn" href="<?=e(beyond_url('academy/dashboard.php'))?>">Go to My Dashboard</a>
      <a class="bos-btn secondary" href="<?=e(beyond_url('academy/verify.php'))?>">Verify an Issued Certificate</a>
      <a class="bos-btn secondary" href="<?=e(beyond_url('beyond-id/dashboard/'))?>">Beyond ID Account</a>
    </div>
    <p class="academy-disclaimer"><strong>Notice:</strong> Beyond-issued skills certificates confirm course completion and assessment performance. They represent mastery within Beyond OS and do not substitute for government-accredited degrees or regulated licenses.</p>
  </section>

</main>

<style>
.academy-main{width:min(1240px,calc(100% - 28px))}
.academy-hero-lead{position:relative;overflow:hidden;padding:clamp(32px,6vw,72px);border:1px solid var(--line);border-radius:30px;background:radial-gradient(circle at 85% 15%,rgba(139,92,246,.25),transparent 32%),linear-gradient(135deg,var(--surface-deep),var(--surface-strong) 60%,color-mix(in srgb,var(--primary) 28%,var(--surface-deep)));box-shadow:0 24px 70px rgba(0,0,0,.32)}
.academy-hero-lead__badge{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:8px}
.academy-user-pill{display:inline-flex;align-items:center;gap:8px;padding:5px 12px;border-radius:999px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.14);color:var(--text);font-size:11.5px;text-decoration:none;transition:background .2s}
.academy-user-pill:hover{background:rgba(255,255,255,.12)}
.pill-dot{width:7px;height:7px;border-radius:50%;background:#83efa8;box-shadow:0 0 10px #83efa8}
.academy-hero-lead h1{max-width:800px;margin:14px 0;font-size:clamp(48px,7.5vw,88px);line-height:.92;letter-spacing:-.06em}
.academy-hero-lead p{max-width:760px;color:var(--muted);font-size:16px;line-height:1.6}

/* Hero Metrics Grid */
.academy-hero-metrics{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin:24px 0 28px}
.academy-metric-chip{padding:14px 16px;border-radius:16px;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.12);border-top:1.5px solid rgba(255,255,255,.32);backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);display:flex;flex-direction:column;gap:3px;transition:transform .22s ease,border-color .22s ease}
.academy-metric-chip:hover{transform:translateY(-2px);border-color:rgba(255,255,255,.28)}
.academy-metric-chip strong{font-size:22px;font-weight:900;letter-spacing:-.03em;color:#ffffff}
.academy-metric-chip span{font-size:11.5px;font-weight:600;color:var(--muted);line-height:1.35}
html[data-theme="light"] .academy-metric-chip{background:rgba(255,255,255,.85);border-color:rgba(30,40,75,.14);box-shadow:0 4px 16px rgba(30,41,59,.06)}
html[data-theme="light"] .academy-metric-chip strong{color:#0f172a}
html[data-theme="light"] .academy-metric-chip span{color:#475569}
@media(max-width:768px){.academy-hero-metrics{grid-template-columns:repeat(2,1fr)}}
@media(max-width:480px){.academy-hero-metrics{grid-template-columns:1fr}}

/* Pathway Showcase Cards */
.pathway-showcase-card{--card-accent:#8b5cf6;position:relative;display:flex;flex-direction:column;min-height:350px;padding:28px;border:1px solid var(--line);border-radius:24px;background:radial-gradient(circle at 90% 10%,color-mix(in srgb,var(--card-accent) 18%,transparent),transparent 40%),linear-gradient(160deg,var(--surface-strong),var(--surface-deep) 65%);box-shadow:0 14px 38px rgba(0,0,0,.2);transition:transform .22s ease,border-color .22s ease}
.pathway-showcase-card:hover{transform:translateY(-4px);border-color:var(--card-accent)}
.pathway-card-top{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:18px}
.pathway-icon{display:grid;width:52px;height:52px;place-items:center;border-radius:16px;background:color-mix(in srgb,var(--card-accent) 22%,transparent);color:var(--card-accent);font-size:22px;font-weight:900}
.pathway-badge{display:inline-block;padding:4px 10px;border-radius:999px;font-size:10px;font-weight:900;letter-spacing:.08em;text-transform:uppercase;background:rgba(255,255,255,.06);color:var(--muted);border:1px solid rgba(255,255,255,.1)}
.pathway-showcase-card h3{margin:0 0 10px;font-size:24px;letter-spacing:-.03em}
.pathway-showcase-card p{margin:0 0 18px;color:var(--muted);font-size:14px;line-height:1.55}
.pathway-skills{list-style:none;padding:0;margin:0 0 24px;display:flex;flex-direction:column;gap:6px}
.pathway-skills li{position:relative;padding-left:18px;color:color-mix(in srgb,var(--text) 82%,transparent);font-size:12.5px;font-weight:600}
.pathway-skills li::before{content:"✓";position:absolute;left:0;color:var(--card-accent);font-weight:900}
.pathway-card-action{margin-top:auto}
.pathway-card-action .bos-btn{width:100%}

/* Workspace Integration Section */
.academy-workspace-feature{display:grid;grid-template-columns:1.2fr .8fr;gap:32px;align-items:center;margin-top:46px;padding:clamp(26px,5vw,42px);border:1px solid rgba(139,92,246,.35);border-radius:26px;background:radial-gradient(circle at 80% 20%,rgba(115,89,238,.16),transparent 35%),linear-gradient(130deg,rgba(17,24,55,.9),rgba(10,13,30,.92))}
.academy-workspace-feature h2{margin:10px 0 12px;font-size:clamp(28px,3.8vw,42px);letter-spacing:-.04em}
.academy-workspace-feature p{margin:0 0 20px;color:var(--muted);line-height:1.6}
.academy-workspace-feature__callout{padding:24px;border:1px solid rgba(255,255,255,.12);border-radius:20px;background:rgba(4,6,18,.7);box-shadow:0 12px 30px rgba(0,0,0,.3)}
.code-pill{display:flex;align-items:center;gap:8px;padding:8px 12px;border-radius:10px;background:#0d1124;border:1px solid rgba(255,255,255,.08);margin-bottom:18px}
.code-pill .dot{width:8px;height:8px;border-radius:50%}
.code-pill .dot.green{background:#83efa8}
.code-pill .dot.amber{background:#f59e0b}
.code-pill .dot.purple{background:#a855f7}
.code-pill code{color:#c4b5fd;font-family:ui-monospace,Menlo,monospace;font-size:12px;font-weight:700}
.feature-bullets{display:grid;gap:12px}
.feature-bullets>div strong{display:block;color:var(--text);font-size:13px}
.feature-bullets>div small{display:block;color:var(--muted);font-size:11.5px;margin-top:2px}

/* OS Card */
.academy-os-card{padding:24px;display:flex;align-items:center;gap:20px;flex-wrap:wrap}
.academy-os-card .bos-card-icon{width:56px;height:56px;font-size:26px;flex:0 0 auto}

/* Closing Banner */
.academy-closing-banner{margin-top:46px;background:radial-gradient(circle at 75% 15%,rgba(233,68,159,.2),transparent 30%),linear-gradient(135deg,var(--surface-deep),var(--surface-strong))}
.academy-disclaimer{margin-top:24px;padding:12px 16px;border-left:4px solid #ffbf32;background:rgba(255,191,50,.08);color:#d9cb9e;font-size:11.5px;line-height:1.5;border-radius:4px}

html[data-theme="light"] .academy-hero-lead h1{color:#0f172a}
html[data-theme="light"] .academy-hero-lead p{color:#334155}
html[data-theme="light"] .bos-kicker{color:#4338ca}
html[data-theme="light"] .pathway-showcase-card{background:linear-gradient(160deg,#ffffff,#f1f4fb);box-shadow:0 12px 32px rgba(30,41,59,.08);border-color:rgba(30,41,59,.14)}
html[data-theme="light"] .pathway-showcase-card h3{color:#0f172a}
html[data-theme="light"] .pathway-showcase-card p{color:#475569}
html[data-theme="light"] .pathway-badge{background:rgba(15,23,42,.06);color:#334155;border-color:rgba(15,23,42,.12)}
html[data-theme="light"] .pathway-skills li{color:#1e293b}
html[data-theme="light"] .academy-workspace-feature{background:linear-gradient(130deg,#ffffff,#f6f3ff);border-color:rgba(124,58,237,.3);box-shadow:0 18px 45px rgba(99,102,241,.08)}
html[data-theme="light"] .academy-workspace-feature h2{color:#0f172a}
html[data-theme="light"] .academy-workspace-feature p{color:#334155}
html[data-theme="light"] .academy-workspace-feature__callout{background:#ffffff;border-color:rgba(30,41,59,.12);box-shadow:0 8px 24px rgba(30,41,59,.06)}
html[data-theme="light"] .code-pill{background:#f1f5f9;border-color:rgba(30,41,59,.12)}
html[data-theme="light"] .code-pill code{color:#4338ca}
html[data-theme="light"] .feature-bullets>div strong{color:#0f172a}
html[data-theme="light"] .feature-bullets>div small{color:#475569}
html[data-theme="light"] .academy-disclaimer{background:#fef3c7!important;color:#78350f!important;border-left-color:#d97706!important}
html[data-theme="light"] .academy-closing-banner{background:linear-gradient(135deg,#ffffff,#f1f4fb);border-color:rgba(30,41,59,.15)}
html[data-theme="light"] .academy-closing-banner h2{color:#0f172a}
html[data-theme="light"] .academy-closing-banner p{color:#334155}

@media(max-width:850px){
  .academy-workspace-feature{grid-template-columns:1fr}
}
@media(max-width:600px){
  .academy-hero-lead__badge{flex-direction:column;align-items:flex-start}
}
</style>

<?php bos_page_end(); ?>
