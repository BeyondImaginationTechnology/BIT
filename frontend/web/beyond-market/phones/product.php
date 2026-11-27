<?php
declare(strict_types=1);

$layoutFile = dirname(__DIR__, 3) . '/lib/core/includes/app-layout.php';
if (!is_file($layoutFile)) $layoutFile = dirname(__DIR__, 2) . '/includes/app-layout.php';
if (is_file($layoutFile)) require_once $layoutFile;

require_once dirname(__DIR__) . '/data/phones-catalog.php';
require_once dirname(__DIR__) . '/includes/market-nav.php';

$catalog = get_beyond_phones_catalog();
$checklist = get_beyond_inspection_checklist();
$bundles = get_beyond_mobile_bundles();

$id = trim((string)($_GET['id'] ?? 'iphone-16-pro'));
if (!isset($catalog[$id])) {
    $id = 'iphone-16-pro';
}
$phone = $catalog[$id];

$defaultStorage = $phone['default_storage'];
$defaultCond = $phone['default_condition'];
$storageData = $phone['storage_options'][$defaultStorage];
$basePrice = $storageData['cash'];
$baseBits = $storageData['bits'];
$condMult = $phone['condition_discounts'][$defaultCond]['multiplier'] ?? 1.0;

$dispPrice = round($basePrice * $condMult, 2);
$dispBits = (int)round($baseBits * $condMult);

$wallet = bos_page_start(
    'Beyond Market',
    $phone['name'] . ' — Certified Pre-Owned',
    $phone['name'] . ' certified with 30-point inspection, dropshipped via Amazon Prime, bundled with Beyond Phone line and MegaeSIM.'
);
?>
<link rel="stylesheet" href="<?=e(beyond_url('assets/css/bit-3d-glass.css?v=20261022-1'))?>">
<link rel="stylesheet" href="<?=e(beyond_url('beyond-market/assets/css/market-premium.css?v=20261016-1'))?>">

