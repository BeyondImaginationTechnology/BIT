import React, { useState, useEffect, useMemo } from 'react';
import { TopBar } from './components/TopBar';
import { FileExplorer } from './components/FileExplorer';
import { CodeEditor } from './components/CodeEditor';
import { AISidebar } from './components/AISidebar';
import { TerminalPanel } from './components/TerminalPanel';
import { StatusBar } from './components/StatusBar';
import { SaveAsModal } from './components/SaveAsModal';
import { FileNode, EditorTab, ContextFile, getLanguageFromPath, HTML5_SKELETON } from './types/workspace';
import {
  pickFolderDialog,
  readDirectoryTree,
  readTextFile,
  writeTextFile,
} from './services/tauriFs';

const EXT_FOR_LANGUAGE: Record<string, string> = {
  typescript: 'ts',
  ts: 'ts',
  tsx: 'tsx',
  javascript: 'js',
  js: 'js',
  jsx: 'jsx',
  php: 'php',
  python: 'py',
  py: 'py',
  rust: 'rs',
  rs: 'rs',
  html: 'html',
  css: 'css',
  json: 'json',
  markdown: 'md',
  md: 'md',
  sql: 'sql',
  yaml: 'yml',
  yml: 'yml',
  shell: 'sh',
  bash: 'sh',
  sh: 'sh',
};

function collectTreeFiles(nodes: FileNode[]): ContextFile[] {
  const result: ContextFile[] = [];
  for (const node of nodes) {
    if (node.isFolder && node.children) {
      result.push(...collectTreeFiles(node.children));
    } else if (!node.isFolder && node.content) {
      result.push({
        path: node.path,
        name: node.name,
        content: node.content,
        language: getLanguageFromPath(node.path),
      });
    }
  }
  return result;
}

function findFirstFile(nodes: FileNode[]): FileNode | null {
  for (const node of nodes) {
    if (!node.isFolder) return node;
    if (node.children) {
      const found = findFirstFile(node.children);
      if (found) return found;
    }
  }
  return null;
}

