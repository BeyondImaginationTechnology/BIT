<?php
declare(strict_types=1);

$layoutFile = dirname(__DIR__, 3) . '/lib/core/includes/app-layout.php';
if (!is_file($layoutFile)) $layoutFile = dirname(__DIR__, 2) . '/includes/app-layout.php';
if (is_file($layoutFile)) require_once $layoutFile;

require_once dirname(__DIR__) . '/includes/market-nav.php';

$wallet = bos_page_start(
    'Beyond Market',
    'Sell Your Phone — Instant Cash Offer (The Orchard Model)',
    'Sell your used iPhone, Samsung Galaxy, or Google Pixel for top dollar. Instant cash payout via Interac or Stripe, or receive 120% valuation in BITS store credit.'
);
?>
<link rel="stylesheet" href="<?=e(beyond_url('assets/css/bit-3d-glass.css?v=20261022-1'))?>">
<link rel="stylesheet" href="<?=e(beyond_url('beyond-market/assets/css/market-premium.css?v=20261016-1'))?>">

<div class="beyond-mobile-container">
  <?php render_beyond_market_nav('sell'); ?>

  <!-- Sell Hero Header -->
  <header class="bm-sell-hero">
    <div class="bm-hero-kicker">
      <span class="bm-pulse"></span>
      <span>Orchard-Style Guaranteed Trade-In Engine · Canada &amp; USA</span>
    </div>
    <h1 class="bm-hero-title">Sell Your Phone for Top Dollar.</h1>
    <p class="bm-hero-subtitle">
      Answer 4 quick questions for an <strong>instant guaranteed valuation</strong>. Choose between fast cash (Interac e-Transfer / Stripe) or receive <strong>120% valuation in BITS store credit</strong> to upgrade your tech.
    </p>

    <div class="bm-trade-perks">
      <div class="bm-perk-badge">
        <span class="icon">📦</span>
        <span>Free Prepaid Canada Post Shipping Kit</span>
      </div>
      <div class="bm-perk-badge">
        <span class="icon">⚡</span>
        <span>Same-Day Payout Upon Inspection</span>
      </div>
      <div class="bm-perk-badge">
        <span class="icon">🚀</span>
        <span>+20% Valuation Bonus in BITS Credit</span>
      </div>
      <div class="bm-perk-badge">
        <span class="icon">🔒</span>
        <span>Certified NIST 800-88 Data Sanitization</span>
      </div>
    </div>
  </header>

  <!-- Interactive 5-Step Valuation Wizard -->
  <section class="bm-wizard-card" id="estimatorWizard">
    <div class="bm-wizard-progress">
      <div class="bm-step-indicator active" data-step="1"><span>1</span> Brand</div>
      <div class="bm-step-indicator" data-step="2"><span>2</span> Model</div>
      <div class="bm-step-indicator" data-step="3"><span>3</span> Storage &amp; Carrier</div>
      <div class="bm-step-indicator" data-step="4"><span>4</span> Condition</div>
      <div class="bm-step-indicator" data-step="5"><span>5</span> Instant Offer</div>
    </div>

    <!-- STEP 1: BRAND -->
    <div class="bm-wizard-pane active" id="paneStep1">
      <h2 class="bm-pane-title">What brand is your device?</h2>
      <p class="bm-pane-desc">Select the manufacturer of the smartphone you want to trade in.</p>
      <div class="bm-brand-choices">
        <button type="button" class="bm-choice-card" data-brand="apple">
          <div class="bm-choice-icon">🍎</div>
          <strong>Apple iPhone</strong>
          <small>iPhone 11 through 16 Pro Max</small>
        </button>
        <button type="button" class="bm-choice-card" data-brand="samsung">
          <div class="bm-choice-icon">🌌</div>
          <strong>Samsung Galaxy</strong>
          <small>S-Series, Note, Z Fold &amp; Z Flip</small>
        </button>
        <button type="button" class="bm-choice-card" data-brand="google">
          <div class="bm-choice-icon">🤖</div>
          <strong>Google Pixel</strong>
          <small>Pixel 6 through Pixel 9 Pro</small>
        </button>
      </div>
    </div>

    <!-- STEP 2: MODEL -->
    <div class="bm-wizard-pane" id="paneStep2">
      <div class="bm-pane-nav">
        <button type="button" class="bm-back-btn" id="btnBackTo1">← Back to Brand</button>
      </div>
      <h2 class="bm-pane-title">Select your exact model</h2>
      <p class="bm-pane-desc">Choose your generation and version.</p>
      <div class="bm-models-grid" id="modelsContainer">
        <!-- Injected via JavaScript based on brand -->
      </div>
    </div>

    <!-- STEP 3: STORAGE & CARRIER -->
    <div class="bm-wizard-pane" id="paneStep3">
      <div class="bm-pane-nav">
        <button type="button" class="bm-back-btn" id="btnBackTo2">← Back to Model</button>
      </div>
      <h2 class="bm-pane-title">Storage capacity &amp; carrier status</h2>
      
      <div class="bm-subgroup">
        <label class="bm-subgroup-label">Internal Storage:</label>
        <div class="bm-radio-cards" id="storageOptions">
          <button type="button" class="bm-sub-card active" data-storage="128GB">128 GB</button>
          <button type="button" class="bm-sub-card" data-storage="256GB">256 GB</button>
          <button type="button" class="bm-sub-card" data-storage="512GB">512 GB</button>
          <button type="button" class="bm-sub-card" data-storage="1TB">1 TB</button>
        </div>
      </div>

      <div class="bm-subgroup">
        <label class="bm-subgroup-label">Carrier Status:</label>
        <div class="bm-radio-cards" id="carrierOptions">
          <button type="button" class="bm-sub-card active" data-carrier="unlocked">100% Unlocked (Any Carrier)</button>
          <button type="button" class="bm-sub-card" data-carrier="canadian">Canadian Carrier (Rogers / Bell / Telus / Freedom)</button>
          <button type="button" class="bm-sub-card" data-carrier="us">US Carrier (AT&amp;T / T-Mobile / Verizon)</button>
        </div>
      </div>

      <button type="button" class="bm-next-btn" id="btnProceedTo4">Next: Device Condition →</button>
    </div>

    <!-- STEP 4: CONDITION CHECKLIST -->
    <div class="bm-wizard-pane" id="paneStep4">
      <div class="bm-pane-nav">
        <button type="button" class="bm-back-btn" id="btnBackTo3">← Back to Storage</button>
      </div>
      <h2 class="bm-pane-title">Tell us about the cosmetic &amp; functional condition</h2>
      <p class="bm-pane-desc">We use Orchard-standard grading criteria so your valuation is 100% accurate.</p>

      <!-- Screen Glass -->
      <div class="bm-condition-question">
        <label class="bm-q-title">1. Front Display &amp; Glass:</label>
        <div class="bm-q-options" data-category="screen">
          <button type="button" class="bm-q-opt active" data-score="1.0">
            <strong>Flawless / Like New</strong>
            <small>No visible scratches when screen is lit or dark</small>
          </button>
          <button type="button" class="bm-q-opt" data-score="0.88">
            <strong>Light Scratches</strong>
            <small>Minor surface wear, no deep gouges, 100% responsive</small>
          </button>
          <button type="button" class="bm-q-opt" data-score="0.60">
            <strong>Cracked / Chipped</strong>
            <small>Glass hairline crack or chipped edge (touch works)</small>
          </button>
        </div>
      </div>

      <!-- Body / Casing -->
      <div class="bm-condition-question">
        <label class="bm-q-title">2. Back Glass &amp; Aluminum/Titanium Frame:</label>
        <div class="bm-q-options" data-category="body">
          <button type="button" class="bm-q-opt active" data-score="1.0">
            <strong>Flawless</strong>
            <small>Always kept in a case, zero dents or scuffs</small>
          </button>
          <button type="button" class="bm-q-opt" data-score="0.90">
            <strong>Minor Scuffs</strong>
            <small>Light wear around corners or charging port</small>
          </button>
          <button type="button" class="bm-q-opt" data-score="0.75">
            <strong>Heavy Dents or Cracks</strong>
            <small>Noticeable impact marks or back glass fracture</small>
          </button>
        </div>
      </div>

      <!-- Hardware Functionality -->
      <div class="bm-condition-question">
        <label class="bm-q-title">3. Functional Hardware Checks:</label>
        <div class="bm-func-checks">
          <label class="bm-checkbox-row">
            <input type="checkbox" id="checkFaceId" checked>
            <span>Face ID / Touch ID / In-display fingerprint operates normally</span>
          </label>
          <label class="bm-checkbox-row">
            <input type="checkbox" id="checkBattery" checked>
            <span>Battery health is good (&gt;80% capacity)</span>
          </label>
          <label class="bm-checkbox-row">
            <input type="checkbox" id="checkCameras" checked>
            <span>All cameras, zoom lenses, and flash function cleanly</span>
          </label>
        </div>
      </div>

      <button type="button" class="bm-calculate-btn" id="btnCalculateOffer">Calculate Instant Valuation Offer →</button>
    </div>

    <!-- STEP 5: INSTANT VALUATION OFFER & SHIPPING KIT -->
    <div class="bm-wizard-pane" id="paneStep5">
      <div class="bm-offer-hero">
        <span class="bm-offer-kicker">🎉 Instant Guaranteed Valuation</span>
        <h2 id="offerDeviceTitle">Your iPhone 15 Pro 128GB</h2>
        <p>Valuation valid for 14 days with our price lock guarantee.</p>
      </div>

      <div class="bm-payout-options-grid">
        <!-- Cash Payout -->
        <div class="bm-payout-card cash">
          <div class="bm-payout-badge">Option A · Cash Payout</div>
          <div class="bm-payout-amount">
            $<span id="offerCashAmount">580</span> <small>CAD</small>
          </div>
          <p class="bm-payout-note">Direct payout via <strong>Interac e-Transfer</strong> or <strong>Stripe Direct Payout</strong> to your bank account within 24 hours of inspection.</p>
          <ul class="bm-payout-list">
            <li>✓ 100% cash in your account</li>
            <li>✓ Zero platform selling fees</li>
          </ul>
        </div>

        <!-- BITS Credit Payout (1.2x) -->
        <div class="bm-payout-card bits highlight">
          <div class="bm-payout-badge-bonus">🔥 Option B · 120% Bonus (+20% EXTRA)</div>
          <div class="bm-payout-amount bonus">
            $<span id="offerBitsAmount">696</span> <small>CAD Value</small>
          </div>
          <div class="bm-payout-bits-val">
            = <span id="offerBitsPoints">6,960</span> bit$ Store Credit
          </div>
          <p class="bm-payout-note">Spend instantly on our Certified Pre-Owned Phones, Beyond Phone lines, Beyond eSIM roaming, or BIT Atom Hoodies.</p>
          <ul class="bm-payout-list">
            <li>✓ <strong>+$116.00 free bonus credit</strong></li>
            <li>✓ Instant wallet activation</li>
          </ul>
        </div>
      </div>

      <!-- Free Shipping Kit Request Form -->
      <div class="bm-kit-form-wrap">
        <div class="bm-kit-head">
          <h3>Request Your Free Canada Post / Courier Prepaid Shipping Kit</h3>
          <p>We’ll mail you a cushioned, tamper-evident phone shipping box with a prepaid return shipping label. Zero postage costs.</p>
        </div>

        <form id="shippingKitForm" class="bm-kit-form">
          <div class="bm-form-grid">
            <div class="bm-input-group">
              <label>Full Name *</label>
              <input type="text" id="kitName" required placeholder="John Doe" class="bm-input">
            </div>
            <div class="bm-input-group">
              <label>Email Address *</label>
              <input type="email" id="kitEmail" required placeholder="john@example.com" class="bm-input">
            </div>
            <div class="bm-input-group">
              <label>Phone Number *</label>
              <input type="tel" id="kitPhone" required placeholder="+1 (604) 555-0123" class="bm-input">
            </div>
            <div class="bm-input-group">
              <label>Preferred Payout Method *</label>
              <select id="kitPayoutMethod" class="bm-select">
                <option value="bits">Option B: 120% Valuation in BITS Credit (Recommended)</option>
                <option value="interac">Option A: Interac e-Transfer (Canada)</option>
                <option value="stripe">Option A: Stripe Direct Bank Deposit (US &amp; Canada)</option>
              </select>
            </div>
            <div class="bm-input-group full">
              <label>Mailing Address (For Free Shipping Kit) *</label>
              <input type="text" id="kitAddress" required placeholder="123 Ocean Parkway, Apt 4B" class="bm-input">
            </div>
            <div class="bm-input-group">
              <label>City *</label>
              <input type="text" id="kitCity" required placeholder="Vancouver" class="bm-input">
            </div>
            <div class="bm-input-group">
              <label>Province / State *</label>
              <input type="text" id="kitProvince" required placeholder="BC" class="bm-input">
            </div>
            <div class="bm-input-group">
              <label>Postal / ZIP Code *</label>
              <input type="text" id="kitPostal" required placeholder="V6B 1A1" class="bm-input">
            </div>
          </div>

          <button type="submit" class="bm-submit-kit-btn" id="btnSubmitKit">
            📦 Send Me a Free Prepaid Shipping Kit
          </button>
        </form>

        <div id="kitSuccessBox" class="bm-kit-success" style="display:none;">
          <div class="bm-success-icon">🎉</div>
          <h3>Shipping Kit Dispatched!</h3>
          <p>Your prepaid shipping kit order has been confirmed. Kit Tracking ID: <strong id="successKitTracking">BIT-POST-8291</strong>.</p>
          <p>Your instant offer has been locked for 14 days. Instructions and tracking details have been sent to your email.</p>
          <a href="<?=e(beyond_url('beyond-market/phones/'))?>" class="bm-browse-phones-btn">Explore Phones to Upgrade →</a>
        </div>
      </div>
    </div>
  </section>

  <!-- Orchard Comparison Table -->
  <section class="bm-comparison-wrap">
    <div class="bm-how-header">
      <span class="bm-section-kicker">The Orchard Advantage</span>
      <h2 class="bm-section-title">Beyond Mobile vs. The Competition</h2>
      <p class="bm-section-desc">See why Canadian smartphone owners choose Beyond Mobile for trade-ins.</p>
    </div>

    <div class="bm-table-responsive">
      <table class="bm-comp-table">
        <thead>
          <tr>
            <th>Feature</th>
            <th class="highlight">Beyond Mobile</th>
            <th>Orchard</th>
            <th>Apple Trade-In</th>
            <th>Carrier Store</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td><strong>Payout Valuation</strong></td>
            <td class="highlight"><strong>Highest + 120% BITS Bonus</strong></td>
            <td>High Cash Value</td>
            <td>Low Apple Gift Card</td>
            <td>Low Bill Credits (24-mo lock)</td>
          </tr>
          <tr>
            <td><strong>Prepaid Shipping Kit</strong></td>
            <td class="highlight"><strong>FREE Foam Box &amp; Label</strong></td>
            <td>FREE Kit</td>
            <td>FREE Kit</td>
            <td>Must Visit Store</td>
          </tr>
          <tr>
            <td><strong>Included Virtual Line</strong></td>
            <td class="highlight"><strong>Vancouver (604) or Canadian DID</strong></td>
            <td>None</td>
            <td>None</td>
            <td>Expensive Carrier Plan</td>
          </tr>
          <tr>
            <td><strong>Beyond eSIMs Roaming</strong></td>
            <td class="highlight"><strong>Integrated 5G Passes</strong></td>
            <td>None</td>
            <td>None</td>
            <td>$16/day Roaming Passes</td>
          </tr>
          <tr>
            <td><strong>Data Sanitization</strong></td>
            <td class="highlight"><strong>NIST 800-88 Certified Wipe</strong></td>
            <td>Standard Wipe</td>
            <td>Factory Reset</td>
            <td>Customer Responsibility</td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
