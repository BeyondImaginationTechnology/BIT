import React from 'react';
import { Folder, FileCode2, Binary } from 'lucide-react';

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
    <footer className="h-6 bg-[#05040a] border-t border-[#261e42] flex items-center justify-between px-3 text-[11px] text-slate-400 select-none z-10 shrink-0 font-mono">
      {/* Left: Active Folder & File */}
      <div className="flex items-center space-x-2 truncate">
        {folderName ? (
          <div className="flex items-center space-x-1.5 text-slate-300" title={currentFolder}>
            <Folder className="w-3 h-3 text-purple-400 shrink-0" />
            <span className="truncate">{folderName}</span>
          </div>
        ) : (
          <span className="text-slate-500">No workspace</span>
        )}

        {fileName && (
          <>
            <span className="text-slate-600">/</span>
            <div className="flex items-center space-x-1.5 text-purple-300 truncate" title={activeFilePath}>
              <FileCode2 className="w-3 h-3 text-purple-400 shrink-0" />
              <span className="truncate">{fileName}</span>
            </div>
          </>
        )}
      </div>

      {/* Right: Language, Line/Col, Encoding, Model Status */}
      <div className="flex items-center space-x-4 shrink-0">
        {activeFilePath && (
          <>
            <span className="uppercase text-purple-400 font-semibold">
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

        <div className="flex items-center space-x-1.5 text-purple-300 bg-purple-500/15 border border-purple-500/30 px-2 py-0.5 rounded text-[10px]">
          <img
            src="/beyond-ai-logo.png"
            alt="Jaguar Runtime"
            className="w-3 h-3 rounded-xs object-cover"
          />
          <span>Jaguar Runtime Active</span>
        </div>
      </div>
    </footer>
  );
};
