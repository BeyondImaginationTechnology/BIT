<?php
declare(strict_types=1);

$layoutFile = dirname(__DIR__, 3) . '/lib/core/includes/app-layout.php';
if (!is_file($layoutFile)) $layoutFile = dirname(__DIR__) . '/includes/app-layout.php';
if (is_file($layoutFile)) require_once $layoutFile;

$wallet = beyond_nav_bootstrap('Beyond Coding School');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
  <meta name="theme-color" content="#0b0f19">
  <title>Beyond Coding School | Beyond OS</title>
  <meta name="description" content="Web, software engineering, systems programming, and AI runtime developer pathways across Beyond OS.">
  <link rel="stylesheet" href="<?=e(beyond_url('assets/css/bos-21.css'))?>">
</head>
<body class="bos-page">
<main class="bos-main coding-school-main">
  <header class="coding-school-hero">
    <span class="bos-kicker">Beyond Coding School · Developer Pathways</span>
    <h1>Code what matters.<br>Ship real software.</h1>
    <p>From semantic web foundations to Tauri desktop applications, systems programming, and local AI runtime adapters. Practice inside the browser or level up with the Beyond-1 Workspace desktop IDE.</p>
    <div class="bos-actions">
      <a class="bos-btn" href="<?=e(beyond_url('academy/pathway.php?course=web-development-foundations'))?>">Start Web Foundations →</a>
      <a class="bos-btn secondary" href="<?=e(beyond_url('jaguar-workspace/'))?>">Beyond-1 Workspace</a>
      <a class="bos-btn secondary" href="<?=e(beyond_url('academy/'))?>">← All Academies</a>
    </div>
  </header>

  <section class="bos-section">
    <div class="bos-section-head">
      <span class="bos-kicker">Curriculum Tracks</span>
      <h2>Software Engineering &amp; Architecture Pathways</h2>
      <p>Structured, hands-on tracks designed to take you from foundational syntax to shipping production systems.</p>
    </div>

    <div class="bos-grid coding-track-grid">
      <article class="bos-card" style="--track-color:#448cff">
        <div class="bos-card-icon" style="background:rgba(68,140,255,.18);color:#60a5fa">&lt;/&gt;</div>
        <div>
          <strong>Web Development Foundations</strong>
          <p>Semantic HTML5, modern CSS Grid/Flexbox, DOM scripting, responsive design, and WCAG accessibility standards.</p>
        </div>
        <div class="bos-card-status">
          <a class="track-link" href="<?=e(beyond_url('academy/pathway.php?course=web-development-foundations'))?>">Start Pathway →</a>
        </div>
      </article>

      <article class="bos-card" style="--track-color:#10b981">
        <div class="bos-card-icon" style="background:rgba(16,185,129,.18);color:#34d399">∑</div>
        <div>
          <strong>Computer Science &amp; Discrete Math</strong>
          <p>Propositional logic, algorithms, Big-O complexity, linear algebra for 3D graphics, and university CS preparation.</p>
        </div>
        <div class="bos-card-status">
          <a class="track-link" href="<?=e(beyond_url('beyond-math/academy.php'))?>">Open Math Academy →</a>
        </div>
      </article>

      <article class="bos-card" style="--track-color:#f59e0b">
        <div class="bos-card-icon" style="background:rgba(245,158,11,.18);color:#fbbf24">⚡</div>
        <div>
          <strong>Beyond-1 Workspace &amp; Desktop IDE</strong>
          <p>Cross-platform desktop application engineering with Rust, Tauri 2, React, TypeScript, and native shell execution.</p>
        </div>
        <div class="bos-card-status">
          <a class="track-link" href="<?=e(beyond_url('jaguar-workspace/'))?>">Workspace Specs →</a>
        </div>
      </article>

      <article class="bos-card" style="--track-color:#a855f7">
        <div class="bos-card-icon" style="background:rgba(168,85,247,.18);color:#c084fc">🧠</div>
        <div>
          <strong>Jaguar Runtime Adapter Architecture</strong>
          <p>Connecting developer workspaces to local GPU endpoints (`:8088`), Ollama, LM Studio, LoRA tuning, and streaming completions.</p>
        </div>
        <div class="bos-card-status">
          <a class="track-link" href="<?=e(beyond_url('ai/'))?>">AI Architecture →</a>
        </div>
      </article>

      <article class="bos-card" style="--track-color:#ec4899">
        <div class="bos-card-icon" style="background:rgba(236,72,153,.18);color:#f472b6">🎮</div>
        <div>
          <strong>Game Development &amp; Canvas Engines</strong>
          <p>2D physics, sprite engines, animation loops, state machines, and high-performance HTML5 canvas experiences.</p>
        </div>
        <div class="bos-card-status">
          <a class="track-link" href="<?=e(beyond_url('beyond-games/'))?>">Explore Games →</a>
        </div>
      </article>

      <article class="bos-card" style="--track-color:#06b6d4">
        <div class="bos-card-icon" style="background:rgba(6,182,212,.18);color:#22d3ee">🔒</div>
        <div>
          <strong>Secure Identity &amp; Wallet Engineering</strong>
          <p>Beyond ID single sign-on, session encryption, bit$ ledger integration, token verification, and public credential proof.</p>
        </div>
        <div class="bos-card-status">
          <a class="track-link" href="<?=e(beyond_url('beyond-id/dashboard/'))?>">Beyond ID →</a>
        </div>
      </article>
    </div>
  </section>

  <section class="bos-hero coding-school-closing" style="margin-top:40px;">
    <span class="bos-kicker">Interactive Practice &amp; Certification</span>
    <h2>Complete the Web Development Foundations Certificate</h2>
    <p>5 interactive lessons with live in-browser coding playground, automated checks, a scored assessment, and a verifiable Beyond Certificate connected to your Beyond ID.</p>
    <div class="bos-actions">
      <a class="bos-btn" href="<?=e(beyond_url('academy/pathway.php?course=web-development-foundations'))?>">Enroll in Web Foundations</a>
      <a class="bos-btn secondary" href="<?=e(beyond_url('academy/dashboard.php'))?>">Learner Dashboard</a>
    </div>
  </section>
