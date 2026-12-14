import React from 'react';
import Editor, { OnMount, BeforeMount } from '@monaco-editor/react';
import { X, FolderOpen, FilePlus2, FileCode2 } from 'lucide-react';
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
  themeMode?: 'dark' | 'light' | 'emerald' | 'ocean' | 'sunset' | 'winter';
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
  themeMode = 'dark',
}) => {
  const activeTab = tabs.find((t) => t.id === activeTabId);

  const handleBeforeMount: BeforeMount = (monaco) => {
    monaco.editor.defineTheme('beyond-purple-dark', {
      base: 'vs-dark',
      inherit: true,
      rules: [],
      colors: {
        'editor.background': '#07060e',
        'editor.lineHighlightBackground': '#130e24',
        'editorLineNumber.foreground': '#564b78',
        'editorLineNumber.activeForeground': '#c084fc',
        'editor.selectionBackground': '#4c288966',
        'editorCursor.foreground': '#c084fc',
        'editorGutter.background': '#07060e',
      },
    });
  };

  const handleEditorMount: OnMount = (editor) => {
    editor.onDidChangeCursorPosition((e) => {
      onCursorChange(e.position.lineNumber, e.position.column);
    });
  };

  if (!activeTab) {
    return (
      <div className="flex-1 bg-[#07060e] flex flex-col items-center justify-center text-slate-500 select-none p-6">
        <img
          src="/beyond-ai-logo.png"
          alt="Beyond-1 Workspace"
          className="w-16 h-16 rounded-2xl object-cover border border-purple-500/40 shadow-lg shadow-purple-950/50 mb-4"
        />
        <h2 className="text-lg font-bold text-slate-100 mb-1">Beyond-1 Workspace</h2>
        <p className="text-xs text-slate-400 max-w-md text-center mb-6 leading-relaxed">
          Open a local project folder, start a new file, or insert an HTML5 skeleton to begin coding with the Jaguar Runtime.
        </p>

        <div className="flex flex-wrap items-center justify-center gap-3 mb-6">
          <button
            onClick={onOpenFolder}
            className="flex items-center space-x-2 px-3.5 py-2 bg-[#17122b] hover:bg-[#221a3f] text-slate-200 text-xs rounded-lg border border-[#382b63] font-medium transition-colors shadow-sm"
          >
            <FolderOpen className="w-4 h-4 text-purple-400" />
            <span>Open Folder</span>
          </button>

          <button
            onClick={onNewFile}
            className="flex items-center space-x-2 px-3.5 py-2 bg-[#17122b] hover:bg-[#221a3f] text-slate-200 text-xs rounded-lg border border-[#382b63] font-medium transition-colors shadow-sm"
          >
            <FilePlus2 className="w-4 h-4 text-violet-400" />
            <span>New File</span>
          </button>

          <button
            onClick={onNewHtmlSkeleton}
            className="flex items-center space-x-2 px-3.5 py-2 bg-purple-500/15 hover:bg-purple-500/25 text-purple-300 text-xs rounded-lg border border-purple-500/40 font-medium transition-colors shadow-sm"
          >
            <FileCode2 className="w-4 h-4 text-purple-400" />
            <span>HTML5 Skeleton</span>
          </button>
        </div>

        <div className="flex items-center space-x-3 text-[11px] font-mono text-slate-500 bg-[#0d0a1a] px-3.5 py-1.5 rounded-lg border border-[#261e42]">
          <span>Save: <kbd className="text-purple-400">Ctrl + S</kbd></span>
          <span>•</span>
          <span>Open: <kbd className="text-purple-400">Ctrl + O</kbd></span>
          <span>•</span>
          <span>New: <kbd className="text-purple-400">Ctrl + N</kbd></span>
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
    <div className="flex-1 flex flex-col h-full bg-[#07060e] overflow-hidden min-w-0">
      {/* Tabs Bar */}
      <div className="h-9 bg-[#0d0a1a] border-b border-[#261e42] flex items-center justify-between select-none shrink-0 pr-2">
        <div className="flex items-center overflow-x-auto h-full scrollbar-none">
          {tabs.map((tab) => {
            const isActive = tab.id === activeTabId;
            return (
              <div
                key={tab.id}
                onClick={() => onSelectTab(tab.id)}
                className={`group h-full flex items-center space-x-2 px-3 border-r border-[#261e42] text-xs cursor-pointer transition-colors max-w-xs shrink-0 ${
                  isActive
                    ? 'bg-[#07060e] text-purple-300 font-medium border-t-2 border-t-purple-400'
                    : 'text-slate-400 hover:bg-[#17122b] hover:text-slate-200'
                }`}
              >
                <span className="truncate">{tab.name}</span>
                {tab.isDirty && (
                  <span className="w-2 h-2 rounded-full bg-purple-400 shrink-0" title="Unsaved changes" />
                )}
                <button
                  onClick={(e) => {
                    e.stopPropagation();
                    onCloseTab(tab.id);
                  }}
                  className="p-0.5 rounded hover:bg-[#221a3f] text-slate-500 hover:text-slate-200 transition-colors"
                  title="Close Tab (Ctrl+W)"
                >
                  <X className="w-3 h-3" />
                </button>
              </div>
            );
          })}
        </div>

        {/* Quick Toolbar for Active Tab */}
        {isHtml && isEmptyOrPlaceholder && (
          <button
            onClick={handleInsertHtmlSkeleton}
            className="flex items-center space-x-1.5 px-2 py-0.5 bg-purple-500/15 hover:bg-purple-500/25 text-purple-300 border border-purple-500/35 rounded text-[11px] transition-colors shrink-0"
            title="Populate with standard HTML5 boilerplate"
          >
            <FileCode2 className="w-3 h-3 text-purple-400" />
            <span>Insert HTML5 Skeleton</span>
          </button>
        )}
      </div>

      {/* Editor / Image Preview / Binary Notice */}
      <div className="flex-1 relative">
        {activeTab.imageUrl ? (
          <div className="h-full w-full bg-[#07060e] flex flex-col items-center justify-center p-6 overflow-auto select-none">
            <img
              src={activeTab.imageUrl}
              alt={activeTab.name}
              className="max-w-full max-h-[75vh] rounded-lg border border-purple-500/40 shadow-2xl object-contain bg-[#0d0a1a]"
            />
            <div className="mt-3 text-xs text-slate-400 font-mono">{activeTab.name}</div>
          </div>
        ) : activeTab.isBinary ? (
          <div className="h-full w-full bg-[#07060e] flex flex-col items-center justify-center p-6 text-center select-none">
            <div className="p-4 rounded-xl border border-[#382b63] bg-[#0d0a1a] max-w-md space-y-2">
              <div className="text-sm font-semibold text-purple-200">{activeTab.name}</div>
              <p className="text-xs text-slate-400">
                Binary file preview is not editable as UTF-8 text.
              </p>
            </div>
          </div>
        ) : (
          <Editor
            height="100%"
            language={language}
            value={activeTab.content}
            theme={themeMode === 'light' ? 'vs' : 'beyond-purple-dark'}
            beforeMount={handleBeforeMount}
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
        )}
      </div>
    </div>
  );
};
