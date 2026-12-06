<?php
declare(strict_types=1);
$platformInclude = dirname(__DIR__, 4) . '/lib/core/includes/platform.php';
if (!is_file($platformInclude)) $platformInclude = dirname(__DIR__, 2) . '/includes/platform.php';
if (is_file($platformInclude)) require_once $platformInclude;
$cryptoInclude=__DIR__.'/../includes/crypto-watch.php';
$cryptoIntegrationAvailable=is_file($cryptoInclude);
if($cryptoIntegrationAvailable)require_once $cryptoInclude;
$cashInclude=__DIR__.'/../includes/beyond-cash.php';
$cashIntegrationAvailable=is_file($cashInclude);
if($cashIntegrationAvailable)require_once $cashInclude;
$marqetaInclude=__DIR__.'/../includes/marqeta.php';
$cardIntegrationAvailable=is_file($marqetaInclude);
if($cardIntegrationAvailable)require_once $marqetaInclude;
$bankSyncInclude=__DIR__.'/../includes/bank-sync.php';
$bankSyncAvailable=is_file($bankSyncInclude);
if($bankSyncAvailable)require_once $bankSyncInclude;
$wallet=beyond_app_bootstrap('Beyond Wallet');
global $pdo;
$userId=(int)$_SESSION['user_id'];
$bankMessage='';$bankError='';
if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['bank_action'])){
    if(!$bankSyncAvailable)$bankError='Bank balance sync is temporarily unavailable.';
    elseif(!bos_verify_csrf($_POST['csrf']??null))$bankError='Your session expired. Refresh and try again.';
    else{
        try{
            $bAct=(string)$_POST['bank_action'];
            if($bAct==='connect'){
                beyond_bank_connect_or_update($pdo,$userId,$_POST);
                $bankMessage='Bank balance synced and linked to Beyond Kitchen.';
            }elseif($bAct==='sync_all'){
                beyond_bank_sync_all($pdo,$userId);
                $bankMessage='Scotiabank and TD balances synchronized.';
            }elseif($bAct==='disconnect'){
                beyond_bank_disconnect($pdo,$userId,(string)($_POST['institution']??''));
                $bankMessage='Bank account disconnected.';
            }elseif($bAct==='save_budget'){
                $payload=$_POST;
                $payload['auto_sync_from_banks']=isset($_POST['auto_sync_from_banks'])&&$_POST['auto_sync_from_banks']==='1';
                beyond_grocery_budget_save($pdo,$userId,$payload);
                $bankMessage='Beyond Kitchen grocery budget updated.';
            }
        }catch(Throwable $exception){$bankError=$exception->getMessage();}
    }
}
$bankAccounts=[];$groceryBudget=null;
if($bankSyncAvailable&&function_exists('beyond_bank_accounts_state')){
    try{
        $bankAccounts=beyond_bank_accounts_state($pdo,$userId);
        $groceryBudget=beyond_grocery_budget_state($pdo,$userId,$bankAccounts,false);
    }catch(Throwable $exception){error_log('Beyond Wallet bank sync: '.$exception->getMessage());}
}
$cashAccounts=[];$cashError='';
if(!$cashIntegrationAvailable||!function_exists('beyond_cash_accounts')){
    $cashError='Cash balances are temporarily unavailable while wallet setup completes.';
}else{
    try{$cashAccounts=beyond_cash_accounts($pdo,$userId);}
    catch(Throwable $exception){
        $cashError='Cash balances are temporarily unavailable while wallet setup completes.';
        error_log('Beyond Wallet cash accounts: '.$exception->getMessage());
    }
}
$cardMessage='';$cardError=$cardIntegrationAvailable?'':'Card services are temporarily unavailable while setup completes.';
if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['card_action'])){
    if(!$cardIntegrationAvailable)$cardError='Card services are temporarily unavailable while setup completes.';
    elseif(!bos_verify_csrf($_POST['csrf']??null))$cardError='Your session expired. Refresh and try again.';
    else{
        try{
            $cardAction=(string)$_POST['card_action'];
            if($cardAction==='enroll'){
                if(($_POST['card_consent']??'')!=='1')throw new InvalidArgumentException('Accept the sandbox card disclosure to continue.');
                $customer=beyond_card_enroll($pdo,$userId);
                $cardMessage=strtoupper((string)$customer['provider_status'])==='ACTIVE'
                    ? 'Marqeta sandbox cardholder connected. You can now issue a test card.'
                    : 'Cardholder profile connected. Provider verification is pending.';
            }elseif($cardAction==='issue'){
                beyond_card_issue($pdo,$userId);
                $cardMessage='Marqeta sandbox card issued.';
            }elseif($cardAction==='sync'){
                beyond_card_sync($pdo,$userId);
                $cardMessage='Card status synchronized with Marqeta.';
            }
        }catch(Throwable $exception){$cardError=$exception->getMessage();}
    }
}
$cardProgram=['config'=>['environment'=>'off','configured'=>false],'customer'=>null,'cards'=>[]];
if($cardIntegrationAvailable&&function_exists('beyond_card_program_state')){
    try{$cardProgram=beyond_card_program_state($pdo,$userId);}
    catch(Throwable $exception){
        $cardError=$cardError?:'Card services are temporarily unavailable while setup completes.';
        error_log('Beyond Wallet card program: '.$exception->getMessage());
    }
}
$cryptoMessage='';$cryptoError=$cryptoIntegrationAvailable?'':'Crypto watch is temporarily unavailable while wallet setup completes.';$cryptoAccounts=[];
$cryptoNetworks=$cryptoIntegrationAvailable&&function_exists('beyond_crypto_networks')?beyond_crypto_networks():[];
if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['crypto_action'])){
    if(!$cryptoIntegrationAvailable)$cryptoError='Crypto watch is temporarily unavailable while wallet setup completes.';
    elseif(!bos_verify_csrf($_POST['csrf']??null))$cryptoError='Your session expired. Refresh and try again.';
    else{
        try{
            $action=(string)$_POST['crypto_action'];
            if($action==='add'){
                $network=strtoupper(trim((string)($_POST['network']??'')));$address=trim((string)($_POST['public_address']??''));$label=trim((string)($_POST['label']??''));
                if(!isset($cryptoNetworks[$network]))throw new InvalidArgumentException('Choose a supported network.');
                if(!beyond_crypto_valid_address($network,$address))throw new InvalidArgumentException('Enter a valid public '.$network.' address.');
                $label=substr($label!==''?$label:$cryptoNetworks[$network]['name'].' wallet',0,80);
                $statement=$pdo->prepare('INSERT INTO crypto_watch_accounts(user_id,network,label,public_address,address_hash) VALUES(?,?,?,?,?)');
                $statement->execute([(int)$_SESSION['user_id'],$network,$label,$address,hash('sha256',strtolower($address))]);
                $cryptoMessage='Watch-only wallet added.';
            }elseif($action==='remove'){
                $statement=$pdo->prepare('DELETE FROM crypto_watch_accounts WHERE id=? AND user_id=?');
                $statement->execute([(int)($_POST['account_id']??0),(int)$_SESSION['user_id']]);
                $cryptoMessage='Watch-only wallet removed.';
            }
        }catch(Throwable $exception){$cryptoError=$exception instanceof PDOException?'That public address is already connected.':$exception->getMessage();}
    }
}
if($cryptoIntegrationAvailable){
    try{
        $cryptoStatement=$pdo->prepare('SELECT id,network,label,public_address,created_at FROM crypto_watch_accounts WHERE user_id=? ORDER BY created_at DESC');
        $cryptoStatement->execute([$userId]);$cryptoAccounts=$cryptoStatement->fetchAll(PDO::FETCH_ASSOC);
    }catch(Throwable $exception){
        $cryptoError=$cryptoError?:'Crypto watch is temporarily unavailable while wallet setup completes.';
        error_log('Beyond Wallet crypto accounts: '.$exception->getMessage());
    }
}
$transactions=[];
try{$stmt=$pdo->prepare('SELECT t.* FROM beyond_wallet_transactions t JOIN beyond_wallets w ON w.id=t.wallet_id WHERE w.user_id=? ORDER BY t.created_at DESC LIMIT 50');$stmt->execute([(int)$_SESSION['user_id']]);$transactions=$stmt->fetchAll(PDO::FETCH_ASSOC);}catch(Throwable $e){}
$earned=0.0;$spent=0.0;
$sourceBreakdown = [
    'Beyond TV' => ['icon' => '📺', 'earned' => 0.0, 'count' => 0, 'url' => '/beyond-tv/'],
    'Beyond Games' => ['icon' => '🎮', 'earned' => 0.0, 'count' => 0, 'url' => '/beyond-games/'],
    'Beyond Market' => ['icon' => '🛒', 'earned' => 0.0, 'count' => 0, 'url' => '/beyond-market/'],
    'Daily Breath & Academy' => ['icon' => '📖', 'earned' => 0.0, 'count' => 0, 'url' => '/dailybreath/'],
    'Other Beyond Apps' => ['icon' => '✦', 'earned' => 0.0, 'count' => 0, 'url' => '/beyond-apps/'],
];
foreach($transactions as $item){
    $amount=(float)($item['amount']??0);
    if(($item['type']??'')==='credit') {
        $earned+=abs($amount);
        $slug=strtolower((string)($item['app_slug']??$item['description']??''));
        if (str_contains($slug, 'tv')) {
            $sourceBreakdown['Beyond TV']['earned'] += abs($amount);
            $sourceBreakdown['Beyond TV']['count']++;
        } elseif (str_contains($slug, 'game') || str_contains($slug, 'runner') || str_contains($slug, 'quest') || str_contains($slug, 'hoop')) {
            $sourceBreakdown['Beyond Games']['earned'] += abs($amount);
            $sourceBreakdown['Beyond Games']['count']++;
        } elseif (str_contains($slug, 'market') || str_contains($slug, 'sell') || str_contains($slug, 'order') || str_contains($slug, 'checkout')) {
            $sourceBreakdown['Beyond Market']['earned'] += abs($amount);
            $sourceBreakdown['Beyond Market']['count']++;
        } elseif (str_contains($slug, 'breath') || str_contains($slug, 'academy') || str_contains($slug, 'lesson') || str_contains($slug, 'french')) {
            $sourceBreakdown['Daily Breath & Academy']['earned'] += abs($amount);
            $sourceBreakdown['Daily Breath & Academy']['count']++;
        } else {
            $sourceBreakdown['Other Beyond Apps']['earned'] += abs($amount);
            $sourceBreakdown['Other Beyond Apps']['count']++;
        }
    } else {
        $spent+=abs($amount);
    }
}
$balance=(float)($wallet['balance']??0);
$displayBalance=beyond_format_bits($balance);
$displayEarned=beyond_format_bits($earned);
$displaySpent=beyond_format_bits($spent);
$bitsPerUsd=1000.0;
$usdEstimate=$balance/$bitsPerUsd;
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#171025"><title>Beyond Wallet | Beyond OS</title><link rel="stylesheet" href="../assets/css/admin-v2.css?v=2.4"><style>
.wallet-page{max-width:1180px;margin:auto}.wallet-hero{position:relative;overflow:hidden;display:grid;grid-template-columns:minmax(0,1.2fr) minmax(260px,.8fr);gap:28px;align-items:end;padding:clamp(28px,5vw,54px);background:radial-gradient(circle at 86% 12%,#fd5e9b55,transparent 32%),linear-gradient(135deg,#28205d,#762678 58%,#bd326f);color:#fff}.wallet-hero:after{position:absolute;right:-80px;bottom:-120px;width:330px;height:330px;border:1px solid #ffffff22;border-radius:50%;content:""}.wallet-balance h1{font-size:clamp(52px,8vw,86px);margin:12px 0 7px;letter-spacing:-.065em;line-height:.9}.wallet-balance p{max-width:560px;margin:18px 0 0;color:#f1deee}.balance-mark{font-size:clamp(62px,8vw,102px);font-weight:950;text-align:right;opacity:.28;letter-spacing:-.08em}.metric-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-top:16px}.metric{padding:20px;border:1px solid var(--border);border-radius:18px;background:var(--panel);box-shadow:var(--shadow-soft)}.metric small{display:block;color:var(--muted);font-weight:800;text-transform:uppercase;letter-spacing:.09em}.metric strong{display:block;margin-top:9px;font-size:clamp(21px,3vw,30px)}
.value-card{margin-top:16px}.value-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:18px}.value-heading p{max-width:620px;margin:8px 0 0;color:var(--muted)}.rate-pill{padding:8px 12px;border:1px solid var(--border);border-radius:999px;background:var(--panel2);color:var(--muted);font-size:12px;font-weight:800;white-space:nowrap}.value-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin-top:22px}.value-tile{position:relative;overflow:hidden;padding:22px;border:1px solid var(--border);border-radius:18px;background:var(--panel2)}.value-tile:after{position:absolute;right:-28px;bottom:-42px;width:120px;height:120px;border-radius:50%;background:var(--accent-soft);content:""}.value-tile span,.value-tile strong,.value-tile small{position:relative;z-index:1;display:block}.value-tile span{color:var(--muted);font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.08em}.value-tile strong{margin-top:10px;font-size:clamp(28px,4vw,42px);line-height:1;letter-spacing:-.045em}.value-tile small{margin-top:9px;color:var(--muted)}.conversion-tool{display:grid;grid-template-columns:minmax(0,1fr) auto minmax(0,1fr);gap:14px;align-items:end;margin-top:18px;padding:18px;border:1px solid var(--border);border-radius:18px;background:var(--panel2)}.conversion-tool label{display:grid;gap:7px;color:var(--muted);font-size:12px;font-weight:800}.conversion-result{display:grid;grid-template-columns:1fr 1fr;gap:10px}.conversion-result div{padding:12px 14px;border:1px solid var(--border);border-radius:14px;background:var(--panel)}.conversion-result span,.conversion-result strong{display:block}.conversion-result span{color:var(--muted);font-size:11px}.conversion-result strong{margin-top:3px;font-size:18px}.conversion-arrow{padding-bottom:13px;color:var(--accent);font-size:24px;font-weight:900}.disclaimer{margin:16px 0 0;padding:14px;border-radius:14px;background:var(--accent-soft);color:var(--muted);font-size:12px;line-height:1.5}.activity-card{margin-top:16px}.receipt{display:flex;justify-content:space-between;gap:12px;padding:15px 0;border-bottom:1px solid var(--border)}.receipt:last-child{border-bottom:0}.empty-actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:18px}
.crypto-card{margin-top:16px}.crypto-form{display:grid;grid-template-columns:150px minmax(130px,.5fr) minmax(260px,1.5fr) auto;gap:10px;align-items:end;margin-top:18px}.crypto-form label{display:grid;gap:7px;color:var(--muted);font-size:12px;font-weight:800}.crypto-form input,.crypto-form select{width:100%;padding:13px;border:1px solid var(--border);border-radius:12px;background:var(--panel2);color:var(--text)}.crypto-list{display:grid;gap:12px;margin-top:20px}.crypto-account{display:grid;grid-template-columns:auto minmax(0,1fr) auto auto;gap:14px;align-items:center;padding:17px;border:1px solid var(--border);border-radius:16px;background:var(--panel2)}.crypto-symbol{display:grid;width:45px;height:45px;place-items:center;border-radius:50%;background:var(--accent-soft);font-weight:950}.crypto-address{display:block;overflow:hidden;color:var(--muted);font:12px ui-monospace,monospace;text-overflow:ellipsis;white-space:nowrap}.crypto-live{min-width:130px;text-align:right}.crypto-live strong,.crypto-live small{display:block}.crypto-live small{color:var(--muted)}.crypto-remove{padding:9px;border:0;background:transparent;color:var(--muted);cursor:pointer}.message{margin-top:12px;padding:11px 14px;border-radius:12px;background:rgba(70,200,120,.12)}.message.error{background:rgba(255,80,100,.12)}
.cash-card{margin-top:16px}.cash-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;margin-top:20px}.cash-account{padding:24px;border:1px solid var(--border);border-radius:20px;background:linear-gradient(145deg,var(--panel2),var(--panel))}.cash-account header{display:flex;justify-content:space-between;gap:12px}.cash-account header span{font-weight:900}.cash-account header small{color:var(--muted)}.cash-account strong{display:block;margin-top:18px;font-size:clamp(36px,5vw,54px);letter-spacing:-.05em}.cash-account p{margin:8px 0 0;color:var(--muted)}.ledger-note{display:grid;grid-template-columns:auto 1fr;gap:12px;margin-top:16px;padding:16px;border:1px solid var(--border);border-radius:16px}.ledger-note b{color:var(--accent)}
.bank-card-tile{position:relative;overflow:hidden;padding:24px;border-radius:20px;color:#fff;display:grid;gap:12px}.bank-card-tile.scotia{background:linear-gradient(140deg,#7a0b12,#c8102e 55%,#ec111a)}.bank-card-tile.td{background:linear-gradient(140deg,#003d14,#006c24 55%,#008a00)}.bank-card-tile header{display:flex;justify-content:space-between;align-items:center;gap:10px}.bank-card-tile strong.bal{font-size:clamp(30px,4.5vw,44px);letter-spacing:-.04em;line-height:1}.bank-sync-row{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-top:4px}.bank-sync-row input{padding:10px 12px;border-radius:10px;border:1px solid #ffffff44;background:rgba(0,0,0,.28);color:#fff;width:130px;font-weight:700}.bank-sync-row input::placeholder{color:#ffffffaa}.bank-btn-light{padding:10px 14px;border-radius:10px;border:0;background:#fff;color:#111;font-weight:800;cursor:pointer}.bank-btn-ghost{padding:10px 12px;border-radius:10px;border:1px solid #ffffff55;background:transparent;color:#fff;font-weight:700;cursor:pointer}.kitchen-bridge{margin-top:16px;padding:20px;border:1px solid var(--border);border-radius:18px;background:var(--panel2);display:grid;gap:14px}.kitchen-bridge-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px}.kitchen-bridge-grid label{display:grid;gap:6px;font-size:12px;font-weight:800;color:var(--muted)}.kitchen-bridge-grid input,.kitchen-bridge-grid select{padding:11px;border-radius:10px;border:1px solid var(--border);background:var(--panel);color:var(--text)}
.card-program{margin-top:16px}.card-program-grid{display:grid;grid-template-columns:minmax(260px,.8fr) minmax(0,1.2fr);gap:18px;margin-top:20px}.payment-card{position:relative;overflow:hidden;min-height:220px;padding:25px;border-radius:24px;background:radial-gradient(circle at 85% 12%,#ffffff44,transparent 26%),linear-gradient(145deg,#19263f,#3f2a79 62%,#a73276);color:#fff;box-shadow:0 20px 45px rgba(37,25,79,.24)}.payment-card:after{position:absolute;right:-55px;bottom:-75px;width:210px;height:210px;border:1px solid #ffffff35;border-radius:50%;content:""}.payment-card header,.payment-card footer{position:relative;z-index:1;display:flex;justify-content:space-between;gap:15px}.payment-card strong{position:relative;z-index:1;display:block;margin-top:55px;font:700 25px ui-monospace,monospace;letter-spacing:.12em}.payment-card footer{margin-top:28px;font-size:12px}.card-program-panel{padding:20px;border:1px solid var(--border);border-radius:20px;background:var(--panel2)}.card-program-panel h3{margin-top:0}.card-program-panel form{display:grid;gap:12px}.card-consent{display:grid;grid-template-columns:auto 1fr;gap:10px;align-items:start;color:var(--muted);font-size:13px}.card-actions{display:flex;gap:10px;flex-wrap:wrap}.card-status-list{display:grid;gap:10px;margin:15px 0}.card-status-row{display:flex;justify-content:space-between;gap:12px;padding:12px;border:1px solid var(--border);border-radius:13px;background:var(--panel)}
@media(max-width:850px){.wallet-hero,.card-program-grid{grid-template-columns:1fr}.balance-mark{text-align:left}.metric-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.value-grid{grid-template-columns:1fr}.conversion-tool,.crypto-form{grid-template-columns:1fr}.conversion-arrow{display:none}.crypto-account{grid-template-columns:auto minmax(0,1fr) auto}.crypto-live{grid-column:2;text-align:left}}@media(max-width:560px){.content{padding:16px}.wallet-hero{padding:25px 20px}.metric-grid,.cash-grid{grid-template-columns:1fr}.metric{padding:16px}.receipt{align-items:flex-start;flex-direction:column}.value-heading{flex-direction:column}.conversion-result{grid-template-columns:1fr}}
</style></head><body><main class="content wallet-page">
<section class="card wallet-hero"><div class="wallet-balance"><span class="badge">BEYOND BITS</span><h1><?=$displayBalance?> <?=e((string)($wallet['currency']??'BITS'))?></h1><p>Your reward balance follows your Beyond ID across every connected app. Earn 100 bit$ for each completed lesson and 500 bit$ for each completed module.</p></div><div class="balance-mark">bit$</div></section>
<section class="metric-grid" aria-label="Wallet summary"><article class="metric"><small>Available</small><strong><?=$displayBalance?> bit$</strong></article><article class="metric"><small>Lifetime earned</small><strong><?=$displayEarned?> bit$</strong></article><article class="metric"><small>Lifetime spent</small><strong><?=$displaySpent?> bit$</strong></article><article class="metric"><small>Transactions</small><strong><?=count($transactions)?></strong></article></section>
<section class="card value-card"><div class="value-heading"><div><span class="badge">ECOSYSTEM REWARDS</span><h2>bit$ Earned Across Beyond Apps</h2><p>A unified breakdown of bit$ earned across Beyond TV, Beyond Games, Beyond Market, and Daily Breath Academy.</p></div><span class="rate-pill">Centralized Ecosystem Wallet</span></div><div class="value-grid" aria-label="Ecosystem bit$ rewards breakdown"><?php foreach ($sourceBreakdown as $appName => $appData): ?><article class="value-tile"><span><?= $appData['icon'] ?> <?= e($appName) ?></span><strong><?= beyond_format_bits($appData['earned']) ?> bit$</strong><small><?= (int)$appData['count'] ?> transaction<?= $appData['count'] === 1 ? '' : 's' ?> · <a href="<?= e($appData['url']) ?>" style="color:var(--accent);text-decoration:none;">Open App →</a></small></article><?php endforeach; ?></div></section>
<section class="card value-card"><div class="value-heading"><div><span class="badge">VALUE COMPARISON</span><h2>Your bit$ in USD and CAD</h2><p>See the estimated purchasing value of your Beyond balance in both currencies.</p></div><span class="rate-pill">1,000 bit$ = US$1.00</span></div><div class="value-grid" aria-label="bit$ value comparison"><article class="value-tile"><span>Beyond balance</span><strong><?=$displayBalance?> bit$</strong><small>Your available rewards</small></article><article class="value-tile"><span>USD estimate</span><strong><?=number_format($usdEstimate,2)?> USD</strong><small>At the Beyond reference rate</small></article><article class="value-tile"><span>CAD estimate</span><strong id="balanceCad">Loading…</strong><small id="cadRate">Checking today’s USD/CAD rate</small></article></div><div class="conversion-tool"><label for="bitsToCompare">Compare another bit$ amount<input id="bitsToCompare" type="number" min="0" step="50" inputmode="numeric" value="<?=e((string)(ceil($balance / 50) * 50))?>"></label><span class="conversion-arrow" aria-hidden="true">→</span><div class="conversion-result" aria-live="polite"><div><span>USD</span><strong id="compareUsd">—</strong></div><div><span>CAD</span><strong id="compareCad">—</strong></div></div></div><p class="disclaimer">This is a reference comparison for purchases inside Beyond OS. bit$ are closed-loop ecosystem rewards—not cryptocurrency, legal tender, or a cash balance—and have no guaranteed cash-out value.</p></section>
<section class="card cash-card" id="banks"><div class="value-heading"><div><span class="badge">CANADIAN BANK SYNC</span><h2>Scotiabank &amp; TD Canada Trust Balances</h2><p>Sync your Scotiabank (Inst. 002) and TD Canada Trust (Inst. 004) available balances and connect them directly to power budget groceries in Beyond Kitchen.</p></div><form method="post" style="margin:0"><input type="hidden" name="csrf" value="<?=e(bos_csrf_token())?>"><input type="hidden" name="bank_action" value="sync_all"><button class="btn btn-secondary" type="submit">↻ Sync All Banks</button></form></div><?php if($bankMessage):?><p class="message"><?=e($bankMessage)?></p><?php endif;?><?php if($bankError):?><p class="message error"><?=e($bankError)?></p><?php endif;?><div class="cash-grid"><?php foreach($bankAccounts as $bAcc):$isTd=($bAcc['institution']??'')==='td';$isConn=!empty($bAcc['connected']);?><article class="bank-card-tile <?=$isTd?'td':'scotia'?>"><header><span><?=e((string)$bAcc['institution_name'])?> · Inst #<?=e((string)$bAcc['institution_number'])?></span><small><?=$isConn?'Synced · '.e((string)$bAcc['masked_number']):'Ready to sync'?></small></header><div><small style="opacity:.86;font-weight:700"><?=e((string)$bAcc['account_name'])?></small><strong class="bal" style="display:block;margin-top:6px">$<?=number_format((float)($bAcc['available_balance']??0),2)?> <?=e((string)$bAcc['currency'])?></strong><?php if($isConn&&!empty($bAcc['last_synced_at'])):?><small style="opacity:.8">Last synced <?=e((string)$bAcc['last_synced_at'])?></small><?php else:?><small style="opacity:.8">Enter available balance to sync with Beyond Pay &amp; Kitchen</small><?php endif;?></div><div class="bank-sync-row"><form method="post" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center"><input type="hidden" name="csrf" value="<?=e(bos_csrf_token())?>"><input type="hidden" name="bank_action" value="connect"><input type="hidden" name="institution" value="<?=e((string)$bAcc['institution'])?>"><input name="available_balance" type="number" min="0" step="0.01" inputmode="decimal" value="<?=$isConn?e(number_format((float)$bAcc['available_balance'],2,'.','')):''?>" placeholder="Balance (CAD)" required><input name="last_four" maxlength="4" style="width:86px" placeholder="Last 4"><button class="bank-btn-light" type="submit"><?=$isConn?'Update & Sync':'Connect & Sync'?></button></form><?php if($isConn):?><form method="post"><input type="hidden" name="csrf" value="<?=e(bos_csrf_token())?>"><input type="hidden" name="bank_action" value="disconnect"><input type="hidden" name="institution" value="<?=e((string)$bAcc['institution'])?>"><button class="bank-btn-ghost" type="submit">Unlink</button></form><?php endif;?></div></article><?php endforeach;?></div><?php if($groceryBudget):?><div class="kitchen-bridge"><div class="value-heading" style="align-items:center"><div><span class="badge">CONNECTED TO BEYOND KITCHEN</span><h3 style="margin:6px 0 4px">Pay-Period Grocery Budget: $<?=number_format((float)$groceryBudget['pay_period_budget'],2)?> <?=e((string)$groceryBudget['currency'])?> (<?=e(ucfirst((string)$groceryBudget['pay_cycle']))?> · ≈ $<?=number_format((float)$groceryBudget['meal_budget'],2)?>/meal)</h3><p style="margin:0">Combined Scotiabank + TD balance: <strong>$<?=number_format((float)$groceryBudget['combined_bank_balance'],2)?> <?=e((string)$groceryBudget['currency'])?></strong> · Balance remaining after groceries: <strong>$<?=number_format((float)$groceryBudget['balance_after_groceries'],2)?> <?=e((string)$groceryBudget['currency'])?></strong></p></div><a class="btn" href="/beyond-kitchen/#budget">Make Budget Groceries in Kitchen →</a></div><form method="post"><input type="hidden" name="csrf" value="<?=e(bos_csrf_token())?>"><input type="hidden" name="bank_action" value="save_budget"><div class="kitchen-bridge-grid"><label>Funding Source<select name="source_mode"><?php foreach(['combined'=>'Scotiabank + TD Combined','scotiabank'=>'Scotiabank Only','td'=>'TD Canada Trust Only','fixed'=>'Fixed Manual Cap'] as $sKey=>$sLbl):?><option value="<?=e($sKey)?>"<?=($groceryBudget['source_mode']??'')===$sKey?' selected':''?>><?=e($sLbl)?></option><?php endforeach;?></select></label><label>Pay Cycle<select name="pay_cycle"><?php foreach(['biweekly'=>'Biweekly (14 days)','weekly'=>'Weekly (7 days)','single'=>'Single Meal'] as $cKey=>$cLbl):?><option value="<?=e($cKey)?>"<?=($groceryBudget['pay_cycle']??'')===$cKey?' selected':''?>><?=e($cLbl)?></option><?php endforeach;?></select></label><label>Bank Allocation %<input type="number" name="allocation_percent" min="2" max="80" step="1" value="<?=e((string)$groceryBudget['allocation_percent'])?>"></label><label>Grocery Budget ($ CAD)<input type="number" name="pay_period_budget" min="10" max="5000" step="1" value="<?=e((string)$groceryBudget['pay_period_budget'])?>"></label></div><div style="display:flex;gap:14px;align-items:center;flex-wrap:wrap;margin-top:12px"><label style="display:flex;gap:8px;align-items:center;font-size:13px;color:var(--muted)"><input type="checkbox" name="auto_sync_from_banks" value="1"<?=!empty($groceryBudget['auto_sync_from_banks'])?' checked':''?>> Auto-calculate grocery budget from synced Scotiabank &amp; TD balance</label><button class="btn btn-secondary" type="submit">Save Kitchen Budget</button></div></form></div><?php endif;?></section>
<section class="card cash-card"><div class="value-heading"><div><span class="badge">BEYOND CASH</span><h2>Provider-backed money</h2><p>CAD and USD funds will live here after a regulated wallet provider is activated. This balance is entirely separate from bit$ Rewards.</p></div><span class="rate-pill">Provider onboarding pending</span></div><?php if($cashError):?><p class="message error"><?=e($cashError)?></p><?php endif;?><div class="cash-grid"><?php foreach(['CAD','USD'] as $currency):$account=$cashAccounts[$currency]??[];?><article class="cash-account"><header><span><?=e($currency)?> balance</span><small><?=($account['status']??'pending_provider')==='active'?'Available':'Not activated'?></small></header><strong><?=number_format((float)($account['available_balance']??0),2)?> <?=e($currency)?></strong><p><?=number_format((float)($account['pending_balance']??0),2)?> pending</p></article><?php endforeach;?></div><div class="ledger-note"><b>Two-ledger protection</b><span>Only reconciled provider funds may enter Beyond Cash. Learning rewards remain in bit$ and can never increase a cash balance.</span></div></section>
<?php $mq=$cardProgram['config'];$cardCustomer=$cardProgram['customer'];$issuedCards=$cardProgram['cards'];$displayCard=$issuedCards[0]??null;?>
<section class="card card-program"><div class="value-heading"><div><span class="badge">BEYOND CARD</span><h2>Peoples-ready card program</h2><p>Marqeta powers the card API. Peoples Trust is the planned Canadian issuer and BIN sponsor, subject to separate approval and production onboarding.</p></div><span class="rate-pill"><?=e($mq['environment']==='sandbox'?'Marqeta sandbox':($mq['environment']==='production'?'Production':'Setup required'))?></span></div>
<?php if($cardMessage):?><p class="message"><?=e($cardMessage)?></p><?php endif;?><?php if($cardError):?><p class="message error"><?=e($cardError)?></p><?php endif;?>
<div class="card-program-grid"><article class="payment-card"><header><span>BEYOND</span><span><?=e($mq['environment']==='production'?'PREPAID':'SANDBOX')?></span></header><strong>•••• •••• •••• <?=e((string)($displayCard['last_four']??'----'))?></strong><footer><span><?=e($displayCard?'MARQETA · '.strtoupper((string)$displayCard['state']):'TEST CARD NOT ISSUED')?></span><span><?=e($mq['environment']==='production'?'ISSUER SUBJECT TO AGREEMENT':'NOT REAL MONEY')?></span></footer></article>
<div class="card-program-panel">
<?php if(!$mq['configured']):?>
<h3>Finish secure server setup</h3><p class="muted">The integration is installed but disabled. Add the sandbox application token and secret admin access token as server environment variables. The default sandbox card product can be discovered automatically.</p>
<?php elseif(!$cardCustomer):?>
<h3>Connect your sandbox cardholder</h3><p class="muted">This creates a test-only Marqeta cardholder. It does not open a bank account or establish a Peoples Trust card.</p><form method="post"><input type="hidden" name="csrf" value="<?=e(bos_csrf_token())?>"><input type="hidden" name="card_action" value="enroll"><label class="card-consent"><input type="checkbox" name="card_consent" value="1" required><span>I understand this is a Marqeta sandbox simulation with no real funds or production card.</span></label><button class="btn" type="submit">Connect sandbox cardholder</button></form>
<?php else:?>
<h3>Cardholder connected</h3><div class="card-status-list"><div class="card-status-row"><span>Cardholder</span><strong><?=e(strtoupper((string)$cardCustomer['provider_status']))?></strong></div><div class="card-status-row"><span>Processor</span><strong>Marqeta</strong></div><div class="card-status-row"><span>Production issuer</span><strong>Peoples Trust · pending</strong></div><?php if($displayCard):?><div class="card-status-row"><span>Card fulfillment</span><strong><?=e((string)($displayCard['fulfillment_status']?:'Pending'))?></strong></div><?php endif;?></div><div class="card-actions"><?php if(!$displayCard&&strtoupper((string)$cardCustomer['provider_status'])==='ACTIVE'):?><form method="post"><input type="hidden" name="csrf" value="<?=e(bos_csrf_token())?>"><input type="hidden" name="card_action" value="issue"><button class="btn" type="submit">Issue test card</button></form><?php endif;?><form method="post"><input type="hidden" name="csrf" value="<?=e(bos_csrf_token())?>"><input type="hidden" name="card_action" value="sync"><button class="btn btn-secondary" type="submit">Sync status</button></form></div>
<?php endif;?></div></div><p class="disclaimer">Card webhooks cannot credit bit$ or Beyond Cash. Production funding, KYC/AML, safeguarding, reconciliation, disputes and cardholder agreements remain disabled until provider contracts are complete.</p></section>
<section class="card crypto-card"><div class="value-heading"><div><span class="badge">CRYPTO PORTFOLIO</span><h2>Watch your on-chain balances</h2><p>Connect public wallet addresses to view BTC, ETH, and SOL. After provider activation, completed crypto conversions will settle into Beyond Cash—not bit$ Rewards.</p></div><span class="rate-pill">Watch-only</span></div><?php if($cryptoMessage):?><p class="message"><?=e($cryptoMessage)?></p><?php endif;?><?php if($cryptoError):?><p class="message error"><?=e($cryptoError)?></p><?php endif;?><form class="crypto-form" method="post"><input type="hidden" name="csrf" value="<?=e(bos_csrf_token())?>"><input type="hidden" name="crypto_action" value="add"><label>Network<select name="network"><?php foreach($cryptoNetworks as $code=>$details):?><option value="<?=e($code)?>"><?=e($details['name'])?> (<?=e($code)?>)</option><?php endforeach;?></select></label><label>Wallet label<input name="label" maxlength="80" placeholder="My wallet"></label><label>Public address<input name="public_address" maxlength="128" autocomplete="off" spellcheck="false" required placeholder="Paste a public address only"></label><button class="btn" type="submit">Add wallet</button></form><p class="disclaimer"><strong>Never enter a seed phrase or private key.</strong> Beyond Wallet stores public addresses only. It cannot move, recover, or protect cryptocurrency. Balance requests reveal the public address to the configured blockchain data provider.</p><div class="crypto-list"><?php if(!$cryptoAccounts):?><p class="muted">No crypto wallets connected yet.</p><?php endif;?><?php foreach($cryptoAccounts as $account):?><article class="crypto-account" data-crypto-account="<?=intval($account['id'])?>" data-network="<?=e($account['network'])?>"><span class="crypto-symbol"><?=e($account['network'])?></span><div><strong><?=e($account['label'])?></strong><span class="crypto-address" title="<?=e($account['public_address'])?>"><?=e($account['public_address'])?></span></div><div class="crypto-live" aria-live="polite"><strong>Loading…</strong><small>Live balance</small></div><form method="post"><input type="hidden" name="csrf" value="<?=e(bos_csrf_token())?>"><input type="hidden" name="crypto_action" value="remove"><input type="hidden" name="account_id" value="<?=intval($account['id'])?>"><button class="crypto-remove" type="submit" aria-label="Remove <?=e($account['label'])?>">Remove</button></form></article><?php endforeach;?></div></section>
<section class="card activity-card"><div class="card-heading"><h2>Wallet activity</h2><span class="badge"><?=count($transactions)?> entries</span></div><?php if(!$transactions):?><p class="muted">No wallet activity yet. Complete your profile to earn your first 100 bit$.</p><div class="empty-actions"><a class="btn" href="profile.php">Complete profile</a><a class="btn btn-secondary" href="/beyond-apps/">Explore earning apps</a></div><?php endif;?><?php foreach($transactions as $item):?><div class="receipt"><span><?=e((string)($item['description']?:$item['app_slug']))?><br><small class="muted"><?=e((string)$item['created_at'])?></small></span><strong><?=$item['type']==='credit'?'+':'−'?><?=beyond_format_bits(abs((float)$item['amount']))?> bit$</strong></div><?php endforeach;?></section>
<?php if (in_array(strtolower((string)($_SESSION['role'] ?? '')), ['admin', 'super_admin'], true)): ?>
<section class="card value-card" aria-labelledby="rewards-title">
  <div class="value-heading">
    <div><h2 id="rewards-title">Rewards Center</h2><p>Preview the first BIT$ reward before opening redemptions.</p></div>
  </div>
  <div class="value-grid">
    <article class="value-tile">
      <span>Draft reward</span>
      <strong>BIT OS Core Hoodie</strong>
      <p>Black pullover with the icy-blue BIT atom and keyhole.</p>
      <small>Confirm the sample, delivered cost, sizes, and BIT$ price before enabling this reward.</small>
    </article>
  </div>
</section>
<?php endif; ?>
</main><script>
(()=>{const bits=document.getElementById('bitsToCompare'),usd=document.getElementById('compareUsd'),cad=document.getElementById('compareCad'),balanceCad=document.getElementById('balanceCad'),cadRate=document.getElementById('cadRate');const balance=<?=json_encode($balance)?>,bitsPerUsd=<?=json_encode($bitsPerUsd)?>;let usdCad=1.37;const money=(n,c)=>new Intl.NumberFormat('en-CA',{style:'currency',currency:c,minimumFractionDigits:2,maximumFractionDigits:2}).format(n);function render(){const amount=Math.max(0,Number(bits.value)||0),usdValue=amount/bitsPerUsd;usd.textContent=money(usdValue,'USD');cad.textContent=money(usdValue*usdCad,'CAD');balanceCad.textContent=money((balance/bitsPerUsd)*usdCad,'CAD')}async function loadRate(){try{const response=await fetch('https://open.er-api.com/v6/latest/USD',{cache:'no-store'});if(!response.ok)throw Error('Exchange rate unavailable');const data=await response.json(),rate=Number(data.rates&&data.rates.CAD);if(!Number.isFinite(rate)||rate<=0)throw Error('Invalid exchange rate');usdCad=rate;cadRate.textContent='Using today’s USD/CAD market rate'}catch(error){cadRate.textContent='Using an indicative USD/CAD rate'}render()}bits.addEventListener('input',render);render();loadRate()})();
document.querySelectorAll('[data-crypto-account]').forEach(async card=>{const output=card.querySelector('.crypto-live strong'),network=card.dataset.network;try{const response=await fetch(`crypto-balance.php?id=${encodeURIComponent(card.dataset.cryptoAccount)}`,{cache:'no-store'}),data=await response.json();if(!response.ok||!data.ok)throw Error(data.error||'Unavailable');output.textContent=new Intl.NumberFormat('en-US',{maximumFractionDigits:8}).format(data.balance)+' '+network}catch(error){output.textContent='Unavailable'}});
</script><?php require __DIR__ . '/../includes/dashboard-footer.php'; ?><script src="/assets/js/visitor-analytics.js" defer></script></body></html>
