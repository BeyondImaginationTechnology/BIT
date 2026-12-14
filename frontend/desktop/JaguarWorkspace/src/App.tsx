import React, { useState, useEffect, useMemo } from 'react';
import { TopBar } from './components/TopBar';
import { FileExplorer } from './components/FileExplorer';
import { CodeEditor } from './components/CodeEditor';
import { AISidebar } from './components/AISidebar';
import { TerminalPanel } from './components/TerminalPanel';
import { StatusBar } from './components/StatusBar';
import { SaveAsModal } from './components/SaveAsModal';
import { DiffApplyModal } from './components/DiffApplyModal';
import { prepareEditorPatch } from './services/editorPatch';
import { TestServerModal, TestServerConfig } from './components/TestServerModal';
import { AdminAuthModal } from './components/AdminAuthModal';
import {
  BeyondBrowserPanel,
  BeyondBrowserCommand,
  BeyondBrowserState,
} from './components/BeyondBrowserPanel';
import {
  BeyondAdminUser,
  getSavedBeyondAdminAuth,
  refreshBeyondAdminKeys,
  signInBeyondAdmin,
  signOutBeyondAdmin,
} from './services/beyondAdminAuthService';
import {
  FileNode,
  EditorTab,
  ContextFile,
  GitHubRepoSource,
  getLanguageFromPath,
  HTML5_SKELETON,
} from './types/workspace';
import {
  pickFolderDialog,
  readDirectoryTree,
  readTextFile,
  readFileDataUrl,
  writeTextFile,
  createFolder,
  renamePath,
  deletePath,
  openInBrowser,
  startPhpServer,
  stopPhpServer,
  getPhpServerStatus,
} from './services/tauriFs';
import {
  parseGitHubRepoInput,
  fetchGitHubRepoDetails,
  fetchGitHubBranches,
  fetchGitHubTree,
  fetchGitHubFileContent,
  commitGitHubFile,
} from './services/githubService';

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

const IMAGE_FILE_RE = /\.(png|jpe?g|webp|gif|svg|ico|bmp)$/i;
const BINARY_FILE_RE = /\.(zip|gz|tar|7z|rar|exe|dll|so|dylib|sqlite|sqlite3|db|mp3|mp4|wav|m4a|ogg|webm|woff2?|ttf|otf|eot|pdf|bin|dat|lockb)$/i;

function findFirstFile(nodes: FileNode[]): FileNode | null {
  const flat: FileNode[] = [];
  const walk = (list: FileNode[]) => {
    for (const node of list) {
      if (!node.isFolder) {
        flat.push(node);
      } else if (node.children) {
        walk(node.children);
      }
    }
  };
  walk(nodes);
  if (flat.length === 0) return null;

  const preferredNames = ['index.php', 'index.html', 'readme.md', 'package.json', 'app.tsx', 'main.ts'];
  for (const target of preferredNames) {
    const match = flat.find((f) => f.name.toLowerCase() === target);
    if (match) return match;
  }
  const firstCodeFile = flat.find((f) => !IMAGE_FILE_RE.test(f.name) && !BINARY_FILE_RE.test(f.name));
  return firstCodeFile || flat[0];
}

