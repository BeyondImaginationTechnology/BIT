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
</script><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet"><link rel="stylesheet" href="/assets/css/beyond-splash.css?v=20260802-1"><script src="/assets/js/beyond-splash.js?v=20260818-2" defer></script><link rel="stylesheet" href="/beyond-tv/assets/css/app.css?v=3.1.0"><link rel="stylesheet" href="/beyond-tv/assets/css/video-ads.css?v=1.0.0"><link rel="stylesheet" href="/assets/css/bit-3d-glass.css?v=20261022-1">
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

/* Beyond TV Demo Player */
.home-live-stage{position:relative;isolation:isolate;width:min(1440px,calc(100% - 28px));margin:26px auto 34px;overflow:hidden;border:1px solid rgba(151,112,255,.48);border-radius:32px;background:#080a18;color:#fff;box-shadow:0 30px 90px rgba(0,0,0,.48)}
.home-live-stage__background{position:absolute;inset:-18px;z-index:-2;background-image:url('/beyond-tv/assets/img/channel-backgrounds-sprite.webp');background-repeat:no-repeat;background-size:400% 200%;background-position:var(--channel-bg,33.333% 0);filter:blur(9px) saturate(1.34) contrast(1.08) hue-rotate(var(--channel-hue,0deg));transform:scale(1.035);opacity:1;transition:background-position .35s ease,filter .35s ease}
.home-live-stage:after{content:"";position:absolute;inset:0;z-index:-1;background:linear-gradient(180deg,rgba(3,5,13,.12),rgba(3,5,13,.48) 82%,rgba(5,7,18,.72));pointer-events:none}
.home-live-stage[data-channel-theme="after-dark"]{--channel-bg:0 0;--channel-hue:-18deg}.home-live-stage[data-channel-theme="cartoons"]{--channel-bg:33.333% 0;--channel-hue:0deg}.home-live-stage[data-channel-theme="anime"]{--channel-bg:100% 0;--channel-hue:22deg}.home-live-stage[data-channel-theme="classic"]{--channel-bg:0 0}.home-live-stage[data-channel-theme="preschool"]{--channel-bg:66.666% 0}.home-live-stage[data-channel-theme="preschool-fr"]{--channel-bg:66.666% 100%}.home-live-stage[data-channel-theme="space"]{--channel-bg:100% 0}.home-live-stage[data-channel-theme="ancient"]{--channel-bg:0 100%}.home-live-stage[data-channel-theme="cinema"]{--channel-bg:33.333% 100%}.home-live-stage[data-channel-theme="french"]{--channel-bg:66.666% 100%}.home-live-stage[data-channel-theme="health"]{--channel-bg:100% 100%}.home-live-stage[data-channel-theme="comedy"]{--channel-bg:33.333% 100%}.home-live-stage[data-channel-theme="family"]{--channel-bg:66.666% 0}.home-live-stage[data-channel-theme="trailers"]{--channel-bg:33.333% 100%;--channel-hue:32deg}.home-live-stage[data-channel-theme="sports"]{--channel-bg:100% 0;--channel-hue:160deg}.home-live-stage[data-channel-theme="mystery"]{--channel-bg:0 100%;--channel-hue:-40deg}
.home-live-stage__inner{padding:clamp(18px,3vw,42px)}.home-live-stage__top{display:flex;align-items:end;justify-content:space-between;gap:28px;margin-bottom:20px}.home-live-stage h2{margin:5px 0 0;font-size:clamp(34px,5vw,68px);line-height:.96;letter-spacing:-.055em;color:#fff}.home-live-stage__top p{max-width:850px;margin:12px 0 0;color:#d0d4e2;line-height:1.55}.home-live-description__icon{display:inline-grid;width:24px;height:24px;margin-right:7px;place-items:center;vertical-align:-7px;color:var(--channel-accent,#c6baff)}.home-live-description__icon svg{width:21px;height:21px}.home-live-kicker{display:inline-flex;align-items:center;gap:9px;color:#c6baff;font-size:11px;font-weight:950;letter-spacing:.14em;text-transform:uppercase}.home-live-kicker i,.live-dot{width:9px;height:9px;border-radius:50%;background:#ff365f;box-shadow:0 0 0 5px rgba(255,54,95,.16)}.home-live-actions{display:flex;gap:10px;flex:0 0 auto}.home-live-button{display:inline-flex;min-height:46px;align-items:center;justify-content:center;padding:0 17px;border-radius:12px;text-decoration:none;color:#fff;font-size:12px;font-weight:900;background:linear-gradient(100deg,#6857ff,#e946a0);box-shadow:0 12px 30px rgba(95,73,255,.28)}.home-live-button.secondary{border:1px solid rgba(255,255,255,.24);background:rgba(6,8,18,.48);box-shadow:none}.home-live-player{position:relative;width:100%;aspect-ratio:16/8.4;min-height:540px;overflow:hidden;border:1px solid rgba(255,255,255,.18);border-radius:25px;background:#000;box-shadow:0 25px 70px rgba(0,0,0,.58)}.home-live-player iframe,.home-live-player video{display:block;width:100%;height:100%;border:0;background:#000}.home-live-player iframe[hidden],.home-live-player video[hidden]{display:none}.home-live-meta{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:16px 3px 13px}.home-live-meta>div{display:flex;align-items:center;gap:11px;flex-wrap:wrap}.home-live-meta span{color:#c3c8d8}.home-live-clock{font-size:11px}.home-live-switch{display:grid;grid-template-columns:repeat(8,minmax(0,1fr));gap:9px}.home-live-switch button{--channel-accent:#a994ff;position:relative;min-width:0;min-height:90px;overflow:hidden;padding:12px 8px 10px;border:1px solid rgba(255,255,255,.15);border-radius:16px;color:#fff;background:linear-gradient(155deg,rgba(255,255,255,.075),rgba(4,7,17,.7) 62%);font:800 11px/1.15 inherit;cursor:pointer;box-shadow:inset 0 1px rgba(255,255,255,.08),0 10px 25px rgba(0,0,0,.18);transition:transform .22s ease,border-color .22s ease,background .22s ease,box-shadow .22s ease}.home-live-switch button:before{content:"";position:absolute;inset:auto -30% -65% 10%;height:90%;border-radius:50%;background:var(--channel-accent);filter:blur(22px);opacity:.11;pointer-events:none}.home-live-switch button[data-home-channel="after-dark"]{--channel-accent:#b59cff}.home-live-switch button[data-home-channel="cartoons"]{--channel-accent:#57d8ff}.home-live-switch button[data-home-channel="anime"]{--channel-accent:#ffd45c}.home-live-switch button[data-home-channel="cinema"]{--channel-accent:#ff628f}.home-live-switch button[data-home-channel="classic"]{--channel-accent:#f0b66e}.home-live-switch button[data-home-channel="preschool"]{--channel-accent:#74e79b}.home-live-switch button[data-home-channel="preschool-fr"]{--channel-accent:#719cff}.home-live-switch button[data-home-channel="space"]{--channel-accent:#7fe6ff}.home-live-switch button[data-home-channel="ancient"]{--channel-accent:#d9ad63}.home-live-switch button[data-home-channel="comedy"]{--channel-accent:#ffca57}.home-live-switch button[data-home-channel="family"]{--channel-accent:#ff89cc}.home-live-switch button[data-home-channel="french"]{--channel-accent:#7ca7ff}.home-live-switch button[data-home-channel="health"]{--channel-accent:#7df0b0}.home-live-switch button[data-home-channel="trailers"]{--channel-accent:#ff9a57}.home-live-switch button[data-home-channel="sports"]{--channel-accent:#54d4ff}.home-live-switch button[data-home-channel="mystery"]{--channel-accent:#d0a6ff}.home-live-switch__icon{position:relative;display:grid;width:40px;height:40px;margin:0 auto 8px;place-items:center;border:1px solid color-mix(in srgb,var(--channel-accent) 48%,transparent);border-radius:13px;color:var(--channel-accent);background:color-mix(in srgb,var(--channel-accent) 12%,rgba(255,255,255,.025));box-shadow:inset 0 1px rgba(255,255,255,.1),0 7px 18px color-mix(in srgb,var(--channel-accent) 13%,transparent)}.home-live-switch__icon svg{width:21px;height:21px;stroke-width:2}.home-live-switch__number{position:absolute;right:8px;top:7px;color:rgba(255,255,255,.36);font:750 8px/1 "Space Grotesk",Inter,sans-serif;letter-spacing:.1em}.home-live-switch__label{position:relative;display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;letter-spacing:.01em}.home-live-switch button:hover,.home-live-switch button:focus-visible{transform:translateY(-3px);border-color:color-mix(in srgb,var(--channel-accent) 68%,transparent);background:linear-gradient(155deg,color-mix(in srgb,var(--channel-accent) 13%,rgba(255,255,255,.06)),rgba(5,7,17,.78));box-shadow:0 15px 30px rgba(0,0,0,.25)}.home-live-switch button:focus-visible{outline:2px solid #fff;outline-offset:2px}.home-live-switch button.active{border-color:var(--channel-accent);background:linear-gradient(150deg,color-mix(in srgb,var(--channel-accent) 28%,#17162c),rgba(17,14,38,.94));box-shadow:0 12px 30px color-mix(in srgb,var(--channel-accent) 25%,transparent),inset 0 1px rgba(255,255,255,.15)}.home-live-switch button.active .home-live-switch__icon{color:#090b16;background:var(--channel-accent);border-color:var(--channel-accent);box-shadow:0 8px 24px color-mix(in srgb,var(--channel-accent) 36%,transparent)}
@media(max-width:1100px){.home-live-player{min-height:0;aspect-ratio:16/9}.home-live-switch{grid-template-columns:repeat(4,minmax(0,1fr))}}
@media(max-width:800px){.home-live-stage{width:calc(100vw - 12px);border-radius:23px;margin-bottom:32px}.home-live-stage__inner{padding:14px}.home-live-stage__top{align-items:flex-start;flex-direction:column;margin-bottom:14px}.home-live-actions{width:100%}.home-live-button{flex:1}.home-live-player{aspect-ratio:16/9;border-radius:16px}.home-live-meta{align-items:flex-start;flex-direction:column}.home-live-switch{display:flex;overflow-x:auto;scroll-snap-type:x mandatory;padding:2px 1px 8px}.home-live-switch button{min-width:102px;scroll-snap-align:start}}
@media(max-width:480px){.home-live-stage h2{font-size:34px}.home-live-stage__top p{font-size:13px}.home-live-actions{display:grid;grid-template-columns:1fr 1fr}.home-live-button{padding:0 10px}.home-live-player{aspect-ratio:16/10}.home-live-clock{display:none}}
#homeLivePlayerStatus[hidden]{display:none!important}
.home-fallback-slate{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;padding:clamp(12px,2.5vw,32px);z-index:3;pointer-events:none;box-sizing:border-box}
.home-fallback-slate[hidden]{display:none!important}
.fallback-slate-card{max-width:min(680px,86%);width:100%;background:rgba(7,24,16,.82);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);border:1px solid rgba(226,188,99,.4);border-radius:18px;padding:clamp(14px,2.5vw,28px) clamp(16px,3.2vw,36px);text-align:center;box-shadow:0 16px 40px rgba(0,0,0,.65),inset 0 0 20px rgba(226,188,99,.08);color:#fffdf7;pointer-events:auto;animation:fallbackSlateFadeIn .4s ease-out}
[data-channel-tradition="torah"] .fallback-slate-card{background:rgba(10,24,50,.84);border-color:rgba(217,180,90,.45)}
[data-channel-tradition="quran"] .fallback-slate-card{background:rgba(12,55,46,.84);border-color:rgba(218,179,90,.45)}
[data-channel-tradition="french"] .fallback-slate-card{background:rgba(6,22,51,.9);border-color:rgba(79,142,247,.55);box-shadow:0 20px 50px rgba(0,0,0,.75),inset 0 0 30px rgba(35,115,255,.14)}
[data-channel-tradition="french"] .fallback-badge{background:rgba(23,104,255,.24);border-color:rgba(79,142,247,.6);color:#92beff}
[data-channel-tradition="french"] .fallback-reference{color:#ffffff}
[data-channel-tradition="french"] .fallback-verse{color:#92beff}
[data-channel-tradition="french"] .fallback-devotional-title{color:#ffcf40}
[data-channel-tradition="french"] .fallback-source{color:rgba(146,190,255,.8)}
@keyframes fallbackSlateFadeIn{from{opacity:0;transform:translateY(6px) scale(.98)}to{opacity:1;transform:translateY(0) scale(1)}}
.fallback-badge{display:inline-block;padding:3px 12px;border-radius:999px;background:rgba(226,188,99,.18);border:1px solid rgba(226,188,99,.45);color:#f5d77f;font-size:11px;font-weight:800;letter-spacing:.12em;text-transform:uppercase;margin-bottom:8px}
.fallback-reference{margin:0 0 8px 0;font-family:Georgia,serif;font-size:clamp(17px,2.1vw,24px);font-weight:700;color:#f5d77f;letter-spacing:.04em;text-shadow:0 2px 10px rgba(0,0,0,.9)}
.fallback-verse{margin:0 0 10px 0;padding:0;border:none;font-family:Georgia,serif;font-size:clamp(13.5px,1.6vw,18px);font-style:italic;line-height:1.48;color:#fffdf7;text-shadow:0 2px 8px rgba(0,0,0,.95)}
.fallback-divider{width:70px;height:1px;background:linear-gradient(90deg,transparent,rgba(226,188,99,.65),transparent);margin:8px auto}
.fallback-devotional-title{margin:0 0 5px 0;font-size:clamp(13px,1.3vw,15.5px);font-weight:700;color:#f5d77f;letter-spacing:.03em}
.fallback-devotional-text{margin:0 0 8px 0;font-size:clamp(11px,1.1vw,13px);line-height:1.48;color:#dde4d7;text-shadow:0 1px 6px rgba(0,0,0,.85);max-height:85px;overflow:hidden;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical}
.fallback-source{font-size:10px;color:rgba(245,215,127,.75);letter-spacing:.08em;text-transform:uppercase}
</style></head><body class="btv">
<?php if (function_exists('render_beyond_bar')) { render_beyond_bar('Beyond TV'); } ?>
<nav class="btv-shell" aria-label="Beyond TV" style="display:flex;align-items:center;gap:8px;overflow-x:auto;padding:10px 14px;margin:10px auto 4px;border-radius:999px;background:rgba(13,17,36,.72);backdrop-filter:blur(16px);border:1px solid rgba(255,255,255,.14);box-shadow:inset 0 1px rgba(255,255,255,.18),0 10px 26px rgba(0,0,0,.3);">
  <a href="/beyond-tv/" style="padding:6px 14px;border-radius:999px;background:linear-gradient(155deg,rgba(139,53,255,.88),rgba(45,124,255,.88));border:1px solid rgba(255,255,255,.25);color:#fff;font-weight:800;font-size:13px;text-decoration:none;white-space:nowrap;">Watch</a>
  <a href="/beyond-tv/live-tv.php" style="padding:6px 14px;border-radius:999px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.16);color:#e2e8f0;font-weight:700;font-size:13px;text-decoration:none;white-space:nowrap;">Guide</a>
  <a href="/beyond-tv/studio.php" style="padding:6px 14px;border-radius:999px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.16);color:#ddd6fe;font-weight:700;font-size:13px;text-decoration:none;white-space:nowrap;">🎙️ 3D Studio</a>
  <a href="/beyond-tv/browse.php" style="padding:6px 14px;border-radius:999px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.16);color:#e2e8f0;font-weight:700;font-size:13px;text-decoration:none;white-space:nowrap;">Browse</a>
  <a href="/beyond-tv/source-safety.php" style="padding:6px 14px;border-radius:999px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.16);color:#e2e8f0;font-weight:700;font-size:13px;text-decoration:none;white-space:nowrap;">Source Safety</a>
</nav>
<main>
<?php
$posterCatalog = json_decode((string)@file_get_contents(__DIR__ . '/data/catalog.json'), true) ?: [];
$reviewsData = json_decode((string)@file_get_contents(__DIR__ . '/data/reviews.json'), true) ?: [];
$publishedReviewSlugs = array_keys(array_filter($reviewsData, static fn($r) => is_array($r) && ($r['status'] ?? '') === 'published'));
$excludeFeatured = ['summer-wars', 'hells-kitchen-season-1', 'hells-kitchen-season-3', 'tooth-fairy', 'dogma'];
$featuredItems = array_values(array_filter($posterCatalog, static fn($i) => empty($i['is_original']) && !in_array((string)($i['slug'] ?? ''), $excludeFeatured, true) && ((string)($i['approved_at'] ?? '') >= '2026-12-17' || !empty($i['poster_url']) || !empty($i['thumbnail']))));
usort($featuredItems, static fn($a, $b) => (!empty($b['new_addition']) <=> !empty($a['new_addition'])) ?: ((string)($b['approved_at'] ?? '') <=> (string)($a['approved_at'] ?? '')));
$originalsItems = array_values(array_filter($posterCatalog, static fn($i) => !empty($i['is_original']) || ($i['channel_slug'] ?? '') === 'beyond-after-dark' || in_array((string)($i['slug'] ?? ''), $publishedReviewSlugs, true)));
usort($originalsItems, static fn($a, $b) => (!empty($b['is_original']) <=> !empty($a['is_original'])));
$posterRows = [
    'Featured' => array_slice($featuredItems, 0, 24),
    'Beyond Originals' => $originalsItems,
];
foreach ($posterRows as $rowTitle => $rowItems):
    if (empty($rowItems)) continue;
?>
<section class="btv-shell" aria-label="<?=htmlspecialchars($rowTitle)?>" style="margin-top:16px;">
  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
    <strong style="font-size:.95rem;letter-spacing:.04em;text-transform:uppercase;color:#e2e8f0;"><?=htmlspecialchars($rowTitle)?></strong>
    <a href="/beyond-tv/browse.php" style="font-size:.82rem;color:#c4b5fd;text-decoration:none;font-weight:700;">View Full Library →</a>
  </div>
  <div style="display:flex;gap:12px;overflow-x:auto;scroll-snap-type:x mandatory;padding-bottom:8px;">
    <?php foreach($rowItems as $pItem):
      $pSlug = (string)($pItem['slug'] ?? '');
      $pUrl = '/beyond-tv/api/poster.php?slug=' . rawurlencode($pSlug);
      $pBadge = !empty($pItem['provider']) ? strtoupper((string)$pItem['provider']) : (!empty($pItem['watch_url']) ? 'FREE' : '');
      if ($pBadge === '' && in_array($pSlug, $publishedReviewSlugs, true) && isset($reviewsData[$pSlug]['score'])) {
        $pBadge = '★ ' . rtrim(rtrim(number_format((float)$reviewsData[$pSlug]['score'], 1, '.', ''), '0'), '.');
      }
    ?>
      <a href="/beyond-tv/title.php?slug=<?=urlencode($pSlug)?>" style="flex:0 0 132px;width:132px;scroll-snap-align:start;text-decoration:none;color:#fff;display:flex;flex-direction:column;gap:6px;">
        <div style="position:relative;width:132px;aspect-ratio:2/3;border-radius:12px;overflow:hidden;border:1px solid rgba(255,255,255,.15);background:<?=htmlspecialchars((string)($pItem['gradient'] ?? '#111'))?>;box-shadow:0 8px 20px rgba(0,0,0,.4);">
          <img src="<?=htmlspecialchars($pUrl)?>" alt="<?=htmlspecialchars((string)($pItem['title'] ?? 'Poster'))?>" loading="lazy" style="width:100%;height:100%;object-fit:cover;display:block;">
          <?php if ($pBadge !== ''): ?>
            <span style="position:absolute;top:6px;left:6px;padding:2px 6px;border-radius:6px;background:rgba(15,23,42,.88);border:1px solid rgba(196,181,253,.45);color:#e9d5ff;font-size:10px;font-weight:800;letter-spacing:.04em;"><?=htmlspecialchars($pBadge)?></span>
          <?php endif; ?>
        </div>
        <span style="font-size:.76rem;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?=htmlspecialchars((string)($pItem['title'] ?? 'Title'))?></span>
      </a>
    <?php endforeach; ?>
  </div>
</section>
<?php endforeach; ?>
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
<?php
$homeLiveControls = [
    'beyond-after-dark' => ['theme'=>'after-dark','endpoint'=>'/beyond-tv/api/channel-stream.php?slug=beyond-after-dark','embed'=>'/beyond-tv/embed-player.php?slug=beyond-after-dark','icon'=>'moon-star','now'=>'Loading the live program...','next'=>'Live schedule connecting'],
    'beyond-cartoons' => ['theme'=>'cartoons','endpoint'=>'/beyond-tv/api/beyond-cartoons-live.php','icon'=>'tv'],
    'yugioh-tv' => ['theme'=>'anime','endpoint'=>'/beyond-tv/api/anime-live.php','icon'=>'zap'],
    'classic-cinema' => ['theme'=>'cinema','endpoint'=>'/beyond-tv/api/movies-live.php','embed'=>'/beyond-tv/movie-player.php','icon'=>'clapperboard','now'=>'Loading the live feature...','next'=>'Next movie loading','sync'=>'7200000'],
    'beyond-comedy' => ['theme'=>'comedy','endpoint'=>'/beyond-tv/api/channel-stream.php?slug=beyond-comedy','embed'=>'/beyond-tv/embed-player.php?slug=beyond-comedy','icon'=>'laugh','now'=>'Loading the live program...','next'=>'Live schedule connecting'],
    'beyond-family' => ['theme'=>'family','endpoint'=>'/beyond-tv/api/channel-stream.php?slug=beyond-family','embed'=>'/beyond-tv/embed-player.php?slug=beyond-family','icon'=>'sparkles','now'=>'Loading the live program...','next'=>'Live schedule connecting'],
    'bubble-guppies' => ['theme'=>'preschool','endpoint'=>'/beyond-tv/api/bluey-live.php','icon'=>'paw-print','now'=>'Loading the preschool schedule...','next'=>'Next preschool program loading'],
    'preschool-francais' => ['theme'=>'preschool-fr','endpoint'=>'/beyond-tv/api/channel-stream.php?slug=preschool-francais','embed'=>'/beyond-tv/embed-player.php?slug=preschool-francais','icon'=>'languages','now'=>'Caillou en francais','next'=>'Histoires educatives en francais'],
    'space-tv' => ['theme'=>'space','endpoint'=>'/beyond-tv/api/space-live.php','icon'=>'satellite','now'=>'NASA space programming','next'=>'See the daily schedule'],
    'beyond-health' => ['theme'=>'health','endpoint'=>'/beyond-tv/api/schedule-live.php?slug=beyond-health','icon'=>'heart-pulse'],
    'mrbeast-tv' => ['theme'=>'daily-breath','endpoint'=>'/beyond-tv/api/channel-stream.php?slug=mrbeast-tv','icon'=>'leaf'],
    'daily-breath-torah' => ['theme'=>'daily-breath','endpoint'=>'/beyond-tv/api/channel-stream.php?slug=daily-breath-torah','icon'=>'book-open'],
    'daily-breath-quran' => ['theme'=>'daily-breath','endpoint'=>'/beyond-tv/api/channel-stream.php?slug=daily-breath-quran','icon'=>'book-open'],
    'redbull-tv' => ['theme'=>'tattoo','endpoint'=>'/beyond-tv/api/schedule-live.php?slug=redbull-tv','icon'=>'pen-tool'],
    'beyond-mystery' => ['theme'=>'technology','endpoint'=>'/beyond-tv/api/schedule-live.php?slug=beyond-mystery','icon'=>'cpu'],
    'beyond-french' => ['theme'=>'french','endpoint'=>'/beyond-tv/api/channel-stream.php?slug=beyond-french','icon'=>'languages','now'=>'Français du Jour · Daily French of the Day','next'=>'Pronunciation Lab & Francophone Culture'],
    'global-news' => ['theme'=>'news','endpoint'=>'/beyond-tv/api/schedule-live.php?slug=global-news','embed'=>'/beyond-tv/embed-player.php?slug=global-news','icon'=>'newspaper','now'=>'Global National & Regional Broadcasts','next'=>'Global News Morning · Live & Rotating Coverage'],
];
$homeChannelIcons = [
    'newspaper' => '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/><path d="M18 14h-8"/><path d="M15 18h-5"/><path d="M10 6h8v4h-8V6Z"/></svg>',
    'moon-star' => '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9"/><path d="M20 3v4"/><path d="M22 5h-4"/></svg>',
    'tv' => '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="15" x="2" y="7" rx="2" ry="2"/><polyline points="17 2 12 7 7 2"/></svg>',
    'zap' => '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 14a1 1 0 0 1-.78-1.63l9.9-10.2a.5.5 0 0 1 .86.46l-1.92 6.02A1 1 0 0 0 13 10h7a1 1 0 0 1 .78 1.63l-9.9 10.2a.5.5 0 0 1-.86-.46l1.92-6.02A1 1 0 0 0 11 14z"/></svg>',
    'clapperboard' => '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.2 6 3 11l-.9-2.4c-.3-1.1.3-2.2 1.3-2.5l13.5-4c1.1-.3 2.2.3 2.5 1.3Z"/><path d="m6.2 5.3 3.1 3.9"/><path d="m12.4 3.4 3.1 4"/><path d="M3 11h18v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/></svg>',
    'laugh' => '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M18 13a6 6 0 0 1-6 5 6 6 0 0 1-6-5h12Z"/><line x1="9" x2="9.01" y1="9" y2="9"/><line x1="15" x2="15.01" y1="9" y2="9"/></svg>',
    'sparkles' => '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9.937 15.5A2 2 0 0 0 8.5 14.063l-6.135-1.582a.5.5 0 0 1 0-.962L8.5 9.936A2 2 0 0 0 9.937 8.5l1.582-6.135a.5.5 0 0 1 .963 0L14.063 8.5A2 2 0 0 0 15.5 9.937l6.135 1.581a.5.5 0 0 1 0 .964L15.5 14.063a2 2 0 0 0-1.437 1.437l-1.582 6.135a.5.5 0 0 1-.963 0z"/><path d="M20 3v4"/><path d="M22 5h-4"/><path d="M4 17v2"/><path d="M5 18H3"/></svg>',
    'paw-print' => '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="4" r="2"/><circle cx="18" cy="8" r="2"/><circle cx="20" cy="16" r="2"/><path d="M9 10a5 5 0 0 1 5 5v3.5a3.5 3.5 0 0 1-6.84 1.045Q6.52 17.48 4.46 16.84A3.5 3.5 0 0 1 5.5 10Z"/></svg>',
    'languages' => '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 8 6 6"/><path d="m4 14 6-6 2-3"/><path d="M2 5h12"/><path d="M7 2h1"/><path d="m22 22-5-10-5 10"/><path d="M14 18h6"/></svg>',
    'satellite' => '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13 7 9 3 5 7l4 4"/><path d="m17 11 4 4-4 4-4-4"/><path d="m8 12 4 4 6-6-4-4Z"/><path d="m16 8 3-3"/><path d="M9 21a6 6 0 0 0-6-6"/></svg>',
    'heart-pulse' => '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/><path d="M3.22 12H9.5l.5-1 2 4.5 2-7 1.5 3.5h5.27"/></svg>',
    'leaf' => '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/></svg>',
    'book-open' => '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 7v14"/><path d="M3 18a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h5a4 4 0 0 1 4 4 4 4 0 0 1 4-4h5a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1h-6a3 3 0 0 0-3 3 3 3 0 0 0-3-3z"/></svg>',
    'pen-tool' => '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15.707 21.293a1 1 0 0 1-1.414 0l-1.586-1.586a1 1 0 0 1 0-1.414l5.586-5.586a1 1 0 0 1 1.414 0l1.586 1.586a1 1 0 0 1 0 1.414z"/><path d="m18 13-1.375-6.874a1 1 0 0 0-.746-.776L3.235 2.028a1 1 0 0 0-1.207 1.207L5.35 15.879a1 1 0 0 0 .776.746L13 18"/><path d="m2.3 2.3 7.286 7.286"/><circle cx="11" cy="11" r="2"/></svg>',
    'cpu' => '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="16" height="16" x="4" y="4" rx="2"/><rect width="6" height="6" x="9" y="9" rx="1"/><path d="M15 2v2"/><path d="M15 20v2"/><path d="M2 15h2"/><path d="M2 9h2"/><path d="M20 15h2"/><path d="M20 9h2"/><path d="M9 2v2"/><path d="M9 20v2"/></svg>',
];
?>
<section class="home-live-stage" data-channel-theme="after-dark" data-sync-owner="page" data-tv-version="<?=htmlspecialchars($releaseVersion)?>" data-tv-build="<?=$releaseBuild?>" aria-labelledby="homeLiveHeading">
  <div class="home-live-stage__background" aria-hidden="true"></div>
  <div class="home-live-stage__inner">
    <header class="home-live-stage__top">
      <div>
        <span class="home-live-kicker" id="homeLiveKicker"><i></i> Beyond TV <?=htmlspecialchars($releaseVersion)?> Demo · Channel 1 live</span>
        <h2 id="homeLiveHeading">Beyond After Dark is playing now.</h2>
        <p id="homeLiveDescription"><strong>🌙 Connecting to the live program…</strong> · Synchronized premium channel preview · Vancouver time</p>
      </div>
      <div class="home-live-actions">
        <a class="home-live-button secondary" href="#guide">TV Guide</a>
        <a class="home-live-button" href="/beyond-tv/channel.php?slug=beyond-after-dark" id="homeLiveOpen">Watch full channel →</a>
      </div>
    </header>

    <div class="home-live-player">
      <iframe id="homeBeyondTvPlayer" src="<?=htmlspecialchars($tvBase)?>embed-player.php?slug=beyond-tv-live" title="Beyond TV Live 24-Hour Broadcast" allow="autoplay; fullscreen; picture-in-picture" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen loading="lazy"></iframe>
      <img id="homeBeyondTvImage" style="display:none;width:100%;height:100%;object-fit:cover;" alt="Daily Breath TV artwork">
      <div id="homeBeyondTvFallbackSlate" class="home-fallback-slate" hidden aria-live="polite">
        <div class="fallback-slate-card">
          <span class="fallback-badge" id="fallbackBadge">Verse of the Day</span>
          <h3 class="fallback-reference" id="fallbackReference">Proverbs 18:10</h3>
          <blockquote class="fallback-verse" id="fallbackVerse">“The LORD’s name is a strong tower: the righteous run to him, and are safe.”</blockquote>
          <div class="fallback-divider" aria-hidden="true"></div>
          <h4 class="fallback-devotional-title" id="fallbackDevotionalTitle">A Strong Tower</h4>
          <p class="fallback-devotional-text" id="fallbackDevotionalText">A tower does not make the storm imaginary. It offers shelter while the storm is real. Faith can be like that: not denial, but a trusted place to bring fear, grief, and uncertainty.</p>
          <div class="fallback-source" id="fallbackSource">Daily Breath TV · Original broadcast fallback</div>
        </div>
      </div>
      <video id="homeBeyondTvVideo" controls autoplay muted playsinline preload="metadata" hidden></video>
      <div id="homeLivePlayerStatus" role="status" hidden style="position:absolute;inset:0;display:grid;place-items:center;padding:24px;text-align:center;background:#090b16;color:#fff;font-weight:700">Connecting to the live program…</div>
    </div>

    <div class="home-live-meta">
      <div><span class="live-dot"></span><b id="homeLiveChannelName">Beyond After Dark</b><span id="homeLiveNow">Loading live schedule…</span></div>
      <span class="home-live-clock">Live schedule · America/Vancouver</span>
    </div>

    <div class="home-live-switch" role="group" aria-label="Choose a Beyond TV channel">
      <?php foreach ($demoChannels as $homeLiveIndex => $homeLiveChannel):
        $homeLiveSlug = (string)($homeLiveChannel['slug'] ?? '');
        $homeLiveControl = $homeLiveControls[$homeLiveSlug] ?? [
            'theme' => $homeLiveSlug,
            'endpoint' => '/beyond-tv/api/schedule-live.php?slug=' . rawurlencode($homeLiveSlug),
            'embed' => '/beyond-tv/embed-player.php?slug=' . rawurlencode($homeLiveSlug),
            'icon' => 'tv',
        ];
        $homeLiveLabel = (string)($homeLiveChannel['short_name'] ?? $homeLiveChannel['name'] ?? 'Channel');
        $homeIconSlug = (string)($homeLiveControl['icon'] ?? 'tv');
      ?>
      <button type="button"<?=$homeLiveIndex === 0 ? ' class="active"' : ''?> data-home-channel="<?=htmlspecialchars((string)$homeLiveControl['theme'])?>" data-channel-slug="<?=htmlspecialchars($homeLiveSlug)?>" data-channel-number="<?=htmlspecialchars((string)($homeLiveChannel['display_number'] ?? ($homeLiveIndex + 1)))?>" data-channel-name="<?=htmlspecialchars((string)($homeLiveChannel['name'] ?? 'Beyond TV'))?>" data-endpoint="<?=htmlspecialchars((string)$homeLiveControl['endpoint'])?>"<?php if (!empty($homeLiveControl['embed'])): ?> data-embed="<?=htmlspecialchars((string)$homeLiveControl['embed'])?>"<?php endif; ?><?php if (!empty($homeLiveControl['sync'])): ?> data-sync-ms="<?=htmlspecialchars((string)$homeLiveControl['sync'])?>"<?php endif; ?> data-now="<?=htmlspecialchars((string)($homeLiveControl['now'] ?? $homeLiveChannel['now'] ?? 'Loading the live program...'))?>" data-next="<?=htmlspecialchars((string)($homeLiveControl['next'] ?? $homeLiveChannel['up_next'] ?? 'Live schedule connecting'))?>" data-icon-name="<?=htmlspecialchars($homeIconSlug)?>" data-open="/beyond-tv/channel.php?slug=<?=urlencode($homeLiveSlug)?>"><span class="home-live-switch__icon" aria-hidden="true"><?=$homeChannelIcons[$homeIconSlug] ?? '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect width="20" height="15" x="2" y="7" rx="2"/></svg>'?></span><span class="home-live-switch__number"><?=str_pad((string)($homeLiveChannel['display_number'] ?? ($homeLiveIndex + 1)), 2, '0', STR_PAD_LEFT)?></span><span class="home-live-switch__label"><?=htmlspecialchars($homeLiveLabel)?></span></button>
      <?php endforeach; ?>
    </div>
  </div>
</section>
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
</main><footer class="footer btv-shell"><strong>BEYOND TV</strong><span><?=$demoChannelCount?> curated channels · Free on the web · America/Vancouver</span><a href="/beyond-tv/browse.php">Explore the library →</a><a href="/beyond-tv/source-safety.php">Source Safety & reports</a></footer><script src="/beyond-tv/assets/js/video-ads.js?v=1.2.0"></script><script src="/beyond-tv/assets/js/app.js?v=1.2.0"></script><script>if('serviceWorker' in navigator){window.addEventListener('load',()=>navigator.serviceWorker.register('/beyond-tv/service-worker.js',{scope:'/beyond-tv/'}).catch(()=>{}));}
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
</script>
<script>
(function(){
 const frame=document.getElementById('homeBeyondTvPlayer');
 const video=document.getElementById('homeBeyondTvVideo');
 const stage=document.querySelector('.home-live-stage');
 if(!frame||!video||!stage)return;
 const buttons=[...stage.querySelectorAll('[data-home-channel]')];
 const name=document.getElementById('homeLiveChannelName');
 const now=document.getElementById('homeLiveNow');
 const open=document.getElementById('homeLiveOpen');
 const kicker=document.getElementById('homeLiveKicker');
 const heading=document.getElementById('homeLiveHeading');
 const description=document.getElementById('homeLiveDescription');
 const clock=stage.querySelector('.home-live-clock');
 const playerStatus=document.getElementById('homeLivePlayerStatus');
 const sound=null;
 const tvVersion=stage.dataset.tvVersion||'1.1.1';
 const EPISODE_SYNC_MS=30*60*1000;
 const LONG_FORM_SYNC_MS=2*60*60*1000;
 const longFormChannels=new Set(['space','ancient','cinema','health','comedy','family']);
 let syncTimer=0;
 let nextSyncAt=0;
 let soundOn=false;
 function setSound(enabled){
   soundOn=enabled;
   video.muted=!enabled;
   if(enabled){video.volume=1;video.play().catch(()=>{});}
   frame.contentWindow?.postMessage({type:'beyond-tv:sound',enabled},window.location.origin);
   if(sound){sound.setAttribute('aria-pressed',String(enabled));sound.innerHTML=enabled?'<span aria-hidden="true">🔊</span> Sound on':'<span aria-hidden="true">🔇</span> Sound off';}
 }
 const clean=value=>String(value||'').replace(/[&<>"']/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
 function syncInterval(button){
   const explicit=Number(button?.dataset.syncMs||0);
   if(Number.isFinite(explicit)&&explicit>=60000)return explicit;
   return longFormChannels.has(button?.dataset.homeChannel||'')?LONG_FORM_SYNC_MS:EPISODE_SYNC_MS;
 }
 function updateClock(button){
   if(!clock)return;
   clock.textContent=(syncInterval(button)===LONG_FORM_SYNC_MS?'Long-form sync · every 2 hours':'Episode sync · every 30 minutes')+' · America/Vancouver';
 }
 function render(button,state={}){
   stage.dataset.channelTheme=button.dataset.homeChannel||'cartoons';
   const channelName=button.dataset.channelName||'Beyond TV';
   const channelNumber=button.dataset.channelNumber||'';
    const channelState=state.channel||{};
    const current=state.current||state.playing||{};
    const next=state.next||{};
    const source=Array.isArray(state.sources)?state.sources[0]:null;
    const block=current.title||state.episode_title||channelState.programme||state.programme||button.dataset.now||'Live now';
    const lineup=current.lineup||state.episode_title||'';
    const upNext=next.title||channelState.up_next||state.up_next||button.dataset.next||'';
    const iconName=button.dataset.iconName||'tv';
    const sourceType=String(source?.type||'').toLowerCase();
    let embed=sourceType==='youtube'?source.url:(state.player_url||state.embed_url||button.dataset.embed||'');
    if(sourceType==='youtube'&&embed){
      const scheduledUrl=new URL(embed,window.location.href);
      const offset=Math.max(0,Math.floor(Number(state.start_offset||0)));
      if(offset)scheduledUrl.searchParams.set('start',String(offset));
      embed=scheduledUrl.href;
    }
    const playerOwnsEmbed=Boolean(button.dataset.embed);
    const directVideo=!playerOwnsEmbed&&source&&sourceType!=='youtube'?source.url:'';
    const imageEl=document.getElementById('homeBeyondTvImage');
    const fallbackSlate=document.getElementById('homeBeyondTvFallbackSlate');
    const isImageSource=source&&(/\.(png|jpe?g|webp)$/i.test(source.url||'')||source.type==='image'||source.is_fallback);

    if(isImageSource){
      frame.hidden=true;
      if(imageEl){imageEl.src=source.url;imageEl.style.display='block';}
      if(playerStatus)playerStatus.hidden=true;
      const audioUrl=source.audio_url||'/dailybreath/assets/audio/ambient-calm.mp3';
      const nextAudio=new URL(audioUrl,window.location.href).href;
      if(video.src!==nextAudio)video.src=nextAudio;
      video.hidden=true;
      video.play().catch(()=>{});

      if(fallbackSlate){
        const ref=source.verse_reference||current.verse_reference||'Proverbs 18:10';
        const verse=source.verse_text||current.verse_text||'The LORD’s name is a strong tower: the righteous run to him, and are safe.';
        const devTitle=source.devotional_title||current.devotional_title||'A Strong Tower';
        const devText=source.devotional_text||current.devotional_text||'A tower does not make the storm imaginary. It offers shelter while the storm is real. Faith can be like that: not denial, but a trusted place to bring fear, grief, and uncertainty.';
        const badge=source.badge_label||current.badge_label||(button.dataset.homeChannel==='french'?'Français du Jour · French of the Day':(button.dataset.homeChannel==='daily-breath'?'Sacred Verse of the Day':'Fallback Programming'));
        const sourceLabel=source.creator||'Daily Breath TV · Original broadcast fallback';

        const badgeEl=document.getElementById('fallbackBadge');
        const refEl=document.getElementById('fallbackReference');
        const verseEl=document.getElementById('fallbackVerse');
        const devTitleEl=document.getElementById('fallbackDevotionalTitle');
        const devTextEl=document.getElementById('fallbackDevotionalText');
        const sourceEl=document.getElementById('fallbackSource');

        if(badgeEl)badgeEl.textContent=badge;
        if(refEl)refEl.textContent=ref;
        if(verseEl)verseEl.textContent=verse.startsWith('“')?verse:`“${verse}”`;
        if(devTitleEl)devTitleEl.textContent=devTitle;
        if(devTextEl)devTextEl.textContent=devText;
        if(sourceEl)sourceEl.textContent=sourceLabel;
        stage.dataset.channelTradition=source.tradition||(button.dataset.homeChannel==='french'?'french':'bible');
        fallbackSlate.hidden=false;
      }
    }else if(directVideo){
      if(fallbackSlate)fallbackSlate.hidden=true;
      if(imageEl)imageEl.style.display='none';
      frame.hidden=true;
      video.hidden=false;
      if(playerStatus)playerStatus.hidden=true;
      const nextSrc=new URL(directVideo,window.location.href).href;
      if(video.src!==nextSrc){
        video.src=nextSrc;
        video.addEventListener('loadedmetadata',()=>{
          const offset=Math.max(0,Number(state.start_offset||0));
          if(offset&&Number.isFinite(video.duration)&&offset<video.duration)video.currentTime=offset;
        },{once:true});
      }
      video.play().catch(()=>{});
    }else if(embed){
      if(fallbackSlate)fallbackSlate.hidden=true;
      if(imageEl)imageEl.style.display='none';
      video.pause();
      video.hidden=true;
      frame.hidden=false;
      if(playerStatus)playerStatus.hidden=true;
      const withApi=/youtube(?:-nocookie)?\.com/.test(embed)&&!embed.includes('enablejsapi=1')?embed+(embed.includes('?')?'&':'?')+'enablejsapi=1':embed;
      const nextSrc=new URL(withApi,window.location.href).href;
      if(frame.src!==nextSrc)frame.src=nextSrc;
    }
    if(source?.duration){
      const remaining=Math.max(60,Number(source.duration)-Math.max(0,Number(state.start_offset||0)));
      button.dataset.syncMs=String(remaining*1000);
      button.dataset.adBreak='1';
    }
   const sourceKey=String(state.source_key||current.source_key||'');
   if(sourceKey)button.dataset.streamKey=sourceKey;
   const homeChannelIcons = <?=json_encode($homeChannelIcons, JSON_UNESCAPED_SLASHES)?>;
   const descIcon = homeChannelIcons[iconName] || '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect width="20" height="15" x="2" y="7" rx="2"/></svg>';
   name.textContent=channelName;
   now.textContent=block;
   kicker.innerHTML='<i></i> Beyond TV '+clean(tvVersion)+' Demo · Channel '+clean(channelNumber)+' live';
   heading.textContent=channelName+' is playing now.';
   description.innerHTML='<strong><span class="home-live-description__icon" aria-hidden="true">'+descIcon+'</span>'+clean(block)+'</strong>'+(lineup&&lineup!==block?' · '+clean(lineup):'')+(upNext?' · Up next: '+clean(upNext):'')+' · Vancouver time';
   open.href=button.dataset.open||'/beyond-tv/';
 }
 function schedule(button){
   if(syncTimer)window.clearTimeout(syncTimer);
   const delay=syncInterval(button);
   nextSyncAt=Date.now()+delay;
   syncTimer=window.setTimeout(()=>{
     const refresh=()=>{if(button.classList.contains('active'))tune(button)};
     if(button.dataset.adBreak==='1'&&window.BeyondTVAds?.playBreak){
       window.BeyondTVAds.playBreak({container:stage.querySelector('.home-live-player'),contentVideo:video,duration:300}).then(refresh);
     }else refresh();
   },delay);
   updateClock(button);
 }
 async function tune(button,{refreshState=true}={}){
   const previous=stage.querySelector('[data-home-channel].active');
   if(previous!==button){
     video.pause();
     video.removeAttribute('src');
     video.load();
     video.hidden=true;
     if(!button.dataset.embed){
       frame.src='about:blank';
       frame.hidden=true;
     }
     if(playerStatus){playerStatus.textContent='Connecting to the live program…';playerStatus.hidden=false;}
   }
   buttons.forEach(item=>{
     const isActive=item===button;
     item.classList.toggle('active',isActive);
     item.setAttribute('aria-pressed',String(isActive));
   });
   render(button);
   const playerOwnsSchedule=String(button.dataset.embed||'').startsWith('/beyond-tv/embed-player.php');
   if(!refreshState||playerOwnsSchedule||!button.dataset.endpoint){schedule(button);return;}
   const requestedEndpoint=button.dataset.endpoint;
   try{
     const response=await fetch(requestedEndpoint,{cache:'no-store'});
     if(!response.ok)throw new Error('HTTP '+response.status);
     const data=await response.json();
     if(button.classList.contains('active')){
       const playbackState={...(data.state||data)};
       if(Array.isArray(data.sources))playbackState.sources=data.sources;
       if(data.start_offset!==undefined)playbackState.start_offset=data.start_offset;
       if(data.player_url)playbackState.player_url=data.player_url;
       render(button,playbackState);
     }
   }catch(error){
     console.warn('Beyond TV channel refresh unavailable',error);
     if(button.classList.contains('active')&&frame.hidden&&video.hidden&&playerStatus){
       playerStatus.textContent='Preview unavailable. Open the full channel to watch.';
       playerStatus.hidden=false;
     }
   }
   finally{if(button.classList.contains('active'))schedule(button);}
 }
 buttons.forEach(button=>button.addEventListener('click',()=>tune(button)));
 if(sound)sound.addEventListener('click',()=>setSound(!soundOn));
 video.addEventListener('ended',()=>{
   const active=stage.querySelector('[data-home-channel].active');
   if(!active)return;
   if(syncTimer)window.clearTimeout(syncTimer);
   const refresh=()=>{if(active.classList.contains('active'))tune(active)};
   if(window.BeyondTVAds?.playBreak){
     window.BeyondTVAds.playBreak({container:stage.querySelector('.home-live-player'),contentVideo:video,duration:300}).then(refresh);
   }else refresh();
 });
 window.addEventListener('message',event=>{
   if(event.origin!==window.location.origin||event.source!==frame.contentWindow)return;
   if(event.data?.type!=='beyond-tv:state'||typeof event.data.slug!=='string')return;
   const active=stage.querySelector('[data-home-channel].active');
   if(active?.dataset.channelSlug===event.data.slug)render(active,event.data.state||{});
 });
 window.addEventListener('beyond-tv:change-channel',()=>{
   const active=stage.querySelector('[data-home-channel].active');
   const index=Math.max(0,buttons.indexOf(active));
   const next=buttons[(index+1)%buttons.length];
   if(next)tune(next);
 });
 const initial=stage.querySelector('[data-home-channel].active');
 if(initial)tune(initial,{refreshState:false});
 document.addEventListener('visibilitychange',()=>{
   if(document.hidden||!nextSyncAt||Date.now()<nextSyncAt)return;
   const active=stage.querySelector('[data-home-channel].active');
   if(active)tune(active);
 });
})();
</script><script src="/assets/js/visitor-analytics.js" defer></script></body></html>
