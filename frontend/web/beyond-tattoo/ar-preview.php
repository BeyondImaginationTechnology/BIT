<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/asset-library.php';

$disableBeyondShell = true;
$pageTitle = 'AR Tattoo Camera & Placement — Beyond Tattoo';
$pageDescription = 'Preview tattoo stencils over a live camera view with Snapchat-style AR toolbar, ink blend modes, anatomical guides, and on-device ML body pose anchoring.';
$pageCanonical = 'https://beyondimagination.co.technology/beyond-tattoo/ar-preview.php';

$today = (new DateTimeImmutable('today', new DateTimeZone('America/Vancouver')))->format('Y-m-d');
$carouselStencils = [];

foreach (bt_asset_library() as $asset) {
    if (($asset['release_date'] ?? '') <= $today) {
        $carouselStencils[] = [
            'id' => (string) $asset['id'],
            'title' => (string) $asset['title'],
            'collection' => (string) $asset['collection'],
            'url' => (string) $asset['stencil_url'],
            'preview' => (string) $asset['preview_url'],
            'placement' => (string) $asset['placement'],
        ];
    }
}

$autumnFile = __DIR__ . '/data/autumn-ink-stylesheets.json';
if (is_file($autumnFile)) {
    $autumnCatalog = json_decode((string) file_get_contents($autumnFile), true);
    if (is_array($autumnCatalog) && !empty($autumnCatalog['releases']) && is_array($autumnCatalog['releases'])) {
        foreach ($autumnCatalog['releases'] as $rel) {
            if (!is_array($rel) || empty($rel['asset']) || empty($rel['title']) || empty($rel['date'])) {
                continue;
            }
            $relAsset = ltrim((string) $rel['asset'], '/');
            if ((string) $rel['date'] <= $today && is_file(__DIR__ . '/' . $relAsset)) {
                $carouselStencils[] = [
                    'id' => 'autumn-ink-' . sprintf('%02d', (int) ($rel['sequence'] ?? 1)),
                    'title' => (string) $rel['title'],
                    'collection' => 'Autumn Ink',
                    'url' => $relAsset,
                    'preview' => $relAsset,
                    'placement' => (string) ($rel['placement'] ?? 'Forearm, calf or upper arm'),
                ];
            }
        }
    }
}

