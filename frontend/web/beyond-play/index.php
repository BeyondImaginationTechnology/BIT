<?php
declare(strict_types=1);
$layoutFile = dirname(__DIR__, 3) . '/lib/core/includes/app-layout.php';
if (!is_file($layoutFile)) $layoutFile = dirname(__DIR__) . '/includes/app-layout.php';
if (is_file($layoutFile)) require_once $layoutFile;
$wallet = beyond_nav_bootstrap('Beyond Play');

$systems = [
    ['key'=>'nes','title'=>'Nintendo Entertainment System','icon'=>'🎮','status'=>'Playable','platforms'=>['Web','Desktop','Apple','Google'],'copy'=>'8-bit classics. Save states, controller remap and Beyond ID cloud sync.'],
    ['key'=>'snes','title'=>'Super Nintendo','icon'=>'🕹️','status'=>'Playable','platforms'=>['Web','Desktop','Apple','Google'],'copy'=>'16-bit era with enhanced frame pacing and multi-tap local play.'],
    ['key'=>'genesis','title'=>'Sega Genesis / Mega Drive','icon'=>'⚡','status'=>'Playable','platforms'=>['Web','Desktop','Apple','Google'],'copy'=>'Blast processing. Region-free play and six-button controller support.'],
    ['key'=>'gb','title'=>'Game Boy &amp; Color','icon'=>'🔘','status'=>'Playable','platforms'=>['Web','Desktop','Apple','Google'],'copy'=>'Handheld classics with link-cable local multiplayer over Beyond ID.'],
    ['key'=>'gba','title'=>'Game Boy Advance','icon'=>'📱','status'=>'Playable','platforms'=>['Web','Desktop','Apple','Google'],'copy'=>'32-bit handheld library with tilt and rumble passthrough.'],
    ['key'=>'nds','title'=>'Nintendo DS','icon'=>'👓','status'=>'Coming soon','platforms'=>['Desktop','Apple','Google'],'copy'=>'Dual-screen and touch controls for DS originals.'],
    ['key'=>'ps1','title'=>'Sony PlayStation','icon'=>'💿','status'=>'Playable','platforms'=>['Desktop','Apple','Google'],'copy'=>'CD-era 3D titles with virtual memory card and BIOS-free HLE.'],
    ['key'=>'n64','title'=>'Nintendo 64','icon'=>'🟣','status'=>'Coming soon','platforms'=>['Desktop','Google'],'copy'=>'64-bit 3D platformers and four-player local battles.'],
    ['key'=>'arcade','title'=>'Arcade (MAME)','icon'=>'🪙','status'=>'Curated','platforms'=>['Web','Desktop'],'code'=>'mame','copy'=>'Authorized arcade PCB dumps only. Titles with clear redistribution rights.'],
];
?>
<!doctype html><html lang="en"><head>
<script>(function(){try{var t=localStorage.getItem('beyond-theme');document.documentElement.dataset.theme=['dark','light','sunset','ocean','forest'].includes(t)?t:'dark';}catch(e){document.documentElement.dataset.theme='dark';}})();</script>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="theme-color" content="#130d2d">
<title>Beyond Play · Emulators &amp; ROMs</title><meta name="description" content="Beyond Play is the Beyond ecosystem emulator client. Load your legally owned game files, sync saves across devices, and play on any screen.">
<link rel="manifest" href="<?=e(beyond_url('manifest.webmanifest'))?>"><link rel="stylesheet" href="<?=e(beyond_url('assets/css/bos-21.css'))?>">
<style>
.play-main{width:min(1320px,calc(100% - 28px));padding-bottom:60px}
.play-hero{background:radial-gradient(circle at 86% 12%,rgba(99,102,241,.3),transparent 27%),radial-gradient(circle at 15% 90%,rgba(236,72,153,.24),transparent 34%),linear-gradient(135deg,#080f2a,#21103d 58%,#380d38);position:relative;overflow:hidden}
.play-hero-copy{position:relative;z-index:2;max-width:720px}
.play-hero-copy h1{font-size:clamp(3rem,6.5vw,6rem);line-height:.92;letter-spacing:-.06em}
.play-hero-copy h1 em{font-style:normal;background:linear-gradient(90deg,#4cf0db,#56c7ff 45%,#d270ff);-webkit-background-clip:text;background-clip:text;color:transparent}
.play-hero .badge{display:inline-flex;align-items:center;gap:7px;padding:8px 13px;border:1px solid rgba(255,255,255,.16);border-radius:999px;background:rgba(255,255,255,.06);color:#aeb6d5;font-size:.78rem;font-weight:800;margin-bottom:18px}
.play-hero .badge b{color:white}
.play-system-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:14px;margin:18px 0}
.play-system-card{display:flex;gap:14px;align-items:center;padding:18px;border:1px solid var(--bos-line);border-radius:18px;background:rgba(18,18,45,.76);text-decoration:none;color:inherit;transition:transform .2s ease,border-color .2s ease}
.play-system-card:hover{border-color:rgba(190,170,255,.45);transform:translateY(-2px)}
.play-system-card>span{display:grid;place-items:center;width:52px;height:52px;border-radius:16px;background:linear-gradient(135deg,#7e4fff,#1ecde0);font-size:1.5rem;flex:0 0 52px}
.play-system-card .sys-copy{display:grid;gap:3px;flex:1}
.play-system-card .sys-copy b{font-size:1.05rem;letter-spacing:-.01em}
.play-system-card .sys-copy small{color:var(--bos-muted);font-size:.82rem}
.play-chip{display:inline-flex;align-items:center;gap:6px;padding:5px 11px;border:1px solid; border-radius:999px;font-size:.72rem;font-weight:850;text-transform:uppercase;letter-spacing:.06em}
.play-chip.is-live{color:#51db78;border-color:rgba(81,219,120,.35);background:rgba(81,219,120,.08)}
.play-chip.is-coming{color:#ffb468;border-color:rgba(255,180,104,.35);background:rgba(255,180,104,.08)}
.play-chip.is-curated{color:#d270ff;border-color:rgba(210,112,255,.35);background:rgba(210,112,255,.08)}
.play-panel{display:grid;grid-template-columns:.72fr 1.28fr;gap:28px;margin:18px 0;padding:clamp(20px,4vw,38px);border:1px solid var(--bos-line);border-radius:28px;background:rgba(18,18,45,.76)}
.play-panel h2{font-size:clamp(1.8rem,4vw,2.7rem);margin:.3rem 0}
.play-panel p{color:var(--bos-muted);line-height:1.65}
.play-grid-3{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}
.play-card{display:flex;flex-direction:column;gap:10px;padding:20px;border:1px solid var(--bos-line);border-radius:18px;background:rgba(18,18,45,.76);color:inherit;text-decoration:none}
.play-card>span{font-size:1.6rem}
.play-card b{font-size:1rem}
.play-card small{color:var(--bos-muted);font-size:.82rem;line-height:1.5}
.play-notice{border:1px solid rgba(251,191,36,.3);background:linear-gradient(90deg,rgba(251,191,36,.08),rgba(245,158,11,.12));color:#fde68a;padding:16px 20px;border-radius:14px;margin:18px 0;font-size:.9rem;line-height:1.6}
.play-notice strong{color:#fff1b8}
@media(max-width:880px){.play-panel,.play-grid-3{grid-template-columns:1fr}}
</style>
</head><body class="bos-page play-page">
<main class="bos-main play-main">
  <section class="play-hero"><div class="play-hero-copy"><span class="bos-kicker">Beyond Play · Emulators &amp; ROMs</span><h1>Play your<br><em>library</em>,<br>everywhere.</h1><p>Beyond Play loads the game files you already own, syncs saves through Beyond ID, and runs on web, desktop and mobile. Bring your cartridges and discs—digitally.</p><div class="bos-actions"><a class="bos-btn play-primary" href="#systems"><span>▶</span> Browse systems</a><a class="bos-btn secondary" href="#client"><span>⬇</span> Get the Beyond Play client</a></div><div class="badge"><span>💾</span><b>Your files, your saves</b><span>· Cloud-synced via Beyond ID</span></div></div><div class="play-orbit" aria-hidden="true"><div class="play-core"><span>🎮</span><b>BEYOND</b><small>PLAY</small></div><i class="orbit-one"><span>NES</span></i><i class="orbit-two"><span>SNES</span></i><i class="orbit-three"><span>PS1</span></i><div class="play-wave"></div></div></section>

  <nav class="play-jump" aria-label="Beyond Play sections"><a href="#systems">Emulated systems</a><a href="#roms">ROM library</a><a href="#client">Beyond Play client</a><a href="#legal">Legal &amp; ownership</a></nav>

  <section class="play-panel" id="systems"><div class="panel-copy"><span class="bos-kicker">Emulated systems</span><h2>Supported platforms</h2><p>Each core is tuned for the Beyond ecosystem: save states, controller mapping and cross-device sync through your Beyond ID profile.</p></div><div class="play-system-grid"><?php foreach($systems as $system):?><a class="play-system-card" href="#system-<?=e((string)$system['key'])?>"><span><?=e((string)$system['icon'])?></span><div class="sys-copy"><b><?=e((string)$system['title'])?></b><small><?=e((string)$system['copy'])?></small></div><span class="play-chip is-<?=strtolower((string)$system['status'])=== 'playable'?'live':(strtolower((string)$system['status'])==='coming soon'?'coming':'curated')?>"><?=e((string)$system['status'])?></span></a><?php endforeach;?></div></section>

  <section class="play-panel" id="roms"><div class="panel-copy"><span class="bos-kicker">ROM library</span><h2>Your games, your cloud</span><p>Load legally dumped ROMs from cartridges and discs you own. Files stay tied to your Beyond ID and sync save states across web, desktop and mobile installs.</p></div><div class="play-grid-3"><a class="play-card" href="#rom-upload"><span>📂</span><b>Add a ROM</span><small>Browse and load a game file you own. Nothing is uploaded unless you choose cloud sync.</small></a><a class="play-card" href="#rom-saves"><span>💾</span><b>Save states</span><small>Pause anywhere and resume on another device. Cloud-synced through Beyond ID.</small></a><a class="play-card" href="#rom-controller"><span>🕹️</span><b>Controllers</span><small>Gamepad, keyboard and touch controls mapped per system.</small></a></div></section>

  <section class="play-panel" id="client"><div class="panel-copy"><span class="bos-kicker">Beyond Play client</span><h2>Download Beyond Play</span><p>Install the native desktop client for full-screen emulation, local file access and offline play. Web builds run instantly without installation.</p></div><div class="play-grid-3"><a class="play-card" href="https://host.beyondimagination.co.technology/" target="_blank" rel="noopener"><span>🪟</span><b>Windows</span><small>Beyond Play desktop client · x64</small></a><a class="play-card" href="https://host.beyondimagination.co.technology/" target="_blank" rel="noopener"><span>🍎</span><b>macOS</span><small>Universal binary · Apple Silicon + Intel</small></a><a class="play-card" href="#" class="disabled"><span>🐧</span><b>Linux</span><small>Coming soon · Flatpak and AppImage</small></a></div></section>

  <section class="play-notice" id="legal"><span class="bos-kicker" style="display:block;margin-bottom:6px">Legal &amp; ownership</span><strong>You must own the games you play.</strong> Beyond Play does not host, distribute or link to copyrighted ROMs, disc images or BIOS files. Load only game dumps you have created yourself from media you legally own, and only titles you have the right to use. Emulators themselves are lawful; unauthorized copying and sharing of games is not. Review each title’s license before loading it.</section>
</main>
<script>
document.querySelectorAll('.play-system-card').forEach(card=>{card.addEventListener('click',function(e){if(e.target.closest('a')===this)return});});
</script>
<style>
.play-orbit{position:relative;justify-self:center;width:min(36vw,430px);aspect-ratio:1;border:1px solid rgba(157,78,221,.3);border-radius:50%;background:radial-gradient(circle,rgba(99,102,241,.25),rgba(9,13,39,.2) 50%,transparent 68%);box-shadow:inset 0 0 75px rgba(99,102,241,.12),0 0 90px rgba(157,78,221,.15)}
.play-orbit:before,.play-orbit:after{content:"";position:absolute;inset:12%;border:1px solid rgba(255,255,255,.16);border-radius:50%;transform:rotate(58deg)}
.play-orbit:after{inset:26%;border-color:rgba(218,112,255,.22);transform:rotate(-31deg)}
.play-core{position:absolute;z-index:3;inset:31%;display:grid;place-items:center;align-content:center;border:1px solid rgba(255,255,255,.25);border-radius:32%;background:linear-gradient(145deg,rgba(157,78,221,.22),rgba(99,102,241,.62));box-shadow:0 0 44px rgba(99,102,241,.32);transform:rotate(-4deg)}
.play-core span{font-size:2rem}
.play-core b{font-size:1rem;letter-spacing:.12em}
.play-core small{color:#d2b6ff;letter-spacing:.28em}
.play-orbit>i{position:absolute;z-index:4;display:grid;place-items:center;width:54px;height:54px;border:1px solid rgba(255,255,255,.3);border-radius:18px;background:#101431;box-shadow:0 8px 30px rgba(0,0,0,.35)}
.play-orbit>i span{font-size:1rem;font-weight:800}
.play-orbit .orbit-one{top:18%;left:8%}
.play-orbit .orbit-two{top:34%;right:10%}
.play-orbit .orbit-three{bottom:20%;left:22%}
.play-wave{position:absolute;inset:8%;border:1px dashed rgba(255,255,255,.14);border-radius:50%;animation:playWave 10s linear infinite}
@keyframes playWave{to{transform:rotate(360deg)}}
@media(max-width:620px){.play-main{width:min(100% - 18px,1320px)}.play-hero{padding:28px 18px}.play-orbit{width:min(72vw,400px)}.play-system-grid{grid-template-columns:1fr}.play-grid-3{grid-template-columns:1fr}.play-panel{padding:20px 15px}}
</style>
<?php bos_page_end(); ?>
