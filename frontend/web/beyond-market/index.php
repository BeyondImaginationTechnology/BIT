<?php
declare(strict_types=1);

$layoutFile = dirname(__DIR__, 3) . '/lib/core/includes/app-layout.php';
if (!is_file($layoutFile)) $layoutFile = dirname(__DIR__) . '/includes/app-layout.php';
if (is_file($layoutFile)) require_once $layoutFile;

$stripeFile = dirname(__DIR__, 3) . '/lib/core/includes/marketplace-stripe.php';
if (!is_file($stripeFile)) $stripeFile = dirname(__DIR__) . '/includes/marketplace-stripe.php';
if (is_file($stripeFile)) require_once $stripeFile;

$wallet = bos_page_start(
    'Beyond Market',
    'The BIT Atom Hoodie — Official Storefront',
    'Official Beyond Imagination Technologies Atom Hoodie. Heavyweight 460 GSM organic French terry with precision-embroidered luminous atom insignia.'
);

$pdo = null;
$hoodieListing = null;
try {
    $pdo = beyond_db();
    $stmt = $pdo->prepare("SELECT id,title,short_description,price_cash,price_bits,currency,quantity,status FROM listings WHERE (title LIKE '%hoodie%' OR item_type='physical') AND status='active' ORDER BY id ASC LIMIT 1");
    $stmt->execute();
    $hoodieListing = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
} catch (Throwable $e) {
    $hoodieListing = null;
}