require __DIR__ . '/includes/header.php';
?>
<style>
:root{--ar-ink:#09060d;--ar-panel:#17101f;--ar-line:#5c4070;--ar-violet:#bd65ff;--ar-gold:#f0c569;--ar-pale:#eadbff;--ar-muted:#b9a9c5}
*{box-sizing:border-box}
.ar-main{min-height:100vh;background:radial-gradient(circle at 78% 5%,#42205d 0,transparent 34rem),var(--ar-ink);color:#fff}
.ar-wrap{width:min(1220px,calc(100% - 28px));margin:auto;padding:22px 0 64px}
.ar-top{display:flex;justify-content:space-between;gap:14px;align-items:center;flex-wrap:wrap}
.ar-top a{color:var(--ar-pale);font-weight:850;text-decoration:none;font-size:.9rem}
.ar-nav-pills{display:flex;gap:10px;flex-wrap:wrap}
.ar-nav-pills a{padding:7px 13px;border:1px solid rgba(189,101,255,.35);border-radius:999px;background:rgba(23,16,31,.82);font-size:.8rem}
.ar-kicker{margin:28px 0 6px;color:#d3a2ff;font-size:.72rem;font-weight:950;letter-spacing:.18em;text-transform:uppercase}
.ar-title{max-width:860px;margin:0;font-size:clamp(2.4rem,5.5vw,4.4rem);line-height:.94;letter-spacing:-.055em;text-transform:uppercase}
.ar-title strong{color:var(--ar-violet)}
.ar-lead{max-width:740px;margin:12px 0 0;color:var(--ar-muted);font-size:.96rem;line-height:1.65}
.ar-layout{display:grid;grid-template-columns:minmax(270px,330px) minmax(0,1fr);gap:18px;margin-top:22px;align-items:start}
.ar-panel{padding:20px;border:1px solid var(--ar-line);border-radius:22px;background:rgba(23,16,31,.94);box-shadow:0 25px 70px #0005}
.ar-panel h2{margin:0;font-size:1.05rem;text-transform:uppercase;letter-spacing:.06em}
.ar-panel p{color:var(--ar-muted);font-size:.84rem;line-height:1.55}
.ar-label{display:flex;justify-content:space-between;margin:15px 0 6px;color:#fff;font-size:.75rem;font-weight:900;letter-spacing:.06em;text-transform:uppercase}
.ar-label span{color:var(--ar-gold)}
.ar-file{display:block;width:100%;padding:10px;border:1px dashed #76538c;border-radius:14px;color:var(--ar-muted);background:#0f0a14;font-size:.82rem}
.ar-range{width:100%;accent-color:var(--ar-violet)}
.ar-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.ar-button{width:100%;min-height:44px;border:1px solid #8d62a8;border-radius:13px;background:#2c1b3a;color:#fff;font:800 .83rem system-ui,sans-serif;cursor:pointer;padding:8px 12px}
.ar-button.primary{background:linear-gradient(135deg,#c468ff,#7b2fbb);border-color:#d597ff;color:#16081f}
.ar-button.gold{background:linear-gradient(135deg,#f0c569,#c8922b);border-color:#ffe094;color:#180d03}
.ar-button:disabled{cursor:not-allowed;opacity:.5}
.ar-status{min-height:22px;margin:12px 0 0;color:#e5c8ff;font-size:.8rem;font-weight:750}
.ar-privacy{margin-top:14px;padding:12px;border:1px solid rgba(213,151,255,.3);border-radius:13px;background:rgba(189,101,255,.08);color:#d7c9df;font-size:.74rem;line-height:1.5}

/* Snapchat-Style Camera Stage */
.ar-stage{position:relative;display:grid;min-height:660px;place-items:center;overflow:hidden;border:1px solid #694d7d;border-radius:26px;background:radial-gradient(circle at 50% 30%,#2c153b,#070509 68%);touch-action:none;user-select:none}
.ar-stage video,.ar-stage canvas{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.ar-stage canvas{cursor:grab}
.ar-stage canvas:active{cursor:grabbing}
.ar-empty{position:relative;z-index:2;max-width:360px;padding:34px;text-align:center;color:var(--ar-muted);pointer-events:none}
.ar-empty b{display:block;margin-bottom:10px;color:#e1b6ff;font-size:2.8rem}
.ar-badge{position:absolute;z-index:4;top:16px;left:16px;padding:8px 13px;border:1px solid rgba(255,255,255,.3);border-radius:999px;background:rgba(7,4,10,.72);backdrop-filter:blur(8px);color:#fff;font-size:.68rem;font-weight:900;letter-spacing:.08em;text-transform:uppercase}
.ar-badge.is-tracking{border-color:#7df5bb;color:#b8ffd8}

/* Snapchat Vertical Action Rail */
.ar-rail{position:absolute;z-index:4;top:16px;right:14px;display:flex;flex-direction:column;gap:10px}
.ar-rail-btn{display:flex;flex-direction:column;align-items:center;gap:3px;background:none;border:0;color:#fff;cursor:pointer;padding:0}
.ar-rail-disc{width:42px;height:42px;border-radius:50%;display:grid;place-items:center;background:rgba(8,5,12,.64);border:1px solid rgba(255,255,255,.26);backdrop-filter:blur(8px);font-size:1.05rem;box-shadow:0 6px 16px rgba(0,0,0,.45);transition:transform .15s,background .15s,border-color .15s}
.ar-rail-btn.is-active .ar-rail-disc{background:rgba(157,82,233,.86);border-color:var(--ar-gold)}
.ar-rail-btn span{font-size:.62rem;font-weight:850;text-shadow:0 1px 4px #000}

/* Snapchat Bottom Lens Carousel & Shutter */
.ar-bottom-hud{position:absolute;z-index:4;left:0;right:0;bottom:0;padding:12px 14px 16px;background:linear-gradient(to top,rgba(6,3,10,.88),rgba(6,3,10,.35) 65%,transparent);display:flex;flex-direction:column;gap:10px}
.ar-active-pill{align-self:center;padding:5px 14px;border-radius:999px;background:rgba(0,0,0,.68);border:1px solid rgba(240,197,105,.38);font-size:.7rem;font-weight:900;letter-spacing:.08em;text-transform:uppercase;color:var(--ar-gold)}
.ar-carousel{display:flex;gap:12px;overflow-x:auto;padding:4px 10px;scrollbar-width:none;align-items:center}
.ar-carousel::-webkit-scrollbar{display:none}
.ar-lens-item{flex:0 0 auto;display:flex;flex-direction:column;align-items:center;gap:4px;background:none;border:0;color:#fff;cursor:pointer;padding:0}
.ar-lens-disc{width:54px;height:54px;border-radius:50%;background:rgba(12,8,18,.82);border:2px solid rgba(255,255,255,.32);display:grid;place-items:center;overflow:hidden;transition:transform .18s,border-color .18s,box-shadow .18s}
.ar-lens-disc img{width:100%;height:100%;object-fit:cover;padding:6px;border-radius:50%;background:#fff}
.ar-lens-item.is-selected .ar-lens-disc{width:62px;height:62px;border-color:var(--ar-gold);border-width:3px;box-shadow:0 0 18px rgba(189,101,255,.65)}
.ar-lens-item small{font-size:.62rem;font-weight:800;max-width:68px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;color:rgba(255,255,255,.88);text-shadow:0 1px 3px #000}
.ar-lens-item.is-selected small{color:var(--ar-gold)}

.ar-shutter-row{display:flex;align-items:center;justify-content:center;gap:28px}
.ar-portal-link{display:flex;flex-direction:column;align-items:center;gap:3px;color:#fff;text-decoration:none;font-size:.66rem;font-weight:800}
.ar-portal-icon{width:44px;height:44px;border-radius:50%;display:grid;place-items:center;background:rgba(10,6,15,.68);border:1px solid rgba(255,255,255,.28);font-size:1.1rem}
.ar-shutter{width:76px;height:76px;border-radius:50%;padding:5px;background:transparent;border:4px solid var(--ar-gold);box-shadow:0 0 22px rgba(189,101,255,.5);cursor:pointer;display:grid;place-items:center;transition:transform .12s}
.ar-shutter:active{transform:scale(.92)}
.ar-shutter-inner{width:100%;height:100%;border-radius:50%;background:#fff;display:block}

.ar-disclaimer{margin:16px 0 0;color:#a99bb4;font-size:.75rem;line-height:1.6}
.ar-disclaimer strong{color:#e5d9ea}
@media(max-width:860px){.ar-layout{grid-template-columns:1fr}.ar-stage{min-height:580px;order:-1}}
@media(max-width:520px){.ar-wrap{width:min(100% - 16px,580px);padding-top:12px}.ar-title{font-size:2.3rem}.ar-stage{min-height:520px}}
</style>

<main class="ar-main">
  <div class="ar-wrap">
    <header class="ar-top">
      <a href="index.php">← Beyond Tattoo</a>
      <nav class="ar-nav-pills" aria-label="Studio tools">
        <a href="stencils.php">55-Drop Library</a>
        <a href="stylesheets.php">Autumn Ink</a>
        <a href="stencil-camera.php">Violet Trace</a>
        <a href="healing.php">Healing Companion</a>
        <a href="studios.php">Studios</a>
      </nav>
    </header>

    <p class="ar-kicker">Snapchat-Style AR Tattoo Camera · v1.2.2</p>
    <h1 class="ar-title">Place the stencil<br><strong>live on your skin.</strong></h1>
    <p class="ar-lead">Pick a released Beyond Tattoo stencil from the lens carousel or load your own art. Drag, pinch-zoom, rotate, switch ink blend modes, or anchor to your body with on-device ML tracking.</p>

    <div class="ar-layout">
      <section class="ar-panel" aria-label="AR tattoo preview controls">
        <h2>Fine-tune placement</h2>
        <label class="ar-label" for="ar-stencil">Custom stencil file <span>PNG / JPG / WebP</span></label>
        <input class="ar-file" id="ar-stencil" type="file" accept="image/png,image/jpeg,image/webp">

        <div style="margin-top:14px;display:grid;gap:8px">
          <button class="ar-button primary" id="ar-enable" type="button">Enable live camera</button>
          <button class="ar-button" id="ar-tracking" type="button" disabled>Enable ML body pose anchor</button>
        </div>
        <p class="ar-status" id="ar-status" role="status" aria-live="polite">Select a stencil in the carousel or enable the live camera.</p>

        <div id="ar-adjustments">
          <label class="ar-label" for="ar-size">Stencil scale <span id="ar-size-val">48%</span></label>
          <input class="ar-range" id="ar-size" type="range" min="12" max="110" value="48">

          <label class="ar-label" for="ar-rotation">Rotation angle <span id="ar-rot-val">0°</span></label>
          <input class="ar-range" id="ar-rotation" type="range" min="-180" max="180" value="0">

          <label class="ar-label" for="ar-opacity">Ink density <span id="ar-op-val">85%</span></label>
          <input class="ar-range" id="ar-opacity" type="range" min="20" max="100" value="85">

          <div class="ar-grid">
            <div>
              <label class="ar-label" for="ar-x">Horizontal</label>
              <input class="ar-range" id="ar-x" type="range" min="5" max="95" value="50">
            </div>
            <div>
              <label class="ar-label" for="ar-y">Vertical</label>
              <input class="ar-range" id="ar-y" type="range" min="5" max="95" value="46">
            </div>
          </div>

          <div class="ar-grid" style="margin-top:12px">
            <button class="ar-button gold" id="ar-download-btn" type="button">Download snapshot</button>
            <button class="ar-button" id="ar-reset-btn" type="button">Reset position</button>
          </div>
        </div>

        <p class="ar-privacy"><strong>On-device privacy:</strong> Camera video frames and custom stencil files never leave your browser. MediaPipe pose landmarks execute locally via WebGPU/WASM.</p>
      </section>

      <section class="ar-stage" id="ar-stage" aria-label="Live tattoo camera viewfinder">
        <span class="ar-badge" id="ar-badge">Canvas preview · Camera off</span>
        <video id="ar-video" playsinline muted hidden></video>
        <canvas id="ar-overlay" aria-label="Interactive tattoo placement canvas"></canvas>

        <div class="ar-empty" id="ar-empty">
          <b>✦</b>
          <strong>Drag, pinch &amp; rotate your stencil</strong><br>
          Tap <em>Enable live camera</em> or test placement directly on the studio canvas.
        </div>

        <!-- Snapchat-Style Vertical Action Rail -->
        <aside class="ar-rail" aria-label="Camera toolbar">
          <button class="ar-rail-btn" id="rail-flip-cam" type="button" title="Switch front/back camera">
            <span class="ar-rail-disc">🔄</span>
            <span>Flip Cam</span>
          </button>
          <button class="ar-rail-btn" id="rail-track" type="button" title="Toggle ML body pose tracking">
            <span class="ar-rail-disc">🏃</span>
            <span id="rail-track-label">Track</span>
          </button>
          <button class="ar-rail-btn is-active" id="rail-blend" type="button" title="Cycle ink blend mode">
            <span class="ar-rail-disc">🎨</span>
            <span id="rail-blend-label">Violet Trace</span>
          </button>
          <button class="ar-rail-btn" id="rail-mirror" type="button" title="Mirror stencil horizontally">
            <span class="ar-rail-disc">🪞</span>
            <span>Mirror</span>
          </button>
          <button class="ar-rail-btn" id="rail-guide" type="button" title="Cycle body anatomy guide">
            <span class="ar-rail-disc">📐</span>
            <span id="rail-guide-label">Guide: Off</span>
          </button>
          <button class="ar-rail-btn" id="rail-reset" type="button" title="Reset stencil placement">
            <span class="ar-rail-disc">↺</span>
            <span>Reset</span>
          </button>
        </aside>

        <!-- Snapchat-Style Bottom Lens Carousel & Shutter -->
        <div class="ar-bottom-hud">
          <div class="ar-active-pill" id="ar-active-title">Select a stencil</div>

          <div class="ar-carousel" id="ar-carousel" role="listbox" aria-label="Tattoo stencil lenses">
            <button class="ar-lens-item" id="ar-custom-trigger" type="button">
              <span class="ar-lens-disc" style="border-color:var(--ar-violet);font-size:1.4rem;color:var(--ar-gold)">＋</span>
              <small>Custom</small>
            </button>
            <?php foreach ($carouselStencils as $index => $item): ?>
              <button
                class="ar-lens-item<?= $index === 0 ? ' is-selected' : '' ?>"
                type="button"
                data-stencil-id="<?= e($item['id']) ?>"
                data-stencil-title="<?= e($item['title']) ?>"
                data-stencil-collection="<?= e($item['collection']) ?>"
                data-stencil-url="<?= e($item['url']) ?>">
                <span class="ar-lens-disc">
                  <img src="<?= e($item['preview']) ?>" alt="<?= e($item['title']) ?>" loading="lazy">
                </span>
                <small><?= e($item['title']) ?></small>
              </button>
            <?php endforeach; ?>
          </div>

          <div class="ar-shutter-row">
            <a class="ar-portal-link" href="stencils.php">
              <span class="ar-portal-icon">▦</span>
              <span>Library</span>
            </a>
            <button class="ar-shutter" id="ar-shutter" type="button" aria-label="Capture AR tattoo snapshot">
              <span class="ar-shutter-inner"></span>
            </button>
            <a class="ar-portal-link" href="healing.php">
              <span class="ar-portal-icon">✚</span>
              <span>Healing</span>
            </a>
          </div>
        </div>
      </section>
    </div>

    <p class="ar-disclaimer"><strong>Planning aid disclaimer:</strong> AR Tattoo Preview is a visual planning aid, not a clinical body scan or medical guarantee. Always review final placement, scale, skin contour, and transfer preparation with a licensed professional tattoo artist.</p>
  </div>
</main>

<script type="module">
const $ = (id) => document.getElementById(id);
const video = $('ar-video');
const overlay = $('ar-overlay');
const stage = $('ar-stage');
const ctx = overlay.getContext('2d');

const BLEND_MODES = [
  { id: 'violet', label: 'Violet Trace', rgb: [142, 54, 235], composite: 'multiply', defaultOpacity: 85 },
  { id: 'fresh',  label: 'Fresh Ink',    rgb: [16, 16, 22],   composite: 'multiply', defaultOpacity: 92 },
  { id: 'healed', label: 'Healed Ink',   rgb: [48, 52, 60],   composite: 'multiply', defaultOpacity: 74 },
  { id: 'white',  label: 'White Stencil',rgb: [248, 246, 255],composite: 'screen',   defaultOpacity: 88 }
];

const BODY_GUIDES = ['Off', 'Forearm', 'Bicep', 'Chest', 'Spine', 'Calf', 'Collarbone'];

let stream = null;
let facingMode = 'environment';
let rawStencil = null;
let processedStencilCanvas = null;
let activeStencilTitle = 'Stencil';
let blendIndex = 0;
let guideIndex = 0;
let isMirrored = false;
let poseLandmarker = null;
let tracking = false;
let lastVideoTime = -1;
let latestAnchor = null;

const status = (msg) => { $('ar-status').textContent = msg; };
const badge = (msg, active = false) => {
  $('ar-badge').textContent = msg;
  $('ar-badge').classList.toggle('is-tracking', active);
};

// Strip white paper background to transparent alpha and tint lines to current blend mode
const processStencilToCanvas = (img) => {
  if (!img) return null;
  const maxDim = 1200;
  const scale = Math.min(1, maxDim / Math.max(img.naturalWidth || img.width, img.naturalHeight || img.height));
  const w = Math.max(1, Math.round((img.naturalWidth || img.width) * scale));
  const h = Math.max(1, Math.round((img.naturalHeight || img.height) * scale));
  const off = document.createElement('canvas');
  off.width = w;
  off.height = h;
  const octx = off.getContext('2d', { willReadFrequently: true });
  octx.drawImage(img, 0, 0, w, h);

  try {
    const imgData = octx.getImageData(0, 0, w, h);
    const data = imgData.data;
    const [tr, tg, tb] = BLEND_MODES[blendIndex].rgb;
    for (let i = 0; i < data.length; i += 4) {
      const a = data[i + 3];
      if (a < 10) { data[i + 3] = 0; continue; }
      const lum = (data[i] * 299 + data[i + 1] * 587 + data[i + 2] * 114) / 1000;
      const darkness = 255 - lum;
      if (darkness < 28) {
        data[i + 3] = 0;
      } else {
        const normAlpha = Math.min(255, ((darkness - 28) * 255) / 180);
        data[i] = tr;
        data[i + 1] = tg;
        data[i + 2] = tb;
        data[i + 3] = Math.round((normAlpha * a) / 255);
      }
    }
    octx.putImageData(imgData, 0, 0);
  } catch (e) {
    // Fallback if cross-origin taint occurs
  }
  return off;
};

const drawBodyGuide = (width, height) => {
  const guide = BODY_GUIDES[guideIndex];
  if (guide === 'Off') return;
  ctx.save();
  ctx.strokeStyle = 'rgba(240, 197, 105, 0.52)';
  ctx.fillStyle = 'rgba(240, 197, 105, 0.85)';
  ctx.lineWidth = 2;
  ctx.setLineDash([8, 6]);
  const cx = width / 2, cy = height / 2;
  if (guide === 'Forearm' || guide === 'Calf') {
    const gw = width * 0.34, gh = height * 0.56;
    ctx.strokeRect(cx - gw / 2, cy - gh / 2, gw, gh);
  } else if (guide === 'Bicep') {
    const gw = width * 0.44, gh = height * 0.46;
    ctx.strokeRect(cx - gw / 2, cy - gh / 2, gw, gh);
  } else if (guide === 'Chest') {
    const gw = width * 0.28, gh = height * 0.36;
    ctx.strokeRect(cx - gw - 10, cy - gh / 2, gw, gh);
    ctx.strokeRect(cx + 10, cy - gh / 2, gw, gh);
  } else if (guide === 'Spine') {
    ctx.beginPath();
    ctx.moveTo(cx, height * 0.14);
    ctx.lineTo(cx, height * 0.82);
    ctx.stroke();
  } else if (guide === 'Collarbone') {
    ctx.beginPath();
    ctx.moveTo(cx - width * 0.32, cy - height * 0.14);
    ctx.lineTo(cx + width * 0.32, cy - height * 0.14);
    ctx.stroke();
  }
  ctx.setLineDash([]);
  ctx.font = '900 11px system-ui, sans-serif';
  ctx.textAlign = 'center';
  ctx.fillText(guide.toUpperCase() + ' ALIGNMENT GUIDE', cx, height * 0.12);
  ctx.restore();
};

const render = () => {
  const rect = stage.getBoundingClientRect();
  const width = video.videoWidth || Math.round(rect.width * (window.devicePixelRatio || 1)) || 960;
  const height = video.videoHeight || Math.round(rect.height * (window.devicePixelRatio || 1)) || 1280;
  if (overlay.width !== width || overlay.height !== height) {
    overlay.width = width;
    overlay.height = height;
  }
  ctx.clearRect(0, 0, width, height);

  drawBodyGuide(width, height);

  const sourceDrawable = processedStencilCanvas || rawStencil;
  if (!sourceDrawable) return;

  const manualX = (Number($('ar-x').value) / 100) * width;
  const manualY = (Number($('ar-y').value) / 100) * height;
  const anchored = tracking && latestAnchor;
  const centerX = anchored ? latestAnchor.x : manualX;
  const centerY = anchored ? latestAnchor.y : manualY;
  const sizeRatio = Number($('ar-size').value) / 100;
  const targetWidth = anchored ? latestAnchor.width * (sizeRatio / 0.48) : width * sizeRatio;
  const sWidth = sourceDrawable.width || sourceDrawable.naturalWidth || 1;
  const sHeight = sourceDrawable.height || sourceDrawable.naturalHeight || 1;
  const targetHeight = targetWidth * (sHeight / sWidth);
  const angleRad = (Number($('ar-rotation').value) * Math.PI) / 180 + (anchored ? (latestAnchor.angle || 0) : 0);

  ctx.save();
  ctx.translate(centerX, centerY);
  ctx.rotate(angleRad);
  if (isMirrored) ctx.scale(-1, 1);
  ctx.globalAlpha = Number($('ar-opacity').value) / 100;
  ctx.globalCompositeOperation = BLEND_MODES[blendIndex].composite;
  ctx.drawImage(sourceDrawable, -targetWidth / 2, -targetHeight / 2, targetWidth, targetHeight);
  ctx.restore();
};

const loadStencilFromUrl = (url, title, collection = '') => {
  const img = new Image();
  img.crossOrigin = 'anonymous';
  img.onload = () => {
    rawStencil = img;
    processedStencilCanvas = processStencilToCanvas(img);
    activeStencilTitle = title;
    $('ar-active-title').textContent = collection ? `${title} · ${collection}` : title;
    if (!stream) $('ar-empty').hidden = true;
    render();
  };
  img.onerror = () => status(`Could not load stencil: ${title}`);
  img.src = url;
};

// Initialize with first stencil in carousel
const firstBtn = document.querySelector('.ar-lens-item[data-stencil-url]');
if (firstBtn) {
  loadStencilFromUrl(firstBtn.dataset.stencilUrl, firstBtn.dataset.stencilTitle, firstBtn.dataset.stencilCollection);
}

// Carousel selection
document.querySelectorAll('.ar-lens-item[data-stencil-url]').forEach((btn) => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.ar-lens-item').forEach((b) => b.classList.remove('is-selected'));
    btn.classList.add('is-selected');
    loadStencilFromUrl(btn.dataset.stencilUrl, btn.dataset.stencilTitle, btn.dataset.stencilCollection);
  });
});

$('ar-custom-trigger').addEventListener('click', () => $('ar-stencil').click());

$('ar-stencil').addEventListener('change', () => {
  const file = $('ar-stencil').files?.[0];
  if (!file || !file.type.startsWith('image/')) {
    status('Choose a PNG, JPG or WebP stencil image.');
    return;
  }
  const url = URL.createObjectURL(file);
  const image = new Image();
  image.onload = () => {
    URL.revokeObjectURL(url);
    rawStencil = image;
    processedStencilCanvas = processStencilToCanvas(image);
    activeStencilTitle = file.name.replace(/\.[^.]+$/, '');
    $('ar-active-title').textContent = `${activeStencilTitle} · Custom`;
    document.querySelectorAll('.ar-lens-item').forEach((b) => b.classList.remove('is-selected'));
    $('ar-custom-trigger').classList.add('is-selected');
    $('ar-empty').hidden = true;
    status('Custom stencil loaded. Drag or pinch to position.');
    render();
  };
  image.src = url;
});

// Direct pointer drag & wheel scale on stage
let dragging = false;
let dragStart = { x: 0, y: 0, startXVal: 50, startYVal: 46 };
overlay.addEventListener('pointerdown', (e) => {
  dragging = true;
  overlay.setPointerCapture(e.pointerId);
  dragStart = {
    x: e.clientX,
    y: e.clientY,
    startXVal: Number($('ar-x').value),
    startYVal: Number($('ar-y').value)
  };
});
overlay.addEventListener('pointermove', (e) => {
  if (!dragging) return;
  const rect = stage.getBoundingClientRect();
  const dx = ((e.clientX - dragStart.x) / Math.max(1, rect.width)) * 100;
  const dy = ((e.clientY - dragStart.y) / Math.max(1, rect.height)) * 100;
  $('ar-x').value = String(Math.max(5, Math.min(95, dragStart.startXVal + dx)));
  $('ar-y').value = String(Math.max(5, Math.min(95, dragStart.startYVal + dy)));
  render();
});
overlay.addEventListener('pointerup', () => { dragging = false; });
overlay.addEventListener('pointercancel', () => { dragging = false; });
overlay.addEventListener('wheel', (e) => {
  e.preventDefault();
  const next = Math.max(12, Math.min(110, Number($('ar-size').value) - Math.sign(e.deltaY) * 3));
  $('ar-size').value = String(next);
  $('ar-size-val').textContent = `${next}%`;
  render();
}, { passive: false });

// Slider bindings
for (const control of ['ar-size', 'ar-rotation', 'ar-opacity', 'ar-x', 'ar-y']) {
  $(control).addEventListener('input', () => {
    $('ar-size-val').textContent = `${$('ar-size').value}%`;
    $('ar-rot-val').textContent = `${$('ar-rotation').value}°`;
    $('ar-op-val').textContent = `${$('ar-opacity').value}%`;
    render();
  });
}

// Snapchat Rail Buttons
$('rail-blend').addEventListener('click', () => {
  blendIndex = (blendIndex + 1) % BLEND_MODES.length;
  const mode = BLEND_MODES[blendIndex];
  $('rail-blend-label').textContent = mode.label;
  $('ar-opacity').value = String(mode.defaultOpacity);
  $('ar-op-val').textContent = `${mode.defaultOpacity}%`;
  if (rawStencil) processedStencilCanvas = processStencilToCanvas(rawStencil);
  render();
});

$('rail-mirror').addEventListener('click', () => {
  isMirrored = !isMirrored;
  $('rail-mirror').classList.toggle('is-active', isMirrored);
  render();
});

$('rail-guide').addEventListener('click', () => {
  guideIndex = (guideIndex + 1) % BODY_GUIDES.length;
  const g = BODY_GUIDES[guideIndex];
  $('rail-guide-label').textContent = `Guide: ${g}`;
  $('rail-guide').classList.toggle('is-active', g !== 'Off');
  render();
});

const resetPlacement = () => {
  $('ar-size').value = '48';
  $('ar-rotation').value = '0';
  $('ar-x').value = '50';
  $('ar-y').value = '46';
  $('ar-size-val').textContent = '48%';
  $('ar-rot-val').textContent = '0°';
  isMirrored = false;
  $('rail-mirror').classList.remove('is-active');
  render();
};
$('rail-reset').addEventListener('click', resetPlacement);
$('ar-reset-btn').addEventListener('click', resetPlacement);

// Camera & ML Pose Tracking
const computeLandmarkAnchor = (points) => {
  const guide = BODY_GUIDES[guideIndex];
  if (guide === 'Forearm' && points[14] && points[16]) {
    const mx = (points[14].x + points[16].x) / 2;
    const my = (points[14].y + points[16].y) / 2;
    const dist = Math.hypot(points[16].x - points[14].x, points[16].y - points[14].y);
    const angle = Math.atan2(points[16].y - points[14].y, points[16].x - points[14].x) - Math.PI / 2;
    return { x: mx * video.videoWidth, y: my * video.videoHeight, width: Math.max(90, dist * video.videoWidth * 0.9), angle, label: 'ML Forearm Anchor' };
  }
  if (guide === 'Bicep' && points[12] && points[14]) {
    const mx = (points[12].x + points[14].x) / 2;
    const my = (points[12].y + points[14].y) / 2;
    const dist = Math.hypot(points[14].x - points[12].x, points[14].y - points[12].y);
    const angle = Math.atan2(points[14].y - points[12].y, points[14].x - points[12].x) - Math.PI / 2;
    return { x: mx * video.videoWidth, y: my * video.videoHeight, width: Math.max(100, dist * video.videoWidth * 1.05), angle, label: 'ML Bicep Anchor' };
  }
  if (points[11] && points[12] && points[23] && points[24]) {
    const shoulder = { x: (points[11].x + points[12].x) / 2, y: (points[11].y + points[12].y) / 2 };
    const hip = { x: (points[23].x + points[24].x) / 2, y: (points[23].y + points[24].y) / 2 };
    const shoulderSpan = Math.abs(points[11].x - points[12].x);
    return {
      x: shoulder.x * video.videoWidth,
      y: (shoulder.y * 0.58 + hip.y * 0.42) * video.videoHeight,
      width: Math.max(110, shoulderSpan * video.videoWidth * 1.35),
      angle: 0,
      label: 'ML Torso Anchor'
    };
  }
  return null;
};

const loop = async () => {
  if (!stream || video.readyState < HTMLMediaElement.HAVE_CURRENT_DATA) {
    requestAnimationFrame(loop);
    return;
  }
  if (tracking && poseLandmarker && lastVideoTime !== video.currentTime) {
    lastVideoTime = video.currentTime;
    const result = poseLandmarker.detectForVideo(video, performance.now());
    const points = result.landmarks?.[0];
    if (points) {
      latestAnchor = computeLandmarkAnchor(points);
      badge(latestAnchor ? latestAnchor.label : 'Finding body pose…', Boolean(latestAnchor));
    } else {
      latestAnchor = null;
      badge('Finding body pose…');
    }
  }
  render();
  requestAnimationFrame(loop);
};

const startCamera = async () => {
  if (!navigator.mediaDevices?.getUserMedia) {
    status('This browser does not support camera previews. Use a modern browser over HTTPS.');
    return;
  }
  try {
    $('ar-enable').disabled = true;
    status('Requesting camera permission…');
    stream?.getTracks().forEach((t) => t.stop());
    stream = await navigator.mediaDevices.getUserMedia({
      video: { facingMode: { ideal: facingMode }, width: { ideal: 1280 }, height: { ideal: 1280 } },
      audio: false
    });
    video.srcObject = stream;
    await video.play();
    video.hidden = false;
    $('ar-empty').hidden = true;
    $('ar-tracking').disabled = false;
    $('ar-enable').textContent = 'Camera live';
    badge(facingMode === 'user' ? 'Live selfie camera' : 'Live rear camera');
    status('Camera preview is live. Drag stencil or enable ML body pose anchoring.');
    requestAnimationFrame(loop);
  } catch (error) {
    $('ar-enable').disabled = false;
    status(error.name === 'NotAllowedError'
      ? 'Camera permission was not granted. You can still test stencils on the canvas.'
      : 'Camera could not start. Check that no other app is using it.');
  }
};

$('ar-enable').addEventListener('click', startCamera);
$('rail-flip-cam').addEventListener('click', () => {
  facingMode = facingMode === 'environment' ? 'user' : 'environment';
  if (stream) startCamera();
});

const loadPoseModel = async () => {
  if (poseLandmarker) return poseLandmarker;
  status('Loading on-device MediaPipe Pose model…');
  const { FilesetResolver, PoseLandmarker } = await import('https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.14');
  const vision = await FilesetResolver.forVisionTasks('https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.14/wasm');
  poseLandmarker = await PoseLandmarker.createFromOptions(vision, {
    baseOptions: {
      modelAssetPath: 'https://storage.googleapis.com/mediapipe-models/pose_landmarker/pose_landmarker_full/float16/1/pose_landmarker_full.task',
      delegate: 'GPU'
    },
    runningMode: 'VIDEO',
    numPoses: 1
  });
  return poseLandmarker;
};

const togglePoseTracking = async () => {
  if (!stream) {
    await startCamera();
    if (!stream) return;
  }
  try {
    $('ar-tracking').disabled = true;
    await loadPoseModel();
    tracking = !tracking;
    latestAnchor = null;
    $('ar-tracking').textContent = tracking ? 'Disable ML body pose anchor' : 'Enable ML body pose anchor';
    $('rail-track').classList.toggle('is-active', tracking);
    $('rail-track-label').textContent = tracking ? 'ML On' : 'Track';
    status(tracking ? 'ML body pose anchoring is active.' : 'Manual placement is active.');
    badge(tracking ? 'Finding body pose…' : 'Live camera', false);
  } catch (e) {
    tracking = false;
    status('ML pose model could not load. Manual placement remains available.');
  } finally {
    $('ar-tracking').disabled = false;
  }
};

$('ar-tracking').addEventListener('click', togglePoseTracking);
$('rail-track').addEventListener('click', togglePoseTracking);

// Capture composite snapshot
const captureSnapshot = () => {
  const out = document.createElement('canvas');
  out.width = overlay.width || 1080;
  out.height = overlay.height || 1440;
  const octx = out.getContext('2d');

  if (stream && video.videoWidth) {
    octx.drawImage(video, 0, 0, out.width, out.height);
  } else {
    const grad = octx.createRadialGradient(out.width * 0.5, out.height * 0.3, 40, out.width * 0.5, out.height * 0.5, out.height * 0.8);
    grad.addColorStop(0, '#2c153b');
    grad.addColorStop(1, '#070509');
    octx.fillStyle = grad;
    octx.fillRect(0, 0, out.width, out.height);
  }

  octx.drawImage(overlay, 0, 0, out.width, out.height);

  const link = document.createElement('a');
  const slug = activeStencilTitle.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || 'stencil';
  link.download = `beyond-tattoo-ar-${slug}.png`;
  link.href = out.toDataURL('image/png');
  link.click();
  status('Snapshot downloaded as high-resolution PNG!');
};

$('ar-shutter').addEventListener('click', captureSnapshot);
$('ar-download-btn').addEventListener('click', captureSnapshot);

window.addEventListener('resize', render);
window.addEventListener('pagehide', () => {
  stream?.getTracks().forEach((track) => track.stop());
  poseLandmarker?.close?.();
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
