<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/ecosystem.php';
$signedIn = !empty($_SESSION['user_id']);
$channels = json_decode((string)file_get_contents(__DIR__ . '/data/channels.json'), true) ?: [];

$slug = preg_replace('/[^a-z0-9-]/', '', strtolower((string)($_GET['channel'] ?? $_GET['slug'] ?? 'space-tv')));
$activeChannel = null;
foreach ($channels as $ch) {
    if (($ch['slug'] ?? '') === $slug) {
        $activeChannel = $ch;
        break;
    }
}
if (!$activeChannel && !empty($channels)) {
    $activeChannel = $channels[0];
    $slug = (string)($activeChannel['slug'] ?? 'beyond-cartoons');
}
$channelName = (string)($activeChannel['name'] ?? 'Space TV');
$channelIcon = (string)($activeChannel['icon'] ?? '📺');

$initialSet = preg_replace('/[^a-z0-9-]/', '', strtolower((string)($_GET['set'] ?? 'theater')));
if (!in_array($initialSet, ['theater', 'newsroom', 'retro', 'orbital'], true)) {
    $initialSet = 'theater';
}

// Determine initial video source for 3D screen
$streamUrl = '';
if (!empty($activeChannel['stream_endpoint'])) {
    $streamUrl = (string)$activeChannel['stream_endpoint'];
} elseif ($slug === 'space-tv') {
    $streamUrl = '/beyond-tv/assets/media/space-tv/cosmic-compass-2026-10-03.mp4';
}

$embedUrl = (string)($activeChannel['embed_url'] ?? '');
if (!$embedUrl && ($activeChannel['source_type'] ?? '') === 'youtube_embed' && !empty($activeChannel['youtube_id'])) {
    $embedUrl = 'https://www.youtube-nocookie.com/embed/' . urlencode((string)$activeChannel['youtube_id']) . '?autoplay=1&mute=1&playsinline=1';
} elseif (!$embedUrl && ($activeChannel['source_type'] ?? '') === 'custom_iframe_embed') {
    $embedUrl = 'https://globalnews.ca/video/embed/12127351/';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
  <meta name="theme-color" content="#070914">
  <title><?=htmlspecialchars($channelName)?> — 3D Virtual Studio & Theater Orbit Views | Beyond TV</title>
  <link rel="stylesheet" href="/beyond-tv/assets/css/app.css?v=3.1.0">
  <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/three@0.128.0/examples/js/controls/OrbitControls.js"></script>
  <style>
    :root {
      --studio-accent: #6366f1;
      --studio-accent-glow: rgba(99, 102, 241, 0.45);
      --studio-bg: #070914;
    }
    * { box-sizing: border-box; }
    html, body {
      height: 100%;
      margin: 0;
      background: var(--studio-bg);
      color: #fff;
      overflow: hidden;
      font-family: Inter, system-ui, -apple-system, sans-serif;
      user-select: none;
      -webkit-user-select: none;
    }
    #studio-viewport {
      position: absolute;
      inset: 0;
      width: 100%;
      height: 100%;
      z-index: 1;
      touch-action: none;
    }
    .studio-hud {
      position: absolute;
      inset: 0;
      z-index: 10;
      pointer-events: none;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      padding: clamp(12px, 2.2vw, 24px);
    }
    .studio-hud > * {
      pointer-events: auto;
    }
    .hud-top {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
      flex-wrap: wrap;
    }
    .hud-badge-group {
      display: inline-flex;
      align-items: center;
      gap: 10px;
    }
    .hud-badge {
      display: inline-flex;
      align-items: center;
      gap: 10px;
      padding: 8px 16px;
      background: rgba(9, 12, 33, 0.88);
      border: 1px solid rgba(255, 255, 255, 0.16);
      border-radius: 999px;
      backdrop-filter: blur(16px);
      box-shadow: 0 10px 30px rgba(0,0,0,0.5);
    }
    .hud-badge .live-dot {
      width: 9px;
      height: 9px;
      border-radius: 50%;
      background: #22c55e;
      box-shadow: 0 0 12px #22c55e;
      animation: livePulse 1.8s infinite;
    }
    @keyframes livePulse { 50% { opacity: 0.35; transform: scale(0.85); } }
    .hud-badge strong { font-size: 0.92rem; letter-spacing: 0.02em; }
    .hud-badge span { color: #94a3b8; font-size: 0.78rem; font-weight: 700; text-transform: uppercase; }

    .hud-actions {
      display: flex;
      align-items: center;
      gap: 8px;
      flex-wrap: wrap;
    }
    .hud-btn {
      display: inline-flex;
      align-items: center;
      gap: 7px;
      padding: 8px 14px;
      border-radius: 12px;
      border: 1px solid rgba(255, 255, 255, 0.18);
      background: rgba(15, 20, 48, 0.85);
      color: #e2e8f0;
      font-size: 0.82rem;
      font-weight: 700;
      cursor: pointer;
      text-decoration: none;
      backdrop-filter: blur(14px);
      transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .hud-btn:hover {
      background: rgba(99, 102, 241, 0.35);
      border-color: #818cf8;
      color: #fff;
      transform: translateY(-2px);
    }
    .hud-btn.active {
      background: #4f46e5;
      border-color: #818cf8;
      color: #fff;
      box-shadow: 0 0 16px rgba(99, 102, 241, 0.5);
    }
    .hud-btn.orbiting {
      background: linear-gradient(135deg, rgba(99, 102, 241, 0.5), rgba(168, 85, 247, 0.5));
      border-color: #c084fc;
      color: #fff;
      box-shadow: 0 0 18px rgba(168, 85, 247, 0.5);
    }
    .hud-btn.orbiting .spin-icon {
      animation: spin 3s linear infinite;
    }
    @keyframes spin { 100% { transform: rotate(360deg); } }

    .hud-bottom {
      display: flex;
      flex-direction: column;
      gap: 12px;
    }
    .control-deck {
      display: flex;
      justify-content: space-between;
      align-items: flex-end;
      gap: 14px;
      flex-wrap: wrap;
    }
    .control-cluster {
      display: flex;
      flex-direction: column;
      gap: 6px;
      background: rgba(9, 12, 33, 0.88);
      padding: 10px 14px;
      border-radius: 16px;
      border: 1px solid rgba(255, 255, 255, 0.14);
      backdrop-filter: blur(16px);
      box-shadow: 0 12px 35px rgba(0,0,0,0.45);
    }
    .control-cluster label {
      font-size: 0.68rem;
      font-weight: 850;
      letter-spacing: 0.12em;
      color: #94a3b8;
      text-transform: uppercase;
      display: flex;
      align-items: center;
      gap: 6px;
    }
    .control-row {
      display: flex;
      gap: 6px;
      flex-wrap: wrap;
    }
    .control-pill {
      padding: 6px 12px;
      border-radius: 10px;
      border: 1px solid rgba(255, 255, 255, 0.1);
      background: rgba(255, 255, 255, 0.05);
      color: #cbd5e1;
      font-size: 0.78rem;
      font-weight: 700;
      cursor: pointer;
      transition: all 0.18s ease;
      display: inline-flex;
      align-items: center;
      gap: 5px;
    }
    .control-pill:hover, .control-pill.is-active {
      background: #4f46e5;
      color: #fff;
      border-color: #818cf8;
      box-shadow: 0 0 14px rgba(99, 102, 241, 0.45);
    }

    /* Embedded Video / Canvas overlay if stream is iframe */
    #embed-hud-wrapper {
      position: absolute;
      right: 24px;
      top: 80px;
      width: min(380px, 45vw);
      aspect-ratio: 16/9;
      border-radius: 16px;
      overflow: hidden;
      border: 1px solid rgba(99, 102, 241, 0.45);
      box-shadow: 0 18px 45px rgba(0,0,0,0.65);
      background: #000;
      display: none;
      z-index: 15;
    }
    #embed-hud-wrapper iframe {
      width: 100%;
      height: 100%;
      border: 0;
    }
    #embed-hud-wrapper .pip-header {
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      padding: 4px 10px;
      background: rgba(0,0,0,0.7);
      font-size: 10px;
      font-weight: 800;
      display: flex;
      justify-content: space-between;
      color: #94a3b8;
    }

    /* Channel Selector Drawer */
    #channel-drawer {
      position: fixed;
      left: 0;
      top: 0;
      bottom: 0;
      width: min(340px, 85vw);
      background: rgba(8, 11, 28, 0.96);
      border-right: 1px solid rgba(255, 255, 255, 0.14);
      backdrop-filter: blur(24px);
      z-index: 50;
      transform: translateX(-100%);
      transition: transform 0.28s cubic-bezier(0.16, 1, 0.3, 1);
      display: flex;
      flex-direction: column;
      padding: 20px;
    }
    #channel-drawer.open {
      transform: translateX(0);
    }
    .drawer-head {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 16px;
    }
    .drawer-head h3 { margin: 0; font-size: 1.15rem; }
    .drawer-list {
      flex: 1;
      overflow-y: auto;
      display: flex;
      flex-direction: column;
      gap: 6px;
      padding-right: 4px;
    }
    .channel-item {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 10px 12px;
      border-radius: 12px;
      border: 1px solid transparent;
      background: rgba(255, 255, 255, 0.04);
      color: #e2e8f0;
      text-decoration: none;
      font-size: 0.86rem;
      font-weight: 700;
      transition: all 0.18s ease;
    }
    .channel-item:hover, .channel-item.active {
      background: rgba(99, 102, 241, 0.25);
      border-color: #6366f1;
      color: #fff;
    }

    #video-source {
      display: none;
    }

    /* Cinematic Orbit Indicator Overlay */
    .orbit-toast {
      position: absolute;
      top: 76px;
      left: 50%;
      transform: translateX(-50%) translateY(-10px);
      background: rgba(15, 23, 42, 0.9);
      border: 1px solid rgba(99, 102, 241, 0.45);
      box-shadow: 0 10px 25px rgba(0,0,0,0.5);
      padding: 6px 14px;
      border-radius: 999px;
      font-size: 0.78rem;
      font-weight: 800;
      color: #c4b5fd;
      display: flex;
      align-items: center;
      gap: 7px;
      opacity: 0;
      pointer-events: none;
      transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
      z-index: 20;
    }
    .orbit-toast.show {
      opacity: 1;
      transform: translateX(-50%) translateY(0);
    }
  </style>
