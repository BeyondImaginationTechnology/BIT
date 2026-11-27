<?php
declare(strict_types=1);

$layoutFile = dirname(__DIR__, 3) . '/lib/core/includes/app-layout.php';
if (!is_file($layoutFile)) $layoutFile = dirname(__DIR__, 2) . '/includes/app-layout.php';
if (is_file($layoutFile)) require_once $layoutFile;

require_once dirname(__DIR__) . '/data/phones-catalog.php';
require_once dirname(__DIR__) . '/includes/market-nav.php';

$wallet = bos_page_start(
    'Beyond Market',
    'Certified Pre-Owned Phones — iPhone & Android',
    'Certified pre-owned iPhones and Androids inspected with our rigorous 30-point check. Dropshipped via Amazon Prime with 90-day warranty and bundled Beyond Phone line.'
);

$catalog = get_beyond_phones_catalog();
$selectedBrand = strtolower(trim((string)($_GET['brand'] ?? 'all')));
$selectedCondition = strtolower(trim((string)($_GET['condition'] ?? 'all')));
?>
<link rel="stylesheet" href="<?=e(beyond_url('assets/css/bit-3d-glass.css?v=20261022-1'))?>">
<link rel="stylesheet" href="<?=e(beyond_url('beyond-market/assets/css/market-premium.css?v=20261016-1'))?>">

