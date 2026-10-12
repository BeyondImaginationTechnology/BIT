<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/ecosystem.php';
$layoutFile = dirname(__DIR__, 2) . '/lib/core/includes/app-layout.php';
if (!is_file($layoutFile)) $layoutFile = __DIR__ . '/../includes/app-layout.php';
if (is_file($layoutFile)) require_once $layoutFile;

$version = '1.0.0';
$installerName = 'Jaguar_Workspace_1.0.0_x64-setup.exe';
$downloadUrl = '/releases/jaguar-workspace/' . $installerName;

$wallet = beyond_nav_bootstrap('Jaguar Workspace');
?>
<!doctype html>
<html lang="en" data-theme="dark">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>Jaguar Workspace for Windows | Native AI Code Editor</title>
<meta name="description" content="Download Jaguar Workspace for Windows. The native AI code editor featuring Monaco Editor, integrated terminal, and multi-model AI coding assistant.">
<link rel="stylesheet" href="/assets/css/bos-21.css">
<style>
:root{--jw-accent:#8b5cf6;--jw-bg:#080d19;--jw-panel:rgba(15,23,42,.85);--jw-border:rgba(139,92,246,.32)}
*{box-sizing:border-box}body{margin:0;background:var(--jw-bg);color:#f1f5f9;font-family:Inter,system-ui,sans-serif;line-height:1.6}
.jw-hero{position:relative;padding:72px 0 56px;text-align:center;overflow:hidden;background:radial-gradient(circle at 50% 20%,rgba(139,92,246,.25),transparent 60%)}
.jw-kicker{display:inline-flex;align-items:center;gap:8px;padding:6px 14px;border:1px solid var(--jw-border);border-radius:999px;background:rgba(139,92,246,.12);color:#c4b5fd;font:850 11px/1 inherit;letter-spacing:.12em;text-transform:uppercase}
.jw-hero h1{margin:22px auto 14px;max-width:850px;font-size:clamp(42px,6vw,72px);font-weight:900;line-height:1.02;letter-spacing:-.05em;background:linear-gradient(135deg,#fff,#c4b5fd,#a78bfa);-webkit-background-clip:text;-webkit-text-fill-color:transparent}
.jw-hero p{margin:0 auto 32px;max-width:620px;color:#94a3b8;font-size:18px}
.jw-download-btn{display:inline-flex;align-items:center;gap:12px;padding:16px 36px;border:1px solid rgba(255,255,255,.3);border-radius:16px;background:linear-gradient(135deg,#7c3aed,#c026d3);color:#fff;text-decoration:none;font:900 17px/1 inherit;box-shadow:0 12px 35px rgba(124,58,237,.45);transition:transform .2s,box-shadow .2s}
.jw-download-btn:hover{transform:translateY(-3px);box-shadow:0 18px 48px rgba(124,58,237,.62)}
.jw-meta{margin-top:14px;color:#64748b;font-size:12px;font-weight:700}
.jw-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:22px;margin:48px 0}
.jw-card{padding:28px;border:1px solid var(--jw-border);border-radius:22px;background:var(--jw-panel);backdrop-filter:blur(12px)}
.jw-card h3{margin:0 0 10px;font-size:22px;color:#fff}
.jw-card p{margin:0;color:#94a3b8;font-size:14px}
.jw-specs{margin-top:48px;padding:32px;border:1px solid rgba(255,255,255,.12);border-radius:22px;background:rgba(15,23,42,.6)}
.jw-specs h2{margin:0 0 16px;font-size:24px}
.jw-specs ul{margin:0;padding-left:20px;color:#cbd5e1;line-height:1.8}
</style>
</head>
<body class="bos-page">
<main class="bos-main wrap">
<section class="jw-hero">
    <span class="jw-kicker">⚡ Consumer Desktop App · Windows v<?= e($version) ?></span>
    <h1>Jaguar Workspace for Windows</h1>
    <p>The native desktop AI code editor featuring Monaco Editor, integrated Windows command terminal, and multi-model AI coding assistant.</p>
    <div>
        <a class="jw-download-btn" href="<?= e($downloadUrl) ?>" download>
            <span>⬇ Download Setup Wizard (.exe)</span>
        </a>
        <div class="jw-meta">Windows 10 / 11 64-bit · v<?= e($version) ?> Installer · 64 MB</div>
    </div>
</section>

<section class="jw-grid">
    <article class="jw-card">
        <h3>💻 Monaco Editor</h3>
        <p>Full-featured code editor with syntax highlighting, multi-tab support, cursor position tracking, and dirty-state indicators.</p>
    </article>
    <article class="jw-card">
        <h3>🤖 Jaguar AI Assistant</h3>
        <p>Provider-agnostic coding assistant supporting Llama 3.1, DeepSeek Coder V2, Qwen 2.5, Gemma 2, and Phi-3 with inline prompt suggestions.</p>
    </article>
    <article class="jw-card">
        <h3>📟 Native Windows Terminal</h3>
        <p>Built-in Command Prompt (`cmd.exe`) panel with real-time process execution, script building, and clear/stop controls.</p>
    </article>
    <article class="jw-card">
        <h3>🔒 On-Device Privacy</h3>
        <p>Designed for local LLM servers (Ollama & LM Studio). Your source code stays on your machine without mandatory cloud sync.</p>
    </article>
</section>

<section class="jw-specs">
    <h2>System Requirements & Installer Info</h2>
    <ul>
        <li><strong>Operating System:</strong> Windows 10 or Windows 11 (64-bit)</li>
        <li><strong>RAM:</strong> 4 GB minimum (8 GB recommended for local model inference)</li>
        <li><strong>Disk Space:</strong> 120 MB for installation</li>
        <li><strong>Installer Features:</strong> Setup Wizard (.exe), Desktop Shortcut, Start Menu Entry, and Uninstaller</li>
    </ul>
</section>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