export const App: React.FC = () => {
  const [currentFolder, setCurrentFolder] = useState<string>('');
  const [fileTree, setFileTree] = useState<FileNode[]>([]);
  const [tabs, setTabs] = useState<EditorTab[]>([]);
  const [activeTabId, setActiveTabId] = useState<string | undefined>(undefined);
  const [isTerminalOpen, setIsTerminalOpen] = useState<boolean>(false);
  const [isExplorerOpen, setIsExplorerOpen] = useState<boolean>(true);
  const [isRightBrowserOpen, setIsRightBrowserOpen] = useState<boolean>(false);
  const [availableUpdate, setAvailableUpdate] = useState<{ version: string; url: string; notes?: string } | null>(null);
  const CURRENT_APP_VERSION = '1.0.6';

  const compareSemver = (a: string, b: string): number => {
    const pa = a.split('.').map((n) => parseInt(n, 10) || 0);
    const pb = b.split('.').map((n) => parseInt(n, 10) || 0);
    for (let i = 0; i < Math.max(pa.length, pb.length); i++) {
      const diff = (pa[i] || 0) - (pb[i] || 0);
      if (diff !== 0) return diff;
    }
    return 0;
  };

  const checkForUpdates = async (manual: boolean = false) => {
    try {
      const res = await fetch(
        `https://beyondimagination.co.technology/releases/jaguar-workspace/latest.json?t=${Date.now()}`,
        { cache: 'no-store' }
      );
      if (!res.ok) return;
      const data = await res.json();
      if (data?.version && data?.url && compareSemver(String(data.version), CURRENT_APP_VERSION) > 0) {
        setAvailableUpdate({ version: String(data.version), url: String(data.url), notes: data.notes });
      } else if (manual) {
        window.alert(`You are on the latest version (v${CURRENT_APP_VERSION}).`);
      }
    } catch {
      if (manual) window.alert('Unable to check for updates right now.');
    }
  };

  useEffect(() => {
    checkForUpdates(false);
  }, []);
  const [themeMode, setThemeMode] = useState<'dark' | 'light' | 'emerald' | 'ocean' | 'sunset' | 'winter'>(() => {
    try {
      const saved = localStorage.getItem('jaguar_workspace_theme');
      if (saved === 'dark' || saved === 'light' || saved === 'emerald' || saved === 'ocean' || saved === 'sunset' || saved === 'winter') return saved;
      return 'light';
    } catch {
      return 'light';
    }
  });
  useEffect(() => {
    document.documentElement.setAttribute('data-workspace-theme', themeMode);
    try {
      localStorage.setItem('jaguar_workspace_theme', themeMode);
    } catch {}
  }, [themeMode]);
  const [isAiSidebarOpen, setIsAiSidebarOpen] = useState<boolean>(true);
  const [appViewMode, setAppViewMode] = useState<'workspace' | 'chat' | 'browser'>('workspace');
  const [browserRequestedUrl, setBrowserRequestedUrl] = useState<string | null>(null);
  const [browserState, setBrowserState] = useState<BeyondBrowserState | null>(null);
  const [pendingBrowserCommand, setPendingBrowserCommand] = useState<BeyondBrowserCommand | null>(null);

  const handleRunBrowserAction = (cmd: Omit<BeyondBrowserCommand, 'id'>) => {
    setAppViewMode('browser');
    setPendingBrowserCommand({
      ...cmd,
      id: `bcmd-${Date.now()}-${Math.random().toString(36).slice(2, 6)}`,
    });
  };
  const [cursorPos, setCursorPos] = useState({ line: 1, column: 1 });
  const [isSaveAsOpen, setIsSaveAsOpen] = useState<boolean>(false);
  const [isTestServerOpen, setIsTestServerOpen] = useState<boolean>(false);
  const [testServerRunningUrl, setTestServerRunningUrl] = useState<string | null>(null);
  const [testServerError, setTestServerError] = useState<string | null>(null);
  const [isTestServerBusy, setIsTestServerBusy] = useState<boolean>(false);
  const [testServerConfig, setTestServerConfig] = useState<TestServerConfig>(() => {
    try {
      const saved = localStorage.getItem('jaguar_test_server_config');
      if (saved) return JSON.parse(saved) as TestServerConfig;
    } catch {
      // ignore
    }
    return {
      mode: 'php',
      docRoot: 'C:\\Users\\Greg\\Documents\\BIT\\frontend\\web',
      port: 8080,
      externalUrl: 'http://localhost:8080',
      useOfflineSqlite: true,
      sqlitePath: 'C:\\Users\\Greg\\Documents\\BIT\\backend\\db\\beyond-os-local.sqlite',
    };
  });
  const [workspaceSource, setWorkspaceSource] = useState<'local' | 'github'>(() =>
    localStorage.getItem('jaguar_workspace_source') === 'local' ? 'local' : 'github'
  );
  const [githubRepo, setGithubRepo] = useState<GitHubRepoSource | null>(null);
  const [githubToken, setGithubToken] = useState<string>(
    () => localStorage.getItem('jaguar_github_token') || ''
  );
  const [isLoadingTree, setIsLoadingTree] = useState<boolean>(false);
  const [treeError, setTreeError] = useState<string | null>(null);
  const [pendingDiffApply, setPendingDiffApply] = useState<{
    tabId: string;
    fileName: string;
    originalContent: string;
    proposedContent: string;
  } | null>(null);
  const [pendingTerminalCommand, setPendingTerminalCommand] = useState<{
    id: string;
    command: string;
  } | null>(null);

  const [adminUser, setAdminUser] = useState<BeyondAdminUser | null>(
    () => getSavedBeyondAdminAuth().user
  );
  const [isAdminAuthOpen, setIsAdminAuthOpen] = useState(false);
  const [isAdminAuthBusy, setIsAdminAuthBusy] = useState(false);
  const [adminAuthError, setAdminAuthError] = useState<string | null>(null);
  const [adminSyncMessage, setAdminSyncMessage] = useState<string | null>(null);

  useEffect(() => {
    const { token } = getSavedBeyondAdminAuth();
    if (!token) return;
    refreshBeyondAdminKeys()
      .then((res) => {
        if (res?.user) {
          setAdminUser(res.user);
        } else {
          setAdminUser(null);
        }
      })
      .catch(() => {});
  }, []);

  useEffect(() => {
    if (workspaceSource === 'github' && !githubRepo && !isLoadingTree) {
      const savedRepo = localStorage.getItem('jaguar_github_repo') || 'BeyondImaginationTechnology/BIT';
      loadGitHubTreeInternal(savedRepo);
    }
  }, []);

  const handleAdminSignIn = async (email: string, password: string) => {
    setIsAdminAuthBusy(true);
    setAdminAuthError(null);
    setAdminSyncMessage(null);
    try {
      const { user, isAdmin } = await signInBeyondAdmin(email, password);
      setAdminUser(user);
      setAdminSyncMessage(
        isAdmin ? 'Admin profile detected — workspace keys loaded.' : 'Signed in with Beyond ID.'
      );
    } catch (err: any) {
      setAdminAuthError(err?.message || 'Unable to sign in.');
    } finally {
      setIsAdminAuthBusy(false);
    }
  };

  const handleAdminSyncKeys = async () => {
    setIsAdminAuthBusy(true);
    setAdminAuthError(null);
    setAdminSyncMessage(null);
    try {
      const res = await refreshBeyondAdminKeys();
      if (res?.user) {
        setAdminUser(res.user);
        setAdminSyncMessage(
          res.isAdmin ? 'Admin keys refreshed from live.php.' : 'Beyond ID session verified.'
        );
      } else {
        setAdminUser(null);
        setAdminAuthError('Session expired. Please sign in again.');
      }
    } catch (err: any) {
      setAdminAuthError(err?.message || 'Unable to sync keys.');
    } finally {
      setIsAdminAuthBusy(false);
    }
  };

  const handleAdminSignOut = () => {
    signOutBeyondAdmin();
    setAdminUser(null);
    setAdminAuthError(null);
    setAdminSyncMessage(null);
    setIsAdminAuthOpen(false);
  };

  const loadGitHubTreeInternal = async (
    repoInput: string,
    branchOverride?: string,
    tokenOverride?: string
  ) => {
    const parsed = parseGitHubRepoInput(repoInput);
    if (!parsed) {
      setTreeError('Enter a valid GitHub repo (e.g. owner/repo or https://github.com/owner/repo).');
      return;
    }
    const token = tokenOverride !== undefined ? tokenOverride : githubToken;
    setIsLoadingTree(true);
    setTreeError(null);
    try {
      const [details, branches] = await Promise.all([
        fetchGitHubRepoDetails(parsed.owner, parsed.repo, token),
        fetchGitHubBranches(parsed.owner, parsed.repo, token).catch(() => ['main']),
      ]);
      const targetBranch = branchOverride || parsed.branch || details.defaultBranch || branches[0] || 'main';
      const branchList = branches.includes(targetBranch) ? branches : [targetBranch, ...branches];
      const { tree, truncated } = await fetchGitHubTree(parsed.owner, parsed.repo, targetBranch, token);

      setWorkspaceSource('github');
      localStorage.setItem('jaguar_workspace_source', 'github');
      localStorage.setItem('jaguar_github_repo', `${parsed.owner}/${parsed.repo}`);
      localStorage.setItem('jaguar_github_branch', targetBranch);

      setGithubRepo({
        owner: parsed.owner,
        repo: parsed.repo,
        branch: targetBranch,
        branches: branchList,
      });
      setCurrentFolder(`github://${parsed.owner}/${parsed.repo}@${targetBranch}`);
      setFileTree(tree);
      if (truncated) {
        setTreeError('Repository tree was truncated by GitHub API (>100k entries).');
      }
    } catch (e) {
      setTreeError(e instanceof Error ? e.message : String(e));
    } finally {
      setIsLoadingTree(false);
    }
  };

  useEffect(() => {
    async function initWorkspace() {
      const savedSource = localStorage.getItem('jaguar_workspace_source');
      const savedRepo = localStorage.getItem('jaguar_github_repo');
      const savedBranch = localStorage.getItem('jaguar_github_branch') || undefined;

      if (savedSource === 'github' && savedRepo) {
        await loadGitHubTreeInternal(savedRepo, savedBranch);
        return;
      }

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
    getPhpServerStatus().then(setTestServerRunningUrl).catch(() => {});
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
    setWorkspaceSource('local');
    setTreeError(null);
    localStorage.setItem('jaguar_workspace_source', 'local');
    setCurrentFolder(cleanPath);
    localStorage.setItem('jaguar_active_workspace_folder', cleanPath);
    setIsLoadingTree(true);
    try {
      const treeNodes = await readDirectoryTree(cleanPath);
      setFileTree(treeNodes);

      if (treeNodes.length > 0) {
        const firstFile = findFirstFile(treeNodes);
        if (firstFile) {
          handleOpenFile(firstFile);
        }
      }
    } finally {
      setIsLoadingTree(false);
    }
  };

  const handleSwitchWorkspaceSource = async (source: 'local' | 'github') => {
    setWorkspaceSource(source);
    setTreeError(null);
    localStorage.setItem('jaguar_workspace_source', source);
    if (source === 'local') {
      const savedFolder = localStorage.getItem('jaguar_active_workspace_folder') || '';
      setCurrentFolder(savedFolder);
      if (savedFolder) {
        setIsLoadingTree(true);
        try {
          const treeNodes = await readDirectoryTree(savedFolder);
          setFileTree(treeNodes);
        } finally {
          setIsLoadingTree(false);
        }
      } else {
        setFileTree([]);
      }
    } else {
      const savedRepo =
        githubRepo ? `${githubRepo.owner}/${githubRepo.repo}` : localStorage.getItem('jaguar_github_repo') || '';
      const savedBranch = githubRepo?.branch || localStorage.getItem('jaguar_github_branch') || undefined;
      if (savedRepo) {
        await loadGitHubTreeInternal(savedRepo, savedBranch);
      } else {
        setFileTree([]);
        setCurrentFolder('');
      }
    }
  };

  const handleUpdateGitHubToken = (token: string) => {
    setGithubToken(token);
    localStorage.setItem('jaguar_github_token', token);
  };

  const handleRefreshTree = async () => {
    if (workspaceSource === 'github' && githubRepo) {
      await loadGitHubTreeInternal(`${githubRepo.owner}/${githubRepo.repo}`, githubRepo.branch);
      return;
    }
    if (currentFolder && !currentFolder.startsWith('github://')) {
      setIsLoadingTree(true);
      try {
        const treeNodes = await readDirectoryTree(currentFolder);
        setFileTree(treeNodes);
      } finally {
        setIsLoadingTree(false);
      }
    }
  };

  const handleRenameNode = async (node: FileNode, newName: string) => {
    if (node.github) return;
    const sep = node.path.includes('/') && !node.path.includes('\\') ? '/' : '\\';
    const lastSep = Math.max(node.path.lastIndexOf('\\'), node.path.lastIndexOf('/'));
    const parentDir = lastSep >= 0 ? node.path.slice(0, lastSep) : '';
    const newPath = parentDir ? `${parentDir}${sep}${newName}` : newName;

    try {
      await renamePath(node.path, newPath);
      setTabs((prev) =>
        prev.map((tab) => {
          if (tab.path === node.path) {
            return {
              ...tab,
              path: newPath,
              name: newName,
              language: getLanguageFromPath(newPath),
            };
          }
          if (node.isFolder && (tab.path.startsWith(node.path + '\\') || tab.path.startsWith(node.path + '/'))) {
            const updatedPath = newPath + tab.path.slice(node.path.length);
            return {
              ...tab,
              path: updatedPath,
              language: getLanguageFromPath(updatedPath),
            };
          }
          return tab;
        })
      );
      await handleRefreshTree();
    } catch (e) {
      setTreeError(e instanceof Error ? e.message : String(e));
    }
  };

  const handleDeleteNode = async (node: FileNode) => {
    if (node.github) return;
    const confirmed = window.confirm(
      `Delete ${node.isFolder ? 'folder' : 'file'} "${node.name}"?`
    );
    if (!confirmed) return;

    try {
      await deletePath(node.path);
      setTabs((prev) => {
        const filtered = prev.filter(
          (t) =>
            t.path !== node.path &&
            !(node.isFolder && (t.path.startsWith(node.path + '\\') || t.path.startsWith(node.path + '/')))
        );
        if (activeTabId && !filtered.some((t) => t.id === activeTabId)) {
          setActiveTabId(filtered[filtered.length - 1]?.id);
        }
        return filtered;
      });
      await handleRefreshTree();
    } catch (e) {
      setTreeError(e instanceof Error ? e.message : String(e));
    }
  };

  const handleCreateNewFolder = async (folderName: string, parentDir?: string) => {
    const baseDir = parentDir || currentFolder;
    if (!baseDir || baseDir.startsWith('github://')) return;
    const sep = baseDir.includes('/') && !baseDir.includes('\\') ? '/' : '\\';
    const fullPath = `${baseDir.replace(/[\\/]+$/, '')}${sep}${folderName.trim()}`;
    try {
      await createFolder(fullPath);
      await handleRefreshTree();
    } catch (e) {
      setTreeError(e instanceof Error ? e.message : String(e));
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

    if (IMAGE_FILE_RE.test(file.name)) {
      let imageUrl = '';
      if (file.github) {
        imageUrl = `https://raw.githubusercontent.com/${file.github.owner}/${file.github.repo}/${file.github.branch}/${file.github.filePath}`;
      } else {
        try {
          imageUrl = await readFileDataUrl(file.path);
        } catch (e) {
          setTreeError(e instanceof Error ? e.message : String(e));
        }
      }
      const imgTab: EditorTab = {
        id: Date.now().toString(),
        path: file.path,
        name: file.name,
        content: '',
        savedContent: '',
        language: 'plaintext',
        isDirty: false,
        cursorLine: 1,
        cursorColumn: 1,
        imageUrl: imageUrl || undefined,
        isBinary: !imageUrl,
        github: file.github,
      };
      setTabs((prev) => [...prev, imgTab]);
      setActiveTabId(imgTab.id);
      return;
    }

    if (BINARY_FILE_RE.test(file.name)) {
      const binTab: EditorTab = {
        id: Date.now().toString(),
        path: file.path,
        name: file.name,
        content: '',
        savedContent: '',
        language: 'plaintext',
        isDirty: false,
        cursorLine: 1,
        cursorColumn: 1,
        isBinary: true,
        github: file.github,
      };
      setTabs((prev) => [...prev, binTab]);
      setActiveTabId(binTab.id);
      return;
    }

    let initialContent = file.content;
    let resolvedSha = file.github?.sha;
    if (initialContent === undefined) {
      try {
        if (file.github) {
          const remote = await fetchGitHubFileContent(
            file.github.owner,
            file.github.repo,
            file.github.branch,
            file.github.filePath,
            githubToken
          );
          initialContent = remote.content;
          resolvedSha = remote.sha || resolvedSha;
        } else {
          initialContent = await readTextFile(file.path);
        }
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
      github: file.github ? { ...file.github, sha: resolvedSha } : undefined,
    };

    setTabs((prev) => [...prev, newTab]);
    setActiveTabId(newTab.id);
  };

  const handleCreateNewFile = async (fileNameInput?: string, initialTemplate?: string, parentDir?: string) => {
    const baseFolder = parentDir || currentFolder;
    const count = tabs.length + 1;
    const cleanName = (fileNameInput || `untitled-${count}.ts`).trim();
    const sep = baseFolder && baseFolder.includes('/') && !baseFolder.includes('\\') ? '/' : '\\';
    const fullPath = baseFolder ? `${baseFolder.replace(/[\\/]+$/, '')}${sep}${cleanName}` : cleanName;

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

  const handleApplyCodeToEditor = (code: string, language: string): string | null => {
    const active = tabs.find((t) => t.id === activeTabId);
    if (!active || active.isOverview) {
      return 'Open the file you want to edit first.';
    }

    try {
      const proposedContent = prepareEditorPatch(active.content, code, language, active.name, active.language);
      setPendingDiffApply({
        tabId: active.id,
        fileName: active.name,
        originalContent: active.content,
        proposedContent,
      });
      return null;
    } catch (error) {
      return error instanceof Error ? error.message : 'The patch could not be prepared.';
    }
  };

  const handleConfirmDiffApply = () => {
    if (!pendingDiffApply) return;
    const { tabId, fileName, originalContent, proposedContent } = pendingDiffApply;
    setTabs((prev) =>
      prev.map((tab) => {
        if (tab.id === tabId && tab.name === fileName && tab.content === originalContent) {
          return {
            ...tab,
            content: proposedContent,
            isDirty: proposedContent !== tab.savedContent,
          };
        }
        return tab;
      })
    );
    setPendingDiffApply(null);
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
    const target = tabs.find((t) => t.id === tabId);
    if (target?.isDirty) {
      const ok = window.confirm(`"${target.name}" has unsaved changes. Close without saving?`);
      if (!ok) return;
    }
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
      if (activeTab.github) {
        if (!githubToken.trim()) {
          setTreeError('Add a GitHub Personal Access Token (PAT) in the GitHub Tree panel to commit changes.');
          return;
        }
        const commitMsg =
          window.prompt(
            `Commit message for ${activeTab.github.filePath} (${activeTab.github.branch}):`,
            `Update ${activeTab.name} via Beyond-1 Workspace`
          ) ?? '';
        if (!commitMsg.trim()) return;
        const result = await commitGitHubFile(
          activeTab.github.owner,
          activeTab.github.repo,
          activeTab.github.branch,
          activeTab.github.filePath,
          activeTab.content,
          commitMsg,
          activeTab.github.sha,
          githubToken
        );
        setTabs((prev) =>
          prev.map((tab) =>
            tab.id === activeTabId
              ? {
                  ...tab,
                  savedContent: tab.content,
                  isDirty: false,
                  github: tab.github ? { ...tab.github, sha: result.sha || tab.github.sha } : undefined,
                }
              : tab
          )
        );
        return;
      }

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
      setTreeError(e instanceof Error ? e.message : String(e));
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

  const handleUpdateTestServerConfig = (next: TestServerConfig) => {
    setTestServerConfig(next);
    try {
      localStorage.setItem('jaguar_test_server_config', JSON.stringify(next));
    } catch {
      // ignore
    }
  };

  const handleStartTestServer = async (): Promise<string | null> => {
    setIsTestServerBusy(true);
    setTestServerError(null);
    try {
      const url = await startPhpServer(
        testServerConfig.docRoot,
        testServerConfig.port,
        testServerConfig.useOfflineSqlite ? testServerConfig.sqlitePath : undefined
      );
      setTestServerRunningUrl(url);
      return url;
    } catch (e) {
      setTestServerError(e instanceof Error ? e.message : String(e));
      return null;
    } finally {
      setIsTestServerBusy(false);
    }
  };

  const handleStopTestServer = async () => {
    setIsTestServerBusy(true);
    setTestServerError(null);
    try {
      await stopPhpServer();
      setTestServerRunningUrl(null);
    } catch (e) {
      setTestServerError(e instanceof Error ? e.message : String(e));
    } finally {
      setIsTestServerBusy(false);
    }
  };

  const buildPreviewUrl = (baseUrl: string, filePath?: string): string => {
    const cleanBase = baseUrl.replace(/\/+$/, '');
    if (!filePath) return cleanBase + '/';
    const normDocRoot = testServerConfig.docRoot.replace(/[\\/]+$/, '').replace(/\\/g, '/').toLowerCase();
    const normFile = filePath.replace(/\\/g, '/');
    if (normDocRoot && normFile.toLowerCase().startsWith(normDocRoot + '/')) {
      const rel = normFile.slice(normDocRoot.length + 1);
      return `${cleanBase}/${rel}`;
    }
    return '';
  };

  const handlePreviewInBrowser = async () => {
    if (activeTab?.github) {
      await openInBrowser(
        `https://github.com/${activeTab.github.owner}/${activeTab.github.repo}/blob/${activeTab.github.branch}/${activeTab.github.filePath}`
      );
      return;
    }
    if (activeTab && !activeTab.isOverview && activeTab.isDirty && activeTab.path) {
      await handleSaveCurrentFile();
    }

    const activePath = activeTab && !activeTab.isOverview ? activeTab.path : undefined;

    // If testing server is active (or active file is .php inside docRoot), serve over HTTP
    const isPhpFile = Boolean(activePath && activePath.toLowerCase().endsWith('.php'));
    let activeBaseUrl =
      testServerConfig.mode === 'external' ? testServerConfig.externalUrl : testServerRunningUrl;

    if (!activeBaseUrl && isPhpFile && testServerConfig.mode === 'php') {
      activeBaseUrl = await handleStartTestServer();
    }

    if (activeBaseUrl) {
      const mapped = buildPreviewUrl(activeBaseUrl, activePath);
      if (mapped) {
        setBrowserRequestedUrl(mapped);
        setAppViewMode('browser');
        return;
      }
      if (!activePath) {
        setBrowserRequestedUrl(activeBaseUrl);
        setAppViewMode('browser');
        return;
      }
    }

    if (activePath) {
      await openInBrowser(activePath);
    }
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
        if (activeTabId) handleCloseTab(activeTabId);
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
        appViewMode={appViewMode}
        onChangeViewMode={(mode) => {
          setAppViewMode(mode);
          if (mode === 'chat') {
            setIsAiSidebarOpen(true);
          }
        }}
        onOpenFolder={handleOpenFolder}
        onNewFile={() => handleCreateNewFile()}
        onNewHtmlSkeleton={handleNewHtmlSkeleton}
        onSaveCurrentFile={handleSaveCurrentFile}
        onSaveAsCurrentFile={handleSaveAsCurrentFile}
        onPreviewInBrowser={handlePreviewInBrowser}
        canPreview={Boolean(activeTab && !activeTab.isOverview && activeTab.path)}
        testServerUrl={testServerConfig.mode === 'external' ? testServerConfig.externalUrl : testServerRunningUrl}
        onOpenTestServer={() => setIsTestServerOpen(true)}
        hasActiveFile={!!activeTab}
        isDirty={!!activeTab?.isDirty}
        isTerminalOpen={isTerminalOpen}
        onToggleTerminal={() => setIsTerminalOpen(!isTerminalOpen)}
        isExplorerOpen={isExplorerOpen}
        onToggleExplorer={() => setIsExplorerOpen(!isExplorerOpen)}
        themeMode={themeMode}
        onChangeTheme={setThemeMode}
        availableUpdate={availableUpdate}
        onCheckForUpdates={() => checkForUpdates(true)}
        isAiSidebarOpen={appViewMode === 'chat' ? isRightBrowserOpen : isAiSidebarOpen}
        onToggleAiSidebar={() => {
          if (appViewMode === 'chat') {
            setIsRightBrowserOpen((v) => !v);
          } else {
            setIsAiSidebarOpen((v) => !v);
          }
        }}
        adminUser={adminUser}
        onOpenAdminAuth={() => {
          setAdminAuthError(null);
          setAdminSyncMessage(null);
          setIsAdminAuthOpen(true);
        }}
      />

      {/* Main Workspace Area */}
      <div className="flex-1 flex min-h-0 overflow-hidden relative">
        {isExplorerOpen && (
          <FileExplorer
            tree={fileTree}
            activeFilePath={activeTab?.path}
            workspaceSource={workspaceSource}
            githubRepo={githubRepo}
            githubToken={githubToken}
            isLoadingTree={isLoadingTree}
            treeError={treeError}
            onSelectFile={(node) => {
              handleOpenFile(node);
              if (appViewMode === 'browser') setAppViewMode('workspace');
            }}
            onOpenFolder={handleOpenFolder}
            onOpenFolderPath={handleOpenFolderPath}
            onSwitchWorkspaceSource={handleSwitchWorkspaceSource}
            onLoadGitHubRepo={(repoInput, branch) => loadGitHubTreeInternal(repoInput, branch)}
            onChangeGitHubBranch={(branch) => {
              if (githubRepo) {
                loadGitHubTreeInternal(`${githubRepo.owner}/${githubRepo.repo}`, branch);
              }
            }}
            onUpdateGitHubToken={handleUpdateGitHubToken}
            onRefreshTree={handleRefreshTree}
            onCreateNewFile={(name, parentDir) => handleCreateNewFile(name, undefined, parentDir)}
            onCreateNewFolder={handleCreateNewFolder}
            onRenameNode={handleRenameNode}
            onDeleteNode={handleDeleteNode}
          />
        )}
        {isExplorerOpen && (appViewMode === 'workspace' || appViewMode === 'browser') && (
          <div className="flex-1 flex flex-col min-w-0 h-full overflow-hidden">
            {appViewMode === 'workspace' ? (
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
                themeMode={themeMode}
              />
            ) : (
              <BeyondBrowserPanel
                requestedUrl={browserRequestedUrl}
                onRequestedUrlConsumed={() => setBrowserRequestedUrl(null)}
                command={pendingBrowserCommand}
                onCommandConsumed={() => setPendingBrowserCommand(null)}
                onStateChange={setBrowserState}
                testServerUrl={
                  (testServerConfig.mode === 'external' ? testServerConfig.externalUrl : testServerRunningUrl) || undefined
                }
              />
            )}

            <TerminalPanel
              workingDir={currentFolder}
              isOpen={isTerminalOpen}
              onToggle={() => setIsTerminalOpen(!isTerminalOpen)}
              pendingCommand={pendingTerminalCommand}
              onCommandConsumed={() => setPendingTerminalCommand(null)}
            />
          </div>
        )}

        <AISidebar
          currentFolder={currentFolder}
          fileTree={fileTree}
          activeFileName={
            activeTab?.isOverview || activeTab?.imageUrl || activeTab?.isBinary ? undefined : activeTab?.name
          }
          activeFileContent={
            activeTab?.isOverview || activeTab?.imageUrl || activeTab?.isBinary ? undefined : activeTab?.content
          }
          availableFiles={availableFiles}
          githubToken={githubToken}
          isFullChatMode={appViewMode === 'chat'}
          isBrowserMode={appViewMode === 'browser' || (appViewMode === 'chat' && isRightBrowserOpen)}
          browserState={browserState}
          onRunBrowserAction={handleRunBrowserAction}
          onApplyCodeToEditor={handleApplyCodeToEditor}
          onCreateFileFromCode={handleCreateFileFromCode}
          onRunCommandInTerminal={handleRunCommandInTerminal}
          isOpen={appViewMode === 'chat' ? true : isAiSidebarOpen}
          onClose={() => setIsAiSidebarOpen(false)}
        />

        {appViewMode === 'chat' && isRightBrowserOpen && (
          <div className="w-[440px] xl:w-[520px] shrink-0 h-full border-l border-[#261e42] flex flex-col min-w-0">
            <BeyondBrowserPanel
              requestedUrl={browserRequestedUrl}
              onRequestedUrlConsumed={() => setBrowserRequestedUrl(null)}
              command={pendingBrowserCommand}
              onCommandConsumed={() => setPendingBrowserCommand(null)}
              onStateChange={setBrowserState}
              testServerUrl={
                (testServerConfig.mode === 'external' ? testServerConfig.externalUrl : testServerRunningUrl) || undefined
              }
            />
          </div>
        )}
      </div>

      {/* Status Bar */}
      <StatusBar
        currentFolder={currentFolder}
        activeFilePath={activeTab?.isOverview ? undefined : activeTab?.path}
        activeFileLanguage={activeTab?.isOverview ? undefined : activeTab?.language}
        cursorLine={cursorPos.line}
        cursorColumn={cursorPos.column}
      />

      {/* Diff Review Modal Before Apply */}
      {pendingDiffApply && (
        <DiffApplyModal
          isOpen={true}
          fileName={pendingDiffApply.fileName}
          originalContent={pendingDiffApply.originalContent}
          proposedContent={pendingDiffApply.proposedContent}
          isStale={!tabs.some((tab) => tab.id === pendingDiffApply.tabId &&
            tab.name === pendingDiffApply.fileName && tab.content === pendingDiffApply.originalContent)}
          onConfirm={handleConfirmDiffApply}
          onCancel={() => setPendingDiffApply(null)}
        />
      )}

      {/* Local PHP / Apache Testing Server Modal */}
      <TestServerModal
        isOpen={isTestServerOpen}
        config={testServerConfig}
        runningUrl={testServerRunningUrl}
        serverError={testServerError}
        isBusy={isTestServerBusy}
        onUpdateConfig={handleUpdateTestServerConfig}
        onStartServer={handleStartTestServer}
        onStopServer={handleStopTestServer}
        onOpenSiteInBrowser={async () => {
          let url = testServerConfig.mode === 'external' ? testServerConfig.externalUrl : testServerRunningUrl;
          if (!url && testServerConfig.mode === 'php') {
            url = await handleStartTestServer();
          }
          if (url) await openInBrowser(url);
        }}
        onClose={() => setIsTestServerOpen(false)}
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

      {/* Beyond Admin Sign-In & Key Sync Modal */}
      <AdminAuthModal
        isOpen={isAdminAuthOpen}
        adminUser={adminUser}
        isBusy={isAdminAuthBusy}
        error={adminAuthError}
        statusMessage={adminSyncMessage}
        onSignIn={handleAdminSignIn}
        onSyncKeys={handleAdminSyncKeys}
        onSignOut={handleAdminSignOut}
        onClose={() => setIsAdminAuthOpen(false)}
      />
    </div>
  );
};

