import React from 'react';
import Editor, { OnMount } from '@monaco-editor/react';
import { X, Code2, FolderOpen, FilePlus2, FileCode2 } from 'lucide-react';
import { EditorTab, getLanguageFromPath, HTML5_SKELETON } from '../types/workspace';

interface CodeEditorProps {
  tabs: EditorTab[];
  activeTabId?: string;
  onSelectTab: (id: string) => void;
  onCloseTab: (id: string) => void;
  onChangeContent: (content: string) => void;
  onCursorChange: (line: number, column: number) => void;
  onOpenFolder?: () => void;
  onNewFile?: () => void;
  onNewHtmlSkeleton?: () => void;
}

export const CodeEditor: React.FC<CodeEditorProps> = ({
  tabs,
  activeTabId,
  onSelectTab,
  onCloseTab,
  onChangeContent,
  onCursorChange,
  onOpenFolder,
  onNewFile,
  onNewHtmlSkeleton,
}) => {
  const activeTab = tabs.find((t) => t.id === activeTabId);

  const handleEditorMount: OnMount = (editor) => {
    editor.onDidChangeCursorPosition((e) => {
      onCursorChange(e.position.lineNumber, e.position.column);
    });
  };

  if (!activeTab) {
    return (
      <div className="flex-1 bg-[#0b0f19] flex flex-col items-center justify-center text-slate-500 select-none p-6">
        <div className="w-16 h-16 rounded-2xl bg-[#111827] border border-[#1e293b] flex items-center justify-center mb-4 text-amber-500/80 shadow-lg shadow-amber-950/20">
          <Code2 className="w-8 h-8" />
        </div>
        <h2 className="text-lg font-bold text-slate-200 mb-1">Beyond-1 Workspace</h2>
        <p className="text-xs text-slate-400 max-w-md text-center mb-6 leading-relaxed">
          Open a local project folder, start a new file, or insert an HTML5 skeleton to begin coding with the Jaguar Runtime.
        </p>

        <div className="flex flex-wrap items-center justify-center gap-3 mb-6">
          <button
            onClick={onOpenFolder}
            className="flex items-center space-x-2 px-3.5 py-2 bg-[#162032] hover:bg-[#1e2d47] text-slate-200 text-xs rounded-lg border border-[#2d3f5e] font-medium transition-colors shadow-sm"
          >
            <FolderOpen className="w-4 h-4 text-amber-400" />
            <span>Open Folder</span>
          </button>

          <button
            onClick={onNewFile}
            className="flex items-center space-x-2 px-3.5 py-2 bg-[#162032] hover:bg-[#1e2d47] text-slate-200 text-xs rounded-lg border border-[#2d3f5e] font-medium transition-colors shadow-sm"
          >
            <FilePlus2 className="w-4 h-4 text-sky-400" />
            <span>New File</span>
          </button>

          <button
            onClick={onNewHtmlSkeleton}
            className="flex items-center space-x-2 px-3.5 py-2 bg-amber-500/10 hover:bg-amber-500/20 text-amber-300 text-xs rounded-lg border border-amber-500/30 font-medium transition-colors shadow-sm"
          >
            <FileCode2 className="w-4 h-4 text-amber-400" />
            <span>HTML5 Skeleton</span>
          </button>
        </div>

        <div className="flex items-center space-x-3 text-[11px] font-mono text-slate-500 bg-[#0d1322] px-3.5 py-1.5 rounded-lg border border-[#1e293b]">
          <span>Save: <kbd className="text-amber-400">Ctrl + S</kbd></span>
          <span>•</span>
          <span>Open: <kbd className="text-amber-400">Ctrl + O</kbd></span>
          <span>•</span>
          <span>New: <kbd className="text-amber-400">Ctrl + N</kbd></span>
        </div>
      </div>
    );
  }

  const language = getLanguageFromPath(activeTab.path);
  const isHtml = language === 'html' || activeTab.name.endsWith('.html') || activeTab.name.endsWith('.htm');
  const isEmptyOrPlaceholder =
    !activeTab.content.trim() ||
    activeTab.content.trim().startsWith('//') && activeTab.content.length < 80;

  const handleInsertHtmlSkeleton = () => {
    onChangeContent(HTML5_SKELETON);
  };

  return (
    <div className="flex-1 flex flex-col h-full bg-[#0b0f19] overflow-hidden min-w-0">
      {/* Tabs Bar */}
      <div className="h-9 bg-[#0d1322] border-b border-[#1e293b] flex items-center justify-between select-none shrink-0 pr-2">
        <div className="flex items-center overflow-x-auto h-full scrollbar-none">
          {tabs.map((tab) => {
            const isActive = tab.id === activeTabId;
            return (
              <div
                key={tab.id}
                onClick={() => onSelectTab(tab.id)}
                className={`group h-full flex items-center space-x-2 px-3 border-r border-[#1e293b] text-xs cursor-pointer transition-colors max-w-xs shrink-0 ${
                  isActive
                    ? 'bg-[#0b0f19] text-amber-300 font-medium border-t-2 border-t-amber-400'
                    : 'text-slate-400 hover:bg-[#162032] hover:text-slate-200'
                }`}
              >
                <span className="truncate">{tab.name}</span>
                {tab.isDirty && (
                  <span className="w-2 h-2 rounded-full bg-amber-400 shrink-0" title="Unsaved changes" />
                )}
                {tabs.length > 1 && (
                  <button
                    onClick={(e) => {
                      e.stopPropagation();
                      onCloseTab(tab.id);
                    }}
                    className="p-0.5 rounded hover:bg-[#1e2d47] text-slate-500 hover:text-slate-200 transition-colors"
                    title="Close Tab"
                  >
                    <X className="w-3 h-3" />
                  </button>
                )}
              </div>
            );
          })}
        </div>

        {/* Quick Toolbar for Active Tab */}
        {isHtml && isEmptyOrPlaceholder && (
          <button
            onClick={handleInsertHtmlSkeleton}
            className="flex items-center space-x-1.5 px-2 py-0.5 bg-amber-500/15 hover:bg-amber-500/25 text-amber-300 border border-amber-500/30 rounded text-[11px] transition-colors shrink-0"
            title="Populate with standard HTML5 boilerplate"
          >
            <FileCode2 className="w-3 h-3 text-amber-400" />
            <span>Insert HTML5 Skeleton</span>
          </button>
        )}
      </div>

      {/* Monaco Code Editor */}
      <div className="flex-1 relative">
        <Editor
          height="100%"
          language={language}
          value={activeTab.content}
          theme="vs-dark"
          onMount={handleEditorMount}
          onChange={(value) => onChangeContent(value || '')}
          options={{
            fontSize: 13,
            fontFamily: "'Comic Code', 'Cascadia Code', 'Fira Code', Consolas, 'Courier New', monospace",
            minimap: { enabled: true },
            scrollBeyondLastLine: false,
            automaticLayout: true,
            tabSize: 2,
            smoothScrolling: true,
            cursorBlinking: 'smooth',
            lineNumbers: 'on',
            renderWhitespace: 'selection',
            bracketPairColorization: { enabled: true },
          }}
        />
      </div>
    </div>
  );
};
