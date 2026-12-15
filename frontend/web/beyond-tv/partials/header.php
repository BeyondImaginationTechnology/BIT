<?php
require_once __DIR__ . '/../../includes/ecosystem.php';
render_beyond_bar('Beyond TV');
?>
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
