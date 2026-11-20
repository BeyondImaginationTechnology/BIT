<?php
declare(strict_types=1);
$channel = htmlspecialchars((string)($_GET['channel'] ?? 'Beyond TV'));
$returnTime = max(10, min(600, (int)($_GET['seconds'] ?? 300)));
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Intermission — <?=$channel?> | Beyond TV</title>
  <style>
    * { box-sizing: border-box; }
    html, body {
      height: 100%;
      margin: 0;
      background: #060814;
      color: #fff;
      overflow: hidden;
      font-family: Inter, system-ui, -apple-system, sans-serif;
    }
    #bg-canvas {
      position: absolute;
      inset: 0;
      width: 100%;
      height: 100%;
      z-index: 1;
    }
    .intermission-card {
      position: relative;
      z-index: 10;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      height: 100%;
      text-align: center;
      padding: 24px;
      pointer-events: none;
    }
    .intermission-content {
      pointer-events: auto;
      max-width: 580px;
      padding: clamp(28px, 5vw, 44px);
      border-radius: 28px;
      background: radial-gradient(circle at 50% 0%, rgba(99, 102, 241, 0.22), transparent 60%), rgba(12, 16, 42, 0.82);
      border: 1px solid rgba(255, 255, 255, 0.16);
      backdrop-filter: blur(18px);
      box-shadow: 0 24px 60px rgba(0,0,0,0.6);
    }
    .brand-kicker {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 6px 14px;
      border-radius: 999px;
      background: rgba(255, 255, 255, 0.08);
      border: 1px solid rgba(255, 255, 255, 0.12);
      font-size: 0.72rem;
      font-weight: 850;
      letter-spacing: 0.14em;
      color: #818cf8;
      text-transform: uppercase;
      margin-bottom: 16px;
    }
    .live-dot {
      width: 8px;
      height: 8px;
      border-radius: 50%;
      background: #eab308;
      box-shadow: 0 0 10px #eab308;
      animation: pulse 1.5s infinite;
    }
    @keyframes pulse { 50% { opacity: 0.4; } }
    h1 {
      font-size: clamp(2.2rem, 6vw, 3.4rem);
      line-height: 1.05;
      margin: 0 0 12px;
      letter-spacing: -0.03em;
    }
    p {
      color: #94a3b8;
      font-size: 1.05rem;
      margin: 0 0 24px;
      line-height: 1.5;
    }
    .countdown-pill {
      display: inline-flex;
      align-items: center;
      gap: 10px;
      padding: 10px 20px;
      border-radius: 14px;
      background: rgba(99, 102, 241, 0.16);
      border: 1px solid rgba(99, 102, 241, 0.35);
      font-size: 1.25rem;
      font-weight: 900;
      color: #c7d2fe;
      margin-bottom: 24px;
    }
    .countdown-pill span {
      font-family: monospace;
      font-size: 1.45rem;
      color: #fff;
    }
    .action-row {
      display: flex;
      gap: 12px;
      justify-content: center;
      flex-wrap: wrap;
    }
    .btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 11px 20px;
      border-radius: 14px;
      font-size: 0.88rem;
      font-weight: 850;
      text-decoration: none;
      transition: all 0.2s ease;
      cursor: pointer;
    }
    .btn.primary {
      background: linear-gradient(135deg, #6366f1, #3b82f6);
      color: #fff;
      border: 1px solid rgba(255, 255, 255, 0.2);
      box-shadow: 0 10px 25px rgba(99, 102, 241, 0.4);
    }
    .btn.secondary {
      background: rgba(255, 255, 255, 0.08);
      color: #e2e8f0;
      border: 1px solid rgba(255, 255, 255, 0.14);
    }
    .btn:hover {
      transform: translateY(-2px);
    }
  </style>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
</head>
<body>
  <div id="bg-canvas"></div>

  <main class="intermission-card">
    <div class="intermission-content">
      <div class="brand-kicker"><span class="live-dot"></span> BEYOND TV 3D BUMPER</div>
      <h1>We’ll be right back</h1>
      <p><?=$channel?> will resume shortly after the intermission break.</p>

      <div class="countdown-pill">
        Resuming in <span id="timer">05:00</span>
      </div>

      <div class="action-row">
        <a class="btn primary" href="/beyond-games/bit-runner.php">⚡ Play Bit Runner</a>
        <a class="btn secondary" href="/beyond-tv/studio.php">🎙️ 3D Studio</a>
      </div>
    </div>
  </main>

  <script>
    // Countdown Timer
    let sec = <?=$returnTime?>;
    const timerEl = document.getElementById('timer');
    const interval = setInterval(() => {
      sec--;
      if (sec <= 0) {
        clearInterval(interval);
        timerEl.textContent = '00:00';
        window.history.back();
        return;
      }
      const m = Math.floor(sec / 60);
      const s = sec % 60;
      timerEl.textContent = String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
    }, 1000);

    // Three.js Kinetic 3D Ident Background
    const container = document.getElementById('bg-canvas');
    const scene = new THREE.Scene();
    scene.background = new THREE.Color(0x060814);

    const camera = new THREE.PerspectiveCamera(45, window.innerWidth / window.innerHeight, 0.1, 100);
    camera.position.set(0, 0, 7.5);

    const renderer = new THREE.WebGLRenderer({ antialias: true });
    renderer.setSize(window.innerWidth, window.innerHeight);
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    container.appendChild(renderer.domElement);

    // Kinetic Gyroscope
    const gyro = new THREE.Group();
    const matGold = new THREE.MeshStandardMaterial({ color: 0xf59e0b, metalness: 0.9, roughness: 0.15 });
    const matPurple = new THREE.MeshStandardMaterial({ color: 0x818cf8, metalness: 0.8, roughness: 0.2 });
    const matCyan = new THREE.MeshStandardMaterial({ color: 0x22d3ee, metalness: 0.85, roughness: 0.2 });

    const ring1 = new THREE.Mesh(new THREE.TorusGeometry(2.2, 0.06, 16, 100), matGold);
    const ring2 = new THREE.Mesh(new THREE.TorusGeometry(1.6, 0.05, 16, 100), matPurple);
    const ring3 = new THREE.Mesh(new THREE.TorusGeometry(1.0, 0.04, 16, 100), matCyan);
    const core = new THREE.Mesh(new THREE.SphereGeometry(0.38, 32, 32), new THREE.MeshBasicMaterial({ color: 0x6366f1 }));

    gyro.add(ring1);
    gyro.add(ring2);
    gyro.add(ring3);
    gyro.add(core);
    scene.add(gyro);

    // Particle field
    const pGeo = new THREE.BufferGeometry();
    const pCount = 350;
    const pPos = new Float32Array(pCount * 3);
    for (let i = 0; i < pCount * 3; i++) {
      pPos[i] = (Math.random() - 0.5) * 16;
    }
    pGeo.setAttribute('position', new THREE.BufferAttribute(pPos, 3));
    const pMat = new THREE.PointsMaterial({ color: 0x818cf8, size: 0.07, transparent: true, opacity: 0.7 });
    const particles = new THREE.Points(pGeo, pMat);
    scene.add(particles);

    // Lights
    scene.add(new THREE.AmbientLight(0xffffff, 0.5));
    const pLight = new THREE.PointLight(0x818cf8, 2, 20);
    pLight.position.set(3, 3, 3);
    scene.add(pLight);
    const pLight2 = new THREE.PointLight(0xec4899, 1.8, 20);
    pLight2.position.set(-3, -3, 2);
    scene.add(pLight2);

    window.addEventListener('resize', () => {
      camera.aspect = window.innerWidth / window.innerHeight;
      camera.updateProjectionMatrix();
      renderer.setSize(window.innerWidth, window.innerHeight);
    });

    function animate() {
      requestAnimationFrame(animate);
      ring1.rotation.x += 0.008;
      ring1.rotation.y += 0.005;
      ring2.rotation.y += 0.012;
      ring2.rotation.z += 0.007;
      ring3.rotation.z += 0.016;
      ring3.rotation.x += 0.009;
      particles.rotation.y += 0.0008;
      renderer.render(scene, camera);
    }
    animate();
  </script>
</body>
</html>
