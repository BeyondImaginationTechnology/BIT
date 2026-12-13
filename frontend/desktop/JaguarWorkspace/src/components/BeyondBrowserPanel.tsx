import React, { useState, useEffect } from 'react';
import {
  ArrowLeft,
  ArrowRight,
  RotateCw,
  Home,
  Plus,
  X,
  Globe,
  Shield,
  ExternalLink,
  Server,
  Lock,
} from 'lucide-react';
import { openInBrowser, openBeyondWebview, startBrowserProxy } from '../services/tauriFs';

export interface BrowserTab {
  id: string;
  title: string;
  url: string;
  history: string[];
  historyIndex: number;
  reloadNonce: number;
}

export interface BeyondBrowserCommand {
  id: string;
  action: 'navigate' | 'new_tab' | 'reload' | 'back' | 'forward' | 'close_tab' | 'vpn';
  url?: string;
  enabled?: boolean;
}

export interface BeyondBrowserState {
  activeUrl: string;
  activeTitle: string;
  tabCount: number;
  tabs: { title: string; url: string }[];
  vpnEnabled: boolean;
  canBack: boolean;
  canForward: boolean;
}

interface BeyondBrowserPanelProps {
  requestedUrl?: string | null;
  onRequestedUrlConsumed?: () => void;
  command?: BeyondBrowserCommand | null;
  onCommandConsumed?: () => void;
  onStateChange?: (state: BeyondBrowserState) => void;
  testServerUrl?: string;
}

const HOME_URL = 'https://beyondimagination.co.technology/ai/chat.php';
const BEYOND_VPN_PROXY = 'https://host.beyondimagination.co.technology/api/vpn-proxy.php';

const BOOKMARKS = [
  { label: 'Jaguar Chat', url: 'https://beyondimagination.co.technology/ai/chat.php' },
  { label: 'Beyond AI', url: 'https://beyondimagination.co.technology/ai/' },
  { label: 'Beyond OS', url: 'https://os.beyondimagination.co.technology/' },
  { label: 'Academy', url: 'https://beyondimagination.co.technology/academy/' },
  { label: 'App Store', url: 'https://beyondimagination.co.technology/app-store/' },
  { label: 'Release Notes', url: 'https://beyondimagination.co.technology/release-notes.php' },
];

