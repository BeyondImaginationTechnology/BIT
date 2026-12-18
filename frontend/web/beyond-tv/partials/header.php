<?php
require_once __DIR__ . '/../../includes/ecosystem.php';
render_beyond_bar('Beyond TV');
$currentTvPath = (string)(parse_url((string)($_SERVER['REQUEST_URI'] ?? '/beyond-tv/'), PHP_URL_PATH) ?: '/beyond-tv/');
$isWatch = $currentTvPath === '/beyond-tv/' || str_ends_with($currentTvPath, '/beyond-tv/index.php');
$isGuide = str_ends_with($currentTvPath, '/live-tv.php');
$isBrowse = str_ends_with($currentTvPath, '/browse.php') || str_ends_with($currentTvPath, '/title.php');
$isSafety = str_ends_with($currentTvPath, '/source-safety.php');
?>
<nav class="shell btv-subnav" aria-label="Beyond TV" style="display:flex;align-items:center;gap:8px;overflow-x:auto;padding:10px 14px;margin:10px auto 4px;border-radius:999px;background:rgba(13,17,36,.72);backdrop-filter:blur(16px);border:1px solid rgba(255,255,255,.14);box-shadow:inset 0 1px rgba(255,255,255,.18),0 10px 26px rgba(0,0,0,.3);">
  <a class="btn small<?= $isWatch ? ' btn-primary' : ' btn-secondary' ?>" href="/beyond-tv/" style="min-height:34px;padding:6px 14px;font-size:13px;white-space:nowrap;">Watch</a>
  <a class="btn small<?= $isGuide ? ' btn-primary' : ' btn-secondary' ?>" href="/beyond-tv/live-tv.php" style="min-height:34px;padding:6px 14px;font-size:13px;white-space:nowrap;">Guide</a>
  <a class="btn small btn-secondary" href="/beyond-tv/studio.php" style="min-height:34px;padding:6px 14px;font-size:13px;white-space:nowrap;color:#ddd6fe;">🎙️ 3D Studio</a>
  <a class="btn small<?= $isBrowse ? ' btn-primary' : ' btn-secondary' ?>" href="/beyond-tv/browse.php" style="min-height:34px;padding:6px 14px;font-size:13px;white-space:nowrap;">Browse</a>
  <a class="btn small<?= $isSafety ? ' btn-primary' : ' btn-secondary' ?>" href="/beyond-tv/source-safety.php" style="min-height:34px;padding:6px 14px;font-size:13px;white-space:nowrap;">Source Safety</a>
</nav>
<script>
(function() {
  function initTvMenu() {
    const btn = document.querySelector('.tv-header .menu-btn');
    const nav = document.querySelector('.tv-header .mobile-nav');
    if (btn && nav && !btn.dataset.tvMenuBound) {
      btn.dataset.tvMenuBound = 'true';
      btn.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        const open = nav.classList.toggle('is-open');
        if (open) {
          nav.removeAttribute('hidden');
          nav.style.setProperty('display', 'grid', 'important');
        } else {
          nav.setAttribute('hidden', '');
          nav.style.setProperty('display', 'none', 'important');
        }
        btn.setAttribute('aria-expanded', String(open));
      });
      document.addEventListener('click', function(e) {
        if (nav.classList.contains('is-open') && !btn.contains(e.target) && !nav.contains(e.target)) {
          nav.classList.remove('is-open');
          nav.setAttribute('hidden', '');
          nav.style.setProperty('display', 'none', 'important');
          btn.setAttribute('aria-expanded', 'false');
        }
      });
    }
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initTvMenu);
  } else {
    initTvMenu();
  }
})();
</script>
