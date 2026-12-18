<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/ecosystem.php';
require_once __DIR__ . '/includes/my-list.php';
if (!empty($_SESSION['user_id'])) {
    beyond_track_app('Beyond TV');
}
require_once __DIR__ . '/includes/episode-library.php';

$catalog = json_decode((string) file_get_contents(__DIR__ . '/data/catalog.json'), true) ?: [];
$episodes = json_decode((string) @file_get_contents(__DIR__ . '/data/episodes.json'), true) ?: [];
$slug = preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($_GET['slug'] ?? '')));
$title = null;
foreach ($catalog as $candidate) {
    if (($candidate['slug'] ?? '') === $slug) {
        $title = $candidate;
        break;
    }
}
if (!$title) {
    http_response_code(404);
    $title = [
        'title' => 'Title unavailable',
        'description' => 'This title could not be found.',
        'type' => 'show',
        'icon' => '📺',
        'gradient' => 'linear-gradient(135deg,#111,#444)',
        'source_type' => 'none',
    ];
}
$signedIn = !empty($_SESSION['user_id']);
$titleInMyList = $signedIn && !empty($title['slug']) ? beyond_tv_my_list_has((int)$_SESSION['user_id'], 'title', $slug) : false;
$reviews = json_decode((string)@file_get_contents(__DIR__ . '/data/reviews.json'), true) ?: [];
$review = (is_array($reviews[$slug] ?? null) && ($reviews[$slug]['status'] ?? '') === 'published') ? $reviews[$slug] : null;

$sourceType = (string) ($title['source_type'] ?? 'none');
$archiveId = preg_replace('/[^A-Za-z0-9_.-]/', '', (string) ($title['archive_id'] ?? ''));
$youtubeId = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($title['youtube_id'] ?? ''));
$youtubeStart = max(0, (int) ($title['youtube_start'] ?? 0));
$youtubePlaylistId = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($title['youtube_playlist_id'] ?? ''));
$showEpisodes = array_values(array_filter(
    $episodes,
    static fn(array $episode): bool => ($episode['show_slug'] ?? '') === $slug
        && strtolower(trim((string) ($episode['status'] ?? ''))) !== 'unavailable'
));
$episodeLibrary = beyond_tv_build_episode_library($title, $showEpisodes, __DIR__ . '/data');
$requestedSeason = max(1, (int) ($_GET['season'] ?? (beyond_tv_forced_season($title) ?: 1)));
$requestedEpisode = max(1, (int) ($_GET['episode'] ?? 1));
$hasExplicitEpisode = isset($_GET['season']) || isset($_GET['episode']);
$currentEpisode = beyond_tv_select_episode($episodeLibrary, $requestedSeason, $requestedEpisode);
$currentSeason = (int) ($currentEpisode['season'] ?? $requestedSeason);
$currentEpisodeNumber = (int) ($currentEpisode['episode'] ?? $requestedEpisode);
$currentEpisodeTitle = (string) ($currentEpisode['title'] ?? '');
$currentEpisodeIsPlayable = !empty($currentEpisode['playable']);
$currentVideoUrl = trim((string) ($currentEpisode['video_url'] ?? $title['video_url'] ?? ''));
$currentYoutubeId = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($currentEpisode['youtube_id'] ?? ''));
$currentPlaylistIndex = max(0, (int) ($currentEpisode['playlist_index'] ?? ($currentEpisodeNumber - 1)));

