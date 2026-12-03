(function () {
  'use strict';
  var root = document.documentElement;
  var themes = ['fall', 'winter', 'forest', 'ocean', 'sunset', 'dark', 'light'];
  var icons = { fall: '\uD83C\uDF42', winter: '\u2744\uFE0F', forest: '\uD83C\uDF32', ocean: '\uD83C\uDF0A', sunset: '\uD83C\uDF07', dark: '\uD83C\uDF19', light: '\u2600\uFE0F' };
  var labels = { fall: 'Fall', winter: 'Winter', forest: 'Forest', ocean: 'Ocean', sunset: 'Sunset', dark: 'Dark', light: 'Light' };
  var isHomepage = document.body && document.body.classList.contains('home-page');
  if (isHomepage) {
    themes.push('sentinel');
    Object.assign(labels, { fall: 'Academy', winter: 'Touché', forest: 'Home', ocean: 'Cyber', sunset: 'Creator', dark: 'Gaming', light: 'Core', sentinel: 'Sentinel' });
    Object.assign(icons, { fall: '📚', winter: '📱', forest: '⌂', ocean: '🔐', sunset: '🎨', dark: '🎮', light: '🧊', sentinel: '⛊' });
  }
  function validTheme(theme) { return themes.indexOf(theme) !== -1; }
  function defaultTheme() { var preferred = root.getAttribute('data-default-theme'); return validTheme(preferred) ? preferred : 'dark'; }
  // A page default is only a fallback; a visitor's saved choice takes precedence.
  function savedTheme() { try { var saved = localStorage.getItem('beyond-theme'); if (validTheme(saved)) return saved; } catch (error) {} return defaultTheme(); }
  function each(selector, callback) { var nodes = document.querySelectorAll(selector); for (var index = 0; index < nodes.length; index += 1) callback(nodes[index]); }
  function applyTheme(theme) {
    if (!validTheme(theme)) theme = defaultTheme();
    root.setAttribute('data-theme', theme);
    each('[data-edition-name]', function(n) { n.textContent = 'BIT OS ' + labels[theme]; });
    each('[data-edition-save]', function(n) { n.textContent = 'Keep ' + labels[theme]; });
    var next = themes[(themes.indexOf(theme) + 1) % themes.length];
    each('.theme-toggle', function (button) {
      button.textContent = icons[theme];
      if (isHomepage && (theme === 'forest' || theme === 'sentinel')) {
        var mark = document.createElement('span');
        mark.className = theme === 'forest' ? 'bos-home-theme-gem' : 'bos-sentinel-theme-shield';
        mark.setAttribute('aria-hidden', 'true');
        button.replaceChildren(mark);
      }
      var title = labels[theme] + ' theme - switch to ' + labels[next];
      var ariaLabel = 'Current theme ' + labels[theme] + '. Switch to ' + labels[next] + ' theme';
      button.title = title;
      button.setAttribute('aria-label', ariaLabel);
      button.setAttribute('data-i18n-title', title);
      button.setAttribute('data-i18n-aria-label', ariaLabel);
    });
    var meta = document.querySelector('meta[name="theme-color"]');
    if (meta) meta.setAttribute('content', theme === 'sentinel' ? '#16090e' : theme === 'fall' ? '#24140d' : theme === 'winter' ? '#0e1d33' : theme === 'light' ? '#f4f6fc' : theme === 'sunset' ? '#32113d' : theme === 'ocean' ? '#071E2E' : theme === 'forest' ? '#101C16' : '#050817');
    if (window.renderThemeBgAnimations) window.renderThemeBgAnimations(theme);
  }
  function closestByClass(node, className) { while (node && node !== document) { if (node.classList && node.classList.contains(className)) return node; node = node.parentNode; } return null; }
  function emitLocale(locale) {
    var event;
    if (typeof CustomEvent === 'function') event = new CustomEvent('beyond:locale-change', { detail: { locale: locale } });
    else { event = document.createEvent('CustomEvent'); event.initCustomEvent('beyond:locale-change', true, false, { locale: locale }); }
    document.dispatchEvent(event);
  }
  function initializeControls() {
    applyTheme(savedTheme());
    var savedLocale = 'en';
    try {
      var param = (new URLSearchParams(window.location.search)).get('lang') || (new URLSearchParams(window.location.search)).get('locale');
      savedLocale = param || localStorage.getItem('beyond-locale') || 'en';
    } catch (error) {}
    each('.bos-locale-picker', function (picker) {
      for (var index = 0; index < picker.options.length; index += 1) if (picker.options[index].value === savedLocale) picker.value = savedLocale;
    });
    root.lang = savedLocale;
  }
  var slideshowTimer;
  function startGuestSlideshow() {
    if (!isHomepage || !document.body.hasAttribute('data-theme-slideshow')) return;
    try {
      if (validTheme(localStorage.getItem('beyond-theme'))) return;
    } catch (error) {}
    var lastActivity = Date.now();
    function markActivity() { lastActivity = Date.now(); }
    ['pointermove', 'pointerdown', 'keydown', 'scroll'].forEach(function (name) {
      window.addEventListener(name, markActivity, { passive: true });
    });
    document.addEventListener('visibilitychange', markActivity);
    slideshowTimer = setInterval(function () {
      if (document.hidden || Date.now() - lastActivity < 10000 ||
          window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
      var current = themes.indexOf(root.dataset.theme);
      applyTheme(themes[(current + 1) % themes.length]);
    }, 5000);
  }
  startGuestSlideshow();
  if (isHomepage) {
    each('[data-edition-save]', function(b) { b.addEventListener('click', function() { saveTheme(root.dataset.theme); }); });
    each('[data-edition-step]', function (button) {
      button.addEventListener('click', function () {
        var current = themes.indexOf(root.dataset.theme);
        var index = (current + Number(button.dataset.editionStep) + themes.length) % themes.length;
        applyTheme(themes[index]);
        showThemeNotice(labels[themes[index]] + ' preview');
      });
    });
  }
  var themeNotice;
  var noticeTimer;
  function showThemeNotice(message) {
    if (!themeNotice) {
      themeNotice = document.createElement('div');
      themeNotice.setAttribute('role', 'status');
      themeNotice.style.cssText = 'position:fixed;bottom:calc(20px + env(safe-area-inset-bottom));left:50%;transform:translateX(-50%);z-index:2147483647;padding:8px 16px;border-radius:20px;background:#182330;color:#fff;box-shadow:0 3px 16px #0004;font:600 14px/1.5 system-ui;pointer-events:none;white-space:nowrap';
      document.body.appendChild(themeNotice);
    }
    clearTimeout(noticeTimer);
    themeNotice.hidden = false;
    themeNotice.textContent = message;
    noticeTimer = setTimeout(function () { themeNotice.hidden = true; }, 2300);
  }
  function saveTheme(theme) {
    try {
      localStorage.setItem('beyond-theme', theme);
      if (isHomepage) showThemeNotice(labels[theme] + ' theme saved!');
    } catch (error) {
      if (isHomepage) showThemeNotice(labels[theme] + ' selected for this visit');
    }
    clearInterval(slideshowTimer);
    applyTheme(theme);
  }
  var lastThemeTouch = 0;
  function activateTheme(event) {
    var button = closestByClass(event.target, 'bos-theme-toggle');
    if (!button) return false;
    event.preventDefault();
    var current = validTheme(root.getAttribute('data-theme')) ? root.getAttribute('data-theme') : defaultTheme();
    var next = themes[(themes.indexOf(current) + 1) % themes.length];
    saveTheme(next);
    return true;
  }
  document.addEventListener('touchend', function (event) {
    if (activateTheme(event)) lastThemeTouch = Date.now();
  }, false);
  document.addEventListener('click', function (event) {
    if (Date.now() - lastThemeTouch < 700 && closestByClass(event.target, 'bos-theme-toggle')) {
      event.preventDefault();
      return;
    }
    activateTheme(event);
  });
  document.addEventListener('change', function (event) {
    var picker = event.target;
    if (!picker || !picker.classList || !picker.classList.contains('bos-locale-picker')) return;
    root.lang = picker.value;
    try {
      localStorage.setItem('beyond-locale', picker.value);
      document.cookie = 'beyond_locale=' + encodeURIComponent(picker.value) + '; path=/; max-age=31536000';
    } catch (error) {}
    each('.bos-locale-picker', function (other) {
      if (other !== picker && other.value !== picker.value) other.value = picker.value;
    });
    emitLocale(picker.value);
  });
  applyTheme(savedTheme());
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initializeControls);
  else initializeControls();
})();
