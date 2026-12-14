import React, { useState, useRef, useEffect } from 'react';
import {
  Menu,
  FolderOpen,
  Save,
  FilePlus,
  FilePlus2,
  Terminal,
  Cpu,
  FileCode2,
  Code2,
  MessageSquare,
  ExternalLink,
  Server,
  ShieldCheck,
  LogIn,
  Globe,
  PanelLeft,
  PanelRight,
  Download,
} from 'lucide-react';
import { openInBrowser } from '../services/tauriFs';

interface TopBarProps {
  currentFolder: string;
  appViewMode: 'workspace' | 'chat' | 'browser';
  onChangeViewMode: (mode: 'workspace' | 'chat' | 'browser') => void;
  onOpenFolder: () => void;
  onNewFile: () => void;
  onNewHtmlSkeleton: () => void;
  onSaveCurrentFile: () => void;
  onSaveAsCurrentFile: () => void;
  onPreviewInBrowser?: () => void;
  canPreview?: boolean;
  testServerUrl?: string | null;
  onOpenTestServer?: () => void;
  hasActiveFile: boolean;
  isDirty: boolean;
  isTerminalOpen: boolean;
  onToggleTerminal: () => void;
  isExplorerOpen?: boolean;
  onToggleExplorer?: () => void;
  themeMode?: 'dark' | 'light' | 'emerald' | 'ocean' | 'sunset' | 'winter';
  onChangeTheme?: (theme: 'dark' | 'light' | 'emerald' | 'ocean' | 'sunset' | 'winter') => void;
  availableUpdate?: { version: string; url: string; notes?: string } | null;
  onCheckForUpdates?: () => void;
  isAiSidebarOpen: boolean;
  onToggleAiSidebar: () => void;
  adminUser?: { email: string; name: string; role: string } | null;
  onOpenAdminAuth?: () => void;
}

