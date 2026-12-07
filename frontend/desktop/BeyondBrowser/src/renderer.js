(() => {
  const HOME_URL = 'beyond://home';
  const VPN_PROXY_BASE = 'https://host.beyondimagination.co.technology/api/vpn-proxy.php?url=';
  const VPN_PORTAL_URL = 'https://host.beyondimagination.co.technology/vpn.php';

  const STORAGE_BOOKMARKS = 'beyond_desktop_bookmarks_v1';
  const STORAGE_HISTORY = 'beyond_desktop_history_v1';
  const STORAGE_VPN = 'beyond_desktop_vpn_v1';
  const STORAGE_PROXY = 'beyond_desktop_socks_proxy_v1';

  const QUICK_TILES = [
    { title: 'Beyond OS', subtitle: 'Web Shell', url: 'https://beyondimagination.co.technology/os/', icon: '🖥️' },
    { title: 'Beyond Webs', subtitle: 'Cloud VPS', url: 'https://host.beyondimagination.co.technology/', icon: '☁️' },
    { title: 'Beyond VPN', subtitle: 'Mesh Gateway', url: VPN_PORTAL_URL, icon: '🛡️' },
    { title: 'Beyond TV', subtitle: 'Streaming', url: 'https://beyondimagination.co.technology/beyond-tv/', icon: '📺' },
    { title: 'Beyond Games', subtitle: 'Arcade', url: 'https://beyondimagination.co.technology/beyond-games/', icon: '🎮' },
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
    activeTabId: null,
    vpnEnabled: localStorage.getItem(STORAGE_VPN) === '1',
    customProxy: localStorage.getItem(STORAGE_PROXY) || '',
    bookmarks: loadJson(STORAGE_BOOKMARKS, DEFAULT_BOOKMARKS),
    history: loadJson(STORAGE_HISTORY, []),
    drawerTab: 'bookmarks'
  };

  const els = {
    tabs: document.getElementById('bbTabs'),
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
    vpnToggle: document.getElementById('bbVpnToggle'),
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
    return 'https://www.google.com/search?q=' + encodeURIComponent(trimmed);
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

  function createWebviewForTab(tab) {
    const wv = document.createElement('webview');
    wv.setAttribute('partition', tab.incognito ? 'beyond-incognito' : 'persist:beyond');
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

    els.webviewsHost.appendChild(wv);
    tab.webview = wv;
  }

  function syncFromWebview(tab, rawUrl) {
    const displayUrl = extractDisplayUrl(rawUrl);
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
    if (url !== HOME_URL) {
      tab.webview.src = buildTargetUrl(url);
    }
    render();
  }

  function closeTab(id) {
    const idx = state.tabs.findIndex((t) => t.id === id);
    if (idx === -1) return;
    const [removed] = state.tabs.splice(idx, 1);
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
    render();
  }

  function navigate(rawInput) {
    const tab = activeTab();
    if (!tab) return;
    const normalized = normalizeUrl(rawInput);
    tab.url = normalized;
    if (normalized === HOME_URL) {
      tab.title = tab.incognito ? 'Private Tab' : 'New Tab';
      render();
      return;
    }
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
    if (!tab || tab.url === HOME_URL) return;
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
    for (const tab of state.tabs) {
      const el = document.createElement('div');
      el.className = 'bb-tab' + (tab.id === state.activeTabId ? ' active' : '') + (tab.incognito ? ' incognito' : '');
      el.addEventListener('click', () => {
        state.activeTabId = tab.id;
        render();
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
    const isHome = url === HOME_URL;

    els.addressInput.value = isHome ? '' : url;
    els.backBtn.disabled = isHome || !tab?.webview?.canGoBack?.();
    els.forwardBtn.disabled = isHome || !tab?.webview?.canGoForward?.();

    const isBookmarked = state.bookmarks.some((b) => b.url === url);
    els.bookmarkBtn.textContent = isBookmarked ? '★' : '☆';
    els.bookmarkBtn.disabled = isHome;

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
    const isHome = !tab || tab.url === HOME_URL;
    els.startPage.hidden = !isHome;
    els.webviewsHost.hidden = isHome;

    for (const t of state.tabs) {
      if (t.webview) {
        t.webview.classList.toggle('active', !isHome && t.id === state.activeTabId);
      }
    }
  }

  function renderBookmarks() {
    els.bookmarksBar.innerHTML = '';
    for (const bm of state.bookmarks) {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'bb-bookmark-chip';
      btn.textContent = bm.title;
      btn.addEventListener('click', () => navigate(bm.url));
      els.bookmarksBar.appendChild(btn);
    }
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
    } else {
      const form = document.createElement('form');
      form.className = 'bb-proxy-form';
      form.innerHTML = `
        <div style="font-size:13px;font-weight:700;">Beyond VPN Transport</div>
        <div style="font-size:12px;color:var(--bb-muted);">Leave SOCKS5/HTTP empty to use Beyond Webs Web Proxy, or enter a local WireGuard/SOCKS5 endpoint (e.g. <code>socks5://127.0.0.1:1080</code>).</div>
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

  function render() {
    renderTabs();
    renderToolbar();
    renderBookmarks();
    renderViewport();
    renderDrawer();
  }

  els.newTabBtn.addEventListener('click', () => createTab(HOME_URL, false));
  els.newIncognitoBtn.addEventListener('click', () => createTab(HOME_URL, true));
  els.backBtn.addEventListener('click', () => activeTab()?.webview?.goBack());
  els.forwardBtn.addEventListener('click', () => activeTab()?.webview?.goForward());
  els.reloadBtn.addEventListener('click', () => activeTab()?.webview?.reload());
  els.homeBtn.addEventListener('click', () => navigate(HOME_URL));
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

  window.addEventListener('keydown', (e) => {
    if (e.ctrlKey && e.key.toLowerCase() === 't') {
      e.preventDefault();
      createTab(HOME_URL, false);
    } else if (e.ctrlKey && e.key.toLowerCase() === 'w') {
      e.preventDefault();
      if (state.activeTabId) closeTab(state.activeTabId);
    } else if (e.ctrlKey && e.key.toLowerCase() === 'l') {
      e.preventDefault();
      els.addressInput.focus();
      els.addressInput.select();
    }
  });

  renderQuickTiles();
  applyDesktopProxy();
  createTab(HOME_URL, false);
})();