$episodeSeasons = [];
$currentLibraryIndex = null;
foreach ($episodeLibrary as $index => $episode) {
    $season = max(1, (int) ($episode['season'] ?? 1));
    $episodeSeasons[$season][] = $episode;
    if ($season === $currentSeason && (int) ($episode['episode'] ?? 0) === $currentEpisodeNumber) {
        $currentLibraryIndex = $index;
    }
}
$previousEpisode = $currentLibraryIndex !== null && $currentLibraryIndex > 0 ? $episodeLibrary[$currentLibraryIndex - 1] : null;
$nextEpisode = $currentLibraryIndex !== null && $currentLibraryIndex < count($episodeLibrary) - 1 ? $episodeLibrary[$currentLibraryIndex + 1] : null;
$playableEpisodeCount = count(array_filter($episodeLibrary, static fn(array $episode): bool => !empty($episode['playable'])));
$statusLabels = [
    'Full Episode' => 'Full Episode',
    'Clip' => 'Clip',
    'Compilation' => 'Compilation',
    'Trailer' => 'Trailer',
    'Unavailable' => 'Unavailable',
    'Episode listed' => 'Episode listed',
];

function beyond_tv_episode_href(string $slug, array $episode): string
{
    return '/beyond-tv/title.php?' . http_build_query([
        'slug' => $slug,
        'season' => max(1, (int) ($episode['season'] ?? 1)),
        'episode' => max(1, (int) ($episode['episode'] ?? 1)),
    ]) . '#player';
}

function beyond_tv_episode_code(array $episode): string
{
    return sprintf('S%02dE%02d', max(1, (int) ($episode['season'] ?? 1)), max(1, (int) ($episode['episode'] ?? 1)));
}
?>
<!doctype html>
<html lang="en">
<head>
<script>(function(){try{const t=localStorage.getItem("beyond-tv-theme");document.documentElement.dataset.tvTheme=["dark","light","sunset"].includes(t)?t:"dark"}catch(e){document.documentElement.dataset.tvTheme="dark"}})();</script>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="theme-color" content="#070914">
<title><?= htmlspecialchars((string) $title['title']) ?><?= $currentEpisodeIsPlayable && $currentEpisodeTitle !== '' ? ' · ' . htmlspecialchars(beyond_tv_episode_code($currentEpisode ?? []) . ' ' . $currentEpisodeTitle) : '' ?> | Beyond TV</title>
<link rel="stylesheet" href="/beyond-tv/assets/css/app.css?v=3.0.8">
</head>
<body class="tv-app">
<?php include __DIR__ . '/partials/header.php'; ?>
<main class="page shell title-page">
<a class="back app-back" href="/beyond-tv/browse.php">← Browse</a>
<section class="title-layout" id="player">
<div class="title-player">
<?php if ($currentYoutubeId !== ''): ?>
<div class="youtube-player-wrap"><iframe class="youtube-player" src="https://www.youtube-nocookie.com/embed/<?= htmlspecialchars($currentYoutubeId) ?>?enablejsapi=1&amp;playsinline=1&amp;rel=0&amp;modestbranding=1" title="<?= htmlspecialchars($currentEpisodeTitle ?: (string) $title['title']) ?>" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe></div>
<?php elseif ($sourceType === 'youtube_playlist_embed' && $youtubePlaylistId !== ''): ?>
<div class="youtube-player-wrap library-playlist-player"><iframe class="youtube-player" src="https://www.youtube-nocookie.com/embed/videoseries?list=<?= htmlspecialchars($youtubePlaylistId) ?>&amp;index=<?= $currentPlaylistIndex ?>&amp;enablejsapi=1&amp;playsinline=1&amp;rel=0&amp;modestbranding=1" title="<?= htmlspecialchars((string) $title['title']) ?> <?= htmlspecialchars(beyond_tv_episode_code($currentEpisode ?? [])) ?>" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe></div>
<?php elseif ($currentVideoUrl !== ''): ?>
<div class="provider-player title-video"><video class="beyond-video" controls playsinline preload="metadata" src="<?= htmlspecialchars($currentVideoUrl) ?>"></video></div>
<?php elseif ($sourceType === 'youtube_embed' && $youtubeId !== ''): ?>
<?php $params = http_build_query(['autoplay' => !empty($title['autoplay']) ? 1 : 0, 'mute' => !empty($title['muted']) ? 1 : 0, 'playsinline' => 1, 'rel' => 0, 'start' => $youtubeStart]); ?>
<div class="youtube-player-wrap"><iframe class="youtube-player" src="https://www.youtube-nocookie.com/embed/<?= htmlspecialchars($youtubeId) ?>?enablejsapi=1&amp;<?= htmlspecialchars($params) ?>" title="<?= htmlspecialchars((string) $title['title']) ?>" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe></div>
<?php elseif ($sourceType === 'archive_embed' && $archiveId !== ''): ?>
<div class="youtube-player-wrap"><iframe class="youtube-player" src="https://archive.org/embed/<?= htmlspecialchars($archiveId) ?>" title="<?= htmlspecialchars((string) $title['title']) ?>" allow="autoplay; fullscreen" allowfullscreen></iframe></div>
<?php elseif ($sourceType === 'watchlist'): ?>
<?php $isHdPending = (string) ($title['episode_catalog'] ?? '') === 'pending_hd'; ?>
<?php $isApprovedCandidate = !empty($title['source_approved']); ?>
<div class="external-player" style="background:<?= htmlspecialchars((string) ($title['gradient'] ?? 'linear-gradient(135deg,#111,#444)')) ?>"><span class="external-icon"><?= htmlspecialchars((string) ($title['icon'] ?? '📺')) ?></span><span class="source-pill"><?= htmlspecialchars(strtoupper((string) ($title['source_label'] ?? 'OWNER WATCHLIST'))) ?></span><h2><?= $isHdPending ? 'HD source required' : ($isApprovedCandidate ? 'Source search approved' : 'Interested') ?></h2><p><?= $isHdPending ? 'The supplied Archive item currently exposes only SD files. Playback remains disabled until a verified HD collection is available.' : ($isApprovedCandidate ? 'Owner approval is recorded. Connect a specific playable media file or Archive item ID to enable playback.' : 'This title is saved for curation. Playback stays disabled until a source is approved.') ?></p><?php if (!empty($title['candidate_url'])): ?><a class="btn btn-secondary" href="<?= htmlspecialchars((string) $title['candidate_url']) ?>" target="_blank" rel="noopener"><?= $isApprovedCandidate ? 'Open approved source search' : 'Review candidate metadata' ?> ↗</a><?php endif; ?></div>
<?php else: ?>
<div class="external-player" style="background:<?= htmlspecialchars((string) ($title['gradient'] ?? 'linear-gradient(135deg,#111,#444)')) ?>"><span class="external-icon"><?= htmlspecialchars((string) ($title['icon'] ?? '📺')) ?></span><h2>Media source required</h2><p>This catalogue entry does not yet include a playable video URL or collection item. Browse the episode guide below while the media source is connected.</p></div>
<?php endif; ?>

