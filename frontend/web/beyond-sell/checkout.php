<?php
declare(strict_types=1);
$layoutFile = dirname(__DIR__, 3) . '/lib/core/includes/app-layout.php';
if (!is_file($layoutFile)) $layoutFile = dirname(__DIR__) . '/includes/app-layout.php';
if (is_file($layoutFile)) require_once $layoutFile;

$stripeFile = dirname(__DIR__, 3) . '/lib/core/includes/marketplace-stripe.php';
if (!is_file($stripeFile)) $stripeFile = dirname(__DIR__) . '/includes/marketplace-stripe.php';
if (is_file($stripeFile)) require_once $stripeFile;

$method = (string)($_GET['method'] ?? 'stripe');
if ($method !== 'free') require_beyond_id();
$id = max(0, (int)($_GET['id'] ?? 0));
$listing = null;
$asset = null;
try {
    $pdo = beyond_db();
    $statement = $pdo->prepare("SELECT id,seller_id,title,short_description,item_type,price_cash,price_bits,currency,quantity,status FROM listings WHERE id=? AND status='active' LIMIT 1");
    $statement->execute([$id]);
    $listing = $statement->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($listing) {
        $assetStatement = $pdo->prepare('SELECT file_name,file_path FROM digital_assets WHERE listing_id=? ORDER BY id LIMIT 1');
        $assetStatement->execute([$id]);
        $asset = $assetStatement->fetch(PDO::FETCH_ASSOC) ?: null;
    }
} catch (Throwable $exception) {
    $listing = null;
}
if (!$listing && ($id === 1 || $id === 0 || !empty($_GET['size']))) {
    $sizeParam = !empty($_GET['size']) ? htmlspecialchars((string)$_GET['size']) : 'M';
    $colorParam = !empty($_GET['color']) ? htmlspecialchars(ucfirst((string)$_GET['color'])) : 'Obsidian Black';
    $qtyParam = max(1, min(10, (int)($_GET['qty'] ?? 1)));
    $listing = [
        'id' => 1,
        'seller_id' => 1,
        'title' => 'The BIT Atom Hoodie',
        'short_description' => "Heavyweight 460 GSM organic French terry cotton with precision luminous atom embroidery · Colorway: {$colorParam} · Size: {$sizeParam} (Qty: {$qtyParam})",
        'item_type' => 'physical',
        'price_cash' => 88.00 * $qtyParam,
        'price_bits' => 4500 * $qtyParam,
        'currency' => 'USD',
        'quantity' => 250,
        'status' => 'active',
    ];
}
$isFree = $listing && (float)($listing['price_cash'] ?? 0) <= 0 && (int)($listing['price_bits'] ?? 0) <= 0;
$checkoutError = (string)($_SESSION['market_checkout_error'] ?? '');
unset($_SESSION['market_checkout_error']);
$stripeReady = marketplace_stripe_ready();
$wallet = bos_page_start('Beyond Market', 'Checkout', 'Secure marketplace checkout.');
?>
<main class="bos-main checkout-main">
<?php if (!$listing): ?>
  <section class="bos-hero checkout-hero"><span class="bos-kicker">Beyond Market</span><h1>Item unavailable.</h1><p>This listing cannot be checked out right now.</p><a class="bos-btn" href="<?=e(beyond_url('beyond-market/'))?>">Return to market</a></section>
<?php elseif ($method === 'free' && $isFree): ?>
  <section class="bos-hero checkout-hero free"><span class="bos-kicker">Free creator download</span><h1><?=e((string)$listing['title'])?></h1><p>No payment is required for this community listing.</p><?php if($asset):?><div class="bos-actions"><a class="bos-btn" href="<?=e((string)$asset['file_path'])?>" target="_blank" rel="noopener">Download <?=e((string)$asset['file_name'])?></a><a class="bos-btn secondary" href="<?=e(beyond_url('beyond-market/'))?>">Keep browsing</a></div><?php else:?><div class="bos-notice">The seller published the listing and is still attaching its download. Check back shortly.</div><?php endif;?></section>
