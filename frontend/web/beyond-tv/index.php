<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/ecosystem.php';
require_once __DIR__ . '/includes/classic-schedule.php';
require_once __DIR__ . '/includes/beyond-cartoons-schedule.php';
require_once __DIR__ . '/includes/eight-channel-guide.php';
require_once __DIR__ . '/includes/public-channel-catalog.php';
if (!empty($_SESSION['user_id'])) { beyond_track_app('Beyond TV'); }
$signedIn = !empty($_SESSION['user_id']);
$tvHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
$tvBase = str_starts_with($tvHost, 'tv.') ? '/' : '/beyond-tv/';
$channels = json_decode((string)file_get_contents(__DIR__ . '/data/channels.json'), true) ?: [];
$featuredChannels = json_decode((string)@file_get_contents(__DIR__.'/data/featured-channels.json'), true) ?: [];
$release = json_decode((string)@file_get_contents(__DIR__.'/data/release.json'), true) ?: [];
$releaseVersion = (string)($release['web']['version'] ?? $release['version'] ?? '1.0');
$releaseBuild = (int)($release['web']['build'] ?? $release['build'] ?? 2001);
$nativeReleaseVersion = (string)($release['version'] ?? '1.0');
$demoChannels = beyond_tv_public_channels($channels, $featuredChannels);
$demoChannelCount = count($demoChannels);
$channelPanelArt = [
    'beyond-after-dark' => ['channel-backgrounds-sprite.webp', '0% 0%'],
    'beyond-cartoons' => ['channel-backgrounds-sprite-v2.webp', '0% 0%'],
    'yugioh-tv' => ['channel-backgrounds-sprite.webp', '33.333% 0%'],
    'classic-cinema' => ['channel-backgrounds-sprite.webp', '33.333% 100%'],
    'beyond-comedy' => ['channel-backgrounds-sprite-v2.webp', '66.666% 0%'],
    'beyond-family' => ['channel-backgrounds-sprite-v2.webp', '100% 0%'],
    'classic-cartoon-theater' => ['channel-backgrounds-sprite-v2.webp', '33.333% 0%'],
    'bubble-guppies' => ['channel-backgrounds-sprite-v2.webp', '100% 100%'],
    'preschool-francais' => ['channel-backgrounds-sprite.webp', '66.666% 0%'],
    'space-tv' => ['channel-backgrounds-sprite.webp', '100% 0%'],
    'beyond-ancient' => ['channel-backgrounds-sprite.webp', '0% 100%'],
    'beyond-french' => ['channel-backgrounds-sprite.webp', '66.666% 100%'],
    'beyond-health' => ['channel-backgrounds-sprite.webp', '100% 100%'],
    'mrbeast-tv' => ['channel-backgrounds-sprite-v2.webp', '33.333% 100%'],
    'daily-breath-torah' => ['channel-backgrounds-sprite-v2.webp', '33.333% 100%'],
    'daily-breath-quran' => ['channel-backgrounds-sprite-v2.webp', '33.333% 100%'],
    'redbull-tv' => ['channel-backgrounds-sprite-v2.webp', '66.666% 100%'],
    'beyond-mystery' => ['channel-backgrounds-sprite-v2.webp', '0% 100%'],
    'beyond-retro-cartoons' => ['channel-backgrounds-sprite-v2.webp', '33.333% 0%'],
    'global-news' => ['channel-backgrounds-sprite-v2.webp', '0% 0%'],
];
$classic = null; $cartoons = null; $afterDark = null;
foreach ($channels as $channel) {
    if (in_array($channel['slug'] ?? '', ['beyond-retro-cartoons', 'classic-cartoon-theater'], true)) $classic = $channel;
    if (($channel['slug'] ?? '') === 'beyond-cartoons') $cartoons = $channel;
    if (($channel['slug'] ?? '') === 'beyond-after-dark') $afterDark = $channel;
}
$classic ??= ['slug'=>'beyond-retro-cartoons','name'=>'Beyond Retro Cartoons','stream_endpoint'=>'/beyond-tv/api/classic-live.php','icon'=>'🦇'];
$cartoons ??= ['slug'=>'beyond-cartoons','name'=>'Beyond Cartoons','icon'=>'📺'];
$classicState = beyond_classic_schedule_state();
$cartoonState = beyond_cartoons_schedule_state();
$slots = range(0, 22, 2);
$guideChannels = beyond_tv_eight_channel_guide($classicState, $cartoonState);
$currentHour = (int)(new DateTimeImmutable('now', new DateTimeZone('America/Vancouver')))->format('G');
$afterDarkGuide = null;
foreach ($guideChannels as $guideChannel) {
    if (($guideChannel['slug'] ?? '') === 'beyond-after-dark') { $afterDarkGuide = $guideChannel; break; }
}
$afterDarkRows = $afterDarkGuide['rows'] ?? [];
$current = beyond_tv_guide_block($afterDarkRows, $currentHour);
$currentIndex = 0;
foreach ($afterDarkRows as $index => $row) {
    if ($currentHour >= (int)($row['start'] ?? 0) && $currentHour < (int)($row['end'] ?? 0)) { $currentIndex = $index; break; }
}
$next = $afterDarkRows ? $afterDarkRows[($currentIndex + 1) % count($afterDarkRows)] : ['title'=>'Next supernatural story'];
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="theme-color" content="#070914"><meta name="application-name" content="Beyond TV"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-title" content="Beyond TV"><link rel="manifest" href="/beyond-tv/manifest.webmanifest"><script>(function(){try{const t=localStorage.getItem('beyond-tv-theme');document.documentElement.dataset.tvTheme=['dark','light','sunset'].includes(t)?t:'dark';}catch(e){document.documentElement.dataset.tvTheme='dark';}})();</script><title>Beyond TV | <?=$demoChannelCount?> Free Channels</title><meta name="description" content="Watch <?=$demoChannelCount?> free Beyond TV channels on the web. Beyond TV for iPhone includes a 365-day free trial, with Android coming soon."><link rel="canonical" href="https://beyondimagination.co.technology/beyond-tv/"><meta property="og:site_name" content="Beyond TV"><meta property="og:type" content="video.other"><meta property="og:title" content="Beyond TV | <?=$demoChannelCount?> Free Channels"><meta property="og:description" content="Watch <?=$demoChannelCount?> free Beyond TV channels on the web. Beyond TV for iPhone includes a 365-day free trial, with Android coming soon."><meta property="og:url" content="https://beyondimagination.co.technology/beyond-tv/"><meta property="og:image" content="https://beyondimagination.co.technology/beyond-tv/assets/img/beyond-tv-promo.webp"><meta name="twitter:card" content="summary_large_image"><meta name="twitter:site" content="@beyondimaginationtech"><meta name="twitter:title" content="Beyond TV | <?=$demoChannelCount?> Free Channels"><meta name="twitter:description" content="Watch <?=$demoChannelCount?> free Beyond TV channels on the web. Beyond TV for iPhone includes a 365-day free trial, with Android coming soon."><meta name="twitter:image" content="https://beyondimagination.co.technology/beyond-tv/assets/img/beyond-tv-promo.webp"><script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "BroadcastService",
  "name": "Beyond TV",
  "url": "https://beyondimagination.co.technology/beyond-tv/",
  "description": "Stream 20+ free channels on Beyond TV, including Beyond Retro Cartoons, Classic Cinema, Global News, and Space TV.",
  "provider": {
    "@type": "Organization",
    "name": "Beyond Imagination Technology",
    "url": "https://beyondimagination.co.technology/"
  }
}
</script><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet"><link rel="stylesheet" href="/assets/css/beyond-splash.css?v=20260802-1"><script src="/assets/js/beyond-splash.js?v=20260818-2" defer></script><link rel="stylesheet" href="/beyond-tv/assets/css/app.css?v=3.1.0"><link rel="stylesheet" href="/assets/css/bit-3d-glass.css?v=20261022-1">
<style>
/* Base Layout & Components */
:root{color-scheme:dark}
.btv{min-height:100vh;color:#fff;font-family:Inter,system-ui,sans-serif;position:relative}
.btv:before{content:"";position:fixed;inset:0;z-index:-1;pointer-events:none}
.btv-nav{position:sticky;top:0;z-index:60;display:flex;align-items:center;justify-content:space-between;gap:16px;min-height:72px;padding:10px clamp(16px,4vw,54px);backdrop-filter:blur(20px);-webkit-backdrop-filter:blur(20px);border-bottom:1px solid rgba(255,255,255,.1);transition:background .2s,border-color .2s}
.btv-brand{display:flex;align-items:center;gap:11px;font-size:1.2rem;font-weight:900;letter-spacing:-.04em;text-decoration:none}
.btv-brand img{width:44px;height:44px;border-radius:13px;object-fit:cover;box-shadow:0 8px 24px rgba(0,0,0,.3)}
.btv-brand em{font-style:normal}
.btv-primary-nav{position:absolute;left:50%;display:flex;gap:7px;transform:translateX(-50%)}
.btv-primary-nav a{padding:10px 15px;border-radius:999px;font-size:.86rem;font-weight:800;text-decoration:none;transition:.18s}
.btv-actions{display:flex;align-items:center;gap:9px}
.btv-btn,.btv-theme-toggle{display:inline-flex;align-items:center;justify-content:center;min-height:43px;padding:0 16px;border-radius:999px;border:1px solid rgba(255,255,255,.16);background:rgba(255,255,255,.08);color:#fff;font-weight:850;text-decoration:none;cursor:pointer;transition:.18s}
.btv-btn.primary{background:linear-gradient(135deg,#7659ef,#b246d8);border-color:transparent;color:#fff;box-shadow:0 10px 32px rgba(118,89,239,.32)}
.btv-home-btn{display:none}
.btv-shell{width:min(1440px,calc(100% - 28px));margin:auto}
.btv-release-banner{display:flex;align-items:center;justify-content:space-between;gap:14px;margin-top:18px;padding:11px 18px;border-radius:999px;font-size:.75rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase}
.hero{padding:44px 0 10px}
.hero-title{display:flex;align-items:center;justify-content:space-between;gap:20px;margin-bottom:20px}
.hero-title>div{max-width:820px}
.hero-title h1{margin:4px 0;font-size:clamp(2.8rem,6vw,5.6rem);letter-spacing:-.065em;line-height:.95}
.hero-title p{max-width:660px;margin:10px 0 0;line-height:1.6}
.eyebrow{font-size:.74rem;font-weight:900;letter-spacing:.14em;text-transform:uppercase}
.live-chip{display:inline-flex;gap:8px;align-items:center;padding:9px 14px;border-radius:999px;font-size:.75rem;font-weight:900}
.live-chip:before{content:"";width:8px;height:8px;border-radius:50%;background:#ff4343;box-shadow:0 0 0 5px rgba(255,67,67,.18)}
.mega-player{position:relative;width:100%;aspect-ratio:16/9;max-height:78vh;background:#000;border-radius:28px;overflow:hidden;border:1px solid rgba(255,255,255,.13);box-shadow:0 38px 110px rgba(0,0,0,.6)}
.mega-player video,.mega-player iframe{position:absolute;inset:0;width:100%;height:100%;border:0;object-fit:contain;background:#000}
.mega-player .player-loading,.mega-player .player-fallback{position:absolute;inset:0;display:grid;place-items:center;background:#070914;text-align:center;padding:24px}
.mega-player .player-fallback[hidden],.mega-player .player-loading[hidden],.mega-player iframe[hidden]{display:none}
.unmute-hint{position:absolute;left:14px;bottom:14px;z-index:3;border:0;border-radius:999px;padding:11px 14px;background:rgba(0,0,0,.72);color:#fff;font-weight:850}
.now-strip{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(280px,.5fr);gap:14px;margin-top:14px}
.now-panel,.next-panel{padding:18px 20px;border-radius:20px;backdrop-filter:blur(16px);-webkit-backdrop-filter:blur(16px);transition:.2s}
.now-panel small,.next-panel small{display:block;font-weight:900;letter-spacing:.1em;margin-bottom:4px}
.now-panel strong,.next-panel strong{display:block;font-size:clamp(1.15rem,2vw,1.55rem);margin:5px 0}
.channel-picker{padding:64px 0 18px}
.section-head{display:flex;align-items:end;justify-content:space-between;gap:16px;margin-bottom:22px}
.section-head h2{margin:4px 0;font-size:clamp(2rem,4vw,3.4rem);letter-spacing:-.045em}
.channel-cards{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px}
.channel-card-new{position:relative;display:flex;min-height:280px;align-items:flex-end;padding:24px;border-radius:24px;overflow:hidden;color:#fff;text-decoration:none;border:1px solid rgba(255,255,255,.14);box-shadow:0 20px 55px rgba(0,0,0,.35);transition:.22s ease}
.channel-card-new:first-child{grid-column:span 2}
.channel-card-new:hover{transform:translateY(-6px) scale(1.01);box-shadow:0 28px 70px rgba(0,0,0,.5)}
.channel-card-new:before{content:"";position:absolute;inset:0;background:linear-gradient(180deg,rgba(15,7,20,.03) 18%,rgba(15,7,20,.94) 96%)}
.channel-card-new>*{position:relative}
.channel-card-new small{display:block;margin-bottom:8px;font-size:.68rem;font-weight:900;letter-spacing:.12em}
.channel-card-new h3{font-size:clamp(1.4rem,2.3vw,2rem);margin:0 0 7px;letter-spacing:-.04em}
.channel-card-new p{display:-webkit-box;max-width:520px;overflow:hidden;-webkit-box-orient:vertical;-webkit-line-clamp:2;font-size:.88rem;line-height:1.5;margin:0}
.channel-num,.channel-live{top:16px}
.channel-num{position:absolute;left:16px;padding:7px 11px;border-radius:999px;background:rgba(14,8,19,.76);border:1px solid rgba(255,255,255,.14);font-size:.72rem;font-weight:900}
.channel-live{position:absolute;right:16px;padding:7px 11px;border-radius:999px;background:rgba(14,8,19,.76);font-size:.72rem;font-weight:900}
.guide-wrap{padding:70px 0 64px}
.epg{overflow-x:auto;overscroll-behavior-inline:contain;border-radius:24px;box-shadow:0 24px 65px rgba(0,0,0,.35)}
.epg-grid{display:grid;grid-template-columns:220px repeat(12,minmax(180px,1fr));min-width:2380px}
.epg-cell{min-height:96px;padding:14px;border-right:1px solid rgba(255,255,255,.08);border-bottom:1px solid rgba(255,255,255,.08);text-decoration:none}
.epg-time{min-height:48px;font-size:.78rem;font-weight:900;display:flex;align-items:center}
.epg-channel{position:sticky;left:0;z-index:3;display:flex;align-items:center;gap:12px}
.epg-channel strong{display:block;font-size:.9rem}
.epg-channel small{display:block;margin-top:4px;font-size:.75rem}
.epg-program{position:relative}
.epg-program strong{display:block;font-size:.95rem;line-height:1.3}
.epg-program small{display:block;margin-top:7px;line-height:1.35;font-size:.75rem}
.epg-program.current:after{content:"NOW";position:absolute;right:9px;top:9px;padding:4px 7px;border-radius:5px;font-size:.62rem;font-weight:900}
.epg-corner{position:sticky;left:0;z-index:4}
.on-now-guide{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}
.on-now-card{position:relative;min-width:0;min-height:154px;overflow:hidden;padding:18px;border-radius:20px;text-decoration:none;transition:.22s ease}
.on-now-card:hover,.on-now-card:focus-visible{transform:translateY(-4px)}
.on-now-channel{display:flex;align-items:center;justify-content:space-between;gap:10px;font-size:.68rem;font-weight:900;letter-spacing:.09em;text-transform:uppercase}
.on-now-channel i{width:7px;height:7px;flex:0 0 7px;border-radius:50%;background:#ff4f67;box-shadow:0 0 0 4px rgba(255,79,103,.16)}
.on-now-card strong{display:block;margin:20px 0 7px;overflow:hidden;font-size:1.02rem;text-overflow:ellipsis;white-space:nowrap}
.on-now-card small{display:-webkit-box;overflow:hidden;-webkit-box-orient:vertical;-webkit-line-clamp:2;line-height:1.45;font-size:.82rem}
.on-now-card b{display:block;margin-top:13px;font-size:.72rem}
.supporter{position:relative;overflow:hidden;margin-top:34px;padding:clamp(28px,5vw,64px);border-radius:28px}
.supporter>*{position:relative}
.supporter-intro{display:grid;grid-template-columns:minmax(0,1.15fr) minmax(260px,.85fr);gap:32px;align-items:end}
.supporter-badge{display:inline-flex;align-items:center;gap:8px;margin-bottom:15px;padding:7px 12px;border-radius:999px;font-size:.68rem;font-weight:950;letter-spacing:.12em}
.supporter h2{max-width:760px;margin:0;font-size:clamp(2.2rem,5vw,4.8rem);line-height:.94;letter-spacing:-.06em}
.supporter h2 em{font-style:normal}
.supporter-lead{max-width:560px;margin:0;font-size:clamp(.95rem,1.6vw,1.12rem);line-height:1.65}
.supporter-after{margin:28px 0 -18px;font-size:.75rem;font-weight:900;letter-spacing:.08em;text-transform:uppercase}
.supporter-prices{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-top:34px}
.supporter-price{display:grid;gap:5px;min-height:134px;padding:20px;border-radius:19px;backdrop-filter:blur(16px)}
.supporter-price small{font-size:.7rem;font-weight:900;letter-spacing:.1em}
.supporter-price strong{font-size:clamp(1.8rem,4vw,2.65rem);letter-spacing:-.05em}
.supporter-price span{font-size:.78rem}
.supporter-bottom{display:flex;align-items:center;justify-content:space-between;gap:26px;margin-top:24px}
.supporter-note{display:flex;flex-wrap:wrap;gap:9px 18px;font-size:.78rem}
.supporter-note span:before{content:"✓";margin-right:7px;font-weight:950}
.supporter-actions{display:flex;gap:9px;flex-shrink:0}
.footer{display:flex;align-items:center;justify-content:space-between;gap:20px;padding:32px 0 48px;font-size:.84rem}

/* ========================================================
   THEME 1: ORIGINAL BEYOND TV DARK THEME (Default)
   Pure deep space obsidian, clean purple logo & blue glow
   ======================================================== */
:root, html[data-tv-theme="dark"]{color-scheme:dark}
html[data-tv-theme="dark"] .btv,
:root .btv{background:#070914 url('/beyond-tv/assets/img/beyond-tv-promo.webp') center 90px/cover fixed no-repeat;background-blend-mode:normal;color:#fff}
html[data-tv-theme="dark"] .btv:before,
:root .btv:before{background:linear-gradient(180deg,rgba(4,6,15,.78) 0%,rgba(4,6,15,.94) 42%,#070914 76%)}
html[data-tv-theme="dark"] .btv-nav,
:root .btv-nav{background:rgba(5,7,16,.88);border-bottom-color:rgba(255,255,255,.1)}
html[data-tv-theme="dark"] .btv-brand,
:root .btv-brand{color:#fff}
html[data-tv-theme="dark"] .btv-brand em,
:root .btv-brand em{color:#a780ff}
html[data-tv-theme="dark"] .btv-primary-nav a,
:root .btv-primary-nav a{color:#d6d9e8}
html[data-tv-theme="dark"] .btv-primary-nav a:hover,
html[data-tv-theme="dark"] .btv-primary-nav a[aria-current="page"],
:root .btv-primary-nav a:hover,
:root .btv-primary-nav a[aria-current="page"]{background:rgba(255,255,255,.1);color:#fff}
html[data-tv-theme="dark"] .btv-btn,
html[data-tv-theme="dark"] .btv-theme-toggle,
:root .btv-btn,
:root .btv-theme-toggle{background:rgba(255,255,255,.08);border-color:rgba(255,255,255,.16);color:#fff}
html[data-tv-theme="dark"] .btv-btn.primary,
:root .btv-btn.primary{background:linear-gradient(135deg,#7659ef,#b246d8);border-color:transparent;color:#fff}
html[data-tv-theme="dark"] .btv-release-banner,
:root .btv-release-banner{background:rgba(22,17,38,.78);border:1px solid rgba(175,138,255,.22);color:#e4d8fb}
html[data-tv-theme="dark"] .hero-title h1,
:root .hero-title h1{background:linear-gradient(110deg,#ffffff 20%,#cbb8ff 60%,#8b35ff);-webkit-background-clip:text;color:transparent}
html[data-tv-theme="dark"] .eyebrow,
:root .eyebrow{color:#b99eff}
html[data-tv-theme="dark"] .hero-title p,
:root .hero-title p{color:#d0d4e4}
html[data-tv-theme="dark"] .live-chip,
:root .live-chip{background:rgba(5,7,15,.76);border:1px solid rgba(255,255,255,.14);color:#fff}
html[data-tv-theme="dark"] .now-panel,
html[data-tv-theme="dark"] .next-panel,
:root .now-panel,
:root .next-panel{background:rgba(10,12,25,.86);border:1px solid rgba(255,255,255,.12);box-shadow:0 16px 44px rgba(0,0,0,.4)}
html[data-tv-theme="dark"] .now-panel small,
html[data-tv-theme="dark"] .next-panel small,
:root .now-panel small,
:root .next-panel small{color:#b7a9c9}
html[data-tv-theme="dark"] .now-panel strong,
html[data-tv-theme="dark"] .next-panel strong,
:root .now-panel strong,
:root .next-panel strong{color:#fff}
html[data-tv-theme="dark"] .now-panel span,
html[data-tv-theme="dark"] .next-panel span,
:root .now-panel span,
:root .next-panel span{color:#c5ccde}
html[data-tv-theme="dark"] .channel-card-new,
:root .channel-card-new{border-color:rgba(255,255,255,.14)}
html[data-tv-theme="dark"] .channel-card-new:hover,
:root .channel-card-new:hover{border-color:#baa7ff}
html[data-tv-theme="dark"] .channel-card-new small,
:root .channel-card-new small{color:#baa7ff}
html[data-tv-theme="dark"] .channel-card-new p,
:root .channel-card-new p{color:#ded8e8}
html[data-tv-theme="dark"] .on-now-card,
:root .on-now-card{background:linear-gradient(145deg,rgba(23,17,38,.88),rgba(11,14,28,.94));border:1px solid rgba(255,255,255,.12);color:#fff;box-shadow:0 15px 38px rgba(0,0,0,.3)}
html[data-tv-theme="dark"] .on-now-card:hover,
:root .on-now-card:hover{border-color:rgba(186,167,255,.55);box-shadow:0 22px 50px rgba(0,0,0,.45)}
html[data-tv-theme="dark"] .on-now-channel,
:root .on-now-channel{color:#bcaaf5}
html[data-tv-theme="dark"] .on-now-card strong,
:root .on-now-card strong{color:#fff}
html[data-tv-theme="dark"] .on-now-card small,
:root .on-now-card small{color:#aeb5cc}
html[data-tv-theme="dark"] .on-now-card b,
:root .on-now-card b{color:#baa4ff}
html[data-tv-theme="dark"] .epg,
:root .epg{border:1px solid rgba(255,255,255,.14);background:#0b1020}
html[data-tv-theme="dark"] .epg-cell,
:root .epg-cell{background:#111a31;border-color:#2c3550;color:#f6f7fb}
html[data-tv-theme="dark"] .epg-time,
:root .epg-time{background:#15213d;color:#c5cde2}
html[data-tv-theme="dark"] .epg-channel,
html[data-tv-theme="dark"] .epg-corner,
:root .epg-channel,
:root .epg-corner{background:#10182d;color:#fff}
html[data-tv-theme="dark"] .epg-channel strong,
:root .epg-channel strong{color:#fff}
html[data-tv-theme="dark"] .epg-channel small,
:root .epg-channel small{color:#9da8c3}
html[data-tv-theme="dark"] .epg-program strong,
:root .epg-program strong{color:#fff}
html[data-tv-theme="dark"] .epg-program small,
:root .epg-program small{color:#aeb8d2}
html[data-tv-theme="dark"] .epg-program.current,
:root .epg-program.current{background:#1a2750;box-shadow:inset 0 0 0 3px #b9e300}
html[data-tv-theme="dark"] .epg-program.current:after,
:root .epg-program.current:after{background:#b9e300;color:#111827}
html[data-tv-theme="dark"] .supporter,
:root .supporter{border:1px solid rgba(255,255,255,.14);background:radial-gradient(circle at 92% 8%,rgba(139,53,255,.28),transparent 34%),radial-gradient(circle at 4% 100%,rgba(45,124,255,.2),transparent 38%),linear-gradient(145deg,rgba(19,21,39,.95),rgba(10,12,23,.96));color:#fff;box-shadow:0 30px 80px rgba(0,0,0,.45)}
html[data-tv-theme="dark"] .supporter-badge,
:root .supporter-badge{background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.18);color:#cbb4ff}
html[data-tv-theme="dark"] .supporter h2,
:root .supporter h2{color:#fff}
html[data-tv-theme="dark"] .supporter h2 em,
:root .supporter h2 em{color:#a780ff}
html[data-tv-theme="dark"] .supporter-lead,
:root .supporter-lead{color:#c2c6d7}
html[data-tv-theme="dark"] .supporter-after,
:root .supporter-after{color:#c6b7ff}
html[data-tv-theme="dark"] .supporter-price,
:root .supporter-price{background:rgba(14,17,31,.72);border:1px solid rgba(255,255,255,.12);color:#fff}
html[data-tv-theme="dark"] .supporter-price.featured,
:root .supporter-price.featured{border-color:#9d6fff;background:linear-gradient(145deg,rgba(139,53,255,.24),rgba(45,124,255,.2))}
html[data-tv-theme="dark"] .supporter-price small,
:root .supporter-price small{color:#aeb5cb}
html[data-tv-theme="dark"] .supporter-price strong,
:root .supporter-price strong{color:#fff}
html[data-tv-theme="dark"] .supporter-price span,
:root .supporter-price span{color:#d0d4e4}
html[data-tv-theme="dark"] .supporter-price.featured small,
html[data-tv-theme="dark"] .supporter-price.featured span,
:root .supporter-price.featured small,
:root .supporter-price.featured span{color:#d4c2ff}
html[data-tv-theme="dark"] .supporter-note,
:root .supporter-note{color:#c2c6d7}
html[data-tv-theme="dark"] .supporter-note span:before,
:root .supporter-note span:before{color:#a780ff}
html[data-tv-theme="dark"] .footer,
:root .footer{border-top:1px solid rgba(255,255,255,.12);color:#9da6bd}
html[data-tv-theme="dark"] .footer strong,
:root .footer strong{color:#fff}
html[data-tv-theme="dark"] .footer a,
:root .footer a{color:#c6b7ff}

/* ========================================================
   THEME 2: 100% LEGIBLE, HIGH-CONTRAST LIGHT THEME
   Crisp daylight surfaces, dark indigo text, no washed-out text
   ======================================================== */
html[data-tv-theme="light"]{color-scheme:light}
html[data-tv-theme="light"] .btv{background:#f4f6fc !important;color:#171a2e !important}
html[data-tv-theme="light"] .btv:before{background:linear-gradient(180deg,rgba(246,248,255,.85) 0%,rgba(238,242,251,.96) 42%,#eef2fb 76%) !important}
html[data-tv-theme="light"] .btv-nav{background:rgba(255,255,255,.94) !important;border-bottom-color:rgba(20,28,55,.12) !important;box-shadow:0 4px 20px rgba(20,28,55,.05) !important}
html[data-tv-theme="light"] .btv-brand{color:#171a2e !important}
html[data-tv-theme="light"] .btv-brand em{color:#6c47d9 !important}
html[data-tv-theme="light"] .btv-primary-nav a{color:#3b4358 !important;font-weight:800 !important}
html[data-tv-theme="light"] .btv-primary-nav a:hover,
html[data-tv-theme="light"] .btv-primary-nav a[aria-current="page"]{background:rgba(108,71,217,.1) !important;color:#171a2e !important}
html[data-tv-theme="light"] .btv-btn,
html[data-tv-theme="light"] .btv-theme-toggle{background:#ffffff !important;border-color:#cfd5e3 !important;color:#171a2e !important;box-shadow:0 2px 8px rgba(20,28,55,.04)}
html[data-tv-theme="light"] .btv-btn.primary{background:linear-gradient(135deg,#6c47d9,#9c3fc8) !important;border-color:transparent !important;color:#ffffff !important;box-shadow:0 8px 24px rgba(108,71,217,.28) !important}
html[data-tv-theme="light"] .btv-release-banner{background:#efe9f9 !important;border:1px solid #d2c3ee !important;color:#432b70 !important}
html[data-tv-theme="light"] .btv-release-banner span:last-child{color:#6c47d9 !important}
html[data-tv-theme="light"] .hero-title h1{background:linear-gradient(110deg,#171a2e 10%,#3e2664 60%,#6c47d9) !important;-webkit-background-clip:text !important;color:transparent !important}
html[data-tv-theme="light"] .eyebrow{color:#6c47d9 !important;font-weight:900 !important}
html[data-tv-theme="light"] .hero-title p{color:#4b5368 !important;font-weight:500 !important}
html[data-tv-theme="light"] .live-chip{background:#ffffff !important;border-color:#cfd5e3 !important;color:#171a2e !important;box-shadow:0 4px 14px rgba(20,28,55,.06) !important}
html[data-tv-theme="light"] .mega-player{border-color:rgba(20,28,55,.16) !important;box-shadow:0 25px 70px rgba(20,28,55,.14) !important}
html[data-tv-theme="light"] .now-panel,
html[data-tv-theme="light"] .next-panel{background:#ffffff !important;border:1px solid #dbe0eb !important;box-shadow:0 10px 30px rgba(20,28,55,.07) !important;color:#171a2e !important}
html[data-tv-theme="light"] .now-panel small,
html[data-tv-theme="light"] .next-panel small{color:#685b82 !important;font-weight:900 !important}
html[data-tv-theme="light"] .now-panel strong,
html[data-tv-theme="light"] .next-panel strong{color:#171a2e !important}
html[data-tv-theme="light"] .now-panel span,
html[data-tv-theme="light"] .next-panel span{color:#4b5368 !important}
html[data-tv-theme="light"] .section-head h2{color:#171a2e !important}
html[data-tv-theme="light"] .channel-card-new{border-color:rgba(20,28,55,.16) !important;box-shadow:0 14px 40px rgba(20,28,55,.12) !important}
html[data-tv-theme="light"] .channel-card-new p{color:#e8e4ee !important;text-shadow:0 1px 3px rgba(0,0,0,.7)}
html[data-tv-theme="light"] .on-now-card{background:#ffffff !important;border:1px solid #dbe0eb !important;color:#171a2e !important;box-shadow:0 10px 28px rgba(20,28,55,.06) !important}
html[data-tv-theme="light"] .on-now-card:hover{border-color:#6c47d9 !important;box-shadow:0 16px 40px rgba(108,71,217,.14) !important}
html[data-tv-theme="light"] .on-now-channel{color:#6c47d9 !important;font-weight:900 !important}
html[data-tv-theme="light"] .on-now-card strong{color:#171a2e !important;font-weight:800 !important}
html[data-tv-theme="light"] .on-now-card small{color:#555e76 !important}
html[data-tv-theme="light"] .on-now-card b{color:#6c47d9 !important}
html[data-tv-theme="light"] .epg{background:#ffffff !important;border:1px solid #dbe0eb !important;box-shadow:0 16px 45px rgba(20,28,55,.08) !important}
html[data-tv-theme="light"] .epg-cell{background:#f8f9fd !important;border-color:#e2e6f0 !important;color:#171a2e !important}
html[data-tv-theme="light"] .epg-time{background:#edf1f9 !important;color:#2e354a !important;font-weight:900 !important}
html[data-tv-theme="light"] .epg-time.is-current-time{background:#dfe7fc !important;color:#2041be !important}
html[data-tv-theme="light"] .epg-channel,
html[data-tv-theme="light"] .epg-corner{background:#f1f4fa !important;color:#171a2e !important}
html[data-tv-theme="light"] .epg-channel strong{color:#171a2e !important}
html[data-tv-theme="light"] .epg-channel small{color:#555e76 !important}
html[data-tv-theme="light"] .epg-program strong{color:#171a2e !important}
html[data-tv-theme="light"] .epg-program small{color:#555e76 !important}
html[data-tv-theme="light"] .epg-program.current{background:#e4ecff !important;box-shadow:inset 0 0 0 3px #4361ee !important}
html[data-tv-theme="light"] .epg-program.current:after{background:#4361ee !important;color:#ffffff !important}
html[data-tv-theme="light"] .supporter{background:linear-gradient(145deg,#ffffff,#f4f2fa) !important;border:1px solid #dbe0eb !important;box-shadow:0 20px 60px rgba(20,28,55,.09) !important;color:#171a2e !important}
html[data-tv-theme="light"] .supporter-badge{background:#efeafb !important;border:1px solid #d4c8f5 !important;color:#6236bb !important}
html[data-tv-theme="light"] .supporter h2{color:#171a2e !important}
html[data-tv-theme="light"] .supporter h2 em{color:#6c47d9 !important}
html[data-tv-theme="light"] .supporter-lead{color:#4b5368 !important}
html[data-tv-theme="light"] .supporter-after{color:#6c47d9 !important}
html[data-tv-theme="light"] .supporter-price{background:#ffffff !important;border:1px solid #dfe3ef !important;color:#171a2e !important;box-shadow:0 6px 20px rgba(20,28,55,.05) !important}
html[data-tv-theme="light"] .supporter-price.featured{background:linear-gradient(145deg,#f3edff,#e8f0ff) !important;border-color:#9d75f6 !important;box-shadow:0 10px 30px rgba(108,71,217,.16) !important}
html[data-tv-theme="light"] .supporter-price small{color:#675c7e !important}
html[data-tv-theme="light"] .supporter-price strong{color:#171a2e !important}
html[data-tv-theme="light"] .supporter-price span{color:#555e76 !important}
html[data-tv-theme="light"] .supporter-price.featured small{color:#6236bb !important}
html[data-tv-theme="light"] .supporter-price.featured span{color:#433363 !important}
html[data-tv-theme="light"] .supporter-note{color:#4b5368 !important}
html[data-tv-theme="light"] .supporter-note span:before{color:#6c47d9 !important}
html[data-tv-theme="light"] .supporter .btv-btn.secondary{background:#ffffff !important;border-color:#cfd5e3 !important;color:#171a2e !important}
html[data-tv-theme="light"] .footer{border-top:1px solid #dfe3ef !important;color:#555e76 !important}
html[data-tv-theme="light"] .footer strong{color:#171a2e !important}
html[data-tv-theme="light"] .footer a{color:#6c47d9 !important;font-weight:800 !important}

/* ========================================================
   THEME 3: SUNSET CINEMATIC THEME (Scoped to data-tv-theme="sunset")
   ======================================================== */
html[data-tv-theme="sunset"]{color-scheme:dark}
html[data-tv-theme="sunset"] .btv{background-color:#160f23 !important;background-image:radial-gradient(circle at 82% 2%,rgba(242,120,98,.22),transparent 28%),radial-gradient(circle at 8% 28%,rgba(161,58,126,.24),transparent 32%),url('/beyond-tv/assets/img/beyond-tv-promo.webp') !important;background-blend-mode:screen,screen,normal !important;color:#fff7f2 !important}
html[data-tv-theme="sunset"] .btv:before{background:linear-gradient(180deg,rgba(28,10,30,.62),rgba(24,12,33,.9) 38%,#120f20 76%) !important}
html[data-tv-theme="sunset"] .btv-nav{background:rgba(35,14,35,.76) !important;border-color:rgba(255,211,185,.15) !important}
html[data-tv-theme="sunset"] .btv-brand em{color:#ffb187 !important}
html[data-tv-theme="sunset"] .btv-primary-nav a{color:#d9c7d7 !important}
html[data-tv-theme="sunset"] .btv-btn,
html[data-tv-theme="sunset"] .btv-theme-toggle{background:rgba(106,43,76,.45) !important;border-color:rgba(255,205,176,.25) !important;color:#fff7f2 !important}
html[data-tv-theme="sunset"] .btv-btn.primary{background:linear-gradient(120deg,#f06f74,#a344aa 60%,#6e54d9) !important;box-shadow:0 10px 32px rgba(177,57,128,.28) !important}
html[data-tv-theme="sunset"] .btv-release-banner{background:rgba(49,20,48,.72) !important;border-color:rgba(255,205,176,.18) !important;color:#f8d8ca !important}
html[data-tv-theme="sunset"] .hero-title h1{background:linear-gradient(110deg,#fff 12%,#ffd1ba 55%,#db9ce4) !important;-webkit-background-clip:text !important;color:transparent !important}
html[data-tv-theme="sunset"] .hero-title p{color:#d8c6d5 !important}
html[data-tv-theme="sunset"] .now-panel,
html[data-tv-theme="sunset"] .next-panel{background:linear-gradient(145deg,rgba(70,28,63,.84),rgba(31,20,45,.9)) !important;border-color:rgba(255,204,177,.16) !important}
html[data-tv-theme="sunset"] .epg{background:#25152d !important;border-color:rgba(255,206,178,.18) !important}
html[data-tv-theme="sunset"] .epg-cell{border-color:#5b3452 !important;background:#321d3d !important;color:#fff7f2 !important}
html[data-tv-theme="sunset"] .epg-time{background:#492544 !important;color:#ffd1bd !important}
html[data-tv-theme="sunset"] .epg-channel,
html[data-tv-theme="sunset"] .epg-corner{background:#3c203c !important;color:#ffd9c6 !important}
html[data-tv-theme="sunset"] .epg-program.current{background:#713b61 !important;box-shadow:inset 0 0 0 3px #ffb177 !important}
html[data-tv-theme="sunset"] .epg-program.current:after{background:#ffb177 !important;color:#25131f !important}
html[data-tv-theme="sunset"] .on-now-card{background:linear-gradient(145deg,rgba(69,30,62,.9),rgba(25,18,39,.94)) !important;border-color:rgba(255,213,190,.16) !important;color:#fff !important}
html[data-tv-theme="sunset"] .on-now-channel{color:#efb59d !important}
html[data-tv-theme="sunset"] .on-now-card small{color:#cdbfcb !important}
html[data-tv-theme="sunset"] .on-now-card b{color:#ffb796 !important}
html[data-tv-theme="sunset"] .supporter{background:radial-gradient(circle at 92% 8%,rgba(112,92,255,.3),transparent 34%),radial-gradient(circle at 4% 100%,rgba(243,72,154,.22),transparent 38%),linear-gradient(145deg,rgba(64,25,61,.94),rgba(19,16,39,.95)) !important;border-color:rgba(255,211,190,.2) !important}
html[data-tv-theme="sunset"] .footer{border-top-color:rgba(255,208,183,.14) !important}
html[data-tv-theme="sunset"] .footer a{color:#ffc1a2 !important}

/* Responsive Rules */
@media(max-width:1050px){.channel-cards,.on-now-guide{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:760px){
  .btv-nav{min-height:62px}
  .btv-brand span{font-size:1rem}
  .btv-brand img{width:39px;height:39px}
  .btv-primary-nav{display:none}
  .btv-home-btn{display:inline-flex}
  .btv-btn{min-height:40px;padding:0 13px}
  .hero{padding-top:28px}
  .hero-title{align-items:flex-start;flex-direction:column}
  .hero-title h1{font-size:clamp(2.4rem,13vw,4rem)}
  .hero-title p{font-size:.92rem}
  .now-strip{grid-template-columns:1fr}
  .mega-player{border-radius:0}
  .supporter{width:calc(100% - 20px);padding:25px 18px;border-radius:22px}
  .supporter-intro{grid-template-columns:1fr;gap:18px}
  .supporter-prices{grid-template-columns:1fr;gap:9px;margin-top:24px}
  .supporter-price{min-height:auto}
  .supporter-bottom{align-items:flex-start;flex-direction:column}
  .supporter-actions{width:100%;flex-direction:column}
  .supporter-actions .btv-btn{width:100%}
  .channel-picker{padding-top:42px}
  .channel-cards,.on-now-guide{grid-template-columns:1fr}
  .channel-card-new:first-child{grid-column:auto}
  .channel-card-new{min-height:230px}
  .footer{align-items:flex-start;flex-direction:column}
  .epg-grid{grid-template-columns:150px repeat(12,180px);min-width:2310px}
  .epg-cell{padding:11px}
  .epg-channel{gap:7px}
  .epg-channel span{font-size:1.2rem}
}
</style></head><body class="btv">
<header class="btv-nav"><a class="btv-brand" href="/beyond-tv/"><img src="/beyond-tv/assets/img/beyond-tv-logo.webp" alt="" width="44" height="44"><span>BEYOND <em>TV</em></span></a><nav class="btv-primary-nav" aria-label="Beyond TV"><a href="/">Home</a><a href="/beyond-tv/" aria-current="page">Watch</a><a href="/beyond-tv/live-tv.php">Guide</a><a href="/beyond-tv/studio.php" style="color:#c4b5fd;font-weight:900;">🎙️ 3D Studio</a><a href="/beyond-tv/browse.php">Browse</a><a href="/beyond-tv/source-safety.php">Source Safety</a><a href="#membership">Membership</a></nav><nav class="btv-actions"><a class="btv-btn btv-home-btn" href="/">Home</a><button class="btv-theme-toggle" type="button" data-tv-theme-toggle aria-label="Change theme">🌅</button><?php if($signedIn):?><a class="btv-btn primary" href="/beyond-id/dashboard/">Beyond ID</a><?php else:?><a class="btv-btn primary" href="/beyond-id/auth/login.php?return=/beyond-tv/">Sign in</a><?php endif;?></nav></header>
<main>
 <section class="btv-shell" aria-label="Beyond TV release" style="display:flex;align-items:center;justify-content:space-between;gap:14px;margin-top:18px;padding:11px 16px;border:1px solid rgba(255,205,176,.18);border-radius:999px;background:rgba(49,20,48,.72);color:#f8d8ca;font-size:.75rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase"><span>Beyond TV Web <?=htmlspecialchars($releaseVersion)?></span><span style="color:#d5b7e7">Web build <?=$releaseBuild?></span></section>
<section class="btv-shell" style="margin-top:14px;">
  <a href="/beyond-tv/studio.php" style="display:flex;align-items:center;justify-content:space-between;padding:12px 20px;border-radius:18px;background:linear-gradient(135deg,rgba(99,102,241,.25),rgba(168,85,247,.25));border:1px solid rgba(168,85,247,.45);color:#fff;text-decoration:none;gap:14px;box-shadow:0 8px 25px rgba(0,0,0,.3);transition:all .2s ease;">
    <div style="display:flex;align-items:center;gap:12px;">
      <span style="font-size:1.6rem;">🎙️</span>
      <div>
        <strong style="display:block;font-size:0.95rem;letter-spacing:0.02em;">New: 3D Broadcast Studio &amp; Virtual Sets</strong>
        <span style="color:#cbd5e1;font-size:0.8rem;">Experience live channels inside an interactive Cyber Newsroom, 1980s Retro CRT TV, or Orbital Space Deck.</span>
      </div>
    </div>
    <span style="display:inline-flex;align-items:center;gap:6px;padding:6px 14px;border-radius:999px;background:#6366f1;color:#fff;font-weight:800;font-size:0.75rem;white-space:nowrap;">Enter 3D Studio &rarr;</span>
  </a>
</section>
<section class="hero btv-shell"><div class="hero-title"><div><span class="eyebrow"><?=$demoChannelCount?> CHANNELS · FREE TO WATCH · NO ACCOUNT REQUIRED</span><h1>Beyond After Dark</h1><p>Supernatural stories, cult animation, and late-night mystery—streaming now on channel 01.</p></div><span class="live-chip">LIVE NOW</span></div>
<div class="mega-player provider-player"><iframe src="<?=htmlspecialchars($tvBase)?>embed-player.php?slug=beyond-after-dark" title="Beyond After Dark live on Beyond TV" allow="autoplay; fullscreen; picture-in-picture" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe></div>
<div class="now-strip"><div class="now-panel"><small>NOW PLAYING</small><strong data-guide-current><?=htmlspecialchars((string)(($current['icon'] ?? '🌙').' '.($current['title'] ?? 'Beyond After Dark')))?></strong><span><?=htmlspecialchars((string)($current['lineup'] ?? 'Supernatural stories and late-night mysteries'))?></span></div><div class="next-panel"><small>UP NEXT</small><strong data-guide-next><?=htmlspecialchars((string)($next['title'] ?? 'Next supernatural story'))?></strong><span data-guide-clock><?=htmlspecialchars((string)$classicState['time_label'])?></span> · Vancouver</div></div></section>
<section class="supporter btv-shell" id="membership" aria-labelledby="supporter-title"><div class="supporter-intro"><div><span class="supporter-badge">BEYOND TV <?=htmlspecialchars($nativeReleaseVersion)?> · iOS RELEASE</span><h2 id="supporter-title">Your first year on iPhone is <em>on us.</em></h2></div><p class="supporter-lead">Watch Beyond TV on the web for free—always. The iOS <?=htmlspecialchars($nativeReleaseVersion)?> release includes 365 days of native viewing at no charge, with no card required. Android follows the same release contract.</p></div><p class="supporter-after">After your free year, choose the plan that fits</p><div class="supporter-prices" aria-label="Beyond Supporter membership prices after the free year"><article class="supporter-price"><small>WEEKLY</small><strong>$1.49</strong><span>Short-term flexibility</span></article><article class="supporter-price"><small>MONTHLY</small><strong>$4.99</strong><span>Cancel between billing periods</span></article><article class="supporter-price featured"><small>BEST VALUE · YEARLY</small><strong>$39.99</strong><span>$3.33/month · save 33%</span></article></div><div class="supporter-bottom"><div class="supporter-note"><span>365-day free trial</span><span>No card to start</span><span>Web stays free forever</span><span>Android coming soon</span></div><div class="supporter-actions"><?php if($signedIn):?><a class="btv-btn primary" href="/beyond-id/dashboard/">View your Beyond ID</a><?php else:?><a class="btv-btn primary" href="/beyond-id/auth/login.php?return=/beyond-tv/">Create a free Beyond ID</a><?php endif;?><a class="btv-btn secondary" href="/beyond-tv/browse.php">Keep watching free</a></div></div></section>
<section class="channel-picker btv-shell"><div class="section-head"><div><span class="eyebrow">COMPLETE DEMO LINEUP</span><h2>All <?=$demoChannelCount?> channels across the ecosystem</h2></div></div><div class="channel-cards">
<?php foreach($demoChannels as $demoChannel):
    $channelStatus = !empty($demoChannel['live']) ? '● LIVE' : (($demoChannel['release_status'] ?? '') === 'development' ? 'PREVIEW' : 'ON DEMAND');
    $channelSlug = (string)($demoChannel['slug'] ?? '');
    $panelArt = $channelPanelArt[$channelSlug] ?? ['channel-backgrounds-sprite-v2.png', '0% 0%'];
    $channelBackground = 'background-image:linear-gradient(180deg,rgba(15,7,20,.02),rgba(15,7,20,.94)),url("/beyond-tv/assets/img/'
        . rawurlencode($panelArt[0]) . '");background-position:center,' . $panelArt[1]
        . ';background-size:cover,400% 200%;background-repeat:no-repeat';
?>
<a class="channel-card-new" style="<?=htmlspecialchars($channelBackground)?>" href="/beyond-tv/channel.php?slug=<?=urlencode($channelSlug)?>"><span class="channel-num">CH <?=str_pad((string)$demoChannel['display_number'],2,'0',STR_PAD_LEFT)?></span><span class="channel-live"><?=htmlspecialchars($channelStatus)?></span><div><small><?=htmlspecialchars(strtoupper((string)($demoChannel['category'] ?? 'ENTERTAINMENT')))?></small><h3><?=htmlspecialchars((string)($demoChannel['icon'] ?? '📺').' '.($demoChannel['name'] ?? 'Beyond TV'))?></h3><p><?=htmlspecialchars((string)($demoChannel['description'] ?? $demoChannel['now'] ?? 'Explore this Beyond TV channel.'))?></p></div></a>
<?php endforeach; ?>
</div></section>
<section class="guide-wrap btv-shell" id="guide"><div class="section-head"><div><span class="eyebrow">ON NOW · <?=$demoChannelCount?> FREE CHANNELS</span><h2>Currently playing on Beyond TV</h2></div><a class="btv-btn" href="/beyond-tv/live-tv.php">Open full guide →</a></div><div class="on-now-guide" aria-label="Currently playing Beyond TV channels">
<?php foreach($guideChannels as $number=>$guideChannel):
    $currentGuideIndex = 0;
    foreach($guideChannel['rows'] as $guideIndex=>$guideRow) {
        if ($currentHour >= (int)($guideRow['start'] ?? 0) && $currentHour < (int)($guideRow['end'] ?? 0)) { $currentGuideIndex = (int)$guideIndex; break; }
    }
    $currentGuideBlock = $guideChannel['rows'][$currentGuideIndex] ?? beyond_tv_guide_block($guideChannel['rows'], $currentHour);
    $nextGuideBlock = $guideChannel['rows'] ? $guideChannel['rows'][($currentGuideIndex + 1) % count($guideChannel['rows'])] : [];
?>
<a class="on-now-card" href="/beyond-tv/channel.php?slug=<?=urlencode((string)$guideChannel['slug'])?>"><span class="on-now-channel"><span>CH <?=str_pad((string)($number+1),2,'0',STR_PAD_LEFT)?> · <?=htmlspecialchars((string)$guideChannel['name'])?></span><i aria-hidden="true"></i></span><strong><?=htmlspecialchars((string)(($currentGuideBlock['icon'] ?? '▶').' '.($currentGuideBlock['title'] ?? 'Live now')))?></strong><small><?=htmlspecialchars((string)($currentGuideBlock['lineup'] ?? 'Curated live library'))?></small><b>Up next: <?=htmlspecialchars((string)($nextGuideBlock['title'] ?? 'More Beyond TV'))?> →</b></a>
<?php endforeach; ?>
</div></section>
</main><footer class="footer btv-shell"><strong>BEYOND TV</strong><span><?=$demoChannelCount?> curated channels · Free on the web · America/Vancouver</span><a href="/beyond-tv/browse.php">Explore the library →</a><a href="/beyond-tv/source-safety.php">Source Safety & reports</a></footer><script src="/beyond-tv/assets/js/video-ads.js?v=1.2.0"></script><script src="/beyond-tv/assets/js/app.js?v=1.1.1"></script><script>if('serviceWorker' in navigator){window.addEventListener('load',()=>navigator.serviceWorker.register('/beyond-tv/service-worker.js',{scope:'/beyond-tv/'}).catch(()=>{}));}
(function(){
  const currentElement=document.querySelector('[data-guide-current]');
  const nextElement=document.querySelector('[data-guide-next]');
  const clockElement=document.querySelector('[data-guide-clock]');
  if(!currentElement||!nextElement||!clockElement)return;

  const timeFormatter=new Intl.DateTimeFormat('en-CA',{
    timeZone:'America/Vancouver',
    hour:'numeric',
    minute:'2-digit'
  });

  async function refresh(){
    try{
      const response=await fetch('/beyond-tv/api/channel-stream.php?slug=beyond-after-dark',{cache:'no-store'});
      if(!response.ok)throw new Error('HTTP '+response.status);
      const payload=await response.json();
      if(!payload?.ok)return;
      const state=payload.state||{};
      if(state.current?.title)currentElement.textContent=state.current.title;
      if(state.next?.title)nextElement.textContent=state.next.title;
      if(payload.server_time)clockElement.textContent=timeFormatter.format(new Date(Number(payload.server_time)*1000));
    }catch(error){
      console.warn('Beyond TV hero metadata refresh unavailable',error);
    }
  }

  refresh();
  window.setInterval(refresh,30000);
})();
</script><script src="/assets/js/visitor-analytics.js" defer></script></body></html>
