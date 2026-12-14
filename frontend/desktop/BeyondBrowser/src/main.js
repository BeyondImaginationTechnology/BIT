const { app, BrowserWindow, Menu, clipboard, ipcMain, session, shell } = require('electron');
let autoUpdater = null;
try {
  ({ autoUpdater } = require('electron-updater'));
} catch (_) {
  autoUpdater = null;
}
// The Linux AppImage has no published update feed yet.
const autoUpdateSupported = process.platform !== 'linux';
const path = require('path');
const fs = require('fs');
const os = require('os');

const settingsPath = path.join(app.getPath('userData'), 'beyond-settings.json');

function loadSettings() {
  try {
    if (fs.existsSync(settingsPath)) {
      return JSON.parse(fs.readFileSync(settingsPath, 'utf8'));
    }
  } catch {}
  return { hardwareAcceleration: true };
}

function saveSettings(next) {
  try {
    fs.mkdirSync(path.dirname(settingsPath), { recursive: true });
    fs.writeFileSync(settingsPath, JSON.stringify(next, null, 2));
  } catch {}
}

const initialSettings = loadSettings();
if (initialSettings.hardwareAcceleration === false) {
  app.disableHardwareAcceleration();
}

let mainWindow = null;
let rendererReady = false;
const pendingUrls = [];

function isWebUrl(value) {
  try { return ['http:', 'https:'].includes(new URL(value).protocol); } catch { return false; }
}

function openUrlsFromArgs(argv) {
  for (const url of argv) {
    if (!isWebUrl(url)) continue;
    if (rendererReady) sendToBrowser('beyond:open-tab', url);
    else pendingUrls.push(url);
  }
}

const hasInstanceLock = app.requestSingleInstanceLock();
if (!hasInstanceLock) {
  app.quit();
} else {
  openUrlsFromArgs(process.argv.slice(1));
  app.on('second-instance', (_event, argv) => {
    if (mainWindow && !mainWindow.isDestroyed()) {
      if (mainWindow.isMinimized()) mainWindow.restore();
      mainWindow.focus();
    }
    openUrlsFromArgs(argv.slice(1));
  });
}

function visiblePageUrl(value) {
  if (!isWebUrl(value)) return '';
  const url = new URL(value);
  if (url.hostname === 'web.beyondimagination.co.technology' && url.pathname === '/api/vpn-proxy.php') {
    const target = url.searchParams.get('url');
    if (isWebUrl(target)) return target;
  }
  return value;
}

function sendToBrowser(channel, value) {
  if (mainWindow && !mainWindow.isDestroyed()) mainWindow.webContents.send(channel, value);
}

function attachPageControls(contents) {
  contents.setWindowOpenHandler(({ url }) => {
    if (isWebUrl(url)) sendToBrowser('beyond:open-tab', url);
    return { action: 'deny' };
  });

  contents.on('before-input-event', (event, input) => {
    if (input.type !== 'keyDown') return;
    const key = input.key.toLowerCase();
    let action = null;
    if (input.control && input.shift && key === 't') action = 'reopen-tab';
    else if (input.control && input.shift && key === 'n') action = 'private-tab';
    else if (input.control && key === 't') action = 'new-tab';
    else if (input.control && key === 'w') action = 'close-tab';
    else if (input.control && key === 'l') action = 'focus-address';
    else if (input.control && key === 'r' || key === 'f5') action = 'reload';
    else if (input.control && key === 'tab') action = input.shift ? 'previous-tab' : 'next-tab';
    else if (input.alt && key === 'arrowleft') action = 'back';
    else if (input.alt && key === 'arrowright') action = 'forward';
    if (action) {
      event.preventDefault();
      sendToBrowser('beyond:shortcut', action);
    }
  });

  contents.on('context-menu', (event, params) => {
    const items = [];
    const pageUrl = visiblePageUrl(params.pageURL || contents.getURL());
    if (isWebUrl(params.linkURL)) {
      items.push({ label: 'Open link in new tab', click: () => sendToBrowser('beyond:open-tab', params.linkURL) });
      items.push({ label: 'Copy link address', click: () => clipboard.writeText(params.linkURL) });
    }
    if (params.mediaType === 'image' && isWebUrl(params.srcURL)) {
      if (items.length) items.push({ type: 'separator' });
      items.push({ label: 'Open image in new tab', click: () => sendToBrowser('beyond:open-tab', params.srcURL) });
      items.push({ label: 'Copy image address', click: () => clipboard.writeText(params.srcURL) });
    }
    if (params.isEditable) {
      if (items.length) items.push({ type: 'separator' });
      items.push({ role: 'undo', enabled: Boolean(params.editFlags.canUndo) });
      items.push({ role: 'redo', enabled: Boolean(params.editFlags.canRedo) });
      items.push({ type: 'separator' });
      items.push({ role: 'cut', enabled: Boolean(params.editFlags.canCut) });
      items.push({ role: 'copy', enabled: Boolean(params.editFlags.canCopy) });
      items.push({ role: 'paste', enabled: Boolean(params.editFlags.canPaste) });
      items.push({ role: 'selectAll', enabled: Boolean(params.editFlags.canSelectAll) });
    } else if (params.selectionText) {
      if (items.length) items.push({ type: 'separator' });
      items.push({ role: 'copy' });
    }
    if (items.length) items.push({ type: 'separator' });
    items.push({ label: 'Back', enabled: contents.canGoBack(), click: () => contents.goBack() });
    items.push({ label: 'Forward', enabled: contents.canGoForward(), click: () => contents.goForward() });
    items.push({ label: 'Refresh', click: () => contents.reload() });
    items.push({ type: 'separator' });
    items.push({ label: 'Copy page address', enabled: Boolean(pageUrl), click: () => clipboard.writeText(pageUrl) });
    items.push({ label: 'Add page to Favorites', enabled: Boolean(pageUrl), click: () => sendToBrowser('beyond:favorite-page', pageUrl) });
    Menu.buildFromTemplate(items).popup({ window: mainWindow });
  });
}

