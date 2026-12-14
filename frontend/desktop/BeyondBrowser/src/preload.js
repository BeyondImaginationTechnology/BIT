const { contextBridge, ipcRenderer } = require('electron');

contextBridge.exposeInMainWorld('beyondBrowser', {
  platform: process.platform,
  versions: {
    electron: process.versions.electron,
    chrome: process.versions.chrome,
    node: process.versions.node
  },
  getSettings: () => ipcRenderer.invoke('beyond:get-settings'),
  setHardwareAcceleration: (enabled) => ipcRenderer.invoke('beyond:set-hardware-accel', enabled),
  syncChrome: () => ipcRenderer.invoke('beyond:sync-chrome'),
  setProxy: (partition, proxyRules) => ipcRenderer.invoke('beyond:set-proxy', { partition, proxyRules }),
  clearPrivateData: () => ipcRenderer.invoke('beyond:clear-private-data'),
  clearGuestData: () => ipcRenderer.invoke('beyond:clear-guest-data'),
  checkForUpdates: () => ipcRenderer.invoke('beyond:check-updates'),
  installUpdate: () => ipcRenderer.invoke('beyond:install-update'),
  onUpdateStatus: (callback) => ipcRenderer.on('beyond:update-status', (_event, data) => callback(data)),
  openExternal: (url) => ipcRenderer.invoke('beyond:open-external', url),
  takeStartupUrls: () => ipcRenderer.invoke('beyond:take-startup-urls'),
  onOpenTab: (callback) => ipcRenderer.on('beyond:open-tab', (_event, url) => callback(url)),
  onShortcut: (callback) => ipcRenderer.on('beyond:shortcut', (_event, action) => callback(action)),
  onFavoritePage: (callback) => ipcRenderer.on('beyond:favorite-page', (_event, url) => callback(url)),
  showTabMenu: (id) => ipcRenderer.invoke('beyond:show-tab-menu', id),
  onTabAction: (callback) => ipcRenderer.on('beyond:tab-action', (_event, action) => callback(action))
});