<div class="beyond-mobile-container">
  <?php render_beyond_market_nav('phones'); ?>

  <!-- Hero Banner -->
  <header class="bm-hero-banner">
    <div class="bm-hero-content">
      <div class="bm-hero-kicker">
        <span class="bm-pulse"></span>
        <span>The Orchard Model + Beyond Telecom · Dropshipped via Amazon</span>
      </div>
      <h1 class="bm-hero-title">Certified Pre-Owned Smartphones</h1>
      <p class="bm-hero-subtitle">
        Carefully tested with our comprehensive <strong>30-point hardware inspection</strong>, dropshipped straight to your door via <strong>Amazon Prime / Renewed fulfillment</strong>, and bundled with a free <strong>Vancouver or Canadian phone line</strong> and <strong>MegaeSIM roaming data</strong>.
      </p>

      <div class="bm-trust-pills">
        <div class="bm-trust-pill">
          <span class="icon">💎</span>
          <div>
            <strong>30-Point Inspection</strong>
            <small>0 cracks, tested screen &amp; battery</small>
          </div>
        </div>
        <div class="bm-trust-pill">
          <span class="icon">📦</span>
          <div>
            <strong>Amazon Prime Dropship</strong>
            <small>Fast 2-day tracked delivery</small>
          </div>
        </div>
        <div class="bm-trust-pill">
          <span class="icon">🛡️</span>
          <div>
            <strong>90-Day Warranty</strong>
            <small>Hassle-free replacement guarantee</small>
          </div>
        </div>
        <div class="bm-trust-pill">
          <span class="icon">🔓</span>
          <div>
            <strong>100% Carrier Unlocked</strong>
            <small>Rogers, Bell, Telus, Freedom, US</small>
          </div>
        </div>
      </div>
    </div>
  </header>

  <!-- Filter & Controls Toolbar -->
  <section class="bm-toolbar-wrap" aria-label="Filters">
    <div class="bm-toolbar">
      <div class="bm-filter-group">
        <span class="bm-filter-label">Brand:</span>
        <button class="bm-filter-btn active" data-filter="brand" data-val="all">All Brands</button>
        <button class="bm-filter-btn" data-filter="brand" data-val="Apple">Apple iPhone</button>
        <button class="bm-filter-btn" data-filter="brand" data-val="Samsung">Samsung Galaxy</button>
        <button class="bm-filter-btn" data-filter="brand" data-val="Google">Google Pixel</button>
      </div>

      <div class="bm-filter-group">
        <span class="bm-filter-label">Grade:</span>
        <button class="bm-filter-btn active" data-filter="condition" data-val="all">All Grades</button>
        <button class="bm-filter-btn" data-filter="condition" data-val="pristine">💎 Mint (95%+ batt)</button>
        <button class="bm-filter-btn" data-filter="condition" data-val="good">⭐ Great (85%+ batt)</button>
        <button class="bm-filter-btn" data-filter="condition" data-val="value">🏷️ Value Deal</button>
      </div>

      <div class="bm-action-sell-cta">
        <span>Upgrading?</span>
        <a href="<?=e(beyond_url('beyond-market/sell/'))?>" class="bm-sell-link">Get Instant Cash Offer →</a>
      </div>
    </div>
  </section>

  <!-- Devices Grid -->
  <main class="bm-devices-section">
    <div class="bm-devices-grid" id="devicesGrid">
      <?php foreach ($catalog as $id => $phone): 
          $baseStorage = $phone['default_storage'];
          $baseCash = $phone['storage_options'][$baseStorage]['cash'];
          $baseBits = $phone['storage_options'][$baseStorage]['bits'];
          $defaultCond = $phone['default_condition'];
          $condMult = $phone['condition_discounts'][$defaultCond]['multiplier'] ?? 1.0;
          $dispCash = round($baseCash * $condMult, 2);
          $dispBits = (int)round($baseBits * $condMult);
      ?>
        <article class="bm-card" data-brand="<?=e($phone['brand'])?>" data-id="<?=e($id)?>" data-base-cash="<?=$baseCash?>" data-base-bits="<?=$baseBits?>">
          <div class="bm-card-header">
            <span class="bm-brand-tag"><?=e($phone['brand'])?></span>
            <?php if (!empty($phone['badge'])): ?>
              <span class="bm-badge-flag"><?=e($phone['badge'])?></span>
            <?php endif; ?>
          </div>

          <!-- Phone Mockup Visual -->
          <div class="bm-card-visual">
            <div class="bm-device-mockup">
              <div class="bm-screen-inner">
                <div class="bm-dynamic-island"></div>
                <div class="bm-mockup-specs">
                  <span class="bm-spec-screen"><?=e($phone['screen'])?></span>
                  <span class="bm-spec-chip"><?=e($phone['chip'])?></span>
                  <span class="bm-spec-cam"><?=e($phone['camera'])?></span>
                </div>
              </div>
            </div>
            <div class="bm-battery-badge">
              <span class="bm-batt-icon">🔋</span>
              <span><?=e($phone['battery_grade'])?></span>
            </div>
          </div>

          <!-- Details & Title -->
          <div class="bm-card-body">
            <h3 class="bm-device-name"><?=e($phone['name'])?></h3>
            <p class="bm-device-tagline"><?=e($phone['tagline'])?></p>

            <!-- Condition Selection -->
            <div class="bm-selector-block">
              <label class="bm-selector-label">Certified Grade:</label>
              <div class="bm-pills-row" role="radiogroup">
                <?php foreach ($phone['condition_discounts'] as $cKey => $cData): ?>
                  <button type="button" 
                          class="bm-pill-btn <?= $cKey === $defaultCond ? 'active' : '' ?>" 
                          data-type="condition" 
                          data-cond="<?=e($cKey)?>" 
                          data-mult="<?=$cData['multiplier']?>"
                          title="<?=e($cData['label'])?>">
                    <?= ucfirst($cKey) ?>
                  </button>
                <?php endforeach; ?>
              </div>
            </div>

            <!-- Storage Selection -->
            <div class="bm-selector-block">
              <label class="bm-selector-label">Internal Storage:</label>
              <div class="bm-pills-row" role="radiogroup">
                <?php foreach ($phone['storage_options'] as $sKey => $sData): ?>
                  <button type="button" 
                          class="bm-pill-btn <?= $sKey === $baseStorage ? 'active' : '' ?>" 
                          data-type="storage" 
                          data-storage="<?=e($sKey)?>" 
                          data-cash="<?=$sData['cash']?>" 
                          data-bits="<?=$sData['bits']?>">
                    <?= $sKey ?>
                  </button>
                <?php endforeach; ?>
              </div>
            </div>

            <!-- Fulfillment Source Note -->
            <div class="bm-fulfillment-note">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="2.5"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
              <span>Amazon Renewed Dropship · <strong>FREE 2-Day Air</strong></span>
            </div>

            <!-- Included Perks Bundle -->
            <div class="bm-perks-box">
              <span class="bm-perk-item">📞 +1 (604) or local DID line included</span>
              <span class="bm-perk-item">🌐 MegaeSIM 5G ready</span>
              <span class="bm-perk-item">🛡️ 90-day warranty</span>
            </div>

            <!-- Price & Purchase Controls -->
            <div class="bm-card-footer">
              <div class="bm-price-box">
                <span class="bm-price-label">Starting at</span>
                <div class="bm-price-cash">
                  $<span class="val-cash"><?=number_format($dispCash, 0)?></span> <small>CAD</small>
                </div>
                <div class="bm-price-bits">
                  or <span class="val-bits"><?=number_format($dispBits)?></span> bit$
                </div>
              </div>

              <div class="bm-card-actions">
                <a href="<?=e(beyond_url('beyond-market/phones/product.php?id=' . $id))?>" class="bm-btn-view">
                  View &amp; Bundle
                </a>
                <a href="<?=e(beyond_url('beyond-sell/checkout.php?id=1&qty=1&device=' . urlencode($phone['name']) . '&price=' . $dispCash))?>" class="bm-btn-buy">
                  Buy Now
                </a>
              </div>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </main>

  <!-- How It Works Section (The Orchard + Beyond Hybrid Model) -->
  <section class="bm-how-section">
    <div class="bm-how-inner">
      <div class="bm-how-header">
        <span class="bm-section-kicker">Transparent Architecture</span>
        <h2 class="bm-section-title">How Beyond Mobile Works</h2>
        <p class="bm-section-desc">We combine Amazon’s multi-billion dollar Prime logistics with Orchard-quality certified device grading and our native telecom platform.</p>
      </div>

      <div class="bm-steps-grid">
        <div class="bm-step-card">
          <span class="bm-step-num">01</span>
          <h3>Certified Amazon Dropship</h3>
          <p>Orders are routed instantly to Amazon Renewed Tier-1 certified suppliers. Enjoy ultra-fast 2-day delivery across Canada and the US with authentic tracking numbers.</p>
        </div>

        <div class="bm-step-card">
          <span class="bm-step-num">02</span>
          <h3>Pre-Configured Beyond Line</h3>
          <p>Your new smartphone comes with your custom Vancouver (604), Ottawa (613), or Canadian carrier number configured inside the Beyond Phone iOS &amp; web app.</p>
        </div>

        <div class="bm-step-card">
          <span class="bm-step-num">03</span>
          <h3>Global MegaeSIM Travel Pass</h3>
          <p>Heading abroad? Scan the included MegaeSIM QR code to instantly enjoy 5G roaming data in over 140 countries with no exorbitant roaming fees.</p>
        </div>

        <div class="bm-step-card">
          <span class="bm-step-num">04</span>
          <h3>Orchard-Style 1.2x Trade-Ins</h3>
          <p>When you're ready for your next phone, get instant cash payout via Interac e-Transfer or Stripe, or receive <strong>120% valuation in BITS store credit</strong>.</p>
        </div>
      </div>
    </div>
  </section>