</div>

<style>
.bm-sell-hero {
  background: radial-gradient(circle at 75% 20%, rgba(16, 185, 129, 0.15), transparent 45%),
              radial-gradient(circle at 20% 80%, rgba(56, 189, 248, 0.12), transparent 45%),
              linear-gradient(135deg, #09121c, #101c29 60%, #152220);
  border: 1px solid rgba(255, 255, 255, 0.12);
  border-radius: 24px;
  padding: 44px 36px;
  margin-bottom: 28px;
  box-shadow: 0 20px 50px rgba(0, 0, 0, 0.4);
}
.bm-trade-perks {
  display: flex;
  gap: 12px;
  flex-wrap: wrap;
  margin-top: 24px;
}
.bm-perk-badge {
  display: flex;
  align-items: center;
  gap: 8px;
  background: rgba(255, 255, 255, 0.05);
  border: 1px solid rgba(255, 255, 255, 0.1);
  padding: 8px 14px;
  border-radius: 12px;
  font-size: 0.84rem;
  color: #fff;
}

/* Wizard */
.bm-wizard-card {
  background: #0d141e;
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 24px;
  padding: 32px;
  box-shadow: 0 20px 50px rgba(0, 0, 0, 0.5);
  margin-bottom: 50px;
}
.bm-wizard-progress {
  display: flex;
  justify-content: space-between;
  border-bottom: 1px solid rgba(255, 255, 255, 0.08);
  padding-bottom: 20px;
  margin-bottom: 30px;
  overflow-x: auto;
  gap: 12px;
}
.bm-step-indicator {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 0.86rem;
  font-weight: 700;
  color: rgba(255, 255, 255, 0.4);
  white-space: nowrap;
}
.bm-step-indicator span {
  width: 26px;
  height: 26px;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.08);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 0.78rem;
}
.bm-step-indicator.active {
  color: #38bdf8;
}
.bm-step-indicator.active span {
  background: #38bdf8;
  color: #0b1118;
  box-shadow: 0 0 10px rgba(56, 189, 248, 0.5);
}