</main>

<style>
.coding-school-main{width:min(1240px,calc(100% - 28px))}
.coding-school-hero{padding:clamp(28px,6vw,68px);border:1px solid var(--line);border-radius:30px;background:radial-gradient(circle at 85% 12%,rgba(68,140,255,.22),transparent 32%),linear-gradient(135deg,var(--surface-deep),var(--surface-strong) 60%,color-mix(in srgb,var(--primary) 32%,var(--surface-deep)));box-shadow:0 24px 70px rgba(0,0,0,.3)}
.coding-school-hero h1{max-width:780px;margin:14px 0;font-size:clamp(46px,7vw,84px);line-height:.92;letter-spacing:-.06em}
.coding-school-hero p{max-width:740px;color:var(--muted);font-size:16px;line-height:1.6}
.coding-track-grid{margin-top:24px}
.coding-track-grid .bos-card{transition:transform .2s ease,border-color .2s ease}
.coding-track-grid .bos-card:hover{transform:translateY(-3px);border-color:var(--track-color,#8b5cf6)}
.track-link{display:inline-flex;align-items:center;padding:8px 14px;border-radius:10px;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.12);color:inherit;font-size:12px;font-weight:800;text-decoration:none;transition:all .2s ease}
.track-link:hover{background:linear-gradient(100deg,#6857ff,#e946a0);border-color:transparent;color:#fff}
.coding-school-closing{background:radial-gradient(circle at 80% 20%,rgba(168,85,247,.2),transparent 30%),linear-gradient(135deg,var(--surface-deep),var(--surface-strong))}
</style>
<?php bos_page_end(); ?>