</div>

<style>
.beyond-mobile-container {
  max-width: 1320px;
  margin: 0 auto;
  padding: 0 16px 60px;
  color: #f1f5f9;
  font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
}
.bm-hero-banner {
  background: radial-gradient(circle at 80% 20%, rgba(56, 189, 248, 0.15), transparent 45%),
              radial-gradient(circle at 15% 85%, rgba(139, 92, 246, 0.12), transparent 45%),
              linear-gradient(135deg, #0b1118, #131d2a 60%, #1a172c);
  border: 1px solid rgba(255, 255, 255, 0.12);
  border-radius: 24px;
  padding: 44px 36px;
  margin-bottom: 28px;
  box-shadow: 0 20px 50px rgba(0, 0, 0, 0.4);
}
.bm-hero-kicker {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: rgba(56, 189, 248, 0.12);
  border: 1px solid rgba(56, 189, 248, 0.3);
  padding: 6px 14px;
  border-radius: 30px;
  font-size: 0.84rem;
  color: #38bdf8;
  font-weight: 600;
  margin-bottom: 16px;
}
.bm-pulse {
  width: 8px;
  height: 8px;
  background: #38bdf8;
  border-radius: 50%;
  box-shadow: 0 0 10px #38bdf8;
  animation: pulseGlow 1.8s infinite;
}
.bm-hero-title {
  font-size: clamp(2rem, 3.8vw, 3.2rem);
  font-weight: 900;
  line-height: 1.15;
  margin: 0 0 14px;
  background: linear-gradient(135deg, #ffffff 40%, #93c5fd 85%, #c084fc);
  -webkit-background-clip: text;
  background-clip: text;
  color: transparent;
}
.bm-hero-subtitle {
  font-size: 1.08rem;
  line-height: 1.6;
  color: rgba(240, 245, 255, 0.8);
  max-width: 850px;
  margin: 0 0 28px;
}
.bm-trust-pills {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
  gap: 14px;
}
.bm-trust-pill {
  display: flex;
  align-items: center;
  gap: 12px;
  background: rgba(255, 255, 255, 0.04);
  border: 1px solid rgba(255, 255, 255, 0.08);
  border-radius: 14px;
  padding: 12px 16px;
}
.bm-trust-pill .icon { font-size: 1.6rem; }
.bm-trust-pill strong { display: block; font-size: 0.88rem; color: #fff; }
.bm-trust-pill small { display: block; font-size: 0.74rem; color: rgba(255, 255, 255, 0.55); }

/* Toolbar */
.bm-toolbar-wrap {
  position: sticky;
  top: 56px;
  z-index: 85;
  background: rgba(8, 12, 17, 0.94);
  backdrop-filter: blur(14px);
  -webkit-backdrop-filter: blur(14px);
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 16px;
  padding: 12px 18px;
  margin-bottom: 28px;
}
.bm-toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 16px;
}
.bm-filter-group {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}
.bm-filter-label {
  font-size: 0.82rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  color: rgba(255, 255, 255, 0.5);
  margin-right: 4px;
}
.bm-filter-btn {
  background: rgba(255, 255, 255, 0.05);
  border: 1px solid rgba(255, 255, 255, 0.1);
  color: rgba(240, 245, 255, 0.8);
  padding: 6px 12px;
  border-radius: 8px;
  font-size: 0.82rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s;
}
.bm-filter-btn:hover {
  background: rgba(255, 255, 255, 0.12);
  color: #fff;
}
.bm-filter-btn.active {
  background: #38bdf8;
  border-color: #38bdf8;
  color: #0b1118;
  box-shadow: 0 2px 10px rgba(56, 189, 248, 0.4);
}
.bm-action-sell-cta {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 0.85rem;
  color: rgba(255, 255, 255, 0.7);
}
.bm-sell-link {
  color: #34d399;
  font-weight: 700;
  text-decoration: none;
  border-bottom: 1px dashed #34d399;
  transition: all 0.2s;
}
.bm-sell-link:hover {
  color: #6ee7b7;
  border-bottom-style: solid;
}

/* Devices Grid */
.bm-devices-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(360px, 1fr));
  gap: 24px;
  margin-bottom: 50px;
}
.bm-card {
  background: #101622;
  border: 1px solid rgba(255, 255, 255, 0.08);
  border-radius: 20px;
  padding: 22px;
  display: flex;
  flex-direction: column;
  transition: transform 0.25s, border-color 0.25s, box-shadow 0.25s;
  box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
}
.bm-card:hover {
  transform: translateY(-4px);
  border-color: rgba(56, 189, 248, 0.4);
  box-shadow: 0 16px 40px rgba(0, 0, 0, 0.5), 0 0 20px rgba(56, 189, 248, 0.15);
}
.bm-card-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 14px;
}
.bm-brand-tag {
  font-size: 0.78rem;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 1px;
  color: #38bdf8;
}
.bm-badge-flag {
  font-size: 0.72rem;
  font-weight: 700;
  padding: 3px 9px;
  border-radius: 20px;
  background: rgba(168, 85, 247, 0.18);
  border: 1px solid rgba(168, 85, 247, 0.35);
  color: #c084fc;
}