<?php if (($title['type'] ?? '') === 'show' && $currentEpisode && $currentEpisodeIsPlayable): ?>
<div class="current-episode-bar" data-tv-progress data-slug="<?= htmlspecialchars($slug) ?>" data-season="<?= $currentSeason ?>" data-episode="<?= $currentEpisodeNumber ?>" data-title="<?= htmlspecialchars($currentEpisodeTitle) ?>" data-explicit="<?= $hasExplicitEpisode ? '1' : '0' ?>">
<div class="current-episode-copy"><span class="kicker">CURRENT EPISODE</span><strong><?= htmlspecialchars(beyond_tv_episode_code($currentEpisode)) ?> · <?= htmlspecialchars($currentEpisodeTitle) ?></strong><small><?= $currentLibraryIndex !== null ? 'Episode ' . ($currentLibraryIndex + 1) . ' of ' . count($episodeLibrary) : 'Episode selected' ?><?= !empty($currentEpisode['runtime']) ? ' · ' . htmlspecialchars((string) $currentEpisode['runtime']) : '' ?></small></div>
<div class="episode-nav" aria-label="Episode navigation">
<?php if ($previousEpisode && !empty($previousEpisode['playable'])): ?><a class="btn btn-secondary" href="<?= htmlspecialchars(beyond_tv_episode_href($slug, $previousEpisode)) ?>">← Previous</a><?php endif; ?>
<span id="episode-resume-slot"></span>
<?php if ($nextEpisode && !empty($nextEpisode['playable'])): ?><a class="btn" href="<?= htmlspecialchars(beyond_tv_episode_href($slug, $nextEpisode)) ?>">Next →</a><?php endif; ?>
</div>
</div>
<?php endif; ?>