function normalizeInputUrl(raw: string): string {
  const trimmed = raw.trim();
  if (!trimmed) return HOME_URL;
  if (/^https?:\/\//i.test(trimmed)) return trimmed;
  if (/^(localhost|127\.0\.0\.1)(:\d+)?(\/.*)?$/i.test(trimmed)) {
    return `http://${trimmed}`;
  }
  if (/^[a-z0-9-]+(\.[a-z0-9-]+)+([/:?#].*)?$/i.test(trimmed)) {
    return `https://${trimmed}`;
  }
  return `https://duckduckgo.com/?q=${encodeURIComponent(trimmed)}`;
}

function titleFromUrl(url: string): string {
  try {
    const parsed = new URL(url);
    if (parsed.hostname === 'localhost' || parsed.hostname === '127.0.0.1') {
      return `${parsed.hostname}:${parsed.port || '80'}${parsed.pathname !== '/' ? parsed.pathname : ''}`;
    }
    return parsed.hostname.replace(/^www\./, '');
  } catch {
    return 'New Tab';
  }
}

function createTab(url: string = HOME_URL): BrowserTab {
  return {
    id: `btab-${Date.now()}-${Math.random().toString(36).slice(2, 6)}`,
    title: titleFromUrl(url),
    url,
    history: [url],
    historyIndex: 0,
    reloadNonce: 0,
  };
}

export const BeyondBrowserPanel: React.FC<BeyondBrowserPanelProps> = ({
  requestedUrl,
  onRequestedUrlConsumed,
  command,
  onCommandConsumed,
  onStateChange,
  testServerUrl,
}) => {
  const [tabs, setTabs] = useState<BrowserTab[]>(() => [createTab(testServerUrl || HOME_URL)]);
  const [activeTabId, setActiveTabId] = useState<string>(() => tabs[0].id);
  const activeTab = tabs.find((t) => t.id === activeTabId) || tabs[0];
  const [addressInput, setAddressInput] = useState<string>(activeTab.url);
  const [useBeyondVpn, setUseBeyondVpn] = useState<boolean>(false);
  const [proxyPort, setProxyPort] = useState<number | null>(null);

  useEffect(() => {
    startBrowserProxy().then((port) => {
      if (port) setProxyPort(port);
    });
  }, []);

  useEffect(() => {
    setAddressInput(activeTab.url);
  }, [activeTab.id, activeTab.url]);

  useEffect(() => {
    onStateChange?.({
      activeUrl: activeTab.url,
      activeTitle: activeTab.title,
      tabCount: tabs.length,
      tabs: tabs.map((t) => ({ title: t.title, url: t.url })),
      vpnEnabled: useBeyondVpn,
      canBack: activeTab.historyIndex > 0,
      canForward: activeTab.historyIndex < activeTab.history.length - 1,
    });
  }, [activeTab.url, activeTab.title, activeTab.historyIndex, activeTab.history.length, tabs, useBeyondVpn, onStateChange]);

  const navigateTab = (tabId: string, rawUrl: string) => {
    const target = normalizeInputUrl(rawUrl);
    setTabs((prev) =>
      prev.map((tab) => {
        if (tab.id !== tabId) return tab;
        const nextHistory = [...tab.history.slice(0, tab.historyIndex + 1), target];
        return {
          ...tab,
          url: target,
          title: titleFromUrl(target),
          history: nextHistory,
          historyIndex: nextHistory.length - 1,
          reloadNonce: tab.reloadNonce + 1,
        };
      })
    );
    setAddressInput(target);
  };

  useEffect(() => {
    if (!requestedUrl) return;
    const target = normalizeInputUrl(requestedUrl);
    const newTab = createTab(target);
    setTabs((prev) => [...prev, newTab]);
    setActiveTabId(newTab.id);
    setAddressInput(target);
    onRequestedUrlConsumed?.();
  }, [requestedUrl, onRequestedUrlConsumed]);

  useEffect(() => {
    if (!command) return;
    if (command.action === 'navigate' && command.url) {
      navigateTab(activeTab.id, command.url);
    } else if (command.action === 'new_tab') {
      handleNewTab(command.url ? normalizeInputUrl(command.url) : HOME_URL);
    } else if (command.action === 'reload') {
      handleReload();
    } else if (command.action === 'back') {
      handleBack();
    } else if (command.action === 'forward') {
      handleForward();
    } else if (command.action === 'close_tab') {
      handleCloseTab(activeTab.id);
    } else if (command.action === 'vpn') {
      setUseBeyondVpn((prev) => (typeof command.enabled === 'boolean' ? command.enabled : !prev));
    }
    onCommandConsumed?.();
  }, [command]);

  const handleBack = () => {
    if (activeTab.historyIndex <= 0) return;
    const nextIndex = activeTab.historyIndex - 1;
    const nextUrl = activeTab.history[nextIndex];
    setTabs((prev) =>
      prev.map((t) =>
        t.id === activeTab.id
          ? { ...t, url: nextUrl, title: titleFromUrl(nextUrl), historyIndex: nextIndex, reloadNonce: t.reloadNonce + 1 }
          : t
      )
    );
  };

  const handleForward = () => {
    if (activeTab.historyIndex >= activeTab.history.length - 1) return;
    const nextIndex = activeTab.historyIndex + 1;
    const nextUrl = activeTab.history[nextIndex];
    setTabs((prev) =>
      prev.map((t) =>
        t.id === activeTab.id
          ? { ...t, url: nextUrl, title: titleFromUrl(nextUrl), historyIndex: nextIndex, reloadNonce: t.reloadNonce + 1 }
          : t
      )
    );
  };

  const handleReload = () => {
    setTabs((prev) =>
      prev.map((t) => (t.id === activeTab.id ? { ...t, reloadNonce: t.reloadNonce + 1 } : t))
    );
  };

  const handleNewTab = (url: string = HOME_URL) => {
    const t = createTab(url);
    setTabs((prev) => [...prev, t]);
    setActiveTabId(t.id);
  };

  const handleCloseTab = (tabId: string) => {
    setTabs((prev) => {
      if (prev.length === 1) {
        const fresh = createTab(HOME_URL);
        setActiveTabId(fresh.id);
        return [fresh];
      }
      const next = prev.filter((t) => t.id !== tabId);
      if (activeTabId === tabId) {
        setActiveTabId(next[next.length - 1].id);
      }
      return next;
    });
  };

  const isLocalUrl = /^https?:\/\/(localhost|127\.0\.0\.1|192\.168\.|10\.)/i.test(activeTab.url);
  const iframeSrc =
    useBeyondVpn && !isLocalUrl && /^https?:\/\//i.test(activeTab.url)
      ? `${BEYOND_VPN_PROXY}?url=${encodeURIComponent(activeTab.url)}`
      : !isLocalUrl && proxyPort && /^https?:\/\//i.test(activeTab.url)
      ? `http://127.0.0.1:${proxyPort}/?url=${encodeURIComponent(activeTab.url)}`
      : activeTab.url;

  return (
    <div className="flex-1 flex flex-col min-w-0 h-full bg-[#07060e] overflow-hidden">
      {/* Browser Tabs Strip */}
      <div className="h-9 bg-[#0d0a1a] border-b border-[#261e42] flex items-center px-2 space-x-1 overflow-x-auto scrollbar-none shrink-0">
        {tabs.map((tab) => {
          const isActive = tab.id === activeTab.id;
          return (
            <div
              key={tab.id}
              onClick={() => setActiveTabId(tab.id)}
              className={`h-7 px-2.5 rounded-md flex items-center space-x-2 text-xs cursor-pointer max-w-[190px] shrink-0 transition-colors ${
                isActive
                  ? 'bg-[#17122b] text-purple-200 border border-purple-500/40'
                  : 'text-slate-400 hover:bg-[#140f26] hover:text-slate-200 border border-transparent'
              }`}
            >
              <Globe className="w-3 h-3 text-purple-400 shrink-0" />
              <span className="truncate">{tab.title}</span>
              <button
                type="button"
                onClick={(e) => {
                  e.stopPropagation();
                  handleCloseTab(tab.id);
                }}
                className="p-0.5 rounded hover:bg-[#261e42] text-slate-500 hover:text-slate-200"
                title="Close Tab"
              >
                <X className="w-3 h-3" />
              </button>
            </div>
          );
        })}
        <button
          type="button"
          onClick={() => handleNewTab(HOME_URL)}
          className="p-1.5 rounded-md text-slate-400 hover:text-slate-100 hover:bg-[#17122b] transition-colors shrink-0"
          title="New Browser Tab"
        >
          <Plus className="w-3.5 h-3.5" />
        </button>
      </div>

      {/* Navigation & Omnibar */}
      <div className="h-10 bg-[#0b0816] border-b border-[#261e42] flex items-center px-2.5 space-x-2 shrink-0">
        <div className="flex items-center space-x-1">
          <button
            type="button"
            onClick={handleBack}
            disabled={activeTab.historyIndex <= 0}
            className="p-1.5 rounded hover:bg-[#17122b] disabled:opacity-30 text-slate-300 transition-colors"
            title="Back"
          >
            <ArrowLeft className="w-3.5 h-3.5" />
          </button>
          <button
            type="button"
            onClick={handleForward}
            disabled={activeTab.historyIndex >= activeTab.history.length - 1}
            className="p-1.5 rounded hover:bg-[#17122b] disabled:opacity-30 text-slate-300 transition-colors"
            title="Forward"
          >
            <ArrowRight className="w-3.5 h-3.5" />
          </button>
          <button
            type="button"
            onClick={handleReload}
            className="p-1.5 rounded hover:bg-[#17122b] text-slate-300 transition-colors"
            title="Reload"
          >
            <RotateCw className="w-3.5 h-3.5" />
          </button>
          <button
            type="button"
            onClick={() => navigateTab(activeTab.id, HOME_URL)}
            className="p-1.5 rounded hover:bg-[#17122b] text-slate-300 transition-colors"
            title="Home (Jaguar Chat)"
          >
            <Home className="w-3.5 h-3.5" />
          </button>
        </div>

        <form
          onSubmit={(e) => {
            e.preventDefault();
            navigateTab(activeTab.id, addressInput);
          }}
          className="flex-1 flex items-center bg-[#140f26] border border-[#382b63] focus-within:border-purple-400 rounded-lg px-2.5 py-1 space-x-2"
        >
          <Lock className="w-3 h-3 text-emerald-400 shrink-0" />
          <input
            type="text"
            value={addressInput}
            onChange={(e) => setAddressInput(e.target.value)}
            placeholder="Enter URL or search with Beyond Browser..."
            className="flex-1 bg-transparent text-xs text-slate-100 placeholder-slate-500 focus:outline-none font-mono"
          />
        </form>

        <button
          type="button"
          onClick={() => setUseBeyondVpn((v) => !v)}
          className={`flex items-center space-x-1.5 px-2.5 py-1 rounded-md text-xs border transition-colors shrink-0 ${
            useBeyondVpn
              ? 'bg-emerald-500/20 border-emerald-500/50 text-emerald-200 font-semibold'
              : 'bg-[#17122b] border-[#382b63] text-slate-300 hover:bg-[#221a3f]'
          }`}
          title="Route external pages through Beyond VPN (Toronto Proxy)"
        >
          <Shield className={`w-3.5 h-3.5 ${useBeyondVpn ? 'text-emerald-400' : 'text-slate-400'}`} />
          <span>{useBeyondVpn ? 'Beyond VPN ON' : 'VPN'}</span>
        </button>

        <button
          type="button"
          onClick={() => openBeyondWebview(activeTab.url)}
          className="flex items-center space-x-1 px-2.5 py-1 rounded-md text-xs bg-purple-600/25 hover:bg-purple-600/40 border border-purple-500/50 text-purple-100 font-medium transition-colors shrink-0"
          title="Open in native Beyond WebView window (bypasses X-Frame-Options)"
        >
          <Globe className="w-3.5 h-3.5 text-purple-300" />
          <span>WebView</span>
        </button>

        <button
          type="button"
          onClick={() => openInBrowser(activeTab.url)}
          className="flex items-center space-x-1 px-2.5 py-1 rounded-md text-xs bg-[#17122b] hover:bg-[#221a3f] border border-[#382b63] text-slate-300 transition-colors shrink-0"
          title="Open current URL in system browser"
        >
          <ExternalLink className="w-3.5 h-3.5 text-purple-400" />
          <span>Pop Out</span>
        </button>
      </div>

      {/* Bookmarks & Local Server Strip */}
      <div className="h-7 bg-[#090714] border-b border-[#261e42] flex items-center px-3 space-x-2 overflow-x-auto scrollbar-none text-[11px] shrink-0">
        {testServerUrl && (
          <button
            type="button"
            onClick={() => navigateTab(activeTab.id, testServerUrl)}
            className="flex items-center space-x-1 px-2 py-0.5 rounded bg-emerald-500/15 hover:bg-emerald-500/25 border border-emerald-500/40 text-emerald-300 font-medium shrink-0"
          >
            <Server className="w-3 h-3" />
            <span>Local Server ({testServerUrl})</span>
          </button>
        )}
        {BOOKMARKS.map((bm) => (
          <button
            key={bm.url}
            type="button"
            onClick={() => navigateTab(activeTab.id, bm.url)}
            className="px-2 py-0.5 rounded text-slate-400 hover:text-purple-200 hover:bg-[#17122b] transition-colors shrink-0"
          >
            {bm.label}
          </button>
        ))}
      </div>

      {/* Embedded Web Viewport */}
      <div className="flex-1 bg-white relative overflow-hidden">
        <iframe
          key={`${activeTab.id}-${activeTab.reloadNonce}-${proxyPort ?? 'direct'}-${useBeyondVpn ? 'vpn' : 'local'}`}
          src={iframeSrc}
          title={activeTab.title}
          className="w-full h-full border-0 bg-white"
          sandbox="allow-scripts allow-same-origin allow-forms allow-popups allow-downloads"
        />
      </div>
    </div>
  );
};
