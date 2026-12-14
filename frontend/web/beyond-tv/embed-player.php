<?php
declare(strict_types=1);
$slug = preg_replace('/[^a-z0-9-]/', '', strtolower((string)($_GET['slug'] ?? '')));

// Handle channels that provide a direct embed URL or regional switcher (e.g. Global News)
$globalNewsRegions = [
    'bc' => 'https://globalnews.ca/live/bc/',
    'toronto' => 'https://globalnews.ca/live/toronto/',
    'calgary' => 'https://globalnews.ca/live/calgary/',
    'edmonton' => 'https://globalnews.ca/live/edmonton/',
    'national' => 'https://globalnews.ca/live/national/',
    'montreal' => 'https://globalnews.ca/live/montreal/',
    'halifax' => 'https://globalnews.ca/live/halifax/',
    'winnipeg' => 'https://globalnews.ca/live/winnipeg/',
    'saskatoon' => 'https://globalnews.ca/live/saskatoon/',
    'regina' => 'https://globalnews.ca/live/regina/',
    'okanagan' => 'https://globalnews.ca/live/okanagan/',
    'kingston' => 'https://globalnews.ca/live/kingston/',
    'peterborough' => 'https://globalnews.ca/live/peterborough/',
];
$requestedRegion = preg_replace('/[^a-z0-9-]/', '', strtolower((string)($_GET['region'] ?? $_GET['station'] ?? 'bc')));
$globalNewsLiveStream = 'https://www.youtube-nocookie.com/embed/videoseries?list=PL7CC3411C753A26A2&autoplay=1&mute=1&playsinline=1';

$customEmbeds = [
    'global-news' => [
        'name' => 'Global News',
        'embed_url' => $globalNewsLiveStream,
    ],
];
if (!isset($customEmbeds[$slug])) {
    $channelsJson = json_decode((string)@file_get_contents(__DIR__ . '/data/channels.json'), true) ?: [];
    foreach ($channelsJson as $ch) {
        if (($ch['slug'] ?? '') === $slug && (!empty($ch['embed_url']) || ($ch['source_type'] ?? '') === 'custom_iframe_embed')) {
            $customEmbeds[$slug] = [
                'name' => (string)($ch['name'] ?? 'Live Channel'),
                'embed_url' => (string)($ch['embed_url'] ?? ''),
            ];
            break;
        }
    }
}