export const TopBar: React.FC<TopBarProps> = ({
  currentFolder,
  appViewMode,
  onChangeViewMode,
  onOpenFolder,
  onNewFile,
  onNewHtmlSkeleton,
  onSaveCurrentFile,
  onSaveAsCurrentFile,
  onPreviewInBrowser,
  canPreview = false,
  testServerUrl = null,
  onOpenTestServer,
  hasActiveFile,
  isDirty,
  isTerminalOpen,
  onToggleTerminal,
  isExplorerOpen = true,
  onToggleExplorer,
  themeMode = 'light',
  onChangeTheme,
  availableUpdate = null,
  onCheckForUpdates,
  isAiSidebarOpen,
  onToggleAiSidebar,
  adminUser = null,
  onOpenAdminAuth,
}) => {
  const [isMenuOpen, setIsMenuOpen] = useState(false);
  const menuRef = useRef<HTMLDivElement>(null);

  useEffect(() => {
    const handleClickOutside = (e: MouseEvent) => {
      if (menuRef.current && !menuRef.current.contains(e.target as Node)) {
        setIsMenuOpen(false);
      }
    };
    if (isMenuOpen) {
      document.addEventListener('mousedown', handleClickOutside);
    }
    return () => {
      document.removeEventListener('mousedown', handleClickOutside);
    };
  }, [isMenuOpen]);

  const folderName = currentFolder
    ? currentFolder.replace(/\\+$/, '').split(/[\\/]/).pop() || currentFolder
    : '';

  return (
    <header className="h-11 bg-[#0d0a1a] border-b border-[#261e42] flex items-center justify-between px-3 select-none z-20 relative">
      {/* Left: Hamburger Menu & Branding */}
      <div className="flex items-center space-x-2.5">
        {/* Main Hamburger Menu Dropdown */}
        <div className="relative" ref={menuRef}>
          <button
            onClick={() => setIsMenuOpen(!isMenuOpen)}
            className={`flex items-center justify-center w-8 h-8 rounded border transition-colors ${
              isMenuOpen
                ? 'bg-purple-500/20 text-purple-200 border-purple-500/45'
                : 'bg-[#17122b] hover:bg-[#221a3f] text-slate-300 border-[#382b63]'
            }`}
            title="Main Menu"
          >
            <Menu className="w-4 h-4" />
          </button>

          {isMenuOpen && (
            <div className="absolute left-0 top-10 w-64 bg-[#0d0a1a] border border-[#382b63] rounded-lg shadow-2xl shadow-black/80 py-1.5 text-xs text-slate-200 z-50 animate-in fade-in zoom-in-95 duration-100">
              <div className="px-3 py-1 text-[10px] uppercase font-bold text-slate-500 tracking-wider">
                File
              </div>
              <button
                onClick={() => {
                  setIsMenuOpen(false);
                  onOpenFolder();
                }}
                className="w-full px-3 py-1.5 hover:bg-[#221a3f] flex items-center justify-between text-left transition-colors"
              >
                <span className="flex items-center space-x-2">
                  <FolderOpen className="w-3.5 h-3.5 text-purple-400" />
                  <span>Open Folder...</span>
                </span>
                <span className="text-[10px] text-slate-500 font-mono">Ctrl+O</span>
              </button>

              <button
                onClick={() => {
                  setIsMenuOpen(false);
                  onNewFile();
                }}
                className="w-full px-3 py-1.5 hover:bg-[#221a3f] flex items-center justify-between text-left transition-colors"
              >
                <span className="flex items-center space-x-2">
                  <FilePlus2 className="w-3.5 h-3.5 text-violet-400" />
                  <span>New File</span>
                </span>
                <span className="text-[10px] text-slate-500 font-mono">Ctrl+N</span>
              </button>

              <button
                onClick={() => {
                  setIsMenuOpen(false);
                  onNewHtmlSkeleton();
                }}
                className="w-full px-3 py-1.5 hover:bg-[#221a3f] flex items-center justify-between text-left transition-colors"
              >
                <span className="flex items-center space-x-2">
                  <FileCode2 className="w-3.5 h-3.5 text-purple-400" />
                  <span>New HTML5 Skeleton</span>
                </span>
              </button>

              <div className="h-[1px] bg-[#261e42] my-1" />

              <button
                onClick={() => {
                  setIsMenuOpen(false);
                  onSaveCurrentFile();
                }}
                disabled={!hasActiveFile}
                className="w-full px-3 py-1.5 hover:bg-[#221a3f] disabled:opacity-40 flex items-center justify-between text-left transition-colors"
              >
                <span className="flex items-center space-x-2">
                  <Save className="w-3.5 h-3.5 text-slate-300" />
                  <span>Save</span>
                </span>
                <span className="text-[10px] text-slate-500 font-mono">Ctrl+S</span>
              </button>

              <button
                onClick={() => {
                  setIsMenuOpen(false);
                  onSaveAsCurrentFile();
                }}
                disabled={!hasActiveFile}
                className="w-full px-3 py-1.5 hover:bg-[#221a3f] disabled:opacity-40 flex items-center justify-between text-left transition-colors"
              >
                <span className="flex items-center space-x-2">
                  <FilePlus className="w-3.5 h-3.5 text-slate-300" />
                  <span>Save As...</span>
                </span>
                <span className="text-[10px] text-slate-500 font-mono">Ctrl+Shift+S</span>
              </button>

              <div className="h-[1px] bg-[#261e42] my-1" />

              <div className="px-3 py-1 text-[10px] uppercase font-bold text-slate-500 tracking-wider">
                Panels & AI
              </div>

              <button
                onClick={() => {
                  setIsMenuOpen(false);
                  onToggleTerminal();
                }}
                className="w-full px-3 py-1.5 hover:bg-[#221a3f] flex items-center justify-between text-left transition-colors"
              >
                <span className="flex items-center space-x-2">
                  <Terminal className="w-3.5 h-3.5 text-emerald-400" />
                  <span>Toggle Terminal</span>
                </span>
                <span className="text-[10px] text-slate-500 font-mono">
                  {isTerminalOpen ? 'Open' : 'Hidden'}
                </span>
              </button>

              <button
                onClick={() => {
                  setIsMenuOpen(false);
                  onToggleAiSidebar();
                }}
                className="w-full px-3 py-1.5 hover:bg-[#221a3f] flex items-center justify-between text-left transition-colors"
              >
                <span className="flex items-center space-x-2">
                  <Cpu className="w-3.5 h-3.5 text-purple-400" />
                  <span>Toggle Jaguar Runtime</span>
                </span>
                <span className="text-[10px] text-slate-500 font-mono">
                  {isAiSidebarOpen ? 'Open' : 'Hidden'}
                </span>
              </button>

              <div className="h-[1px] bg-[#261e42] my-1" />

              <button
                onClick={() => {
                  setIsMenuOpen(false);
                  if (availableUpdate) {
                    openInBrowser(availableUpdate.url);
                  } else if (onCheckForUpdates) {
                    onCheckForUpdates();
                  } else {
                    openInBrowser(
                      'https://beyondimagination.co.technology/releases/jaguar-workspace/Beyond-1_Workspace_1.0.5_x64-setup.exe'
                    );
                  }
                }}
                className="w-full px-3 py-1.5 hover:bg-[#221a3f] flex items-center justify-between text-left transition-colors"
              >
                <span className="flex items-center space-x-2">
                  <Download className="w-3.5 h-3.5 text-amber-400" />
                  <span>{availableUpdate ? `Install Update v${availableUpdate.version}` : 'Check for Updates'}</span>
                </span>
                <span className="text-[10px] text-amber-300 font-mono">
                  {availableUpdate ? 'NEW' : 'v1.0.5'}
                </span>
              </button>
            </div>
          )}
        </div>

        {/* Branding (click to toggle Workspace / Jaguar AI) */}
        <button
          type="button"
          onClick={() => onChangeViewMode(appViewMode === 'chat' ? 'workspace' : 'chat')}
          className="flex items-center space-x-2 hover:opacity-90 transition-opacity cursor-pointer"
          title={appViewMode === 'chat' ? 'Switch to Beyond-1 Workspace' : 'Switch to Jaguar AI'}
        >
          <img
            src="/beyond-ai-logo.png"
            alt={appViewMode === 'chat' ? 'Jaguar AI' : 'Beyond-1 Workspace'}
            className="w-6 h-6 rounded-md object-cover border border-purple-500/40 shadow-sm shadow-purple-950/60"
          />
          <span className="font-bold text-xs tracking-wide text-purple-400">
            {appViewMode === 'chat' ? (
              <>
                JAGUAR <span className="text-slate-200 font-normal">AI</span>
              </>
            ) : (
              <>
                BEYOND-1 <span className="text-slate-200 font-normal">WORKSPACE</span>
              </>
            )}
          </span>
        </button>

        {/* Clean Project Breadcrumb */}
        {appViewMode === 'workspace' && folderName && (
          <div className="flex items-center space-x-1.5 text-xs text-slate-400 font-mono bg-[#17122b] px-2.5 py-1 rounded-md border border-[#382b63] ml-2">
            <span className="text-slate-500">Project:</span>
            <span className="text-purple-300 font-medium truncate max-w-[200px]" title={currentFolder}>
              {folderName}
            </span>
          </div>
        )}
      </div>

      {/* Center: Workspace (IDE) vs Jaguar AI (Chat) Switcher */}
      <div className="flex items-center bg-[#17122b] border border-[#382b63] rounded-md p-0.5 text-xs">
        <button
          onClick={() => onChangeViewMode('workspace')}
          className={`px-2.5 py-0.5 rounded flex items-center space-x-1.5 transition-colors ${
            appViewMode === 'workspace'
              ? 'bg-purple-600 text-white font-semibold shadow-sm'
              : 'text-slate-400 hover:text-slate-200'
          }`}
          title="Workspace IDE mode (Explorer, Editor, Terminal, AI Sidebar)"
        >
          <Code2 className="w-3.5 h-3.5" />
          <span>Workspace</span>
        </button>
        <button
          onClick={() => onChangeViewMode('chat')}
          className={`px-2.5 py-0.5 rounded flex items-center space-x-1.5 transition-colors ${
            appViewMode === 'chat'
              ? 'bg-purple-600 text-white font-semibold shadow-sm'
              : 'text-slate-400 hover:text-slate-200'
          }`}
          title="Jaguar AI simplified chat mode"
        >
          <MessageSquare className="w-3.5 h-3.5" />
          <span>Jaguar AI</span>
        </button>
        <button
          onClick={() => onChangeViewMode('browser')}
          className={`px-2.5 py-0.5 rounded flex items-center space-x-1.5 transition-colors ${
            appViewMode === 'browser'
              ? 'bg-purple-600 text-white font-semibold shadow-sm'
              : 'text-slate-400 hover:text-slate-200'
          }`}
          title="Beyond Browser (Embedded preview & web browser with Beyond VPN)"
        >
          <Globe className="w-3.5 h-3.5" />
          <span>Browser</span>
        </button>
      </div>

      {/* Right: Quick Save, Terminal Toggle, AI Sidebar Toggle */}
      <div className="flex items-center space-x-1.5">
        {appViewMode === 'workspace' && (
          <>
            <button
              onClick={onSaveCurrentFile}
              disabled={!hasActiveFile}
              className={`flex items-center space-x-1 px-2 py-1 text-xs rounded border transition-colors ${
                hasActiveFile
                  ? isDirty
                    ? 'bg-purple-600 text-white font-semibold border-purple-400 shadow-sm shadow-purple-900/50'
                    : 'bg-[#17122b] hover:bg-[#221a3f] text-slate-300 border-[#382b63]'
                  : 'bg-[#090714] text-slate-600 border-[#261e42] cursor-not-allowed opacity-40'
              }`}
              title="Save File (Ctrl+S)"
            >
              <Save className="w-3.5 h-3.5" />
              <span>Save</span>
              {isDirty && <span className="w-1.5 h-1.5 rounded-full bg-purple-200 animate-pulse ml-0.5" />}
            </button>

            {onOpenTestServer && (
              <button
                onClick={onOpenTestServer}
                className={`flex items-center space-x-1.5 px-2 py-1 text-xs rounded border transition-colors ${
                  testServerUrl
                    ? 'bg-emerald-500/15 hover:bg-emerald-500/25 text-emerald-200 border-emerald-500/45'
                    : 'bg-[#17122b] hover:bg-[#221a3f] text-slate-300 border-[#382b63]'
                }`}
                title={testServerUrl ? `Local Test Server running at ${testServerUrl}` : 'Configure Local PHP / Apache Test Server'}
              >
                <Server className={`w-3.5 h-3.5 ${testServerUrl ? 'text-emerald-400' : 'text-slate-400'}`} />
                <span>{testServerUrl ? testServerUrl.replace(/^https?:\/\//, '') : 'Server'}</span>
              </button>
            )}

            {onPreviewInBrowser && (
              <button
                onClick={onPreviewInBrowser}
                disabled={!canPreview && !testServerUrl}
                className={`flex items-center space-x-1 px-2 py-1 text-xs rounded border transition-colors ${
                  canPreview || testServerUrl
                    ? 'bg-[#17122b] hover:bg-[#221a3f] text-purple-200 border-[#382b63]'
                    : 'bg-[#090714] text-slate-600 border-[#261e42] cursor-not-allowed opacity-40'
                }`}
                title="Preview in browser (uses Local Test Server when active)"
              >
                <ExternalLink className="w-3.5 h-3.5 text-purple-400" />
                <span>Preview</span>
              </button>
            )}

            <div className="h-4 w-[1px] bg-[#261e42] mx-0.5" />
          </>
        )}

        {onToggleExplorer && (
          <button
            onClick={onToggleExplorer}
                className={`p-1.5 rounded text-xs border transition-colors ${
                  isExplorerOpen
                    ? 'bg-purple-500/20 text-purple-200 border-purple-500/45'
                    : 'bg-[#17122b] hover:bg-[#221a3f] text-slate-400 border-[#382b63]'
                }`}
                title={isExplorerOpen ? 'Hide Left Sidebar' : 'Show Left Sidebar'}
              >
                <PanelLeft className="w-3.5 h-3.5" />
              </button>
            )}
            <button
              onClick={onToggleTerminal}
              className={`p-1.5 rounded text-xs border transition-colors ${
                isTerminalOpen
                  ? 'bg-purple-500/20 text-purple-200 border-purple-500/45'
                  : 'bg-[#17122b] hover:bg-[#221a3f] text-slate-400 border-[#382b63]'
              }`}
              title="Toggle Terminal Panel"
            >
              <Terminal className="w-3.5 h-3.5" />
            </button>

            <button
              onClick={onToggleAiSidebar}
              className={`p-1.5 rounded text-xs border transition-colors ${
                isAiSidebarOpen
                  ? 'bg-purple-500/20 text-purple-200 border-purple-500/45'
                  : 'bg-[#17122b] hover:bg-[#221a3f] text-slate-400 border-[#382b63]'
              }`}
              title={isAiSidebarOpen ? 'Hide Right Sidebar' : 'Show Right Sidebar'}
            >
              <PanelRight className="w-3.5 h-3.5" />
            </button>

        {availableUpdate && (
          <button
            onClick={() => openInBrowser(availableUpdate.url)}
            className="flex items-center space-x-1 px-2 py-1 rounded text-xs border bg-amber-500/20 hover:bg-amber-500/30 text-amber-300 border-amber-500/50 font-semibold transition-colors animate-pulse"
            title={availableUpdate.notes || `Download Beyond-1 Workspace v${availableUpdate.version}`}
          >
            <Download className="w-3.5 h-3.5" />
            <span>Update v{availableUpdate.version}</span>
          </button>
        )}

        {onChangeTheme && (
          <select
            value={themeMode}
            onChange={(e) => onChangeTheme(e.target.value as 'dark' | 'light' | 'emerald' | 'ocean' | 'sunset' | 'winter')}
            className="px-2 py-1 rounded text-xs border bg-[#17122b] hover:bg-[#221a3f] text-purple-200 border-[#382b63] focus:outline-none cursor-pointer"
            title="Switch BIT Workspace Theme"
            aria-label="Workspace Theme"
          >
            <option value="light">Core (Light)</option>
            <option value="dark">Purple</option>
            <option value="emerald">Emerald</option>
            <option value="ocean">Ocean</option>
            <option value="sunset">Sunset</option>
            <option value="winter">Winter</option>
          </select>
        )}

        {onOpenAdminAuth && (
          <button
            onClick={onOpenAdminAuth}
            className={`flex items-center space-x-1.5 px-2.5 py-1 rounded text-xs border transition-colors ${
              adminUser
                ? 'bg-emerald-500/15 hover:bg-emerald-500/25 text-emerald-200 border-emerald-500/45'
                : 'bg-[#17122b] hover:bg-[#221a3f] text-slate-300 border-[#382b63]'
            }`}
            title={
              adminUser
                ? `Signed in as ${adminUser.email} (${adminUser.role})${['admin', 'super_admin'].includes((adminUser.role || '').toLowerCase()) ? ' — Admin keys synced' : ''}`
                : 'Sign in with Beyond ID (auto-detects admin profile & loads keys)'
            }
          >
            {adminUser ? (
              <ShieldCheck className="w-3.5 h-3.5 text-emerald-400" />
            ) : (
              <LogIn className="w-3.5 h-3.5 text-purple-400" />
            )}
            <span className="max-w-[120px] truncate">
              {adminUser ? adminUser.name || adminUser.email : 'Beyond ID'}
            </span>
          </button>
        )}
      </div>
    </header>
  );
};