</head>
<body>

  <!-- Hidden Video for 3D VideoTexture -->
  <video id="video-source" src="<?=htmlspecialchars($streamUrl)?>" playsinline loop muted crossorigin="anonymous"></video>

  <!-- 3D Canvas Viewport -->
  <div id="studio-viewport"></div>

  <!-- HUD Overlay -->
  <div class="studio-hud">
    <div class="hud-top">
      <div class="hud-badge-group">
        <div class="hud-badge">
          <span class="live-dot"></span>
          <strong><?=htmlspecialchars($channelName)?></strong>
          <span id="program-badge">3D Virtual Theater</span>
        </div>
      </div>
      <div class="hud-actions">
        <button class="hud-btn" id="audioToggleBtn" type="button" title="Toggle Stream Audio">🔇 Sound Off</button>
        <button class="hud-btn" id="autoOrbitBtn" type="button" title="Cinematic 360° Auto-Orbit Camera">
          <span class="spin-icon">🔄</span> Auto-Orbit
        </button>
        <button class="hud-btn" id="openDrawerBtn" type="button">📡 Channels</button>
        <button class="hud-btn" id="togglePipBtn" type="button" title="Toggle Stream Overlay">🔲 Screen Overlay</button>
        <button class="hud-btn" id="fullscreenBtn" type="button" title="Toggle Fullscreen">⛶ Fullscreen</button>
        <a class="hud-btn" href="/beyond-tv/channel.php?slug=<?=urlencode($slug)?>">← Standard 2D View</a>
      </div>
    </div>

    <!-- Orbit Toast Notice -->
    <div class="orbit-toast" id="orbitToast">
      <span>🎥</span>
      <span id="orbitToastText">Orbit View: Sweet Spot</span>
    </div>

    <div class="hud-bottom">
      <div class="control-deck">
        <!-- Studio & Theater Set Selector -->
        <div class="control-cluster">
          <label>Virtual Environment</label>
          <div class="control-row" id="set-controls">
            <button class="control-pill <?= $initialSet === 'theater' ? 'is-active' : '' ?>" data-set="theater" type="button">🎭 Grand Cinema Theater</button>
            <button class="control-pill <?= $initialSet === 'newsroom' ? 'is-active' : '' ?>" data-set="newsroom" type="button">🎙️ Cyber Newsroom</button>
            <button class="control-pill <?= $initialSet === 'retro' ? 'is-active' : '' ?>" data-set="retro" type="button">📺 1980s Retro CRT</button>
            <button class="control-pill <?= $initialSet === 'orbital' ? 'is-active' : '' ?>" data-set="orbital" type="button">🚀 Orbital Space Deck</button>
          </div>
        </div>

        <!-- Theater Orbit Views / Camera Angle Presets -->
        <div class="control-cluster" id="camera-cluster">
          <label id="camera-cluster-label">Theater Orbit View</label>
          <div class="control-row" id="camera-controls">
            <!-- Dynamically populated by JS based on active set -->
          </div>
        </div>

        <!-- Ambience Lighting -->
        <div class="control-cluster">
          <label>Lighting Mood</label>
          <div class="control-row" id="light-controls">
            <button class="control-pill is-active" data-light="cinema" type="button">🍿 Cinema Dim</button>
            <button class="control-pill" data-light="cyber" type="button">💜 Neon</button>
            <button class="control-pill" data-light="warm" type="button">🌅 Warm</button>
            <button class="control-pill" data-light="dark" type="button">🎬 Dark</button>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Picture-in-Picture / Stream View -->
  <?php if (!empty($embedUrl)): ?>
    <div id="embed-hud-wrapper">
      <div class="pip-header"><span>LIVE BROADCAST FEED</span><span>INTERACTIVE</span></div>
      <iframe src="<?=htmlspecialchars($embedUrl)?>" allow="autoplay; fullscreen" loading="lazy"></iframe>
    </div>
  <?php endif; ?>

  <!-- Channel Drawer -->
  <aside id="channel-drawer">
    <div class="drawer-head">
      <h3>Select Channel</h3>
      <button class="hud-btn" id="closeDrawerBtn" type="button">✕</button>
    </div>
    <div class="drawer-list">
      <?php foreach ($channels as $ch): ?>
        <a class="channel-item <?=($ch['slug'] ?? '') === $slug ? 'active' : ''?>" href="/beyond-tv/studio.php?channel=<?=urlencode((string)$ch['slug'])?>&set=<?=urlencode($initialSet)?>">
          <span><?=htmlspecialchars((string)($ch['icon'] ?? '📺'))?></span>
          <span><?=htmlspecialchars((string)$ch['name'])?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </aside>

  <script>
  (() => {
    'use strict';

    const currentSlug = '<?=addslashes($slug)?>';
    let currentSet = '<?=addslashes($initialSet)?>';
    let autoOrbit = false;

    // UI Drawer & PIP Controls
    const drawer = document.getElementById('channel-drawer');
    document.getElementById('openDrawerBtn').onclick = () => drawer.classList.add('open');
    document.getElementById('closeDrawerBtn').onclick = () => drawer.classList.remove('open');
    const pip = document.getElementById('embed-hud-wrapper');
    const pipBtn = document.getElementById('togglePipBtn');
    if (pip && pipBtn) {
      pipBtn.onclick = () => {
        pip.style.display = pip.style.display === 'block' ? 'none' : 'block';
      };
    }

    // Fullscreen API
    const fullscreenBtn = document.getElementById('fullscreenBtn');
    if (fullscreenBtn) {
      fullscreenBtn.onclick = () => {
        if (!document.fullscreenElement) {
          document.documentElement.requestFullscreen().catch(() => {});
        } else {
          document.exitFullscreen().catch(() => {});
        }
      };
    }

    // Audio & Video Management
    const video = document.getElementById('video-source');
    const audioBtn = document.getElementById('audioToggleBtn');
    let videoTexture = null;

    if (video) {
      video.muted = true;
      video.play().catch(() => {
        window.addEventListener('click', () => video.play(), { once: true });
      });
      videoTexture = new THREE.VideoTexture(video);
      videoTexture.minFilter = THREE.LinearFilter;
      videoTexture.magFilter = THREE.LinearFilter;
      videoTexture.format = THREE.RGBAFormat;
    }

    if (audioBtn && video) {
      audioBtn.onclick = () => {
        if (video.muted) {
          video.muted = false;
          video.volume = 1.0;
          audioBtn.classList.add('active');
          audioBtn.textContent = '🔊 Sound On';
        } else {
          video.muted = true;
          audioBtn.classList.remove('active');
          audioBtn.textContent = '🔇 Sound Off';
        }
      };
    }

    // Resolve live stream URL from channel-stream endpoint dynamically
    async function resolveLiveChannelStream() {
      try {
        const res = await fetch(`/beyond-tv/api/channel-stream.php?slug=${encodeURIComponent(currentSlug)}`);
        if (!res.ok) return;
        const data = await res.json();
        if (data.ok && data.sources && data.sources.length > 0) {
          const src = data.sources[0];
          if (src && src.url && video) {
            const currentSrc = video.currentSrc || video.src;
            if (currentSrc !== src.url) {
              video.src = src.url;
              if (src.offset && !isNaN(src.offset)) {
                video.currentTime = Math.max(0, parseFloat(src.offset));
              }
              video.play().catch(() => {});
            }
            const progBadge = document.getElementById('program-badge');
            if (progBadge && (src.title || data.channel?.programme)) {
              progBadge.textContent = src.title || data.channel.programme;
            }
          }
        }
      } catch (err) {
        console.warn('Channel stream lookup error:', err);
      }
    }
    resolveLiveChannelStream();

    // Canvas fallback generator if stream is external / YouTube
    function createBroadcastCanvas() {
      const c = document.createElement('canvas');
      c.width = 1280;
      c.height = 720;
      const ctx = c.getContext('2d');
      function draw() {
        // Deep cinema gradient
        const grad = ctx.createLinearGradient(0, 0, 1280, 720);
        grad.addColorStop(0, '#060814');
        grad.addColorStop(0.5, '#0f172a');
        grad.addColorStop(1, '#1e1b4b');
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, 1280, 720);

        ctx.strokeStyle = '#6366f1';
        ctx.lineWidth = 6;
        ctx.strokeRect(28, 28, 1224, 664);

        // Header Kicker
        ctx.fillStyle = '#818cf8';
        ctx.font = 'bold 36px Inter, sans-serif';
        ctx.fillText('BEYOND TV 3D CINEMA BROADCAST FEED', 60, 100);

        // Center Ident
        ctx.fillStyle = '#ffffff';
        ctx.font = '900 76px Inter, sans-serif';
        ctx.fillText('<?=addslashes($channelName)?>', 60, 240);

        ctx.fillStyle = '#94a3b8';
        ctx.font = '600 32px Inter, sans-serif';
        ctx.fillText('LIVE STREAMING IN 3D VIRTUAL THEATER', 60, 305);

        // Dynamic Time code
        const t = new Date().toTimeString().split(' ')[0];
        ctx.fillStyle = '#22c55e';
        ctx.font = 'bold 36px monospace';
        ctx.fillText('UTC ' + t + ' · [LIVE 3D FEED ACTIVE]', 60, 620);
      }
      draw();
      const tex = new THREE.CanvasTexture(c);
      setInterval(() => { draw(); tex.needsUpdate = true; }, 1000);
      return tex;
    }

    const screenTexture = videoTexture || createBroadcastCanvas();

    // Scene & Renderer Setup
    const container = document.getElementById('studio-viewport');
    const scene = new THREE.Scene();
    scene.background = new THREE.Color(0x050711);
    scene.fog = new THREE.FogExp2(0x050711, 0.028);

    const camera = new THREE.PerspectiveCamera(52, window.innerWidth / window.innerHeight, 0.1, 120);
    const renderer = new THREE.WebGLRenderer({ antialias: true, powerPreference: 'high-performance' });
    renderer.setSize(window.innerWidth, window.innerHeight);
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.15;
    container.appendChild(renderer.domElement);

    const controls = new THREE.OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true;
    controls.dampingFactor = 0.05;
    controls.maxPolarAngle = Math.PI / 2 + 0.04;
    controls.minDistance = 2.0;
    controls.maxDistance = 28;

    // Lighting Rigs
    const ambientLight = new THREE.AmbientLight(0xffffff, 0.35);
    scene.add(ambientLight);

    const mainSpot = new THREE.SpotLight(0x818cf8, 2.8);
    mainSpot.position.set(0, 9, 6);
    mainSpot.angle = Math.PI / 3.8;
    mainSpot.penumbra = 0.65;
    scene.add(mainSpot);

    const rimLight = new THREE.PointLight(0xec4899, 2.0, 25);
    rimLight.position.set(-8, 5, -5);
    scene.add(rimLight);

    const fillLight = new THREE.PointLight(0x22d3ee, 1.8, 25);
    fillLight.position.set(8, 4, -3);
    scene.add(fillLight);

    // Screen dynamic glow light
    const screenGlowLight = new THREE.PointLight(0x6366f1, 2.5, 18);
    screenGlowLight.position.set(0, 3.2, -6.5);
    scene.add(screenGlowLight);

    // Virtual Sets Group
    const setGroup = new THREE.Group();
    scene.add(setGroup);

    // Dynamic Objects
    let studioScreen = null;
    let animatedItem = null;
    let projectorBeam = null;
    let dustParticles = null;

    // ==========================================
    // 1. GRAND CINEMA THEATER SET (Flagship)
    // ==========================================
    function buildTheater() {
      setGroup.clear();
      scene.background.setHex(0x04050d);
      scene.fog.color.setHex(0x04050d);

      // Theater Floor & Stadium Tiered Risers
      const carpetMat = new THREE.MeshStandardMaterial({
        color: 0x090b1c,
        roughness: 0.88,
        metalness: 0.12
      });

      // Front Stage Base
      const stageGeo = new THREE.BoxGeometry(22, 0.6, 6);
      const stage = new THREE.Mesh(stageGeo, carpetMat);
      stage.position.set(0, -1.0, -8.5);
      setGroup.add(stage);

      // Stage Rim Glow
      const stageGlowGeo = new THREE.BoxGeometry(22.1, 0.04, 0.08);
      const stageGlowMat = new THREE.MeshBasicMaterial({ color: 0x6366f1 });
      const stageGlow = new THREE.Mesh(stageGlowGeo, stageGlowMat);
      stageGlow.position.set(0, -0.7, -5.5);
      setGroup.add(stageGlow);

      // 4 Stadium Tiered Rows
      const stepLightingMat = new THREE.MeshBasicMaterial({ color: 0x818cf8 });
      for (let r = 0; r < 4; r++) {
        const riserWidth = 24;
        const riserDepth = 2.8;
        const riserHeight = 0.5;
        const riserY = -0.9 + (r * 0.45);
        const riserZ = -2.0 + (r * 2.8);

        const riserGeo = new THREE.BoxGeometry(riserWidth, riserHeight, riserDepth);
        const riser = new THREE.Mesh(riserGeo, carpetMat);
        riser.position.set(0, riserY, riserZ);
        setGroup.add(riser);

        // LED Step Edge Strip
        const stepStrip = new THREE.Mesh(new THREE.BoxGeometry(riserWidth, 0.03, 0.06), stepLightingMat);
        stepStrip.position.set(0, riserY + 0.25, riserZ - (riserDepth / 2));
        setGroup.add(stepStrip);
      }

      // Plush Velvet Theater Seats (Curved Stadium Rows)
      const seatVelvetMat = new THREE.MeshStandardMaterial({
        color: 0x4a044e, // Deep royal velvet plum
        roughness: 0.75,
        metalness: 0.1
      });
      const metalFrameMat = new THREE.MeshStandardMaterial({
        color: 0x0f172a,
        roughness: 0.4,
        metalness: 0.8
      });

      for (let r = 0; r < 4; r++) {
        const rowZ = -2.0 + (r * 2.8);
        const rowY = -0.65 + (r * 0.45);
        const seatsInRow = 9;
        const radius = 18 - (r * 0.5);

        for (let s = 0; s < seatsInRow; s++) {
          const angle = (s - (seatsInRow - 1) / 2) * 0.12;
          const sx = Math.sin(angle) * radius;
          const sz = rowZ + (Math.cos(angle) * 3 - 3);

          const seatGroup = new THREE.Group();
          seatGroup.position.set(sx, rowY, sz);
          seatGroup.rotation.y = angle * 0.5;

          // Cushion
          const cushion = new THREE.Mesh(new THREE.BoxGeometry(0.72, 0.16, 0.68), seatVelvetMat);
          seatGroup.add(cushion);

          // Backrest (tilted slightly back)
          const backrest = new THREE.Mesh(new THREE.BoxGeometry(0.72, 0.82, 0.15), seatVelvetMat);
          backrest.position.set(0, 0.42, 0.28);
          backrest.rotation.x = 0.12;
          seatGroup.add(backrest);

          // Armrests
          const armGeo = new THREE.BoxGeometry(0.09, 0.42, 0.56);
          const armL = new THREE.Mesh(armGeo, metalFrameMat);
          armL.position.set(-0.41, 0.2, 0);
          const armR = new THREE.Mesh(armGeo, metalFrameMat);
          armR.position.set(0.41, 0.2, 0);
          seatGroup.add(armL);
          seatGroup.add(armR);

          setGroup.add(seatGroup);
        }
      }

      // Massive Curved Cinema Screen (16:9 ratio)
      const screenRadius = 28;
      const screenWidthAngle = 0.52; // ~14 units wide
      const screenHeight = 8.2;
      const screenGeo = new THREE.CylinderGeometry(
        screenRadius,
        screenRadius,
        screenHeight,
        48,
        1,
        true,
        Math.PI - screenWidthAngle / 2,
        screenWidthAngle
      );
      const screenMat = new THREE.MeshBasicMaterial({ map: screenTexture, side: THREE.DoubleSide });
      studioScreen = new THREE.Mesh(screenGeo, screenMat);
      studioScreen.position.set(0, 3.4, -9.2 + screenRadius);
      studioScreen.rotation.y = Math.PI;
      setGroup.add(studioScreen);

      // Matte Black Bezel / Frame
      const bezelGeo = new THREE.CylinderGeometry(
        screenRadius + 0.08,
        screenRadius + 0.08,
        screenHeight + 0.4,
        48,
        1,
        true,
        Math.PI - (screenWidthAngle + 0.02) / 2,
        screenWidthAngle + 0.02
      );
      const bezelMat = new THREE.MeshStandardMaterial({ color: 0x0a0d18, metalness: 0.9, roughness: 0.2 });
      const bezel = new THREE.Mesh(bezelGeo, bezelMat);
      bezel.position.set(0, 3.4, -9.2 + screenRadius);
      bezel.rotation.y = Math.PI;
      setGroup.add(bezel);

      // Backlight Glow Behind Screen
      const backHalo = new THREE.PointLight(0x818cf8, 3.5, 22);
      backHalo.position.set(0, 3.4, -9.8);
      setGroup.add(backHalo);

      // Acoustic Paneled Side Walls & Ambient Sconces
      const wallMat = new THREE.MeshStandardMaterial({ color: 0x070914, roughness: 0.9, metalness: 0.1 });
      const leftWall = new THREE.Mesh(new THREE.BoxGeometry(0.5, 12, 30), wallMat);
      leftWall.position.set(-14, 4, 0);
      const rightWall = new THREE.Mesh(new THREE.BoxGeometry(0.5, 12, 30), wallMat);
      rightWall.position.set(14, 4, 0);
      setGroup.add(leftWall);
      setGroup.add(rightWall);

      // Warm Wall Sconces
      for (let wz = -6; wz <= 10; wz += 6) {
        [-13.7, 13.7].forEach(wx => {
          const sconce = new THREE.Mesh(new THREE.CylinderGeometry(0.12, 0.12, 0.6, 12), new THREE.MeshBasicMaterial({ color: 0xf59e0b }));
          sconce.position.set(wx, 3.5, wz);
          setGroup.add(sconce);

          const sLight = new THREE.PointLight(0xf59e0b, 0.8, 8);
          sLight.position.set(wx > 0 ? wx - 0.4 : wx + 0.4, 3.5, wz);
          setGroup.add(sLight);
        });
      }

      // Rear Projector Booth Window
      const boothWindow = new THREE.Mesh(
        new THREE.BoxGeometry(2.4, 1.2, 0.1),
        new THREE.MeshBasicMaterial({ color: 0xbae6fd })
      );
      boothWindow.position.set(0, 6.2, 12.0);
      setGroup.add(boothWindow);

      // Volumetric Projector Light Beam
      const beamGeo = new THREE.CylinderGeometry(0.3, 7.5, 21, 32, 1, true);
      const beamMat = new THREE.MeshBasicMaterial({
        color: 0x93c5fd,
        transparent: true,
        opacity: 0.07,
        side: THREE.DoubleSide,
        depthWrite: false,
        blending: THREE.AdditiveBlending
      });
      projectorBeam = new THREE.Mesh(beamGeo, beamMat);
      projectorBeam.position.set(0, 4.8, 1.5);
      projectorBeam.rotation.x = 0.13;
      setGroup.add(projectorBeam);

      // Swirling Dust Motes in Projector Beam
      const dustGeo = new THREE.BufferGeometry();
      const dustCount = 140;
      const dustPos = new Float32Array(dustCount * 3);
      for (let i = 0; i < dustCount; i++) {
        dustPos[i * 3] = (Math.random() - 0.5) * 5.0;
        dustPos[i * 3 + 1] = 3.0 + Math.random() * 3.5;
        dustPos[i * 3 + 2] = -6.0 + Math.random() * 16.0;
      }
      dustGeo.setAttribute('position', new THREE.BufferAttribute(dustPos, 3));
      const dustMat = new THREE.PointsMaterial({
        color: 0xe0f2fe,
        size: 0.12,
        transparent: true,
        opacity: 0.65,
        blending: THREE.AdditiveBlending
      });
      dustParticles = new THREE.Points(dustGeo, dustMat);
      setGroup.add(dustParticles);

      animatedItem = dustParticles;
    }

    // ==========================================
    // 2. CYBER NEWSROOM SET
    // ==========================================
    function buildNewsroom() {
      setGroup.clear();
      scene.background.setHex(0x060814);
      scene.fog.color.setHex(0x060814);

      // Curved News Desk
      const deskGeo = new THREE.CylinderGeometry(2.4, 2.8, 1.2, 32, 1, false, 0, Math.PI);
      const deskMat = new THREE.MeshStandardMaterial({ color: 0x111633, metalness: 0.7, roughness: 0.25 });
      const desk = new THREE.Mesh(deskGeo, deskMat);
      desk.rotation.y = Math.PI / 2;
      desk.position.set(0, -0.6, 1.5);
      setGroup.add(desk);

      // Desk Trim Glow
      const ringGeo = new THREE.TorusGeometry(2.42, 0.04, 16, 64, Math.PI);
      const ringMat = new THREE.MeshBasicMaterial({ color: 0x6366f1 });
      const ring = new THREE.Mesh(ringGeo, ringMat);
      ring.rotation.x = Math.PI / 2;
      ring.position.set(0, 0.01, 1.5);
      setGroup.add(ring);

      // Main Broadcast Display
      const screenGeo = new THREE.PlaneGeometry(6.8, 3.8);
      const screenMat = new THREE.MeshBasicMaterial({ map: screenTexture });
      studioScreen = new THREE.Mesh(screenGeo, screenMat);
      studioScreen.position.set(0, 2.3, -3.5);
      setGroup.add(studioScreen);

      // Screen Bezel
      const bezelGeo = new THREE.BoxGeometry(7.0, 4.0, 0.15);
      const bezelMat = new THREE.MeshStandardMaterial({ color: 0x1e293b, metalness: 0.8, roughness: 0.2 });
      const bezel = new THREE.Mesh(bezelGeo, bezelMat);
      bezel.position.set(0, 2.3, -3.58);
      setGroup.add(bezel);

      // Floating Kinetic Gyroscope Ident over desk
      const gyroGroup = new THREE.Group();
      const r1 = new THREE.Mesh(new THREE.TorusGeometry(0.65, 0.035, 16, 64), new THREE.MeshStandardMaterial({ color: 0xf59e0b, metalness: 0.9, roughness: 0.1 }));
      const r2 = new THREE.Mesh(new THREE.TorusGeometry(0.48, 0.03, 16, 64), new THREE.MeshStandardMaterial({ color: 0x6366f1, metalness: 0.8, roughness: 0.2 }));
      const core = new THREE.Mesh(new THREE.SphereGeometry(0.2, 32, 32), new THREE.MeshBasicMaterial({ color: 0x38bdf8 }));
      gyroGroup.add(r1); gyroGroup.add(r2); gyroGroup.add(core);
      gyroGroup.position.set(0, 0.8, 1.5);
      animatedItem = gyroGroup;
      setGroup.add(gyroGroup);

      // Grid Floor
      const grid = new THREE.GridHelper(30, 30, 0x6366f1, 0x1e1b4b);
      grid.position.y = -1.19;
      setGroup.add(grid);
    }

    // ==========================================
    // 3. 1980s RETRO CRT SET
    // ==========================================
    function buildRetro() {
      setGroup.clear();
      scene.background.setHex(0x130d1b);
      scene.fog.color.setHex(0x130d1b);

      // CRT TV Body
      const tvBodyGeo = new THREE.BoxGeometry(4.4, 3.5, 2.8);
      const woodMat = new THREE.MeshStandardMaterial({ color: 0x452210, roughness: 0.7, metalness: 0.1 });
      const tvBody = new THREE.Mesh(tvBodyGeo, woodMat);
      tvBody.position.set(0, 0.6, 0);
      setGroup.add(tvBody);

      // Curved Screen
      const crtGeo = new THREE.CylinderGeometry(2.3, 2.3, 2.4, 32, 1, false, -Math.PI / 4, Math.PI / 2);
      const crtMat = new THREE.MeshBasicMaterial({ map: screenTexture });
      studioScreen = new THREE.Mesh(crtGeo, crtMat);
      studioScreen.rotation.y = Math.PI / 2;
      studioScreen.position.set(0, 0.7, 1.05);
      setGroup.add(studioScreen);

      // Antenna
      const antGeo = new THREE.CylinderGeometry(0.03, 0.03, 2.2);
      const antMat = new THREE.MeshStandardMaterial({ color: 0xc0c0c0, metalness: 0.95 });
      const a1 = new THREE.Mesh(antGeo, antMat); a1.rotation.z = 0.45; a1.position.set(0.6, 2.9, 0);
      const a2 = new THREE.Mesh(antGeo, antMat); a2.rotation.z = -0.45; a2.position.set(-0.6, 2.9, 0);
      setGroup.add(a1); setGroup.add(a2);

      // TV Knobs
      const knobGeo = new THREE.CylinderGeometry(0.25, 0.25, 0.1, 16);
      const knobMat = new THREE.MeshStandardMaterial({ color: 0xd4af37, metalness: 0.85 });
      const k1 = new THREE.Mesh(knobGeo, knobMat); k1.rotation.x = Math.PI / 2; k1.position.set(1.5, 1.4, 1.45);
      const k2 = new THREE.Mesh(knobGeo, knobMat); k2.rotation.x = Math.PI / 2; k2.position.set(1.5, 0.8, 1.45);
      setGroup.add(k1); setGroup.add(k2);

      // Retro Living Room Rug
      const rug = new THREE.Mesh(
        new THREE.PlaneGeometry(8, 6),
        new THREE.MeshStandardMaterial({ color: 0xb45309, roughness: 0.9 })
      );
      rug.rotation.x = -Math.PI / 2;
      rug.position.set(0, -1.18, 1.5);
      setGroup.add(rug);

      animatedItem = null;
    }

    // ==========================================
    // 4. ORBITAL SPACE DECK SET
    // ==========================================
    function buildOrbital() {
      setGroup.clear();
      scene.background.setHex(0x02040a);
      scene.fog.color.setHex(0x02040a);

      // Rotating Earth Globe
      const earthGeo = new THREE.SphereGeometry(6.5, 64, 64);
      const earthMat = new THREE.MeshStandardMaterial({ color: 0x1d4ed8, roughness: 0.55, metalness: 0.2 });
      const earth = new THREE.Mesh(earthGeo, earthMat);
      earth.position.set(11, 4.5, -24);
      setGroup.add(earth);

      // Starfield Particles
      const starGeo = new THREE.BufferGeometry();
      const starCount = 800;
      const starPos = new Float32Array(starCount * 3);
      for (let i = 0; i < starCount * 3; i++) {
        starPos[i] = (Math.random() - 0.5) * 70;
      }
      starGeo.setAttribute('position', new THREE.BufferAttribute(starPos, 3));
      const starMat = new THREE.PointsMaterial({ color: 0xffffff, size: 0.18 });
      const stars = new THREE.Points(starGeo, starMat);
      setGroup.add(stars);

      // Panoramic Curved Holo-Screen
      const holoGeo = new THREE.CylinderGeometry(5.6, 5.6, 3.1, 32, 1, true, -Math.PI / 3, (2 * Math.PI) / 3);
      const holoMat = new THREE.MeshBasicMaterial({
        map: screenTexture,
        side: THREE.DoubleSide,
        transparent: true,
        opacity: 0.94
      });
      studioScreen = new THREE.Mesh(holoGeo, holoMat);
      studioScreen.position.set(0, 1.6, -1.5);
      setGroup.add(studioScreen);

      // Orbital Pedestal
      const pedGeo = new THREE.CylinderGeometry(1.3, 1.9, 0.6, 24);
      const pedMat = new THREE.MeshStandardMaterial({ color: 0x0f172a, metalness: 0.8, roughness: 0.3 });
      const ped = new THREE.Mesh(pedGeo, pedMat);
      ped.position.set(0, -0.9, -1.5);
      setGroup.add(ped);

      animatedItem = earth;
    }

    // ==========================================
    // CAMERA PRESETS & ORBIT MODES PER SET
    // ==========================================
    const cameraPresets = {
      theater: {
        center: { label: '🎯 VIP Center (Row 4)', pos: [0, 1.8, 6.2], look: [0, 3.4, -9.2], toast: 'Row 4 Center — VIP Immersion' },
        balcony: { label: '🏛️ Balcony Mezzanine', pos: [0, 6.2, 11.8], look: [0, 3.2, -9.0], toast: 'Balcony Mezzanine — Wide Panoramic' },
        front: { label: '🎬 Front Row IMAX', pos: [0, -0.1, -1.5], look: [0, 3.6, -9.2], toast: 'Front Row — Dramatic Low Angle' },
        director: { label: '🎥 Director\'s Box', pos: [8.5, 4.0, 4.5], look: [0, 3.2, -8.5], toast: 'Director\'s Box — 45° Cinematic Angle' },
        screen: { label: '🔍 Screen Focus', pos: [0, 3.4, 0.5], look: [0, 3.4, -9.2], toast: 'Cinema Screen Focus' }
      },
      newsroom: {
        wide: { label: '🎥 Wide Stage', pos: [0, 3.2, 8.5], look: [0, 1.2, 0], toast: 'Wide Studio Stage' },
        anchor: { label: '👤 Presenter Desk', pos: [0, 1.4, 4.2], look: [0, 0.8, 1.5], toast: 'Anchor Desk Shot' },
        screen: { label: '🔍 TV Wall Focus', pos: [0, 2.2, 3.0], look: [0, 2.2, -3.5], toast: 'Main TV Wall' },
        control: { label: '📐 Control Room', pos: [6.5, 4.2, 7.0], look: [0, 1.5, 0], toast: 'High Control Room Angle' }
      },
      retro: {
        living: { label: '🛋️ Living Room', pos: [0, 1.6, 5.8], look: [0, 0.8, 1.0], toast: 'Living Room Couch' },
        crt: { label: '📺 Close-up CRT', pos: [0, 0.8, 2.8], look: [0, 0.7, 1.05], toast: 'Retro CRT Close-up' },
        corner: { label: '📐 Corner Angle', pos: [3.8, 2.2, 3.8], look: [0, 0.7, 1.0], toast: '1980s Corner Perspective' }
      },
      orbital: {
        bridge: { label: '🚀 Command Bridge', pos: [0, 2.2, 6.5], look: [0, 1.6, -1.5], toast: 'Orbital Bridge Deck' },
        earth: { label: '🌍 Earth Horizon', pos: [4.2, 3.0, 2.5], look: [11, 4.5, -24], toast: 'Earth Horizon Vantage' },
        holo: { label: '🔍 Holo Screen', pos: [0, 1.6, 2.2], look: [0, 1.6, -1.5], toast: 'Panoramic Holo-Screen' },
        cupola: { label: '🔭 Cupola View', pos: [-6.5, 4.0, 5.0], look: [0, 2.0, -5.0], toast: 'Observation Cupola' }
      }
    };

    // Smooth Camera Flight Transition State
    let isFlying = false;
    let flightStart = 0;
    const flightDuration = 900; // ms
    const camStartPos = new THREE.Vector3();
    const camEndPos = new THREE.Vector3();
    const lookStart = new THREE.Vector3();
    const lookEnd = new THREE.Vector3();

    function flyCamera(endP, endL, toastText) {
      camStartPos.copy(camera.position);
      camEndPos.set(endP[0], endP[1], endP[2]);

      lookStart.copy(controls.target);
      lookEnd.set(endL[0], endL[1], endL[2]);

      flightStart = performance.now();
      isFlying = true;

      if (toastText) {
        showToast(toastText);
      }
    }

    function showToast(text) {
      const toast = document.getElementById('orbitToast');
      const toastText = document.getElementById('orbitToastText');
      if (toast && toastText) {
        toastText.textContent = text;
        toast.classList.add('show');
        clearTimeout(toast._timer);
        toast._timer = setTimeout(() => toast.classList.remove('show'), 2200);
      }
    }

    // Refresh Camera Preset Buttons based on active set
    function updateCameraButtons(activeSet) {
      const cluster = document.getElementById('camera-controls');
      const label = document.getElementById('camera-cluster-label');
      if (!cluster) return;

      cluster.innerHTML = '';
      const presets = cameraPresets[activeSet] || cameraPresets.theater;
      const keys = Object.keys(presets);

      if (label) {
        label.textContent = activeSet === 'theater' ? 'Theater Orbit Views' : (activeSet.charAt(0).toUpperCase() + activeSet.slice(1) + ' Camera Views');
      }

      keys.forEach((key, idx) => {
        const p = presets[key];
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'control-pill' + (idx === 0 ? ' is-active' : '');
        btn.textContent = p.label;
        btn.onclick = () => {
          cluster.querySelectorAll('.control-pill').forEach(b => b.classList.remove('is-active'));
          btn.classList.add('is-active');
          flyCamera(p.pos, p.look, p.toast);
        };
        cluster.appendChild(btn);
      });

      // Fly to initial view
      const first = presets[keys[0]];
      if (first) {
        flyCamera(first.pos, first.look);
      }
    }

    // Set Switcher
    function applySet(setKey) {
      currentSet = setKey;
      if (setKey === 'theater') buildTheater();
      else if (setKey === 'newsroom') buildNewsroom();
      else if (setKey === 'retro') buildRetro();
      else if (setKey === 'orbital') buildOrbital();
      updateCameraButtons(setKey);
    }

    // Initialize Active Set
    applySet(currentSet);

    // Set Selector Listeners
    document.querySelectorAll('#set-controls button').forEach(btn => {
      btn.onclick = () => {
        document.querySelectorAll('#set-controls button').forEach(b => b.classList.remove('is-active'));
        btn.classList.add('is-active');
        applySet(btn.dataset.set);
      };
    });

    // Auto-Orbit Toggle Button
    const autoOrbitBtn = document.getElementById('autoOrbitBtn');
    if (autoOrbitBtn) {
      autoOrbitBtn.onclick = () => {
        autoOrbit = !autoOrbit;
        controls.autoRotate = autoOrbit;
        controls.autoRotateSpeed = 0.85;
        if (autoOrbit) {
          autoOrbitBtn.classList.add('orbiting');
          showToast('🔄 Cinematic 360° Auto-Orbit Active');
        } else {
          autoOrbitBtn.classList.remove('orbiting');
          showToast('Auto-Orbit Paused');
        }
      };
    }

    // Ambience Mood Lighting
    document.querySelectorAll('#light-controls button').forEach(btn => {
      btn.onclick = () => {
        document.querySelectorAll('#light-controls button').forEach(b => b.classList.remove('is-active'));
        btn.classList.add('is-active');
        const l = btn.dataset.light;
        if (l === 'cinema') {
          mainSpot.color.setHex(0xa5b4fc);
          mainSpot.intensity = 1.6;
          rimLight.color.setHex(0xf43f5e);
          fillLight.color.setHex(0x38bdf8);
          scene.background.setHex(0x04050d);
          scene.fog.color.setHex(0x04050d);
          screenGlowLight.intensity = 3.2;
        } else if (l === 'cyber') {
          mainSpot.color.setHex(0x818cf8);
          mainSpot.intensity = 2.8;
          rimLight.color.setHex(0xec4899);
          fillLight.color.setHex(0x22d3ee);
          scene.background.setHex(0x060814);
          scene.fog.color.setHex(0x060814);
          screenGlowLight.intensity = 2.5;
        } else if (l === 'warm') {
          mainSpot.color.setHex(0xf59e0b);
          mainSpot.intensity = 2.2;
          rimLight.color.setHex(0xf97316);
          fillLight.color.setHex(0xfef3c7);
          scene.background.setHex(0x140a17);
          scene.fog.color.setHex(0x140a17);
          screenGlowLight.intensity = 2.2;
        } else if (l === 'dark') {
          mainSpot.intensity = 0.6;
          rimLight.intensity = 0.8;
          fillLight.intensity = 0.6;
          scene.background.setHex(0x010206);
          scene.fog.color.setHex(0x010206);
          screenGlowLight.intensity = 3.8;
        }
      };
    });

    // Resize Handler
    window.addEventListener('resize', () => {
      camera.aspect = window.innerWidth / window.innerHeight;
      camera.updateProjectionMatrix();
      renderer.setSize(window.innerWidth, window.innerHeight);
    });

    // Keyboard Shortcuts (Space for Auto-Orbit, M for Mute)
    window.addEventListener('keydown', (e) => {
      if (e.code === 'Space') {
        e.preventDefault();
        if (autoOrbitBtn) autoOrbitBtn.click();
      } else if (e.code === 'KeyM') {
        if (audioBtn) audioBtn.click();
      } else if (e.code === 'KeyF') {
        if (fullscreenBtn) fullscreenBtn.click();
      }
    });

    // Animation Loop
    function animate() {
      requestAnimationFrame(animate);

      // Smooth Camera Gliding Flight (Cubic Ease-Out)
      if (isFlying) {
        const elapsed = performance.now() - flightStart;
        const progress = Math.min(elapsed / flightDuration, 1.0);
        const ease = 1 - Math.pow(1 - progress, 3);

        camera.position.lerpVectors(camStartPos, camEndPos, ease);
        controls.target.lerpVectors(lookStart, lookEnd, ease);

        if (progress >= 1.0) {
          isFlying = false;
        }
      }

      // Dynamic item animations
      if (animatedItem) {
        if (currentSet === 'newsroom') {
          animatedItem.children[0].rotation.x += 0.015;
          animatedItem.children[1].rotation.y += 0.02;
        } else if (currentSet === 'orbital') {
          animatedItem.rotation.y += 0.002;
        } else if (currentSet === 'theater' && dustParticles) {
          // Gently float dust motes in the projector beam
          const positions = dustParticles.geometry.attributes.position.array;
          for (let i = 1; i < positions.length; i += 3) {
            positions[i] += 0.003;
            if (positions[i] > 6.5) positions[i] = 3.0;
          }
          dustParticles.geometry.attributes.position.needsUpdate = true;
        }
      }

      controls.update();
      renderer.render(scene, camera);
    }
    animate();
  })();
  </script>
</body>
</html>
