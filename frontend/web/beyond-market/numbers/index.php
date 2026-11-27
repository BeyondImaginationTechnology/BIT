<?php
declare(strict_types=1);

$layoutFile = dirname(__DIR__, 3) . '/lib/core/includes/app-layout.php';
if (!is_file($layoutFile)) $layoutFile = dirname(__DIR__, 2) . '/includes/app-layout.php';
if (is_file($layoutFile)) require_once $layoutFile;

require_once dirname(__DIR__) . '/includes/market-nav.php';

$wallet = bos_page_start(
    'Beyond Market',
    'Virtual Business & Personal Numbers — Canadian & US Lines',
    'Get a dedicated Canadian (Vancouver 604, Ottawa 613, Toronto 416) or US toll-free number for just $1.00/month. Connects to iOS & web softphone.'
);

$numberCategories = [
    'vancouver' => [
        'region' => 'Beyond Vancouver Gateway · CAN West Server',
        'code' => '+1 (604) · Active Node',
        'badge' => 'Live · CAN West Server',
        'price_cash' => 1.00,
        'price_bits' => 10,
        'desc' => 'Primary flagship Canadian West server node (+1 604 258-6909). Active now with HD WebRTC and carrier SMS.',
        'sample' => '+1 (604) 258-6909',
    ],
    'ottawa' => [
        'region' => 'Canada East · Ottawa Hub',
        'code' => '613 / 343 · Expansion',
        'badge' => 'Canada East (Roadmap)',
        'price_cash' => 1.00,
        'price_bits' => 10,
        'desc' => 'Dedicated Canada East (613) regional node planned next for Ontario/National Capital low-latency calling.',
        'sample' => '+1 (613) 304-7810',
    ],
    'tollfree' => [
        'region' => 'North America Toll-Free',
        'code' => '1-800 / 888 / 877',
        'badge' => 'Toll-Free (Roadmap)',
        'price_cash' => 1.00,
        'price_bits' => 10,
        'desc' => 'Upcoming North America toll-free 1-800 trunk across all 10 provinces and 50 US states for customer support.',
        'sample' => '+1 (800) 555-0199',
    ],
    'us_west' => [
        'region' => 'US West Coast Gateway',
        'code' => '310 / 415 / 206 · Expansion',
        'badge' => 'US West (Roadmap)',
        'price_cash' => 1.00,
        'price_bits' => 10,
        'desc' => 'Upcoming US West server node (Los Angeles, San Francisco, Seattle) for direct West Coast PSTN peering.',
        'sample' => '+1 (310) 269-1195',
    ],
    'us_east' => [
        'region' => 'US East Coast Gateway',
        'code' => '212 / 305 / 404 · Expansion',
        'badge' => 'US East (Roadmap)',
        'price_cash' => 1.00,
        'price_bits' => 10,
        'desc' => 'Upcoming US East server node (New York, Miami, Atlanta) for ultra-low-latency Atlantic & US East routing.',
        'sample' => '+1 (212) 555-0188',
    ],
    'toronto' => [
        'region' => 'Toronto & Montreal Metro',
        'code' => '416 / 514 · Canada East',
        'badge' => 'Canada East Tier',
        'price_cash' => 1.00,
        'price_bits' => 10,
        'desc' => 'Extend CAN West virtual extensions into Toronto (416) and bilingual Montreal (514) business presence.',
        'sample' => '+1 (416) 555-8290',
    ],
];
?>
<link rel="stylesheet" href="<?=e(beyond_url('assets/css/bit-3d-glass.css?v=20261022-1'))?>">
<link rel="stylesheet" href="<?=e(beyond_url('beyond-market/assets/css/market-premium.css?v=20261016-1'))?>">

