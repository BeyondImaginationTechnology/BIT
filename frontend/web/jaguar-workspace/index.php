<?php
declare(strict_types=1);

$layoutCandidates = [
    dirname(__DIR__, 3) . '/lib/core/includes/app-layout.php',
    dirname(__DIR__, 2) . '/lib/core/includes/app-layout.php',
    dirname(__DIR__) . '/includes/app-layout.php',
    __DIR__ . '/../includes/app-layout.php',
];
foreach ($layoutCandidates as $cand) {
    if (is_file($cand)) { require_once $cand; break; }
}
if (is_file(__DIR__ . '/../includes/ecosystem.php')) {
    require_once __DIR__ . '/../includes/ecosystem.php';
}

$version = '1.0.0';
$installerName = 'Beyond-1_Workspace_1.0.0_x64-setup.exe';
$downloadUrl = '/releases/jaguar-workspace/' . $installerName;

$wallet = function_exists('beyond_nav_bootstrap') ? beyond_nav_bootstrap('Jaguar Runtime') : ['balance' => 0.0];
?>
<!doctype html>
<html lang="en" data-theme="dark">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>Beyond-1 Workspace — Powered by Jaguar Runtime Adapter (Windows, Mac, iOS, Android)</title>
<meta name="description" content="Download Beyond-1 Workspace for Windows, Mac, iOS, and Android. The native AI IDE and workspace featuring Monaco Editor, integrated terminal, and the Jaguar Runtime Adapter.">
<link rel="stylesheet" href="/assets/css/bos-21.css">
<style>
:root{--jw-accent:#8b5cf6;--jw-bg:#080d19;--jw-panel:rgba(15,23,42,.85);--jw-border:rgba(139,92,246,.32)}
*{box-sizing:border-box}body{margin:0;background:var(--jw-bg);color:#f1f5f9;font-family:Inter,system-ui,sans-serif;line-height:1.6}
.jw-hero{position:relative;padding:72px 0 56px;text-align:center;overflow:hidden;background:radial-gradient(circle at 50% 20%,rgba(139,92,246,.25),transparent 60%)}
.jw-kicker{display:inline-flex;align-items:center;gap:8px;padding:6px 14px;border:1px solid var(--jw-border);border-radius:999px;background:rgba(139,92,246,.12);color:#c4b5fd;font:850 11px/1 inherit;letter-spacing:.12em;text-transform:uppercase}
.jw-hero h1{margin:22px auto 14px;max-width:850px;font-size:clamp(42px,6vw,72px);font-weight:900;line-height:1.02;letter-spacing:-.05em;background:linear-gradient(135deg,#fff,#c4b5fd,#a78bfa);-webkit-background-clip:text;-webkit-text-fill-color:transparent}
.jw-hero p{margin:0 auto 32px;max-width:660px;color:#94a3b8;font-size:18px}
.jw-download-btn{display:inline-flex;align-items:center;justify-content:center;gap:12px;padding:16px 36px;border:1px solid rgba(255,255,255,.3);border-radius:16px;background:linear-gradient(135deg,#7c3aed,#c026d3);color:#fff;text-decoration:none;font:900 17px/1 inherit;box-shadow:0 12px 35px rgba(124,58,237,.45);transition:transform .2s,box-shadow .2s}
.jw-download-btn.small{padding:12px 20px;font-size:14px;border-radius:12px}
.jw-download-btn:hover{transform:translateY(-3px);box-shadow:0 18px 48px rgba(124,58,237,.62)}
.jw-meta{margin-top:14px;color:#64748b;font-size:12px;font-weight:700}
.jw-pipeline{margin:24px auto 48px;padding:28px;border:1px solid var(--jw-border);border-radius:22px;background:rgba(15,23,42,.7);text-align:center}
.jw-pipeline-row{display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:12px;margin-top:14px;font-family:ui-monospace,SFMono-Regular,Consolas,monospace;font-size:13px;font-weight:700}
.jw-node{padding:10px 18px;border-radius:12px;background:#0f172a;border:1px solid rgba(255,255,255,.14);color:#e2e8f0}
.jw-node.adapter{background:rgba(245,158,11,.15);border-color:rgba(245,158,11,.45);color:#fcd34d}
.jw-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:22px;margin:48px 0}
.jw-card{padding:28px;border:1px solid var(--jw-border);border-radius:22px;background:var(--jw-panel);backdrop-filter:blur(12px)}
.jw-card h3{margin:0 0 10px;font-size:22px;color:#fff}
.jw-card p{margin:0;color:#94a3b8;font-size:14px}
.platform-downloads{margin:56px 0;padding:40px;border:1px solid var(--jw-border);border-radius:28px;background:rgba(15,23,42,.6)}
.platform-downloads h2{margin:0 0 24px;font-size:32px;text-align:center}
.downloads-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:20px}
.platform-card{padding:24px;border:1px solid rgba(255,255,255,.12);border-radius:20px;background:rgba(8,13,25,.8);text-align:center;display:flex;flex-direction:column;align-items:center}
.platform-icon{font-size:42px;margin-bottom:12px}
.platform-card h3{margin:0 0 8px;font-size:20px;color:#fff}
.platform-card p{margin:0 0 18px;color:#94a3b8;font-size:13px;line-height:1.5;flex-grow:1}
.platform-card small{display:block;margin-top:10px;color:#64748b;font-size:11px}
.jw-specs{margin-top:48px;padding:32px;border:1px solid rgba(255,255,255,.12);border-radius:22px;background:rgba(15,23,42,.6)}
.jw-specs h2{margin:0 0 16px;font-size:24px}
.jw-specs ul{margin:0;padding-left:20px;color:#cbd5e1;line-height:1.8}
</style>
</head>
<body class="bos-page">
<main class="bos-main wrap">
<section class="jw-hero">
    <span class="jw-kicker">⚡ Beyond-1 AI Workspace · Powered by Jaguar Runtime Adapter · v<?= e($version) ?></span>
    <h1>Beyond-1 Workspace</h1>
    <p><strong>Beyond-1</strong> is the cross-platform AI code editor &amp; creation workspace across Windows, Mac, iOS, and Android—connected to local and cloud models by the <strong>Jaguar Runtime Adapter</strong>.</p>
    <div>
        <a class="jw-download-btn" href="<?= e($downloadUrl) ?>" download>
            <span>🪟 Download Beyond-1 Setup Wizard for Windows (.exe)</span>
        </a>
        <div class="jw-meta">Windows 10 / 11 64-bit · v<?= e($version) ?> Installer · Includes Jaguar Runtime Adapter Bridge</div>
    </div>
</section>

<section class="jw-pipeline">
    <div style="font-size:11px;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:#fcd34d">Architecture Pipeline</div>
    <div class="jw-pipeline-row">
        <span class="jw-node">Beyond-1 Workspace (IDE / Chat / Terminal)</span>
        <span style="color:#fcd34d">→</span>
        <span class="jw-node adapter">Jaguar Runtime Adapter (Router + LoRA)</span>
        <span style="color:#fcd34d">→</span>
        <span class="jw-node">Local (:8088 / Ollama / LM Studio) &amp; Cloud Providers</span>
    </div>
</section>

<section class="platform-downloads">
    <h2>Beyond-1 Workspace Across All Platforms</h2>
    <div class="downloads-grid">
        <article class="platform-card">
            <span class="platform-icon">🪟</span>
            <h3>Windows</h3>
            <p>64-bit Setup Wizard (.exe) with Monaco Editor, native CMD terminal, and Jaguar Runtime Adapter.</p>
            <a class="jw-download-btn small" href="<?= e($downloadUrl) ?>" download>
                <span>Download .exe</span>
            </a>
            <small>Windows 10 / 11 · 64 MB</small>
        </article>

        <article class="platform-card">
            <span class="platform-icon">🍏</span>
            <h3>macOS</h3>
            <p>Universal macOS App (.dmg) for Apple Silicon (M1/M2/M3) and Intel Macs with Jaguar Runtime Adapter.</p>
            <a class="jw-download-btn small" href="/releases/jaguar-workspace/Jaguar_Workspace_1.0.0_x64.dmg" download>
                <span>Download .dmg</span>
            </a>
            <small>macOS 12+ · Apple Silicon &amp; Intel</small>
        </article>

        <article class="platform-card">
            <span class="platform-icon">📱</span>
            <h3>iOS (iPhone &amp; iPad)</h3>
            <p>Native SwiftUI Beyond-1 Workspace &amp; Draw Studio connected via the Jaguar Runtime Adapter.</p>
            <a class="jw-download-btn small" href="https://testflight.apple.com/join/beyond-jaguar" target="_blank" rel="noopener noreferrer">
                <span>Join TestFlight ↗</span>
            </a>
            <small>iOS 16+ · TestFlight Beta</small>
        </article>

        <article class="platform-card">
            <span class="platform-icon">🤖</span>
            <h3>Android</h3>
            <p>Android APK package with native Jetpack Compose Beyond-1 shell and Jaguar Runtime Adapter.</p>
            <a class="jw-download-btn small" href="/releases/jaguar-workspace/Jaguar_Workspace_1.0.0.apk" download>
                <span>Download .apk</span>
            </a>
            <small>Android 8.0+ · 32 MB</small>
        </article>
    </div>
</section>

<section class="jw-grid">
    <article class="jw-card">
        <h3>💻 Beyond-1 Monaco Editor</h3>
        <p>Full-featured code editor with syntax highlighting, multi-tab support, multi-file context attachment, and one-click AI code apply.</p>
    </article>
    <article class="jw-card">
        <h3>⚡ Jaguar Runtime Adapter</h3>
        <p>Model-neutral runtime adapter supporting Llama 3.1 + Jaguar LoRA, DeepSeek Coder, Qwen 2.5, Gemma 2, and Phi-3 across Explain, Build, and Code modes.</p>
    </article>
    <article class="jw-card">
        <h3>📟 Integrated Command Shell</h3>
        <p>Built-in Command Prompt (`cmd.exe` on Windows, `sh` on Mac/Linux) panel with one-click execution for AI-generated shell commands.</p>
    </article>
    <article class="jw-card">
        <h3>🔒 Local &amp; Cloud Control</h3>
        <p>Connect to the local Jaguar Runtime (`127.0.0.1:8088`), Ollama, or LM Studio so your source code stays on your machine, or use your own Cloud API keys.</p>
    </article>
</section>

<section class="jw-specs">
    <h2>System Requirements &amp; Installer Info</h2>
    <ul>
        <li><strong>Windows:</strong> Windows 10 or 11 (64-bit) · Beyond-1 Workspace NSIS Setup Wizard (`.exe`) with desktop &amp; Start Menu shortcuts</li>
        <li><strong>macOS:</strong> macOS Monterey (12.0) or newer · Universal Apple Silicon (M1/M2/M3) and Intel `.dmg` package</li>
        <li><strong>iOS / iPadOS:</strong> iOS 16.0+ · Beyond-1 native app via Apple TestFlight Beta</li>
        <li><strong>Android:</strong> Android 8.0 (API 26) or newer · Standalone `.apk` package</li>
    </ul>
</section>
<?php
if (function_exists('bos_page_end')) {
    bos_page_end();
} else {
    require_once __DIR__ . '/../includes/footer.php';
    echo '</body></html>';
}
?>