<?php if ($archiveId !== ''): ?><div class="playlist-actions"><span class="source-pill">INTERNET ARCHIVE</span><a class="btn btn-secondary" target="_blank" rel="noopener" href="https://archive.org/details/<?= htmlspecialchars($archiveId) ?>">Open source item ↗</a></div><?php endif; ?>
</div>

<aside class="title-info">
<span class="source-pill"><?= ($title['type'] ?? '') === 'movie' ? 'FREE MOVIE' : 'TV SHOW' ?></span>
<h1><?= htmlspecialchars((string) $title['title']) ?></h1>
<?php if ($signedIn && !empty($title['slug'])): ?><button class="btn btn-secondary" type="button" data-my-list data-list-type="title" data-list-slug="<?=htmlspecialchars($slug)?>" data-list-token="<?=htmlspecialchars(beyond_tv_my_list_token())?>" aria-pressed="<?=$titleInMyList?'true':'false'?>"><?=$titleInMyList?'✓ Added to My List':'＋ My List'?></button><?php elseif (!$signedIn && !empty($title['slug'])): ?><a class="btn btn-secondary" href="/beyond-id/auth/login.php?return=<?=urlencode($_SERVER['REQUEST_URI']??'/beyond-tv/browse.php')?>">Sign in to save</a><?php endif; ?>
<p class="title-meta"><?= htmlspecialchars((string) ($title['year'] ?? '')) ?> · <?= htmlspecialchars((string) ($title['rating'] ?? 'NR')) ?><?php if (!empty($title['runtime'])): ?> · <?= htmlspecialchars((string) $title['runtime']) ?><?php endif; ?><?php if (!empty($title['user_rating'])): ?> · ★ <?= htmlspecialchars((string) $title['user_rating']) ?>/10<?php endif; ?><?php if (!empty($title['critic_score'])): ?> · Critics <?= (int) $title['critic_score'] ?>%<?php endif; ?></p>
<p><?= htmlspecialchars((string) ($title['description'] ?? '')) ?></p>
<p><strong><?= htmlspecialchars((string) ($title['genre'] ?? '')) ?></strong></p>
<?php if (!empty($title['cast']) && is_array($title['cast'])): ?>
<p style="font-size:.86rem;color:#cbd5e1;"><strong>Cast &amp; Artists:</strong> <?= htmlspecialchars(implode(', ', array_slice($title['cast'], 0, 8))) ?></p>
<?php endif; ?>
<?php if (($title['type'] ?? '') === 'show'): ?>
<p class="catalog-summary"><strong><?= count($episodeSeasons) ?> season<?= count($episodeSeasons) === 1 ? '' : 's' ?></strong> · <?= count($episodeLibrary) ?> episode<?= count($episodeLibrary) === 1 ? '' : 's' ?> listed<?php if ($playableEpisodeCount > 0): ?> · <?= $playableEpisodeCount ?> playable<?php endif; ?></p>
<?php endif; ?>
<?php if (!empty($title['source_label'])): ?><p class="source-note"><span class="source-pill"><?= htmlspecialchars(strtoupper((string) $title['source_label'])) ?></span></p><?php endif; ?>
<p class="rights-note"><a href="/beyond-tv/source-safety.php?<?=htmlspecialchars(http_build_query(['page'=>'https://beyondimagination.co.technology'.($_SERVER['REQUEST_URI']??'/beyond-tv/browse.php'),'title'=>(string)$title['title'],'source'=>(string)($currentVideoUrl?:($title['candidate_url']??''))]))?>">Source details & report</a> · Testing · Rights unverified</p>
<?php if ($youtubePlaylistId !== ''): ?><a class="btn btn-secondary" target="_blank" rel="noopener" href="https://www.youtube.com/playlist?list=<?= htmlspecialchars($youtubePlaylistId) ?>">Open official collection ↗</a><?php endif; ?>
<?php
$cleanSearchTitle = trim((string)preg_replace('/\s*[·:]\s*Season\s+\d+.*$/iu', '', (string)($title['title'] ?? '')));
$searchYear = trim((string)($title['year'] ?? ''));
$trailerQuery = trim($cleanSearchTitle . ' ' . $searchYear . ' official trailer');
$showtimeQuery = trim($cleanSearchTitle . ' ' . $searchYear . ' cinema showtimes near me');
$libraryQuery = trim($cleanSearchTitle);
?>
<div class="availability-links" style="margin-top:16px;padding-top:14px;border-top:1px solid rgba(255,255,255,.12);display:flex;flex-direction:column;gap:8px;">
  <span class="kicker" style="font-size:.72rem;letter-spacing:.08em;opacity:.8;">WHERE TO WATCH, TRAILERS &amp; LIBRARY AVAILABILITY</span>
  <div style="display:flex;flex-wrap:wrap;gap:8px;">
    <?php if (!empty($title['watch_url'])): ?>
      <a class="btn" target="_blank" rel="noopener" href="<?= htmlspecialchars((string)$title['watch_url']) ?>">▶ Watch Free on <?= htmlspecialchars((string)($title['provider'] ?? 'Partner')) ?> ↗</a>
    <?php endif; ?>
    <?php if (!empty($title['trailer_youtube_id'])): ?>
      <button class="btn btn-secondary" type="button" onclick="const w=document.getElementById('officialTrailerEmbed');if(w){w.hidden=!w.hidden;}">🎬 Watch Official Trailer</button>
    <?php endif; ?>
    <a class="btn btn-secondary" target="_blank" rel="noopener" href="https://www.youtube.com/results?search_query=<?= urlencode($trailerQuery) ?>">🔎 Search Trailer on YouTube ↗</a>
    <?php if (($title['type'] ?? '') === 'movie'): ?>
      <a class="btn btn-secondary" target="_blank" rel="noopener" href="https://www.google.com/search?q=<?= urlencode($showtimeQuery) ?>">🎟️ Local Cinema Showtimes ↗</a>
    <?php endif; ?>
    <a class="btn btn-secondary" target="_blank" rel="noopener" href="https://vpl.bibliocommons.com/v2/search?query=<?= urlencode($libraryQuery) ?>&amp;searchType=smart">📚 Local Library (DVD/Blu-ray/Book) ↗</a>
    <a class="btn btn-secondary" target="_blank" rel="noopener" href="https://www.worldcat.org/search?q=<?= urlencode($libraryQuery) ?>">🌐 WorldCat Branch Availability ↗</a>
  </div>
  <?php if (!empty($title['trailer_youtube_id'])): ?>
    <div id="officialTrailerEmbed" hidden style="margin-top:8px;aspect-ratio:16/9;overflow:hidden;border-radius:12px;background:#000;border:1px solid rgba(255,255,255,.14);">
      <iframe src="https://www.youtube-nocookie.com/embed/<?= htmlspecialchars((string)$title['trailer_youtube_id']) ?>?playsinline=1&amp;rel=0" title="Official Trailer" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen style="width:100%;height:100%;border:0;display:block;"></iframe>
    </div>
  <?php endif; ?>
  <?php if (!empty($title['studio'])): ?>
    <p style="margin:4px 0 0;font-size:.82rem;opacity:.85;">Source Studio: <?php if (!empty($title['studio_url'])): ?><a href="<?= htmlspecialchars((string)$title['studio_url']) ?>" target="_blank" rel="noopener"><?= htmlspecialchars((string)$title['studio']) ?> ↗</a><?php else: ?><strong><?= htmlspecialchars((string)$title['studio']) ?></strong><?php endif; ?></p>
  <?php endif; ?>
