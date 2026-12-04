<?php
declare(strict_types=1);

$layoutFile = dirname(__DIR__, 3) . '/lib/core/includes/app-layout.php';
if (!is_file($layoutFile)) $layoutFile = dirname(__DIR__) . '/includes/app-layout.php';
if (is_file($layoutFile)) require_once $layoutFile;

$wallet = bos_page_start(
    'Beyond Market',
    'BIT OS Core Hoodie',
    'Black premium oversized pullover with the icy-blue BIT atom and keyhole.'
);

$hoodieImages = [
    'Black BIT OS Core hoodie, front flat lay' => 'https://ih1.redbubble.net/image.6301056325.4837/ssrco,oversized_hoodie,flatlay,111112:1f01311efe,front,tall_portrait,x1000.webp',
    'Black BIT OS Core hoodie worn by a model' => 'https://ih1.redbubble.net/image.6301056325.4837/ssrco,oversized_hoodie,mens_01,111112:1f01311efe,front,close_portrait,x1000.webp',
    'Black BIT OS Core hoodie, second fit view' => 'https://ih1.redbubble.net/image.6301056325.4837/ssrco,oversized_hoodie,womens_01,111112:1f01311efe,front,close_portrait,x1000.webp',
];

$artworks = [
    [
        'slug' => 'atom-gateway',
        'title' => 'Atom Gateway',
        'collection' => 'Beyond Core',
        'desc' => 'Luminous gateway surrounded by atomic energy conduits.',
        'sx' => 2, 'sy' => 1
    ],
    [
        'slug' => 'astronaut-garden',
        'title' => 'Astronaut Garden',
        'collection' => 'Cosmic Series',
        'desc' => 'Explorer tending lunar botanicals under distant nebulae.',
        'sx' => 0, 'sy' => 0
    ],
    [
        'slug' => 'celestial-moth',
        'title' => 'Celestial Moth',
        'collection' => 'Mystic Series',
        'desc' => 'Iridescent wings navigating interstellar constellation maps.',
        'sx' => 2, 'sy' => 0
    ],
    [
        'slug' => 'cosmic-cassette',
        'title' => 'Cosmic Cassette',
        'collection' => 'Retro Wave',
        'desc' => 'Analog synthesizer tape drifting through orbital coordinates.',
        'sx' => 1, 'sy' => 1
    ],
    [
        'slug' => 'caribbean-sunrise',
        'title' => 'Caribbean Sunrise',
        'collection' => 'Island Series',
        'desc' => 'Warm dawn reflections across tropical coastal horizons.',
        'sx' => 1, 'sy' => 0
    ],
    [
        'slug' => 'tropical-botanicals',
        'title' => 'Tropical Botanicals',
        'collection' => 'Living Sanctuary',
        'desc' => 'Layered flora and living foliage studies in vibrant emerald.',
        'sx' => 0, 'sy' => 1
    ],
    [
        'slug' => 'rooftop-hoop',
        'title' => 'Rooftop Hoop',
        'collection' => 'Urban Energy',
        'desc' => 'Sunset court above metropolitan silhouettes and neon skyline.',
        'sx' => 3, 'sy' => 0
    ],
    [
        'slug' => 'haitian-kitchen',
        'title' => 'Haitian Kitchen',
        'collection' => 'Heritage & Culture',
        'desc' => 'Vibrant culinary heritage, traditional spices, and warm hearth.',
        'sx' => 3, 'sy' => 1
    ],
];
require_once __DIR__ . '/includes/market-nav.php';
?>
<link rel="stylesheet" href="<?=e(beyond_url('assets/css/bit-3d-glass.css?v=20261022-1'))?>">
<link rel="stylesheet" href="<?=e(beyond_url('beyond-market/assets/css/hoodie-storefront.css?v=20261016-1'))?>">

