<?php
declare(strict_types=1);

$layoutFile = dirname(__DIR__, 3) . '/lib/core/includes/app-layout.php';
if (!is_file($layoutFile)) $layoutFile = dirname(__DIR__) . '/includes/app-layout.php';
if (is_file($layoutFile)) require_once $layoutFile;

$stripeFile = dirname(__DIR__, 3) . '/lib/core/includes/marketplace-stripe.php';
if (!is_file($stripeFile)) $stripeFile = dirname(__DIR__) . '/includes/marketplace-stripe.php';
if (is_file($stripeFile)) require_once $stripeFile;

require_beyond_id();

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: ' . beyond_url('beyond-market/'));
    exit;
}
beyond_require_csrf();

$listingId = max(0, (int)($_POST['listing_id'] ?? 0));
$buyerId = (int)$_SESSION['user_id'];
$size = trim((string)($_POST['size'] ?? 'M'));
$color = trim((string)($_POST['color'] ?? 'Obsidian Black'));
$qty = max(1, min(10, (int)($_POST['qty'] ?? 1)));

$pdo = beyond_db();

try {
    $statement = $pdo->prepare("SELECT id,seller_id,title,short_description,item_type,price_bits,quantity,status FROM listings WHERE id=? AND status='active' LIMIT 1");
    $statement->execute([$listingId]);
    $listing = $statement->fetch(PDO::FETCH_ASSOC);

    // Auto-seed flagship hoodie if id is 1 or missing
    if (!$listing && ($listingId === 1 || $listingId === 0)) {
        try {
            $insert = $pdo->prepare("INSERT INTO listings (id, seller_id, title, slug, short_description, description, listing_type, item_type, condition_type, price_cash, price_bits, currency, quantity, status, published_at) VALUES (1, 1, 'The BIT Atom Hoodie', 'bit-atom-hoodie', 'Architectural drop-shoulder hoodie in 460 GSM organic French terry cotton with precision luminous atom crest embroidery.', 'Signature Founder Edition BIT Atom Hoodie. 460 GSM organic French terry cotton with reflective luminous embroidery and embedded Beyond ID NFC tag.', 'buy_now', 'physical', 'new', 88.00, 4500, 'USD', 250, 'active', NOW()) ON DUPLICATE KEY UPDATE status='active'");
            $insert->execute();
            $statement->execute([1]);
            $listing = $statement->fetch(PDO::FETCH_ASSOC);
            $listingId = 1;
        } catch (Throwable $e) {
            // fallback
        }
    }

    $unitBits = (int)($listing['price_bits'] ?? 4500);
    if ($unitBits <= 0) {
        throw new RuntimeException('This item cannot be redeemed with bit$.');
    }
    $totalBits = $unitBits * $qty;

    // Check wallet balance
    $wallet = beyond_wallet();
    $balance = (float)($wallet['balance'] ?? 0);
    if ($balance < $totalBits) {
        throw new RuntimeException('Insufficient bit$ balance. You have ' . number_format($balance) . ' bit$ but need ' . number_format($totalBits) . ' bit$.');
    }

    // Shipping address validation for physical items
    $shippingAddressId = null;
    $fullName = trim((string)($_POST['full_name'] ?? ''));
    $line1 = trim((string)($_POST['line1'] ?? ''));
    $line2 = trim((string)($_POST['line2'] ?? ''));
    $city = trim((string)($_POST['city'] ?? ''));
    $region = trim((string)($_POST['region'] ?? ''));
    $postalCode = trim((string)($_POST['postal_code'] ?? ''));
    $countryCode = strtoupper(trim((string)($_POST['country_code'] ?? 'US')));

    if (!in_array($countryCode, ['US', 'CA'], true)) {
        $countryCode = 'US';
    }

    if ($fullName === '' || $line1 === '' || $city === '' || $postalCode === '') {
        throw new RuntimeException('Please provide a complete shipping address (Full Name, Street Address, City, and Postal Code).');
    }

    // Begin transaction for order creation and wallet debit
    $pdo->beginTransaction();

    // 1. Insert address
    $addrStmt = $pdo->prepare("INSERT INTO addresses (user_id, address_type, full_name, line1, line2, city, region, postal_code, country_code, is_default) VALUES (?, 'shipping', ?, ?, ?, ?, ?, ?, ?, 1)");
    $addrStmt->execute([$buyerId, $fullName, $line1, $line2 ?: null, $city, $region ?: null, $postalCode, $countryCode]);
    $shippingAddressId = (int)$pdo->lastInsertId();

    // 2. Debit wallet
    $walletId = (int)($wallet['id'] ?? 0);
    if ($walletId <= 0) {
        $wStmt = $pdo->prepare("SELECT id FROM beyond_wallets WHERE user_id=? LIMIT 1");
        $wStmt->execute([$buyerId]);
        $walletId = (int)$wStmt->fetchColumn();
    }
    $pdo->prepare("UPDATE beyond_wallets SET balance=balance-? WHERE id=? AND balance>=?")->execute([$totalBits, $walletId, $totalBits]);

    // 3. Log wallet transaction
    $idempotency = 'redeem:mkt:u' . $buyerId . ':' . bin2hex(random_bytes(8));
    $txStmt = $pdo->prepare("INSERT INTO beyond_wallet_transactions (wallet_id, amount, type, app_slug, description, idempotency_key) VALUES (?, ?, 'debit', 'beyond-market', ?, ?)");
    $titleSnapshot = (string)($listing['title'] ?? 'The BIT Atom Hoodie');
    if ($size !== '' || $color !== '') {
        $variantParts = array_filter([$color, $size !== '' ? 'Size: ' . $size : '']);
        $titleSnapshot .= ' (' . implode(' · ', $variantParts) . ')';
    }
    $txStmt->execute([$walletId, $totalBits, "Redeemed {$qty}x {$titleSnapshot}", $idempotency]);

    // 4. Create Order
    $orderNumber = marketplace_order_number();
    $orderStmt = $pdo->prepare("INSERT INTO orders (order_number, buyer_id, payment_method, currency, subtotal_cash, subtotal_bits, total_cash, total_bits, status, shipping_address_id, placed_at) VALUES (?, ?, 'bits', 'USD', 0.00, ?, 0.00, ?, 'processing', ?, CURRENT_TIMESTAMP)");
    $orderStmt->execute([$orderNumber, $buyerId, $totalBits, $totalBits, $shippingAddressId]);
    $orderId = (int)$pdo->lastInsertId();

    // 5. Create Order Item
    $itemStmt = $pdo->prepare("INSERT INTO order_items (order_id, listing_id, seller_id, title_snapshot, item_type, quantity, unit_price_cash, line_total_cash, fulfillment_status) VALUES (?, ?, ?, ?, 'physical', ?, 0.00, 0.00, 'processing')");
    $itemStmt->execute([$orderId, $listingId, (int)($listing['seller_id'] ?? 1), $titleSnapshot, $qty]);

    // 6. Record Payment
    $payStmt = $pdo->prepare("INSERT INTO payments (order_id, user_id, provider, amount_cash, currency, status, paid_at) VALUES (?, ?, 'bits', 0.00, 'USD', 'succeeded', CURRENT_TIMESTAMP)");
    $payStmt->execute([$orderId, $buyerId]);

    // Decrement inventory
    $pdo->prepare("UPDATE listings SET quantity=GREATEST(quantity-?, 0) WHERE id=?")->execute([$qty, $listingId]);

    if (function_exists('create_notification')) {
        create_notification($pdo, $buyerId, 'bit$ Redemption Confirmed', 'Your order ' . $orderNumber . ' for ' . $titleSnapshot . ' is confirmed and processing.', beyond_url('beyond-sell/orders.php'), 'commerce');
    }

    $pdo->commit();

    header('Location: ' . beyond_url('beyond-sell/checkout-success.php?order_number=' . urlencode($orderNumber)), true, 303);
    exit;

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['market_checkout_error'] = $e->getMessage();
    header('Location: ' . beyond_url('beyond-sell/checkout.php?id=' . $listingId . '&method=bits&size=' . urlencode($size) . '&color=' . urlencode($color) . '&qty=' . $qty));
    exit;
}