</div>
</aside>
</section>

<?php if ($review):
  $reviewScore = max(0.0, min(10.0, (float)($review['score'] ?? 0)));
  $reviewScoreText = rtrim(rtrim(number_format($reviewScore, 1, '.', ''), '0'), '.');
  $filledStars = (int)round($reviewScore / 2);
  $starBar = str_repeat('★', $filledStars) . str_repeat('☆', max(0, 5 - $filledStars));
  $reviewVerdict = trim((string)($review['verdict'] ?? ''));
  $reviewAuthor = trim((string)($review['reviewer'] ?? 'Beyond TV')) ?: 'Beyond TV';
  $reviewDate = trim((string)($review['published_at'] ?? ''));
  $reviewBodyRaw = trim((string)($review['body'] ?? ''));
  $reviewParagraphs = $reviewBodyRaw !== '' ? preg_split('/\R{2,}/u', $reviewBodyRaw) : [];
  $reviewPros = is_array($review['pros'] ?? null) ? array_values(array_filter($review['pros'], static fn($v): bool => trim((string)$v) !== '')) : [];
  $reviewCons = is_array($review['cons'] ?? null) ? array_values(array_filter($review['cons'], static fn($v): bool => trim((string)$v) !== '')) : [];
  $reviewVideoId = preg_replace('/[^A-Za-z0-9_-]/', '', (string)($review['video_review_youtube_id'] ?? ''));
  $reviewSchema = [
      '@context' => 'https://schema.org',
      '@type' => 'Review',
      'itemReviewed' => array_filter([
          '@type' => ($title['type'] ?? '') === 'show' ? 'TVSeries' : 'Movie',
          'name' => (string)($title['title'] ?? ''),
          'dateCreated' => trim((string)($title['year'] ?? '')) !== '' ? (string)$title['year'] : null,
      ], static fn($v): bool => $v !== null),
      'reviewRating' => [
          '@type' => 'Rating',
          'ratingValue' => $reviewScore,
          'bestRating' => 10,
          'worstRating' => 0,
      ],
      'author' => [
          '@type' => 'Organization',
          'name' => $reviewAuthor,
      ],
      'reviewBody' => $reviewVerdict,
  ];
  if ($reviewDate !== '') {
      $reviewSchema['datePublished'] = $reviewDate;
  }
