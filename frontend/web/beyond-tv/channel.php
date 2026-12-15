<?php
declare(strict_types=1);
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
require_once __DIR__ . '/includes/anime-schedule.php';
require_once __DIR__ . '/includes/beyond-cartoons-schedule.php';
require_once __DIR__ . '/includes/classic-schedule.php';
require_once __DIR__ . '/includes/space-schedule.php';
require_once __DIR__ . '/includes/movies-schedule.php';
require_once __DIR__ . '/includes/eight-channel-guide.php';

require_once __DIR__ . '/../includes/ecosystem.php';
require_once __DIR__ . '/includes/my-list.php';
if (!empty($_SESSION['user_id'])) { beyond_track_app('Beyond TV'); }
$channels=json_decode((string)file_get_contents(__DIR__.'/data/channels.json'),true)?:[];
$slug=(string)($_GET['slug']??''); $channel=null; foreach($channels as $candidate){if(($candidate['slug']??'')===$slug){$channel=$candidate;break;}}
if(!$channel){http_response_code(404);$channel=['name'=>'Channel not found','description'=>'This channel is unavailable.','icon'=>'📺','gradient'=>'linear-gradient(135deg,#222,#555)','now'=>'Unavailable','access'=>'guest'];}
$signedIn=!empty($_SESSION['user_id']);
$inMyList=$signedIn && $channel && ($channel['name'] ?? '') !== 'Channel not found' ? beyond_tv_my_list_has((int)$_SESSION['user_id'], 'channel', $slug) : false;
$isMoviesScheduled=(($channel['source_type']??'')==='scheduled_movies'); $moviesState=$isMoviesScheduled?beyond_movies_schedule_state():null;
$isAnimeChannel = $slug === 'yugioh-tv';
$channelNow = new DateTimeImmutable('now', new DateTimeZone('America/Vancouver'));
$channelHour = (int)$channelNow->format('G');
$channelDay = (int)$channelNow->format('z');
$animeState = $isAnimeChannel ? beyond_anime_schedule_state($channelNow) : null;
$channelNumber = str_pad((string)($channel['display_number'] ?? $channel['number'] ?? '1'), 2, '0', STR_PAD_LEFT);
$isPreview = ($channel['source_type'] ?? '') === 'placeholder';
$isDailyBreathChannel = in_array($slug, ['mrbeast-tv', 'daily-breath-torah', 'daily-breath-quran'], true);
$isSlatePreview = ($isPreview || $slug === 'beyond-french' || $slug === 'beyond-mystery') && !empty($channel['slate_file']);
$slateFile = basename((string)($channel['slate_file'] ?? ''));
$channelSlate = $slateFile !== '' ? (json_decode((string)@file_get_contents(__DIR__ . '/data/' . $slateFile), true) ?: []) : [];
$channelArt = [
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
$activeChannelArt = $channelArt[$slug] ?? ['channel-backgrounds-sprite.webp', '33.333% 0%'];
$isClassic=(in_array($slug, ['classic-cartoon-theater', 'beyond-retro-cartoons'], true) && (($channel['source_type']??'')!=='placeholder')); $isScheduled=(($channel['source_type']??'')==='scheduled_youtube'); $isSpaceScheduled=(($channel['source_type']??'')==='scheduled_space_youtube'); $scheduledState=$isScheduled?beyond_cartoons_schedule_state():($isSpaceScheduled?beyond_space_schedule_state():null); $isStream=!empty($channel['stream_endpoint']); $isExternal=!empty($channel['external_url']); $isCustomIframe=!empty($channel['embed_url']) || ($channel['source_type']??'') === 'custom_iframe_embed'; $customEmbedUrl = (string)($channel['embed_url'] ?? 'https://globalnews.ca/video/embed/12127351/'); $isPlaylistLive=(($channel['source_type']??'')==='youtube_playlist_live'); $isYouTubePlaylist=(($channel['source_type']??'')==='youtube_playlist_embed'); $isYouTube=(($channel['source_type']??'')==='youtube_embed'); $youtubeId=preg_replace('/[^A-Za-z0-9_-]/','',(string)($channel['youtube_id']??'')); $youtubeStart=max(0,(int)($channel['youtube_start']??0)); $youtubeAutoplay=!empty($channel['youtube_autoplay']); $youtubeMuted=!empty($channel['youtube_muted']); $youtubeParams=http_build_query(['autoplay'=>$youtubeAutoplay?1:0,'mute'=>$youtubeMuted?1:0,'playsinline'=>1,'rel'=>0,'modestbranding'=>1,'start'=>$youtubeStart]); $classicGuideState=beyond_classic_schedule_state(); $cartoonGuideState=beyond_cartoons_schedule_state(); $allGuideChannels=beyond_tv_eight_channel_guide($classicGuideState,$cartoonGuideState); $channelGuide=null; foreach($allGuideChannels as $g){if($g['slug']===$slug){$channelGuide=$g;break;}}
$channelGuideBlock = ($channelGuide && !empty($channelGuide['rows'])) ? beyond_tv_guide_block($channelGuide['rows'], $channelHour) : null;
$channelNextGuideBlock = null;
if ($channelGuide && !empty($channelGuide['rows'])) {
    foreach ($channelGuide['rows'] as $rIdx => $r) {
        if ($channelHour >= (int)($r['start'] ?? 0) && $channelHour < (int)($r['end'] ?? 24)) {
            $channelNextGuideBlock = $channelGuide['rows'][($rIdx + 1) % count($channelGuide['rows'])] ?? null;
            break;
        }
    }
}
$youtubePlaylistId=preg_replace('/[^A-Za-z0-9_-]/','',(string)($channel['youtube_playlist_id']??'')); $youtubePlaylistVideoId=preg_replace('/[^A-Za-z0-9_-]/','',(string)($channel['youtube_playlist_video_id']??''));
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="theme-color" content="#070914"><script>(function(){try{const t=localStorage.getItem('beyond-tv-theme');document.documentElement.dataset.tvTheme=['dark','light','sunset'].includes(t)?t:'dark';}catch(e){document.documentElement.dataset.tvTheme='dark';}})();</script><title><?=htmlspecialchars((string)$channel['name'])?> | Beyond TV</title><link rel="stylesheet" href="/beyond-tv/assets/css/app.css?v=3.0.7"><link rel="stylesheet" href="/beyond-tv/assets/css/video-ads.css?v=1.3.1"><style>.channel-page.shell{width:min(1440px,calc(100% - 28px))}.channel-page .player-shell{grid-template-columns:minmax(0,2.4fr) minmax(300px,.6fr);gap:24px}.channel-page .youtube-player-wrap,.channel-page .provider-player{min-height:0;aspect-ratio:16/9}.channel-page .youtube-player-wrap{border-radius:24px;box-shadow:0 28px 80px rgba(0,0,0,.42)}@media(max-width:980px){.channel-page .player-shell{grid-template-columns:1fr}.channel-page.shell{width:100%}.channel-page .app-back,.channel-page .channel-detail{margin-left:16px;margin-right:16px}.channel-page .youtube-player-wrap,.channel-page .provider-player{border-radius:0}}html[data-tv-theme="light"]{color-scheme:light}html[data-tv-theme="light"] body.tv-app{background:#f5f6fb;color:#171a2e}html[data-tv-theme="light"] .channel-detail,html[data-tv-theme="light"] .schedule-mini>div{background:#fff!important;color:#171a2e;border-color:#dfe3ef!important}html[data-tv-theme="light"] .channel-detail p,html[data-tv-theme="light"] .schedule-mini small{color:#535d76}.channel-theme-row{display:flex;justify-content:flex-end;margin:12px 16px}.channel-theme-toggle{min-height:42px;padding:0 14px;border-radius:12px;border:1px solid #3a3f55;background:#202438;color:#fff;font-weight:850;cursor:pointer}html[data-tv-theme="light"] .channel-theme-toggle{background:#fff;color:#171a2e;border-color:#cfd5e3}

html[data-tv-theme="sunset"]{color-scheme:dark}html[data-tv-theme="sunset"] .btv,html[data-tv-theme="sunset"] .classic-home,html[data-tv-theme="sunset"] body.tv-app{color:#fff7f2;background:radial-gradient(circle at 50% -10%,#7b2d58 0,#32133f 34%,#151326 72%)}html[data-tv-theme="sunset"] .btv:before{background:linear-gradient(180deg,rgba(78,25,70,.38),rgba(28,15,42,.88) 45%,#111325 80%)}html[data-tv-theme="sunset"] .btv-nav,html[data-tv-theme="sunset"] .classic-nav{background:rgba(40,17,43,.90);border-color:rgba(255,198,166,.18)}html[data-tv-theme="sunset"] .btv-btn,html[data-tv-theme="sunset"] .btv-theme-toggle,html[data-tv-theme="sunset"] .classic-btn,html[data-tv-theme="sunset"] .channel-theme-toggle{background:rgba(106,43,76,.45);border-color:rgba(255,205,176,.25);color:#fff7f2}html[data-tv-theme="sunset"] .now-panel,html[data-tv-theme="sunset"] .next-panel,html[data-tv-theme="sunset"] .live-chip,html[data-tv-theme="sunset"] .channel-switch,html[data-tv-theme="sunset"] .classic-info,html[data-tv-theme="sunset"] .guide-block,html[data-tv-theme="sunset"] .channel-card,html[data-tv-theme="sunset"] .release-note,html[data-tv-theme="sunset"] .channel-detail,html[data-tv-theme="sunset"] .schedule-mini>div{background:rgba(54,23,52,.90)!important;border-color:rgba(255,195,160,.20)!important;color:#fff7f2}html[data-tv-theme="sunset"] .epg{background:#2a1733;border-color:rgba(255,194,158,.20)}html[data-tv-theme="sunset"] .epg-cell{background:#321b3e;border-color:#5d3556;color:#fff7f2}html[data-tv-theme="sunset"] .epg-time,html[data-tv-theme="sunset"] .epg-channel,html[data-tv-theme="sunset"] .epg-corner{background:#402047;color:#ffd9c6}html[data-tv-theme="sunset"] .epg-program.current{background:#6e345e;box-shadow:inset 0 0 0 3px #ffb36b}html[data-tv-theme="sunset"] .channel-detail p,html[data-tv-theme="sunset"] .schedule-mini small,html[data-tv-theme="sunset"] .provider-status,html[data-tv-theme="sunset"] .clock-line{color:#e5bdb5}
.provider-player{position:relative}
.global-news-station-hub{margin-bottom:14px;background:rgba(10,27,58,.88);border:1px solid rgba(59,130,246,.45);border-radius:18px;padding:14px 16px;box-shadow:0 14px 38px rgba(0,0,0,.5)}
.station-hub-top{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:10px;flex-wrap:wrap}
.hub-tag{display:inline-flex;align-items:center;gap:6px;font-size:11px;font-weight:900;letter-spacing:.12em;text-transform:uppercase;color:#93c5fd;background:rgba(30,58,138,.65);padding:3px 11px;border-radius:999px;border:1px solid rgba(96,165,250,.4)}
.hub-caption{font-size:12px;color:#cbd5e1}
.station-chips-scroll{display:flex;gap:8px;overflow-x:auto;padding-bottom:6px;-webkit-overflow-scrolling:touch;scrollbar-width:thin}
.station-chip{flex:0 0 auto;display:inline-flex;align-items:center;gap:6px;padding:7px 13px;border-radius:10px;border:1px solid rgba(255,255,255,.16);background:rgba(15,23,42,.78);color:#e2e8f0;font-size:12.5px;font-weight:700;cursor:pointer;transition:all .2s ease;text-decoration:none}
.station-chip:hover{background:rgba(37,99,235,.35);border-color:rgba(147,197,253,.6);color:#fff}
.station-chip.is-active{background:linear-gradient(135deg,#1d4ed8,#2563eb);border-color:#93c5fd;color:#fff;box-shadow:0 0 16px rgba(37,99,235,.6)}
.station-active-meta{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:10px;padding-top:10px;border-top:1px solid rgba(255,255,255,.1);flex-wrap:wrap}
.station-active-meta strong{color:#fff;font-size:13.5px}
.station-active-meta span{color:#94a3b8;font-size:12px}
.fallback-slate{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;padding:clamp(12px,2.5vw,32px);z-index:3;pointer-events:none;box-sizing:border-box}
.fallback-slate[hidden]{display:none!important}
.fallback-slate-card{max-width:min(680px,86%);width:100%;background:rgba(7,24,16,.82);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);border:1px solid rgba(226,188,99,.4);border-radius:18px;padding:clamp(14px,2.5vw,28px) clamp(16px,3.2vw,36px);text-align:center;box-shadow:0 16px 40px rgba(0,0,0,.65),inset 0 0 20px rgba(226,188,99,.08);color:#fffdf7;pointer-events:auto;animation:fallbackSlateFadeIn .4s ease-out}
[data-tradition="torah"] .fallback-slate-card{background:rgba(10,24,50,.84);border-color:rgba(217,180,90,.45)}
[data-tradition="quran"] .fallback-slate-card{background:rgba(12,55,46,.84);border-color:rgba(218,179,90,.45)}
[data-tradition="french"] .fallback-slate-card{background:rgba(6,22,51,.9);border-color:rgba(79,142,247,.55);box-shadow:0 20px 50px rgba(0,0,0,.75),inset 0 0 30px rgba(35,115,255,.14)}
[data-tradition="french"] .fallback-badge{background:rgba(23,104,255,.24);border-color:rgba(79,142,247,.6);color:#92beff}
[data-tradition="french"] .fallback-reference{color:#ffffff}
[data-tradition="french"] .fallback-verse{color:#92beff}
[data-tradition="french"] .fallback-devotional-title{color:#ffcf40}
[data-tradition="french"] .fallback-source{color:rgba(146,190,255,.8)}
[data-tradition="tech"] .fallback-slate-card, [data-tradition="jaguar"] .fallback-slate-card{background:rgba(6,22,34,.92);border-color:rgba(13,148,136,.65);box-shadow:0 20px 50px rgba(0,0,0,.85),inset 0 0 30px rgba(13,148,136,.18)}
[data-tradition="tech"] .fallback-badge, [data-tradition="jaguar"] .fallback-badge{background:rgba(13,148,136,.25);border-color:rgba(45,212,191,.7);color:#2dd4bf}
[data-tradition="tech"] .fallback-reference, [data-tradition="jaguar"] .fallback-reference{color:#f0fdfa;font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;letter-spacing:-.02em}
[data-tradition="tech"] .fallback-verse, [data-tradition="jaguar"] .fallback-verse{color:#99f6e4;font-family:Inter,system-ui,sans-serif;font-style:normal;font-weight:600}
[data-tradition="tech"] .fallback-devotional-title, [data-tradition="jaguar"] .fallback-devotional-title{color:#a78bfa}
[data-tradition="tech"] .fallback-source, [data-tradition="jaguar"] .fallback-source{color:rgba(94,234,212,.85)}
@keyframes fallbackSlateFadeIn{from{opacity:0;transform:translateY(6px) scale(.98)}to{opacity:1;transform:translateY(0) scale(1)}}
.fallback-badge{display:inline-block;padding:3px 12px;border-radius:999px;background:rgba(226,188,99,.18);border:1px solid rgba(226,188,99,.45);color:#f5d77f;font-size:11px;font-weight:800;letter-spacing:.12em;text-transform:uppercase;margin-bottom:8px}
.fallback-reference{margin:0 0 8px 0;font-family:Georgia,serif;font-size:clamp(17px,2.1vw,24px);font-weight:700;color:#f5d77f;letter-spacing:.04em;text-shadow:0 2px 10px rgba(0,0,0,.9)}
.fallback-verse{margin:0 0 10px 0;padding:0;border:none;font-family:Georgia,serif;font-size:clamp(13.5px,1.6vw,18px);font-style:italic;line-height:1.48;color:#fffdf7;text-shadow:0 2px 8px rgba(0,0,0,.95)}
.fallback-divider{width:70px;height:1px;background:linear-gradient(90deg,transparent,rgba(226,188,99,.65),transparent);margin:8px auto}
.fallback-devotional-title{margin:0 0 5px 0;font-size:clamp(13px,1.3vw,15.5px);font-weight:700;color:#f5d77f;letter-spacing:.03em}
.fallback-devotional-text{margin:0 0 8px 0;font-size:clamp(11px,1.1vw,13px);line-height:1.48;color:#dde4d7;text-shadow:0 1px 6px rgba(0,0,0,.85);max-height:85px;overflow:hidden;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical}
.fallback-source{font-size:10px;color:rgba(245,215,127,.75);letter-spacing:.08em;text-transform:uppercase}
</style></head><body class="tv-app channel-view<?= $isDailyBreathChannel ? ' daily-breath-channel' : '' ?>" style="--channel-art:url('/beyond-tv/assets/img/<?=htmlspecialchars($activeChannelArt[0])?>');--channel-art-position:<?=htmlspecialchars($activeChannelArt[1])?>;--channel-gradient:<?=htmlspecialchars((string)($channel['gradient'] ?? 'linear-gradient(135deg,#511a62,#15215f)'))?>">
<div class="channel-ambient" aria-hidden="true"><span class="channel-ambient-art"></span><span class="channel-ambient-wash"></span><span class="channel-ambient-grid"></span></div>
<?php include __DIR__.'/partials/header.php'; ?>
<?php if($isSlatePreview): ?><style>
.slate-preview-player{aspect-ratio:16/9;min-height:320px;border-radius:24px;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;gap:14px;padding:28px}
.slate-preview-player.french-theme{background:linear-gradient(135deg,#122b5a,#f4f0e8 52%,#ab3147);color:#142346}
.slate-preview-player.daily-breath-theme{background:linear-gradient(135deg,#103c31,#416f4c 55%,#ccbd79);color:#fff9e9}
.slate-preview-player .preview-eyebrow{font-size:12px;font-weight:900;letter-spacing:.18em;text-transform:uppercase}
.slate-preview-player h2{font-size:clamp(32px,5vw,64px);margin:0}
.slate-preview-player p{max-width:560px;margin:0;font-weight:650}
.slate-preview-player a{margin-top:8px}
.slate-section{margin:32px 16px 64px}.slate-section h2{font-size:clamp(26px,3vw,40px)}
.slate-blocks,.slate-shows{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:16px}
.slate-blocks article,.slate-shows article{padding:20px;border:1px solid rgba(255,255,255,.18);border-radius:18px;background:rgba(45,23,57,.8)}
.slate-blocks h3,.slate-shows h3{margin:0 0 8px}.slate-blocks p,.slate-shows p{margin:7px 0;color:#e7d4dc}
.slate-preview-note{font-weight:750;color:#ffd3a0}.slate-shows{margin-top:16px}.slate-shows small{display:block;color:#e7d4dc;margin:6px 0 10px}
.slate-sample{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px;padding:0;list-style:none}.slate-sample li{padding:14px;border-radius:12px;background:rgba(45,23,57,.8)}
.slate-pipeline{padding:18px;border:1px solid rgba(255,255,255,.18);border-radius:16px;background:rgba(45,23,57,.8);line-height:1.9}
@media(max-width:980px){.slate-preview-player{border-radius:0}.slate-section{margin:28px 16px 52px}}
</style><?php endif; ?>
<main class="page shell channel-page"><div class="channel-top-bar" style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;flex-wrap:wrap;gap:10px;"><a class="back app-back" style="margin:0;" href="/beyond-tv/">← Back to channels</a><a class="studio-link-btn" href="/beyond-tv/studio.php?channel=<?=urlencode($slug)?>" style="display:inline-flex;align-items:center;gap:7px;padding:8px 16px;border-radius:12px;background:linear-gradient(135deg,rgba(99,102,241,.35),rgba(168,85,247,.35));border:1px solid rgba(168,85,247,.55);color:#fff;text-decoration:none;font-weight:800;font-size:0.84rem;box-shadow:0 4px 15px rgba(99,102,241,.3);transition:all .2s ease;">🎙️ Watch in 3D Studio</a>
<button class="btn btn-secondary" type="button" onclick="window.BeyondTVPiP?.open()">📌 Mini PiP</button></div>
<section class="player-shell real-channel">
<?php if($isClassic): ?><div class="youtube-player-wrap"><iframe class="youtube-player" src="<?=htmlspecialchars((string)$classicGuideState['embed_url'])?>" title="Beyond Retro Cartoons live rotation" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe></div><div class="playlist-actions"><span class="source-pill">LIVE · VANCOUVER TIME</span><span><?=htmlspecialchars((string)$classicGuideState['current']['title'])?> · joins in progress</span></div>
<?php elseif(($isScheduled || $isSpaceScheduled) && $scheduledState): ?>
<?php if($isSpaceScheduled && !empty($scheduledState['player_url'])): ?><div class="youtube-player-wrap"><iframe class="youtube-player" src="<?=htmlspecialchars((string)$scheduledState['player_url'])?>" title="Space TV scheduled programming" allow="autoplay; fullscreen; picture-in-picture" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe></div><div class="playlist-actions"><span class="source-pill"><?=htmlspecialchars((string)($scheduledState['source_label']??'NASA SVS · VANCOUVER TIME'))?></span><span><?=htmlspecialchars((string)($scheduledState['current']['lineup']??$scheduledState['current']['title']))?> · joins in progress</span></div>
<?php else: ?><div class="youtube-player-wrap"><iframe class="youtube-player" src="<?=htmlspecialchars((string)$scheduledState['embed_url'])?>" title="<?=htmlspecialchars((string)$channel['name'])?> scheduled programming" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe></div><div class="playlist-actions"><span class="source-pill"><?=$isSpaceScheduled?'NASA VIDEOS · VANCOUVER TIME':'LIVE · VANCOUVER TIME'?></span><span><?=htmlspecialchars((string)($isSpaceScheduled?$scheduledState['current']['title']:($scheduledState['playing']['title']??$scheduledState['current']['title'])))?><?=$isSpaceScheduled?' · official NASA YouTube videos':' · joins in progress'?></span></div><?php endif; ?>
<?php elseif($slug==='global-news'): ?>
<?php
$globalNewsStations = [
    'bc' => ['name' => 'Global News - BC', 'short' => 'BC · Vancouver', 'flag' => '🌲', 'market' => 'Vancouver & British Columbia', 'live_url' => 'https://globalnews.ca/live/bc/', 'lineup' => 'Global News Morning BC (06:00–09:00), Global News at Noon, BC1 24/7 Coverage', 'is_default' => true],
    'toronto' => ['name' => 'Global News - Toronto', 'short' => 'Toronto · GTA', 'flag' => '🏙️', 'market' => 'Greater Toronto Area & Ontario', 'live_url' => 'https://globalnews.ca/live/toronto/', 'lineup' => 'Global News Morning Toronto, Queen’s Park Politics, GTA Rush Hour Traffic'],
    'calgary' => ['name' => 'Global News - Calgary', 'short' => 'Calgary', 'flag' => '🏔️', 'market' => 'Calgary & Southern Alberta', 'live_url' => 'https://globalnews.ca/live/calgary/', 'lineup' => 'Global News Morning Calgary, Stampede City Business & Weather'],
    'edmonton' => ['name' => 'Global News - Edmonton', 'short' => 'Edmonton', 'flag' => '🌾', 'market' => 'Edmonton & Northern Alberta', 'live_url' => 'https://globalnews.ca/live/edmonton/', 'lineup' => 'Global News Morning Edmonton, Capital Region & Northern News'],
    'national' => ['name' => 'Global News - National', 'short' => 'Canada National', 'flag' => '🇨🇦', 'market' => 'Coast-to-Coast Canada', 'live_url' => 'https://globalnews.ca/live/national/', 'lineup' => 'Global National with Dawna Friesen, Continuous Canada-wide breaking news'],
    'montreal' => ['name' => 'Global News - Montreal', 'short' => 'Montreal', 'flag' => '⚜️', 'market' => 'Montreal & Quebec', 'live_url' => 'https://globalnews.ca/live/montreal/', 'lineup' => 'Focus Montreal, Quebec National Assembly & Local Headlines'],
    'halifax' => ['name' => 'Global News - Halifax', 'short' => 'Halifax', 'flag' => '🌊', 'market' => 'Halifax & Maritimes / Atlantic', 'live_url' => 'https://globalnews.ca/live/halifax/', 'lineup' => 'Global News Morning Halifax, Atlantic Canada Weather & Ocean Ports'],
    'winnipeg' => ['name' => 'Global News - Winnipeg', 'short' => 'Winnipeg', 'flag' => '🌾', 'market' => 'Winnipeg & Manitoba', 'live_url' => 'https://globalnews.ca/live/winnipeg/', 'lineup' => 'Global News Morning Winnipeg, Manitoba Legislature & Prairie Forecasts'],
    'saskatoon' => ['name' => 'Global News - Saskatoon', 'short' => 'Saskatoon', 'flag' => '🌾', 'market' => 'Saskatoon & Central Saskatchewan', 'live_url' => 'https://globalnews.ca/live/saskatoon/', 'lineup' => 'Saskatoon Morning News, Agri-Business & Bridge City Updates'],
    'regina' => ['name' => 'Global News - Regina', 'short' => 'Regina', 'flag' => '🏛️', 'market' => 'Regina & Southern Saskatchewan', 'live_url' => 'https://globalnews.ca/live/regina/', 'lineup' => 'Queen City Morning News, Provincial Politics & Prairie Radar'],
    'okanagan' => ['name' => 'Global News - Okanagan', 'short' => 'Okanagan', 'flag' => '🍇', 'market' => 'Kelowna & British Columbia Interior', 'live_url' => 'https://globalnews.ca/live/okanagan/', 'lineup' => 'Okanagan Valley Morning News, Interior Highways & Wine Country'],
    'kingston' => ['name' => 'Global News - Kingston', 'short' => 'Kingston', 'flag' => '⚓', 'market' => 'Kingston & Eastern Ontario', 'live_url' => 'https://globalnews.ca/live/kingston/', 'lineup' => 'Kingston Local News, St. Lawrence River & Limestone City Updates'],
    'peterborough' => ['name' => 'Global News - Peterborough', 'short' => 'Peterborough', 'flag' => '🛶', 'market' => 'Peterborough & Kawarthas', 'live_url' => 'https://globalnews.ca/live/peterborough/', 'lineup' => 'Kawarthas Local News, Central Ontario Weather & Community Reports'],
];
$selectedStationKey = 'bc';
if (isset($_GET['station']) && isset($globalNewsStations[$_GET['station']])) {
    $selectedStationKey = (string)$_GET['station'];
}
$activeStation = $globalNewsStations[$selectedStationKey];
$stationPlayerUrl = 'https://www.youtube-nocookie.com/embed/live_stream?channel=UChLtXXpo4Ge1ReTEboVvTDg&autoplay=1&mute=1&playsinline=1';
?>
<div class="global-news-station-hub">
  <div class="station-hub-top">
    <span class="hub-tag">🍁 FAST REGIONAL NETWORK · 12 STATIONS</span>
    <span class="hub-caption">Continuous Local & National Live Coverage (Pluto TV Canada & Corus)</span>
  </div>
  <div class="station-chips-scroll" role="tablist" aria-label="Select Global News Regional Station">
    <?php foreach($globalNewsStations as $k => $stn): ?>
      <button type="button" class="station-chip<?= $k === $selectedStationKey ? ' is-active' : '' ?>" data-station="<?= htmlspecialchars($k) ?>" data-name="<?= htmlspecialchars($stn['name']) ?>" data-market="<?= htmlspecialchars($stn['market']) ?>" data-url="<?= htmlspecialchars($stn['live_url']) ?>" data-lineup="<?= htmlspecialchars($stn['lineup']) ?>">
        <?= htmlspecialchars($stn['flag'] . ' ' . $stn['short']) ?>
      </button>
    <?php endforeach; ?>
  </div>
  <div class="station-active-meta">
    <strong id="active-station-title"><?= htmlspecialchars($activeStation['flag'] . ' ' . $activeStation['name']) ?></strong>
    <span id="active-station-market"><?= htmlspecialchars($activeStation['market']) ?> · <?= htmlspecialchars($activeStation['lineup']) ?></span>
  </div>
</div>
<div class="youtube-player-wrap" style="aspect-ratio:16/9;overflow:hidden;background:#000;">
  <iframe id="global-news-frame" class="youtube-player" src="<?=htmlspecialchars($stationPlayerUrl)?>" title="Global News 24/7 live player" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen style="width:100%;height:100%;border:0;"></iframe>
</div>
<div class="playlist-actions">
  <span class="source-pill" id="active-station-pill">GLOBAL NEWS · <?=strtoupper(htmlspecialchars($selectedStationKey))?></span>
  <span id="active-station-label"><?=htmlspecialchars($activeStation['name'])?> · Official Live Feed</span>
  <a id="active-station-link" class="btn btn-secondary" href="<?=htmlspecialchars($activeStation['live_url'])?>" target="_blank" rel="noopener">▶ Open <?=htmlspecialchars($activeStation['name'])?> on GlobalNews.ca ↗</a>
  <a class="btn btn-secondary" href="https://globalnews.ca/live/" target="_blank" rel="noopener">Explore All Corus Feeds ↗</a>
</div>
<script>
(function(){
  const chips = document.querySelectorAll('.station-chip');
  const title = document.getElementById('active-station-title');
  const market = document.getElementById('active-station-market');
  const pill = document.getElementById('active-station-pill');
  const label = document.getElementById('active-station-label');
  const link = document.getElementById('active-station-link');
  if(!chips.length) return;
  const saved = localStorage.getItem('beyond_global_news_station');
  if(saved && !window.location.search.includes('station=')) {
    const target = Array.from(chips).find(c => c.dataset.station === saved);
    if(target) activate(target, false);
  }
  function activate(btn, updateStorage) {
    if(typeof updateStorage === 'undefined') updateStorage = true;
    chips.forEach(c => c.classList.remove('is-active'));
    btn.classList.add('is-active');
    const stn = btn.dataset.station;
    const url = btn.dataset.url;
    const name = btn.dataset.name;
    const mkt = btn.dataset.market;
    const lin = btn.dataset.lineup;
    if(title) title.textContent = (btn.textContent.trim().split(' ')[0] || '📰') + ' ' + name;
    if(market) market.textContent = mkt + ' · ' + lin;
    if(pill) pill.textContent = 'GLOBAL NEWS · ' + stn.toUpperCase();
    if(label) label.textContent = name + ' · Official Live Feed';
    if(link) {
      link.href = url;
      link.textContent = '▶ Open ' + name + ' on GlobalNews.ca ↗';
    }
    if(updateStorage) {
      try { localStorage.setItem('beyond_global_news_station', stn); } catch(_) {}
    }
  }
  chips.forEach(btn => btn.addEventListener('click', () => activate(btn, true)));
})();
</script>
<?php elseif($isCustomIframe && $customEmbedUrl): ?>
<div class="youtube-player-wrap" style="aspect-ratio:16/9;overflow:hidden;background:#000;"><iframe class="youtube-player" src="<?=htmlspecialchars($customEmbedUrl)?>" title="<?=htmlspecialchars((string)$channel['name'])?> live player" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen style="width:100%;height:100%;border:0;"></iframe></div><div class="playlist-actions"><span class="source-pill">EMBED PLAYER</span><span><?=htmlspecialchars((string)($channel['source_label']??'Official live rotation'))?></span><?php if(!empty($channel['official_url'])): ?><a class="btn btn-secondary" href="<?=htmlspecialchars((string)$channel['official_url'])?>" target="_blank" rel="noopener">▶ Open Live Hub ↗</a><?php endif; ?></div>
<?php elseif($isMoviesScheduled && $moviesState): ?><div class="youtube-player-wrap"><iframe class="youtube-player" src="<?=htmlspecialchars((string)$moviesState['player_url'])?>" title="Beyond Movies scheduled feature" allow="autoplay; fullscreen; picture-in-picture" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe></div><div class="playlist-actions"><span class="source-pill"><?=htmlspecialchars((string)$moviesState['label'])?></span><span><?=htmlspecialchars((string)$moviesState['current']['title'])?> · <?=htmlspecialchars((string)$moviesState['current']['genre'])?></span></div>
<?php elseif($isAnimeChannel && $animeState): ?>
<?php if(!empty($animeState['player_url'])): ?><div class="youtube-player-wrap"><video class="youtube-player" src="<?=htmlspecialchars((string)$animeState['player_url'])?>#t=<?=intval($animeState['start_offset'])?>" controls autoplay muted playsinline></video></div>
<?php else: ?><div class="youtube-player-wrap"><iframe class="youtube-player" src="<?=htmlspecialchars((string)($animeState['embed_url'] ?? ''))?>" title="Beyond Anime synchronized live rotation" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe></div><?php endif; ?>
<div class="playlist-actions"><span class="source-pill"><?=htmlspecialchars((string)$animeState['label'])?></span><span><?=htmlspecialchars((string)$animeState['current']['title'])?> · <?=htmlspecialchars((string)$animeState['current']['lineup'])?></span></div>
<?php elseif($isStream): ?><div class="provider-player" data-stream-endpoint="<?=htmlspecialchars((string)$channel['stream_endpoint'])?>"><video class="beyond-video" controls playsinline autoplay muted preload="metadata" poster="/beyond-tv/assets/img/beyond-tv-promo.webp"></video><img class="beyond-image" style="display:none;width:100%;height:100%;object-fit:cover;" alt="Channel artwork"><div class="channel-fallback-slate fallback-slate" hidden><div class="fallback-slate-card"><span class="fallback-badge">Verse of the Day</span><h3 class="fallback-reference"></h3><blockquote class="fallback-verse"></blockquote><div class="fallback-divider" aria-hidden="true"></div><h4 class="fallback-devotional-title"></h4><p class="fallback-devotional-text"></p><div class="fallback-source"></div></div></div><div class="player-loading" role="status">Tuning in…</div><div class="player-fallback" hidden><p>Direct playback is unavailable.</p><button class="btn btn-secondary" type="button" data-open-embed>Open backup player</button></div><iframe class="archive-embed" title="Backup player" allow="autoplay; fullscreen" allowfullscreen hidden></iframe><button class="unmute-hint" type="button" data-unmute>🔊 Tap for sound</button></div>
<?php elseif($isYouTubePlaylist && $youtubePlaylistId): ?><div class="youtube-player-wrap"><iframe class="youtube-player" src="https://www.youtube-nocookie.com/embed/videoseries?list=<?=htmlspecialchars($youtubePlaylistId)?>&amp;autoplay=1&amp;mute=1&amp;playsinline=1&amp;rel=0" title="<?=htmlspecialchars((string)$channel['name'])?> official video collection" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe></div><div class="playlist-actions"><a class="btn btn-secondary" href="https://www.youtube.com/playlist?list=<?=htmlspecialchars($youtubePlaylistId)?>" target="_blank" rel="noopener">▶ Open official collection</a><span class="source-pill"><?=htmlspecialchars((string)($channel['source_label']??'YOUTUBE PLAYLIST'))?></span></div>
<?php elseif($isYouTube && $youtubeId): ?><div class="youtube-player-wrap"><iframe class="youtube-player" src="https://www.youtube-nocookie.com/embed/<?=htmlspecialchars($youtubeId)?>?<?=htmlspecialchars($youtubeParams)?>" title="<?=htmlspecialchars((string)$channel['name'])?>" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe></div><?php if($youtubePlaylistId): ?><div class="playlist-actions"><a class="btn btn-secondary" href="https://www.youtube.com/watch?v=<?=htmlspecialchars($youtubePlaylistVideoId ?: $youtubeId)?>&amp;list=<?=htmlspecialchars($youtubePlaylistId)?>" target="_blank" rel="noopener">▶ Play Full Episode Playlist</a><span class="source-pill">YOUTUBE PLAYLIST</span></div><?php endif; ?>
<?php elseif($isYouTube): ?><div class="external-player series-ready" style="background:<?=$channel['gradient']?>"><span class="external-icon"><?=htmlspecialchars((string)$channel['icon'])?></span><span class="source-pill">OFFICIAL EMBED READY</span><h2>Add an approved episode</h2><p>This series page is ready. An administrator can paste an official YouTube video ID in TV Content Manager.</p><a class="btn btn-primary" href="<?=htmlspecialchars((string)($channel['official_url']??'#'))?>" target="_blank" rel="noopener">Browse <?=htmlspecialchars((string)($channel['official_channel']??'official channel'))?> ↗</a></div>
<?php elseif($isExternal): ?><div class="external-player" style="background:<?=$channel['gradient']?>"><span class="external-icon"><?=htmlspecialchars((string)$channel['icon'])?></span><h2>Official live source</h2><p>Beyond TV opens this channel from its official provider.</p><a class="btn btn-primary" href="<?=htmlspecialchars((string)$channel['external_url'])?>" target="_blank" rel="noopener">Open official stream ↗</a></div>
<?php elseif($isSlatePreview && $channelSlate): ?><div class="slate-preview-player <?=$slug==='mrbeast-tv'?'daily-breath-theme':'french-theme'?>"><span class="preview-eyebrow">Channel <?=$channelNumber?> · Programming preview</span><h2><?=htmlspecialchars((string)($channelSlate['network_name'] ?? $channel['name']))?></h2><p><?=htmlspecialchars((string)($channelSlate['theme'] ?? 'Programming in development'))?></p><a class="btn btn-primary" href="<?=htmlspecialchars((string)($channelSlate['project_url'] ?? $channel['official_url'] ?? '#'))?>"><?=htmlspecialchars((string)($channelSlate['project_label'] ?? 'Explore project'))?> ↗</a></div>
<?php else: ?><div class="video-placeholder" style="background:<?=$channel['gradient']?>"><span><?=htmlspecialchars((string)$channel['icon'])?></span></div><?php endif; ?>
<div class="channel-detail">
<div class="channel-station-line"><span class="live-badge"><?=$isPreview?'PREVIEW':'LIVE'?></span><span>BEYOND TV · CHANNEL <?=$channelNumber?></span><span class="signal-bars"><i></i><i></i><i></i><i></i></span></div>
<?php if(!empty($channel['weekend'])):?><span class="weekend-badge">MEMBER PREVIEW</span><?php endif;?>
<h1><?=htmlspecialchars((string)$channel['name'])?></h1>
<p><?=htmlspecialchars((string)$channel['description'])?></p>
<div class="channel-broadcast-meta"><span><?=$isPreview?'PROGRAMMING PREVIEW':'● ON AIR'?></span><span>VANCOUVER TIME</span><span><?=$isPreview?'EPISODES IN DEVELOPMENT':'FREE TO WATCH'?></span></div>
<?php if(!$isPreview): ?>
<p><strong>Now playing:</strong> <?=htmlspecialchars((string)(
    $isMoviesScheduled
        ? $moviesState['current']['title']
        : ($isAnimeChannel
            ? $animeState['current']['title'] . ' · ' . $animeState['current']['lineup']
            : (($isScheduled || $isSpaceScheduled)
                ? (($scheduledState['current']['icon']??'') . ' ' . ($scheduledState['current']['title']??''))
                : ($channelGuideBlock ? (($channelGuideBlock['icon'] ?? '') . ' ' . ($channelGuideBlock['title'] ?? '') . ' · ' . ($channelGuideBlock['lineup'] ?? '')) : $channel['now'])))
))?></p>
<p><strong>Up next:</strong> <?=htmlspecialchars((string)(
    $isMoviesScheduled
        ? $moviesState['next']['title']
        : ($isAnimeChannel
            ? $animeState['next']['title'] . ' · ' . $animeState['next']['lineup']
            : (($isScheduled || $isSpaceScheduled)
                ? ($scheduledState['next']['title']??'')
                : ($channelNextGuideBlock ? (($channelNextGuideBlock['icon'] ?? '') . ' ' . ($channelNextGuideBlock['title'] ?? '')) : ($channel['up_next']??''))))
))?></p>
<?php endif; ?>
<?php if($isSpaceScheduled && $scheduledState):?><h2>Daily Space TV programming · Vancouver time</h2><div class="schedule-mini" style="display:grid;gap:8px;margin:18px 0"><?php foreach($scheduledState['blocks'] as $block):?><div style="padding:10px 12px;border:1px solid #303446;border-radius:10px"><strong><?=htmlspecialchars(sprintf('%02d:00–%02d:00 %s %s',(int)$block['start'],(int)$block['end'],(string)$block['icon'],(string)$block['title']))?></strong><br><small><?=htmlspecialchars((string)$block['lineup'])?></small></div><?php endforeach;?></div><div class="schedule-mini" style="margin:18px 0;padding:12px;border:1px solid #28a8ff;border-radius:10px"><strong>🚀 8:40 AM + 8:40 PM · Daily Space Facts · Chibi Explorers</strong><br><small>Flagship 60-second animated television micro-series based on the illustrated Chibi slides. Verified planetary science, NASA imagery, and wonder.</small></div><div class="schedule-mini" style="margin:18px 0;padding:12px;border:1px solid #6d5ae6;border-radius:10px"><strong>✨ 8:45 AM + 8:45 PM · Cosmic Compass: Daily Astrology</strong><br><small>Five minutes of entertainment-only zodiac reflections from Beyond Space. Astronomy and astrology stay clearly separated.</small></div><p>Reviewed silent NASA SVS archive clips play locally when available. Official NASA YouTube programming fills each block until that archive is ready. <a href="https://svs.gsfc.nasa.gov/" target="_blank" rel="noopener noreferrer">Explore NASA SVS</a></p>
<?php elseif($channelGuide && !$isPreview):?><div class="schedule-mini" style="display:grid;gap:8px;margin:18px 0"><?php foreach($channelGuide['rows'] as $block):?><div style="padding:10px 12px;border:1px solid #303446;border-radius:10px"><strong><?=htmlspecialchars(sprintf('%02d:00–%02d:00 %s %s', (int)$block['start'], (int)$block['end'], (string)($block['icon'] ?? ''), (string)$block['title']))?></strong><br><small><?=htmlspecialchars((string)$block['lineup'])?></small></div><?php endforeach;?></div><?php endif;?>
<?php if($isAnimeChannel):?><p class="source-note"><span class="source-pill"><?=htmlspecialchars((string)($channel['source_label']??'DAILY ANIME ROTATION'))?></span></p>
<?php elseif($isPlaylistLive):?><p class="source-note"><span class="source-pill"><?=htmlspecialchars((string)($channel['source_label']??'YOUTUBE EMBED'))?></span></p>
<?php elseif($isYouTubePlaylist):?><p class="source-note"><span class="source-pill"><?=htmlspecialchars((string)($channel['source_label']??'YOUTUBE PLAYLIST'))?></span></p>
<?php elseif($isYouTube && $youtubeId):?><p class="source-note"><span class="source-pill"><?=htmlspecialchars((string)($channel['source_label']??'YOUTUBE EMBED'))?></span></p>
<?php elseif($isExternal):?><p class="source-note"><span class="source-pill">OFFICIAL SOURCE</span></p><?php endif;?>
<?php if(!$isPreview): ?><p class="rights-note"><a id="channel-report-link" href="/beyond-tv/source-safety.php?page=<?=rawurlencode('https://beyondimagination.co.technology'.($_SERVER['REQUEST_URI']??'/beyond-tv/'))?>&amp;channel=<?=rawurlencode($slug)?>">Source details & report</a> · <?=$isStream?'Testing · Rights unverified':'External source'?></p><?php endif; ?>
<?php if($signedIn && $channel['name'] !== 'Channel not found'):?><button class="btn btn-secondary" type="button" data-my-list data-list-type="channel" data-list-slug="<?=htmlspecialchars($slug)?>" data-list-token="<?=htmlspecialchars(beyond_tv_my_list_token())?>" aria-pressed="<?=$inMyList?'true':'false'?>"><?=$inMyList?'✓ Added to My List':'＋ My List'?></button><?php elseif(!$signedIn):?><a class="btn btn-secondary" href="/beyond-id/auth/login.php?return=<?=urlencode($_SERVER['REQUEST_URI']??'/beyond-tv/')?>">Sign in to save</a><?php endif;?>
</div>
</section>
<?php if($slug==='mrbeast-tv' && !empty($channelSlate['weekly_specials'])): ?><section class="schedule-mini" aria-labelledby="daily-breath-specials"><h2 id="daily-breath-specials">Weekly services & observances</h2><?php foreach($channelSlate['weekly_specials'] as $special): ?><div style="padding:10px 12px;border:1px solid #303446;border-radius:10px;margin:8px 0"><strong><?=htmlspecialchars((string)($special['day']??''))?><?=!empty($special['time'])?' · '.htmlspecialchars((string)$special['time']):''?> · <?=htmlspecialchars((string)($special['show']??''))?></strong><br><small><?=htmlspecialchars((string)($special['focus']??''))?></small></div><?php endforeach; ?></section><?php endif; ?>
<?php if($isDailyBreathChannel): ?><section class="schedule-mini" aria-labelledby="daily-breath-live-services"><h2 id="daily-breath-live-services">Live Services</h2><p>Christian, Jewish, and Muslim public services from their official sources, with local time and a nearby-services finder.</p><a class="btn btn-secondary" href="/dailybreath/live-services.php">Open Live Services →</a></section><?php endif; ?>
<?php if($isSlatePreview && $channelSlate): ?>
<section class="slate-section" aria-labelledby="channel-slate-title">
<span class="kicker">CHANNEL <?=$channelNumber?> · PROGRAMMING PLAN</span>
<h2 id="channel-slate-title"><?=$slug==='mrbeast-tv'?'A network built from recurring shows.':($slug==='beyond-mystery'?'Original technology, engineering & AI programming.':'French for every stage of the day.')?></h2>
<p class="slate-preview-note"><?=$slug==='beyond-french'?'Daily original broadcasting featuring Français du Jour and Prénoms de France spotlighting French baby names.':($slug==='beyond-mystery'?'Featuring AI in 60 Seconds powered by Jaguar AI and Beyond-1 Workspace.':'This is the proposed lineup. Episodes and broadcast times are in development.')?></p>
<div class="slate-blocks">
<?php foreach(($channelSlate['blocks'] ?? []) as $block): ?>
<article><h3><?=htmlspecialchars((string)$block['name'])?></h3><p><?=htmlspecialchars((string)$block['hours'])?> · <?=htmlspecialchars((string)$block['goal'])?></p><p><?=htmlspecialchars(implode(' → ', (array)($block['shows'] ?? [])))?></p></article>
<?php endforeach; ?>
</div>
<h2>The <?=count($channelSlate['shows'] ?? [])?>-show programming slate</h2>
<div class="slate-shows">
<?php foreach(($channelSlate['shows'] ?? []) as $show): ?>
<article><h3><?=htmlspecialchars((string)$show['name'])?></h3><?php if(!empty($show['flagship'])): ?><strong class="kicker">FLAGSHIP SERIES</strong><?php endif; ?><small><?=htmlspecialchars((string)$show['format'])?> · <?=htmlspecialchars((string)$show['episode_length'])?></small><p><?=htmlspecialchars((string)$show['concept'])?></p><?php if(!empty($show['project_url'])): ?><a class="btn btn-secondary" href="<?=htmlspecialchars((string)$show['project_url'])?>">Explore <?=htmlspecialchars((string)$show['name'])?> ↗</a><?php endif; ?></article>
<?php endforeach; ?>
</div>
<?php if(!empty($channelSlate['sample_morning'])): ?>
<h2>Sample morning run</h2><p class="slate-preview-note">An example of how produced episodes could fill the schedule.</p>
<ol class="slate-sample"><?php foreach($channelSlate['sample_morning'] as $slot): ?><li><strong><?=htmlspecialchars((string)$slot['time'])?></strong><br><?=htmlspecialchars((string)$slot['show'])?></li><?php endforeach; ?></ol>
<?php endif; ?>
<?php if(!empty($channelSlate['production_pipeline'])): ?>
<h2>From show to broadcast</h2><p class="slate-pipeline"><?=htmlspecialchars(implode(' → ', (array)$channelSlate['production_pipeline']))?></p>
<?php endif; ?>
<?php if($slug==='beyond-french'): ?><p><a href="/beyond-tv/channel.php?slug=preschool-francais">Looking for French shows for young children? Visit Préscolaire Français →</a></p><?php endif; ?>
</section>
<?php endif; ?>
</main><?php if($isDailyBreathChannel): ?><script>window.BeyondTVAdBreakExperience='breath-hourglass';</script><?php elseif($slug==='redbull-tv'): ?><script>window.BeyondTVAdBreakExperience='tattoo-stencil';</script><?php endif; ?><script src="/beyond-tv/assets/js/video-ads.js?v=1.3.0"></script><script src="/beyond-tv/assets/js/app.js?v=1.2.0"></script><script src="/assets/js/visitor-analytics.js" defer></script></body></html>