<div class="beyond-mobile-container">
  <?php render_beyond_market_nav('phones'); ?>

  <div class="bm-breadcrumbs">
    <a href="<?=e(beyond_url('beyond-market/phones/'))?>">← Back to All Certified Phones</a>
    <span>/</span>
    <strong><?=e($phone['name'])?></strong>
  </div>

  <div class="bm-product-layout">
    <!-- Left Column: Visual Showcase -->
    <div class="bm-product-media">
      <div class="bm-media-stage">
        <div class="bm-media-glow"></div>
        <div class="bm-phone-3d-wrap">
          <div class="bm-large-mockup">
            <div class="bm-mockup-inner">
              <div class="bm-mockup-speaker"></div>
              <div class="bm-mockup-island"></div>
              <div class="bm-mockup-content">
                <span class="bm-mockup-badge"><?=e($phone['brand'])?></span>
                <h2><?=e($phone['name'])?></h2>
                <div class="bm-mockup-screen-specs">
                  <span><?=e($phone['screen'])?></span>
                  <span><?=e($phone['chip'])?></span>
                  <span><?=e($phone['camera'])?></span>
                </div>
                <div class="bm-mockup-batt-pill">
                  <span>🔋 <?=e($phone['battery_grade'])?></span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Trust Badges Under Device -->
      <div class="bm-media-trust-strip">
        <div class="bm-trust-item">
          <span class="bm-trust-ico">📦</span>
          <div>
            <strong>Amazon Prime Dropship</strong>
            <small>Direct from Amazon fulfillment center</small>
          </div>
        </div>
        <div class="bm-trust-item">
          <span class="bm-trust-ico">🛡️</span>
          <div>
            <strong>90-Day Beyond Warranty</strong>
            <small>Covers hardware, battery &amp; glass</small>
          </div>
        </div>
        <div class="bm-trust-item">
          <span class="bm-trust-ico">🔓</span>
          <div>
            <strong>100% Carrier Unlocked</strong>
            <small>Rogers, Bell, Telus, Freedom, US carriers</small>
          </div>
        </div>
      </div>
    </div>

    <!-- Right Column: Interactive Configurator & Upsell -->
    <div class="bm-product-config">
      <div class="bm-kicker-row">
        <span class="bm-brand-label"><?=e($phone['brand'])?></span>
        <?php if (!empty($phone['badge'])): ?>
          <span class="bm-badge-pill"><?=e($phone['badge'])?></span>
        <?php endif; ?>
      </div>

      <h1 class="bm-prod-title"><?=e($phone['name'])?></h1>
      <p class="bm-prod-tagline"><?=e($phone['tagline'])?></p>

      <!-- Colorway Selection -->
      <div class="bm-config-section">
        <label class="bm-config-label">Colorway: <strong id="selectedColorLabel"><?=e($phone['colors'][0]['name'])?></strong></label>
        <div class="bm-color-swatches" role="radiogroup">
          <?php foreach ($phone['colors'] as $idx => $color): ?>
            <button type="button" 
                    class="bm-color-swatch <?= $idx === 0 ? 'active' : '' ?>" 
                    data-color="<?=e($color['name'])?>" 
                    style="background: <?=e($color['hex'])?>"
                    title="<?=e($color['name'])?>">
            </button>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Certified Condition Selection -->
      <div class="bm-config-section">
        <div class="bm-config-label-row">
          <label class="bm-config-label">Condition Grade:</label>
          <a href="#inspection" class="bm-link-guide">Inspection Guide ↓</a>
        </div>
        <div class="bm-condition-cards">
          <?php foreach ($phone['condition_discounts'] as $cKey => $cData): 
            $cPrice = round($basePrice * $cData['multiplier']);
          ?>
            <div class="bm-cond-card <?= $cKey === $defaultCond ? 'active' : '' ?>" 
                 data-cond="<?=e($cKey)?>" 
                 data-mult="<?=$cData['multiplier']?>">
              <div class="bm-cond-head">
                <strong><?= ucfirst($cKey) ?></strong>
                <span class="bm-cond-price">$<?=number_format($cPrice, 0)?></span>
              </div>
              <p class="bm-cond-desc"><?=e($cData['label'])?></p>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Storage Capacity Selection -->
      <div class="bm-config-section">
        <label class="bm-config-label">Internal Storage:</label>
        <div class="bm-storage-grid" role="radiogroup">
          <?php foreach ($phone['storage_options'] as $sKey => $sData): ?>
            <button type="button" 
                    class="bm-storage-btn <?= $sKey === $defaultStorage ? 'active' : '' ?>" 
                    data-storage="<?=e($sKey)?>" 
                    data-cash="<?=$sData['cash']?>" 
                    data-bits="<?=$sData['bits']?>">
              <span class="bm-s-cap"><?= $sKey ?></span>
              <span class="bm-s-prc">$<?=number_format($sData['cash'], 0)?></span>
            </button>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- BUNDLE UPSELLS (Beyond Phone & MegaeSIM) -->
      <div class="bm-bundle-section">
        <div class="bm-bundle-head">
          <span class="bm-bundle-kicker">⚡ The Beyond Ecosystem Bundle</span>
          <h3>Add Telecom &amp; Global Data to Your Device</h3>
          <p>Activate seamlessly upon arrival. Zero contracts, cancel anytime.</p>
        </div>

        <div class="bm-upsell-cards">
          <!-- Upsell 1: Beyond Phone Number -->
          <label class="bm-upsell-card active" id="upsellPhoneWrap">
            <input type="checkbox" id="upsellPhone" checked data-price="1.00" data-bits="10">
            <div class="bm-upsell-icon">📞</div>
            <div class="bm-upsell-info">
              <strong>Beyond Phone Canadian Number</strong>
              <p>Vancouver (604), Ottawa (613), or US toll-free line. Connects to iOS &amp; web softphone.</p>
            </div>
            <div class="bm-upsell-price">
              <span class="prc-add">+$1.00/mo</span>
              <small>Free 1st Month</small>
            </div>
          </label>

          <!-- Upsell 2: MegaeSIM Roaming -->
          <label class="bm-upsell-card" id="upsellEsimWrap">
            <input type="checkbox" id="upsellEsim" data-price="15.00" data-bits="150">
            <div class="bm-upsell-icon">🌐</div>
            <div class="bm-upsell-info">
              <strong>5GB High-Speed MegaeSIM Data Pass</strong>
              <p>5G roaming data in Canada, US, and 140+ countries. Instant QR activation code.</p>
            </div>
            <div class="bm-upsell-price">
              <span class="prc-add">+$15.00</span>
              <small>One-time pass</small>
            </div>
          </label>
        </div>
      </div>

      <!-- Total & Action Box -->
      <div class="bm-purchase-box">
        <div class="bm-price-breakdown">
          <div class="bm-total-label">Total Device &amp; Bundle:</div>
          <div class="bm-total-cash">$<span id="displayTotalCash"><?=number_format($dispPrice + 1.00, 2)?></span> <small>CAD</small></div>
          <div class="bm-total-bits">or <span id="displayTotalBits"><?=number_format($dispBits + 10)?></span> bit$ loyalty wallet</div>
        </div>

        <div class="bm-checkout-btns">
          <a id="btnStripeCheckout" href="<?=e(beyond_url('beyond-sell/checkout.php?id=1&method=stripe&device=' . urlencode($phone['name']) . '&price=' . ($dispPrice + 1.00)))?>" class="bm-btn-stripe">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4zM3 6h18M16 10a4 4 0 0 1-8 0"/></svg>
            <span>Buy with Card / Apple Pay</span>
          </a>

          <a id="btnBitsCheckout" href="<?=e(beyond_url('beyond-sell/checkout.php?id=1&method=bits&device=' . urlencode($phone['name']) . '&price=' . ($dispPrice + 1.00)))?>" class="bm-btn-bits">
            <span>⚡ Redeem with bit$ Wallet</span>
          </a>
        </div>

        <div class="bm-dropship-guarantee">
          <span class="bm-check">✓</span>
          <span>Fulfilled &amp; dropshipped via <strong>Amazon Prime MCF</strong> with 2-day delivery and tracking ID.</span>
        </div>
      </div>
    </div>
  </div>

  <!-- Detailed 30-Point Inspection Section -->
  <section class="bm-inspection-section" id="inspection">
    <div class="bm-inspection-header">
      <span class="bm-section-kicker">Orchard-Grade Reliability</span>
      <h2 class="bm-section-title">The 30-Point Beyond Hardware Certification</h2>
      <p class="bm-section-desc">Every single phone is rigorously bench-tested by certified technicians before being sealed for shipment.</p>
    </div>

    <div class="bm-checklist-grid">
      <?php foreach ($checklist as $category => $items): ?>
        <div class="bm-check-card">
          <div class="bm-check-cat-head">
            <span class="bm-cat-bullet"></span>
            <h3><?=e($category)?></h3>
          </div>
          <ul class="bm-check-list">
            <?php foreach ($items as $item): ?>
              <li>
                <span class="bm-check-icon">✓</span>
                <span><?=e($item)?></span>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