<?php elseif ($method === 'stripe' && (float)$listing['price_cash'] > 0): ?>
  <section class="checkout-card"><div class="checkout-copy"><span class="bos-kicker">Secure Stripe Checkout</span><h1>Review your order.</h1><p>You’ll finish payment on Stripe’s secure checkout page.</p><?php if (!empty($_GET['cancelled'])):?><div class="checkout-message">Checkout was cancelled. You have not been charged.</div><?php endif;?><?php if ($checkoutError !== ''):?><div class="checkout-message error"><?=e($checkoutError)?></div><?php endif;?></div><div class="order-summary"><span><?=e(ucfirst((string)$listing['item_type']))?> listing</span><h2><?=e((string)$listing['title'])?></h2><p><?=e((string)($listing['short_description'] ?: 'Original Beyond Market creator listing.'))?></p><div class="order-total"><span>Total (<?=$qtyParam?> <?=($qtyParam > 1 ? 'items' : 'item')?>)</span><strong>$<?=number_format((float)$listing['price_cash'], 2)?> <?=e((string)$listing['currency'])?></strong></div><?php if ((string)$listing['item_type']==='physical'):?><small>Shipping address collected securely by Stripe · Canada and United States</small><?php else:?><small>Digital access appears in My Orders after verified payment.</small><?php endif;?><?php if($stripeReady):?><form method="post" action="create-checkout.php"><input type="hidden" name="_csrf" value="<?=e(beyond_csrf_token())?>"><input type="hidden" name="listing_id" value="<?=$id?>"><input type="hidden" name="size" value="<?=e($sizeParam ?? 'M')?>"><input type="hidden" name="color" value="<?=e($colorParam ?? 'Obsidian Black')?>"><input type="hidden" name="qty" value="<?=$qtyParam?>"><button class="bos-btn checkout-button" type="submit">Continue to Stripe</button></form><?php else:?><div class="checkout-message error">Checkout setup is incomplete. Add the Stripe secret and webhook credentials to the protected live configuration.</div><?php endif;?><a class="back-link" href="listing.php?id=<?=$id?>">← Return to listing</a></div></section>
<?php elseif ($method === 'bits' && (int)$listing['price_bits'] > 0): 
    $requiredBits = (int)$listing['price_bits'];
    $currentBalance = (float)($wallet['balance'] ?? 0);
    $hasEnough = $currentBalance >= $requiredBits;
?>
  <section class="checkout-card"><div class="checkout-copy"><span class="bos-kicker">bit$ Wallet Redemption</span><h1>Redeem with bit$.</h1><p>Use your earned bit$ rewards to acquire exclusive physical and digital Beyond creator goods.</p><?php if ($checkoutError !== ''):?><div class="checkout-message error"><?=e($checkoutError)?></div><?php endif;?><div class="wallet-balance-box"><span>Your Wallet Balance</span><strong><?=number_format($currentBalance)?> bit$</strong></div></div>
  <div class="order-summary"><span><?=e(ucfirst((string)$listing['item_type']))?> redemption</span><h2><?=e((string)$listing['title'])?></h2><p><?=e((string)($listing['short_description'] ?: 'Original Beyond Market creator listing.'))?></p>
  <div class="order-total"><span>Total Redemption</span><strong><?=number_format($requiredBits)?> bit$</strong></div>
  <?php if ($hasEnough): ?>
    <form method="post" action="redeem-bits.php" class="bits-redeem-form">
      <input type="hidden" name="_csrf" value="<?=e(beyond_csrf_token())?>">
      <input type="hidden" name="listing_id" value="<?=$id?>">
      <input type="hidden" name="size" value="<?=e($sizeParam ?? 'M')?>">
      <input type="hidden" name="color" value="<?=e($colorParam ?? 'Obsidian Black')?>">
      <input type="hidden" name="qty" value="<?=$qtyParam?>">
      <h3 style="margin:18px 0 10px;font-size:1.1rem;color:#fff;">Shipping Destination</h3>
      <div style="display:grid;gap:10px;">
        <input type="text" name="full_name" placeholder="Full recipient name" required class="checkout-input">
        <input type="text" name="line1" placeholder="Street address" required class="checkout-input">
        <input type="text" name="line2" placeholder="Apt, suite, unit (optional)" class="checkout-input">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
          <input type="text" name="city" placeholder="City" required class="checkout-input">
          <input type="text" name="region" placeholder="State / Province" required class="checkout-input">
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
          <input type="text" name="postal_code" placeholder="Postal / Zip code" required class="checkout-input">
          <select name="country_code" class="checkout-input" style="background:#090d15;">
            <option value="US">United States</option>
            <option value="CA">Canada</option>
          </select>
        </div>
      </div>
      <button class="bos-btn checkout-button" type="submit" style="background:linear-gradient(135deg,#9a6dff,#f05ab8);margin-top:20px;">Confirm bit$ Redemption (<?=number_format($requiredBits)?> bit$)</button>
    </form>
  <?php else: ?>
    <div class="checkout-message" style="border-color:rgba(154,109,255,0.4);background:rgba(154,109,255,0.1);color:#d9cbff;">
      <strong>Need more bit$?</strong> You need <?=number_format($requiredBits - $currentBalance)?> more bit$ to redeem this item. You can complete lessons in Beyond Academy to earn rewards, or complete your order with credit/debit card via Stripe.
    </div>
    <div style="margin-top:16px;display:grid;gap:10px;">
      <a class="bos-btn" href="checkout.php?id=<?=$id?>&amp;method=stripe&amp;size=<?=urlencode($sizeParam ?? 'M')?>&amp;color=<?=urlencode($colorParam ?? 'Obsidian Black')?>&amp;qty=<?=$qtyParam?>" style="justify-content:center;">Pay with Card via Stripe ($<?=number_format((float)$listing['price_cash'], 2)?> USD)</a>
      <a class="bos-btn secondary" href="<?=e(beyond_url('academy/'))?>" style="justify-content:center;">Earn bit$ in Academy</a>
    </div>
  <?php endif; ?>
  <a class="back-link" href="listing.php?id=<?=$id?>">← Return to listing</a>
  </div></section>
