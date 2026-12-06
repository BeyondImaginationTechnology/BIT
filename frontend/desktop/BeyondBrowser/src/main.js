const { app, BrowserWindow, ipcMain, session, shell } = require('electron');
const path = require('path');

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
