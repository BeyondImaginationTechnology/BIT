<?php
declare(strict_types=1);

header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

require_once __DIR__ . '/../includes/ecosystem.php';
$disableBeyondShell = true;
$pageTitle = 'Beyond Tattoo — Under Development';
require __DIR__ . '/includes/header.php';
?>
<main class="bt-storefront" style="min-height:85vh;display:grid;place-items:center;padding:48px 24px;text-align:center;background:#09050e;color:#f7f4ff;">
  <div style="max-width:580px;padding:42px 32px;border:1px solid rgba(162,117,255,.32);border-radius:28px;background:rgba(19,11,27,.92);box-shadow:0 24px 70px rgba(0,0,0,.68);backdrop-filter:blur(16px);">
    <div style="display:inline-flex;align-items:center;gap:8px;padding:6px 14px;border:1px solid rgba(240,197,105,.4);border-radius:999px;background:rgba(240,197,105,.12);color:#f0c569;font-size:11px;font-weight:900;letter-spacing:.14em;text-transform:uppercase;">
      ⚙ UNDER DEVELOPMENT
    </div>
    <h1 style="margin:20px 0 12px;font-size:clamp(32px,5vw,48px);font-weight:900;letter-spacing:-.04em;color:#fff;">Beyond Tattoo</h1>
    <p style="margin:0 0 28px;color:#aba2ba;font-size:15px;line-height:1.6;">
      Beyond Tattoo is currently offline for scheduled platform upgrades and studio feature development. Stencils, stylesheets, and studio workspaces will return online shortly.
    </p>
    <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
      <a href="/" style="display:inline-flex;align-items:center;justify-content:center;min-height:46px;padding:0 24px;border-radius:12px;background:linear-gradient(135deg,#a275ff,#8048f0);color:#fff;text-decoration:none;font-size:13px;font-weight:900;box-shadow:0 8px 22px rgba(162,117,255,.35);">
        Return to Beyond OS →
      </a>
      <a href="/beyond-id/dashboard/" style="display:inline-flex;align-items:center;justify-content:center;min-height:46px;padding:0 24px;border:1px solid rgba(255,255,255,.18);border-radius:12px;background:rgba(255,255,255,.06);color:#f7f4ff;text-decoration:none;font-size:13px;font-weight:800;">
        Beyond ID Dashboard
      </a>
    </div>
  </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
