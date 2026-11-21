import React from 'react';
import { Folder, FileCode2, Binary, Sparkles } from 'lucide-react';

interface StatusBarProps {
  currentFolder: string;
  activeFilePath?: string;
  activeFileLanguage?: string;
  cursorLine: number;
  cursorColumn: number;
}

export const StatusBar: React.FC<StatusBarProps> = ({
  currentFolder,
  activeFilePath,
  activeFileLanguage,
  cursorLine,
  cursorColumn,
}) => {
  const folderName = currentFolder
    ? currentFolder.replace(/\\+$/, '').split(/[\\/]/).pop() || currentFolder
    : '';
  const fileName = activeFilePath
    ? activeFilePath.replace(/\\+$/, '').split(/[\\/]/).pop() || activeFilePath
    : '';

  return (
    <footer className="h-6 bg-[#0a0d16] border-t border-[#1e293b] flex items-center justify-between px-3 text-[11px] text-slate-400 select-none z-10 shrink-0 font-mono">
      {/* Left: Active Folder & File */}
      <div className="flex items-center space-x-2 truncate">
        {folderName ? (
          <div className="flex items-center space-x-1.5 text-slate-300" title={currentFolder}>
            <Folder className="w-3 h-3 text-amber-400 shrink-0" />
            <span className="truncate">{folderName}</span>
          </div>
        ) : (
          <span className="text-slate-500">No workspace</span>
        )}

        {fileName && (
          <>
            <span className="text-slate-600">/</span>
            <div className="flex items-center space-x-1.5 text-amber-300 truncate" title={activeFilePath}>
              <FileCode2 className="w-3 h-3 text-amber-400 shrink-0" />
              <span className="truncate">{fileName}</span>
            </div>
          </>
        )}
      </div>

      {/* Right: Language, Line/Col, Encoding, Model Status */}
      <div className="flex items-center space-x-4 shrink-0">
        {activeFilePath && (
          <>
            <span className="uppercase text-amber-400 font-semibold">
              {activeFileLanguage || 'Plain Text'}
            </span>
            <span className="text-slate-600">•</span>
            <span>
              Ln {cursorLine}, Col {cursorColumn}
            </span>
            <span className="text-slate-600">•</span>
            <span className="flex items-center space-x-1 text-slate-400">
              <Binary className="w-3 h-3" />
              <span>UTF-8</span>
            </span>
            <span className="text-slate-600">•</span>
          </>
        )}

        <div className="flex items-center space-x-1.5 text-amber-300 bg-amber-500/10 border border-amber-500/20 px-2 py-0.5 rounded text-[10px]">
          <Sparkles className="w-3 h-3 text-amber-400" />
          <span>Gemini 3.8 Flash · Primary AI Engine</span>
        </div>
      </div>
    </footer>
  );
};
