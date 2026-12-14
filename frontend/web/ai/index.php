<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/ecosystem.php';
$host = strtolower(preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')) ?? '');
if ($host === 'ai.beyondimagination.co.technology') {
    require __DIR__ . '/chat.php';
    return;
}
beyond_nav_bootstrap('Jaguar AI');
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="theme-color" content="#070611"><title>Jaguar AI | Beyond-1 Intelligence &amp; Workspace</title><meta name="description" content="Beyond-1 Jaguar AI connects web chat, Beyond-1 Workspace IDE, local offline models, and @beyond1drops 60-second AI drops."><link rel="canonical" href="https://beyondimagination.co.technology/ai/"><meta property="og:site_name" content="Beyond Imagination Technology"><meta property="og:type" content="website"><meta property="og:title" content="Jaguar AI | Beyond-1 Intelligence &amp; Workspace"><meta property="og:description" content="Beyond-1 Jaguar AI connects web chat, Beyond-1 Workspace IDE, local offline models, and @beyond1drops 60-second AI drops."><meta property="og:url" content="https://beyondimagination.co.technology/ai/"><meta property="og:image" content="https://beyondimagination.co.technology/assets/icons/app-store/beyond-imagination.jpg"><meta name="twitter:card" content="summary_large_image"><meta name="twitter:site" content="@beyondimaginationtech"><meta name="twitter:title" content="Jaguar AI | Beyond-1 Intelligence &amp; Workspace"><meta name="twitter:description" content="Beyond-1 Jaguar AI connects web chat, Beyond-1 Workspace IDE, local offline models, and @beyond1drops 60-second AI drops."><meta name="twitter:image" content="https://beyondimagination.co.technology/assets/icons/app-store/beyond-imagination.jpg"><script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "SoftwareApplication",
  "name": "Jaguar AI",
  "applicationCategory": "DeveloperApplication",
  "operatingSystem": "Web, Windows, macOS, Linux",
  "url": "https://beyondimagination.co.technology/ai/",
  "description": "Jaguar is the AI learning, creation, and inference runtime built for the Beyond ecosystem.",
  "publisher": {
    "@type": "Organization",
    "name": "Beyond Imagination Technology",
    "url": "https://beyondimagination.co.technology/"
  }
}
</script>
<style>
:root{
  --bg:#06050e;--panel:#0e0c1d;--panel2:#15112b;--text:#f8f6ff;--muted:#b4aec9;
  --gold:#ffd16b;--purple:#9b7cff;--pink:#f65daa;--green:#6ee7b7;--line:rgba(255,255,255,.12);
}
*{box-sizing:border-box}
html{scroll-behavior:smooth;background:var(--bg)}
body{
  margin:0;color:var(--text);
  font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Inter,ui-sans-serif,sans-serif;
  background:
    radial-gradient(circle at 82% 4%,rgba(112,87,255,.22),transparent 30%),
    radial-gradient(circle at 12% 38%,rgba(246,93,170,.11),transparent 28%),
    radial-gradient(circle at 80% 78%,rgba(255,209,107,.08),transparent 30%),
    var(--bg);
}
a{color:inherit}
.wrap{width:min(1180px,calc(100% - 36px));margin-inline:auto}
.top{min-height:76px;display:flex;align-items:center;justify-content:space-between;gap:24px;border-bottom:1px solid rgba(255,255,255,.06)}
.top .brand{text-decoration:none;font:800 20px/1 "Arial Black",Inter,sans-serif;letter-spacing:-.045em}
.top .brand span{color:var(--gold)}
.top .brand small{display:block;margin-top:6px;color:#a59ec2;font:800 8px/1 Inter,sans-serif;letter-spacing:.16em}
.top .nav{display:flex;align-items:center;gap:22px}
.top .nav a{padding:10px 0;border-bottom:2px solid transparent;color:#e5e1f5;text-decoration:none;font-size:13px;font-weight:750;transition:color .18s ease,border-color .18s ease}
.top .nav a.active{border-color:var(--gold);color:var(--gold)}
.top .nav a:hover{color:#fff}
.hero{display:grid;grid-template-columns:1.08fr .92fr;align-items:center;gap:52px;padding:54px 0 64px}
.kicker{display:inline-flex;align-items:center;gap:9px;color:#ffdda0;font-size:11px;font-weight:850;letter-spacing:.14em;text-transform:uppercase}
.kicker:before{width:8px;height:8px;border-radius:50%;background:var(--gold);box-shadow:0 0 14px var(--gold);content:""}
.hero h1{margin:14px 0 18px;font-size:clamp(46px,6.2vw,84px);line-height:.92;letter-spacing:-.045em;font-weight:900}
.hero h1 span{background:linear-gradient(100deg,#ffd16b,#f65daa 65%,#9b7cff);-webkit-background-clip:text;background-clip:text;color:transparent}
.lead{max-width:560px;margin:0;color:var(--muted);font-size:17px;line-height:1.65}
.actions{display:flex;gap:12px;flex-wrap:wrap;margin-top:26px}
.button{display:inline-flex;min-height:48px;align-items:center;justify-content:center;gap:8px;padding:0 20px;border:1px solid rgba(255,255,255,.18);border-radius:12px;background:linear-gradient(180deg,rgba(255,255,255,.09),rgba(255,255,255,.03));box-shadow:inset 0 1px 0 rgba(255,255,255,.18),0 4px 0 rgba(14,10,32,.9),0 10px 22px rgba(0,0,0,.35);text-decoration:none;font-size:13px;font-weight:800;transition:transform .14s ease,box-shadow .14s ease,border-color .14s ease,filter .14s ease}
.button.primary{border:1px solid rgba(255,255,255,.26);background:linear-gradient(180deg,#8b6cff 0%,#5b3df5 55%,#4326c8 100%);box-shadow:inset 0 1px 1px rgba(255,255,255,.45),inset 0 -3px 6px rgba(15,8,55,.35),0 5px 0 #2b178a,0 14px 28px rgba(67,38,200,.42);color:#fff;text-shadow:0 1px 2px rgba(15,8,45,.5)}
.button:hover{transform:translateY(-2px);filter:brightness(1.06);border-color:rgba(255,255,255,.32)}
.button.primary:hover{box-shadow:inset 0 1px 1px rgba(255,255,255,.55),inset 0 -3px 6px rgba(15,8,55,.3),0 7px 0 #2b178a,0 18px 34px rgba(67,38,200,.5)}
.button:active{transform:translateY(3px);box-shadow:inset 0 2px 5px rgba(0,0,0,.35),0 1px 0 rgba(14,10,32,.9),0 4px 10px rgba(0,0,0,.3)}
.button.primary:active{transform:translateY(3px);box-shadow:inset 0 2px 6px rgba(15,8,55,.45),0 2px 0 #2b178a,0 6px 14px rgba(67,38,200,.35)}
.pill-row{display:flex;flex-wrap:wrap;gap:8px;margin-top:24px}
.pill{padding:6px 11px;border:1px solid rgba(255,255,255,.11);border-radius:999px;background:rgba(255,255,255,.035);color:#dcd6f2;font-size:11px;font-weight:700}
.pill b{color:var(--gold)}
.hero-art{position:relative;min-height:430px;overflow:hidden;border:1px solid rgba(255,209,107,.38);border-radius:26px;background:#090713;box-shadow:0 28px 70px rgba(0,0,0,.45)}
.hero-art:after{position:absolute;z-index:1;inset:0;background:linear-gradient(160deg,rgba(7,6,17,.08),rgba(7,6,17,.52));content:""}
.hero-art video{width:100%;height:100%;position:absolute;inset:0;object-fit:cover}
.art-label,.art-status{position:absolute;z-index:2}
.art-label{left:22px;bottom:20px;color:#f3eeff;font-size:11px;font-weight:900;letter-spacing:.14em}
.art-status{right:18px;top:18px;padding:7px 11px;border:1px solid rgba(110,231,183,.35);border-radius:999px;background:rgba(8,14,22,.72);color:var(--green);font-size:10px;font-weight:850;letter-spacing:.06em}
.section{padding:56px 0}
.section-head{display:grid;grid-template-columns:1.05fr .95fr;gap:40px;align-items:end;margin-bottom:28px}
.section h2{margin:10px 0 0;font-size:clamp(30px,4.2vw,52px);line-height:1.02;letter-spacing:-.035em}
.section-head p{margin:0;color:var(--muted);font-size:15px;line-height:1.65}
.panel-grid{display:grid;grid-template-columns:1.1fr .9fr;gap:18px;margin-bottom:24px}
.feature-box{padding:32px;border:1px solid rgba(155,124,255,.35);border-radius:24px;background:radial-gradient(circle at 90% 15%,rgba(246,93,170,.14),transparent 36%),linear-gradient(135deg,rgba(32,22,70,.85),rgba(13,11,32,.92));display:flex;flex-direction:column;justify-content:space-between;gap:22px}
.feature-box.gold{border-color:rgba(255,209,107,.35);background:radial-gradient(circle at 12% 18%,rgba(255,209,107,.13),transparent 36%),linear-gradient(135deg,rgba(26,20,56,.88),rgba(11,10,26,.94))}
.feature-box h2{margin:10px 0 10px;font-size:clamp(26px,3.2vw,38px);line-height:1.06;letter-spacing:-.03em}
.feature-box p{margin:0;color:#d2cde6;font-size:14px;line-height:1.65}
.steps{display:grid;grid-template-columns:repeat(2,1fr);gap:10px}
.step{padding:15px;border:1px solid rgba(255,255,255,.11);border-radius:14px;background:rgba(255,255,255,.045)}
.step b{display:block;color:var(--gold);font-size:10px;letter-spacing:.1em}
.step span{display:block;margin-top:6px;color:#ebe7f7;font-size:13px;line-height:1.45;font-weight:600}
.grid-3{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}
.card{padding:22px;border:1px solid var(--line);border-radius:18px;background:linear-gradient(160deg,rgba(255,255,255,.06),rgba(255,255,255,.02));transition:transform .18s ease,border-color .18s ease}
.card:hover{transform:translateY(-2px);border-color:rgba(155,124,255,.45)}
.card-tag{display:inline-block;color:var(--gold);font-size:10px;font-weight:900;letter-spacing:.12em;text-transform:uppercase}
.card h3{margin:14px 0 8px;font-size:20px;letter-spacing:-.02em}
.card p{margin:0;color:var(--muted);font-size:13.5px;line-height:1.6}
.card small{display:inline-block;margin-top:14px;padding:4px 9px;border-radius:999px;background:rgba(155,124,255,.14);color:#d7c9ff;font-size:10px;font-weight:800;letter-spacing:.06em;text-transform:uppercase}
.story{display:grid;grid-template-columns:.85fr 1.15fr;gap:16px;align-items:stretch}
.story-image{min-height:300px;border:1px solid var(--line);border-radius:20px;overflow:hidden}
.story-image img{display:block;width:100%;height:100%;object-fit:cover}
.story-copy{padding:32px;border:1px solid var(--line);border-radius:20px;background:rgba(255,255,255,.035);display:flex;flex-direction:column;justify-content:center}
.story-copy h3{margin:10px 0 12px;font-size:clamp(26px,3.4vw,40px);line-height:1.05;letter-spacing:-.03em}
.story-copy p{margin:0 0 20px;color:var(--muted);font-size:15px;line-height:1.65}
.footer{padding:32px 0 44px;border-top:1px solid var(--line);color:#9892ad;font-size:12px;display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:14px}
.footer-links{display:flex;gap:18px;align-items:center}
.footer a{color:#ece7fc;text-decoration:none;font-weight:750}
.footer a:hover{text-decoration:underline}
@media(max-width:960px){
  .hero,.section-head,.panel-grid,.story{grid-template-columns:1fr;gap:24px}
  .grid-3{grid-template-columns:repeat(2,1fr)}
}
@media(max-width:600px){
  .wrap{width:min(100% - 24px,1180px)}
  .nav a:not(.active){display:none}
  .grid-3,.steps{grid-template-columns:1fr}
  .hero{padding:36px 0 44px}
  .hero-art{min-height:280px}
  .feature-box,.story-copy{padding:22px 18px}
}
</style></head><body>
<header class="top wrap">
  <a class="brand" href="<?=e(beyond_url())?>">BEYOND <span>IMAGINATION</span><small>TECHNOLOGY · BIT</small></a>
  <nav class="nav" aria-label="Primary navigation">
    <a class="active" href="<?=e(beyond_url('ai/'))?>">Beyond-1 AI</a>
    <a href="chat.php">Jaguar Chat</a>
    <a href="/releases/jaguar-workspace/Beyond-1_Workspace_1.0.5_x64-setup.exe" download>Workspace v1.0.5 (.exe)</a>
    <a href="https://www.instagram.com/beyond1drops/" target="_blank" rel="noopener noreferrer">@beyond1drops</a>
    <a href="https://os.beyondimagination.co.technology/">OS</a>
  </nav>
</header>

<main>
  <section class="hero wrap">
    <div>
      <span class="kicker">Jaguar Runtime · Beyond-1 AI</span>
      <h1>Intelligence built for <span>real work.</span></h1>
      <p class="lead">One unified AI runtime powering <strong>Jaguar Web Chat</strong>, <strong>Beyond-1 Workspace IDE</strong>, local offline models, and daily 60-second AI drops on <strong>@beyond1drops</strong>.</p>
      <div class="actions">
        <a class="button primary" href="chat.php">Open Jaguar Web Chat →</a>
        <a class="button" href="/releases/jaguar-workspace/Beyond-1_Workspace_1.0.5_x64-setup.exe" download>Download Workspace v1.0.5 (.exe)</a>
        <a class="button" href="<?=e(beyond_url('academy/'))?>">Explore Academy</a>
      </div>
      <div class="pill-row" aria-label="Supported models">
        <span class="pill"><b>Fast Lane</b> · Jaguar 8B</span>
        <span class="pill"><b>Reasoning</b> · Gemma 3 12B</span>
        <span class="pill"><b>Code</b> · Nemotron 3 30B</span>
        <span class="pill"><b>Flagship</b> · Llama 3.3 70B</span>
        <span class="pill"><b>Vision</b> · Gemini 3.8 Flash</span>
      </div>
    </div>
    <div class="hero-art">
      <video autoplay muted loop playsinline poster="assets/jaguar-hero.jpg" aria-label="Beyond-1 AI Workspace visual">
        <source src="assets/jaguar-hero.mp4" type="video/mp4">
      </video>
      <span class="art-status">● RUNTIME LIVE</span>
      <span class="art-label">BEYOND-1 · JAGUAR RUNTIME</span>
    </div>
  </section>

  <section class="section wrap" style="padding-top:10px;">
    <div class="panel-grid">
      <article class="feature-box">
        <div>
          <span class="kicker">⚡ Beyond-1 Workspace v1.0.5</span>
          <h2>Desktop IDE + Jaguar AI + Beyond Browser</h2>
          <p>Switch between a full Monaco code editor, distraction-free Jaguar AI chat with screenshot vision, and an embedded Beyond Browser with Beyond VPN.</p>
          <div class="actions" style="margin-top:20px;">
            <a class="button primary" href="/releases/jaguar-workspace/Beyond-1_Workspace_1.0.5_x64-setup.exe" download>⬇ Download Windows Setup (.exe)</a>
            <a class="button" href="chat.php">Try Web Chat →</a>
          </div>
        </div>
        <div class="steps">
          <div class="step"><b>01 · 3-IN-1 SHELL</b><span>Workspace IDE, Jaguar AI Chat, and embedded Beyond Browser in one app.</span></div>
          <div class="step"><b>02 · OFFLINE PHP 8.4</b><span>Built-in local PHP 8.4 + isolated SQLite test server with 1-click Preview.</span></div>
          <div class="step"><b>03 · DIFF + VISION</b><span>Line-by-line diff review before applying code, plus Ctrl+V screenshot vision.</span></div>
          <div class="step"><b>04 · BEYOND ID SYNC</b><span>Sign in with Beyond ID to auto-detect admin profiles and load workspace keys.</span></div>
        </div>
      </article>

      <article class="feature-box gold" id="ai-drops">
        <div>
          <span class="kicker">⚡ 60-Sec AI Drops · @beyond1drops</span>
          <h2>Daily 60-Second AI Drops on Instagram</h2>
          <p>Automated 60-second AI breakdowns, prompts, and product builds published to <strong>@beyond1drops</strong> via our cron worker, slide generator, and Instagram workflow.</p>
          <div class="actions" style="margin-top:20px;">
            <a class="button primary" href="https://www.instagram.com/beyond1drops/" target="_blank" rel="noopener noreferrer">Follow @beyond1drops on Instagram →</a>
          </div>
        </div>
        <div class="steps">
          <div class="step"><b>01 · CRON WORKER</b><span>Scheduled topic &amp; prompt curation from live Beyond-1 AI workflows.</span></div>
          <div class="step"><b>02 · SLIDE GEN</b><span>Automated carousel &amp; 60-second visual slide generation.</span></div>
          <div class="step"><b>03 · JAGUAR RUNTIME</b><span>Fast, practical AI tips, code patterns, and model comparisons.</span></div>
          <div class="step"><b>04 · INSTA POST</b><span>Automated publishing pipeline straight to @beyond1drops.</span></div>
        </div>
      </article>
    </div>
  </section>

  <section class="section wrap">
    <div class="section-head">
      <div>
        <span class="kicker">Model &amp; Adapter Lineup</span>
        <h2>Right model for the job. Zero friction.</h2>
      </div>
      <p>Jaguar Web and Beyond-1 Workspace route quick lookups through the fast lane and dispatch deeper reasoning, coding, vision, and image generation to live Modal GPU &amp; cloud endpoints.</p>
    </div>
    <div class="grid-3">
      <article class="card">
        <span class="card-tag">01 · Fast Lane</span>
        <h3>Llama 3.1 8B + Jaguar LoRA</h3>
        <p>Instant responses for everyday questions, quick explanations, and fast-lane lookups.</p>
        <small>Web + Desktop</small>
      </article>
      <article class="card">
        <span class="card-tag">02 · Balanced</span>
        <h3>Gemma 3 12B</h3>
        <p>Crisp structured reasoning, planning, and clean writing on Modal GPU.</p>
        <small>Modal GPU</small>
      </article>
      <article class="card">
        <span class="card-tag">03 · Engineering</span>
        <h3>Nemotron 3 30B</h3>
        <p>High-signal code generation, debugging, and technical architecture.</p>
        <small>Modal GPU</small>
      </article>
      <article class="card">
        <span class="card-tag">04 · Flagship</span>
        <h3>Llama 3.3 70B</h3>
        <p>Deep multi-step reasoning, system design, and comprehensive analysis.</p>
        <small>Modal GPU</small>
      </article>
      <article class="card">
        <span class="card-tag">05 · Multimodal</span>
        <h3>Gemini 3.8 Flash</h3>
        <p>Screenshot vision, UI inspection, and in-app Beyond Browser control.</p>
        <small>Desktop Vision</small>
      </article>
      <article class="card">
        <span class="card-tag">06 · Private</span>
        <h3>Local :8088 / Ollama</h3>
        <p>Run 100% offline on your own hardware inside Beyond-1 Workspace.</p>
        <small>Offline Ready</small>
      </article>
    </div>
  </section>

  <section class="section wrap" id="roadmap">
    <div class="story">
      <div class="story-image">
        <img src="assets/jaguar-runner.jpg" alt="Jaguar moving through a digital landscape">
      </div>
      <div class="story-copy">
        <span class="kicker">Built in the open</span>
        <h3>Fast, focused, and connected across Beyond.</h3>
        <p>From 60-second AI drops on <strong>@beyond1drops</strong> to full-stack local development in <strong>Beyond-1 Workspace</strong>, Jaguar keeps the human in control while automating the heavy lifting.</p>
        <div class="actions" style="margin-top:0;">
          <a class="button primary" href="chat.php">Launch Jaguar Chat →</a>
          <a class="button" href="<?=e(beyond_url('release-notes.php#jaguar'))?>">View Release Notes</a>
        </div>
      </div>
    </div>
  </section>
</main>

<footer class="footer wrap">
  <span>© <?=date('Y')?> Beyond Imagination Technology · Jaguar AI</span>
  <div class="footer-links">
    <a href="https://www.instagram.com/beyond1drops/" target="_blank" rel="noopener noreferrer">@beyond1drops</a>
    <a href="/legal/privacy.php?app=Jaguar%20AI">Privacy</a>
    <a href="/legal/terms.php?app=Jaguar%20AI">Terms</a>
    <a href="<?=e(beyond_url())?>">Beyond Imagination →</a>
  </div>
</footer>
</body></html>