$listingId = $hoodieListing ? (int)$hoodieListing['id'] : 1;
$cashPrice = $hoodieListing ? (float)$hoodieListing['price_cash'] : 88.00;
$bitsPrice = $hoodieListing ? (int)$hoodieListing['price_bits'] : 4500;
$currency = $hoodieListing ? (string)$hoodieListing['currency'] : 'USD';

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
  <!-- Drop Status Bar -->
  <aside class="store-drop-banner" aria-label="Drop announcement">
    <div class="store-drop-tag">
      <span class="pulse-dot"></span>
      <span>Founder Edition · Drop 01</span>
    </div>
    <div class="store-drop-copy">
      <strong>Limited to 250 numbered garments.</strong> Free worldwide carbon-neutral shipping &amp; 4K Wallpaper Vault unlock included.
    </div>
    <a class="store-drop-link" href="#wallpapers">Browse 4K Wallpapers ↓</a>
  </aside>

  <!-- Flagship Single-Item Hero Showcase -->
  <main class="flagship-hero">
    <!-- Left Column: Interactive Vector Visualizer -->
    <section class="visualizer-container" aria-label="Hoodie interactive showcase">
      <div class="visualizer-stage" id="visualizerStage" data-colorway="obsidian" data-view="front">
        <div class="visualizer-glow" id="visualizerGlow"></div>

        <div class="hoodie-interactive-wrap" id="hoodieWrap">
          <!-- Interactive SVG Hoodie Mockup -->
          <svg class="hoodie-svg" id="hoodieSvg" viewBox="0 0 500 520" xmlns="http://www.w3.org/2000/svg">
            <defs>
              <!-- Colorway Gradients -->
              <linearGradient id="gradObsidian" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#19202e"/>
                <stop offset="45%" stop-color="#0f1420"/>
                <stop offset="100%" stop-color="#080b11"/>
              </linearGradient>
              <linearGradient id="gradObsidianShade" x1="0%" y1="0%" x2="0%" y2="100%">
                <stop offset="0%" stop-color="rgba(0,0,0,0)"/>
                <stop offset="100%" stop-color="rgba(0,0,0,0.55)"/>
              </linearGradient>

              <linearGradient id="gradViolet" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#2d1c47"/>
                <stop offset="45%" stop-color="#1e1231"/>
                <stop offset="100%" stop-color="#100a1c"/>
              </linearGradient>

              <linearGradient id="gradBone" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#f6f3ec"/>
                <stop offset="45%" stop-color="#e9e4da"/>
                <stop offset="100%" stop-color="#d4cdc2"/>
              </linearGradient>

              <!-- Atom Logo Linear Gradient -->
              <linearGradient id="hoodieAtomOrbit" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#62a5ff"/>
                <stop offset="50%" stop-color="#9a6dff"/>
                <stop offset="100%" stop-color="#f05ab8"/>
              </linearGradient>

              <filter id="atomGlow" x="-50%" y="-50%" width="200%" height="200%">
                <feGaussianBlur stdDeviation="3.5" result="glow"/>
                <feMerge>
                  <feMergeNode in="glow"/>
                  <feMergeNode in="SourceGraphic"/>
                </feMerge>
              </filter>
            </defs>

            <!-- FRONT VIEW GROUP -->
            <g id="viewFront">
              <!-- Hood Shadow & Back Rim -->
              <path d="M185 85 C195 40 305 40 315 85 C290 60 210 60 185 85 Z" fill="#04060a" opacity="0.6"/>

              <!-- Body Torso -->
              <path class="hoodie-body-fill" d="M140 160 L105 210 L125 435 L170 440 L170 480 L330 480 L330 440 L375 435 L395 210 L360 160 L320 100 C290 120 210 120 180 100 Z" fill="url(#gradObsidian)"/>

              <!-- Left & Right Sleeves with Drop Shoulder -->
              <!-- Left Sleeve -->
              <path class="hoodie-body-fill" d="M140 160 L50 290 L85 320 L135 240 L125 435 Z" fill="url(#gradObsidian)"/>
              <path d="M50 290 L40 315 L72 342 L85 320 Z" fill="#0c1018" class="hoodie-rib-fill"/>

              <!-- Right Sleeve -->
              <path class="hoodie-body-fill" d="M360 160 L450 290 L415 320 L365 240 L375 435 Z" fill="url(#gradObsidian)"/>
              <path d="M450 290 L460 315 L428 342 L415 320 Z" fill="#0c1018" class="hoodie-rib-fill"/>

              <!-- Torso Shading & Seams -->
              <path d="M140 160 L125 435 L170 440 L170 480 L330 480 L330 440 L375 435 L360 160 Z" fill="url(#gradObsidianShade)" opacity="0.3"/>

              <!-- Bottom Ribbed Hem -->
              <path d="M170 440 L330 440 L330 480 L170 480 Z" fill="#090d15" class="hoodie-rib-fill" stroke="rgba(255,255,255,0.06)" stroke-width="1"/>

              <!-- Kangaroo Pocket -->
              <path d="M185 320 L315 320 L345 425 L155 425 Z" fill="#0b0f19" class="hoodie-pocket-fill" stroke="rgba(255,255,255,0.08)" stroke-width="1.2"/>
              <path d="M185 320 L155 425" stroke="rgba(255,255,255,0.14)" stroke-width="1.5" stroke-linecap="round"/>
              <path d="M315 320 L345 425" stroke="rgba(255,255,255,0.14)" stroke-width="1.5" stroke-linecap="round"/>

              <!-- Double-Layer Crossover Hood -->
              <path class="hoodie-body-fill" d="M175 100 C160 160 215 175 250 175 C285 175 340 160 325 100 C315 50 185 50 175 100 Z" fill="url(#gradObsidian)"/>
              <!-- Hood Inner Layer -->
              <path d="M210 110 C200 150 235 165 250 165 C265 165 300 150 290 110 C275 80 225 80 210 110 Z" fill="#05070c"/>
              <!-- Drawstrings with Metallic Aglets -->
              <path d="M232 165 C230 200 226 230 224 250" stroke="#d5dbe8" stroke-width="2.5" fill="none" stroke-linecap="round"/>
              <rect x="222" y="250" width="4" height="14" rx="2" fill="url(#hoodieAtomOrbit)"/>

              <path d="M268 165 C270 200 274 230 276 250" stroke="#d5dbe8" stroke-width="2.5" fill="none" stroke-linecap="round"/>
              <rect x="274" y="250" width="4" height="14" rx="2" fill="url(#hoodieAtomOrbit)"/>

              <!-- EMBROIDERED BIT ATOM LOGO (Chest Crest) -->
              <g transform="translate(198, 205) scale(0.95)" filter="url(#atomGlow)">
                <!-- Ambient Orbit Glow -->
                <circle cx="24" cy="24" r="18" fill="none" stroke="url(#hoodieAtomOrbit)" stroke-width="0.8" opacity="0.3"/>
                <!-- Three Atomic Orbits -->
                <ellipse cx="24" cy="24" rx="17" ry="6" fill="none" stroke="url(#hoodieAtomOrbit)" stroke-width="1.8"/>
                <ellipse cx="24" cy="24" rx="17" ry="6" fill="none" stroke="url(#hoodieAtomOrbit)" stroke-width="1.8" transform="rotate(60 24 24)"/>
                <ellipse cx="24" cy="24" rx="17" ry="6" fill="none" stroke="url(#hoodieAtomOrbit)" stroke-width="1.8" transform="rotate(120 24 24)"/>
                <!-- Orbit Particle Nodes -->
                <circle cx="40" cy="22.5" r="1.3" fill="#fff"/>
                <circle cx="15" cy="10.5" r="1.2" fill="#fff"/>
                <circle cx="17" cy="38.5" r="1.2" fill="#fff"/>
                <!-- Core Keyhole Gateway -->
                <path d="M24 16.5 A4.8 4.8 0 0 0 21.5 25.5 L19.5 31.5 L28.5 31.5 L26.5 25.5 A4.8 4.8 0 0 0 24 16.5 Z" fill="none" stroke="#fff" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>
              </g>

              <!-- NFC Authentication Tag (Hem) -->
              <g transform="translate(178, 452)">
                <rect width="28" height="16" rx="3" fill="#080a10" stroke="rgba(255,255,255,0.2)" stroke-width="0.8"/>
                <text x="14" y="11" fill="var(--store-accent-cyan)" font-size="6" font-weight="900" text-anchor="middle" letter-spacing="0.5">NFC</text>
              </g>
            </g>

            <!-- BACK VIEW GROUP (Initially Hidden) -->
            <g id="viewBack" style="display:none;">
              <!-- Hood Drawn Back -->
              <path class="hoodie-body-fill" d="M175 80 C160 170 340 170 325 80 C315 45 185 45 175 80 Z" fill="url(#gradObsidian)"/>

              <!-- Back Torso -->
              <path class="hoodie-body-fill" d="M140 150 L105 210 L125 435 L170 440 L170 480 L330 480 L330 440 L375 435 L395 210 L360 150 L320 85 C290 100 210 100 180 85 Z" fill="url(#gradObsidian)"/>
              <path d="M170 440 L330 440 L330 480 L170 480 Z" fill="#090d15" class="hoodie-rib-fill"/>

              <!-- Left & Right Sleeves (Back) -->
              <path class="hoodie-body-fill" d="M140 150 L50 290 L85 320 L135 240 L125 435 Z" fill="url(#gradObsidian)"/>
              <path class="hoodie-body-fill" d="M360 150 L450 290 L415 320 L365 240 L375 435 Z" fill="url(#gradObsidian)"/>

              <!-- EXPANDED BACK ATOMIC BLUEPRINT GRAPHIC -->
              <g transform="translate(250, 275)" filter="url(#atomGlow)">
                <!-- Target Rings & Reticles -->
                <circle cx="0" cy="0" r="75" fill="none" stroke="url(#hoodieAtomOrbit)" stroke-width="0.8" stroke-dasharray="3 3" opacity="0.4"/>
                <circle cx="0" cy="0" r="55" fill="none" stroke="url(#hoodieAtomOrbit)" stroke-width="1.2" opacity="0.7"/>

                <!-- Massive Atomic Orbits -->
                <ellipse cx="0" cy="0" rx="68" ry="24" fill="none" stroke="url(#hoodieAtomOrbit)" stroke-width="2.4"/>
                <ellipse cx="0" cy="0" rx="68" ry="24" fill="none" stroke="url(#hoodieAtomOrbit)" stroke-width="2.4" transform="rotate(60)"/>
                <ellipse cx="0" cy="0" rx="68" ry="24" fill="none" stroke="url(#hoodieAtomOrbit)" stroke-width="2.4" transform="rotate(120)"/>

                <!-- Center Gateway Core -->
                <path d="M0 -22 A12 12 0 0 0 -6 0 L-10 16 L10 16 L6 0 A12 12 0 0 0 0 -22 Z" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>

                <!-- Blueprint Coordinate Text -->
                <text x="0" y="44" fill="#fff" font-size="9" font-weight="900" text-anchor="middle" letter-spacing="3">BEYOND IMAGINATION</text>
                <text x="0" y="58" fill="var(--store-accent-cyan)" font-size="7" font-weight="700" text-anchor="middle" letter-spacing="2">SPEC 2.3 · ATOM CORE 01</text>
              </g>
            </g>

            <!-- MACRO DETAIL VIEW GROUP (Initially Hidden) -->
            <g id="viewMacro" style="display:none;">
              <!-- Zoomed Fabric Canvas Background -->
              <rect x="0" y="0" width="500" height="520" rx="20" fill="url(#gradObsidian)"/>
              <rect x="0" y="0" width="500" height="520" rx="20" fill="url(#gradObsidianShade)" opacity="0.4"/>

              <!-- Macro Embroidered Crest -->
              <g transform="translate(250, 240) scale(3.4)" filter="url(#atomGlow)">
                <ellipse cx="0" cy="0" rx="24" ry="8" fill="none" stroke="url(#hoodieAtomOrbit)" stroke-width="1.8"/>
                <ellipse cx="0" cy="0" rx="24" ry="8" fill="none" stroke="url(#hoodieAtomOrbit)" stroke-width="1.8" transform="rotate(60)"/>
                <ellipse cx="0" cy="0" rx="24" ry="8" fill="none" stroke="url(#hoodieAtomOrbit)" stroke-width="1.8" transform="rotate(120)"/>
                <circle cx="23" cy="2" r="1.5" fill="#fff"/>
                <circle cx="-12" cy="-18" r="1.5" fill="#fff"/>
                <circle cx="-11" cy="20" r="1.5" fill="#fff"/>
                <path d="M0 -8 A4.5 4.5 0 0 0 -2.5 0 L-3.8 6 L3.8 6 L2.5 0 A4.5 4.5 0 0 0 0 -8 Z" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
              </g>

              <text x="250" y="450" fill="#fff" font-size="12" font-weight="900" text-anchor="middle" letter-spacing="3">HIGH-DENSITY REFLECTIVE EMBROIDERY</text>
              <text x="250" y="472" fill="var(--store-accent-cyan)" font-size="10" font-weight="700" text-anchor="middle" letter-spacing="1.5">METALLIC IRIDESCENT THREAD · 460 GSM TERRY</text>
            </g>
          </svg>
        </div>

        <!-- Hotspot Floating Badges -->
        <div class="visualizer-hotspots" id="hotspots">
          <span class="hotspot-pill hotspot-crest" title="Precision embroidered with reflective thread">
            <i></i> Reflective Atom Crest
          </span>
          <span class="hotspot-pill hotspot-fabric" title="Heavyweight 460 GSM organic French terry cotton">
            <i></i> 460 GSM French Terry
          </span>
          <span class="hotspot-pill hotspot-nfc" title="Integrated NFC chip linking to digital ownership passport">
            <i></i> Beyond ID NFC Tag
          </span>
        </div>
      </div>

      <!-- View Angle Controls -->
      <nav class="visualizer-controls" aria-label="Product angles">
        <div class="view-toggle-group">
          <button class="view-btn active" type="button" data-view="front">Front View</button>
          <button class="view-btn" type="button" data-view="back">Back Graphic</button>
          <button class="view-btn" type="button" data-view="macro">Macro Stitch</button>
        </div>
        <div class="visualizer-hint">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M3 12a9 9 0 0 1 15-6.7L21 8M21 3v5h-5M21 12a9 9 0 0 1-15 6.7L3 16M3 21v-5h5"/>
          </svg>
          <span>Interactive 3D Stage</span>
        </div>
      </nav>
    </section>

    <!-- Right Column: Purchasing & Customization Panel -->
    <section class="purchase-panel" aria-label="Product ordering">
      <div class="purchase-header">
        <div class="kicker-row">
          <span class="edition-badge">Founder Edition · 250 Units</span>
          <span class="stock-status">In Production · Shipping Soon</span>
        </div>
        <h1 class="product-title">The BIT Atom Hoodie</h1>
        <p class="product-tagline">
          Architectural drop-shoulder silhouette crafted from 460 GSM organic French terry cotton. Features the iconic Beyond Imagination Technologies atom crest in reflective precision embroidery and an embedded Beyond ID NFC certificate.
        </p>
      </div>

      <!-- Price Box -->
      <div class="price-box">
        <div class="price-main">
          <span class="price-amount" id="displayCashPrice">$<?=number_format($cashPrice, 0)?></span>
          <span class="price-bits" id="displayBitsPrice">or <?=number_format($bitsPrice)?> bit$</span>
        </div>
        <div class="shipping-perk">
          <strong>Free Express Shipping</strong>
          <span>Canada &amp; United States</span>
        </div>
      </div>

      <!-- Colorway Selection -->
      <div class="config-group">
        <div class="config-label-row">
          <span class="config-title">Colorway</span>
          <span class="config-selected" id="colorwayLabel">Obsidian Black</span>
        </div>
        <div class="swatch-group" role="radiogroup" aria-label="Hoodie colorways">
          <button class="colorway-swatch active" type="button" data-color="obsidian" data-name="Obsidian Black" data-glow="rgba(98, 165, 255, 0.3)">
            <span class="swatch-dot" style="background:#0c1018;"></span>
            <span>Obsidian</span>
          </button>
          <button class="colorway-swatch" type="button" data-color="violet" data-name="Cosmic Violet" data-glow="rgba(154, 109, 255, 0.4)">
            <span class="swatch-dot" style="background:#1e1231;"></span>
            <span>Cosmic Violet</span>
          </button>
          <button class="colorway-swatch" type="button" data-color="bone" data-name="Starlight Bone" data-glow="rgba(240, 90, 184, 0.3)">
            <span class="swatch-dot" style="background:#e9e4da;"></span>
            <span>Starlight Bone</span>
          </button>
        </div>
      </div>

      <!-- Size Selection -->
      <div class="config-group">
        <div class="config-label-row">
          <span class="config-title">Select Size</span>
          <button class="size-chart-trigger" id="sizeChartBtn" type="button">Size Guide &amp; Fit</button>
        </div>
        <div class="size-group" role="radiogroup" aria-label="Garment sizes">
          <button class="size-btn" type="button" data-size="S">S</button>
          <button class="size-btn active" type="button" data-size="M">M</button>
          <button class="size-btn" type="button" data-size="L">L</button>
          <button class="size-btn" type="button" data-size="XL">XL</button>
          <button class="size-btn" type="button" data-size="2XL">2XL</button>
        </div>
      </div>

      <!-- Quantity & Order Actions -->
      <div class="cta-group">
        <div class="qty-cta-row">
          <div class="qty-stepper" aria-label="Quantity selector">
            <button class="qty-btn" id="qtyMinus" type="button" aria-label="Decrease quantity">−</button>
            <span class="qty-val" id="qtyDisplay">1</span>
            <button class="qty-btn" id="qtyPlus" type="button" aria-label="Increase quantity">+</button>
          </div>

          <a class="btn-order-stripe" id="btnStripeCheckout" href="<?=e(beyond_url('beyond-sell/checkout.php?id=' . $listingId . '&method=stripe'))?>">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
              <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4zM3 6h18M16 10a4 4 0 0 1-8 0"/>
            </svg>
            <span id="btnStripeLabel">Order Now · $<?=number_format($cashPrice, 0)?> USD</span>
          </a>
        </div>

        <a class="btn-order-bits" id="btnBitsCheckout" href="<?=e(beyond_url('beyond-sell/checkout.php?id=' . $listingId . '&method=bits'))?>">
          <span>⚡ Redeem with bit$ Wallet (<?=number_format($bitsPrice)?> bit$)</span>
        </a>
      </div>

      <!-- Trust Badges -->
      <div class="trust-badges">
        <div class="trust-item">
          <strong>⚡ Priority Fulfillment</strong>
          <span>Dispatches within 48h</span>
        </div>
        <div class="trust-item">
          <strong>🛡️ Verified Authenticity</strong>
          <span>Beyond ID NFC passport</span>
        </div>
        <div class="trust-item">
          <strong>📦 30-Day Guarantee</strong>
          <span>Hassle-free size exchange</span>
        </div>
      </div>
    </section>
  </main>

  <!-- Craftsmanship / Technical Specifications Section -->
  <section class="spec-section" aria-label="Garment specifications">
    <header class="section-header">
      <span class="section-kicker">Material Architecture</span>
      <h2 class="section-title">Engineered to Outlast.</h2>
      <p class="section-subtitle">
        Every detail of the BIT Atom Hoodie is purposefully constructed for architectural structure, tactile comfort, and subtle technical precision.
      </p>
    </header>

    <div class="spec-grid">
      <article class="spec-card">
        <span class="spec-card-num">01 / FLEECE</span>
        <h3>460 GSM French Terry</h3>
        <p>Ultra-dense, pre-shrunk organic cotton looped terry that holds a clean architectural shape without bagging or piling over time.</p>
      </article>

      <article class="spec-card">
        <span class="spec-card-num">02 / EMBROIDERY</span>
        <h3>Luminous Atomic Crest</h3>
        <p>Multi-directional high-density embroidery utilizing light-reactive metallic threads that subtly illuminate in low-light environments.</p>
      </article>

      <article class="spec-card">
        <span class="spec-card-num">03 / SILHOUETTE</span>
        <h3>Architectural Crossover Hood</h3>
        <p>Double-ply hood construction with an overlapping collar that naturally frames the neck and holds its form without drawstring sag.</p>
      </article>

      <article class="spec-card">
        <span class="spec-card-num">04 / IDENTITY</span>
        <h3>Beyond ID NFC Passport</h3>
        <p>Tap your smartphone against the woven hem label to instantly verify garment authenticity and mint your digital ownership badge.</p>
      </article>
    </div>
  </section>

  <!-- The Asset Drop: The 4K Beyond Wallpaper Collection -->
  <section class="wallpaper-section" id="wallpapers" aria-label="Digital wallpaper gallery">
    <aside class="wallpaper-banner">
      <div class="wallpaper-banner-copy">
        <h3>The 4K Beyond Wallpaper Collection</h3>
        <p>Our original artworks remastered in crisp 3840×2160 ultra-HD for your desktop and mobile displays. Complimentary with every hoodie or unlocked below.</p>
      </div>
      <span class="wallpaper-badge">Included Free with Garment</span>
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
  // --- Price & State Variables ---
  const BASE_PRICE_CASH = <?=json_encode($cashPrice)?>;
  const BASE_PRICE_BITS = <?=json_encode($bitsPrice)?>;
  const LISTING_ID = <?=json_encode($listingId)?>;
  
  let currentQty = 1;
  let currentSize = 'M';
  let currentColor = 'obsidian';

  // --- Elements ---
  const visualizerStage = document.getElementById('visualizerStage');
  const hoodieWrap = document.getElementById('hoodieWrap');
  const visualizerGlow = document.getElementById('visualizerGlow');
  const colorwayLabel = document.getElementById('colorwayLabel');
  const displayCashPrice = document.getElementById('displayCashPrice');
  const displayBitsPrice = document.getElementById('displayBitsPrice');
  const btnStripeCheckout = document.getElementById('btnStripeCheckout');
  const btnBitsCheckout = document.getElementById('btnBitsCheckout');
  const btnStripeLabel = document.getElementById('btnStripeLabel');
  const qtyDisplay = document.getElementById('qtyDisplay');
  const viewFront = document.getElementById('viewFront');
  const viewBack = document.getElementById('viewBack');
  const viewMacro = document.getElementById('viewMacro');
  const hotspots = document.getElementById('hotspots');

  // --- View Switcher ---
  document.querySelectorAll('.view-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.view-btn').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      const view = btn.dataset.view;
      visualizerStage.dataset.view = view;

      viewFront.style.display = view === 'front' ? 'block' : 'none';
      viewBack.style.display = view === 'back' ? 'block' : 'none';
      viewMacro.style.display = view === 'macro' ? 'block' : 'none';
      hotspots.style.display = view === 'front' ? 'block' : 'none';
    });
  });

  // --- Colorway Switcher ---
  const colorMap = {
    obsidian: {
      bodyGrad: 'url(#gradObsidian)',
      rib: '#0c1018',
      pocket: '#0b0f19',
      glow: 'rgba(98, 165, 255, 0.3)'
    },
    violet: {
      bodyGrad: 'url(#gradViolet)',
      rib: '#150c26',
      pocket: '#130a21',
      glow: 'rgba(154, 109, 255, 0.4)'
    },
    bone: {
      bodyGrad: 'url(#gradBone)',
      rib: '#d3ccc0',
      pocket: '#ded8cc',
      glow: 'rgba(240, 90, 184, 0.3)'
    }
  };

  document.querySelectorAll('.colorway-swatch').forEach(swatch => {
    swatch.addEventListener('click', () => {
      document.querySelectorAll('.colorway-swatch').forEach(s => s.classList.remove('active'));
      swatch.classList.add('active');
      currentColor = swatch.dataset.color;
      colorwayLabel.textContent = swatch.dataset.name;
      visualizerStage.dataset.colorway = currentColor;

      const conf = colorMap[currentColor];
      if (conf) {
        document.querySelectorAll('.hoodie-body-fill').forEach(el => el.setAttribute('fill', conf.bodyGrad));
        document.querySelectorAll('.hoodie-rib-fill').forEach(el => el.setAttribute('fill', conf.rib));
        document.querySelectorAll('.hoodie-pocket-fill').forEach(el => el.setAttribute('fill', conf.pocket));
        visualizerGlow.style.background = `radial-gradient(circle, ${conf.glow}, transparent 70%)`;
      }
      updateCheckoutUrls();
    });
  });

  // --- Size Selector ---
  document.querySelectorAll('.size-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.size-btn').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      currentSize = btn.dataset.size;
      updateCheckoutUrls();
    });
  });

  // --- Quantity Stepper ---
  document.getElementById('qtyMinus').addEventListener('click', () => {
    if (currentQty > 1) {
      currentQty--;
      updateQtyDisplay();
    }
  });

  document.getElementById('qtyPlus').addEventListener('click', () => {
    if (currentQty < 10) {
      currentQty++;
      updateQtyDisplay();
    }
  });

  function updateQtyDisplay() {
    qtyDisplay.textContent = currentQty;
    const totalCash = (BASE_PRICE_CASH * currentQty).toFixed(0);
    const totalBits = (BASE_PRICE_BITS * currentQty).toLocaleString();

    displayCashPrice.textContent = `$${totalCash}`;
    displayBitsPrice.textContent = `or ${totalBits} bit$`;
    btnStripeLabel.textContent = `Order Now · $${totalCash} USD`;

    updateCheckoutUrls();
  }

  function updateCheckoutUrls() {
    const params = new URLSearchParams({
      id: LISTING_ID,
      method: 'stripe',
      size: currentSize,
      color: currentColor,
      qty: currentQty
    });
    btnStripeCheckout.href = `<?=beyond_url('beyond-sell/checkout.php')?>?${params.toString()}`;

    params.set('method', 'bits');
    btnBitsCheckout.href = `<?=beyond_url('beyond-sell/checkout.php')?>?${params.toString()}`;
  }
  updateCheckoutUrls();

  // --- Interactive 3D Perspective Tilt ---
  visualizerStage.addEventListener('mousemove', (e) => {
    const rect = visualizerStage.getBoundingClientRect();
    const x = e.clientX - rect.left - rect.width / 2;
    const y = e.clientY - rect.top - rect.height / 2;
    const tiltX = (y / rect.height) * -14;
    const tiltY = (x / rect.width) * 14;

    hoodieWrap.style.transform = `rotateX(${tiltX}deg) rotateY(${tiltY}deg) scale(1.02)`;
  });

  visualizerStage.addEventListener('mouseleave', () => {
    hoodieWrap.style.transform = 'rotateX(0deg) rotateY(0deg) scale(1)';
  });

  // --- Size Chart Modal ---
  const sizeModal = document.getElementById('sizeModal');
  document.getElementById('sizeChartBtn').addEventListener('click', () => sizeModal.showModal());
  document.getElementById('closeSizeModal').addEventListener('click', () => sizeModal.close());
  sizeModal.addEventListener('click', (e) => { if (e.target === sizeModal) sizeModal.close(); });

  const unitInches = document.getElementById('unitInches');
  const unitCm = document.getElementById('unitCm');
  unitInches.addEventListener('click', () => {
    unitInches.classList.add('active');
    unitCm.classList.remove('active');
    document.querySelectorAll('.size-table td[data-in]').forEach(td => td.textContent = `${td.dataset.in} in`);
  });
  unitCm.addEventListener('click', () => {
    unitCm.classList.add('active');
    unitInches.classList.remove('active');
    document.querySelectorAll('.size-table td[data-cm]').forEach(td => td.textContent = `${td.dataset.cm} cm`);
  });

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