<div class="beyond-mobile-container">
  <?php render_beyond_market_nav('numbers'); ?>

  <!-- Numbers Hero -->
  <header class="bm-numbers-hero">
    <div class="bm-hero-kicker">
      <span class="bm-pulse"></span>
      <span>Beyond Phone Telecom · Powered by Carrier PSTN</span>
    </div>
    <h1 class="bm-hero-title">Virtual Business &amp; Personal Numbers</h1>
    <p class="bm-hero-subtitle">
      Own a real Canadian or US telephone number for just <strong>$1.00/month</strong>. Make and receive calls, dispatch two-way SMS, and integrate auto-attendant IVR menus directly inside the <strong>Beyond Phone iOS app</strong>.
    </p>

    <div class="bm-num-perks">
      <div class="bm-n-perk">✓ Flat $1.00/mo (No Contracts)</div>
      <div class="bm-n-perk">✓ Free 1st Month with any Phone</div>
      <div class="bm-n-perk">✓ 2-Way Carrier SMS &amp; MMS</div>
      <div class="bm-n-perk">✓ WebRTC &amp; iOS CallKit Sync</div>
    </div>
  </header>

  <!-- Number Cards Grid -->
  <main class="bm-numbers-grid">
    <?php foreach ($numberCategories as $key => $n): ?>
      <article class="bm-n-card">
        <div class="bm-n-head">
          <span class="bm-n-badge"><?=e($n['badge'])?></span>
          <span class="bm-n-price">$<?=number_format($n['price_cash'], 2)?> <small>/mo</small></span>
        </div>

        <h3 class="bm-n-title"><?=e($n['region'])?></h3>
        <div class="bm-n-code">Area Codes: <strong><?=e($n['code'])?></strong></div>
        <p class="bm-n-desc"><?=e($n['desc'])?></p>

        <div class="bm-n-sample">
          <span>Example Line:</span>
          <code><?=e($n['sample'])?></code>
        </div>

        <div class="bm-n-actions">
          <a href="<?=e(beyond_url('beyond-sell/checkout.php?id=1&qty=1&device=' . urlencode('Virtual Line ' . $n['region']) . '&price=1.00'))?>" class="bm-n-btn">
            Get This Number ($1/mo)
          </a>
          <a href="<?=e(beyond_url('beyond-phone/#numbers-panel'))?>" class="bm-n-preview-link">
            Open in Beyond Phone →
          </a>
        </div>
      </article>
    <?php endforeach; ?>
  </main>
</div>

<style>
.bm-numbers-hero {
  background: radial-gradient(circle at 80% 20%, rgba(56, 189, 248, 0.15), transparent 45%),
              linear-gradient(135deg, #0a111a, #121c29 60%, #151e2b);
  border: 1px solid rgba(255, 255, 255, 0.12);
  border-radius: 24px;
  padding: 44px 36px;
  margin-bottom: 32px;
  box-shadow: 0 20px 50px rgba(0, 0, 0, 0.4);
}
.bm-num-perks {
  display: flex;
  gap: 16px;
  flex-wrap: wrap;
  margin-top: 20px;
}
.bm-n-perk {
  background: rgba(56, 189, 248, 0.1);
  border: 1px solid rgba(56, 189, 248, 0.25);
  color: #38bdf8;
  padding: 6px 14px;
  border-radius: 10px;
  font-size: 0.84rem;
  font-weight: 700;
}

.bm-numbers-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
  gap: 24px;
  margin-bottom: 60px;
}
.bm-n-card {
  background: #101622;
  border: 1px solid rgba(255, 255, 255, 0.08);
  border-radius: 20px;
  padding: 24px;
  display: flex;
  flex-direction: column;
  transition: all 0.2s;
}
.bm-n-card:hover {
  transform: translateY(-4px);
  border-color: rgba(56, 189, 248, 0.4);
  box-shadow: 0 16px 40px rgba(0, 0, 0, 0.4);
}
.bm-n-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 14px;
}
.bm-n-badge {
  font-size: 0.74rem;
  font-weight: 800;
  text-transform: uppercase;
  color: #38bdf8;
  background: rgba(56, 189, 248, 0.12);
  padding: 3px 10px;
  border-radius: 20px;
}
.bm-n-price {
  font-size: 1.4rem;
  font-weight: 900;
  color: #fff;
}
.bm-n-price small { font-size: 0.8rem; color: #94a3b8; font-weight: 500; }
.bm-n-title {
  font-size: 1.25rem;
  font-weight: 800;
  color: #fff;
  margin: 0 0 4px;
}
.bm-n-code {
  font-size: 0.84rem;
  color: #94a3b8;
  margin-bottom: 12px;
}
.bm-n-code strong { color: #38bdf8; }
.bm-n-desc {
  font-size: 0.86rem;
  color: rgba(255, 255, 255, 0.65);
  line-height: 1.45;
  margin: 0 0 16px;
  min-height: 48px;
}
.bm-n-sample {
  background: rgba(255, 255, 255, 0.03);
  border: 1px solid rgba(255, 255, 255, 0.07);
  border-radius: 10px;
  padding: 8px 12px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 20px;
  font-size: 0.8rem;
  color: rgba(255, 255, 255, 0.6);
}
.bm-n-sample code { color: #34d399; font-weight: 700; font-size: 0.88rem; }
.bm-n-actions { margin-top: auto; display: flex; flex-direction: column; gap: 8px; }
.bm-n-btn {
  background: linear-gradient(135deg, #10b981, #059669);
  color: #fff;
  font-weight: 800;
  text-align: center;
  padding: 12px;
  border-radius: 12px;
  text-decoration: none;
  font-size: 0.92rem;
  transition: all 0.2s;
}
.bm-n-btn:hover { transform: translateY(-1px); box-shadow: 0 4px 14px rgba(16, 185, 129, 0.35); }
.bm-n-preview-link {
  text-align: center;
  font-size: 0.78rem;
  color: #38bdf8;
  text-decoration: none;
  font-weight: 600;
}
.bm-n-preview-link:hover { text-decoration: underline; }
</style>

<?php bos_page_end(); ?>