export const App: React.FC = () => {
  const [currentFolder, setCurrentFolder] = useState<string>('');
  const [fileTree, setFileTree] = useState<FileNode[]>([]);
  const [tabs, setTabs] = useState<EditorTab[]>([]);
  const [activeTabId, setActiveTabId] = useState<string | undefined>(undefined);
  const [isTerminalOpen, setIsTerminalOpen] = useState<boolean>(false);
  const [isAiSidebarOpen, setIsAiSidebarOpen] = useState<boolean>(true);
  const [cursorPos, setCursorPos] = useState({ line: 1, column: 1 });
  const [isSaveAsOpen, setIsSaveAsOpen] = useState<boolean>(false);
  const [pendingTerminalCommand, setPendingTerminalCommand] = useState<{
    id: string;
    command: string;
  } | null>(null);

  useEffect(() => {
    async function initWorkspace() {
      const savedFolder = localStorage.getItem('jaguar_active_workspace_folder');
      if (savedFolder) {
        setCurrentFolder(savedFolder);
        const realTree = await readDirectoryTree(savedFolder);
        setFileTree(realTree && realTree.length > 0 ? realTree : []);
        if (realTree && realTree.length > 0) {
          const firstFile = findFirstFile(realTree);
          if (firstFile) {
            handleOpenFile(firstFile);
          }
        }
      } else {
        setCurrentFolder('');
        setFileTree([]);
        setTabs([]);
        setActiveTabId(undefined);
      }
    }

    initWorkspace();
  }, []);

  const handleOpenFolder = async () => {
    const selectedFolder = await pickFolderDialog();
    if (selectedFolder) {
      await handleOpenFolderPath(selectedFolder);
    }
  };

  const handleOpenFolderPath = async (folderPath: string) => {
    const cleanPath = folderPath.trim();
    if (!cleanPath) return;
    setCurrentFolder(cleanPath);
    localStorage.setItem('jaguar_active_workspace_folder', cleanPath);
    const treeNodes = await readDirectoryTree(cleanPath);
    setFileTree(treeNodes);

    if (treeNodes.length > 0) {
      const firstFile = findFirstFile(treeNodes);
      if (firstFile) {
        handleOpenFile(firstFile);
      }
    }
  };

  const handleRefreshTree = async () => {
    if (currentFolder) {
      const treeNodes = await readDirectoryTree(currentFolder);
      setFileTree(treeNodes);
    }
  };

  const handleNewHtmlSkeleton = async () => {
    const baseFolder = currentFolder;
    const existingHtml = tabs.filter((t) => t.name.toLowerCase().endsWith('.html')).length;
    const fileName = existingHtml === 0 ? 'index.html' : `page-${existingHtml + 1}.html`;
    const fullPath = baseFolder ? `${baseFolder}\\${fileName}` : fileName;

    try {
      if (currentFolder) {
        await writeTextFile(fullPath, HTML5_SKELETON);
      }
    } catch {
      // In-memory tab allowed
    }

    const newNode: FileNode = {
      id: `file-${Date.now()}`,
      name: fileName,
      path: fullPath,
      isFolder: false,
      extension: '.html',
      content: HTML5_SKELETON,
    };

    setFileTree((prev) => [...prev, newNode]);
    const newTab: EditorTab = {
      id: Date.now().toString(),
      path: fullPath,
      name: fileName,
      content: HTML5_SKELETON,
      savedContent: currentFolder ? HTML5_SKELETON : '',
      language: 'html',
      isDirty: !currentFolder,
      cursorLine: 1,
      cursorColumn: 1,
    };

    setTabs((prev) => [...prev, newTab]);
    setActiveTabId(newTab.id);
  };

  const handleOpenFile = async (file: FileNode) => {
    if (file.isFolder) return;

    const existingTab = tabs.find((t) => t.path === file.path);
    if (existingTab) {
      setActiveTabId(existingTab.id);
      return;
    }

    let initialContent = file.content;
    if (initialContent === undefined) {
      try {
        initialContent = await readTextFile(file.path);
      } catch (e) {
        initialContent = `// ${file.name}\n// Could not load content: ${String(e)}`;
      }
    }

    const newTab: EditorTab = {
      id: Date.now().toString(),
      path: file.path,
      name: file.name,
      content: initialContent,
      savedContent: initialContent,
      language: getLanguageFromPath(file.path),
      isDirty: false,
      cursorLine: 1,
      cursorColumn: 1,
    };

    setTabs((prev) => [...prev, newTab]);
    setActiveTabId(newTab.id);
  };

  const handleCreateNewFile = async (fileNameInput?: string, initialTemplate?: string) => {
    const baseFolder = currentFolder;
    const count = tabs.length + 1;
    const cleanName = (fileNameInput || `untitled-${count}.ts`).trim();
    const fullPath = baseFolder ? `${baseFolder}\\${cleanName}` : cleanName;

    const isHtml = cleanName.toLowerCase().endsWith('.html') || cleanName.toLowerCase().endsWith('.htm');
    const initialContent =
      initialTemplate !== undefined
        ? initialTemplate
        : isHtml
        ? HTML5_SKELETON
        : `// ${cleanName} — Created in Beyond-1 Workspace\n`;

    try {
      if (currentFolder) {
        await writeTextFile(fullPath, initialContent);
      }
    } catch {
      // Allow in-memory creation even if disk write fails
    }

    const newNode: FileNode = {
      id: `file-${Date.now()}`,
      name: cleanName,
      path: fullPath,
      isFolder: false,
      extension: `.${cleanName.split('.').pop() || 'ts'}`,
      content: initialContent,
    };

    setFileTree((prev) => [...prev, newNode]);
    const newTab: EditorTab = {
      id: Date.now().toString(),
      path: fullPath,
      name: cleanName,
      content: initialContent,
      savedContent: currentFolder ? initialContent : '',
      language: getLanguageFromPath(fullPath),
      isDirty: !currentFolder,
      cursorLine: 1,
      cursorColumn: 1,
    };
    setTabs((prev) => [...prev, newTab]);
    setActiveTabId(newTab.id);
  };

  const handleApplyCodeToEditor = (code: string) => {
    if (!activeTabId) return;
    const active = tabs.find((t) => t.id === activeTabId);
    if (!active || active.isOverview) {
      handleCreateFileFromCode(code, 'ts');
      return;
    }

    setTabs((prev) =>
      prev.map((tab) => {
        if (tab.id === activeTabId) {
          return {
            ...tab,
            content: code,
            isDirty: code !== tab.savedContent,
          };
        }
        return tab;
      })
    );
  };

  const handleCreateFileFromCode = (code: string, language?: string) => {
    const ext = (language && EXT_FOR_LANGUAGE[language.toLowerCase()]) || 'ts';
    const baseFolder = currentFolder;
    const snippetName = `jaguar-snippet-${tabs.length}.${ext}`;
    const fullPath = baseFolder ? `${baseFolder}\\${snippetName}` : snippetName;

    const newTab: EditorTab = {
      id: `tab-${Date.now()}`,
      path: fullPath,
      name: snippetName,
      content: code,
      savedContent: '',
      language: getLanguageFromPath(fullPath),
      isDirty: true,
      cursorLine: 1,
      cursorColumn: 1,
    };

    setTabs((prev) => [...prev, newTab]);
    setActiveTabId(newTab.id);
  };

  const handleRunCommandInTerminal = (command: string) => {
    setIsTerminalOpen(true);
    const firstLine =
      command
        .split('\n')
        .map((l) => l.trim())
        .find((l) => l && !l.startsWith('#')) || command.trim();
    setPendingTerminalCommand({
      id: Date.now().toString(),
      command: firstLine,
    });
  };

  const handleSelectTab = (tabId: string) => {
    setActiveTabId(tabId);
  };

  const handleCloseTab = (tabId: string) => {
    setTabs((prev) => {
      const filtered = prev.filter((t) => t.id !== tabId);
      if (activeTabId === tabId) {
        setActiveTabId(filtered[filtered.length - 1]?.id);
      }
      return filtered;
    });
  };

  const handleChangeContent = (newContent: string) => {
    if (!activeTabId) return;
    setTabs((prev) =>
      prev.map((tab) => {
        if (tab.id === activeTabId) {
          const isDirty = newContent !== tab.savedContent;
          return { ...tab, content: newContent, isDirty };
        }
        return tab;
      })
    );
  };

  const handleSaveCurrentFile = async () => {
    if (!activeTabId) return;

    const activeTab = tabs.find((t) => t.id === activeTabId);
    if (!activeTab || activeTab.isOverview) return;

    try {
      await writeTextFile(activeTab.path, activeTab.content);
      setTabs((prev) =>
        prev.map((tab) => {
          if (tab.id === activeTabId) {
            updateFileContentInTree(fileTree, tab.path, tab.content);
            return { ...tab, savedContent: tab.content, isDirty: false };
          }
          return tab;
        })
      );
    } catch (e) {
      console.error('Failed to save file:', e);
    }
  };

  const updateFileContentInTree = (nodes: FileNode[], path: string, newContent: string): boolean => {
    for (const node of nodes) {
      if (!node.isFolder && node.path === path) {
        node.content = newContent;
        return true;
      }
      if (node.isFolder && node.children) {
        if (updateFileContentInTree(node.children, path, newContent)) return true;
      }
    }
    return false;
  };

  const handleSaveAsCurrentFile = () => {
    if (!activeTabId) return;
    const activeTab = tabs.find((t) => t.id === activeTabId);
    if (activeTab?.isOverview) return;
    setIsSaveAsOpen(true);
  };

  const getAllExistingPaths = (nodes: FileNode[]): string[] => {
    let paths: string[] = [];
    for (const node of nodes) {
      if (!node.isFolder) paths.push(node.path);
      if (node.isFolder && node.children) {
        paths = paths.concat(getAllExistingPaths(node.children));
      }
    }
    return paths;
  };

  const handleConfirmSaveAs = async (newPath: string) => {
    if (!activeTabId) return;

    const activeTab = tabs.find((t) => t.id === activeTabId);
    if (!activeTab || activeTab.isOverview) return;

    const fileName = newPath.substring(newPath.lastIndexOf('\\') + 1) || 'new-file.txt';

    try {
      await writeTextFile(newPath, activeTab.content);
    } catch (e) {
      console.error('Save As error:', e);
    }

    setTabs((prev) =>
      prev.map((tab) => {
        if (tab.id === activeTabId) {
          return {
            ...tab,
            path: newPath,
            name: fileName,
            savedContent: tab.content,
            language: getLanguageFromPath(newPath),
            isDirty: false,
          };
        }
        return tab;
      })
    );

    const newFileNode: FileNode = {
      id: Date.now().toString(),
      name: fileName,
      path: newPath,
      isFolder: false,
      extension: `.${fileName.split('.').pop() || ''}`,
      content: activeTab.content,
    };

    setFileTree((prev) => [...prev, newFileNode]);
    setIsSaveAsOpen(false);
  };

  // Global Keyboard Shortcuts
  useEffect(() => {
    const handleKeyDown = (e: KeyboardEvent) => {
      const isCtrl = e.ctrlKey || e.metaKey;

      if (isCtrl && e.shiftKey && e.key.toLowerCase() === 's') {
        e.preventDefault();
        handleSaveAsCurrentFile();
      } else if (isCtrl && e.key.toLowerCase() === 's') {
        e.preventDefault();
        handleSaveCurrentFile();
      } else if (isCtrl && e.key.toLowerCase() === 'n') {
        e.preventDefault();
        handleCreateNewFile();
      } else if (isCtrl && e.key.toLowerCase() === 'w') {
        e.preventDefault();
        if (activeTabId && tabs.length > 1) handleCloseTab(activeTabId);
      } else if (isCtrl && e.key.toLowerCase() === 'o') {
        e.preventDefault();
        handleOpenFolder();
      }
    };

    window.addEventListener('keydown', handleKeyDown);
    return () => window.removeEventListener('keydown', handleKeyDown);
  }, [activeTabId, fileTree, tabs, currentFolder]);

  const activeTab = tabs.find((t) => t.id === activeTabId);

  const availableFiles = useMemo<ContextFile[]>(() => {
    const map = new Map<string, ContextFile>();
    for (const tab of tabs) {
      if (!tab.isOverview && tab.content) {
        map.set(tab.path, {
          path: tab.path,
          name: tab.name,
          content: tab.content,
          language: tab.language,
        });
      }
    }
    for (const treeFile of collectTreeFiles(fileTree)) {
      if (!map.has(treeFile.path)) {
        map.set(treeFile.path, treeFile);
      }
    }
    return Array.from(map.values());
  }, [tabs, fileTree]);

  return (
    <div className="h-screen w-screen flex flex-col bg-[#07060e] text-[#e2e8f0] overflow-hidden font-sans select-none">
      {/* Top Bar */}
      <TopBar
        currentFolder={currentFolder}
        onOpenFolder={handleOpenFolder}
        onNewFile={() => handleCreateNewFile()}
        onNewHtmlSkeleton={handleNewHtmlSkeleton}
        onSaveCurrentFile={handleSaveCurrentFile}
        onSaveAsCurrentFile={handleSaveAsCurrentFile}
        hasActiveFile={!!activeTab}
        isDirty={!!activeTab?.isDirty}
        isTerminalOpen={isTerminalOpen}
        onToggleTerminal={() => setIsTerminalOpen(!isTerminalOpen)}
        isAiSidebarOpen={isAiSidebarOpen}
        onToggleAiSidebar={() => setIsAiSidebarOpen(!isAiSidebarOpen)}
      />

      {/* Main Workspace Area */}
      <div className="flex-1 flex min-h-0 overflow-hidden relative">
        <FileExplorer
          tree={fileTree}
          activeFilePath={activeTab?.path}
          onSelectFile={handleOpenFile}
          onOpenFolder={handleOpenFolder}
          onOpenFolderPath={handleOpenFolderPath}
          onRefreshTree={handleRefreshTree}
          onCreateNewFile={(name) => handleCreateNewFile(name)}
        />

        <div className="flex-1 flex flex-col min-w-0 h-full overflow-hidden">
          <CodeEditor
            tabs={tabs}
            activeTabId={activeTabId}
            onSelectTab={handleSelectTab}
            onCloseTab={handleCloseTab}
            onChangeContent={handleChangeContent}
            onCursorChange={(line, col) => setCursorPos({ line, column: col })}
            onOpenFolder={handleOpenFolder}
            onNewFile={() => handleCreateNewFile()}
            onNewHtmlSkeleton={handleNewHtmlSkeleton}
          />

          <TerminalPanel
            workingDir={currentFolder}
            isOpen={isTerminalOpen}
            onToggle={() => setIsTerminalOpen(!isTerminalOpen)}
            pendingCommand={pendingTerminalCommand}
            onCommandConsumed={() => setPendingTerminalCommand(null)}
          />
        </div>

        <AISidebar
          currentFolder={currentFolder}
          fileTree={fileTree}
          activeFileName={activeTab?.isOverview ? undefined : activeTab?.name}
          activeFileContent={activeTab?.isOverview ? undefined : activeTab?.content}
          availableFiles={availableFiles}
          onApplyCodeToEditor={handleApplyCodeToEditor}
          onCreateFileFromCode={handleCreateFileFromCode}
          onRunCommandInTerminal={handleRunCommandInTerminal}
          isOpen={isAiSidebarOpen}
          onClose={() => setIsAiSidebarOpen(false)}
        />
      </div>

      {/* Status Bar */}
      <StatusBar
        currentFolder={currentFolder}
        activeFilePath={activeTab?.isOverview ? undefined : activeTab?.path}
        activeFileLanguage={activeTab?.isOverview ? undefined : activeTab?.language}
        cursorLine={cursorPos.line}
        cursorColumn={cursorPos.column}
      />

      {/* Save As Modal */}
      {activeTab && !activeTab.isOverview && (
        <SaveAsModal
          isOpen={isSaveAsOpen}
          defaultPath={activeTab.path}
          defaultFileName={activeTab.name}
          existingFiles={getAllExistingPaths(fileTree)}
          onSave={handleConfirmSaveAs}
          onCancel={() => setIsSaveAsOpen(false)}
        />
      )}
    </div>
  );
};