function createWindow() {
  rendererReady = false;
  mainWindow = new BrowserWindow({
    width: 1360,
    height: 860,
    minWidth: 820,
    minHeight: 560,
    backgroundColor: '#0d0a17',
    title: 'Beyond Browser',
    autoHideMenuBar: true,
    ...(process.platform === 'win32' ? {
      titleBarStyle: 'hidden',
      titleBarOverlay: { color: '#1e0e1a', symbolColor: '#f7f2ea', height: 64 }
    } : {}),
    webPreferences: {
      preload: path.join(__dirname, 'preload.js'),
      contextIsolation: true,
      nodeIntegration: false,
      webviewTag: true
    }
  });

  mainWindow.loadFile(path.join(__dirname, 'index.html'));

  mainWindow.webContents.on('will-attach-webview', (_event, webPreferences) => {
    delete webPreferences.preload;
    webPreferences.nodeIntegration = false;
    webPreferences.contextIsolation = true;
  });
  mainWindow.webContents.on('did-attach-webview', (_event, contents) => attachPageControls(contents));

  mainWindow.on('closed', () => {
    mainWindow = null;
  });
}

app.whenReady().then(() => {
  if (!hasInstanceLock) return;
  createWindow();

  app.on('activate', () => {
    if (BrowserWindow.getAllWindows().length === 0) {
      createWindow();
    }
  });
});

ipcMain.handle('beyond:take-startup-urls', () => {
  rendererReady = true;
  return pendingUrls.splice(0);
});

app.on('window-all-closed', () => {
  if (process.platform !== 'darwin') {
    app.quit();
  }
});

function getChromeProfileDir() {
  if (process.platform === 'win32') {
    return path.join(process.env.LOCALAPPDATA || '', 'Google', 'Chrome', 'User Data', 'Default');
  }
  if (process.platform === 'darwin') {
    return path.join(os.homedir(), 'Library', 'Application Support', 'Google', 'Chrome', 'Default');
  }
  return path.join(os.homedir(), '.config', 'google-chrome', 'Default');
}

function collectChromeBookmarks(node, out = []) {
  if (!node) return out;
  if (node.type === 'url' && node.url) {
    out.push({ title: node.name || node.url, url: node.url });
  }
  if (Array.isArray(node.children)) {
    for (const child of node.children) {
      collectChromeBookmarks(child, out);
    }
  }
  return out;
}

ipcMain.handle('beyond:get-settings', async () => loadSettings());

ipcMain.handle('beyond:set-hardware-accel', async (_event, enabled) => {
  const current = loadSettings();
  current.hardwareAcceleration = Boolean(enabled);
  saveSettings(current);
  return { ok: true, hardwareAcceleration: current.hardwareAcceleration, restartRequired: true };
});

