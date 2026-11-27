<?php
declare(strict_types=1);

/**
 * Beyond Market Shared Navigation Bar
 * @param string $activeSection 'phones' | 'sell' | 'numbers' | 'esim' | 'merch'
 */
if (!function_exists('render_beyond_market_nav')) {
    function render_beyond_market_nav(string $activeSection = 'phones'): void {
        $navItems = [
            'phones' => [
                'label' => 'Certified Phones',
                'url' => beyond_url('beyond-market/phones/'),
                'icon' => '📱',
                'badge' => 'Amazon Dropship',
            ],
            'sell' => [
                'label' => 'Sell / Trade-In',
                'url' => beyond_url('beyond-market/sell/'),
                'icon' => '♻️',
                'badge' => 'Instant Cash / 1.2x BITS',
            ],
            'numbers' => [
                'label' => 'Virtual Numbers',
                'url' => beyond_url('beyond-market/numbers/'),
                'icon' => '📞',
                'badge' => '$1.00/mo',
            ],
            'esim' => [
                'label' => 'MegaeSIM Roaming',
                'url' => beyond_url('beyond-market/esim/'),
                'icon' => '🌐',
                'badge' => '5G Travel',
            ],
            'merch' => [
                'label' => 'Atom Apparel',
                'url' => beyond_url('beyond-market/'),
                'icon' => '👕',
                'badge' => 'Hoodies & 4K',
            ],
        ];
        ?>
        <nav class="beyond-market-subnav" aria-label="Beyond Market Categories">
          <div class="beyond-market-subnav-inner">
            <div class="beyond-market-brand-badge">
              <span class="pulse-emerald"></span>
              <strong>Beyond Mobile</strong>
              <small>Certified Hardware &amp; Telecom</small>
            </div>
            <div class="beyond-market-links">
              <?php foreach ($navItems as $key => $item): 
                $isActive = ($key === $activeSection);
              ?>
                <a class="bms-nav-link <?= $isActive ? 'active' : '' ?>" href="<?= e($item['url']) ?>">
                  <span class="bms-icon"><?= $item['icon'] ?></span>
                  <span class="bms-label"><?= e($item['label']) ?></span>
                  <?php if (!empty($item['badge'])): ?>
                    <span class="bms-pill"><?= e($item['badge']) ?></span>
                  <?php endif; ?>
                </a>
              <?php endforeach; ?>
            </div>
          </div>
        </nav>
        <style>
          .beyond-market-subnav {
            position: sticky;
            top: 0;
            z-index: 90;
            background: rgba(8, 12, 17, 0.88);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            padding: 8px 16px;
            margin-bottom: 24px;
          }
          .beyond-market-subnav-inner {
            max-width: 1280px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
          }
          .beyond-market-brand-badge {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #fff;
            font-size: 0.92rem;
          }
          .beyond-market-brand-badge small {
            color: rgba(255, 255, 255, 0.5);
            font-size: 0.76rem;
            margin-left: 4px;
            padding-left: 8px;
            border-left: 1px solid rgba(255, 255, 255, 0.15);
          }
          .pulse-emerald {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #10b981;
            box-shadow: 0 0 10px #10b981;
            animation: pulseGlow 2s infinite;
          }
          @keyframes pulseGlow {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.6; transform: scale(1.15); }
          }
          .beyond-market-links {
            display: flex;
            align-items: center;
            gap: 8px;
            overflow-x: auto;
            scrollbar-width: none;
            padding: 4px 0;
          }
          .beyond-market-links::-webkit-scrollbar { display: none; }
          .bms-nav-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            border-radius: 10px;
            font-size: 0.86rem;
            font-weight: 500;
            color: rgba(240, 245, 255, 0.75);
            text-decoration: none;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.08);
            transition: all 0.2s ease;
            white-space: nowrap;
          }
          .bms-nav-link:hover {
            color: #fff;
            background: rgba(255, 255, 255, 0.08);
            border-color: rgba(255, 255, 255, 0.2);
            transform: translateY(-1px);
          }
          .bms-nav-link.active {
            color: #0c1017;
            background: linear-gradient(135deg, #38bdf8, #818cf8);
            border-color: #38bdf8;
            font-weight: 700;
            box-shadow: 0 4px 14px rgba(56, 189, 248, 0.35);
          }
          .bms-pill {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 6px;
            font-size: 0.68rem;
            font-weight: 600;
            background: rgba(255, 255, 255, 0.15);
            color: inherit;
          }
          .bms-nav-link.active .bms-pill {
            background: rgba(0, 0, 0, 0.2);
            color: #0c1017;
          }
          @media (max-width: 768px) {
            .beyond-market-brand-badge small { display: none; }
            .beyond-market-links { width: 100%; justify-content: flex-start; }
          }
        </style>
        <?php
    }
}