<?php else: ?>
  <section class="bos-hero checkout-hero"><span class="bos-kicker">Beyond Market</span><h1>Payment method unavailable.</h1><p>This listing cannot use the selected payment method yet.</p><a class="bos-btn secondary" href="listing.php?id=<?=$id?>">Return to listing</a></section>
<?php endif; ?>
</main>
<style>.checkout-main{width:min(1040px,calc(100% - 28px));padding-bottom:70px}.checkout-hero{background:radial-gradient(circle at 85% 15%,rgba(232,183,90,.24),transparent 28%),linear-gradient(135deg,#0e151c,#1b2932 58%,#25271f)}.checkout-hero.free{background:radial-gradient(circle at 85% 15%,rgba(65,224,169,.28),transparent 28%),linear-gradient(135deg,#101c34,#17374a 58%,#194436)}.checkout-card{display:grid;grid-template-columns:1fr minmax(340px,.8fr);gap:18px;margin-top:20px}.checkout-copy,.order-summary{padding:clamp(25px,5vw,48px);border:1px solid var(--bos-line);border-radius:26px;background:rgba(15,22,29,.92)}.checkout-copy h1{font-size:clamp(3rem,7vw,5.5rem);line-height:.95;letter-spacing:-.06em}.checkout-copy p,.order-summary p,.order-summary small{color:#aeb8c1;line-height:1.6}.order-summary>span{color:#e8b75a;font-size:.72rem;font-weight:950;text-transform:uppercase}.order-summary h2{font-size:2rem}.order-total{display:flex;justify-content:space-between;gap:20px;margin:25px 0;padding:20px 0;border-block:1px solid var(--bos-line)}.order-total strong{font-size:1.35rem}.order-summary small{display:block}.checkout-button{width:100%;justify-content:center;margin-top:24px;cursor:pointer}.back-link{display:block;margin-top:16px;color:#aeb8c1;text-align:center;text-decoration:none}.checkout-message{margin-top:20px;padding:13px;border:1px solid rgba(232,183,90,.35);border-radius:12px;background:rgba(232,183,90,.09)}.checkout-message.error{border-color:rgba(255,106,130,.35);background:rgba(255,70,100,.08);color:#ffc0cd}
.wallet-balance-box{margin-top:20px;padding:16px 20px;border:1px solid rgba(154,109,255,0.3);border-radius:14px;background:rgba(154,109,255,0.08);display:flex;justify-content:space-between;align-items:center}
.wallet-balance-box span{color:#c4b5fd;font-size:0.85rem;font-weight:700}
.wallet-balance-box strong{color:#fff;font-size:1.4rem}
.checkout-input{width:100%;box-sizing:border-box;padding:12px 14px;border:1px solid var(--bos-line);border-radius:10px;background:rgba(255,255,255,0.03);color:#fff;font:inherit;font-size:0.88rem}
.checkout-input:focus{outline:2px solid #9a6dff;border-color:transparent}
@media(max-width:760px){.checkout-card{grid-template-columns:1fr}.checkout-copy,.order-summary{padding:24px 18px}}</style>
<?php bos_page_end(); ?>