.bm-wizard-pane { display: none; }
.bm-wizard-pane.active { display: block; animation: fadeIn 0.25s ease; }
@keyframes fadeIn { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: translateY(0); } }

.bm-pane-title {
  font-size: 1.8rem;
  font-weight: 900;
  color: #fff;
  margin: 0 0 6px;
}
.bm-pane-desc {
  font-size: 0.95rem;
  color: rgba(255, 255, 255, 0.65);
  margin: 0 0 28px;
}
.bm-pane-nav { margin-bottom: 16px; }
.bm-back-btn {
  background: none;
  border: none;
  color: #38bdf8;
  font-weight: 700;
  font-size: 0.86rem;
  cursor: pointer;
  padding: 0;
}
.bm-back-btn:hover { text-decoration: underline; }

/* Step 1 Brands */
.bm-brand-choices {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
  gap: 20px;
}
.bm-choice-card {
  background: rgba(255, 255, 255, 0.03);
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 18px;
  padding: 30px 20px;
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  cursor: pointer;
  transition: all 0.2s;
}
.bm-choice-card:hover {
  background: rgba(56, 189, 248, 0.08);
  border-color: #38bdf8;
  transform: translateY(-4px);
  box-shadow: 0 12px 30px rgba(56, 189, 248, 0.2);
}
.bm-choice-icon { font-size: 2.4rem; margin-bottom: 12px; }
.bm-choice-card strong { font-size: 1.2rem; color: #fff; margin-bottom: 4px; }
.bm-choice-card small { font-size: 0.8rem; color: rgba(255, 255, 255, 0.5); }

/* Step 2 Models */
.bm-models-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
  gap: 14px;
}
.bm-model-btn {
  background: rgba(255, 255, 255, 0.04);
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 14px;
  padding: 16px;
  text-align: left;
  cursor: pointer;
  transition: all 0.18s;
  color: #fff;
}
.bm-model-btn:hover {
  background: rgba(56, 189, 248, 0.12);
  border-color: #38bdf8;
  transform: translateY(-2px);
}
.bm-model-btn strong { display: block; font-size: 1rem; margin-bottom: 4px; }
.bm-model-btn span { font-size: 0.78rem; color: #38bdf8; font-weight: 600; }

/* Step 3 Subgroups */
.bm-subgroup { margin-bottom: 24px; }
.bm-subgroup-label { display: block; font-size: 0.84rem; font-weight: 700; text-transform: uppercase; color: rgba(255, 255, 255, 0.6); margin-bottom: 10px; }
.bm-radio-cards { display: flex; gap: 10px; flex-wrap: wrap; }
.bm-sub-card {
  background: rgba(255, 255, 255, 0.04);
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 12px;
  padding: 12px 20px;
  font-size: 0.9rem;
  font-weight: 700;
  color: rgba(255, 255, 255, 0.85);
  cursor: pointer;
  transition: all 0.15s;
}
.bm-sub-card:hover { background: rgba(255, 255, 255, 0.1); }
.bm-sub-card.active {
  background: rgba(56, 189, 248, 0.18);
  border-color: #38bdf8;
  color: #38bdf8;
  box-shadow: 0 0 14px rgba(56, 189, 248, 0.3);
}
.bm-next-btn, .bm-calculate-btn {
  background: linear-gradient(135deg, #38bdf8, #818cf8);
  border: none;
  color: #0b1118;
  font-weight: 800;
  font-size: 1rem;
  padding: 14px 28px;
  border-radius: 14px;
  cursor: pointer;
  transition: all 0.2s;
  box-shadow: 0 4px 18px rgba(56, 189, 248, 0.35);
  margin-top: 10px;
}
.bm-next-btn:hover, .bm-calculate-btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 22px rgba(56, 189, 248, 0.5);
}

/* Step 4 Condition */
.bm-condition-question { margin-bottom: 26px; }
.bm-q-title { font-size: 1rem; font-weight: 800; color: #fff; margin-bottom: 12px; display: block; }
.bm-q-options { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; }
.bm-q-opt {
  background: rgba(255, 255, 255, 0.03);
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 12px;
  padding: 16px;
  text-align: left;
  cursor: pointer;
  transition: all 0.15s;
}
.bm-q-opt:hover { background: rgba(255, 255, 255, 0.08); }
.bm-q-opt.active {
  background: rgba(16, 185, 129, 0.12);
  border-color: #10b981;
  box-shadow: 0 0 12px rgba(16, 185, 129, 0.25);
}
.bm-q-opt strong { display: block; font-size: 0.94rem; color: #fff; margin-bottom: 4px; }
.bm-q-opt small { font-size: 0.78rem; color: rgba(255, 255, 255, 0.6); line-height: 1.35; }
.bm-func-checks { display: flex; flex-direction: column; gap: 10px; }
.bm-checkbox-row {
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 0.9rem;
  color: rgba(255, 255, 255, 0.85);
  cursor: pointer;
}
.bm-checkbox-row input { width: 18px; height: 18px; accent-color: #10b981; }

/* Step 5 Offer */
.bm-offer-hero {
  text-align: center;
  margin-bottom: 30px;
}
.bm-offer-kicker {
  font-size: 0.84rem;
  font-weight: 800;
  text-transform: uppercase;
  color: #10b981;
  letter-spacing: 1px;
}
.bm-offer-hero h2 {
  font-size: 2.2rem;
  font-weight: 900;
  color: #fff;
  margin: 6px 0;
}
.bm-offer-hero p { font-size: 0.9rem; color: rgba(255, 255, 255, 0.6); margin: 0; }

.bm-payout-options-grid {
  display: grid;
  grid-template-columns: 1fr 1.2fr;
  gap: 20px;
  margin-bottom: 40px;
}
@media (max-width: 860px) { .bm-payout-options-grid { grid-template-columns: 1fr; } }
.bm-payout-card {
  background: rgba(255, 255, 255, 0.03);
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 20px;
  padding: 26px;
}
.bm-payout-card.highlight {
  background: radial-gradient(circle at 80% 20%, rgba(56, 189, 248, 0.15), transparent 60%), #111b27;
  border-color: #38bdf8;
  box-shadow: 0 10px 35px rgba(56, 189, 248, 0.25);
}
.bm-payout-badge {
  font-size: 0.78rem;
  font-weight: 800;
  text-transform: uppercase;
  color: #94a3b8;
  margin-bottom: 12px;
}
.bm-payout-badge-bonus {
  font-size: 0.78rem;
  font-weight: 800;
  text-transform: uppercase;
  color: #38bdf8;
  margin-bottom: 12px;
}
.bm-payout-amount {
  font-size: 2.8rem;
  font-weight: 900;
  color: #fff;
  line-height: 1;
  margin-bottom: 4px;
}
.bm-payout-amount small { font-size: 1.1rem; color: #94a3b8; font-weight: 500; }
.bm-payout-amount.bonus { color: #38bdf8; }
.bm-payout-bits-val { font-size: 1.1rem; font-weight: 800; color: #34d399; margin-bottom: 14px; }
.bm-payout-note { font-size: 0.88rem; color: rgba(255, 255, 255, 0.7); line-height: 1.45; margin: 0 0 16px; }
.bm-payout-list { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 6px; font-size: 0.82rem; color: rgba(255, 255, 255, 0.8); }

/* Kit Form */
.bm-kit-form-wrap {
  border-top: 1px solid rgba(255, 255, 255, 0.1);
  padding-top: 36px;
}
.bm-kit-head h3 { font-size: 1.3rem; font-weight: 800; color: #fff; margin: 0 0 6px; }
.bm-kit-head p { font-size: 0.9rem; color: rgba(255, 255, 255, 0.65); margin: 0 0 24px; }
.bm-form-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
  gap: 16px;
  margin-bottom: 24px;
}
.bm-input-group.full { grid-column: 1 / -1; }
.bm-input-group label { display: block; font-size: 0.8rem; font-weight: 700; color: rgba(255, 255, 255, 0.7); margin-bottom: 6px; }
.bm-input, .bm-select {
  width: 100%;
  box-sizing: border-box;
  background: rgba(255, 255, 255, 0.05);
  border: 1px solid rgba(255, 255, 255, 0.12);
  border-radius: 10px;
  padding: 12px 14px;
  color: #fff;
  font-size: 0.92rem;
  outline: none;
  transition: border-color 0.2s;
}
.bm-input:focus, .bm-select:focus { border-color: #38bdf8; box-shadow: 0 0 10px rgba(56, 189, 248, 0.25); }
.bm-select option { background: #0f172a; color: #fff; }
.bm-submit-kit-btn {
  width: 100%;
  background: linear-gradient(135deg, #10b981, #059669);
  border: none;
  color: #fff;
  font-size: 1.1rem;
  font-weight: 800;
  padding: 16px;
  border-radius: 14px;
  cursor: pointer;
  box-shadow: 0 4px 20px rgba(16, 185, 129, 0.4);
  transition: all 0.2s;
}
.bm-submit-kit-btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 26px rgba(16, 185, 129, 0.5);
}

.bm-kit-success {
  text-align: center;
  background: rgba(16, 185, 129, 0.1);
  border: 1px solid #10b981;
  border-radius: 18px;
  padding: 36px 24px;
  margin-top: 20px;
}
.bm-success-icon { font-size: 3rem; margin-bottom: 12px; }
.bm-kit-success h3 { font-size: 1.5rem; font-weight: 900; color: #fff; margin: 0 0 8px; }
.bm-kit-success p { font-size: 0.95rem; color: rgba(255, 255, 255, 0.8); margin: 0 0 14px; }
.bm-browse-phones-btn {
  display: inline-block;
  background: #38bdf8;
  color: #0b1118;
  font-weight: 800;
  padding: 12px 24px;
  border-radius: 10px;
  text-decoration: none;
  margin-top: 10px;
}

/* Comparison Table */
.bm-comparison-wrap {
  border-top: 1px solid rgba(255, 255, 255, 0.1);
  padding-top: 50px;
}
.bm-table-responsive { overflow-x: auto; }
.bm-comp-table {
  width: 100%;
  border-collapse: collapse;
  text-align: left;
  font-size: 0.9rem;
}
.bm-comp-table th, .bm-comp-table td {
  padding: 14px 16px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.08);
}
.bm-comp-table th { font-size: 0.84rem; text-transform: uppercase; color: rgba(255, 255, 255, 0.5); }
.bm-comp-table th.highlight, .bm-comp-table td.highlight {
  background: rgba(56, 189, 248, 0.08);
  border-left: 1px solid rgba(56, 189, 248, 0.25);
  border-right: 1px solid rgba(56, 189, 248, 0.25);
  color: #38bdf8;
}
</style>

<script>
(function() {
  const modelsDatabase = {
    apple: [
      { id: 'ip-16-pm', name: 'iPhone 16 Pro Max', base: 980 },
      { id: 'ip-16-pro', name: 'iPhone 16 Pro', base: 880 },
      { id: 'ip-16', name: 'iPhone 16', base: 650 },
      { id: 'ip-15-pm', name: 'iPhone 15 Pro Max', base: 780 },
      { id: 'ip-15-pro', name: 'iPhone 15 Pro', base: 680 },
      { id: 'ip-15', name: 'iPhone 15', base: 510 },
      { id: 'ip-14-pm', name: 'iPhone 14 Pro Max', base: 580 },
      { id: 'ip-14-pro', name: 'iPhone 14 Pro', base: 510 },
      { id: 'ip-14', name: 'iPhone 14', base: 410 },
      { id: 'ip-13-pm', name: 'iPhone 13 Pro Max', base: 440 },
      { id: 'ip-13', name: 'iPhone 13', base: 310 },
      { id: 'ip-12', name: 'iPhone 12', base: 210 },
    ],
    samsung: [
      { id: 'sg-s24-u', name: 'Galaxy S24 Ultra', base: 840 },
      { id: 'sg-s24-p', name: 'Galaxy S24+', base: 620 },
      { id: 'sg-s24', name: 'Galaxy S24', base: 490 },
      { id: 'sg-s23-u', name: 'Galaxy S23 Ultra', base: 590 },
      { id: 'sg-s23', name: 'Galaxy S23', base: 390 },
      { id: 'sg-z-fold5', name: 'Galaxy Z Fold5', base: 650 },
      { id: 'sg-z-flip5', name: 'Galaxy Z Flip5', base: 440 },
      { id: 'sg-s22-u', name: 'Galaxy S22 Ultra', base: 380 },
      { id: 'sg-s22', name: 'Galaxy S22', base: 250 },
    ],
    google: [
      { id: 'gp-9-pro-xl', name: 'Pixel 9 Pro XL', base: 780 },
      { id: 'gp-9-pro', name: 'Pixel 9 Pro', base: 710 },
      { id: 'gp-9', name: 'Pixel 9', base: 520 },
      { id: 'gp-8-pro', name: 'Pixel 8 Pro', base: 460 },
      { id: 'gp-8', name: 'Pixel 8', base: 340 },
      { id: 'gp-7-pro', name: 'Pixel 7 Pro', base: 280 },
      { id: 'gp-7', name: 'Pixel 7', base: 210 },
    ]
  };

  let trade = {
    brand: 'apple',
    modelName: 'iPhone 15 Pro',
    baseValuation: 680,
    storage: '128GB',
    carrier: 'unlocked',
    screenScore: 1.0,
    bodyScore: 1.0,
    funcScore: 1.0
  };

  const steps = [
    document.getElementById('paneStep1'),
    document.getElementById('paneStep2'),
    document.getElementById('paneStep3'),
    document.getElementById('paneStep4'),
    document.getElementById('paneStep5')
  ];

  const indicators = document.querySelectorAll('.bm-step-indicator');

  function showStep(idx) {
    steps.forEach((pane, i) => {
      if (pane) pane.classList.toggle('active', i === idx);
    });
    indicators.forEach((ind, i) => {
      ind.classList.toggle('active', i <= idx);
    });
    window.scrollTo({ top: document.getElementById('estimatorWizard').offsetTop - 70, behavior: 'smooth' });
  }

  // Step 1: Brand Choice
  document.querySelectorAll('.bm-choice-card').forEach(btn => {
    btn.addEventListener('click', () => {
      trade.brand = btn.dataset.brand;
      renderModels();
      showStep(1);
    });
  });

  // Step 2: Render Models
  function renderModels() {
    const list = modelsDatabase[trade.brand] || [];
    const container = document.getElementById('modelsContainer');
    container.innerHTML = '';
    list.forEach(m => {
      const b = document.createElement('button');
      b.type = 'button';
      b.className = 'bm-model-btn';
      b.innerHTML = `<strong>${m.name}</strong><span>Up to $${m.base} CAD</span>`;
      b.addEventListener('click', () => {
        trade.modelName = m.name;
        trade.baseValuation = m.base;
        showStep(2);
      });
      container.appendChild(b);
    });
  }

  // Back Buttons
  document.getElementById('btnBackTo1').addEventListener('click', () => showStep(0));
  document.getElementById('btnBackTo2').addEventListener('click', () => showStep(1));
  document.getElementById('btnBackTo3').addEventListener('click', () => showStep(2));

  // Step 3: Storage & Carrier
  document.querySelectorAll('#storageOptions .bm-sub-card').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('#storageOptions .bm-sub-card').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      trade.storage = btn.dataset.storage;
    });
  });

  document.querySelectorAll('#carrierOptions .bm-sub-card').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('#carrierOptions .bm-sub-card').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      trade.carrier = btn.dataset.carrier;
    });
  });

  document.getElementById('btnProceedTo4').addEventListener('click', () => showStep(3));

  // Step 4: Condition
  document.querySelectorAll('[data-category="screen"] .bm-q-opt').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('[data-category="screen"] .bm-q-opt').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      trade.screenScore = parseFloat(btn.dataset.score);
    });
  });

  document.querySelectorAll('[data-category="body"] .bm-q-opt').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('[data-category="body"] .bm-q-opt').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      trade.bodyScore = parseFloat(btn.dataset.score);
    });
  });

  // Calculate Offer
  document.getElementById('btnCalculateOffer').addEventListener('click', () => {
    let storageMultiplier = 1.0;
    if (trade.storage === '256GB') storageMultiplier = 1.12;
    if (trade.storage === '512GB') storageMultiplier = 1.25;
    if (trade.storage === '1TB') storageMultiplier = 1.38;

    let funcPenalty = 1.0;
    if (!document.getElementById('checkFaceId').checked) funcPenalty *= 0.85;
    if (!document.getElementById('checkBattery').checked) funcPenalty *= 0.90;
    if (!document.getElementById('checkCameras').checked) funcPenalty *= 0.85;

    const finalCash = Math.round(trade.baseValuation * storageMultiplier * trade.screenScore * trade.bodyScore * funcPenalty);
    const finalBitsCashVal = Math.round(finalCash * 1.20);
    const finalBitsPoints = finalBitsCashVal * 10;

    document.getElementById('offerDeviceTitle').textContent = `${trade.modelName} · ${trade.storage}`;
    document.getElementById('offerCashAmount').textContent = finalCash.toLocaleString();
    document.getElementById('offerBitsAmount').textContent = finalBitsCashVal.toLocaleString();
    document.getElementById('offerBitsPoints').textContent = finalBitsPoints.toLocaleString();

    showStep(4);
  });

  // Shipping Kit Submission Form
  const shippingKitForm = document.getElementById('shippingKitForm');
  shippingKitForm.addEventListener('submit', (e) => {
    e.preventDefault();
    const tracking = 'BIT-CAN-' + Math.floor(100000 + Math.random() * 900000);
    document.getElementById('successKitTracking').textContent = tracking;
    shippingKitForm.style.display = 'none';
    document.getElementById('kitSuccessBox').style.display = 'block';
  });
})();
</script>

<?php bos_page_end(); ?>
