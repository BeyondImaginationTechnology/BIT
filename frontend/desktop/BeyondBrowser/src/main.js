const { app, BrowserWindow, ipcMain, session, shell } = require('electron');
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

function createWindow() {
  mainWindow = new BrowserWindow({
    width: 1360,
    height: 860,
    minWidth: 820,
    minHeight: 560,
    backgroundColor: '#0d0a17',
    title: 'Beyond Browser',
    autoHideMenuBar: true,
    webPreferences: {
      preload: path.join(__dirname, 'preload.js'),
      contextIsolation: true,
      nodeIntegration: false,
      webviewTag: true
    }
  });

  mainWindow.loadFile(path.join(__dirname, 'index.html'));

  mainWindow.on('closed', () => {
    mainWindow = null;
  });
}

app.whenReady().then(() => {
  createWindow();

  app.on('activate', () => {
    if (BrowserWindow.getAllWindows().length === 0) {
      createWindow();
    }
  });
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

ipcMain.handle('beyond:open-external', async (_event, url) => {
  if (typeof url === 'string' && (url.startsWith('https://') || url.startsWith('http://'))) {
    await shell.openExternal(url);
  }
});
