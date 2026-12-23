(async () => {
  document.body.classList.toggle('bb-windows', window.beyondBrowser?.platform === 'win32');
  const HOME_URL = 'https://beyondimagination.co.technology/';
  const VPN_PROXY_BASE = 'https://web.beyondimagination.co.technology/api/vpn-proxy.php?url=';
  const VPN_PORTAL_URL = 'https://web.beyondimagination.co.technology/vpn.php';

  const STORAGE_BOOKMARKS = 'beyond_desktop_bookmarks_v1';
  const STORAGE_HISTORY = 'beyond_desktop_history_v1';
  const STORAGE_VPN = 'beyond_desktop_vpn_v1';
  const STORAGE_PROXY = 'beyond_desktop_socks_proxy_v1';

  const QUICK_TILES = [
    { title: 'Beyond ID', subtitle: 'Account & Wallet', url: 'https://beyondimagination.co.technology/beyond-id/dashboard/', icon: '🪪' },
    { title: 'Beyond Health', subtitle: 'Profile & Trackers', url: 'https://beyondimagination.co.technology/beyond-id/dashboard/health.php', icon: '❤️' },
    { title: 'Beyond OS', subtitle: 'Web Shell', url: 'https://beyondimagination.co.technology/os/', icon: '🖥️' },
    { title: 'Beyond Web', subtitle: 'Cloud VPS', url: 'https://web.beyondimagination.co.technology/', icon: '☁️' },
    { title: 'Beyond VPN', subtitle: 'Mesh Gateway', url: VPN_PORTAL_URL, icon: '🛡️' },
    { title: 'Beyond TV', subtitle: 'Streaming', url: 'https://beyondimagination.co.technology/beyond-tv/', icon: '📺' },
    { title: 'Beyond Games', subtitle: 'Arcade', url: 'https://beyondimagination.co.technology/beyond-games/', icon: '🎮' },
    { title: 'Beyond Phone', subtitle: 'Dialer & Lines', url: 'https://beyondimagination.co.technology/beyond-phone/', icon: '📞' },
    { title: 'Beyond Messages', subtitle: 'SMS & Chat', url: 'https://beyondimagination.co.technology/beyond-messages/', icon: '💬' },
    { title: 'Google', subtitle: 'Web Search', url: 'https://www.google.com', icon: '🔍' }
  ];

  const DEFAULT_BOOKMARKS = [
    { title: 'Beyond OS', url: 'https://beyondimagination.co.technology/os/' },
    { title: 'Beyond VPN', url: VPN_PORTAL_URL },
    { title: 'Check VPN IP', url: 'https://api.ipify.org?format=json' },
    { title: 'Google', url: 'https://www.google.com' }
  ];

  const state = {
    tabs: [],
    closedTabs: [],
    sessionMode: localStorage.getItem('bb_session_mode') || 'signed-in',
    activeTabId: null,
    vpnEnabled: localStorage.getItem(STORAGE_VPN) === '1',
    customProxy: localStorage.getItem(STORAGE_PROXY) || '',
    bookmarks: loadJson(STORAGE_BOOKMARKS, DEFAULT_BOOKMARKS),
    history: loadJson(STORAGE_HISTORY, []),
    drawerTab: 'bookmarks'
  };

  const els = {
    tabs: document.getElementById('bbTabs'),
    tabstrip: document.getElementById('bbTabstrip'),
    tabsToggle: document.getElementById('bbTabsToggle'),
    tabCount: document.getElementById('bbTabCount'),
    shellReloadBtn: document.getElementById('bbShellReloadBtn'),
    newTabBtn: document.getElementById('bbNewTabBtn'),
    newIncognitoBtn: document.getElementById('bbNewIncognitoBtn'),
    backBtn: document.getElementById('bbBackBtn'),
    forwardBtn: document.getElementById('bbForwardBtn'),
    reloadBtn: document.getElementById('bbReloadBtn'),
    homeBtn: document.getElementById('bbHomeBtn'),
    omniboxForm: document.getElementById('bbOmniboxForm'),
    addressInput: document.getElementById('bbAddressInput'),
    securityBadge: document.getElementById('bbSecurityBadge'),
    bookmarkBtn: document.getElementById('bbBookmarkBtn'),
    favoritesBtn: document.getElementById('bbFavoritesBtn'),
    favoritesMenu: document.getElementById('bbFavoritesMenu'),
    vpnToggle: document.getElementById('bbVpnToggle'),
    sessionBtn: document.getElementById('bbSessionBtn'),
    devToolsBtn: document.getElementById('bbDevToolsBtn'),
    drawerToggle: document.getElementById('bbDrawerToggle'),
    bookmarksBar: document.getElementById('bbBookmarksBar'),
    startPage: document.getElementById('bbStartPage'),
    startVpnBadge: document.getElementById('bbStartVpnBadge'),
    startVpnText: document.getElementById('bbStartVpnText'),
    engineInfo: document.getElementById('bbEngineInfo'),
    startSearchForm: document.getElementById('bbStartSearchForm'),
    startSearchInput: document.getElementById('bbStartSearchInput'),
    quickTiles: document.getElementById('bbQuickTiles'),
    checkIpBtn: document.getElementById('bbCheckIpBtn'),
    openVpnPortalBtn: document.getElementById('bbOpenVpnPortalBtn'),
    webviewsHost: document.getElementById('bbWebviewsHost'),
    drawer: document.getElementById('bbDrawer'),
    drawerBody: document.getElementById('bbDrawerBody')
  };

  if (window.beyondBrowser?.versions?.chrome) {
    els.engineInfo.textContent = `Chromium ${window.beyondBrowser.versions.chrome} · Electron ${window.beyondBrowser.versions.electron} · Beyond VPN Ready`;
  }

  function loadJson(key, fallback) {
    try {
      const raw = localStorage.getItem(key);
      return raw ? JSON.parse(raw) : fallback;
    } catch {
      return fallback;
    }
  }

  function saveJson(key, value) {
    try {
      localStorage.setItem(key, JSON.stringify(value));
    } catch {}
  }

  function normalizeUrl(raw) {
    const trimmed = (raw || '').trim();
    if (!trimmed || trimmed === HOME_URL) return HOME_URL;
    if (/^https?:\/\//i.test(trimmed)) return trimmed;
    if (/^[\w-]+(\.[\w-]+)+(:\d+)?(\/.*)?$/i.test(trimmed)) {
      return 'https://' + trimmed;
    }
    return 'https://beyondimagination.co.technology/ai/chat.php?prompt=' + encodeURIComponent(trimmed);
  }

  function extractDisplayUrl(url) {
    if (!url || url === HOME_URL) return HOME_URL;
    if (url.startsWith(VPN_PROXY_BASE)) {
      try {
        const u = new URL(url);
        return u.searchParams.get('url') || url;
      } catch {
        return url;
      }
    }
    return url;
  }

  function buildTargetUrl(displayUrl) {
    if (displayUrl === HOME_URL) return HOME_URL;
    if (state.vpnEnabled && !state.customProxy && !displayUrl.startsWith(VPN_PROXY_BASE)) {
      return VPN_PROXY_BASE + encodeURIComponent(displayUrl);
    }
    return displayUrl;
  }

  function activeTab() {
    return state.tabs.find((t) => t.id === state.activeTabId) || null;
  }

  function showTabs(open) {
    els.tabstrip.hidden = !open;
    els.tabsToggle.setAttribute('aria-expanded', String(open));
  }

  function switchTab(id) {
    if (!state.tabs.some((tab) => tab.id === id)) return;
    state.activeTabId = id;
    showTabs(false);
    render();
  }

  function getActivePartition(tab) {
    if (tab && tab.incognito) return 'beyond-incognito';
    return state.sessionMode === 'guest' ? 'beyond-guest' : 'persist:beyond';
  }

  function createWebviewForTab(tab) {
    const wv = document.createElement('webview');
    wv.setAttribute('partition', getActivePartition(tab));
    wv.setAttribute('allowpopups', '');

    wv.addEventListener('did-navigate', (e) => syncFromWebview(tab, e.url));
    wv.addEventListener('did-navigate-in-page', (e) => {
      if (e.isMainFrame) syncFromWebview(tab, e.url);
    });
    wv.addEventListener('page-title-updated', (e) => {
      if (e.title) {
        tab.title = e.title;
        renderTabs();
      }
    });
    wv.addEventListener('did-finish-load', () => {
      try {
        if (new URL(wv.getURL()).origin === new URL(HOME_URL).origin) {
          wv.insertCSS('#beyond-os-shell { display: none !important; }').catch(() => {});
        }
      } catch {}
    });

    els.webviewsHost.appendChild(wv);
    tab.webview = wv;
  }

  function syncFromWebview(tab, rawUrl) {
    const displayUrl = extractDisplayUrl(rawUrl);
    if (!state.vpnEnabled && rawUrl.startsWith(VPN_PROXY_BASE)) {
      tab.webview.src = displayUrl;
      return;
    }
    tab.url = displayUrl;
    if (!tab.incognito && displayUrl !== HOME_URL) {
      state.history.unshift({ title: tab.title || displayUrl, url: displayUrl, ts: Date.now() });
      state.history = state.history.slice(0, 80);
      saveJson(STORAGE_HISTORY, state.history);
    }
    if (tab.id === state.activeTabId) {
      renderToolbar();
      renderDrawer();
    }
  }

  function createTab(url = HOME_URL, incognito = false) {
    const id = 'tab_' + Math.random().toString(36).slice(2, 9);
    const tab = {
      id,
      incognito,
      url,
      title: incognito && url === HOME_URL ? 'Private Tab' : (url === HOME_URL ? 'New Tab' : url),
      webview: null
    };
    createWebviewForTab(tab);
    state.tabs.push(tab);
    state.activeTabId = id;
    tab.webview.src = buildTargetUrl(url);
    render();
  }

  function closeTab(id) {
    const idx = state.tabs.findIndex((t) => t.id === id);
    if (idx === -1) return;
    const [removed] = state.tabs.splice(idx, 1);
    if (!removed.incognito) state.closedTabs.push({ url: removed.url, title: removed.title });
    removed.webview?.remove();
    if (removed.incognito && !state.tabs.some((t) => t.incognito)) {
      window.beyondBrowser?.clearPrivateData();
    }
    if (state.tabs.length === 0) {
      createTab(HOME_URL, false);
      return;
    }
    if (state.activeTabId === id) {
      state.activeTabId = state.tabs[Math.min(idx, state.tabs.length - 1)].id;
    }
    if (state.tabs.length === 1) showTabs(true);
    render();
  }

  function navigate(rawInput) {
    const tab = activeTab();
    if (!tab) return;
    const normalized = normalizeUrl(rawInput);
    tab.url = normalized;
    tab.webview.src = buildTargetUrl(normalized);
    render();
  }

  async function applyDesktopProxy() {
    if (!window.beyondBrowser?.setProxy) return;
    const rules = state.vpnEnabled && state.customProxy ? state.customProxy : '';
    await window.beyondBrowser.setProxy('persist:beyond', rules);
    await window.beyondBrowser.setProxy('beyond-incognito', rules);
  }

  async function toggleVpn() {
    state.vpnEnabled = !state.vpnEnabled;
    localStorage.setItem(STORAGE_VPN, state.vpnEnabled ? '1' : '0');
    await applyDesktopProxy();
    const tab = activeTab();
    if (tab && tab.url !== HOME_URL) {
      tab.webview.src = buildTargetUrl(tab.url);
    }
    render();
  }

  function toggleBookmark() {
    const tab = activeTab();
    if (!tab) return;
    const idx = state.bookmarks.findIndex((b) => b.url === tab.url);
    if (idx >= 0) {
      state.bookmarks.splice(idx, 1);
    } else {
      state.bookmarks.push({ title: tab.title || tab.url, url: tab.url });
    }
    saveJson(STORAGE_BOOKMARKS, state.bookmarks);
    renderBookmarks();
    renderToolbar();
  }

  function renderTabs() {
    els.tabs.innerHTML = '';
    els.tabCount.textContent = String(state.tabs.length);
    for (const tab of state.tabs) {
      const el = document.createElement('div');
      el.className = 'bb-tab' + (tab.id === state.activeTabId ? ' active' : '') + (tab.incognito ? ' incognito' : '');
      el.addEventListener('click', () => switchTab(tab.id));
      el.addEventListener('contextmenu', (event) => {
        event.preventDefault();
        window.beyondBrowser?.showTabMenu?.(tab.id);
      });

      const icon = document.createElement('span');
      icon.textContent = tab.incognito ? '🕵️' : (state.vpnEnabled && tab.url !== HOME_URL ? '🛡️' : '🌐');

      const title = document.createElement('span');
      title.className = 'bb-tab-title';
      title.textContent = tab.title;

      const close = document.createElement('button');
      close.type = 'button';
      close.className = 'bb-tab-close';
      close.textContent = '×';
      close.title = `Close ${tab.title}`;
      close.addEventListener('click', (e) => {
        e.stopPropagation();
        closeTab(tab.id);
      });

      el.append(icon, title, close);
      els.tabs.appendChild(el);
    }
  }

  function renderToolbar() {
    const tab = activeTab();
    const url = tab ? tab.url : HOME_URL;
    els.addressInput.value = url;
    els.backBtn.disabled = !tab?.webview?.canGoBack?.();
    els.forwardBtn.disabled = !tab?.webview?.canGoForward?.();

    const isBookmarked = state.bookmarks.some((b) => b.url === url);
    els.bookmarkBtn.textContent = isBookmarked ? '★' : '☆';
    els.bookmarkBtn.disabled = !tab;

    els.vpnToggle.setAttribute('aria-pressed', String(state.vpnEnabled));
    els.vpnToggle.querySelector('.bb-vpn-label').textContent = state.vpnEnabled ? 'Beyond VPN: ON' : 'Beyond VPN: OFF';
    els.securityBadge.textContent = state.vpnEnabled ? '🛡️' : (url.startsWith('http://') ? '⚠️' : '🔒');
    els.startVpnBadge.classList.toggle('active', state.vpnEnabled);
    els.startVpnText.textContent = state.vpnEnabled
      ? (state.customProxy ? `Beyond VPN Tunnel (${state.customProxy})` : 'Beyond VPN Proxy Active · Toronto Datacenter')
      : 'Chromium Engine · Beyond VPN Ready';
  }

  function renderViewport() {
    const tab = activeTab();
    els.startPage.hidden = true;
    els.webviewsHost.hidden = false;

    for (const t of state.tabs) {
      if (t.webview) {
        t.webview.classList.toggle('active', t.id === state.activeTabId);
      }
    }
  }

  function renderBookmarks() {
    els.bookmarksBar.innerHTML = '';
    els.favoritesMenu.innerHTML = '';
    for (const bm of state.bookmarks) {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'bb-bookmark-chip';
      btn.textContent = bm.title;
      btn.addEventListener('click', () => navigate(bm.url));
      els.bookmarksBar.appendChild(btn);
      const favorite = document.createElement('button');
      favorite.type = 'button';
      favorite.textContent = `★ ${bm.title}`;
      favorite.title = bm.url;
      favorite.addEventListener('click', () => {
        navigate(bm.url);
        els.favoritesMenu.hidden = true;
        els.favoritesBtn.setAttribute('aria-expanded', 'false');
      });
      els.favoritesMenu.appendChild(favorite);
    }
    if (state.bookmarks.length === 0) els.favoritesMenu.textContent = 'No favorites yet. Use ☆ to save this page.';
  }

  function renderDrawer() {
    if (els.drawer.hidden) return;
    els.drawerBody.innerHTML = '';

    if (state.drawerTab === 'bookmarks') {
      for (const bm of state.bookmarks) {
        const row = document.createElement('div');
        row.className = 'bb-drawer-item';
        row.textContent = `★ ${bm.title}`;
        row.addEventListener('click', () => navigate(bm.url));
        els.drawerBody.appendChild(row);
      }
    } else if (state.drawerTab === 'history') {
      const syncBtn = document.createElement('button');
      syncBtn.type = 'button';
      syncBtn.className = 'bb-btn primary';
      syncBtn.style.marginBottom = '8px';
      syncBtn.textContent = '🔄 Sync Chrome History & Bookmarks';
      syncBtn.addEventListener('click', async () => {
        if (!window.beyondBrowser?.syncChrome) return;
        syncBtn.textContent = 'Syncing...';
        const res = await window.beyondBrowser.syncChrome();
        if (res?.history?.length) {
          const existingUrls = new Set(state.history.map((h) => h.url));
          const merged = [...state.history];
          for (const h of res.history) {
            if (!existingUrls.has(h.url)) merged.push(h);
          }
          state.history = merged.slice(0, 120);
          saveJson(STORAGE_HISTORY, state.history);
        }
        if (res?.bookmarks?.length) {
          const existingBm = new Set(state.bookmarks.map((b) => b.url));
          for (const bm of res.bookmarks) {
            if (!existingBm.has(bm.url)) state.bookmarks.push(bm);
          }
          saveJson(STORAGE_BOOKMARKS, state.bookmarks);
          renderBookmarks();
        }
        renderDrawer();
      });
      els.drawerBody.appendChild(syncBtn);

      for (const item of state.history) {
        const row = document.createElement('div');
        row.className = 'bb-drawer-item';
        row.textContent = item.title;
        row.addEventListener('click', () => navigate(item.url));
        els.drawerBody.appendChild(row);
      }
    } else if (state.drawerTab === 'vpn') {
      const form = document.createElement('form');
      form.className = 'bb-proxy-form';
      form.innerHTML = `
        <div style="font-size:13px;font-weight:700;">Beyond VPN Transport</div>
        <div style="font-size:12px;color:var(--bb-muted);">Leave SOCKS5/HTTP empty to use Beyond Web Web Proxy, or enter a local WireGuard/SOCKS5 endpoint (e.g. <code>socks5://127.0.0.1:1080</code>).</div>
        <input type="text" id="bbCustomProxyInput" placeholder="socks5://127.0.0.1:1080" value="${state.customProxy.replace(/"/g, '&quot;')}">
        <button type="submit" class="bb-btn primary">Save Tunnel Endpoint</button>
        <hr style="border:0;border-top:1px solid var(--bb-border);margin:8px 0;">
        <label style="display:flex;align-items:center;gap:8px;font-size:12px;cursor:pointer;">
          <input type="checkbox" id="bbHwAccelToggle" checked>
          <span>GPU Hardware Acceleration (restart to apply)</span>
        </label>
      `;
      const hwToggle = form.querySelector('#bbHwAccelToggle');
      window.beyondBrowser?.getSettings?.().then((s) => {
        if (s && typeof s.hardwareAcceleration === 'boolean') {
          hwToggle.checked = s.hardwareAcceleration;
        }
      });
      hwToggle.addEventListener('change', async () => {
        await window.beyondBrowser?.setHardwareAcceleration?.(hwToggle.checked);
      });
      form.addEventListener('submit', async (e) => {
        e.preventDefault();
        state.customProxy = form.querySelector('#bbCustomProxyInput').value.trim();
        localStorage.setItem(STORAGE_PROXY, state.customProxy);
        await applyDesktopProxy();
        renderToolbar();
      });
      els.drawerBody.appendChild(form);
    }
    if (state.drawerTab === 'tools') {
      const box = document.createElement('div');
      box.className = 'bb-drawer-tools';
      box.style.display = 'flex';
      box.style.flexDirection = 'column';
      box.style.gap = '10px';
      box.innerHTML = `
        <div style="display:flex;gap:6px;flex-wrap:wrap">
          <button type="button" class="bb-btn ghost" id="bbDrawerBack">← Back</button>
          <button type="button" class="bb-btn ghost" id="bbDrawerFwd">→ Forward</button>
          <button type="button" class="bb-btn ghost" id="bbDrawerReload">↻ Reload</button>
          <button type="button" class="bb-btn ghost" id="bbDrawerHome">🏠 Home</button>
        </div>
        <button type="button" class="bb-btn ghost" id="bbDrawerDevTools">🛠️ Toggle DevTools</button>
        <div style="display:flex;flex-direction:column;gap:4px">
          <label style="font-size:12px;font-weight:700;opacity:0.8">Browser Theme</label>
          <select id="bbThemeSelect" class="bb-theme-select" aria-label="Browser Theme">
            <option value="light">☀️ Core Light</option>
            <option value="sunset">🌇 Sunset</option>
            <option value="dark">🌙 Dark</option>
            <option value="ocean">🌊 Ocean</option>
            <option value="forest">🌲 Forest</option>
          </select>
        </div>
        <div style="display:flex;flex-direction:column;gap:6px;padding-top:6px;border-top:1px solid rgba(255,255,255,0.12)">
          <button type="button" class="bb-btn primary" id="bbDrawerUpdateBtn">🔄 Check for Updates</button>
          <small id="bbDrawerUpdateStatus" style="font-size:12px;opacity:0.85"></small>
        </div>
      `;
      box.querySelector('#bbDrawerBack').addEventListener('click', () => activeTab()?.webview?.goBack());
      box.querySelector('#bbDrawerFwd').addEventListener('click', () => activeTab()?.webview?.goForward());
      box.querySelector('#bbDrawerReload').addEventListener('click', () => activeTab()?.webview?.reload());
      box.querySelector('#bbDrawerHome').addEventListener('click', () => navigate(HOME_URL));
      box.querySelector('#bbDrawerDevTools').addEventListener('click', () => els.devToolsBtn?.click());

      const sel = box.querySelector('#bbThemeSelect');
      sel.value = localStorage.getItem('bb_theme') || 'light';
      sel.addEventListener('change', (e) => {
        document.body.setAttribute('data-bb-theme', e.target.value);
        localStorage.setItem('bb_theme', e.target.value);
      });

      const updBtn = box.querySelector('#bbDrawerUpdateBtn');
      const updStatus = box.querySelector('#bbDrawerUpdateStatus');
      updBtn.addEventListener('click', async () => {
        if (updateReadyToInstall) {
          window.beyondBrowser?.installUpdate?.();
          return;
        }
        updStatus.textContent = 'Checking for updates...';
        const res = await window.beyondBrowser?.checkForUpdates?.();
        if (res && !res.ok) {
          updStatus.textContent = res.message || 'Update check failed.';
        }
      });
      els.drawerBody.appendChild(box);
    }
  }

  function renderQuickTiles() {
    els.quickTiles.innerHTML = '';
    for (const tile of QUICK_TILES) {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'bb-tile';
      btn.innerHTML = `<span class="bb-tile-icon">${tile.icon}</span><span><strong>${tile.title}</strong><small>${tile.subtitle}</small></span>`;
      btn.addEventListener('click', () => navigate(tile.url));
      els.quickTiles.appendChild(btn);
    }
  }

  function renderTabsDropdown() {
    const dd = document.getElementById('bbNavTabsDropdown');
    if (!dd) return;
    dd.innerHTML = '';
    state.tabs.forEach((tab) => {
      const row = document.createElement('div');
      row.className = 'bb-dd-tab-row' + (tab.id === state.activeTabId ? ' is-active' : '');
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'bb-dd-tab-btn';
      btn.textContent = (tab.incognito ? '🕵️ ' : '🌐 ') + (tab.title || 'New Tab');
      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        activateTab(tab.id);
      });
      const closeBtn = document.createElement('button');
      closeBtn.type = 'button';
      closeBtn.className = 'bb-dd-tab-close';
      closeBtn.textContent = '×';
      closeBtn.title = 'Close Tab';
      closeBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        closeTab(tab.id);
      });
      row.appendChild(btn);
      row.appendChild(closeBtn);
      dd.appendChild(row);
    });
    const sep = document.createElement('div');
    sep.className = 'bb-dd-sep';
    dd.appendChild(sep);

    const newTabLink = document.createElement('a');
    newTabLink.href = '#new-tab';
    newTabLink.textContent = '+ New Tab (Ctrl+T)';
    newTabLink.addEventListener('click', (e) => {
      e.preventDefault();
      createTab(HOME_URL, false);
    });
    dd.appendChild(newTabLink);
  }

  function renderHistoryDropdown() {
    const dd = document.getElementById('bbNavHistoryDropdown');
    if (!dd) return;
    dd.innerHTML = '';
    const recent = (state.history || []).slice(0, 5);
    if (recent.length === 0) {
      const empty = document.createElement('div');
      empty.className = 'bb-dd-tab-btn';
      empty.style.opacity = '0.6';
      empty.textContent = 'No recent URLs yet';
      dd.appendChild(empty);
    } else {
      recent.forEach((item) => {
        const a = document.createElement('a');
        a.href = item.url || '#';
        a.textContent = '🌐 ' + (item.title || item.url);
        a.title = item.url || '';
        a.addEventListener('click', (e) => {
          e.preventDefault();
          if (item.url) navigate(item.url);
        });
        dd.appendChild(a);
      });
    }
    const sep = document.createElement('div');
    sep.className = 'bb-dd-sep';
    dd.appendChild(sep);
    const full = document.createElement('a');
    full.href = '#open-history';
    full.textContent = '🕘 Full History';
    full.addEventListener('click', (e) => {
      e.preventDefault();
      els.drawerToggle?.click();
    });
    dd.appendChild(full);
  }

  function render() {
    renderTabs();
    renderTabsDropdown();
    renderHistoryDropdown();
    renderToolbar();
    renderBookmarks();
    renderViewport();
    renderDrawer();
  }

  function updateSessionUI() {
    const isGuest = state.sessionMode === 'guest';
    if (els.sessionBtn) {
      els.sessionBtn.classList.toggle('is-guest', isGuest);
      const icon = els.sessionBtn.querySelector('.bb-session-icon');
      const label = els.sessionBtn.querySelector('.bb-session-label');
      if (icon) icon.textContent = isGuest ? '🎭' : '👤';
      if (label) label.textContent = isGuest ? 'Guest' : 'Signed In';
    }
    const startSessionText = document.getElementById('bbStartSessionText');
    if (startSessionText) {
      startSessionText.textContent = isGuest ? '🎭 Guest Session (Ephemeral)' : '👤 Signed In (Beyond ID)';
    }
  }

  const startSessionPill = document.getElementById('bbStartSessionPill');
  if (startSessionPill && els.sessionBtn) {
    startSessionPill.addEventListener('click', () => els.sessionBtn.click());
  }

  if (els.sessionBtn) {
    els.sessionBtn.addEventListener('click', async () => {
      const wasGuest = state.sessionMode === 'guest';
      state.sessionMode = wasGuest ? 'signed-in' : 'guest';
      localStorage.setItem('bb_session_mode', state.sessionMode);
      updateSessionUI();
      if (wasGuest && window.beyondBrowser?.clearGuestData) {
        await window.beyondBrowser.clearGuestData();
      }
      // Switch active tab's partition in-place instead of spawning extra tabs
      const current = activeTab();
      if (current && current.webview) {
        current.webview.setAttribute('partition', getActivePartition(current));
        current.webview.reload();
      }
    });
  }
  updateSessionUI();

  const themeSelect = document.getElementById('bbThemeSelect');
  function applyTheme(theme) {
    const t = theme || 'light';
    document.body.setAttribute('data-bb-theme', t);
    localStorage.setItem('bb_theme', t);
    if (themeSelect) themeSelect.value = t;
  }
  applyTheme(localStorage.getItem('bb_theme') || 'light');
  if (themeSelect) {
    themeSelect.addEventListener('change', (e) => applyTheme(e.target.value));
  }

  // Hover-to-open tab switcher on #bbTabsToggle
  let tabHoverTimer = null;
  if (els.tabsToggle && els.tabstrip) {
    els.tabsToggle.addEventListener('mouseenter', () => {
      clearTimeout(tabHoverTimer);
      showTabs(true);
    });
    els.tabsToggle.addEventListener('mouseleave', () => {
      tabHoverTimer = setTimeout(() => {
        if (!els.tabstrip.matches(':hover')) showTabs(false);
      }, 180);
    });
    els.tabstrip.addEventListener('mouseenter', () => clearTimeout(tabHoverTimer));
    els.tabstrip.addEventListener('mouseleave', () => {
      tabHoverTimer = setTimeout(() => showTabs(false), 180);
    });
  }

  const updateBtn = document.getElementById('bbUpdateBtn');
  let updateReadyToInstall = false;
  if (updateBtn && window.beyondBrowser) {
    window.beyondBrowser.onUpdateStatus?.(({ status, detail }) => {
      updateBtn.title = detail || 'Check for Updates';
      if (status === 'ready') {
        updateReadyToInstall = true;
        updateBtn.textContent = '⬇️';
      } else if (status === 'checking' || status === 'available') {
        updateBtn.textContent = '⏳';
      } else {
        updateBtn.textContent = '🔄';
      }
    });
    updateBtn.addEventListener('click', async () => {
      if (updateReadyToInstall) {
        window.beyondBrowser.installUpdate?.();
        return;
      }
      updateBtn.textContent = '⏳';
      const res = await window.beyondBrowser.checkForUpdates?.();
      if (res && !res.ok && res.message) {
        updateBtn.title = res.message;
        updateBtn.textContent = '🔄';
      }
    });
  }

  els.newTabBtn.addEventListener('click', () => createTab(HOME_URL, false));
  els.newIncognitoBtn.addEventListener('click', () => createTab(HOME_URL, true));
  els.tabsToggle.addEventListener('click', () => showTabs(els.tabstrip.hidden));
  els.shellReloadBtn.addEventListener('click', () => activeTab()?.webview?.reload());
  els.backBtn.addEventListener('click', () => activeTab()?.webview?.goBack());
  els.forwardBtn.addEventListener('click', () => activeTab()?.webview?.goForward());
  els.reloadBtn.addEventListener('click', () => activeTab()?.webview?.reload());
  els.homeBtn.addEventListener('click', () => navigate(HOME_URL));
  document.querySelectorAll('.bb-sections a, .bb-shell-link').forEach((link) => {
    link.addEventListener('click', (e) => {
      e.preventDefault();
      const action = link.dataset.browserAction;
      if (!action) {
        navigate(link.href);
        return;
      }
      if (action === 'tabs' || action === 'toggle-tabs') showTabs(els.tabstrip.hidden);
      else if (action === 'new-tab') createTab(HOME_URL, false);
      else if (action === 'new-incognito') createTab(HOME_URL, true);
      else if (action === 'clear-private') window.beyondBrowser?.clearPrivateData?.();
      else if (action === 'back') activeTab()?.webview?.goBack();
      else if (action === 'forward') activeTab()?.webview?.goForward();
      else if (action === 'reload') activeTab()?.webview?.reload();
      else if (action === 'open-history') els.drawerToggle?.click();
      else if (action === 'bookmark') els.bookmarkBtn?.click();
      else if (action === 'open-bookmarks') els.drawerToggle?.click();
      else if (action === 'devtools') els.devToolsBtn?.click();
      else if (action === 'updates') document.getElementById('bbUpdateBtn')?.click();
      else if (action === 'home') navigate(HOME_URL);
      else if (action === 'toggle-vpn') els.vpnToggle?.click();
    });
  });


  els.omniboxForm.addEventListener('submit', (e) => {
    e.preventDefault();
    navigate(els.addressInput.value);
  });
  els.startSearchForm.addEventListener('submit', (e) => {
    e.preventDefault();
    navigate(els.startSearchInput.value);
    els.startSearchInput.value = '';
  });
  els.bookmarkBtn.addEventListener('click', toggleBookmark);
  els.favoritesBtn.addEventListener('click', () => {
    els.favoritesMenu.hidden = !els.favoritesMenu.hidden;
    els.favoritesBtn.setAttribute('aria-expanded', String(!els.favoritesMenu.hidden));
  });
  document.addEventListener('click', (e) => {
    if (!els.favoritesMenu.contains(e.target) && !els.favoritesBtn.contains(e.target)) {
      els.favoritesMenu.hidden = true;
      els.favoritesBtn.setAttribute('aria-expanded', 'false');
    }
    if (!els.tabstrip.contains(e.target) && !els.tabsToggle.contains(e.target)) showTabs(false);
  });
  els.vpnToggle.addEventListener('click', toggleVpn);
  els.devToolsBtn.addEventListener('click', () => {
    const wv = activeTab()?.webview;
    if (wv && activeTab()?.url !== HOME_URL) {
      wv.isDevToolsOpened() ? wv.closeDevTools() : wv.openDevTools();
    }
  });
  els.drawerToggle.addEventListener('click', () => {
    els.drawer.hidden = !els.drawer.hidden;
    renderDrawer();
  });
  els.checkIpBtn.addEventListener('click', async () => {
    if (!state.vpnEnabled) await toggleVpn();
    navigate('https://api.ipify.org?format=json');
  });
  els.openVpnPortalBtn.addEventListener('click', () => navigate(VPN_PORTAL_URL));

  document.querySelectorAll('[data-drawer-tab]').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('[data-drawer-tab]').forEach((b) => b.classList.remove('active'));
      btn.classList.add('active');
      state.drawerTab = btn.dataset.drawerTab;
      renderDrawer();
    });
  });

  function handleShortcut(action) {
    if (action === 'new-tab') createTab(HOME_URL, false);
    else if (action === 'private-tab') createTab(HOME_URL, true);
    else if (action === 'close-tab' && state.activeTabId) closeTab(state.activeTabId);
    else if (action === 'reopen-tab') {
      const closed = state.closedTabs.pop();
      if (closed) createTab(closed.url, false);
    } else if (action === 'focus-address') {
      els.addressInput.focus();
      els.addressInput.select();
    } else if (action === 'next-tab' || action === 'previous-tab') {
      const index = state.tabs.findIndex((tab) => tab.id === state.activeTabId);
      switchTab(state.tabs[(index + (action === 'previous-tab' ? state.tabs.length - 1 : 1)) % state.tabs.length].id);
    } else if (action === 'back') {
      if (activeTab()?.webview?.canGoBack?.()) activeTab().webview.goBack();
    } else if (action === 'forward') {
      if (activeTab()?.webview?.canGoForward?.()) activeTab().webview.goForward();
    } else if (action === 'reload') {
      activeTab()?.webview?.reload();
    }
  }

  window.beyondBrowser?.onOpenTab?.((url) => {
    if (/^https?:\/\//i.test(url)) createTab(url, false);
  });
  window.beyondBrowser?.onShortcut?.(handleShortcut);
  window.beyondBrowser?.onFavoritePage?.((url) => {
    const displayUrl = extractDisplayUrl(url);
    if (!/^https?:\/\//i.test(displayUrl) || state.bookmarks.some((bm) => bm.url === displayUrl)) return;
    const tab = activeTab();
    state.bookmarks.push({ title: tab?.title || displayUrl, url: displayUrl });
    saveJson(STORAGE_BOOKMARKS, state.bookmarks);
    renderBookmarks();
    renderToolbar();
  });
  window.beyondBrowser?.onTabAction?.(({ id, name }) => {
    const tab = state.tabs.find((entry) => entry.id === id);
    if (!tab) return;
    if (name === 'reload') tab.webview?.reload();
    else if (name === 'duplicate') createTab(tab.url, tab.incognito);
    else if (name === 'close') closeTab(id);
    else if (name === 'close-others') {
      for (const other of [...state.tabs]) {
        if (other.id !== id) closeTab(other.id);
      }
      switchTab(id);
    }
  });

  window.addEventListener('keydown', (e) => {
    const key = e.key.toLowerCase();
    let action = null;
    if (e.ctrlKey && e.shiftKey && key === 't') action = 'reopen-tab';
    else if (e.ctrlKey && e.shiftKey && key === 'n') action = 'private-tab';
    else if (e.ctrlKey && key === 't') action = 'new-tab';
    else if (e.ctrlKey && key === 'w') action = 'close-tab';
    else if (e.ctrlKey && key === 'l') action = 'focus-address';
    else if (e.ctrlKey && key === 'r' || key === 'f5') action = 'reload';
    else if (e.ctrlKey && key === 'tab') action = e.shiftKey ? 'previous-tab' : 'next-tab';
    else if (e.altKey && key === 'arrowleft') action = 'back';
    else if (e.altKey && key === 'arrowright') action = 'forward';
    if (action) {
      e.preventDefault();
      handleShortcut(action);
    } else if (key === 'escape') {
      showTabs(false);
    }
  });

  renderQuickTiles();
  await applyDesktopProxy().catch(() => {});
  const startupUrls = await window.beyondBrowser?.takeStartupUrls?.().catch(() => []) || [];
  if (startupUrls.length) startupUrls.forEach((url) => createTab(url, false));
  else createTab(HOME_URL, false);
})();
