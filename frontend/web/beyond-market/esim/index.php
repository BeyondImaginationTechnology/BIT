<?php
declare(strict_types=1);

$layoutFile = dirname(__DIR__, 3) . '/lib/core/includes/app-layout.php';
if (!is_file($layoutFile)) $layoutFile = dirname(__DIR__, 2) . '/includes/app-layout.php';
if (is_file($layoutFile)) require_once $layoutFile;

require_once dirname(__DIR__) . '/includes/market-nav.php';

$wallet = bos_page_start(
    'Beyond Market',
    'MegaeSIM Global 5G Travel Data Store',
    'Instant eSIM data passes for Canada, USA, Europe, and 140+ countries. Zero roaming fees, instant QR delivery, and 1-tap iOS install.'
);

$esimPlans = [
    'na-5gb' => [
        'id' => 'na-5gb',
        'region' => 'Canada & United States',
        'flag' => '🇨🇦 🇺🇸',
        'data' => '5 GB High-Speed 5G',
        'validity' => '30 Days',
        'price_cash' => 15.00,
        'price_bits' => 150,
        'networks' => 'Rogers, Bell, Telus, AT&T, T-Mobile',
        'badge' => 'Most Popular',
    ],
    'na-10gb' => [
        'id' => 'na-10gb',
        'region' => 'Canada & United States',
        'flag' => '🇨🇦 🇺🇸',
        'data' => '10 GB High-Speed 5G',
        'validity' => '30 Days',
        'price_cash' => 25.00,
        'price_bits' => 250,
        'networks' => 'Rogers, Bell, Telus, AT&T, T-Mobile',
        'badge' => 'Best Value',
    ],
    'na-unlimited' => [
        'id' => 'na-unlimited',
        'region' => 'Canada & United States',
        'flag' => '🇨🇦 🇺🇸',
        'data' => 'Unlimited 5G Data',
        'validity' => '15 Days',
        'price_cash' => 39.00,
        'price_bits' => 390,
        'networks' => 'All Tier-1 North America Networks',
        'badge' => 'Heavy User',
    ],
    'eu-5gb' => [
        'id' => 'eu-5gb',
        'region' => 'Europe (33 Countries)',
        'flag' => '🇪🇺 🇬🇧',
        'data' => '5 GB High-Speed 5G',
        'validity' => '30 Days',
        'price_cash' => 18.00,
        'price_bits' => 180,
        'networks' => 'Vodafone, Orange, O2, Deutsche Telekom',
        'badge' => 'Euro Trip',
    ],
    'asia-5gb' => [
        'id' => 'asia-5gb',
        'region' => 'Asia-Pacific (15 Countries)',
        'flag' => '🇯🇵 🇰🇷 🇸🇬',
        'data' => '5 GB High-Speed 5G',
        'validity' => '30 Days',
        'price_cash' => 22.00,
        'price_bits' => 220,
        'networks' => 'NTT Docomo, SoftBank, Singtel, SK Telecom',
        'badge' => 'APAC Ready',
    ],
    'global-5gb' => [
        'id' => 'global-5gb',
        'region' => 'Global Roaming (140+ Countries)',
        'flag' => '🌐',
        'data' => '5 GB Worldwide 5G',
        'validity' => '60 Days',
        'price_cash' => 35.00,
        'price_bits' => 350,
        'networks' => '400+ Partner Roaming Networks',
        'badge' => 'World Nomad',
    ],
];
?>
<link rel="stylesheet" href="<?=e(beyond_url('assets/css/bit-3d-glass.css?v=20261022-1'))?>">
<link rel="stylesheet" href="<?=e(beyond_url('beyond-market/assets/css/market-premium.css?v=20261016-1'))?>">

<div class="beyond-mobile-container">
  <?php render_beyond_market_nav('esim'); ?>

  <!-- eSIM Hero Header -->
  <header class="bm-esim-hero">
    <div class="bm-hero-kicker">
      <span class="bm-pulse"></span>
      <span>Powered by MegaeSIM Platform · Instant QR Delivery</span>
    </div>
    <h1 class="bm-hero-title">Global 5G Travel eSIM Passes</h1>
    <p class="bm-hero-subtitle">
      Eliminate predatory $16/day carrier roaming charges. Scan the QR code or tap the <strong>1-click install link on your iPhone or Android</strong> to access ultra-fast 5G data across 140+ countries.
    </p>

    <div class="bm-esim-perks">
      <div class="bm-e-perk">⚡ Instant QR Code &amp; SM-DP+ Address</div>
      <div class="bm-e-perk">📱 1-Tap iOS &amp; Android Profile Setup</div>
      <div class="bm-e-perk">📶 Personal Hotspot / Tethering Allowed</div>
      <div class="bm-e-perk">🚫 Zero Roaming Surprise Bills</div>
    </div>
  </header>

  <!-- eSIM Grid -->
  <main class="bm-esim-grid">
    <?php foreach ($esimPlans as $key => $p): ?>
      <article class="bm-e-card">
        <div class="bm-e-head">
          <span class="bm-e-flag"><?= $p['flag'] ?></span>
          <span class="bm-e-badge"><?=e($p['badge'])?></span>
        </div>

        <h3 class="bm-e-region"><?=e($p['region'])?></h3>
        <div class="bm-e-data"><?=e($p['data'])?></div>
        <div class="bm-e-validity">Validity: <strong><?=e($p['validity'])?></strong></div>

        <div class="bm-e-networks">
          <span>Carrier Networks:</span>
          <small><?=e($p['networks'])?></small>
        </div>

        <div class="bm-e-footer">
          <div class="bm-e-price-box">
            <span class="bm-e-price">$<?=number_format($p['price_cash'], 2)?></span>
            <small>or <?=number_format($p['price_bits'])?> bit$</small>
          </div>
          <a href="<?=e(beyond_url('beyond-sell/checkout.php?id=1&qty=1&device=' . urlencode('eSIM ' . $p['region'] . ' (' . $p['data'] . ')') . '&price=' . $p['price_cash']))?>" class="bm-e-buy-btn">
            Buy eSIM Pass
          </a>
        </div>
      </article>
    <?php endforeach; ?>
  </main>
