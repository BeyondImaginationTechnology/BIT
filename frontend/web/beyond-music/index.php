<?php
declare(strict_types=1);

$layoutFile = dirname(__DIR__, 3) . '/lib/core/includes/app-layout.php';
if (!is_file($layoutFile)) $layoutFile = dirname(__DIR__) . '/includes/app-layout.php';
if (is_file($layoutFile)) require_once $layoutFile;

$wallet = beyond_nav_bootstrap('Beyond Music');

// Curated starter tracks for instant ambient & lo-fi listening
$starterTracks = [
    [
        'id' => 'starter-french-quest',
        'title' => 'French Accordion Promenade',
        'artist' => 'French Quest Music',
        'album' => 'Acoustic Journeys',
        'durationSeconds' => 128,
        'mood' => 'calm',
        'streamURL' => '/beyond-french/assets/audio/lessons/ht-HT/101-good-morning.mp3', // reliable internal fallback
        'downloadURL' => null,
        'artworkURL' => '/assets/icons/app-store/beyond-music.png',
        'sourceURL' => 'https://beyondimagination.co.technology/beyond-french/',
        'licenseNote' => 'Beyond Audio Collection',
        'providerName' => 'Beyond Music Vault',
    ],
    [
        'id' => 'starter-calm-ambient',
        'title' => 'Deep Space Atmospheric Wave',
        'artist' => 'Beyond Sound Lab',
        'album' => 'Galactic Horizons',
        'durationSeconds' => 195,
        'mood' => 'focus',
        'streamURL' => '/beyond-space/production/daily-space-facts-theme-mix.wav',
        'downloadURL' => null,
        'artworkURL' => '/assets/icons/app-store/beyond-space.jpg',
        'sourceURL' => 'https://beyondimagination.co.technology/beyond-space/',
        'licenseNote' => 'Creative Commons Attribution',
        'providerName' => 'Beyond Music Vault',
    ],
    [
        'id' => 'starter-study-lofi',
        'title' => 'Coffee & Neon Study Beat',
        'artist' => 'Chillhop Archives',
        'album' => 'Midnight Terminal Vol. 1',
        'durationSeconds' => 174,
        'mood' => 'focus',
        'streamURL' => 'https://archive.org/download/lofi-hip-hop-beat-tape/01%20Morning%20Sunlight.mp3',
        'downloadURL' => 'https://archive.org/download/lofi-hip-hop-beat-tape/01%20Morning%20Sunlight.mp3',
        'artworkURL' => 'https://archive.org/services/img/lofi-hip-hop-beat-tape',
        'sourceURL' => 'https://archive.org/details/lofi-hip-hop-beat-tape',
        'licenseNote' => 'Open Archive Audio (CC-BY)',
        'providerName' => 'Internet Archive',
    ]
];
?>
<!doctype html>
<html lang="en">
<head>
<script>
(function(){
  try{
    var t=localStorage.getItem('beyond-theme');
    document.documentElement.dataset.theme=['dark','light','sunset','ocean','forest','fall'].includes(t)?t:'dark';
  }catch(e){
    document.documentElement.dataset.theme='dark';
  }
})();
</script>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="theme-color" content="#12081a">
<title>Beyond Music | Stream, Search, Import & Offline Vault</title>
<meta name="description" content="Unified music player for open catalogs, live lo-fi radio, YouTube previews, and private offline IndexedDB vaults.">
<link rel="manifest" href="<?=e(beyond_url('manifest.webmanifest'))?>">
<link rel="stylesheet" href="<?=e(beyond_url('assets/css/bos-21.css'))?>">
<link rel="icon" type="image/png" href="<?=e(beyond_url('assets/icons/beyond-music-192.png'))?>">
<link rel="apple-touch-icon" href="<?=e(beyond_url('assets/icons/beyond-music-192.png'))?>">

<style>
/* Beyond Music Master Styling */
:root {
  --bm-bg: #0e0514;
  --bm-panel: rgba(26, 12, 34, 0.82);
  --bm-panel-soft: rgba(38, 18, 50, 0.65);
  --bm-line: rgba(255, 110, 180, 0.18);
  --bm-aqua: #ff4181;
  --bm-rose: #ff2a6d;
  --bm-cyan: #05d9e8;
  --bm-gold: #ffbe0b;
  --bm-text: #fff6fa;
  --bm-muted: #a797b0;
  --bm-glow: 0 0 25px rgba(255, 65, 129, 0.28);
}