ipcMain.handle('beyond:sync-chrome', async () => {
  const profileDir = getChromeProfileDir();
  const bookmarks = [];
  const history = [];

  const bookmarksFile = path.join(profileDir, 'Bookmarks');
  if (fs.existsSync(bookmarksFile)) {
    try {
      const parsed = JSON.parse(fs.readFileSync(bookmarksFile, 'utf8'));
      if (parsed.roots) {
        for (const root of Object.values(parsed.roots)) {
          collectChromeBookmarks(root, bookmarks);
        }
      }
    } catch {}
  }

  const historyFile = path.join(profileDir, 'History');
  if (fs.existsSync(historyFile)) {
    const tmpHistory = path.join(os.tmpdir(), `beyond-chrome-history-${Date.now()}.db`);
    try {
      fs.copyFileSync(historyFile, tmpHistory);
      const { DatabaseSync } = require('node:sqlite');
      const db = new DatabaseSync(tmpHistory, { readOnly: true });
      const rows = db.prepare(
        'SELECT url, title, last_visit_time FROM urls WHERE url LIKE "http%" ORDER BY last_visit_time DESC LIMIT 80'
      ).all();
      for (const row of rows) {
        history.push({
          url: row.url,
          title: row.title || row.url,
          ts: Date.now()
        });
      }
      db.close();
    } catch {
      // Ignore if node:sqlite is unavailable or Chrome DB is locked
    } finally {
      try { fs.unlinkSync(tmpHistory); } catch {}
    }
  }

  return {
    ok: true,
    profileDir,
    bookmarks: bookmarks.slice(0, 60),
    history
  };
});

// Optional SOCKS5 / HTTP proxy configuration for Beyond VPN desktop tunnel
ipcMain.handle('beyond:set-proxy', async (_event, { partition, proxyRules }) => {
  const targetSession = partition ? session.fromPartition(partition) : session.defaultSession;
  if (!proxyRules) {
    await targetSession.setProxy({ mode: 'direct' });
    return { ok: true, mode: 'direct' };
  }
  await targetSession.setProxy({ proxyRules });
  return { ok: true, mode: 'fixed_servers', proxyRules };
});

ipcMain.handle('beyond:clear-private-data', async () => {
  const privateSession = session.fromPartition('beyond-incognito');
  await privateSession.clearStorageData();
  await privateSession.clearCache();
  return { ok: true };
});

ipcMain.handle('beyond:clear-guest-data', async () => {
  const guestSession = session.fromPartition('beyond-guest');
  await guestSession.clearStorageData();
  await guestSession.clearCache();
  return { ok: true };
});

ipcMain.handle('beyond:open-external', async (_event, url) => {
  if (typeof url === 'string' && (url.startsWith('https://') || url.startsWith('http://'))) {
    await shell.openExternal(url);
  }
});

ipcMain.handle('beyond:show-tab-menu', async (event, id) => {
  if (event.sender !== mainWindow?.webContents || typeof id !== 'string') return;
  const action = (name) => () => sendToBrowser('beyond:tab-action', { id, name });
  Menu.buildFromTemplate([
    { label: 'New tab', click: () => sendToBrowser('beyond:shortcut', 'new-tab') },
    { type: 'separator' },
    { label: 'Reload tab', click: action('reload') },
    { label: 'Duplicate tab', click: action('duplicate') },
    { type: 'separator' },
    { label: 'Close tab', click: action('close') },
    { label: 'Close other tabs', click: action('close-others') }
  ]).popup({ window: mainWindow });
});

if (autoUpdater) {
  autoUpdater.autoDownload = true;
  const emitUpdateStatus = (status, detail = '') => {
    sendToBrowser('beyond:update-status', { status, detail });
  };
  autoUpdater.on('checking-for-update', () => emitUpdateStatus('checking', 'Checking for updates...'));
  autoUpdater.on('update-available', (info) => emitUpdateStatus('available', `Downloading v${info?.version || 'new'}...`));
  autoUpdater.on('update-not-available', () => emitUpdateStatus('up-to-date', 'You are on the latest version.'));
  autoUpdater.on('update-downloaded', (info) => emitUpdateStatus('ready', `v${info?.version || ''} ready — click to restart`));
  autoUpdater.on('error', (err) => emitUpdateStatus('error', err?.message || 'Update check failed'));

  app.whenReady().then(() => {
    if (app.isPackaged && autoUpdateSupported) {
      setTimeout(() => {
        autoUpdater.checkForUpdatesAndNotify().catch(() => {});
      }, 4000);
    }
  });
}

ipcMain.handle('beyond:check-updates', async () => {
  if (!autoUpdateSupported) {
    return { ok: false, status: 'unavailable', message: 'Linux updates are not published yet.' };
  }
  if (!autoUpdater || !app.isPackaged) {
    return { ok: false, status: 'dev', message: 'Auto-update runs in packaged builds.' };
  }
  try {
    await autoUpdater.checkForUpdates();
    return { ok: true };
  } catch (err) {
    return { ok: false, message: err?.message || 'Update check failed' };
  }
});

ipcMain.handle('beyond:install-update', () => {
  if (autoUpdater && app.isPackaged && autoUpdateSupported) {
    autoUpdater.quitAndInstall();
  }
});