?>
<section class="beyond-review-card" aria-labelledby="beyond-review-heading" style="margin:24px 0;padding:24px;border-radius:20px;background:rgba(13,17,36,.84);border:1px solid rgba(168,85,247,.32);backdrop-filter:blur(14px);box-shadow:0 18px 44px rgba(0,0,0,.42);">
  <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:16px;margin-bottom:16px;padding-bottom:16px;border-bottom:1px solid rgba(255,255,255,.1);">
    <div>
      <span class="kicker" style="display:inline-block;font-size:.74rem;letter-spacing:.1em;color:#c4b5fd;font-weight:800;">BEYOND TV REVIEW</span>
      <h2 id="beyond-review-heading" style="margin:6px 0 4px;font-size:clamp(1.2rem,2.2vw,1.6rem);color:#fff;"><?= htmlspecialchars($reviewVerdict !== '' ? $reviewVerdict : (string)($title['title'] ?? 'Review')) ?></h2>
      <p style="margin:0;font-size:.85rem;color:#94a3b8;">By <strong style="color:#e2e8f0;"><?= htmlspecialchars($reviewAuthor) ?></strong><?php if ($reviewDate !== ''): ?> · <?= htmlspecialchars($reviewDate) ?><?php endif; ?></p>
    </div>
    <div style="display:flex;flex-direction:column;align-items:flex-end;gap:4px;padding:12px 16px;border-radius:14px;background:rgba(99,102,241,.18);border:1px solid rgba(129,140,248,.4);min-width:120px;text-align:right;">
      <strong style="font-size:1.75rem;line-height:1;color:#fff;"><?= htmlspecialchars($reviewScoreText) ?><span style="font-size:.95rem;color:#c4b5fd;font-weight:700;">/10</span></strong>
      <span aria-label="<?= htmlspecialchars($reviewScoreText) ?> out of 10" style="color:#fbbf24;font-size:.95rem;letter-spacing:.08em;"><?= $starBar ?></span>
    </div>
  </div>
  <?php if (!empty($reviewParagraphs)): ?>
    <div style="display:flex;flex-direction:column;gap:12px;color:#e2e8f0;line-height:1.68;font-size:.96rem;margin-bottom:18px;">
      <?php foreach ($reviewParagraphs as $paragraph):
        $trimmedParagraph = trim((string)$paragraph);
        if ($trimmedParagraph === '') continue;
      ?>
        <p style="margin:0;"><?= htmlspecialchars($trimmedParagraph) ?></p>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
  <?php if ($reviewPros || $reviewCons): ?>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;margin-bottom:<?= $reviewVideoId !== '' ? '18px' : '0' ?>;">
      <?php if ($reviewPros): ?>
        <div style="padding:14px 16px;border-radius:14px;background:rgba(34,197,94,.08);border:1px solid rgba(34,197,94,.28);">
          <strong style="display:block;font-size:.78rem;letter-spacing:.08em;text-transform:uppercase;color:#86efac;margin-bottom:8px;">What Works</strong>
          <ul style="margin:0;padding-left:18px;display:flex;flex-direction:column;gap:6px;color:#e2e8f0;font-size:.9rem;">
            <?php foreach ($reviewPros as $pro): ?>
              <li><?= htmlspecialchars((string)$pro) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>
      <?php if ($reviewCons): ?>
        <div style="padding:14px 16px;border-radius:14px;background:rgba(244,63,94,.08);border:1px solid rgba(244,63,94,.28);">
          <strong style="display:block;font-size:.78rem;letter-spacing:.08em;text-transform:uppercase;color:#fda4af;margin-bottom:8px;">What Doesn't</strong>
          <ul style="margin:0;padding-left:18px;display:flex;flex-direction:column;gap:6px;color:#e2e8f0;font-size:.9rem;">
            <?php foreach ($reviewCons as $con): ?>
              <li><?= htmlspecialchars((string)$con) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>
    </div>
  <?php endif; ?>
  <?php if ($reviewVideoId !== ''): ?>
    <div class="youtube-player-wrap" style="aspect-ratio:16/9;overflow:hidden;border-radius:14px;background:#000;border:1px solid rgba(255,255,255,.12);">
      <iframe class="youtube-player" src="https://www.youtube-nocookie.com/embed/<?= htmlspecialchars($reviewVideoId) ?>?playsinline=1&amp;rel=0&amp;modestbranding=1" title="Video review" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen style="width:100%;height:100%;border:0;display:block;"></iframe>
    </div>
  <?php endif; ?>
