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

// Determine video source for 3D screen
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
  <title><?=htmlspecialchars($channelName)?> — 3D Broadcast Studio | Beyond TV</title>
  <link rel="stylesheet" href="/beyond-tv/assets/css/app.css?v=3.0.7">
  <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/three@0.128.0/examples/js/controls/OrbitControls.js"></script>
  <style>
    :root {
      --studio-accent: #6366f1;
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
      padding: clamp(14px, 2.5vw, 24px);
    }
    .studio-hud > * {
      pointer-events: auto;
    }
    .hud-top {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 16px;
      flex-wrap: wrap;
    }
    .hud-badge {
      display: inline-flex;
      align-items: center;
      gap: 10px;
      padding: 8px 16px;
      background: rgba(9, 12, 33, 0.85);
      border: 1px solid rgba(255, 255, 255, 0.16);
      border-radius: 999px;
      backdrop-filter: blur(14px);
      box-shadow: 0 10px 30px rgba(0,0,0,0.4);
    }
    .hud-badge .live-dot {
      width: 9px;
      height: 9px;
      border-radius: 50%;
      background: #22c55e;
      box-shadow: 0 0 12px #22c55e;
      animation: livePulse 1.8s infinite;
    }
    @keyframes livePulse { 50% { opacity: 0.4; transform: scale(0.85); } }
    .hud-badge strong { font-size: 0.92rem; letter-spacing: 0.02em; }
    .hud-badge span { color: #94a3b8; font-size: 0.78rem; font-weight: 700; text-transform: uppercase; }

    .hud-actions {
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .hud-btn {
      display: inline-flex;
      align-items: center;
      gap: 7px;
      padding: 8px 14px;
      border-radius: 12px;
      border: 1px solid rgba(255, 255, 255, 0.18);
      background: rgba(15, 20, 48, 0.82);
      color: #e2e8f0;
      font-size: 0.82rem;
      font-weight: 700;
      cursor: pointer;
      text-decoration: none;
      backdrop-filter: blur(12px);
      transition: all 0.2s ease;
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
    }

    .hud-bottom {
      display: flex;
      flex-direction: column;
      gap: 12px;
    }
    .control-deck {
      display: flex;
      justify-content: space-between;
      align-items: flex-end;
      gap: 16px;
      flex-wrap: wrap;
    }
    .control-cluster {
      display: flex;
      flex-direction: column;
      gap: 6px;
      background: rgba(9, 12, 33, 0.85);
      padding: 10px 14px;
      border-radius: 16px;
      border: 1px solid rgba(255, 255, 255, 0.12);
      backdrop-filter: blur(14px);
    }
    .control-cluster label {
      font-size: 0.68rem;
      font-weight: 850;
      letter-spacing: 0.12em;
      color: #94a3b8;
      text-transform: uppercase;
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
      background: rgba(8, 11, 28, 0.95);
      border-right: 1px solid rgba(255, 255, 255, 0.14);
      backdrop-filter: blur(20px);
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
  </style>
</head>
<body>

  <!-- Hidden Video for 3D VideoTexture -->
  <?php if (!empty($streamUrl)): ?>
    <video id="video-source" src="<?=htmlspecialchars($streamUrl)?>" playsinline loop muted crossorigin="anonymous"></video>
  <?php endif; ?>

  <!-- 3D Canvas -->
  <div id="studio-viewport"></div>

  <!-- HUD Overlay -->
  <div class="studio-hud">
    <div class="hud-top">
      <div class="hud-badge">
        <span class="live-dot"></span>
        <strong><?=htmlspecialchars($channelName)?></strong>
        <span>3D Virtual Studio</span>
      </div>
      <div class="hud-actions">
        <button class="hud-btn" id="openDrawerBtn" type="button">📡 Channels</button>
        <button class="hud-btn" id="togglePipBtn" type="button" title="Toggle Stream Overlay">🔲 Screen Overlay</button>
        <a class="hud-btn" href="/beyond-tv/channel.php?slug=<?=urlencode($slug)?>">← Standard 2D View</a>
      </div>
    </div>

    <div class="hud-bottom">
      <div class="control-deck">
        <!-- Studio Set Selector -->
        <div class="control-cluster">
          <label>Virtual Set</label>
          <div class="control-row" id="set-controls">
            <button class="control-pill is-active" data-set="newsroom" type="button">🎙️ Cyber Newsroom</button>
            <button class="control-pill" data-set="retro" type="button">📺 1980s Retro CRT</button>
            <button class="control-pill" data-set="orbital" type="button">🚀 Orbital Deck</button>
          </div>
        </div>

        <!-- Camera Angle Presets -->
        <div class="control-cluster">
          <label>Camera Shot</label>
          <div class="control-row" id="camera-controls">
            <button class="control-pill is-active" data-cam="wide" type="button">🎥 Wide Stage</button>
            <button class="control-pill" data-cam="anchor" type="button">👤 Presenter</button>
            <button class="control-pill" data-cam="screen" type="button">🔍 TV Focus</button>
          </div>
        </div>

        <!-- Studio Lighting -->
        <div class="control-cluster">
          <label>Lighting</label>
          <div class="control-row" id="light-controls">
            <button class="control-pill is-active" data-light="cyber" type="button">💜 Neon</button>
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
        <a class="channel-item <?=($ch['slug'] ?? '') === $slug ? 'active' : ''?>" href="/beyond-tv/studio.php?channel=<?=urlencode((string)$ch['slug'])?>">
          <span><?=htmlspecialchars((string)($ch['icon'] ?? '📺'))?></span>
          <span><?=htmlspecialchars((string)$ch['name'])?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </aside>

  <script>
  (() => {
    'use strict';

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

    // Video Source Initialization
    const video = document.getElementById('video-source');
    let videoTexture = null;
    if (video) {
      video.play().catch(() => {
        window.addEventListener('click', () => video.play(), { once: true });
      });
      videoTexture = new THREE.VideoTexture(video);
      videoTexture.minFilter = THREE.LinearFilter;
      videoTexture.magFilter = THREE.LinearFilter;
      videoTexture.format = THREE.RGBAFormat;
    }

    // Canvas fallback generator if video isn't directly HTML5 (e.g. YouTube embed)
    function createBroadcastCanvas() {
      const c = document.createElement('canvas');
      c.width = 1024;
      c.height = 576;
      const ctx = c.getContext('2d');
      function draw() {
        ctx.fillStyle = '#0a0d24';
        ctx.fillRect(0, 0, 1024, 576);
        ctx.strokeStyle = '#4f46e5';
        ctx.lineWidth = 4;
        ctx.strokeRect(20, 20, 984, 536);

        // Header
        ctx.fillStyle = '#6366f1';
        ctx.font = 'bold 36px Inter, sans-serif';
        ctx.fillText('BEYOND TV BROADCAST FEED', 48, 80);

        // Center Ident
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 64px Inter, sans-serif';
        ctx.fillText('<?=addslashes($channelName)?>', 48, 220);

        ctx.fillStyle = '#94a3b8';
        ctx.font = '28px Inter, sans-serif';
        ctx.fillText('LIVE STREAMING IN 3D VIRTUAL STUDIO', 48, 275);

        // Time code
        const t = new Date().toTimeString().split(' ')[0];
        ctx.fillStyle = '#22c55e';
        ctx.font = 'bold 32px monospace';
        ctx.fillText('UTC ' + t + ' [LIVE FEED ACTIVE]', 48, 490);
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
    scene.background = new THREE.Color(0x060814);
    scene.fog = new THREE.FogExp2(0x060814, 0.035);

    const camera = new THREE.PerspectiveCamera(50, window.innerWidth / window.innerHeight, 0.1, 100);
    const renderer = new THREE.WebGLRenderer({ antialias: true, powerPreference: 'high-performance' });
    renderer.setSize(window.innerWidth, window.innerHeight);
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.1;
    container.appendChild(renderer.domElement);

    const controls = new THREE.OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true;
    controls.dampingFactor = 0.05;
    controls.maxPolarAngle = Math.PI / 2 + 0.05;
    controls.minDistance = 2.5;
    controls.maxDistance = 16;

    // Lighting Rigs
    const ambientLight = new THREE.AmbientLight(0xffffff, 0.4);
    scene.add(ambientLight);

    const mainSpot = new THREE.SpotLight(0x818cf8, 2.5);
    mainSpot.position.set(0, 7, 5);
    mainSpot.angle = Math.PI / 4;
    mainSpot.penumbra = 0.6;
    scene.add(mainSpot);

    const rimLight = new THREE.PointLight(0xec4899, 2.2, 20);
    rimLight.position.set(-5, 4, -4);
    scene.add(rimLight);

    const fillLight = new THREE.PointLight(0x22d3ee, 1.8, 20);
    fillLight.position.set(5, 3, -2);
    scene.add(fillLight);

    // Studio Sets Root Group
    const setGroup = new THREE.Group();
    scene.add(setGroup);

    // Studio Floor Grid
    const floorGeo = new THREE.PlaneGeometry(35, 35);
    const floorMat = new THREE.MeshStandardMaterial({
      color: 0x090c21,
      roughness: 0.18,
      metalness: 0.85
    });
    const floor = new THREE.Mesh(floorGeo, floorMat);
    floor.rotation.x = -Math.PI / 2;
    floor.position.y = -1.2;
    scene.add(floor);

    const gridHelper = new THREE.GridHelper(30, 30, 0x6366f1, 0x1e1b4b);
    gridHelper.position.y = -1.19;
    scene.add(gridHelper);

    // Dynamic Objects
    let studioScreen = null;
    let kineticIdent = null;
    let currentSet = 'newsroom';

    // 1. Cyber Newsroom Set
    function buildNewsroom() {
      setGroup.clear();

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

      // Main Broadcast Display (Back Wall)
      const screenGeo = new THREE.PlaneGeometry(6.4, 3.6);
      const screenMat = new THREE.MeshBasicMaterial({ map: screenTexture });
      studioScreen = new THREE.Mesh(screenGeo, screenMat);
      studioScreen.position.set(0, 2.2, -3.5);
      setGroup.add(studioScreen);

      // Screen Bezel
      const bezelGeo = new THREE.BoxGeometry(6.6, 3.8, 0.15);
      const bezelMat = new THREE.MeshStandardMaterial({ color: 0x1e293b, metalness: 0.8, roughness: 0.2 });
      const bezel = new THREE.Mesh(bezelGeo, bezelMat);
      bezel.position.set(0, 2.2, -3.58);
      setGroup.add(bezel);

      // Floating Kinetic Gyroscope Ident over desk
      const gyroGroup = new THREE.Group();
      const r1 = new THREE.Mesh(new THREE.TorusGeometry(0.65, 0.035, 16, 64), new THREE.MeshStandardMaterial({ color: 0xf59e0b, metalness: 0.9, roughness: 0.1 }));
      const r2 = new THREE.Mesh(new THREE.TorusGeometry(0.48, 0.03, 16, 64), new THREE.MeshStandardMaterial({ color: 0x6366f1, metalness: 0.8, roughness: 0.2 }));
      const core = new THREE.Mesh(new THREE.SphereGeometry(0.2, 32, 32), new THREE.MeshBasicMaterial({ color: 0x38bdf8 }));
      gyroGroup.add(r1); gyroGroup.add(r2); gyroGroup.add(core);
      gyroGroup.position.set(0, 0.8, 1.5);
      kineticIdent = gyroGroup;
      setGroup.add(gyroGroup);
    }

    // 2. 1980s Retro CRT Set
    function buildRetro() {
      setGroup.clear();

      // CRT TV Cabinet
      const tvBodyGeo = new THREE.BoxGeometry(4.2, 3.4, 2.8);
      const woodMat = new THREE.MeshStandardMaterial({ color: 0x452210, roughness: 0.7, metalness: 0.1 });
      const tvBody = new THREE.Mesh(tvBodyGeo, woodMat);
      tvBody.position.set(0, 0.6, 0);
      setGroup.add(tvBody);

      // CRT Curved Screen
      const crtGeo = new THREE.CylinderGeometry(2.2, 2.2, 2.3, 32, 1, false, -Math.PI / 4, Math.PI / 2);
      const crtMat = new THREE.MeshBasicMaterial({ map: screenTexture });
      studioScreen = new THREE.Mesh(crtGeo, crtMat);
      studioScreen.rotation.y = Math.PI / 2;
      studioScreen.position.set(0, 0.7, 1.05);
      setGroup.add(studioScreen);

      // TV Antenna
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

      kineticIdent = null;
    }

    // 3. Orbital Space Deck Set
    function buildOrbital() {
      setGroup.clear();

      // Earth Globe in distance
      const earthGeo = new THREE.SphereGeometry(6, 64, 64);
      const earthMat = new THREE.MeshStandardMaterial({
        color: 0x1d4ed8,
        roughness: 0.6,
        metalness: 0.2
      });
      const earth = new THREE.Mesh(earthGeo, earthMat);
      earth.position.set(10, 4, -22);
      setGroup.add(earth);

      // Starfield Particles
      const starGeo = new THREE.BufferGeometry();
      const starCount = 600;
      const starPos = new Float32Array(starCount * 3);
      for (let i = 0; i < starCount * 3; i++) {
        starPos[i] = (Math.random() - 0.5) * 60;
      }
      starGeo.setAttribute('position', new THREE.BufferAttribute(starPos, 3));
      const starMat = new THREE.PointsMaterial({ color: 0xffffff, size: 0.15 });
      const stars = new THREE.Points(starGeo, starMat);
      setGroup.add(stars);

      // Panoramic Curved Holo-Screen
      const holoGeo = new THREE.CylinderGeometry(5.2, 5.2, 2.9, 32, 1, true, -Math.PI / 3, (2 * Math.PI) / 3);
      const holoMat = new THREE.MeshBasicMaterial({
        map: screenTexture,
        side: THREE.DoubleSide,
        transparent: true,
        opacity: 0.92
      });
      studioScreen = new THREE.Mesh(holoGeo, holoMat);
      studioScreen.position.set(0, 1.6, -1.5);
      setGroup.add(studioScreen);

      // Orbital Pedestal
      const pedGeo = new THREE.CylinderGeometry(1.2, 1.8, 0.6, 24);
      const pedMat = new THREE.MeshStandardMaterial({ color: 0x0f172a, metalness: 0.8, roughness: 0.3 });
      const ped = new THREE.Mesh(pedGeo, pedMat);
      ped.position.set(0, -0.9, -1.5);
      setGroup.add(ped);

      kineticIdent = earth;
    }

    // Initial Set
    buildNewsroom();

    // Camera Presets
    const cameraTargets = {
      wide: { x: 0, y: 3.2, z: 8.5, look: new THREE.Vector3(0, 1.2, 0) },
      anchor: { x: 0, y: 1.4, z: 4.2, look: new THREE.Vector3(0, 0.8, 1.5) },
      screen: { x: 0, y: 2.2, z: 3.0, look: new THREE.Vector3(0, 2.2, -3.5) }
    };

    function setCamera(preset) {
      const tgt = cameraTargets[preset] || cameraTargets.wide;
      camera.position.set(tgt.x, tgt.y, tgt.z);
      controls.target.copy(tgt.look);
      controls.update();
    }
    setCamera('wide');

    // Button Listeners
    document.querySelectorAll('#set-controls button').forEach(btn => {
      btn.onclick = () => {
        document.querySelectorAll('#set-controls button').forEach(b => b.classList.remove('is-active'));
        btn.classList.add('is-active');
        const s = btn.dataset.set;
        if (s === 'newsroom') buildNewsroom();
        else if (s === 'retro') buildRetro();
        else if (s === 'orbital') buildOrbital();
        currentSet = s;
      };
    });

    document.querySelectorAll('#camera-controls button').forEach(btn => {
      btn.onclick = () => {
        document.querySelectorAll('#camera-controls button').forEach(b => b.classList.remove('is-active'));
        btn.classList.add('is-active');
        setCamera(btn.dataset.cam);
      };
    });

    document.querySelectorAll('#light-controls button').forEach(btn => {
      btn.onclick = () => {
        document.querySelectorAll('#light-controls button').forEach(b => b.classList.remove('is-active'));
        btn.classList.add('is-active');
        const l = btn.dataset.light;
        if (l === 'cyber') {
          mainSpot.color.setHex(0x818cf8);
          rimLight.color.setHex(0xec4899);
          fillLight.color.setHex(0x22d3ee);
          scene.background.setHex(0x060814);
        } else if (l === 'warm') {
          mainSpot.color.setHex(0xf59e0b);
          rimLight.color.setHex(0xf97316);
          fillLight.color.setHex(0xffedd5);
          scene.background.setHex(0x160c18);
        } else if (l === 'dark') {
          mainSpot.color.setHex(0x475569);
          rimLight.color.setHex(0x334155);
          fillLight.color.setHex(0x1e293b);
          scene.background.setHex(0x020307);
        }
      };
    });

    // Resize Handler
    window.addEventListener('resize', () => {
      camera.aspect = window.innerWidth / window.innerHeight;
      camera.updateProjectionMatrix();
      renderer.setSize(window.innerWidth, window.innerHeight);
    });

    // Animation Loop
    function animate() {
      requestAnimationFrame(animate);

      // Rotate kinetic gyroscope / Earth
      if (kineticIdent) {
        if (currentSet === 'newsroom') {
          kineticIdent.children[0].rotation.x += 0.015;
          kineticIdent.children[1].rotation.y += 0.02;
        } else if (currentSet === 'orbital') {
          kineticIdent.rotation.y += 0.002;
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
