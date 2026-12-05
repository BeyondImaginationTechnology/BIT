import React, { useState } from 'react';
import { Server, Play, Square, ExternalLink, FolderOpen, X, Database, AlertCircle } from 'lucide-react';
import { pickFolderDialog } from '../services/tauriFs';

export interface TestServerConfig {
  mode: 'php' | 'external';
  docRoot: string;
  port: number;
  externalUrl: string;
  useOfflineSqlite: boolean;
  sqlitePath: string;
}

interface TestServerModalProps {
  isOpen: boolean;
  config: TestServerConfig;
  runningUrl: string | null;
  serverError: string | null;
  isBusy?: boolean;
  onUpdateConfig: (next: TestServerConfig) => void;
  onStartServer: () => void;
  onStopServer: () => void;
  onOpenSiteInBrowser: () => void;
  onClose: () => void;
}

export const TestServerModal: React.FC<TestServerModalProps> = ({
  isOpen,
  config,
  runningUrl,
  serverError,
  isBusy = false,
  onUpdateConfig,
  onStartServer,
  onStopServer,
  onOpenSiteInBrowser,
  onClose,
}) => {
  const [localError, setLocalError] = useState<string | null>(null);

  if (!isOpen) return null;

  const handleBrowseDocRoot = async () => {
    const picked = await pickFolderDialog();
    if (picked) {
      onUpdateConfig({ ...config, docRoot: picked });
      setLocalError(null);
    }
  };

  const handleApplyBitPreset = () => {
    onUpdateConfig({
      mode: 'php',
      docRoot: 'C:\\Users\\Greg\\Documents\\BIT\\frontend\\web',
      port: 8080,
      externalUrl: 'http://localhost:8080',
      useOfflineSqlite: true,
      sqlitePath: 'C:\\Users\\Greg\\Documents\\BIT\\backend\\db\\beyond-os-local.sqlite',
    });
    setLocalError(null);
  };

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/75 backdrop-blur-sm p-4">
      <div className="w-full max-w-lg rounded-xl border border-purple-500/40 bg-[#0d0a1a] shadow-2xl overflow-hidden">
        {/* Header */}
        <div className="px-4 py-3 border-b border-[#261e42] bg-[#130f24] flex items-center justify-between">
          <div className="flex items-center space-x-2">
            <Server className="w-4 h-4 text-purple-400" />
            <span className="text-sm font-semibold text-slate-100">
              Local Testing Server Setup
            </span>
            {runningUrl ? (
              <span className="px-2 py-0.5 rounded-full text-[10px] font-mono bg-emerald-500/20 text-emerald-300 border border-emerald-500/40">
                Running · {runningUrl}
              </span>
            ) : (
              <span className="px-2 py-0.5 rounded-full text-[10px] font-mono bg-slate-700/40 text-slate-400 border border-slate-600/40">
                Stopped
              </span>
            )}
          </div>
          <button
            onClick={onClose}
            className="p-1 text-slate-400 hover:text-slate-100 rounded hover:bg-[#221a3f]"
          >
            <X className="w-4 h-4" />
          </button>
        </div>

        {/* Body */}
        <div className="p-4 space-y-3.5 text-xs">
          {/* Server Mode Switch */}
          <div className="space-y-1">
            <div className="flex items-center justify-between">
              <span className="text-[11px] font-semibold text-slate-300">Server Engine</span>
              <button
                type="button"
                onClick={handleApplyBitPreset}
                className="text-[10px] text-purple-300 hover:text-purple-200 underline"
              >
                Reset to BIT Offline Preset
              </button>
            </div>
            <div className="grid grid-cols-2 gap-2">
              <button
                type="button"
                onClick={() => onUpdateConfig({ ...config, mode: 'php' })}
                className={`py-2 px-3 rounded border text-left transition-colors ${
                  config.mode === 'php'
                    ? 'bg-purple-600/25 border-purple-500/60 text-purple-100 font-semibold'
                    : 'bg-[#17122b] border-[#382b63] text-slate-400 hover:text-slate-200'
                }`}
              >
                <div>Built-in PHP 8.4</div>
                <div className="text-[10px] font-normal text-slate-400">Runs offline directly (`php -S`)</div>
              </button>
              <button
                type="button"
                onClick={() => onUpdateConfig({ ...config, mode: 'external' })}
                className={`py-2 px-3 rounded border text-left transition-colors ${
                  config.mode === 'external'
                    ? 'bg-purple-600/25 border-purple-500/60 text-purple-100 font-semibold'
                    : 'bg-[#17122b] border-[#382b63] text-slate-400 hover:text-slate-200'
                }`}
              >
                <div>Apache / XAMPP URL</div>
                <div className="text-[10px] font-normal text-slate-400">Map Preview to existing server</div>
              </button>
            </div>
          </div>

          {/* Document Root */}
          <div className="space-y-1">
            <label className="block text-[11px] font-semibold text-slate-300">
              Document Root (Web Root Folder)
            </label>
            <div className="flex items-center space-x-1.5">
              <input
                type="text"
                value={config.docRoot}
                onChange={(e) => onUpdateConfig({ ...config, docRoot: e.target.value })}
                placeholder="C:\Users\Greg\Documents\BIT\frontend\web"
                className="flex-1 bg-[#17122b] border border-[#382b63] rounded px-2.5 py-1.5 text-xs text-slate-100 font-mono focus:outline-none focus:border-purple-400"
              />
              <button
                type="button"
                onClick={handleBrowseDocRoot}
                className="px-2.5 py-1.5 bg-[#17122b] hover:bg-[#221a3f] border border-[#382b63] rounded text-slate-200 flex items-center space-x-1"
              >
                <FolderOpen className="w-3.5 h-3.5 text-purple-400" />
                <span>Browse</span>
              </button>
            </div>
          </div>

          {config.mode === 'php' ? (
            <>
              <div className="grid grid-cols-3 gap-3">
                <div className="space-y-1">
                  <label className="block text-[11px] font-semibold text-slate-300">Port</label>
                  <input
                    type="number"
                    min={1024}
                    max={65535}
                    value={config.port}
                    onChange={(e) =>
                      onUpdateConfig({
                        ...config,
                        port: Math.max(1024, Math.min(65535, Number(e.target.value) || 8080)),
                      })
                    }
                    className="w-full bg-[#17122b] border border-[#382b63] rounded px-2.5 py-1.5 text-xs text-slate-100 font-mono focus:outline-none focus:border-purple-400"
                  />
                </div>
                <div className="col-span-2 space-y-1">
                  <label className="block text-[11px] font-semibold text-slate-300">Local URL</label>
                  <div className="bg-[#090714] border border-[#261e42] rounded px-2.5 py-1.5 text-xs text-purple-300 font-mono">
                    http://127.0.0.1:{config.port}
                  </div>
                </div>
              </div>

              {/* Offline SQLite DB Isolation */}
              <div className="p-2.5 rounded-lg bg-[#17122b] border border-[#382b63] space-y-2">
                <label className="flex items-center space-x-2 cursor-pointer text-slate-200">
                  <input
                    type="checkbox"
                    checked={config.useOfflineSqlite}
                    onChange={(e) => onUpdateConfig({ ...config, useOfflineSqlite: e.target.checked })}
                    className="rounded bg-[#090714] border-[#382b63] text-purple-500"
                  />
                  <Database className="w-3.5 h-3.5 text-purple-400" />
                  <span className="font-semibold">Isolate with Offline SQLite DB (`BEYOND_DB_DRIVER=sqlite`)</span>
                </label>
                {config.useOfflineSqlite && (
                  <input
                    type="text"
                    value={config.sqlitePath}
                    onChange={(e) => onUpdateConfig({ ...config, sqlitePath: e.target.value })}
                    placeholder="C:\Users\Greg\Documents\BIT\backend\db\beyond-os-local.sqlite"
                    className="w-full bg-[#090714] border border-[#382b63] rounded px-2 py-1 text-[11px] text-slate-200 font-mono focus:outline-none focus:border-purple-400"
                  />
                )}
              </div>
            </>
          ) : (
            <div className="space-y-1">
              <label className="block text-[11px] font-semibold text-slate-300">
                Apache / Local Server Base URL
              </label>
              <input
                type="text"
                value={config.externalUrl}
                onChange={(e) => onUpdateConfig({ ...config, externalUrl: e.target.value })}
                placeholder="http://localhost:8080"
                className="w-full bg-[#17122b] border border-[#382b63] rounded px-2.5 py-1.5 text-xs text-slate-100 font-mono focus:outline-none focus:border-purple-400"
              />
            </div>
          )}

          {(serverError || localError) && (
            <div className="p-2 rounded bg-rose-500/10 border border-rose-500/35 text-rose-300 flex items-start space-x-2">
              <AlertCircle className="w-4 h-4 shrink-0 mt-0.5" />
              <span>{serverError || localError}</span>
            </div>
          )}
        </div>

        {/* Footer */}
        <div className="px-4 py-3 border-t border-[#261e42] bg-[#130f24] flex items-center justify-between">
          <button
            type="button"
            onClick={onOpenSiteInBrowser}
            className="px-3 py-1.5 rounded bg-[#17122b] hover:bg-[#221a3f] border border-[#382b63] text-xs text-purple-200 flex items-center space-x-1.5 transition-colors"
          >
            <ExternalLink className="w-3.5 h-3.5 text-purple-400" />
            <span>Open Site</span>
          </button>

          <div className="flex items-center space-x-2">
            {config.mode === 'php' && runningUrl && (
              <button
                type="button"
                onClick={onStopServer}
                disabled={isBusy}
                className="px-3 py-1.5 rounded bg-rose-500/20 hover:bg-rose-500/30 border border-rose-500/40 text-xs text-rose-200 font-semibold flex items-center space-x-1.5 transition-colors"
              >
                <Square className="w-3.5 h-3.5" />
                <span>Stop Server</span>
              </button>
            )}
            {config.mode === 'php' && (
              <button
                type="button"
                onClick={onStartServer}
                disabled={isBusy}
                className="px-3.5 py-1.5 rounded bg-purple-600 hover:bg-purple-500 disabled:opacity-50 text-xs text-white font-semibold flex items-center space-x-1.5 transition-colors"
              >
                <Play className="w-3.5 h-3.5" />
                <span>{runningUrl ? 'Restart Server' : 'Start Offline Server'}</span>
              </button>
            )}
            {config.mode === 'external' && (
              <button
                type="button"
                onClick={onClose}
                className="px-3.5 py-1.5 rounded bg-purple-600 hover:bg-purple-500 text-xs text-white font-semibold"
              >
                Done
              </button>
            )}
          </div>
        </div>
      </div>
    </div>
  );
};
