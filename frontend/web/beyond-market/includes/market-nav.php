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

            ],
            'sell' => [
                'label' => 'Sell / Trade-In',
                'url' => beyond_url('beyond-market/sell/'),
                'icon' => '♻️',

            ],
            'numbers' => [
                'label' => 'Virtual Numbers',
                'url' => beyond_url('beyond-market/numbers/'),
                'icon' => '📞',

            ],
            'esim' => [
                'label' => 'MegaeSIM Roaming',
                'url' => beyond_url('beyond-market/esim/'),
                'icon' => '🌐',

            ],
            'merch' => [
                'label' => 'BIT Apparel',
                'url' => beyond_url('beyond-market/'),
                'icon' => '👕',

            ],
        ];
        ?>
        <nav class="beyond-market-subnav" aria-label="Beyond Market Categories">
          <div class="beyond-market-subnav-inner">
            <div class="beyond-market-brand-badge">

              <strong>Beyond Mobile</strong>
              <small>Phones, mobile service &amp; apparel</small>
            </div>
            <div class="beyond-market-links">
              <?php foreach ($navItems as $key => $item):
                $isActive = ($key === $activeSection);
              ?>
                <a class="bms-nav-link <?= $isActive ? 'active' : '' ?>" href="<?= e($item['url']) ?>"<?= $isActive ? ' aria-current="page"' : '' ?>>
                  <span class="bms-icon" aria-hidden="true"><?= $item['icon'] ?></span>
                  <span class="bms-label"><?= e($item['label']) ?></span>
                </a>
              <?php endforeach; ?>
            </div>
          </div>
        </nav>
        <style>
          .beyond-market-subnav {
            --bar:#111a29; --tile:#1b2638; --ink:#edf4ff;
            --muted:#bac9de; --edge:#354863; --active:#a6e9f7; --active-ink:#102936;
            padding:14px 16px;
            margin:0 0 24px;
            border:1px solid var(--edge);
            border-radius:18px;
            background:var(--bar);
            color:var(--ink);
          }
          html[data-theme="light"] .beyond-market-subnav {
            --bar:#f8fbff; --tile:#edf3fa; --ink:#203047;
            --muted:#526581; --edge:#c6d4e5; --active:#ccebf7; --active-ink:#123449;
          }
          .beyond-market-brand-badge { display:flex; flex-wrap:wrap; align-items:baseline; gap:4px 12px; margin-bottom:10px; }
          .beyond-market-brand-badge small { color:var(--muted); }
          .beyond-market-links { display:flex; flex-wrap:wrap; gap:8px; }
          .beyond-market-subnav .bms-nav-link {
            display:inline-flex; align-items:center; gap:8px; min-height:42px;
            padding:7px 12px; border:1px solid var(--edge); border-radius:10px;
            background:var(--tile); color:var(--ink); text-decoration:none;
            font-size:.875rem; font-weight:650;
          }
          .beyond-market-subnav .bms-nav-link:hover { border-color:var(--active); }
          .beyond-market-subnav .bms-nav-link:focus-visible { outline:2px solid currentColor; outline-offset:3px; }
          .beyond-market-subnav .bms-nav-link[aria-current="page"] { background:var(--active); color:var(--active-ink); border-color:var(--active); }
          @media(max-width:520px) {
            .beyond-market-links { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); }
            .beyond-market-subnav .bms-nav-link { padding-inline:9px; }
          }
        </style>
        <?php
    }
}