</section>
<script type="application/ld+json"><?= json_encode($reviewSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
<?php endif; ?>

<?php if (($title['type'] ?? '') === 'show'): ?>
<section class="episode-catalog season-library" aria-labelledby="episode-library-heading">
<div class="episode-heading"><div><span class="kicker">COMPLETE EPISODE GUIDE</span><h2 id="episode-library-heading">Seasons & episodes</h2></div><p>Choose an episode to load it in the player. The selected episode stays highlighted so you always know where you are.</p></div>
<?php if ($episodeSeasons): ?>
<?php foreach ($episodeSeasons as $seasonNumber => $seasonEpisodes): ?>
<details class="season-panel" <?= $seasonNumber === $currentSeason ? 'open' : '' ?>><summary><strong>Season <?= (int) $seasonNumber ?></strong><span><?= count($seasonEpisodes) ?> episode<?= count($seasonEpisodes) === 1 ? '' : 's' ?></span></summary><div class="season-library-grid">
<?php foreach ($seasonEpisodes as $episode): ?>
<?php $playable = !empty($episode['playable']); $isCurrent = $currentEpisodeIsPlayable && $playable && (int) $episode['season'] === $currentSeason && (int) $episode['episode'] === $currentEpisodeNumber; $code = beyond_tv_episode_code($episode); ?>
<?php if ($playable): ?><a class="season-episode-card <?= $isCurrent ? 'is-playing' : '' ?>" href="<?= htmlspecialchars(beyond_tv_episode_href($slug, $episode)) ?>" aria-current="<?= $isCurrent ? 'true' : 'false' ?>"><?php else: ?><article class="season-episode-card is-unavailable" aria-label="<?= htmlspecialchars($code . ' ' . (string) $episode['title']) ?> unavailable"><?php endif; ?>
<span class="episode-index"><?= htmlspecialchars($code) ?></span>
<strong><?= htmlspecialchars((string) $episode['title']) ?></strong>
<?php if (!empty($episode['synopsis'])): ?><small class="episode-card-summary"><?= htmlspecialchars((string) $episode['synopsis']) ?></small><?php endif; ?>
<span class="episode-card-action"><?= $isCurrent ? 'Now selected' : ($playable ? 'Play episode' : htmlspecialchars($statusLabels[(string) ($episode['status'] ?? '')] ?? 'Not available')) ?><?= $playable ? ' ▶' : '' ?></span>
<?php if ($playable): ?></a><?php else: ?></article><?php endif; ?>
<?php endforeach; ?>
</div></details>
<?php endforeach; ?>
<?php else: ?>
<div class="episode-empty"><strong>Episode guide pending</strong><p>This show is listed in the catalogue, but its episode metadata has not been connected yet.</p></div>
<?php endif; ?>
</section>
<?php endif; ?>
</main>
<?php include __DIR__ . '/partials/footer.php'; ?>
<script>
(function(){
  const progress = document.querySelector('[data-tv-progress]');
  if (!progress) return;
  const key = 'beyond-tv-progress:' + progress.dataset.slug;
  const current = {
    season: Number(progress.dataset.season || 1),
    episode: Number(progress.dataset.episode || 1),
    title: progress.dataset.title || '',
    href: location.pathname + '?slug=' + encodeURIComponent(progress.dataset.slug) + '&season=' + encodeURIComponent(progress.dataset.season) + '&episode=' + encodeURIComponent(progress.dataset.episode) + '#player'
  };
  try {
    const saved = JSON.parse(localStorage.getItem(key) || 'null');
    if (progress.dataset.explicit === '1') {
      localStorage.setItem(key, JSON.stringify(current));
      return;
    }
    if (saved && (saved.season !== current.season || saved.episode !== current.episode)) {
      const slot = document.getElementById('episode-resume-slot');
      if (slot) {
        const link = document.createElement('a');
        link.className = 'btn btn-secondary resume-episode';
        link.href = saved.href;
        link.textContent = 'Resume S' + String(saved.season).padStart(2,'0') + 'E' + String(saved.episode).padStart(2,'0');
        slot.replaceChildren(link);
      }
    }
  } catch (error) {}
})();
</script>
<script src="/beyond-tv/assets/js/app.js?v=1.2.0"></script>
<script src="/assets/js/visitor-analytics.js?v=playback-1" defer></script>
</body>
</html>
