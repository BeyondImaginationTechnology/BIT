const { contextBridge, ipcRenderer } = require('electron');

contextBridge.exposeInMainWorld('beyondBrowser', {
  versions: {
    electron: process.versions.electron,
    chrome: process.versions.chrome,
    node: process.versions.node
  },
  setProxy: (partition, proxyRules) => ipcRenderer.invoke('beyond:set-proxy', { partition, proxyRules }),
  clearPrivateData: () => ipcRenderer.invoke('beyond:clear-private-data'),
  openExternal: (url) => ipcRenderer.invoke('beyond:open-external', url)
});
