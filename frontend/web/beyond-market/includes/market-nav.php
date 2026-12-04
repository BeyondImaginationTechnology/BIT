<?php
declare(strict_types=1);

/**
 * Beyond Market Shared Navigation Bar
 * @param string $activeSection 'phones' | 'sell' | 'numbers' | 'esim' | 'merch'
 */
if (!function_exists('render_beyond_market_nav')) {
    function render_beyond_market_nav(string $activeSection = 'phones'): void {
        $providers = [
            ['style' => 'redbubble', 'name' => 'Redbubble', 'label' => 'Apparel shipping',
             'copy' => 'Shipping for the BIT OS Core Hoodie is handled by Redbubble.'],
            ['style' => 'amazon', 'name' => 'Amazon', 'label' => 'Planned fulfillment',
             'copy' => 'Amazon fulfillment is planned for selected Beyond Dropshipping products.'],
            ['style' => 'stripe', 'name' => 'Stripe', 'label' => 'Checkout',
             'copy' => 'Pay with Stripe on eligible Beyond Market orders.'],
        ];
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
                'label' => 'Beyond eSIMs',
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
            <section class="market-provider-carousel" aria-label="Shipping and checkout providers" aria-roledescription="carousel">
              <div class="market-provider-slides" aria-live="polite">
                <?php foreach ($providers as $index => $provider): ?>
                  <div class="market-provider-slide market-provider-<?= e($provider['style']) ?>"<?= $index ? ' hidden' : '' ?>>
                    <strong class="market-provider-name"><?= e($provider['name']) ?></strong>
                    <div><strong><?= e($provider['label']) ?></strong><p><?= e($provider['copy']) ?></p></div>
                  </div>
                <?php endforeach; ?>
              </div>
              <div class="market-provider-controls" hidden>
                <button type="button" data-provider-step="-1" aria-label="Previous provider">‹</button>
                <span data-provider-count aria-hidden="true">1 / <?= count($providers) ?></span>
                <button type="button" data-provider-step="1" aria-label="Next provider">›</button>
              </div>
            </section>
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
          .market-provider-carousel {
            display:grid; grid-template-columns:minmax(0,1fr) auto; align-items:center; gap:10px;
            border-bottom:1px solid var(--edge); padding-bottom:12px; margin-bottom:12px;
          }
          .market-provider-slide { display:flex; align-items:center; gap:14px; min-height:54px; }
          .market-provider-slide[hidden], .market-provider-controls[hidden] { display:none; }
          .market-provider-name {
            min-width:6.2rem; padding:8px; border-radius:9px; text-align:center; color:#fff;
            background:var(--provider-color); font-size:.9rem;
          }
          .market-provider-redbubble { --provider-color:#b42239; }
          .market-provider-amazon { --provider-color:#69481b; }
          .market-provider-stripe { --provider-color:#5741ba; }
          .market-provider-slide p { margin:2px 0 0; color:var(--muted); font-size:.875rem; }
          .market-provider-controls { display:flex; align-items:center; gap:6px; color:var(--muted); font-size:.75rem; white-space:nowrap; }
          .market-provider-controls button {
            width:44px; height:44px; border:1px solid var(--edge); border-radius:10px;
            background:var(--tile); color:var(--ink); font-size:24px; cursor:pointer;
          }
          .market-provider-controls button:focus-visible { outline:2px solid currentColor; outline-offset:2px; }
          @media(max-width:620px) {
            .market-provider-carousel { grid-template-columns:1fr; }
            .market-provider-slide { align-items:flex-start; }
            .market-provider-controls { justify-content:flex-end; }
          }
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
        <script>
          (() => {
            const carousel = document.currentScript.previousElementSibling.previousElementSibling
                ?.querySelector('.market-provider-carousel');
            if (!carousel) return;
            const slides = [...carousel.querySelectorAll('.market-provider-slide')];
            const controls = carousel.querySelector('.market-provider-controls');
            const count = carousel.querySelector('[data-provider-count]');
            if (slides.length < 2) return;
            let index = 0;
            controls.hidden = false;
            for (const button of controls.querySelectorAll('[data-provider-step]')) {
              button.addEventListener('click', () => {
                slides[index].hidden = true;
                index = (index + Number(button.dataset.providerStep) + slides.length) % slides.length;
                slides[index].hidden = false;
                count.textContent = (index + 1) + ' / ' + slides.length;
              });
            }
          })();
        </script>
        <?php
    }
}