body.music-page {
  background: radial-gradient(circle at 85% 10%, rgba(255, 42, 109, 0.22), transparent 35%),
              radial-gradient(circle at 12% 70%, rgba(5, 217, 232, 0.16), transparent 30%),
              linear-gradient(180deg, #0e0514 0%, #170724 45%, #08030c 100%);
  color: var(--bm-text);
  min-height: 100vh;
  padding-bottom: 110px; /* Space for bottom dock */
}

.music-main {
  width: min(1320px, calc(100% - 28px));
  margin: 0 auto;
  padding: 16px 0 40px;
}

/* Tabs & Top Controls */
.music-nav-tabs {
  position: sticky;
  top: 72px;
  z-index: 30;
  display: flex;
  gap: 8px;
  padding: 8px;
  border-radius: 18px;
  background: rgba(14, 5, 20, 0.88);
  backdrop-filter: blur(20px);
  border: 1px solid var(--bm-line);
  box-shadow: 0 12px 32px rgba(0,0,0,0.45);
  margin-bottom: 24px;
  overflow-x: auto;
}
.music-tab-btn {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 10px 18px;
  border-radius: 12px;
  background: transparent;
  color: var(--bm-muted);
  font: 700 13px/1 "Space Grotesk", Inter, system-ui, sans-serif;
  border: 1px solid transparent;
  cursor: pointer;
  white-space: nowrap;
  transition: all .2s ease;
}
.music-tab-btn:hover {
  color: var(--bm-text);
  background: rgba(255, 255, 255, 0.05);
}
.music-tab-btn.active {
  color: #fff;
  background: linear-gradient(135deg, #ff2a6d, #9b5de5);
  box-shadow: 0 4px 18px rgba(255, 42, 109, 0.35);
  border-color: rgba(255, 255, 255, 0.2);
}
.tab-badge {
  padding: 2px 7px;
  border-radius: 99px;
  font-size: 10px;
  background: rgba(0, 0, 0, 0.3);
}

/* Hero & Visualizer Deck */
.music-hero {
  display: grid;
  grid-template-columns: 1.1fr 0.9fr;
  gap: 28px;
  padding: clamp(24px, 4vw, 36px);
  border-radius: 28px;
  background: var(--bm-panel);
  border: 1px solid var(--bm-line);
  box-shadow: 0 16px 45px rgba(0,0,0,0.3);
  margin-bottom: 28px;
  position: relative;
  overflow: hidden;
}
.hero-left h1 {
  font-size: clamp(2.2rem, 4.5vw, 3.4rem);
  line-height: 1.05;
  margin: 8px 0 12px;
  letter-spacing: -0.04em;
}
.hero-left h1 em {
  font-style: normal;
  background: linear-gradient(90deg, #ff4181, #ffbe0b 55%, #05d9e8);
  -webkit-background-clip: text;
  background-clip: text;
  color: transparent;
}
.hero-left p {
  color: var(--bm-muted);
  max-width: 580px;
  line-height: 1.6;
  margin-bottom: 22px;
}

/* Now Playing Deck */
.now-playing-deck {
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  padding: 22px;
  border-radius: 22px;
  background: radial-gradient(circle at 80% 20%, rgba(255, 42, 109, 0.15), transparent 45%),
              rgba(18, 7, 26, 0.9);
  border: 1px solid rgba(255, 255, 255, 0.12);
  box-shadow: inset 0 1px 1px rgba(255, 255, 255, 0.15);
}
.deck-top {
  display: flex;
  gap: 18px;
  align-items: center;
}
.deck-art {
  width: 90px;
  height: 90px;
  border-radius: 16px;
  object-fit: cover;
  box-shadow: 0 10px 25px rgba(0,0,0,0.5), 0 0 0 1px rgba(255,255,255,0.15);
  background: #251030;
  display: grid;
  place-items: center;
  flex-shrink: 0;
  overflow: hidden;
}
.deck-art img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.deck-info {
  min-width: 0;
  flex: 1;
}
.deck-kicker {
  font-size: 11px;
  text-transform: uppercase;
  font-weight: 800;
  letter-spacing: 0.1em;
  color: var(--bm-cyan);
  display: flex;
  align-items: center;
  gap: 6px;
}
.deck-title {
  font-size: 1.25rem;
  font-weight: 800;
  margin: 4px 0 2px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.deck-artist {
  color: var(--bm-muted);
  font-size: 0.9rem;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.deck-badge {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 3px 9px;
  border-radius: 99px;
  font-size: 10px;
  font-weight: 800;
  background: rgba(5, 217, 232, 0.12);
  color: var(--bm-cyan);
  margin-top: 6px;
}

/* Equalizer Visualizer */
.deck-visualizer {
  display: flex;
  align-items: flex-end;
  gap: 4px;
  height: 38px;
  margin: 18px 0 14px;
  padding: 0 6px;
}
.eq-bar {
  flex: 1;
  background: linear-gradient(180deg, var(--bm-cyan), var(--bm-rose));
  border-radius: 3px 3px 0 0;
  height: 6px;
  transition: height 0.1s ease;
}
.is-playing .eq-bar:nth-child(2n) { animation: eqJump 0.8s ease-in-out infinite alternate; }
.is-playing .eq-bar:nth-child(2n+1) { animation: eqJump 0.6s ease-in-out infinite alternate-reverse; }
.is-playing .eq-bar:nth-child(3n) { animation: eqJump 0.9s ease-in-out infinite alternate; }
.is-playing .eq-bar:nth-child(4n) { animation: eqJump 0.7s ease-in-out infinite alternate; }
@keyframes eqJump {
  0% { height: 6px; }
  100% { height: 36px; }
}

/* Scrub Progress */
.scrub-container {
  display: flex;
  align-items: center;
  gap: 12px;
  font-size: 11px;
  font-weight: 700;
  color: var(--bm-muted);
}
.scrub-bar {
  flex: 1;
  height: 6px;
  border-radius: 99px;
  background: rgba(255, 255, 255, 0.15);
  position: relative;
  cursor: pointer;
  overflow: hidden;
}
.scrub-fill {
  position: absolute;
  left: 0;
  top: 0;
  bottom: 0;
  width: 0%;
  background: linear-gradient(90deg, #ff2a6d, #05d9e8);
  border-radius: 99px;
}

/* Controls Cluster */
.deck-controls {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-top: 16px;
}
.btn-round {
  width: 44px;
  height: 44px;
  border-radius: 50%;
  display: grid;
  place-items: center;
  background: rgba(255, 255, 255, 0.08);
  border: 1px solid rgba(255, 255, 255, 0.14);
  color: #fff;
  cursor: pointer;
  transition: all .2s ease;
}
.btn-round:hover {
  background: rgba(255, 255, 255, 0.18);
  transform: scale(1.06);
}
.btn-play-hero {
  width: 54px;
  height: 54px;
  background: linear-gradient(135deg, #ff2a6d, #ff5983);
  box-shadow: 0 6px 20px rgba(255, 42, 109, 0.45);
  border: none;
  font-size: 1.2rem;
}
.btn-play-hero:hover {
  transform: scale(1.08);
  background: linear-gradient(135deg, #ff3877, #ff6b91);
}

/* Radio Stations Grid */
.stations-section {
  margin-bottom: 34px;
}
.section-head {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  margin-bottom: 16px;
}
.section-head h2 {
  font-size: 1.5rem;
  margin: 0;
  letter-spacing: -0.03em;
}
.stations-grid {
  display: grid;
  grid-template-columns: repeat(6, 1fr);
  gap: 14px;
}
.station-card {
  padding: 16px;
  border-radius: 18px;
  background: var(--bm-panel);
  border: 1px solid var(--bm-line);
  cursor: pointer;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  aspect-ratio: 1;
  position: relative;
  overflow: hidden;
  transition: transform .2s ease, border-color .2s ease, box-shadow .2s ease;
}
.station-card:hover {
  transform: translateY(-4px);
  border-color: var(--bm-rose);
  box-shadow: 0 10px 24px rgba(255, 42, 109, 0.22);
}
.station-icon {
  width: 44px;
  height: 44px;
  border-radius: 12px;
  display: grid;
  place-items: center;
  font-size: 1.4rem;
  background: rgba(255, 255, 255, 0.08);
}
.station-card strong {
  display: block;
  font-size: 1.05rem;
  margin-top: 10px;
}
.station-card span {
  font-size: 11px;
  color: var(--bm-muted);
}

/* Tabs Content Container */
.tab-pane {
  display: none;
}
.tab-pane.active {
  display: block;
}

/* Search Bar & Discovery Filter */
.search-box-card {
  padding: 24px;
  border-radius: 22px;
  background: var(--bm-panel);
  border: 1px solid var(--bm-line);
  margin-bottom: 22px;
}
.search-input-group {
  display: flex;
  gap: 12px;
}
.search-input-group input {
  flex: 1;
  padding: 14px 18px;
  border-radius: 14px;
  background: #09030d;
  border: 1px solid var(--bm-line);
  color: #fff;
  font: 600 15px/1 "Space Grotesk", Inter, system-ui;
}
.search-input-group input:focus {
  outline: 2px solid var(--bm-rose);
  border-color: transparent;
}
.search-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-top: 14px;
}
.tag-chip {
  padding: 6px 12px;
  border-radius: 99px;
  background: rgba(255, 255, 255, 0.05);
  border: 1px solid rgba(255, 255, 255, 0.1);
  font-size: 12px;
  color: var(--bm-muted);
  cursor: pointer;
  transition: all .2s;
}
.tag-chip:hover {
  background: rgba(255, 42, 109, 0.15);
  color: #fff;
  border-color: var(--bm-rose);
}
.provider-filter-row {
  display: flex;
  gap: 8px;
  margin-top: 14px;
  flex-wrap: wrap;
}
.provider-btn {
  padding: 7px 14px;
  border-radius: 99px;
  background: transparent;
  border: 1px solid var(--bm-line);
  color: var(--bm-muted);
  font: 700 12px/1 inherit;
  cursor: pointer;
}
.provider-btn.active {
  background: var(--bm-rose);
  color: #fff;
  border-color: var(--bm-rose);
}

/* Track List & Cards */
.tracks-grid {
  display: grid;
  gap: 10px;
}
.track-row {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 12px 16px;
  border-radius: 16px;
  background: var(--bm-panel);
  border: 1px solid var(--bm-line);
  transition: all .2s ease;
}
.track-row:hover {
  background: rgba(38, 18, 50, 0.85);
  border-color: rgba(255, 42, 109, 0.4);
}
.track-row.is-current {
  border-color: var(--bm-cyan);
  background: rgba(5, 217, 232, 0.08);
}
.row-play-btn {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  border: none;
  background: rgba(255, 255, 255, 0.1);
  color: #fff;
  display: grid;
  place-items: center;
  cursor: pointer;
  font-size: 1rem;
  flex-shrink: 0;
}
.track-row:hover .row-play-btn,
.track-row.is-current .row-play-btn {
  background: var(--bm-rose);
  color: #fff;
}
.row-art {
  width: 48px;
  height: 48px;
  border-radius: 10px;
  object-fit: cover;
  background: #251030;
  flex-shrink: 0;
  display: grid;
  place-items: center;
}
.row-art img {
  width: 100%;
  height: 100%;
  border-radius: 10px;
  object-fit: cover;
}
.row-meta {
  flex: 1;
  min-width: 0;
}
.row-title {
  font-weight: 700;
  font-size: 1rem;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.row-sub {
  font-size: 12px;
  color: var(--bm-muted);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.row-source {
  font-size: 11px;
  padding: 3px 8px;
  border-radius: 6px;
  background: rgba(255, 255, 255, 0.06);
  color: var(--bm-cyan);
  white-space: nowrap;
}
.row-actions {
  display: flex;
  align-items: center;
  gap: 8px;
}
.icon-action-btn {
  width: 34px;
  height: 34px;
  border-radius: 50%;
  border: 1px solid rgba(255, 255, 255, 0.1);
  background: transparent;
  color: var(--bm-muted);
  cursor: pointer;
  display: grid;
  place-items: center;
  font-size: 14px;
  transition: all .2s ease;
}
.icon-action-btn:hover {
  color: #fff;
  background: rgba(255, 255, 255, 0.15);
  border-color: rgba(255, 255, 255, 0.25);
}
.icon-action-btn.active-fav {
  color: #ff2a6d;
  border-color: rgba(255, 42, 109, 0.5);
}

/* Offline Vault & Drag/Drop Card */
.vault-banner {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 14px;
  margin-bottom: 24px;
}
.vault-metric-card {
  padding: 18px;
  border-radius: 18px;
  background: var(--bm-panel);
  border: 1px solid var(--bm-line);
}
.vault-metric-card strong {
  display: block;
  font-size: 1.8rem;
  letter-spacing: -0.04em;
  color: var(--bm-cyan);
}
.vault-metric-card span {
  font-size: 12px;
  color: var(--bm-muted);
  font-weight: 700;
}

.drop-zone {
  border: 2px dashed rgba(255, 42, 109, 0.35);
  border-radius: 20px;
  padding: 34px 20px;
  text-align: center;
  background: rgba(255, 42, 109, 0.03);
  margin-bottom: 24px;
  cursor: pointer;
  transition: all .2s ease;
}
.drop-zone:hover, .drop-zone.drag-over {
  background: rgba(255, 42, 109, 0.08);
  border-color: var(--bm-rose);
}
.drop-zone span {
  font-size: 2.2rem;
  display: block;
  margin-bottom: 8px;
}

/* Fixed Bottom Player Dock */
.music-dock {
  position: fixed;
  bottom: 0;
  left: 0;
  right: 0;
  height: 84px;
  z-index: 99;
  background: rgba(14, 5, 20, 0.94);
  backdrop-filter: blur(28px);
  border-top: 1px solid var(--bm-line);
  box-shadow: 0 -10px 30px rgba(0, 0, 0, 0.6);
  display: flex;
  align-items: center;
  padding: 0 max(20px, env(safe-area-inset-right)) 0 max(20px, env(safe-area-inset-left));
}
.dock-inner {
  width: 100%;
  max-width: 1320px;
  margin: 0 auto;
  display: grid;
  grid-template-columns: 300px 1fr 280px;
  align-items: center;
  gap: 20px;
}
.dock-track-summary {
  display: flex;
  align-items: center;
  gap: 12px;
  min-width: 0;
}
.dock-thumb {
  width: 48px;
  height: 48px;
  border-radius: 10px;
  background: #251030;
  object-fit: cover;
  flex-shrink: 0;
}
.dock-titles {
  min-width: 0;
}
.dock-name {
  font-size: 13px;
  font-weight: 700;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.dock-by {
  font-size: 11px;
  color: var(--bm-muted);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.dock-center {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 6px;
}
.dock-btn-row {
  display: flex;
  align-items: center;
  gap: 14px;
}
.dock-right {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 12px;
}
.vol-slider {
  width: 90px;
  accent-color: var(--bm-rose);
  cursor: pointer;
}

/* Queue Modal / Drawer */
dialog#queueModal {
  width: min(680px, calc(100% - 24px));
  max-height: 80vh;
  border-radius: 24px;
  background: #14071c;
  border: 1px solid var(--bm-line);
  color: #fff;
  padding: 24px;
  box-shadow: 0 24px 80px rgba(0,0,0,0.7);
}
dialog#queueModal::backdrop {
  background: rgba(0, 0, 0, 0.75);
  backdrop-filter: blur(8px);
}
.modal-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
}

@media(max-width: 980px) {
  .music-hero { grid-template-columns: 1fr; }
  .stations-grid { grid-template-columns: repeat(3, 1fr); }
  .vault-banner { grid-template-columns: repeat(2, 1fr); }
  .dock-inner { grid-template-columns: 1fr auto; }
  .dock-right { display: none; }
}
@media(max-width: 640px) {
  .stations-grid { grid-template-columns: repeat(2, 1fr); }
  .vault-banner { grid-template-columns: 1fr; }
  .dock-titles { display: none; }
}
</style>
</head>
<body class="bos-page music-page">

<main class="music-main">

  <!-- Top Navigation Tabs -->
  <nav class="music-nav-tabs" aria-label="Beyond Music sections">
    <button type="button" class="music-tab-btn active" data-tab="listen"><span>♫</span> Listen &amp; Radio</button>
    <button type="button" class="music-tab-btn" data-tab="discover"><span>⌕</span> Discover &amp; Open Search</button>
    <button type="button" class="music-tab-btn" data-tab="playlists"><span>🔗</span> Spotify &amp; Apple Playlists</button>
    <button type="button" class="music-tab-btn" data-tab="vault"><span>🗄</span> Offline Vault <span class="tab-badge" id="vaultBadge">0</span></button>
    <button type="button" class="music-tab-btn" data-tab="youtube"><span>▶</span> YouTube Preview Deck</button>
  </nav>

  <!-- TAB 1: LISTEN & RADIO -->
  <section id="tab-listen" class="tab-pane active">
    <!-- Hero / Main Deck -->
    <div class="music-hero">
      <div class="hero-left">
        <span class="bos-kicker">Beyond Music · Open &amp; Private Sound</span>
        <h1>Listen without limits.<br><em>Keep what you love.</em></h1>
        <p>Explore verified Creative Commons and public domain catalogs, stream curated focus &amp; lo-fi radio, or drop local audio directly into your private offline vault.</p>
        <div class="bos-actions">
          <button class="bos-btn" type="button" id="heroPlayAllBtn"><span>▶</span> Play Focus Radio</button>
          <button class="bos-btn secondary" type="button" onclick="document.querySelector('[data-tab=discover]').click()"><span>⌕</span> Search Open Archives</button>
        </div>
      </div>

      <!-- Now Playing Studio Deck -->
      <div class="now-playing-deck" id="heroPlayerDeck">
        <div class="deck-top">
          <div class="deck-art" id="heroArt">♫</div>
          <div class="deck-info">
            <span class="deck-kicker" id="heroKicker">Ready to stream</span>
            <div class="deck-title" id="heroTitle">Select or drop a song</div>
            <div class="deck-artist" id="heroArtist">Beyond Music Audio Vault</div>
            <span class="deck-badge" id="heroBadge">Open Audio</span>
          </div>
        </div>

        <div class="deck-visualizer" id="equalizer">
          <?php for($i=0; $i<28; $i++): ?>
            <div class="eq-bar"></div>
          <?php endfor; ?>
        </div>

        <div class="scrub-container">
          <span id="heroCurrentTime">0:00</span>
          <div class="scrub-bar" id="heroScrubBar">
            <div class="scrub-fill" id="heroScrubFill"></div>
          </div>
          <span id="heroTotalTime">0:00</span>
        </div>

        <div class="deck-controls">
          <button class="btn-round" id="btnPrev" title="Previous song" aria-label="Previous">⏮</button>
          <button class="btn-round btn-play-hero" id="btnPlay" title="Play or Pause" aria-label="Play">▶</button>
          <button class="btn-round" id="btnNext" title="Next song" aria-label="Next">⏭</button>
          <button class="btn-round" id="btnFav" title="Add to Favorites" aria-label="Favorite">♥</button>
          <button class="btn-round" id="btnDownloadCurrent" title="Save to Offline Vault" aria-label="Save to Vault">⬇</button>
        </div>
      </div>
    </div>

    <!-- Curated Mood & Radio Stations -->
    <div class="stations-section">
      <div class="section-head">
        <div>
          <span class="bos-kicker">Live Atmosphere</span>
          <h2>Curated Radio Stations</h2>
        </div>
        <small class="bos-muted">Powered by verified open archives</small>
      </div>
      <div class="stations-grid">
        <div class="station-card" data-station="focus">
          <div class="station-icon">✦</div>
          <div><strong>Focus Lab</strong><span>Deep work, instrumental</span></div>
        </div>
        <div class="station-card" data-station="calm">
          <div class="station-icon">🌙</div>
          <div><strong>Night Calm</strong><span>Ambient, piano, peace</span></div>
        </div>
        <div class="station-card" data-station="energy">
          <div class="station-icon">⚡</div>
          <div><strong>Synth Wave</strong><span>Upbeat electronic</span></div>
        </div>
        <div class="station-card" data-station="lofi">
          <div class="station-icon">☕</div>
          <div><strong>Lo-Fi Study</strong><span>Chill beats &amp; coffee</span></div>
        </div>
        <div class="station-card" data-station="mixtapes">
          <div class="station-icon">📼</div>
          <div><strong>Mixtape Vault</strong><span>Underground archive</span></div>
        </div>
        <div class="station-card" data-station="kids">
          <div class="station-icon">🎈</div>
          <div><strong>Kids &amp; Family</strong><span>Playful acoustic tales</span></div>
        </div>
      </div>
    </div>

    <!-- Up Next Queue & Starter Songs -->
    <div class="section-head">
      <div>
        <span class="bos-kicker">Play Queue</span>
        <h2>Up Next in Beyond Music</h2>
      </div>
      <button class="bos-btn secondary" type="button" id="openQueueDrawer">View full queue</button>
    </div>
    <div class="tracks-grid" id="mainQueueGrid"></div>
  </section>

  <!-- TAB 2: DISCOVER & OPEN SEARCH -->
  <section id="tab-discover" class="tab-pane">
    <div class="search-box-card">
      <span class="bos-kicker">Open Catalog Search</span>
      <h2>Search Audius, Mixtapes, ccMixter &amp; Internet Archive</h2>
      <p class="bos-muted">Query hundreds of thousands of openly licensed, CC-BY, and public domain tracks in real time.</p>
      
      <form id="openSearchForm" class="search-input-group" onsubmit="event.preventDefault(); triggerSearch();">
        <input type="search" id="musicSearchInput" placeholder="Search by song, artist, genre (e.g. lo-fi, jazz piano, acoustic)..." autocomplete="off">
        <button class="bos-btn" type="submit">Search Music</button>
      </form>

      <div class="search-tags">
        <span class="tag-chip" onclick="quickSearch('lo-fi beats study')">☕ Lo-Fi Beats</span>
        <span class="tag-chip" onclick="quickSearch('synthwave 80s electronic')">⚡ Synthwave</span>
        <span class="tag-chip" onclick="quickSearch('ambient space documentary')">🌌 Space Ambient</span>
        <span class="tag-chip" onclick="quickSearch('acoustic guitar calm')">🎸 Acoustic Calm</span>
        <span class="tag-chip" onclick="quickSearch('hip hop mixtape underground')">📼 Mixtapes</span>
        <span class="tag-chip" onclick="quickSearch('classical piano solo')">🎹 Classical Piano</span>
      </div>

      <div class="provider-filter-row">
        <button type="button" class="provider-btn active" data-provider="all">All Providers</button>
        <button type="button" class="provider-btn" data-provider="audius">Audius</button>
        <button type="button" class="provider-btn" data-provider="mixtapes">Mixtapes</button>
        <button type="button" class="provider-btn" data-provider="ccmixter">ccMixter</button>
        <button type="button" class="provider-btn" data-provider="archive">Internet Archive</button>
      </div>
    </div>

    <div class="section-head">
      <h3 id="searchResultSummary">Explore Open Results</h3>
      <div id="searchSpinner" style="display:none;" class="bos-muted">Searching catalogs...</div>
    </div>
    <div class="tracks-grid" id="searchResultsGrid">
      <p class="bos-muted" style="padding: 20px;">Type a query or tap a tag above to discover open tracks.</p>
    </div>
  </section>

  <!-- TAB: SPOTIFY & APPLE MUSIC PLAYLISTS -->
  <section id="tab-playlists" class="tab-pane">
    <div class="search-box-card">
      <span class="bos-kicker">Connect Streaming Playlists</span>
      <h2>Import &amp; Play Spotify or Apple Music Playlists</h2>
      <p class="bos-muted">Paste any public or shared playlist URL from Spotify or Apple Music. Beyond Music will resolve the playlist tracks, provide an official embedded web player, and let you find open matches or save songs into your Beyond Music queue.</p>
      
      <form id="playlistResolverForm" class="search-input-group" onsubmit="event.preventDefault(); resolvePlaylist();">
        <input type="url" id="playlistUrlInput" placeholder="Paste link: https://open.spotify.com/playlist/... or https://music.apple.com/..." required>
        <button class="bos-btn" type="submit" id="btnResolvePlaylist"><span>🔗</span> Connect Playlist</button>
      </form>

      <div class="search-tags" style="margin-top: 14px;">
        <span class="tag-chip" onclick="quickPlaylist('https://open.spotify.com/playlist/37i9dQZF1DXcBWIGoYBM5M')">🟢 Today's Top Hits (Spotify)</span>
        <span class="tag-chip" onclick="quickPlaylist('https://open.spotify.com/playlist/37i9dQZF1DX4WYpdgoIcn6')">🟢 Chill Tracks (Spotify)</span>
        <span class="tag-chip" onclick="quickPlaylist('https://open.spotify.com/playlist/37i9dQZF1DWWQRwui0ExPn')">🟢 Lo-Fi Beats (Spotify)</span>
        <span class="tag-chip" onclick="quickPlaylist('https://music.apple.com/us/playlist/todays-hits/pl.f4d106fed2bd41149aaacabb233eb5eb')">🍎 Today's Hits (Apple Music)</span>
      </div>
    </div>

    <!-- Live Resolved Playlist Stage -->
    <div id="playlistStage" style="display:none; margin-bottom: 28px;">
      <div class="music-hero" style="min-height: auto; padding: 24px; margin-bottom: 18px;">
        <div style="display:flex; gap: 20px; align-items:center; width:100%;">
          <div id="playlistThumbnail" style="width:110px; height:110px; border-radius:18px; background:#251030; overflow:hidden; flex-shrink:0; display:grid; place-items:center;">
            ♫
          </div>
          <div style="flex:1; min-width:0;">
            <span class="bos-kicker" id="playlistPlatformKicker">Spotify Playlist</span>
            <h2 id="playlistTitleDisplay" style="font-size:1.6rem; margin:4px 0 6px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">Playlist Title</h2>
            <p id="playlistMetaSummary" class="bos-muted" style="margin:0; font-size:13px;">0 tracks found</p>
            <div style="display:flex; gap:10px; margin-top:12px; flex-wrap:wrap;">
              <a id="playlistExternalLink" href="#" target="_blank" rel="noopener" class="bos-btn secondary" style="font-size:12px; padding:6px 14px;">Open in App ↗</a>
              <button type="button" class="bos-btn" id="btnAddAllToQueue" style="font-size:12px; padding:6px 14px;"><span>+</span> Add All Tracks to Queue</button>
            </div>
          </div>
        </div>
      </div>

      <!-- Integrated Embedded Player Widget -->
      <div id="playlistEmbedWidget" style="border-radius:20px; overflow:hidden; margin-bottom:22px; background:#000; box-shadow:0 12px 35px rgba(0,0,0,0.5);">
        <!-- Embedded iframe inserted here -->
      </div>

      <!-- Extracted Track List with Open Match Search -->
      <div class="section-head">
        <div>
          <span class="bos-kicker">Playlist Songs</span>
          <h3>Songs in this Playlist</h3>
        </div>
        <small class="bos-muted">Tap ▶ to search and play open stream matches</small>
      </div>
      <div class="tracks-grid" id="playlistTracksGrid"></div>
    </div>
  </section>

  <!-- TAB 3: OFFLINE VAULT & LOCAL STUDIO -->
  <section id="tab-vault" class="tab-pane">
    <div class="vault-banner">
      <div class="vault-metric-card">
        <strong id="vaultCount">0</strong>
        <span>Vault Songs Ready Offline</span>
      </div>
      <div class="vault-metric-card">
        <strong id="vaultStorage">0 KB</strong>
        <span>IndexedDB Storage</span>
      </div>
      <div class="vault-metric-card">
        <strong id="vaultFavoritesCount">0</strong>
        <span>Starred Favorites</span>
      </div>
      <div class="vault-metric-card">
        <strong id="vaultImportedCount">0</strong>
        <span>Local Device Files</span>
      </div>
    </div>

    <!-- Drag & Drop Importer -->
    <div class="drop-zone" id="audioDropZone">
      <span>📥</span>
      <h3>Drop your MP3, WAV, M4A, or OGG files here</h3>
      <p class="bos-muted">Files stay completely private in your browser's IndexedDB storage. Zero server uploads.</p>
      <input type="file" id="localAudioFileInput" accept="audio/*" multiple style="display:none;">
      <button class="bos-btn secondary" type="button" onclick="document.getElementById('localAudioFileInput').click()">Choose Local Files</button>
    </div>

    <div class="section-head">
      <h2>Offline Stored Vault</h2>
      <button class="bos-btn secondary" type="button" id="clearVaultBtn" style="color:#ff4181;">Clear Vault</button>
    </div>
    <div class="tracks-grid" id="vaultTracksGrid">
      <p class="bos-muted" style="padding: 20px;">No offline songs yet. Import local tracks or tap ⬇ on any open search result.</p>
    </div>
  </section>

  <!-- TAB 4: YOUTUBE PREVIEW DECK -->
  <section id="tab-youtube" class="tab-pane">
    <div class="search-box-card">
      <span class="bos-kicker">Official YouTube Preview</span>
      <h2>Preview &amp; Listen to YouTube Audio</h2>
      <p class="bos-muted">Paste any YouTube URL or Shorts link to preview via the official privacy-enhanced player, or search YouTube music titles.</p>
      
      <form id="ytForm" class="search-input-group" onsubmit="event.preventDefault(); previewYouTube();">
        <input type="url" id="ytUrlInput" placeholder="https://www.youtube.com/watch?v=..." required>
        <button class="bos-btn" type="submit">Preview Video</button>
      </form>

      <div style="margin-top: 20px; border-radius: 18px; overflow: hidden; background: #000; min-height: 280px; display: grid; place-items: center;" id="ytPreviewFrameContainer">
        <span class="bos-muted">Official YouTube preview appears here</span>
      </div>
    </div>
  </section>

</main>

<!-- Persistent Bottom Player Dock -->
<footer class="music-dock" id="musicDock">
  <div class="dock-inner">
    <div class="dock-track-summary">
      <div class="dock-thumb" id="dockArt">♫</div>
      <div class="dock-titles">
        <div class="dock-name" id="dockTitle">Select a track</div>
        <div class="dock-by" id="dockArtist">Beyond Music</div>
      </div>
    </div>

    <div class="dock-center">
      <div class="dock-btn-row">
        <button class="btn-round" id="dockPrev" style="width:36px;height:36px;">⏮</button>
        <button class="btn-round btn-play-hero" id="dockPlay" style="width:44px;height:44px;">▶</button>
        <button class="btn-round" id="dockNext" style="width:36px;height:36px;">⏭</button>
      </div>
      <div class="scrub-container" style="width:100%; max-width:440px;">
        <span id="dockCurTime">0:00</span>
        <div class="scrub-bar" id="dockScrubBar">
          <div class="scrub-fill" id="dockScrubFill"></div>
        </div>
        <span id="dockTotTime">0:00</span>
      </div>
    </div>

    <div class="dock-right">
      <button class="icon-action-btn" id="dockQueueBtn" title="Queue">☰</button>
      <span style="font-size:12px;">🔊</span>
      <input type="range" class="vol-slider" id="volumeSlider" min="0" max="1" step="0.05" value="0.9">
    </div>
  </div>
</footer>

<!-- Full Queue Dialog -->
<dialog id="queueModal">
  <div class="modal-head">
    <h3>Up Next Queue (<span id="modalQueueCount">0</span>)</h3>
    <button class="icon-action-btn" onclick="document.getElementById('queueModal').close()">✕</button>
  </div>
  <div class="tracks-grid" id="modalQueueGrid" style="max-height: 60vh; overflow-y: auto;"></div>
</dialog>

<audio id="globalAudioPlayer" preload="auto"></audio>

<script>
// Beyond Music Core State
const audio = document.getElementById('globalAudioPlayer');
let playQueue = <?=json_encode($starterTracks, JSON_UNESCAPED_SLASHES)?>;
let currentTrackIndex = -1;
let isPlaying = false;
let favorites = JSON.parse(localStorage.getItem('beyond_music_favs') || '[]');

// IndexedDB Vault Storage
const DB_NAME = 'BeyondMusicDB';
const DB_VERSION = 1;
let db = null;

function initDB() {
  return new Promise((resolve, reject) => {
    const req = indexedDB.open(DB_NAME, DB_VERSION);
    req.onupgradeneeded = e => {
      const d = e.target.result;
      if (!d.objectStoreNames.contains('tracks')) {
        d.createObjectStore('tracks', { keyPath: 'id' });
      }
    };
    req.onsuccess = e => {
      db = e.target.result;
      refreshVaultUI();
      resolve(db);
    };
    req.onerror = e => reject(e);
  });
}

function saveTrackToVault(track, blob = null) {
  return new Promise((resolve, reject) => {
    if (!db) return resolve();
    const tx = db.transaction('tracks', 'readwrite');
    const store = tx.objectStore('tracks');
    const item = { ...track, savedBlob: blob, savedAt: Date.now() };
    store.put(item);
    tx.oncomplete = () => {
      refreshVaultUI();
      resolve();
    };
    tx.onerror = e => reject(e);
  });
}

function getVaultTracks() {
  return new Promise((resolve) => {
    if (!db) return resolve([]);
    const tx = db.transaction('tracks', 'readonly');
    const store = tx.objectStore('tracks');
    const req = store.getAll();
    req.onsuccess = () => resolve(req.result || []);
    req.onerror = () => resolve([]);
  });
}

function removeTrackFromVault(id) {
  return new Promise((resolve) => {
    if (!db) return resolve();
    const tx = db.transaction('tracks', 'readwrite');
    tx.objectStore('tracks').delete(id);
    tx.oncomplete = () => {
      refreshVaultUI();
      resolve();
    };
  });
}

async function refreshVaultUI() {
  const vault = await getVaultTracks();
  const countEl = document.getElementById('vaultCount');
  const badgeEl = document.getElementById('vaultBadge');
  const favCountEl = document.getElementById('vaultFavoritesCount');
  const importCountEl = document.getElementById('vaultImportedCount');
  const storageEl = document.getElementById('vaultStorage');
  const grid = document.getElementById('vaultTracksGrid');

  if (countEl) countEl.textContent = vault.length;
  if (badgeEl) badgeEl.textContent = vault.length;
  if (favCountEl) favCountEl.textContent = favorites.length;
  
  let totalBytes = 0;
  let importedCount = 0;
  vault.forEach(t => {
    if (t.savedBlob) totalBytes += t.savedBlob.size;
    if (t.providerName === 'Local File') importedCount++;
  });
  if (importCountEl) importCountEl.textContent = importedCount;
  if (storageEl) storageEl.textContent = formatBytes(totalBytes);

  if (grid) {
    if (vault.length === 0) {
      grid.innerHTML = '<p class="bos-muted" style="padding: 20px;">No offline songs saved yet. Drag & drop audio above or download search results.</p>';
    } else {
      grid.innerHTML = vault.map(t => renderTrackRow(t, 'vault')).join('');
    }
  }
}

function formatBytes(bytes) {
  if (bytes === 0) return '0 KB';
  const k = 1024;
  const sizes = ['B', 'KB', 'MB', 'GB'];
  const i = Math.floor(Math.log(bytes) / Math.log(k));
  return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
}

// Player Operations
function playTrack(track, queue = null) {
  if (queue) {
    playQueue = queue;
    currentTrackIndex = playQueue.findIndex(t => t.id === track.id);
  } else if (currentTrackIndex === -1 || playQueue[currentTrackIndex]?.id !== track.id) {
    const existing = playQueue.findIndex(t => t.id === track.id);
    if (existing !== -1) {
      currentTrackIndex = existing;
    } else {
      playQueue.unshift(track);
      currentTrackIndex = 0;
    }
  }

  const current = playQueue[currentTrackIndex] || track;
  let src = current.streamURL;
  if (current.savedBlob) {
    src = URL.createObjectURL(current.savedBlob);
  }

  audio.src = src;
  audio.play().then(() => {
    isPlaying = true;
    updatePlayerUI(current);
    setupMediaSession(current);
  }).catch(e => {
    console.warn('Playback error:', e);
  });
}

function togglePlay() {
  if (audio.paused) {
    if (!audio.src && playQueue.length > 0) {
      playTrack(playQueue[0]);
    } else {
      audio.play();
      isPlaying = true;
      updatePlayButtons(true);
    }
  } else {
    audio.pause();
    isPlaying = false;
    updatePlayButtons(false);
  }
}

function playNext() {
  if (playQueue.length === 0) return;
  currentTrackIndex = (currentTrackIndex + 1) % playQueue.length;
  playTrack(playQueue[currentTrackIndex]);
}

function playPrev() {
  if (playQueue.length === 0) return;
  currentTrackIndex = (currentTrackIndex - 1 + playQueue.length) % playQueue.length;
  playTrack(playQueue[currentTrackIndex]);
}

function updatePlayButtons(playing) {
  const playBtns = [document.getElementById('btnPlay'), document.getElementById('dockPlay')];
  playBtns.forEach(btn => {
    if (btn) btn.innerHTML = playing ? '⏸' : '▶';
  });
  const eq = document.getElementById('equalizer');
  if (eq) eq.classList.toggle('is-playing', playing);
}

function updatePlayerUI(track) {
  if (!track) return;
  
  // Hero deck
  const heroTitle = document.getElementById('heroTitle');
  const heroArtist = document.getElementById('heroArtist');
  const heroBadge = document.getElementById('heroBadge');
  const heroArt = document.getElementById('heroArt');
  if (heroTitle) heroTitle.textContent = track.title;
  if (heroArtist) heroArtist.textContent = track.artist || 'Beyond Music';
  if (heroBadge) heroBadge.textContent = track.providerName;
  if (heroArt) {
    heroArt.innerHTML = track.artworkURL ? `<img src="${track.artworkURL}" alt="">` : '♫';
  }

  // Dock
  const dockTitle = document.getElementById('dockTitle');
  const dockArtist = document.getElementById('dockArtist');
  const dockArt = document.getElementById('dockArt');
  if (dockTitle) dockTitle.textContent = track.title;
  if (dockArtist) dockArtist.textContent = track.artist || 'Beyond Music';
  if (dockArt) {
    dockArt.innerHTML = track.artworkURL ? `<img src="${track.artworkURL}" alt="" style="width:100%;height:100%;border-radius:10px;">` : '♫';
  }

  updatePlayButtons(true);
  renderQueueGrid();
}

function setupMediaSession(track) {
  if ('mediaSession' in navigator) {
    navigator.mediaSession.metadata = new MediaMetadata({
      title: track.title,
      artist: track.artist || 'Beyond Music',
      album: track.album || 'Beyond Imagination',
      artwork: [
        { src: track.artworkURL || '/assets/icons/beyond-music-192.png', sizes: '192x192', type: 'image/png' }
      ]
    });
    navigator.mediaSession.setActionHandler('play', togglePlay);
    navigator.mediaSession.setActionHandler('pause', togglePlay);
    navigator.mediaSession.setActionHandler('previoustrack', playPrev);
    navigator.mediaSession.setActionHandler('nexttrack', playNext);
  }
}

// Audio Time Update & Scrub
audio.addEventListener('timeupdate', () => {
  const cur = audio.currentTime || 0;
  const dur = audio.duration || 0;
  const pct = dur > 0 ? (cur / dur) * 100 : 0;
  
  const curStr = formatTime(cur);
  const durStr = formatTime(dur);

  const heroCur = document.getElementById('heroCurrentTime');
  const heroTot = document.getElementById('heroTotalTime');
  const heroFill = document.getElementById('heroScrubFill');
  if (heroCur) heroCur.textContent = curStr;
  if (heroTot) heroTot.textContent = durStr;
  if (heroFill) heroFill.style.width = pct + '%';

  const dockCur = document.getElementById('dockCurTime');
  const dockTot = document.getElementById('dockTotTime');
  const dockFill = document.getElementById('dockScrubFill');
  if (dockCur) dockCur.textContent = curStr;
  if (dockTot) dockTot.textContent = durStr;
  if (dockFill) dockFill.style.width = pct + '%';
});

audio.addEventListener('ended', playNext);

function formatTime(s) {
  if (!Number.isFinite(s)) return '0:00';
  const m = Math.floor(s / 60);
  const sec = Math.floor(s % 60);
  return `${m}:${sec < 10 ? '0' : ''}${sec}`;
}

function handleScrub(e, barEl) {
  const rect = barEl.getBoundingClientRect();
  const clickX = e.clientX - rect.left;
  const pct = Math.max(0, Math.min(1, clickX / rect.width));
  if (audio.duration) {
    audio.currentTime = pct * audio.duration;
  }
}

document.getElementById('heroScrubBar')?.addEventListener('click', e => handleScrub(e, e.currentTarget));
document.getElementById('dockScrubBar')?.addEventListener('click', e => handleScrub(e, e.currentTarget));

// Volume
document.getElementById('volumeSlider')?.addEventListener('input', e => {
  audio.volume = parseFloat(e.target.value);
});

// Row Rendering
function renderTrackRow(track, context = 'queue') {
  const isCur = playQueue[currentTrackIndex]?.id === track.id;
  const isFav = favorites.includes(track.id);
  const durationText = track.durationSeconds ? formatTime(track.durationSeconds) : '--:--';
  const trackJson = encodeURIComponent(JSON.stringify(track));

  return `
    <div class="track-row ${isCur ? 'is-current' : ''}" data-track-id="${track.id}">
      <button class="row-play-btn" onclick="handleRowPlay('${track.id}')" aria-label="Play">
        ${isCur && isPlaying ? '⏸' : '▶'}
      </button>
      <div class="row-art">
        ${track.artworkURL ? `<img src="${track.artworkURL}" alt="">` : '♫'}
      </div>
      <div class="row-meta">
        <div class="row-title">${escapeHtml(track.title)}</div>
        <div class="row-sub">${escapeHtml(track.artist || 'Unknown Artist')} · ${escapeHtml(track.album || '')}</div>
      </div>
      <span class="row-source">${escapeHtml(track.providerName)}</span>
      <span style="font-size:12px;color:var(--bm-muted);">${durationText}</span>
      <div class="row-actions">
        <button class="icon-action-btn ${isFav ? 'active-fav' : ''}" onclick="toggleFav('${track.id}')" title="Favorite">♥</button>
        <button class="icon-action-btn" onclick="saveTrackFromRow(decodeURIComponent('${trackJson}'))" title="Save to Offline Vault">⬇</button>
        ${context === 'vault' ? `<button class="icon-action-btn" onclick="removeTrackFromVault('${track.id}')" title="Delete from Vault">✕</button>` : ''}
      </div>
    </div>
  `;
}

function escapeHtml(str) {
  return String(str || '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}

function handleRowPlay(id) {
  const found = playQueue.find(t => t.id === id);
  if (found) {
    if (playQueue[currentTrackIndex]?.id === id) {
      togglePlay();
    } else {
      playTrack(found);
    }
  }
}

function renderQueueGrid() {
  const grid = document.getElementById('mainQueueGrid');
  const modalGrid = document.getElementById('modalQueueGrid');
  const modalCount = document.getElementById('modalQueueCount');

  if (grid) grid.innerHTML = playQueue.map(t => renderTrackRow(t, 'queue')).join('');
  if (modalGrid) modalGrid.innerHTML = playQueue.map(t => renderTrackRow(t, 'queue')).join('');
  if (modalCount) modalCount.textContent = playQueue.length;
}

function toggleFav(id) {
  if (favorites.includes(id)) {
    favorites = favorites.filter(f => f !== id);
  } else {
    favorites.push(id);
  }
  localStorage.setItem('beyond_music_favs', JSON.stringify(favorites));
  renderQueueGrid();
  refreshVaultUI();
}

async function saveTrackFromRow(trackStr) {
  try {
    const track = typeof trackStr === 'string' ? JSON.parse(trackStr) : trackStr;
    if (track.streamURL && track.streamURL.startsWith('http')) {
      const resp = await fetch(track.streamURL);
      const blob = await resp.blob();
      await saveTrackToVault(track, blob);
    } else {
      await saveTrackToVault(track);
    }
    alert(`Saved "${track.title}" into your offline vault.`);
  } catch (err) {
    console.error('Failed to save to vault:', err);
    alert('Unable to cache stream offline. The track URL was stored in your vault metadata.');
    const track = typeof trackStr === 'string' ? JSON.parse(trackStr) : trackStr;
    saveTrackToVault(track);
  }
}

// Tab Switching
document.querySelectorAll('.music-tab-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.music-tab-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
    btn.classList.add('active');
    const target = document.getElementById('tab-' + btn.dataset.tab);
    if (target) target.classList.add('active');
  });
});

// Stations Click
document.querySelectorAll('.station-card').forEach(card => {
  card.addEventListener('click', () => {
    const station = card.dataset.station;
    tuneStation(station);
  });
});

async function tuneStation(station) {
  const spinner = document.getElementById('searchSpinner');
  if (spinner) spinner.style.display = 'block';
  try {
    const res = await fetch(`/beyond-music/api/search.php?station=${encodeURIComponent(station)}`);
    const data = await res.json();
    if (data.ok && data.tracks.length > 0) {
      playQueue = data.tracks;
      playTrack(playQueue[0]);
    }
  } catch (e) {
    console.error('Station tune failed:', e);
  } finally {
    if (spinner) spinner.style.display = 'none';
  }
}

// Search
let currentProvider = 'all';
document.querySelectorAll('.provider-btn').forEach(b => {
  b.addEventListener('click', () => {
    document.querySelectorAll('.provider-btn').forEach(item => item.classList.remove('active'));
    b.classList.add('active');
    currentProvider = b.dataset.provider;
    triggerSearch();
  });
});

function quickSearch(query) {
  const input = document.getElementById('musicSearchInput');
  if (input) input.value = query;
  triggerSearch();
}

async function triggerSearch() {
  const q = document.getElementById('musicSearchInput')?.value.trim();
  if (!q) return;
  
  const spinner = document.getElementById('searchSpinner');
  const summary = document.getElementById('searchResultSummary');
  const grid = document.getElementById('searchResultsGrid');

  if (spinner) spinner.style.display = 'inline';
  if (summary) summary.textContent = `Searching for "${q}"...`;

  try {
    const url = `/beyond-music/api/search.php?q=${encodeURIComponent(q)}&provider=${encodeURIComponent(currentProvider)}`;
    const res = await fetch(url);
    const data = await res.json();
    
    if (data.ok && data.tracks.length > 0) {
      if (summary) summary.textContent = `Found ${data.tracks.length} open tracks (${data.providerSummaries.join(' · ') || 'Live'})`;
      grid.innerHTML = data.tracks.map(t => {
        const json = encodeURIComponent(JSON.stringify(t));
        return `
          <div class="track-row" data-track-id="${t.id}">
            <button class="row-play-btn" onclick="playTrack(JSON.parse(decodeURIComponent('${json}')), null)">▶</button>
            <div class="row-art">${t.artworkURL ? `<img src="${t.artworkURL}" alt="">` : '♫'}</div>
            <div class="row-meta">
              <div class="row-title">${escapeHtml(t.title)}</div>
              <div class="row-sub">${escapeHtml(t.artist)} · ${escapeHtml(t.album)}</div>
            </div>
            <span class="row-source">${escapeHtml(t.providerName)}</span>
            <div class="row-actions">
              <button class="icon-action-btn" onclick="playQueue.push(JSON.parse(decodeURIComponent('${json}'))); renderQueueGrid(); alert('Added to queue!');" title="Add to Queue">+</button>
              <button class="icon-action-btn" onclick="saveTrackFromRow(decodeURIComponent('${json}'))" title="Save to Vault">⬇</button>
              <a class="icon-action-btn" href="${t.sourceURL}" target="_blank" rel="noopener" title="Source">↗</a>
            </div>
          </div>
        `;
      }).join('');
    } else {
      if (summary) summary.textContent = 'No tracks found';
      grid.innerHTML = '<p class="bos-muted" style="padding: 20px;">No open-license tracks matched that search. Try a broader term.</p>';
    }
  } catch (err) {
    if (summary) summary.textContent = 'Search failed';
    grid.innerHTML = '<p class="bos-muted" style="padding: 20px;">Could not connect to music search API.</p>';
  } finally {
    if (spinner) spinner.style.display = 'none';
  }
}

// Drag and drop local audio files
const dropZone = document.getElementById('audioDropZone');
const fileInput = document.getElementById('localAudioFileInput');

if (dropZone) {
  ['dragenter', 'dragover'].forEach(name => {
    dropZone.addEventListener(name, e => { e.preventDefault(); dropZone.classList.add('drag-over'); });
  });
  ['dragleave', 'drop'].forEach(name => {
    dropZone.addEventListener(name, e => { e.preventDefault(); dropZone.classList.remove('drag-over'); });
  });
  dropZone.addEventListener('drop', e => {
    const files = e.dataTransfer.files;
    handleLocalFiles(files);
  });
}

if (fileInput) {
  fileInput.addEventListener('change', e => {
    handleLocalFiles(e.target.files);
  });
}

function handleLocalFiles(fileList) {
  if (!fileList || fileList.length === 0) return;
  Array.from(fileList).forEach(file => {
    if (!file.type.startsWith('audio/') && !file.name.match(/\.(mp3|wav|m4a|ogg|aac|flac)$/i)) return;
    const cleanName = file.name.replace(/\.[^/.]+$/, '');
    const track = {
      id: 'local-' + Date.now() + '-' + Math.random().toString(36).substr(2, 6),
      title: cleanName,
      artist: 'Local Studio Audio',
      album: 'Offline Device Vault',
      durationSeconds: null,
      mood: 'focus',
      streamURL: null,
      downloadURL: null,
      artworkURL: null,
      sourceURL: null,
      licenseNote: 'Private Local File',
      providerName: 'Local File',
    };
    saveTrackToVault(track, file);
  });
}

// Playlist Resolving & Matching (Spotify / Apple Music)
let currentPlaylistResolvedTracks = [];

function quickPlaylist(url) {
  const input = document.getElementById('playlistUrlInput');
  if (input) input.value = url;
  resolvePlaylist();
}

async function resolvePlaylist() {
  const url = document.getElementById('playlistUrlInput')?.value.trim();
  if (!url) return;
  
  const btn = document.getElementById('btnResolvePlaylist');
  const stage = document.getElementById('playlistStage');
  const kicker = document.getElementById('playlistPlatformKicker');
  const titleDisplay = document.getElementById('playlistTitleDisplay');
  const summaryDisplay = document.getElementById('playlistMetaSummary');
  const thumbDisplay = document.getElementById('playlistThumbnail');
  const extLink = document.getElementById('playlistExternalLink');
  const embedWidget = document.getElementById('playlistEmbedWidget');
  const tracksGrid = document.getElementById('playlistTracksGrid');

  if (btn) {
    btn.disabled = true;
    btn.innerHTML = '<span>⏳</span> Connecting...';
  }

  try {
    const res = await fetch(`/beyond-music/api/playlist-resolver.php?url=${encodeURIComponent(url)}`);
    const data = await res.json();
    if (!data.ok) throw new Error(data.error || 'Failed to resolve playlist.');

    stage.style.display = 'block';
    kicker.textContent = data.platform === 'spotify' ? '🟢 Spotify Connected' : '🍎 Apple Music Connected';
    titleDisplay.textContent = data.title;
    summaryDisplay.textContent = `${data.track_count} tracks identified · ${data.platform.toUpperCase()}`;
    
    if (thumbDisplay) {
      thumbDisplay.innerHTML = data.thumbnail ? `<img src="${data.thumbnail}" alt="" style="width:100%;height:100%;object-fit:cover;">` : '♫';
    }
    if (extLink) extLink.href = data.source_url;

    // Render embed iframe
    if (embedWidget && data.embed_url) {
      const height = data.platform === 'spotify' ? 352 : 450;
      embedWidget.innerHTML = `<iframe src="${data.embed_url}" width="100%" height="${height}" frameborder="0" allowtransparency="true" allow="encrypted-media; autoplay; clipboard-write; fullscreen"></iframe>`;
    }

    currentPlaylistResolvedTracks = data.tracks || [];

    if (tracksGrid) {
      if (currentPlaylistResolvedTracks.length === 0) {
        tracksGrid.innerHTML = '<p class="bos-muted" style="padding:16px;">This playlist is active in the embedded player above.</p>';
      } else {
        tracksGrid.innerHTML = currentPlaylistResolvedTracks.map((t, idx) => {
          return `
            <div class="track-row" style="background: rgba(22, 10, 30, 0.75);">
              <button class="row-play-btn" onclick="matchAndPlayOpenTrack('${escapeHtml(t.title)}', '${escapeHtml(t.artist)}')" title="Match and play open audio">▶</button>
              <div class="row-meta">
                <div class="row-title">${idx + 1}. ${escapeHtml(t.title)}</div>
                <div class="row-sub">${escapeHtml(t.artist)}</div>
              </div>
              <span class="row-source">${data.platform === 'spotify' ? 'Spotify' : 'Apple Music'}</span>
              <div class="row-actions">
                <button class="icon-action-btn" onclick="searchForTrackMatch('${escapeHtml(t.title)} ${escapeHtml(t.artist)}')" title="Search Open Match">⌕</button>
              </div>
            </div>
          `;
        }).join('');
      }
    }
  } catch (err) {
    alert(err.message || 'Could not connect playlist.');
  } finally {
    if (btn) {
      btn.disabled = false;
      btn.innerHTML = '<span>🔗</span> Connect Playlist';
    }
  }
}

async function matchAndPlayOpenTrack(title, artist) {
  const query = `${title} ${artist}`;
  try {
    const res = await fetch(`/beyond-music/api/search.php?q=${encodeURIComponent(query)}`);
    const data = await res.json();
    if (data.ok && data.tracks.length > 0) {
      playTrack(data.tracks[0]);
    } else {
      alert(`No direct open-license stream found for "${title}". Switched to embedded player above.`);
    }
  } catch (e) {
    console.error(e);
  }
}

function searchForTrackMatch(query) {
  document.querySelector('[data-tab="discover"]')?.click();
  quickSearch(query);
}

document.getElementById('btnAddAllToQueue')?.addEventListener('click', async () => {
  if (currentPlaylistResolvedTracks.length === 0) {
    alert('No song titles available to queue.');
    return;
  }
  let added = 0;
  for (const t of currentPlaylistResolvedTracks.slice(0, 10)) {
    try {
      const res = await fetch(`/beyond-music/api/search.php?q=${encodeURIComponent(t.title + ' ' + t.artist)}`);
      const data = await res.json();
      if (data.ok && data.tracks.length > 0) {
        playQueue.push(data.tracks[0]);
        added++;
      }
    } catch(e){}
  }
  renderQueueGrid();
  alert(`Matched & queued ${added} open streams from this playlist.`);
});

// YouTube Preview
function previewYouTube() {
  const url = document.getElementById('ytUrlInput')?.value.trim();
  if (!url) return;
  let id = '';
  try {
    const u = new URL(url);
    if (u.hostname === 'youtu.be') id = u.pathname.slice(1);
    else if (u.pathname.startsWith('/shorts/')) id = u.pathname.split('/')[2];
    else id = u.searchParams.get('v');
  } catch(e){}

  const container = document.getElementById('ytPreviewFrameContainer');
  if (id && /^[A-Za-z0-9_-]{11}$/.test(id)) {
    container.innerHTML = `<iframe width="100%" height="360" src="https://www.youtube-nocookie.com/embed/${id}?autoplay=1&playsinline=1" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>`;
  } else {
    container.innerHTML = '<span style="color:#ff4181;">Please enter a valid YouTube or Shorts URL</span>';
  }
}

// Queue Dialog & Button Listeners
document.getElementById('openQueueDrawer')?.addEventListener('click', () => document.getElementById('queueModal')?.showModal());
document.getElementById('dockQueueBtn')?.addEventListener('click', () => document.getElementById('queueModal')?.showModal());
document.getElementById('heroPlayAllBtn')?.addEventListener('click', () => tuneStation('focus'));
document.getElementById('btnPlay')?.addEventListener('click', togglePlay);
document.getElementById('dockPlay')?.addEventListener('click', togglePlay);
document.getElementById('btnNext')?.addEventListener('click', playNext);
document.getElementById('dockNext')?.addEventListener('click', playNext);
document.getElementById('btnPrev')?.addEventListener('click', playPrev);
document.getElementById('dockPrev')?.addEventListener('click', playPrev);
document.getElementById('btnFav')?.addEventListener('click', () => {
  const cur = playQueue[currentTrackIndex];
  if (cur) toggleFav(cur.id);
});
document.getElementById('btnDownloadCurrent')?.addEventListener('click', () => {
  const cur = playQueue[currentTrackIndex];
  if (cur) saveTrackFromRow(cur);
});
document.getElementById('clearVaultBtn')?.addEventListener('click', () => {
  if (confirm('Clear all stored tracks from your offline IndexedDB vault?')) {
    if (!db) return;
    const tx = db.transaction('tracks', 'readwrite');
    tx.objectStore('tracks').clear();
    tx.oncomplete = () => refreshVaultUI();
  }
});

// Initialization
window.addEventListener('DOMContentLoaded', async () => {
  await initDB();
  renderQueueGrid();
  if (playQueue.length > 0) {
    updatePlayerUI(playQueue[0]);
    currentTrackIndex = 0;
  }
});
</script>

<?php bos_page_end(); ?>