if (!empty($customEmbeds[$slug]['embed_url'])) {
    $embedInfo = $customEmbeds[$slug];
    ?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="color-scheme" content="dark">
  <title><?=htmlspecialchars($embedInfo['name'])?> | Beyond TV Live Player</title>
  <style>
    *{box-sizing:border-box}html,body{height:100%;margin:0;background:#000;color:#fff;overflow:hidden;font-family:Inter,system-ui,sans-serif}
    .embed-player-wrap{position:relative;width:100%;height:100%;display:flex;flex-direction:column;align-items:center;justify-content:center;background:#000}
    iframe{position:absolute;inset:0;width:100%;height:100%;border:0;display:block}
    .embed-top-bar{position:absolute;top:10px;left:10px;right:10px;z-index:10;display:flex;align-items:center;gap:8px;overflow-x:auto;padding:6px 10px;background:rgba(5,7,21,.85);backdrop-filter:blur(10px);border-radius:10px;border:1px solid rgba(255,255,255,.14);scrollbar-width:none}
    .embed-top-bar::-webkit-scrollbar{display:none}
    .embed-stn-link{flex:0 0 auto;padding:4px 9px;border-radius:6px;font-size:11px;font-weight:700;color:#cbd5e1;text-decoration:none;border:1px solid rgba(255,255,255,.12);background:rgba(255,255,255,.05);transition:all .15s ease}
    .embed-stn-link:hover,.embed-stn-link.is-active{background:#2563eb;color:#fff;border-color:#60a5fa}
  </style>
</head>
<body>
  <div class="embed-player-wrap">
    <?php if($slug==='global-news'): ?>
    <nav class="embed-top-bar" aria-label="Global News Regional Feeds">
      <?php foreach($globalNewsRegions as $rKey => $rUrl): ?>
        <a class="embed-stn-link<?= $rKey === $requestedRegion ? ' is-active' : '' ?>" href="?slug=global-news&amp;region=<?=urlencode($rKey)?>"><?=strtoupper(htmlspecialchars($rKey))?></a>
      <?php endforeach; ?>
    </nav>
    <?php endif; ?>
    <iframe src="<?=htmlspecialchars($embedInfo['embed_url'])?>" title="<?=htmlspecialchars($embedInfo['name'])?> Live" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
  </div>
</body>
</html><?php
    exit;
}

$streamEndpoints = [
    'classic-cinema' => 'api/movies-live.php',
    'beyond-cartoons' => 'api/beyond-cartoons-live.php',
    'yugioh-tv' => 'api/anime-live.php',
    'classic-cartoon-theater' => 'api/classic-live.php',
    'space-tv' => 'api/space-live.php',
];
$streamEndpoint = $streamEndpoints[$slug] ?? ('api/channel-stream.php?slug=' . rawurlencode($slug));
?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="color-scheme" content="dark">
  <title>Beyond TV Live Player</title>
  <link rel="stylesheet" href="/beyond-tv/assets/css/video-ads.css?v=1.2.0">
  <style>
    *{box-sizing:border-box}html,body{height:100%;margin:0;background:#050715;color:#fff;font-family:Inter,system-ui,sans-serif}body{overflow:hidden}.player,video{width:100%;height:100%}.player{position:relative;background:radial-gradient(circle at 50% 15%,#37205d,#070916 62%)}video{display:block;object-fit:contain;background:#050715}.status{position:absolute;left:18px;right:18px;bottom:18px;display:flex;align-items:center;gap:10px;padding:10px 13px;border:1px solid rgba(255,255,255,.16);border-radius:12px;background:rgba(5,7,21,.78);backdrop-filter:blur(14px);font-size:13px;transition:opacity .35s ease,transform .35s ease}.status.is-hiding{opacity:0;transform:translateY(8px);pointer-events:none}.status[hidden]{display:none}.status i{flex:0 0 auto;width:9px;height:9px;border-radius:50%;background:#b8e600;box-shadow:0 0 12px #b8e600}.status b{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.countdown{display:inline-grid;flex:0 0 auto;place-items:center;min-width:25px;height:25px;margin-left:auto;padding:0 7px;border:1px solid rgba(184,230,0,.35);border-radius:999px;background:rgba(184,230,0,.12);color:#d9ff45;font-size:11px;font-weight:900;font-variant-numeric:tabular-nums}.error{color:#ffd1da}.error .countdown{display:none}.unmute{position:absolute;right:18px;top:18px;border:1px solid rgba(255,255,255,.24);border-radius:999px;background:rgba(5,7,21,.82);color:#fff;padding:10px 14px;font-weight:800;cursor:pointer}
    .fallback-slate{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;padding:clamp(12px,2.5vw,32px);z-index:3;pointer-events:none;box-sizing:border-box}
    .fallback-slate[hidden]{display:none!important}
    .fallback-slate-card{max-width:min(680px,86%);width:100%;background:rgba(7,24,16,.82);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);border:1px solid rgba(226,188,99,.4);border-radius:18px;padding:clamp(14px,2.5vw,28px) clamp(16px,3.2vw,36px);text-align:center;box-shadow:0 16px 40px rgba(0,0,0,.65),inset 0 0 20px rgba(226,188,99,.08);color:#fffdf7;pointer-events:auto;animation:fallbackSlateFadeIn .4s ease-out}
    .player[data-tradition="torah"] .fallback-slate-card{background:rgba(10,24,50,.84);border-color:rgba(217,180,90,.45)}
    .player[data-tradition="quran"] .fallback-slate-card{background:rgba(12,55,46,.84);border-color:rgba(218,179,90,.45)}
    .player[data-tradition="french"] .fallback-slate-card{background:rgba(6,22,51,.9);border-color:rgba(79,142,247,.55);box-shadow:0 20px 50px rgba(0,0,0,.75),inset 0 0 30px rgba(35,115,255,.14)}
    .player[data-tradition="french"] .fallback-badge{background:rgba(23,104,255,.24);border-color:rgba(79,142,247,.6);color:#92beff}
    .player[data-tradition="french"] .fallback-reference{color:#ffffff}
    .player[data-tradition="french"] .fallback-verse{color:#92beff}
    .player[data-tradition="french"] .fallback-devotional-title{color:#ffcf40}
    .player[data-tradition="french"] .fallback-source{color:rgba(146,190,255,.8)}
    .player[data-tradition="tech"] .fallback-slate-card, .player[data-tradition="jaguar"] .fallback-slate-card{background:rgba(6,22,34,.92);border-color:rgba(13,148,136,.65);box-shadow:0 20px 50px rgba(0,0,0,.85),inset 0 0 30px rgba(13,148,136,.18)}
    .player[data-tradition="tech"] .fallback-badge, .player[data-tradition="jaguar"] .fallback-badge{background:rgba(13,148,136,.25);border-color:rgba(45,212,191,.7);color:#2dd4bf}
    .player[data-tradition="tech"] .fallback-reference, .player[data-tradition="jaguar"] .fallback-reference{color:#f0fdfa;font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;letter-spacing:-.02em}
    .player[data-tradition="tech"] .fallback-verse, .player[data-tradition="jaguar"] .fallback-verse{color:#99f6e4;font-family:Inter,system-ui,sans-serif;font-style:normal;font-weight:600}
    .player[data-tradition="tech"] .fallback-devotional-title, .player[data-tradition="jaguar"] .fallback-devotional-title{color:#a78bfa}
    .player[data-tradition="tech"] .fallback-source, .player[data-tradition="jaguar"] .fallback-source{color:rgba(94,234,212,.85)}
    @keyframes fallbackSlateFadeIn{from{opacity:0;transform:translateY(6px) scale(.98)}to{opacity:1;transform:translateY(0) scale(1)}}
    .fallback-badge{display:inline-block;padding:3px 12px;border-radius:999px;background:rgba(226,188,99,.18);border:1px solid rgba(226,188,99,.45);color:#f5d77f;font-size:11px;font-weight:800;letter-spacing:.12em;text-transform:uppercase;margin-bottom:8px}
    .fallback-reference{margin:0 0 8px 0;font-family:Georgia,serif;font-size:clamp(17px,2.1vw,24px);font-weight:700;color:#f5d77f;letter-spacing:.04em;text-shadow:0 2px 10px rgba(0,0,0,.9)}
    .fallback-verse{margin:0 0 10px 0;padding:0;border:none;font-family:Georgia,serif;font-size:clamp(13.5px,1.6vw,18px);font-style:italic;line-height:1.48;color:#fffdf7;text-shadow:0 2px 8px rgba(0,0,0,.95)}
    .fallback-divider{width:70px;height:1px;background:linear-gradient(90deg,transparent,rgba(226,188,99,.65),transparent);margin:8px auto}
    .fallback-devotional-title{margin:0 0 5px 0;font-size:clamp(13px,1.3vw,15.5px);font-weight:700;color:#f5d77f;letter-spacing:.03em}
    .fallback-devotional-text{margin:0 0 8px 0;font-size:clamp(11px,1.1vw,13px);line-height:1.48;color:#dde4d7;text-shadow:0 1px 6px rgba(0,0,0,.85);max-height:85px;overflow:hidden;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical}
    .fallback-source{font-size:10px;color:rgba(245,215,127,.75);letter-spacing:.08em;text-transform:uppercase}
  </style>
</head>
<body>
<main class="player">
  <img id="image" style="display:none;width:100%;height:100%;object-fit:cover;" alt="Live stream artwork">
  <div id="fallbackSlate" class="fallback-slate" hidden aria-live="polite">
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
  <video id="video" controls playsinline autoplay muted preload="metadata"></video>
  <button class="unmute" id="unmute" type="button">🔊 Tap for sound</button>
  <div class="status" id="status" role="status" aria-live="polite"><i></i><b>Tuning Beyond TV…</b><span class="countdown" id="status-countdown" hidden aria-label="Overlay countdown"></span></div>
</main>
<script src="/beyond-tv/assets/js/video-ads.js?v=1.2.0"></script>
<script>
(()=>{'use strict';
const endpoint=<?=json_encode($streamEndpoint, JSON_UNESCAPED_SLASHES)?>;
const slug=<?=json_encode($slug)?>;
const video=document.getElementById('video');
const image=document.getElementById('image');
const status=document.getElementById('status');
const label=status.querySelector('b');
const countdown=document.getElementById('status-countdown');
const unmute=document.getElementById('unmute');
let sources=[],index=0,offset=0,failures=0,countdownTimer=0,hideTimer=0,secondsSinceBreak=0;
const breakEverySeconds=<?=json_encode($slug==='space-tv'?1800:1)?>;
const refreshAfterSource=<?=json_encode($slug==='space-tv')?>;

function clearStatusTimers(){
  if(countdownTimer)window.clearInterval(countdownTimer);
  if(hideTimer)window.clearTimeout(hideTimer);
  countdownTimer=0;
  hideTimer=0;
}

function showStatus(message,{error=false}={}){
  clearStatusTimers();
  status.hidden=false;
  status.classList.remove('is-hiding');
  status.classList.toggle('error',error);
  countdown.hidden=true;
  label.textContent=message;
}

function hideStatusAfter(seconds=5){
  clearStatusTimers();
  let remaining=seconds;
  countdown.hidden=false;
  countdown.textContent=String(remaining);
  countdown.setAttribute('aria-label',`Title overlay hides in ${remaining} seconds`);
  countdownTimer=window.setInterval(()=>{
    remaining-=1;
    countdown.textContent=String(Math.max(remaining,0));
    countdown.setAttribute('aria-label',`Title overlay hides in ${Math.max(remaining,0)} seconds`);
    if(remaining<=0){
      window.clearInterval(countdownTimer);
      countdownTimer=0;
    }
  },1000);
  hideTimer=window.setTimeout(()=>{
    status.classList.add('is-hiding');
    window.setTimeout(()=>{status.hidden=true},350);
  },seconds*1000);
}

function playCurrent(){
  const item=sources[index];
  if(!item){
    showStatus('This channel is temporarily unavailable.',{error:true});
    return;
  }
  showStatus(item.title||'Beyond TV live');

  const isImage = /\.(png|jpe?g|webp)$/i.test(item.url || '') || item.type === 'image' || item.is_fallback;
  const fallbackSlate = document.getElementById('fallbackSlate');
  const player = document.querySelector('.player');
  if (isImage) {
    if (image) {
      image.src = item.url;
      image.style.display = 'block';
    }
    const audioUrl = item.audio_url || '/dailybreath/assets/audio/ambient-calm.mp3';
    video.style.display = 'none';
    video.src = audioUrl;
    video.play().catch(()=>{});

    if (fallbackSlate) {
      const ref = item.verse_reference || 'Proverbs 18:10';
      const verse = item.verse_text || 'The LORD’s name is a strong tower: the righteous run to him, and are safe.';
      const devTitle = item.devotional_title || 'A Strong Tower';
      const devText = item.devotional_text || 'A tower does not make the storm imaginary. It offers shelter while the storm is real. Faith can be like that: not denial, but a trusted place to bring fear, grief, and uncertainty.';
      const badge = item.badge_label || (slug.includes('daily-breath') || slug === 'mrbeast-tv' ? 'Sacred Verse of the Day' : 'Fallback Programming');
      const sourceLabel = item.creator || 'Daily Breath TV · Original broadcast fallback';

      const badgeEl = document.getElementById('fallbackBadge');
      const refEl = document.getElementById('fallbackReference');
      const verseEl = document.getElementById('fallbackVerse');
      const devTitleEl = document.getElementById('fallbackDevotionalTitle');
      const devTextEl = document.getElementById('fallbackDevotionalText');
      const sourceEl = document.getElementById('fallbackSource');

      if (badgeEl) badgeEl.textContent = badge;
      if (refEl) refEl.textContent = ref;
      if (verseEl) verseEl.textContent = verse.startsWith('“') ? verse : `“${verse}”`;
      if (devTitleEl) devTitleEl.textContent = devTitle;
      if (devTextEl) devTextEl.textContent = devText;
      if (sourceEl) sourceEl.textContent = sourceLabel;
      if (player) player.dataset.tradition = item.tradition || 'bible';
      fallbackSlate.hidden = false;
    }
  } else if (/archive\.org/i.test(item.url || '')) {
    if (image) image.style.display = 'none';
    video.pause();
    video.removeAttribute('src');
    video.style.display = 'none';
    const trailerTitle = String(item.title || 'Scheduled Broadcast');
    const trailerQuery = encodeURIComponent(trailerTitle.replace(/\s*[·:]\s*(Season|Episode).*$/i, '') + ' official trailer');
    const trailerMap = [
      { match: /ghost\s*stories/i, yt: 'b2e4q8G_1Q8' },
      { match: /goosebumps/i, yt: '8s4w8h1w9fQ' },
      { match: /are you afraid of the dark/i, yt: 'f2g5X3i4vN8' }
    ];
    const matched = trailerMap.find(m => m.match.test(trailerTitle));
    const ytId = item.trailer_youtube_id || (matched ? matched.yt : '');
    if (ytId) {
      if (fallbackSlate) fallbackSlate.hidden = true;
      let trFrame = document.getElementById('trailerFallbackFrame');
      if (!trFrame) {
        trFrame = document.createElement('iframe');
        trFrame.id = 'trailerFallbackFrame';
        trFrame.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
        trFrame.allowFullscreen = true;
        trFrame.style.cssText = 'position:absolute;inset:0;width:100%;height:100%;border:0;z-index:2;';
        player.appendChild(trFrame);
      }
      trFrame.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(ytId) + '?autoplay=1&mute=1&playsinline=1&rel=0';
      showStatus(trailerTitle + ' · Trailer Preview (Original in production)');
      return;
    }
    if (fallbackSlate) {
      const badgeEl = document.getElementById('fallbackBadge');
      const refEl = document.getElementById('fallbackReference');
      const verseEl = document.getElementById('fallbackVerse');
      const devTitleEl = document.getElementById('fallbackDevotionalTitle');
      const devTextEl = document.getElementById('fallbackDevotionalText');
      const sourceEl = document.getElementById('fallbackSource');
      if (badgeEl) badgeEl.textContent = 'COMING SOON · ORIGINAL PROGRAMMING';
      if (refEl) refEl.textContent = trailerTitle;
      if (verseEl) verseEl.textContent = 'Original Beyond TV programming is in production for this slot.';
      if (devTitleEl) devTitleEl.textContent = 'Watch Trailer & Browse Sources';
      if (devTextEl) devTextEl.innerHTML = '<a href="https://www.youtube.com/results?search_query=' + trailerQuery + '" target="_blank" rel="noopener" style="color:#c4b5fd;font-weight:700;text-decoration:underline;">▶ Search Official Trailer on YouTube ↗</a>';
      if (sourceEl) sourceEl.textContent = 'Beyond TV · Original Broadcast Slate';
      fallbackSlate.hidden = false;
    }
    showStatus(trailerTitle + ' · Coming Soon');
    return;
  } else {
    if (fallbackSlate) fallbackSlate.hidden = true;
    if (image) image.style.display = 'none';
    video.style.display = 'block';
    video.src = item.url;
  }

  video.onloadedmetadata=()=>{
    failures=0;
    if(offset>0&&Number.isFinite(video.duration))video.currentTime=Math.min(offset,Math.max(0,video.duration-2));
    offset=0;
    video.play().catch(()=>{});
  };
  video.onplaying=()=>hideStatusAfter(5);
  video.onerror=()=>{
    failures+=1;
    if(failures>=sources.length){
      showStatus('The video provider is temporarily unavailable.',{error:true});
      return;
    }
    index=(index+1)%sources.length;
    offset=0;
    playCurrent();
  };
  video.onended=()=>{
    if(refreshAfterSource){window.location.reload();return;}
    secondsSinceBreak+=Number.isFinite(video.duration)?video.duration:0;
    const continuePlayback=()=>{
      index=(index+1)%sources.length;
      offset=0;
      playCurrent();
    };
    if(breakEverySeconds>0&&secondsSinceBreak>=breakEverySeconds){
      secondsSinceBreak=0;
      window.BeyondTVAds.playBreak({container:document.querySelector('.player'),contentVideo:video,duration:300}).then(continuePlayback);
      return;
    }
    continuePlayback();
  };
}

fetch(endpoint,{cache:'default'})
  .then(response=>{if(!response.ok)throw new Error('Channel unavailable');return response.json()})
  .then(data=>{
    sources=Array.isArray(data.sources)?data.sources:[];
    offset=Number(data.start_offset)||0;
    if(window.parent!==window)window.parent.postMessage({type:'beyond-tv:state',slug:<?=json_encode($slug)?>,state:data.state||data},window.location.origin);
    playCurrent();
  })
  .catch(error=>showStatus(error.message||'Channel unavailable',{error:true}));

function setSound(enabled){video.muted=!enabled;if(enabled){video.volume=1;video.play().catch(()=>{});}unmute.hidden=enabled;}
unmute.onclick=()=>setSound(true);
window.addEventListener('message',event=>{if(event.origin!==window.location.origin||event.data?.type!=='beyond-tv:sound')return;setSound(Boolean(event.data.enabled));});
})();
</script>
</body>
</html>
