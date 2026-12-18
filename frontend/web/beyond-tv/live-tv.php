<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/ecosystem.php';
require_once __DIR__ . '/includes/public-channel-catalog.php';
require_once __DIR__ . '/includes/classic-schedule.php';
require_once __DIR__ . '/includes/beyond-cartoons-schedule.php';
require_once __DIR__ . '/includes/eight-channel-guide.php';
if (!empty($_SESSION['user_id'])) {
    beyond_track_app('Beyond TV');
}
$catalogue = json_decode((string)file_get_contents(__DIR__ . '/data/channels.json'), true) ?: [];
$featured = json_decode((string)file_get_contents(__DIR__ . '/data/featured-channels.json'), true) ?: [];
$channels = beyond_tv_public_channels($catalogue, $featured);
$classicState = beyond_classic_schedule_state();
$cartoonState = beyond_cartoons_schedule_state();
$guideChannels = beyond_tv_eight_channel_guide($classicState, $cartoonState);
$slots = range(0, 22, 2);
$timezone = new DateTimeZone('America/Vancouver');
$today = new DateTimeImmutable('today', $timezone);
$currentHour = (int)(new DateTimeImmutable('now', $timezone))->format('G');
?>
<!doctype html>
<html lang="en">
<head>
<script>(function(){try{const t=localStorage.getItem("beyond-tv-theme");document.documentElement.dataset.tvTheme=["dark","light","sunset"].includes(t)?t:"dark"}catch(e){document.documentElement.dataset.tvTheme="dark"}})();</script>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="theme-color" content="#070914">
<title>Full <?=count($channels)?>-Channel Guide | Beyond TV</title>
<meta name="description" content="Browse Beyond TV live schedules and upcoming channel programming previews.">
<link rel="stylesheet" href="/beyond-tv/assets/css/app.css?v=3.0.8">
<style>
  .pluto-shell{display:grid;grid-template-columns:220px minmax(0,1fr);gap:18px;align-items:start}
  .pluto-rail{position:sticky;top:84px;background:rgba(13,17,36,.88);border:1px solid rgba(255,255,255,.1);border-radius:16px;padding:12px;display:flex;flex-direction:column;gap:6px}
  .pluto-rail-title{font-size:.72rem;font-weight:800;letter-spacing:.09em;text-transform:uppercase;color:#94a3b8;padding:4px 10px 6px}
  .pluto-cat{display:flex;align-items:center;justify-content:space-between;width:100%;text-align:left;background:transparent;border:1px solid transparent;color:#cbd5e1;padding:9px 12px;border-radius:10px;font-weight:700;font-size:.86rem;cursor:pointer;transition:all .15s ease}
  .pluto-cat:hover{background:rgba(255,255,255,.06);color:#fff}
  .pluto-cat.is-active{background:rgba(99,102,241,.22);border-color:rgba(129,140,248,.5);color:#fff}
  .pluto-stage{min-width:0;display:flex;flex-direction:column;gap:18px}
  .pluto-player-dock{background:#050714;border:1px solid rgba(255,255,255,.12);border-radius:18px;overflow:hidden;box-shadow:0 20px 50px rgba(0,0,0,.5)}
  .pluto-player-frame{position:relative;aspect-ratio:16/9;max-height:460px;width:100%;background:#000}
  .pluto-player-frame iframe{position:absolute;inset:0;width:100%;height:100%;border:0}
  .pluto-player-bar{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 16px;background:rgba(13,17,36,.95);border-top:1px solid rgba(255,255,255,.08);flex-wrap:wrap}
  .pluto-player-bar strong{font-size:1rem}
  .pluto-player-bar small{color:#94a3b8;margin-left:8px}
  @media(max-width:900px){.pluto-shell{grid-template-columns:1fr}.pluto-rail{position:static;flex-direction:row;overflow-x:auto}}
</style>
</head>
<body class="tv-app">
<div class="ambient-orb ambient-orb-one"></div><div class="ambient-orb ambient-orb-two"></div>
<?php include 'partials/header.php'; ?>
<main class="page shell guide-page full-guide-page">
  <div class="pluto-shell">
    <aside class="pluto-rail" aria-label="Channel categories">
      <span class="pluto-rail-title">Categories</span>
      <button class="pluto-cat is-active" type="button" data-pluto-cat="all">All Channels</button>
      <button class="pluto-cat" type="button" data-pluto-cat="network">Network (CH 00)</button>
      <button class="pluto-cat" type="button" data-pluto-cat="news">News</button>
      <button class="pluto-cat" type="button" data-pluto-cat="anime">Anime &amp; Cartoons</button>
      <button class="pluto-cat" type="button" data-pluto-cat="comedy">Comedy &amp; Movies</button>
      <button class="pluto-cat" type="button" data-pluto-cat="kids">Kids &amp; Learning</button>
      <button class="pluto-cat" type="button" data-pluto-cat="discovery">Discovery &amp; Faith</button>
      <button class="pluto-cat" type="button" data-pluto-cat="after-dark">After Dark</button>
    </aside>
    <div class="pluto-stage">
      <section class="pluto-player-dock" aria-label="Live player">
        <div class="pluto-player-frame">
          <iframe id="plutoLiveFrame" src="/beyond-tv/embed-player.php?slug=beyond-tv-live" title="Beyond TV Live Player" allow="autoplay; fullscreen; picture-in-picture" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
        </div>
        <div class="pluto-player-bar">
          <div><strong id="plutoNowChannel">CH 00 · Beyond TV Live</strong><small id="plutoNowMeta">24-Hour Timeblock Broadcast · America/Vancouver</small></div>
          <div style="display:flex;gap:8px;">
            <a id="plutoChannelLink" class="btn btn-secondary" href="/beyond-tv/channel.php?slug=beyond-tv-live">Channel Page</a>
            <a id="plutoStudioLink" class="btn" href="/beyond-tv/studio.php?channel=beyond-tv-live">3D Studio</a>
          </div>
        </div>
      </section>
      <div>
        <div class="full-guide-meta"><strong><?=htmlspecialchars((string)$classicState['date_label'])?></strong><span><i aria-hidden="true"></i> Click any channel to tune in above</span></div>
        <div class="epg" aria-label="Complete Beyond TV 24-hour guide">
          <div class="epg-grid">
            <div class="epg-cell epg-time epg-corner">Channel</div>
            <?php foreach($slots as $slot): ?>
              <div class="epg-cell epg-time<?=$currentHour >= $slot && $currentHour < $slot + 2 ? ' is-current-time':''?>"><?=$today->setTime($slot,0)->format('g:i A')?></div>
            <?php endforeach; ?>
            <?php foreach($guideChannels as $number=>$guideChannel):
              $gSlug = (string)$guideChannel['slug'];
              $gCat = 'discovery';
              if ($gSlug === 'beyond-tv-live') $gCat = 'network';
              elseif ($gSlug === 'global-news') $gCat = 'news';
              elseif ($gSlug === 'beyond-after-dark') $gCat = 'after-dark';
              elseif (in_array($gSlug, ['yugioh-tv','beyond-cartoons','beyond-retro-cartoons'], true)) $gCat = 'anime';
              elseif (in_array($gSlug, ['beyond-comedy','classic-cinema','beyond-family'], true)) $gCat = 'comedy';
              elseif (in_array($gSlug, ['bubble-guppies','preschool-francais','beyond-french'], true)) $gCat = 'kids';
            ?>
              <a class="epg-cell epg-channel" data-epg-row="<?=htmlspecialchars($gSlug)?>" data-epg-cat="<?=htmlspecialchars($gCat)?>" data-tune-slug="<?=htmlspecialchars($gSlug)?>" data-tune-name="CH <?=str_pad((string)($number+1),2,'0',STR_PAD_LEFT)?> · <?=htmlspecialchars((string)$guideChannel['name'])?>" href="/beyond-tv/channel.php?slug=<?=urlencode($gSlug)?>"><span><?=htmlspecialchars((string)$guideChannel['icon'])?></span><div><strong>CH <?=str_pad((string)($number+1),2,'0',STR_PAD_LEFT)?> · <?=htmlspecialchars((string)$guideChannel['name'])?></strong><small><?=htmlspecialchars((string)$guideChannel['access'])?></small></div></a>
              <?php foreach($slots as $slot):
                $block = beyond_tv_guide_block($guideChannel['rows'], $slot);
                $isNow = empty($guideChannel['preview']) && $currentHour >= (int)($block['start'] ?? 0) && $currentHour < (int)($block['end'] ?? 0);
              ?>
                <a class="epg-cell epg-program<?=$isNow?' current':''?>" data-epg-row="<?=htmlspecialchars($gSlug)?>" data-epg-cat="<?=htmlspecialchars($gCat)?>" data-tune-slug="<?=htmlspecialchars($gSlug)?>" data-tune-name="CH <?=str_pad((string)($number+1),2,'0',STR_PAD_LEFT)?> · <?=htmlspecialchars((string)$guideChannel['name'])?>" href="/beyond-tv/channel.php?slug=<?=urlencode($gSlug)?>"><strong><?=htmlspecialchars((string)(($block['icon'] ?? '▶').' '.($block['title'] ?? 'Beyond TV')))?></strong><small><?=htmlspecialchars((string)($block['lineup'] ?? 'Curated presentation'))?></small></a>
              <?php endforeach; ?>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>
<?php include 'partials/footer.php'; ?>
<script>
(function(){
  const frame = document.getElementById('plutoLiveFrame');
  const titleEl = document.getElementById('plutoNowChannel');
  const chLink = document.getElementById('plutoChannelLink');
  const stLink = document.getElementById('plutoStudioLink');
  document.querySelectorAll('[data-pluto-cat]').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('[data-pluto-cat]').forEach(b => b.classList.remove('is-active'));
      btn.classList.add('is-active');
      const cat = btn.dataset.plutoCat;
      document.querySelectorAll('[data-epg-row]').forEach(cell => {
        cell.style.display = (cat === 'all' || cell.dataset.epgCat === cat) ? '' : 'none';
      });
    });
  });
  document.querySelectorAll('[data-tune-slug]').forEach(el => {
    el.addEventListener('click', (e) => {
      e.preventDefault();
      const slug = el.dataset.tuneSlug;
      if (frame) frame.src = '/beyond-tv/embed-player.php?slug=' + encodeURIComponent(slug);
      if (titleEl) titleEl.textContent = el.dataset.tuneName || slug;
      if (chLink) chLink.href = '/beyond-tv/channel.php?slug=' + encodeURIComponent(slug);
      if (stLink) stLink.href = '/beyond-tv/studio.php?channel=' + encodeURIComponent(slug);
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  });
})();
</script>
<script src="/beyond-tv/assets/js/app.js?v=1.1.1"></script>
<script src="/assets/js/visitor-analytics.js" defer></script>
</body>
</html>