<div class="store-wrap">
  <?php render_beyond_market_nav('merch'); ?>
  <style>
    .market-hoodie { margin:24px 0 48px; }
    .market-hoodie-gallery { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:12px; }
    .market-hoodie-gallery img { display:block; width:100%; aspect-ratio:4/5; object-fit:contain; background:#f5f5f5; border-radius:14px; }
    .market-hoodie-copy { margin-bottom:20px; }
    @media(max-width:620px) { .market-hoodie-gallery { grid-template-columns:repeat(2,minmax(0,1fr)); } .market-hoodie-gallery img:first-child { grid-column:1/-1; } }
  </style>
  <section class="market-hoodie" aria-labelledby="market-hoodie-title">
    <header class="market-hoodie-copy">
      <h1 id="market-hoodie-title">BIT OS Core Hoodie</h1>
      <p>Black premium oversized pullover with the icy-blue BIT atom and keyhole.</p>
      <p>Shipping handled by Redbubble.</p>
    </header>
    <div class="market-hoodie-gallery">
      <?php foreach ($hoodieImages as $alt => $image): ?>
        <img src="<?= e($image) ?>" alt="<?= e($alt) ?>" decoding="async">
      <?php endforeach; ?>
    </div>
  </section>

  <!-- The Asset Drop: The 4K Beyond Wallpaper Collection -->
  <section class="wallpaper-section" id="wallpapers" aria-label="Digital wallpaper gallery">
    <aside class="wallpaper-banner">
      <div class="wallpaper-banner-copy">
        <h3>The 4K Beyond Wallpaper Collection</h3>
        <p>Our original artworks remastered in crisp 3840×2160 ultra-HD for your desktop and mobile displays. Explore the collection below.</p>
      </div>
      <span class="wallpaper-badge">4K Wallpapers</span>
    </aside>

    <div class="wallpaper-grid">
      <!-- Special 4K Atom Core Procedural Wallpaper -->
      <article class="wallpaper-card wp-atom-core" data-title="BIT Atom Nebula 4K" data-collection="Signature Edition" data-slug="atom-core">
        <div class="wallpaper-visual">
          <svg viewBox="0 0 48 48" xmlns="http://www.w3.org/2000/svg">
            <defs>
              <linearGradient id="wpOrbitGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#62a5ff"/>
                <stop offset="50%" stop-color="#9a6dff"/>
                <stop offset="100%" stop-color="#f05ab8"/>
              </linearGradient>
            </defs>
            <circle cx="24" cy="24" r="10" fill="none" stroke="#a786ff" stroke-width="0.7" opacity="0.3"/>
            <ellipse cx="24" cy="24" rx="16.5" ry="5.7" fill="none" stroke="url(#wpOrbitGrad)" stroke-width="1.2"/>
            <ellipse cx="24" cy="24" rx="16.5" ry="5.7" fill="none" stroke="url(#wpOrbitGrad)" stroke-width="1.2" transform="rotate(60 24 24)"/>
            <ellipse cx="24" cy="24" rx="16.5" ry="5.7" fill="none" stroke="url(#wpOrbitGrad)" stroke-width="1.2" transform="rotate(120 24 24)"/>
            <path d="M24 17.4 A4.6 4.6 0 0 0 21.6 25.9 L19.8 31.2 L28.2 31.2 L26.4 25.9 A4.6 4.6 0 0 0 24 17.4 Z" fill="none" stroke="#fff" stroke-width="1.3" stroke-linejoin="round"/>
          </svg>
          <div class="wallpaper-overlay">
            <div class="wallpaper-meta">
              <small>Beyond Core</small>
              <h4>BIT Atom Nebula 4K</h4>
            </div>
            <div class="wallpaper-actions">
              <button class="wp-action-btn btn-wp-preview" type="button" data-slug="atom-core">Preview</button>
              <button class="wp-action-btn btn-wp-download" type="button" data-slug="atom-core">Download 4K</button>
            </div>
          </div>
        </div>
      </article>

      <!-- The 8 Original Artworks -->
      <?php foreach ($artworks as $art): ?>
        <article class="wallpaper-card wp-<?=e($art['slug'])?>" data-title="<?=e($art['title'])?>" data-collection="<?=e($art['collection'])?>" data-slug="<?=e($art['slug'])?>" data-sx="<?=$art['sx']?>" data-sy="<?=$art['sy']?>">
          <div class="wallpaper-visual">
            <div class="wallpaper-overlay">
              <div class="wallpaper-meta">
                <small><?=e($art['collection'])?></small>
                <h4><?=e($art['title'])?></h4>
              </div>
              <div class="wallpaper-actions">
                <button class="wp-action-btn btn-wp-preview" type="button" data-slug="<?=e($art['slug'])?>">Preview</button>
                <button class="wp-action-btn btn-wp-download" type="button" data-slug="<?=e($art['slug'])?>">Download 4K</button>
              </div>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
</div>

<!-- Size Chart Dialog -->
<dialog class="store-modal" id="sizeModal">
  <div class="modal-header">
    <h3>Garment Fit &amp; Size Guide</h3>
    <button class="modal-close-btn" id="closeSizeModal" type="button" aria-label="Close size guide">×</button>
  </div>
  <div class="unit-switch" role="group" aria-label="Measurement unit">
    <button class="unit-btn active" id="unitInches" type="button">Inches (in)</button>
    <button class="unit-btn" id="unitCm" type="button">Centimeters (cm)</button>
  </div>
  <div class="size-table-wrap">
    <table class="size-table" id="sizeTable">
      <thead>
        <tr>
          <th>Size</th>
          <th>Chest Width</th>
          <th>Body Length</th>
          <th>Sleeve Length</th>
        </tr>
      </thead>
      <tbody>
        <tr><td><strong>S</strong></td><td class="val-chest" data-in="22.5" data-cm="57">22.5 in</td><td class="val-length" data-in="27.0" data-cm="68.5">27.0 in</td><td class="val-sleeve" data-in="33.5" data-cm="85">33.5 in</td></tr>
        <tr><td><strong>M</strong></td><td class="val-chest" data-in="23.5" data-cm="60">23.5 in</td><td class="val-length" data-in="28.0" data-cm="71">28.0 in</td><td class="val-sleeve" data-in="34.5" data-cm="87.5">34.5 in</td></tr>
        <tr><td><strong>L</strong></td><td class="val-chest" data-in="24.5" data-cm="62">24.5 in</td><td class="val-length" data-in="29.0" data-cm="73.5">29.0 in</td><td class="val-sleeve" data-in="35.5" data-cm="90">35.5 in</td></tr>
        <tr><td><strong>XL</strong></td><td class="val-chest" data-in="25.5" data-cm="65">25.5 in</td><td class="val-length" data-in="30.0" data-cm="76">30.0 in</td><td class="val-sleeve" data-in="36.5" data-cm="92.5">36.5 in</td></tr>
        <tr><td><strong>2XL</strong></td><td class="val-chest" data-in="26.5" data-cm="67">26.5 in</td><td class="val-length" data-in="31.0" data-cm="78.5">31.0 in</td><td class="val-sleeve" data-in="37.5" data-cm="95">37.5 in</td></tr>
      </tbody>
    </table>
  </div>
  <p style="color:var(--store-text-muted);font-size:0.8rem;line-height:1.5;margin:0;">
    <strong>Fit Advisory:</strong> True-to-size architectural fit with a drop shoulder. If you prefer an oversized or slouchy streetwear drape, size up by one size.
  </p>
</dialog>

<!-- Wallpaper Preview & Download Lightbox Dialog -->
<dialog class="store-modal lightbox-modal" id="wallpaperModal">
  <div class="modal-header">
    <div id="lightboxTitleGroup">
      <small style="color:var(--store-accent-cyan);font-weight:800;text-transform:uppercase;letter-spacing:1px;" id="lightboxCollection">Collection</small>
      <h3 id="lightboxTitle" style="margin-top:2px;">Artwork Title</h3>
    </div>
    <button class="modal-close-btn" id="closeWallpaperModal" type="button" aria-label="Close preview">×</button>
  </div>
  <div class="lightbox-preview">
    <canvas id="lightboxCanvas" width="1920" height="1080"></canvas>
  </div>
  <div class="lightbox-actions">
    <div style="color:var(--store-text-muted);font-size:0.82rem;">
      <strong>High-Resolution Asset</strong> · 4K Ultra-HD 3840×2160
    </div>
    <button class="btn-order-stripe" id="lightboxDownloadBtn" type="button" style="padding:10px 22px;font-size:0.85rem;">
      Download 4K Image
    </button>
  </div>
</dialog>

<!-- Offscreen image loader for sprite slicing -->
<img id="spriteAssetImage" src="<?=e(beyond_url('beyond-market/assets/images/beyond-original-artworks.png'))?>" alt="Asset Sprite" style="display:none;">

<script>
(() => {
  // --- Wallpaper Lightbox & 4K Generator ---
  const wallpaperModal = document.getElementById('wallpaperModal');
  const lightboxCanvas = document.getElementById('lightboxCanvas');
  const lightboxTitle = document.getElementById('lightboxTitle');
  const lightboxCollection = document.getElementById('lightboxCollection');
  const lightboxDownloadBtn = document.getElementById('lightboxDownloadBtn');
  const spriteImg = document.getElementById('spriteAssetImage');
  const closeWallpaperModal = document.getElementById('closeWallpaperModal');

  let activeWallpaperSlug = '';

  function renderWallpaperToCanvas(slug, targetCanvas, width, height) {
    targetCanvas.width = width;
    targetCanvas.height = height;
    const ctx = targetCanvas.getContext('2d');

    if (slug === 'atom-core') {
      // Procedural 4K Atom Core
      const grad = ctx.createRadialGradient(width/2, height/2, 20, width/2, height/2, width/1.1);
      grad.addColorStop(0, '#261b47');
      grad.addColorStop(0.5, '#13182b');
      grad.addColorStop(1, '#06080e');
      ctx.fillStyle = grad;
      ctx.fillRect(0, 0, width, height);

      // Starfield particles
      ctx.fillStyle = '#ffffff';
      for (let i = 0; i < 280; i++) {
        const px = Math.random() * width;
        const py = Math.random() * height;
        const pr = Math.random() * 2;
        ctx.globalAlpha = Math.random() * 0.8 + 0.2;
        ctx.beginPath();
        ctx.arc(px, py, pr, 0, Math.PI * 2);
        ctx.fill();
      }
      ctx.globalAlpha = 1;

      // Glow behind Atom
      const coreGlow = ctx.createRadialGradient(width/2, height/2, 0, width/2, height/2, width * 0.25);
      coreGlow.addColorStop(0, 'rgba(154, 109, 255, 0.45)');
      coreGlow.addColorStop(0.7, 'rgba(98, 165, 255, 0.15)');
      coreGlow.addColorStop(1, 'rgba(0,0,0,0)');
      ctx.fillStyle = coreGlow;
      ctx.beginPath();
      ctx.arc(width/2, height/2, width * 0.25, 0, Math.PI * 2);
      ctx.fill();

      // Orbits
      const orbitGrad = ctx.createLinearGradient(width*0.35, height*0.35, width*0.65, height*0.65);
      orbitGrad.addColorStop(0, '#62a5ff');
      orbitGrad.addColorStop(0.5, '#9a6dff');
      orbitGrad.addColorStop(1, '#f05ab8');

      ctx.strokeStyle = orbitGrad;
      ctx.lineWidth = width * 0.007;

      const drawEllipse = (angle) => {
        ctx.save();
        ctx.translate(width/2, height/2);
        ctx.rotate(angle);
        ctx.beginPath();
        ctx.ellipse(0, 0, width * 0.22, height * 0.18, 0, 0, Math.PI * 2);
        ctx.stroke();
        ctx.restore();
      };
      drawEllipse(0);
      drawEllipse(Math.PI / 3);
      drawEllipse(Math.PI * 2 / 3);

      // Text signature
      ctx.fillStyle = '#ffffff';
      ctx.font = `bold ${Math.round(width * 0.015)}px Inter, system-ui, sans-serif`;
      ctx.textAlign = 'center';
      ctx.letterSpacing = '4px';
      ctx.fillText('BEYOND IMAGINATION TECHNOLOGIES', width/2, height * 0.88);
      ctx.fillStyle = '#62a5ff';
      ctx.font = `${Math.round(width * 0.011)}px Inter, system-ui, sans-serif`;
      ctx.fillText('4K ULTRA-HD ATOM MASTER · SPEC 2.3', width/2, height * 0.92);
      return;
    }

    // Sliced artwork from sprite
    const card = document.querySelector(`.wallpaper-card[data-slug="${slug}"]`);
    if (!card) return;
    const sxIndex = parseInt(card.dataset.sx, 10) || 0;
    const syIndex = parseInt(card.dataset.sy, 10) || 0;

    if (spriteImg.complete && spriteImg.naturalWidth > 0) {
      const tileW = spriteImg.naturalWidth / 4;
      const tileH = spriteImg.naturalHeight / 2;
      const sx = sxIndex * tileW;
      const sy = syIndex * tileH;

      ctx.drawImage(spriteImg, sx, sy, tileW, tileH, 0, 0, width, height);

      // Subtle high-end border frame
      ctx.strokeStyle = 'rgba(255, 255, 255, 0.08)';
      ctx.lineWidth = 1;
      ctx.strokeRect(10, 10, width - 20, height - 20);
    } else {
      ctx.fillStyle = '#0e1422';
      ctx.fillRect(0, 0, width, height);
      ctx.fillStyle = '#ffffff';
      ctx.font = '24px sans-serif';
      ctx.textAlign = 'center';
      ctx.fillText('Loading Asset...', width/2, height/2);
    }
  }

  function openWallpaperLightbox(card) {
    const slug = card.dataset.slug;
    const title = card.dataset.title;
    const col = card.dataset.collection;
    activeWallpaperSlug = slug;

    lightboxTitle.textContent = title;
    lightboxCollection.textContent = col;
    renderWallpaperToCanvas(slug, lightboxCanvas, 1920, 1080);
    wallpaperModal.showModal();
  }

  document.querySelectorAll('.btn-wp-preview').forEach(btn => {
    btn.addEventListener('click', (e) => {
      e.stopPropagation();
      const card = btn.closest('.wallpaper-card');
      openWallpaperLightbox(card);
    });
  });

  document.querySelectorAll('.wallpaper-card').forEach(card => {
    card.addEventListener('click', () => openWallpaperLightbox(card));
  });

  function downloadFull4KWallpaper(slug, title) {
    const exportCanvas = document.createElement('canvas');
    renderWallpaperToCanvas(slug, exportCanvas, 3840, 2160);
    const link = document.createElement('a');
    link.download = `Beyond-${slug}-4K-Wallpaper.png`;
    link.href = exportCanvas.toDataURL('image/png');
    link.click();
  }

  document.querySelectorAll('.btn-wp-download').forEach(btn => {
    btn.addEventListener('click', (e) => {
      e.stopPropagation();
      const card = btn.closest('.wallpaper-card');
      downloadFull4KWallpaper(card.dataset.slug, card.dataset.title);
    });
  });

  lightboxDownloadBtn.addEventListener('click', () => {
    if (activeWallpaperSlug) {
      downloadFull4KWallpaper(activeWallpaperSlug, lightboxTitle.textContent);
    }
  });

  closeWallpaperModal.addEventListener('click', () => wallpaperModal.close());
  wallpaperModal.addEventListener('click', (e) => { if (e.target === wallpaperModal) wallpaperModal.close(); });
})();
</script>

<?php bos_page_end(); ?>