</div>

<style>
.bm-breadcrumbs {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 0.88rem;
  margin-bottom: 24px;
  color: rgba(255, 255, 255, 0.6);
}
.bm-breadcrumbs a {
  color: #38bdf8;
  text-decoration: none;
  font-weight: 600;
}
.bm-breadcrumbs a:hover { text-decoration: underline; }
.bm-breadcrumbs strong { color: #fff; }

.bm-product-layout {
  display: grid;
  grid-template-columns: 1fr 1.25fr;
  gap: 36px;
  margin-bottom: 60px;
}
@media (max-width: 960px) {
  .bm-product-layout { grid-template-columns: 1fr; }
}

/* Left Column */
.bm-product-media {
  display: flex;
  flex-direction: column;
  gap: 20px;
}
.bm-media-stage {
  background: radial-gradient(circle at 50% 50%, rgba(56, 189, 248, 0.12), transparent 70%), #0a0e14;
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 24px;
  padding: 40px 20px;
  display: flex;
  align-items: center;
  justify-content: center;
  position: relative;
  box-shadow: 0 20px 50px rgba(0, 0, 0, 0.5);
  min-height: 480px;
}
.bm-phone-3d-wrap {
  perspective: 1000px;
}
.bm-large-mockup {
  width: 250px;
  height: 400px;
  background: #141c27;
  border: 6px solid #334155;
  border-radius: 44px;
  box-shadow: 0 25px 60px rgba(0, 0, 0, 0.8), inset 0 0 15px rgba(0,0,0,0.9);
  position: relative;
  overflow: hidden;
  padding: 12px;
}
.bm-mockup-inner {
  width: 100%;
  height: 100%;
  background: linear-gradient(180deg, #0f172a 0%, #030712 100%);
  border-radius: 34px;
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  text-align: center;
  padding: 24px 14px;
}
.bm-mockup-speaker {
  width: 44px;
  height: 4px;
  background: #475569;
  border-radius: 3px;
  position: absolute;
  top: 10px;
}
.bm-mockup-island {
  width: 60px;
  height: 16px;
  background: #000;
  border-radius: 20px;
  position: absolute;
  top: 20px;
}
.bm-mockup-content {
  margin-top: 30px;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
}
.bm-mockup-badge {
  font-size: 0.75rem;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 1.5px;
  color: #38bdf8;
}
.bm-mockup-content h2 {
  font-size: 1.5rem;
  font-weight: 900;
  color: #fff;
  margin: 0;
}
.bm-mockup-screen-specs {
  display: flex;
  flex-direction: column;
  gap: 6px;
  font-size: 0.74rem;
  color: #94a3b8;
  margin: 10px 0;
}
.bm-mockup-batt-pill {
  background: rgba(16, 185, 129, 0.15);
  border: 1px solid rgba(16, 185, 129, 0.35);
  padding: 5px 12px;
  border-radius: 20px;
  font-size: 0.78rem;
  color: #34d399;
  font-weight: 700;
}

.bm-media-trust-strip {
  display: flex;
  flex-direction: column;
  gap: 10px;
}
.bm-trust-item {
  display: flex;
  align-items: center;
  gap: 12px;
  background: rgba(255, 255, 255, 0.03);
  border: 1px solid rgba(255, 255, 255, 0.07);
  border-radius: 12px;
  padding: 10px 14px;
}
.bm-trust-ico { font-size: 1.3rem; }
.bm-trust-item strong { display: block; font-size: 0.86rem; color: #fff; }
.bm-trust-item small { display: block; font-size: 0.74rem; color: rgba(255, 255, 255, 0.55); }

/* Right Column */
.bm-kicker-row {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 8px;
}
.bm-brand-label {
  font-size: 0.82rem;
  font-weight: 800;
  text-transform: uppercase;
  color: #38bdf8;
  letter-spacing: 1px;
}
.bm-badge-pill {
  font-size: 0.72rem;
  font-weight: 700;
  padding: 3px 8px;
  border-radius: 12px;
  background: rgba(168, 85, 247, 0.2);
  color: #c084fc;
  border: 1px solid rgba(168, 85, 247, 0.35);
}
.bm-prod-title {
  font-size: 2.4rem;
  font-weight: 900;
  margin: 0 0 8px;
  color: #fff;
}
.bm-prod-tagline {
  font-size: 1.05rem;
  color: rgba(255, 255, 255, 0.7);
  margin: 0 0 24px;
  line-height: 1.5;
}

.bm-config-section {
  margin-bottom: 22px;
}
.bm-config-label {
  display: block;
  font-size: 0.82rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  color: rgba(255, 255, 255, 0.6);
  margin-bottom: 8px;
}
.bm-config-label-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
}
.bm-link-guide {
  font-size: 0.78rem;
  color: #38bdf8;
  text-decoration: none;
}
.bm-link-guide:hover { text-decoration: underline; }

.bm-color-swatches {
  display: flex;
  gap: 12px;
}
.bm-color-swatch {
  width: 32px;
  height: 32px;
  border-radius: 50%;
  border: 2px solid transparent;
  cursor: pointer;
  transition: transform 0.15s, border-color 0.15s;
  box-shadow: 0 2px 8px rgba(0,0,0,0.4);
}
.bm-color-swatch:hover { transform: scale(1.15); }
.bm-color-swatch.active {
  border-color: #38bdf8;
  outline: 2px solid #38bdf8;
  outline-offset: 2px;
  transform: scale(1.1);
}

.bm-condition-cards {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
  gap: 10px;
}
.bm-cond-card {
  background: rgba(255, 255, 255, 0.04);
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 12px;
  padding: 12px;
  cursor: pointer;
  transition: all 0.2s;
}
.bm-cond-card:hover { background: rgba(255, 255, 255, 0.08); }
.bm-cond-card.active {
  border-color: #38bdf8;
  background: rgba(56, 189, 248, 0.12);
  box-shadow: 0 0 15px rgba(56, 189, 248, 0.2);
}
.bm-cond-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 6px;
}
.bm-cond-head strong { font-size: 0.88rem; color: #fff; }
.bm-cond-price { font-size: 0.84rem; font-weight: 700; color: #38bdf8; }
.bm-cond-desc { font-size: 0.72rem; color: rgba(255, 255, 255, 0.6); margin: 0; line-height: 1.35; }

.bm-storage-grid {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}
.bm-storage-btn {
  background: rgba(255, 255, 255, 0.04);
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 10px;
  padding: 10px 18px;
  display: flex;
  flex-direction: column;
  align-items: center;
  cursor: pointer;
  transition: all 0.15s;
  min-width: 90px;
}
.bm-storage-btn:hover { background: rgba(255, 255, 255, 0.09); }
.bm-storage-btn.active {
  border-color: #38bdf8;
  background: rgba(56, 189, 248, 0.15);
  box-shadow: 0 0 12px rgba(56, 189, 248, 0.25);
}
.bm-s-cap { font-size: 0.95rem; font-weight: 800; color: #fff; }
.bm-s-prc { font-size: 0.76rem; color: rgba(255, 255, 255, 0.6); }
.bm-storage-btn.active .bm-s-prc { color: #38bdf8; font-weight: 700; }

/* Bundles */
.bm-bundle-section {
  background: rgba(16, 24, 38, 0.6);
  border: 1px solid rgba(56, 189, 248, 0.2);
  border-radius: 18px;
  padding: 20px;
  margin-bottom: 24px;
}
.bm-bundle-head { margin-bottom: 14px; }
.bm-bundle-kicker { font-size: 0.75rem; font-weight: 800; text-transform: uppercase; color: #38bdf8; letter-spacing: 1px; }
.bm-bundle-head h3 { font-size: 1.15rem; font-weight: 800; margin: 4px 0 2px; color: #fff; }
.bm-bundle-head p { font-size: 0.82rem; color: rgba(255, 255, 255, 0.6); margin: 0; }
.bm-upsell-cards { display: flex; flex-direction: column; gap: 10px; }
.bm-upsell-card {
  display: flex;
  align-items: center;
  gap: 12px;
  background: rgba(255, 255, 255, 0.03);
  border: 1px solid rgba(255, 255, 255, 0.08);
  border-radius: 12px;
  padding: 12px 14px;
  cursor: pointer;
  transition: all 0.2s;
}
.bm-upsell-card:hover { background: rgba(255, 255, 255, 0.07); }
.bm-upsell-card.active {
  border-color: #10b981;
  background: rgba(16, 185, 129, 0.08);
}
.bm-upsell-icon { font-size: 1.4rem; }
.bm-upsell-info { flex: 1; }
.bm-upsell-info strong { display: block; font-size: 0.88rem; color: #fff; }
.bm-upsell-info p { margin: 2px 0 0; font-size: 0.74rem; color: rgba(255, 255, 255, 0.6); }
.bm-upsell-price { text-align: right; }
.prc-add { display: block; font-size: 0.9rem; font-weight: 800; color: #10b981; }
.bm-upsell-price small { font-size: 0.68rem; color: #34d399; }

/* Purchase Box */
.bm-purchase-box {
  background: #0f1622;
  border: 1px solid rgba(255, 255, 255, 0.12);
  border-radius: 20px;
  padding: 24px;
  box-shadow: 0 15px 40px rgba(0, 0, 0, 0.4);
}
.bm-price-breakdown {
  margin-bottom: 18px;
}
.bm-total-label { font-size: 0.78rem; text-transform: uppercase; color: rgba(255, 255, 255, 0.5); font-weight: 700; }
.bm-total-cash { font-size: 2.2rem; font-weight: 900; color: #fff; line-height: 1.1; margin: 4px 0 2px; }
.bm-total-cash small { font-size: 1rem; color: #94a3b8; font-weight: 500; }
.bm-total-bits { font-size: 0.86rem; color: #38bdf8; font-weight: 700; }

.bm-checkout-btns {
  display: flex;
  flex-direction: column;
  gap: 10px;
  margin-bottom: 16px;
}
.bm-btn-stripe {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  background: linear-gradient(135deg, #10b981, #059669);
  color: #fff;
  border-radius: 12px;
  padding: 14px;
  font-size: 1rem;
  font-weight: 800;
  text-decoration: none;
  box-shadow: 0 4px 18px rgba(16, 185, 129, 0.4);
  transition: all 0.2s;
}
.bm-btn-stripe:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 22px rgba(16, 185, 129, 0.5);
}
.bm-btn-bits {
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(56, 189, 248, 0.12);
  border: 1px solid rgba(56, 189, 248, 0.3);
  color: #38bdf8;
  border-radius: 12px;
  padding: 12px;
  font-size: 0.92rem;
  font-weight: 700;
  text-decoration: none;
  transition: all 0.2s;
}
.bm-btn-bits:hover {
  background: rgba(56, 189, 248, 0.2);
  border-color: #38bdf8;
}

.bm-dropship-guarantee {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 0.78rem;
  color: rgba(255, 255, 255, 0.7);
  line-height: 1.4;
  border-top: 1px solid rgba(255, 255, 255, 0.08);
  padding-top: 14px;
}
.bm-check { color: #10b981; font-weight: 900; }

/* Inspection Section */
.bm-inspection-section {
  border-top: 1px solid rgba(255, 255, 255, 0.1);
  padding-top: 50px;
}
.bm-inspection-header {
  text-align: center;
  max-width: 700px;
  margin: 0 auto 36px;
}
.bm-checklist-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
  gap: 20px;
}
.bm-check-card {
  background: rgba(255, 255, 255, 0.03);
  border: 1px solid rgba(255, 255, 255, 0.08);
  border-radius: 16px;
  padding: 20px;
}
.bm-check-cat-head {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 12px;
}
.bm-cat-bullet { width: 8px; height: 8px; background: #38bdf8; border-radius: 50%; }
.bm-check-cat-head h3 { font-size: 1.05rem; font-weight: 700; color: #fff; margin: 0; }
.bm-check-list { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 8px; }
.bm-check-list li { display: flex; align-items: flex-start; gap: 8px; font-size: 0.82rem; color: rgba(255, 255, 255, 0.75); line-height: 1.4; }
.bm-check-icon { color: #10b981; font-weight: 900; font-size: 0.88rem; line-height: 1.2; }
</style>

<script>
(function() {
  let baseStorageCash = <?=$basePrice?>;
  let baseStorageBits = <?=$baseBits?>;
  let currentCondMult = <?=$condMult?>;

  const displayTotalCash = document.getElementById('displayTotalCash');
  const displayTotalBits = document.getElementById('displayTotalBits');
  const btnStripeCheckout = document.getElementById('btnStripeCheckout');
  const btnBitsCheckout = document.getElementById('btnBitsCheckout');
  const upsellPhone = document.getElementById('upsellPhone');
  const upsellEsim = document.getElementById('upsellEsim');
  const upsellPhoneWrap = document.getElementById('upsellPhoneWrap');
  const upsellEsimWrap = document.getElementById('upsellEsimWrap');
  const selectedColorLabel = document.getElementById('selectedColorLabel');

  function recalculateTotal() {
    let deviceCash = baseStorageCash * currentCondMult;
    let deviceBits = baseStorageBits * currentCondMult;

    let addonCash = 0;
    let addonBits = 0;

    if (upsellPhone && upsellPhone.checked) {
      addonCash += parseFloat(upsellPhone.dataset.price);
      addonBits += parseInt(upsellPhone.dataset.bits, 10);
      upsellPhoneWrap.classList.add('active');
    } else if (upsellPhoneWrap) {
      upsellPhoneWrap.classList.remove('active');
    }

    if (upsellEsim && upsellEsim.checked) {
      addonCash += parseFloat(upsellEsim.dataset.price);
      addonBits += parseInt(upsellEsim.dataset.bits, 10);
      upsellEsimWrap.classList.add('active');
    } else if (upsellEsimWrap) {
      upsellEsimWrap.classList.remove('active');
    }

    const totalCash = Math.round((deviceCash + addonCash) * 100) / 100;
    const totalBits = Math.round(deviceBits + addonBits);

    if (displayTotalCash) displayTotalCash.textContent = totalCash.toFixed(2);
    if (displayTotalBits) displayTotalBits.textContent = totalBits.toLocaleString();

    // Update Checkout URLs
    [btnStripeCheckout, btnBitsCheckout].forEach(btn => {
      if (btn) {
        const url = new URL(btn.href, window.location.origin);
        url.searchParams.set('price', totalCash.toFixed(2));
        btn.href = url.pathname + url.search;
      }
    });
  }

  // Color Swatches
  document.querySelectorAll('.bm-color-swatch').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.bm-color-swatch').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      if (selectedColorLabel) selectedColorLabel.textContent = btn.dataset.color;
    });
  });

  // Condition Cards
  document.querySelectorAll('.bm-cond-card').forEach(card => {
    card.addEventListener('click', () => {
      document.querySelectorAll('.bm-cond-card').forEach(c => c.classList.remove('active'));
      card.classList.add('active');
      currentCondMult = parseFloat(card.dataset.mult) || 1.0;
      recalculateTotal();
    });
  });

  // Storage Buttons
  document.querySelectorAll('.bm-storage-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.bm-storage-btn').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      baseStorageCash = parseFloat(btn.dataset.cash);
      baseStorageBits = parseInt(btn.dataset.bits, 10);
      recalculateTotal();
    });
  });

  // Upsell Checkboxes
  if (upsellPhone) upsellPhone.addEventListener('change', recalculateTotal);
  if (upsellEsim) upsellEsim.addEventListener('change', recalculateTotal);

  recalculateTotal();
})();
</script>

<?php bos_page_end(); ?>
