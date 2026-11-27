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
  Sparkles,
} from 'lucide-react';

interface TopBarProps {
  currentFolder: string;
  onOpenFolder: () => void;
  onNewFile: () => void;
  onNewHtmlSkeleton: () => void;
  onSaveCurrentFile: () => void;
  onSaveAsCurrentFile: () => void;
  hasActiveFile: boolean;
  isDirty: boolean;
  isTerminalOpen: boolean;
  onToggleTerminal: () => void;
  isAiSidebarOpen: boolean;
  onToggleAiSidebar: () => void;
}

export const TopBar: React.FC<TopBarProps> = ({
  currentFolder,
  onOpenFolder,
  onNewFile,
  onNewHtmlSkeleton,
  onSaveCurrentFile,
  onSaveAsCurrentFile,
  hasActiveFile,
  isDirty,
  isTerminalOpen,
  onToggleTerminal,
  isAiSidebarOpen,
  onToggleAiSidebar,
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
    <header className="h-11 bg-[#0d1322] border-b border-[#1e293b] flex items-center justify-between px-3 select-none z-20 relative">
      {/* Left: Hamburger Menu & Branding */}
      <div className="flex items-center space-x-2.5">
        {/* Main Hamburger Menu Dropdown */}
        <div className="relative" ref={menuRef}>
          <button
            onClick={() => setIsMenuOpen(!isMenuOpen)}
            className={`flex items-center justify-center w-8 h-8 rounded border transition-colors ${
              isMenuOpen
                ? 'bg-amber-500/20 text-amber-300 border-amber-500/40'
                : 'bg-[#162032] hover:bg-[#1e2d47] text-slate-300 border-[#2d3f5e]'
            }`}
            title="Main Menu"
          >
            <Menu className="w-4 h-4" />
          </button>

          {isMenuOpen && (
            <div className="absolute left-0 top-10 w-64 bg-[#0d1322] border border-[#2d3f5e] rounded-lg shadow-2xl shadow-black/80 py-1.5 text-xs text-slate-200 z-50 animate-in fade-in zoom-in-95 duration-100">
              <div className="px-3 py-1 text-[10px] uppercase font-bold text-slate-500 tracking-wider">
                File
              </div>
              <button
                onClick={() => {
                  setIsMenuOpen(false);
                  onOpenFolder();
                }}
                className="w-full px-3 py-1.5 hover:bg-[#1e2d47] flex items-center justify-between text-left transition-colors"
              >
                <span className="flex items-center space-x-2">
                  <FolderOpen className="w-3.5 h-3.5 text-amber-400" />
                  <span>Open Folder...</span>
                </span>
                <span className="text-[10px] text-slate-500 font-mono">Ctrl+O</span>
              </button>

              <button
                onClick={() => {
                  setIsMenuOpen(false);
                  onNewFile();
                }}
                className="w-full px-3 py-1.5 hover:bg-[#1e2d47] flex items-center justify-between text-left transition-colors"
              >
                <span className="flex items-center space-x-2">
                  <FilePlus2 className="w-3.5 h-3.5 text-sky-400" />
                  <span>New File</span>
                </span>
                <span className="text-[10px] text-slate-500 font-mono">Ctrl+N</span>
              </button>

              <button
                onClick={() => {
                  setIsMenuOpen(false);
                  onNewHtmlSkeleton();
                }}
                className="w-full px-3 py-1.5 hover:bg-[#1e2d47] flex items-center justify-between text-left transition-colors"
              >
                <span className="flex items-center space-x-2">
                  <FileCode2 className="w-3.5 h-3.5 text-amber-400" />
                  <span>New HTML5 Skeleton</span>
                </span>
              </button>

              <div className="h-[1px] bg-[#1e293b] my-1" />

              <button
                onClick={() => {
                  setIsMenuOpen(false);
                  onSaveCurrentFile();
                }}
                disabled={!hasActiveFile}
                className="w-full px-3 py-1.5 hover:bg-[#1e2d47] disabled:opacity-40 flex items-center justify-between text-left transition-colors"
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
                className="w-full px-3 py-1.5 hover:bg-[#1e2d47] disabled:opacity-40 flex items-center justify-between text-left transition-colors"
              >
                <span className="flex items-center space-x-2">
                  <FilePlus className="w-3.5 h-3.5 text-slate-300" />
                  <span>Save As...</span>
                </span>
                <span className="text-[10px] text-slate-500 font-mono">Ctrl+Shift+S</span>
              </button>

              <div className="h-[1px] bg-[#1e293b] my-1" />

              <div className="px-3 py-1 text-[10px] uppercase font-bold text-slate-500 tracking-wider">
                Panels & AI
              </div>

              <button
                onClick={() => {
                  setIsMenuOpen(false);
                  onToggleTerminal();
                }}
                className="w-full px-3 py-1.5 hover:bg-[#1e2d47] flex items-center justify-between text-left transition-colors"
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
                className="w-full px-3 py-1.5 hover:bg-[#1e2d47] flex items-center justify-between text-left transition-colors"
              >
                <span className="flex items-center space-x-2">
                  <Sparkles className="w-3.5 h-3.5 text-amber-400" />
                  <span>Toggle Gemini AI Sidebar</span>
                </span>
                <span className="text-[10px] text-slate-500 font-mono">
                  {isAiSidebarOpen ? 'Open' : 'Hidden'}
                </span>
              </button>
            </div>
          )}
        </div>

        {/* Branding */}
        <div className="flex items-center space-x-2">
          <div className="w-6 h-6 rounded-md bg-gradient-to-br from-amber-500 to-amber-700 p-0.5 flex items-center justify-center shadow-sm shadow-amber-950/40">
            <Cpu className="w-3.5 h-3.5 text-slate-950 font-bold" />
          </div>
          <span className="font-bold text-xs tracking-wide text-amber-400">
            BEYOND-1 <span className="text-slate-300 font-normal">WORKSPACE</span>
          </span>
          <span className="text-[9px] bg-gradient-to-r from-amber-500/15 to-sky-500/15 text-amber-300 border border-amber-500/30 px-1.5 py-0.5 rounded font-mono font-medium flex items-center space-x-1">
            <Sparkles className="w-2.5 h-2.5 text-amber-400" />
            <span>Gemini AI</span>
          </span>
        </div>

        {/* Clean Project Breadcrumb */}
        {folderName && (
          <span
            className="text-[11px] text-slate-400 truncate max-w-xs font-mono bg-[#0b0f19] px-2 py-0.5 rounded border border-[#1e293b] hidden md:inline-block"
            title={currentFolder}
          >
            📁 {folderName}
          </span>
        )}
      </div>

      {/* Right: Quick Save, Terminal Toggle, AI Sidebar Toggle */}
      <div className="flex items-center space-x-1.5">
        <button
          onClick={onSaveCurrentFile}
          disabled={!hasActiveFile}
          className={`flex items-center space-x-1 px-2 py-1 text-xs rounded border transition-colors ${
            hasActiveFile
              ? isDirty
                ? 'bg-amber-500 text-slate-950 font-semibold border-amber-400 shadow-sm shadow-amber-900/50'
                : 'bg-[#162032] hover:bg-[#1e2d47] text-slate-300 border-[#2d3f5e]'
              : 'bg-[#0b0f19] text-slate-600 border-[#1e293b] cursor-not-allowed opacity-40'
          }`}
          title="Save File (Ctrl+S)"
        >
          <Save className="w-3.5 h-3.5" />
          <span>Save</span>
          {isDirty && <span className="w-1.5 h-1.5 rounded-full bg-amber-950 animate-pulse ml-0.5" />}
        </button>

        <div className="h-4 w-[1px] bg-[#1e293b] mx-0.5" />

        <button
          onClick={onToggleTerminal}
          className={`p-1.5 rounded text-xs border transition-colors ${
            isTerminalOpen
              ? 'bg-amber-500/20 text-amber-300 border-amber-500/40'
              : 'bg-[#162032] hover:bg-[#1e2d47] text-slate-400 border-[#2d3f5e]'
          }`}
          title="Toggle Terminal Panel"
        >
          <Terminal className="w-3.5 h-3.5" />
        </button>

        <button
          onClick={onToggleAiSidebar}
          className={`flex items-center space-x-1.5 px-2.5 py-1 rounded text-xs border transition-colors ${
            isAiSidebarOpen
              ? 'bg-amber-500/20 text-amber-300 border-amber-500/40'
              : 'bg-[#162032] hover:bg-[#1e2d47] text-slate-300 border-[#2d3f5e]'
          }`}
          title="Toggle Gemini AI Sidebar"
        >
          <Sparkles className="w-3.5 h-3.5 text-amber-400" />
          <span>Gemini AI</span>
        </button>
      </div>
    </header>
  );
};