</div>

<style>
.bm-esim-hero {
  background: radial-gradient(circle at 80% 20%, rgba(168, 85, 247, 0.15), transparent 45%),
              linear-gradient(135deg, #0d111a, #1a1528 60%, #151829);
  border: 1px solid rgba(255, 255, 255, 0.12);
  border-radius: 24px;
  padding: 44px 36px;
  margin-bottom: 32px;
  box-shadow: 0 20px 50px rgba(0, 0, 0, 0.4);
}
.bm-esim-perks {
  display: flex;
  gap: 14px;
  flex-wrap: wrap;
  margin-top: 20px;
}
.bm-e-perk {
  background: rgba(168, 85, 247, 0.12);
  border: 1px solid rgba(168, 85, 247, 0.25);
  color: #c084fc;
  padding: 6px 14px;
  border-radius: 10px;
  font-size: 0.84rem;
  font-weight: 700;
}

.bm-esim-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
  gap: 24px;
  margin-bottom: 60px;
}
.bm-e-card {
  background: #111522;
  border: 1px solid rgba(255, 255, 255, 0.08);
  border-radius: 20px;
  padding: 24px;
  display: flex;
  flex-direction: column;
  transition: all 0.2s;
}
.bm-e-card:hover {
  transform: translateY(-4px);
  border-color: rgba(168, 85, 247, 0.4);
  box-shadow: 0 16px 40px rgba(0, 0, 0, 0.4);
}
.bm-e-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 12px;
}
.bm-e-flag { font-size: 1.8rem; }
.bm-e-badge {
  font-size: 0.72rem;
  font-weight: 800;
  text-transform: uppercase;
  color: #c084fc;
  background: rgba(168, 85, 247, 0.15);
  border: 1px solid rgba(168, 85, 247, 0.3);
  padding: 3px 10px;
  border-radius: 20px;
}
.bm-e-region {
  font-size: 1.25rem;
  font-weight: 800;
  color: #fff;
  margin: 0 0 6px;
}
.bm-e-data {
  font-size: 1.5rem;
  font-weight: 900;
  color: #38bdf8;
  margin-bottom: 4px;
}
.bm-e-validity {
  font-size: 0.84rem;
  color: #94a3b8;
  margin-bottom: 14px;
}
.bm-e-validity strong { color: #fff; }
.bm-e-networks {
  background: rgba(255, 255, 255, 0.03);
  border: 1px solid rgba(255, 255, 255, 0.06);
  border-radius: 10px;
  padding: 10px 12px;
  margin-bottom: 20px;
}
.bm-e-networks span { display: block; font-size: 0.72rem; text-transform: uppercase; color: rgba(255, 255, 255, 0.45); font-weight: 700; margin-bottom: 2px; }
.bm-e-networks small { font-size: 0.78rem; color: rgba(255, 255, 255, 0.75); }

.bm-e-footer {
  margin-top: auto;
  display: flex;
  align-items: center;
  justify-content: space-between;
  border-top: 1px solid rgba(255, 255, 255, 0.08);
  padding-top: 16px;
}
.bm-e-price-box { display: flex; flex-direction: column; }
.bm-e-price { font-size: 1.6rem; font-weight: 900; color: #fff; line-height: 1; }
.bm-e-price-box small { font-size: 0.75rem; color: #38bdf8; font-weight: 600; margin-top: 3px; }
.bm-e-buy-btn {
  background: linear-gradient(135deg, #a855f7, #7c3aed);
  color: #fff;
  font-weight: 800;
  padding: 10px 18px;
  border-radius: 12px;
  text-decoration: none;
  font-size: 0.9rem;
  transition: all 0.2s;
  box-shadow: 0 4px 14px rgba(168, 85, 247, 0.35);
}
.bm-e-buy-btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 18px rgba(168, 85, 247, 0.45);
}
</style>

<?php bos_page_end(); ?>
