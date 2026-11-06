<?php
declare(strict_types=1);
session_start();
$isLoggedIn = !empty($_SESSION['user_id']) || !empty($_SESSION['beyond_user']);
$userName = $_SESSION['user_name'] ?? $_SESSION['name'] ?? 'Learner';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#07111f">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <meta name="apple-mobile-web-app-title" content="Beyond Math">
  <meta name="description" content="Beyond Math — step-by-step math lessons, adaptive practice, calculators and an AI learning coach inside Beyond Academy.">
  <title>Beyond Math — Math that meets you where you are</title>
  <link rel="manifest" href="/beyond-math/manifest.webmanifest">
  <link rel="apple-touch-icon" href="/beyond-math/assets/img/beyond-math-logo.webp">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/css/beyond-splash.css?v=20260802-1">
  <script src="/assets/js/beyond-splash.js?v=20260818-2" defer></script>
  <link rel="stylesheet" href="/beyond-math/assets/css/style.css?v=2.1">
</head>
<body class="math-entry">
<div class="math-grid-bg" aria-hidden="true"></div>
<header class="site-header">
  <a class="brand" href="/beyond-math/" aria-label="Beyond Math home">
    <img src="/beyond-math/assets/img/beyond-math-logo.webp" alt="Beyond Math logo">
    <span>Beyond Math <b>× Academy</b></span>
  </a>
  <nav class="nav" aria-label="Beyond Math navigation">
    <a href="#features">Features</a>
    <a href="#paths">Learning paths</a>
    <a href="/beyond-math/academy.php">Free lessons</a>
    <a href="/academy/">Beyond Academy</a>
  </nav>
</header>

<main>
  <section class="login-hero section-pad">
    <div class="login-hero-copy">
      <p class="eyebrow">Beyond Academy · Math for every level</p>
      <h1>Math that meets you where you are.</h1>
      <p class="hero-text">Build confidence through visual lessons, guided practice, real-life math and an AI coach that starts with hints instead of handing over the answer.</p>
      <div class="trust-row">
        <span>✓ Free lessons</span><span>✓ Guest tools</span><span>✓ Synced progress with Beyond ID</span>
      </div>
    </div>

    <aside class="login-panel" aria-label="Beyond Math access">
      <div class="login-panel-head">
        <span class="login-symbol">∑</span>
        <div><small>WELCOME TO</small><h2>Beyond Math</h2></div>
      </div>
      <?php if ($isLoggedIn): ?>
        <p class="login-copy">Welcome back, <?= htmlspecialchars((string)$userName, ENT_QUOTES, 'UTF-8') ?>. Your learning path is ready.</p>
        <a class="btn primary wide" href="/beyond-math/dashboard.php">Continue learning</a>
      <?php else: ?>
        <p class="login-copy">Sign in with Beyond ID to sync progress, streaks, saved lessons and certificates.</p>
        <a class="btn primary wide" href="/beyond-id/auth/login.php?redirect=%2Fbeyond-math%2Fdashboard.php">Continue with Beyond ID</a>
      <?php endif; ?>
      <div class="login-divider"><span>or start free</span></div>
      <a class="btn secondary wide" href="/beyond-math/academy.php">Try a free lesson</a>
      <a class="btn ghost wide" href="/beyond-math/tools.php">Open calculator tools</a>
      <button class="btn ghost wide" id="installBeyondMath" type="button" hidden>Install Beyond Math</button>
      <p class="privacy-note">Guest access does not require an account. Beyond ID unlocks cloud-synced progress and personalized learning.</p>
    </aside>
  </section>

  <section id="features" class="section-pad">
    <div class="section-title"><p class="eyebrow">Rigorous & Intuitive</p><h2>Calculus & Computer Science Tutor Aid.</h2><p class="muted">Beyond Math bridges secondary school mathematics to university-level Computer Science and Software Engineering degrees with live interactive visualizers.</p></div>
    <div class="feature-grid login-features">
      <article><span>∫</span><h3>Calculus I & II</h3><p>Limits, derivative tangent lines, Riemann sums, Taylor series, and optimization.</p></article>
      <article><span>⚡</span><h3>CS & Software Math</h3><p>Discrete structures, logic gates, truth tables, Big-O runtime, and 3D graphics matrices.</p></article>
      <article><span>🎯</span><h3>BC University Prep</h3><p>Pre-Calculus 12 mastery and Math Placement Test (MPT) diagnostic prep for VIU, UBC, UVic, SFU.</p></article>
      <article><span>◎</span><h3>Socratic AI Tutor</h3><p>Step-by-step mathematical reasoning, hints, and code implementation aids.</p></article>
    </div>
  </section>

  <section id="paths" class="section-pad path-section">
    <div class="section-title left"><p class="eyebrow">Academic Curriculum</p><h2>Choose your learning track.</h2><p class="muted">Structured modules with 10 interactive lessons each, live canvas visualizers, code labs, and module exams.</p></div>
    <div class="level-grid">
      <a href="/beyond-math/academy.php?age=university-cs"><b>University CS & Software Engineering</b><span>Differential/Integral Calculus, Discrete Math & 3D Linear Algebra</span></a>
      <a href="/beyond-math/academy.php?age=bc-admittance"><b>BC Entrance & Pre-Calculus 12</b><span>VIU / BC University Admittance, MPT Diagnostic Prep & Trigonometry</span></a>
      <a href="/beyond-math/academy.php?age=foundations"><b>Foundations & Skill Refresh</b><span>Number sense, fractions, algebra, geometry & problem solving</span></a>
    </div>
  </section>
</main>
<footer class="footer"><span>© <?= date('Y') ?> Beyond Imagination Technology</span><a href="/academy/">Beyond Academy</a></footer>
<script src="/beyond-math/assets/js/app.js?v=2.4" defer></script><script src="/assets/js/visitor-analytics.js" defer></script></body>
</html>