/* Device Mockup Graphic */
.bm-card-visual {
  background: radial-gradient(circle at 50% 50%, rgba(255, 255, 255, 0.05), transparent 70%), #0a0e14;
  border: 1px solid rgba(255, 255, 255, 0.06);
  border-radius: 16px;
  padding: 24px 16px 16px;
  display: flex;
  flex-direction: column;
  align-items: center;
  position: relative;
  margin-bottom: 18px;
}
.bm-device-mockup {
  width: 170px;
  height: 230px;
  background: #182230;
  border: 4px solid #334155;
  border-radius: 32px;
  box-shadow: 0 15px 35px rgba(0, 0, 0, 0.6), inset 0 0 10px rgba(0,0,0,0.8);
  position: relative;
  overflow: hidden;
  display: flex;
  align-items: center;
  justify-content: center;
}
.bm-dynamic-island {
  position: absolute;
  top: 10px;
  width: 48px;
  height: 12px;
  background: #000;
  border-radius: 20px;
  box-shadow: 0 0 4px rgba(0,0,0,0.9);
}
.bm-screen-inner {
  width: 100%;
  height: 100%;
  padding: 32px 10px 10px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  text-align: center;
  background: linear-gradient(180deg, #0e1724 0%, #060a10 100%);
}
.bm-mockup-specs {
  display: flex;
  flex-direction: column;
  gap: 6px;
}
.bm-spec-screen { font-size: 0.72rem; font-weight: 700; color: #94a3b8; }
.bm-spec-chip { font-size: 0.68rem; color: #38bdf8; font-weight: 600; background: rgba(56, 189, 248, 0.12); padding: 2px 6px; border-radius: 4px; }
.bm-spec-cam { font-size: 0.65rem; color: #a855f7; }

.bm-battery-badge {
  margin-top: 10px;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  background: rgba(16, 185, 129, 0.12);
  border: 1px solid rgba(16, 185, 129, 0.3);
  padding: 4px 10px;
  border-radius: 20px;
  font-size: 0.76rem;
  color: #34d399;
  font-weight: 600;
}

/* Card Body */
.bm-device-name {
  font-size: 1.3rem;
  font-weight: 800;
  margin: 0 0 4px;
  color: #fff;
}
.bm-device-tagline {
  font-size: 0.86rem;
  color: rgba(255, 255, 255, 0.65);
  margin: 0 0 16px;
  min-height: 38px;
}
.bm-selector-block {
  margin-bottom: 12px;
}
.bm-selector-label {
  display: block;
  font-size: 0.76rem;
  font-weight: 700;
  text-transform: uppercase;
  color: rgba(255, 255, 255, 0.5);
  margin-bottom: 6px;
}
.bm-pills-row {
  display: flex;
  gap: 6px;
  flex-wrap: wrap;
}
.bm-pill-btn {
  background: rgba(255, 255, 255, 0.05);
  border: 1px solid rgba(255, 255, 255, 0.1);
  color: rgba(255, 255, 255, 0.8);
  padding: 5px 10px;
  border-radius: 8px;
  font-size: 0.78rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.15s;
}
.bm-pill-btn:hover {
  background: rgba(255, 255, 255, 0.12);
  color: #fff;
}
.bm-pill-btn.active {
  background: rgba(56, 189, 248, 0.2);
  border-color: #38bdf8;
  color: #38bdf8;
  box-shadow: 0 0 10px rgba(56, 189, 248, 0.25);
}

.bm-fulfillment-note {
  display: flex;
  align-items: center;
  gap: 7px;
  background: rgba(245, 158, 11, 0.08);
  border: 1px solid rgba(245, 158, 11, 0.2);
  padding: 6px 10px;
  border-radius: 8px;
  font-size: 0.76rem;
  color: #fbbf24;
  margin: 14px 0 10px;
}
.bm-perks-box {
  background: rgba(255, 255, 255, 0.02);
  border: 1px solid rgba(255, 255, 255, 0.06);
  border-radius: 8px;
  padding: 8px 12px;
  display: flex;
  flex-direction: column;
  gap: 4px;
  margin-bottom: 18px;
}
.bm-perk-item {
  font-size: 0.76rem;
  color: rgba(255, 255, 255, 0.75);
}

/* Card Footer */
.bm-card-footer {
  margin-top: auto;
  border-top: 1px solid rgba(255, 255, 255, 0.08);
  padding-top: 16px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
}
.bm-price-box {
  display: flex;
  flex-direction: column;
}
.bm-price-label { font-size: 0.7rem; color: rgba(255, 255, 255, 0.45); text-transform: uppercase; }
.bm-price-cash {
  font-size: 1.35rem;
  font-weight: 900;
  color: #fff;
  line-height: 1.1;
}
.bm-price-cash small { font-size: 0.75rem; color: #94a3b8; font-weight: 500; }
.bm-price-bits {
  font-size: 0.76rem;
  color: #38bdf8;
  font-weight: 600;
}
.bm-card-actions {
  display: flex;
  gap: 8px;
}
.bm-btn-view, .bm-btn-buy {
  padding: 9px 14px;
  border-radius: 10px;
  font-size: 0.84rem;
  font-weight: 700;
  text-decoration: none;
  transition: all 0.2s;
  white-space: nowrap;
}
.bm-btn-view {
  background: rgba(255, 255, 255, 0.08);
  border: 1px solid rgba(255, 255, 255, 0.15);
  color: #fff;
}
.bm-btn-view:hover {
  background: rgba(255, 255, 255, 0.16);
}
.bm-btn-buy {
  background: linear-gradient(135deg, #10b981, #059669);
  color: #fff;
  border: 1px solid #10b981;
  box-shadow: 0 4px 14px rgba(16, 185, 129, 0.35);
}
.bm-btn-buy:hover {
  transform: translateY(-1px);
  box-shadow: 0 6px 18px rgba(16, 185, 129, 0.45);
}

/* How It Works */
.bm-how-section {
  border-top: 1px solid rgba(255, 255, 255, 0.1);
  padding-top: 50px;
}
.bm-how-header {
  text-align: center;
  max-width: 700px;
  margin: 0 auto 36px;
}
.bm-section-kicker {
  color: #38bdf8;
  font-size: 0.82rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 1px;
}
.bm-section-title {
  font-size: 2rem;
  font-weight: 900;
  margin: 6px 0 12px;
  color: #fff;
}
.bm-section-desc {
  font-size: 0.98rem;
  color: rgba(255, 255, 255, 0.7);
  line-height: 1.5;
}
.bm-steps-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
  gap: 20px;
}
.bm-step-card {
  background: rgba(255, 255, 255, 0.03);
  border: 1px solid rgba(255, 255, 255, 0.08);
  border-radius: 18px;
  padding: 24px;
}
.bm-step-num {
  display: inline-block;
  font-size: 1.4rem;
  font-weight: 900;
  color: #38bdf8;
  margin-bottom: 12px;
}
.bm-step-card h3 {
  font-size: 1.1rem;
  font-weight: 700;
  margin: 0 0 8px;
  color: #fff;
}
.bm-step-card p {
  font-size: 0.88rem;
  color: rgba(255, 255, 255, 0.65);
  line-height: 1.5;
  margin: 0;
}
</style>

<script>
(function() {
  // Dynamic Card Pricing Engine
  document.querySelectorAll('.bm-card').forEach(card => {
    let currentStorageCash = parseFloat(card.dataset.baseCash);
    let currentStorageBits = parseInt(card.dataset.baseBits, 10);
    let currentMult = 1.0;

    const valCash = card.querySelector('.val-cash');
    const valBits = card.querySelector('.val-bits');
    const btnBuy = card.querySelector('.bm-btn-buy');

    function updatePrice() {
      const finalCash = Math.round(currentStorageCash * currentMult);
      const finalBits = Math.round(currentStorageBits * currentMult);
      if (valCash) valCash.textContent = finalCash.toLocaleString();
      if (valBits) valBits.textContent = finalBits.toLocaleString();
      if (btnBuy) {
        const url = new URL(btnBuy.href, window.location.origin);
        url.searchParams.set('price', finalCash);
        btnBuy.href = url.pathname + url.search;
      }
    }

    // Condition button click
    card.querySelectorAll('[data-type="condition"]').forEach(btn => {
      btn.addEventListener('click', () => {
        card.querySelectorAll('[data-type="condition"]').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        currentMult = parseFloat(btn.dataset.mult) || 1.0;
        updatePrice();
      });
    });

    // Storage button click
    card.querySelectorAll('[data-type="storage"]').forEach(btn => {
      btn.addEventListener('click', () => {
        card.querySelectorAll('[data-type="storage"]').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        currentStorageCash = parseFloat(btn.dataset.cash);
        currentStorageBits = parseInt(btn.dataset.bits, 10);
        updatePrice();
      });
    });
  });

  // Filter Toolbar Engine
  const filterBrandBtns = document.querySelectorAll('[data-filter="brand"]');
  const filterCondBtns = document.querySelectorAll('[data-filter="condition"]');
  const cards = document.querySelectorAll('.bm-card');

  let activeBrand = 'all';
  let activeCond = 'all';

  function applyFilters() {
    cards.forEach(card => {
      const brand = card.dataset.brand;
      const matchBrand = (activeBrand === 'all' || brand.toLowerCase() === activeBrand.toLowerCase());
      
      let matchCond = true;
      if (activeCond !== 'all') {
        const activeCondPill = card.querySelector(`[data-cond="${activeCond}"]`);
        matchCond = !!activeCondPill;
      }

      card.style.display = (matchBrand && matchCond) ? 'flex' : 'none';
    });
  }

  filterBrandBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      filterBrandBtns.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      activeBrand = btn.dataset.val;
      applyFilters();
    });
  });

  filterCondBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      filterCondBtns.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      activeCond = btn.dataset.val;
      applyFilters();
    });
  });
})();
</script>

<?php bos_page_end(); ?>
