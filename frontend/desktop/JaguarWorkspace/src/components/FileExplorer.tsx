import React, { useState, useEffect } from 'react';
import {
  Folder,
  FolderOpen,
  FileCode,
  FileText,
  FileJson,
  Terminal as TerminalIcon,
  ChevronRight,
  ChevronDown,
  FolderPlus,
  RefreshCw,
  FilePlus,
  Search,
  X,
  ArrowRight,
  GitBranch,
  Globe,
  Key,
  Loader2,
  Pencil,
  Trash2,
  Copy,
} from 'lucide-react';
import { FileNode, GitHubRepoSource } from '../types/workspace';

interface FileExplorerProps {
  tree: FileNode[];
  activeFilePath?: string;
  workspaceSource: 'local' | 'github';
  githubRepo: GitHubRepoSource | null;
  githubToken: string;
  isLoadingTree?: boolean;
  treeError?: string | null;
  onSelectFile: (file: FileNode) => void;
  onOpenFolder: () => void;
  onOpenFolderPath?: (path: string) => void;
  onSwitchWorkspaceSource: (source: 'local' | 'github') => void;
  onLoadGitHubRepo: (repoInput: string, branch?: string) => void;
  onChangeGitHubBranch: (branch: string) => void;
  onUpdateGitHubToken: (token: string) => void;
  onRefreshTree: () => void;
  onCreateNewFile: (fileName: string, parentDir?: string) => void;
  onCreateNewFolder?: (folderName: string, parentDir?: string) => void;
  onRenameNode?: (node: FileNode, newName: string) => void;
  onDeleteNode?: (node: FileNode) => void;
}

const getFileIcon = (fileName: string) => {
  const ext = fileName.split('.').pop()?.toLowerCase();
  switch (ext) {
    case 'ts':
    case 'tsx':
    case 'js':
    case 'jsx':
      return <FileCode className="w-4 h-4 text-sky-400 shrink-0" />;
    case 'php':
      return <FileCode className="w-4 h-4 text-indigo-400 shrink-0" />;
    case 'py':
      return <FileCode className="w-4 h-4 text-amber-400 shrink-0" />;
    case 'rs':
    case 'java':
    case 'kt':
    case 'swift':
      return <FileCode className="w-4 h-4 text-orange-400 shrink-0" />;
    case 'json':
    case 'yaml':
    case 'yml':
    case 'toml':
      return <FileJson className="w-4 h-4 text-emerald-400 shrink-0" />;
    case 'html':
    case 'xml':
      return <FileCode className="w-4 h-4 text-rose-400 shrink-0" />;
    case 'css':
      return <FileCode className="w-4 h-4 text-cyan-400 shrink-0" />;
    case 'sh':
    case 'ps1':
    case 'bat':
      return <TerminalIcon className="w-4 h-4 text-teal-400 shrink-0" />;
    case 'md':
      return <FileText className="w-4 h-4 text-slate-300 shrink-0" />;
    default:
      return <FileText className="w-4 h-4 text-slate-400 shrink-0" />;
  }
};

function filterNodes(nodes: FileNode[], query: string): FileNode[] {
  if (!query.trim()) return nodes;
  const q = query.toLowerCase();
  const result: FileNode[] = [];

  for (const node of nodes) {
    if (node.isFolder && node.children) {
      const filteredChildren = filterNodes(node.children, query);
      if (filteredChildren.length > 0 || node.name.toLowerCase().includes(q)) {
        result.push({ ...node, children: filteredChildren });
      }
    } else if (node.name.toLowerCase().includes(q)) {
      result.push(node);
    }
  }
  return result;
}

interface TreeItemProps {
  node: FileNode;
  activeFilePath?: string;
  forceExpand?: boolean;
  onSelectFile: (file: FileNode) => void;
  onContextMenuNode: (e: React.MouseEvent, node: FileNode) => void;
  renamingPath: string | null;
  renameDraft: string;
  onChangeRenameDraft: (val: string) => void;
  onConfirmRename: (node: FileNode) => void;
  onCancelRename: () => void;
  depth: number;
}

const TreeItem: React.FC<TreeItemProps> = ({
  node,
  activeFilePath,
  forceExpand = false,
  onSelectFile,
  onContextMenuNode,
  renamingPath,
  renameDraft,
  onChangeRenameDraft,
  onConfirmRename,
  onCancelRename,
  depth,
}) => {
  const [isOpen, setIsOpen] = useState(false);
  const isRenaming = renamingPath === node.path;
  const expanded = forceExpand || isOpen;

  if (node.isFolder) {
    return (
      <div>
        <div
          onClick={() => {
            if (!isRenaming) setIsOpen(!isOpen);
          }}
          onContextMenu={(e) => onContextMenuNode(e, node)}
          className="flex items-center space-x-1.5 px-2 py-1 hover:bg-[#17122b] cursor-pointer text-slate-300 text-xs rounded transition-colors group"
          style={{ paddingLeft: `${depth * 12 + 8}px` }}
        >
          {expanded ? (
            <ChevronDown className="w-3.5 h-3.5 text-slate-400 shrink-0" />
          ) : (
            <ChevronRight className="w-3.5 h-3.5 text-slate-400 shrink-0" />
          )}
          {expanded ? (
            <FolderOpen className="w-4 h-4 text-purple-400 shrink-0" />
          ) : (
            <Folder className="w-4 h-4 text-purple-400/80 shrink-0" />
          )}
          {isRenaming ? (
            <input
              type="text"
              autoFocus
              value={renameDraft}
              onChange={(e) => onChangeRenameDraft(e.target.value)}
              onClick={(e) => e.stopPropagation()}
              onKeyDown={(e) => {
                if (e.key === 'Enter') onConfirmRename(node);
                if (e.key === 'Escape') onCancelRename();
              }}
              onBlur={() => onConfirmRename(node)}
              className="flex-1 min-w-0 bg-[#090714] border border-purple-400 rounded px-1.5 py-0.5 text-xs text-slate-100 font-mono focus:outline-none"
            />
          ) : (
            <span className="truncate font-medium">{node.name}</span>
          )}
        </div>

        {expanded && node.children && (
          <div>
            {node.children.map((child) => (
              <TreeItem
                key={child.id}
                node={child}
                activeFilePath={activeFilePath}
                forceExpand={forceExpand}
                onSelectFile={onSelectFile}
                onContextMenuNode={onContextMenuNode}
                renamingPath={renamingPath}
                renameDraft={renameDraft}
                onChangeRenameDraft={onChangeRenameDraft}
                onConfirmRename={onConfirmRename}
                onCancelRename={onCancelRename}
                depth={depth + 1}
              />
            ))}
          </div>
        )}
      </div>
    );
  }

  const isActive = activeFilePath === node.path;

  return (
    <div
      onClick={() => {
        if (!isRenaming) onSelectFile(node);
      }}
      onContextMenu={(e) => onContextMenuNode(e, node)}
      className={`flex items-center space-x-2 px-2 py-1 cursor-pointer text-xs rounded transition-colors ${
        isActive
          ? 'bg-purple-500/20 text-purple-200 font-medium border-l-2 border-purple-400'
          : 'text-slate-300 hover:bg-[#17122b]'
      }`}
      style={{ paddingLeft: `${depth * 12 + 20}px` }}
    >
      {getFileIcon(node.name)}
      {isRenaming ? (
        <input
          type="text"
          autoFocus
          value={renameDraft}
          onChange={(e) => onChangeRenameDraft(e.target.value)}
          onClick={(e) => e.stopPropagation()}
          onKeyDown={(e) => {
            if (e.key === 'Enter') onConfirmRename(node);
            if (e.key === 'Escape') onCancelRename();
          }}
          onBlur={() => onConfirmRename(node)}
          className="flex-1 min-w-0 bg-[#090714] border border-purple-400 rounded px-1.5 py-0.5 text-xs text-slate-100 font-mono focus:outline-none"
        />
      ) : (
        <span className="truncate">{node.name}</span>
      )}
    </div>
  );
};

export const FileExplorer: React.FC<FileExplorerProps> = ({
  tree,
  activeFilePath,
  workspaceSource,
  githubRepo,
  githubToken,
  isLoadingTree = false,
  treeError,
  onSelectFile,
  onOpenFolder,
  onOpenFolderPath,
  onSwitchWorkspaceSource,
  onLoadGitHubRepo,
  onChangeGitHubBranch,
  onUpdateGitHubToken,
  onRefreshTree,
  onCreateNewFile,
  onCreateNewFolder,
  onRenameNode,
  onDeleteNode,
}) => {
  const [searchQuery, setSearchQuery] = useState('');
  const [isCreatingFile, setIsCreatingFile] = useState(false);
  const [newFileName, setNewFileName] = useState('');
  const [manualPath, setManualPath] = useState('');
  const [repoInput, setRepoInput] = useState(
    () =>
      localStorage.getItem('jaguar_github_repo') ||
      'BeyondImaginationTechnology/BIT'
  );
  const [showPatInput, setShowPatInput] = useState(false);
  const [contextMenu, setContextMenu] = useState<{ x: number; y: number; node: FileNode } | null>(null);
  const [renamingPath, setRenamingPath] = useState<string | null>(null);
  const [renameDraft, setRenameDraft] = useState('');

  useEffect(() => {
    if (!contextMenu) return;
    const close = () => setContextMenu(null);
    const onKey = (e: KeyboardEvent) => {
      if (e.key === 'Escape') setContextMenu(null);
    };
    window.addEventListener('click', close);
    window.addEventListener('keydown', onKey);
    return () => {
      window.removeEventListener('click', close);
      window.removeEventListener('keydown', onKey);
    };
  }, [contextMenu]);

  const handleContextMenuNode = (e: React.MouseEvent, node: FileNode) => {
    e.preventDefault();
    e.stopPropagation();
    setContextMenu({ x: e.clientX, y: e.clientY, node });
  };

  const handleStartRename = (node: FileNode) => {
    setContextMenu(null);
    setRenamingPath(node.path);
    setRenameDraft(node.name);
  };

  const handleConfirmRename = (node: FileNode) => {
    const trimmed = renameDraft.trim();
    setRenamingPath(null);
    if (!trimmed || trimmed === node.name) return;
    onRenameNode?.(node, trimmed);
  };

  const visibleTree = filterNodes(tree, searchQuery);

  const handleConfirmNewFile = () => {
    const trimmed = newFileName.trim();
    if (!trimmed) {
      setIsCreatingFile(false);
      return;
    }
    onCreateNewFile(trimmed);
    setNewFileName('');
    setIsCreatingFile(false);
  };

  const handleOpenManualPath = () => {
    const trimmed = manualPath.trim();
    if (!trimmed) return;
    onOpenFolderPath?.(trimmed);
    setManualPath('');
  };

  const handleLoadRepoSubmit = () => {
    const trimmed = repoInput.trim();
    if (!trimmed) return;
    onLoadGitHubRepo(trimmed);
  };

  return (
    <div className="w-64 bg-[#0d0a1a] border-r border-[#261e42] flex flex-col h-full select-none shrink-0">
      <div className="h-9 px-3 border-b border-[#261e42] flex items-center justify-between text-xs text-slate-400 font-semibold tracking-wider uppercase">
        <span>Explorer</span>
        <div className="flex items-center space-x-1">
          {workspaceSource === 'local' && (
            <>
              <button
                onClick={() => setIsCreatingFile(!isCreatingFile)}
                className="p-1 hover:bg-[#221a3f] hover:text-purple-400 rounded transition-colors"
                title="New File (Ctrl+N)"
              >
                <FilePlus className="w-3.5 h-3.5" />
              </button>
              <button
                onClick={onOpenFolder}
                className="p-1 hover:bg-[#221a3f] hover:text-purple-400 rounded transition-colors"
                title="Open Folder (Ctrl+O)"
              >
                <FolderPlus className="w-3.5 h-3.5" />
              </button>
            </>
          )}
          <button
            onClick={onRefreshTree}
            className="p-1 hover:bg-[#221a3f] hover:text-slate-200 rounded transition-colors"
            title="Refresh Tree"
          >
            <RefreshCw className={`w-3.5 h-3.5 ${isLoadingTree ? 'animate-spin text-purple-400' : ''}`} />
          </button>
        </div>
      </div>

      {/* Workspace Source Switcher: Local vs GitHub Tree */}
      <div className="px-2 py-1.5 border-b border-[#261e42] bg-[#0a0816] flex items-center space-x-1">
        <button
          onClick={() => onSwitchWorkspaceSource('local')}
          className={`flex-1 py-1 rounded text-[11px] font-medium flex items-center justify-center space-x-1 transition-colors ${
            workspaceSource === 'local'
              ? 'bg-purple-600/25 text-purple-200 border border-purple-500/40'
              : 'text-slate-400 hover:text-slate-200 hover:bg-[#17122b]'
          }`}
        >
          <FolderOpen className="w-3 h-3" />
          <span>Local</span>
        </button>
        <button
          onClick={() => onSwitchWorkspaceSource('github')}
          className={`flex-1 py-1 rounded text-[11px] font-medium flex items-center justify-center space-x-1 transition-colors ${
            workspaceSource === 'github'
              ? 'bg-purple-600/25 text-purple-200 border border-purple-500/40'
              : 'text-slate-400 hover:text-slate-200 hover:bg-[#17122b]'
          }`}
        >
          <Globe className="w-3 h-3" />
          <span>GitHub Tree</span>
        </button>
      </div>

      {/* GitHub Repo & Branch Controls */}
      {workspaceSource === 'github' && (
        <div className="p-2 border-b border-[#261e42] bg-[#090714] space-y-1.5">
          <div className="flex items-center space-x-1">
            <input
              type="text"
              value={repoInput}
              onChange={(e) => setRepoInput(e.target.value)}
              onKeyDown={(e) => {
                if (e.key === 'Enter') handleLoadRepoSubmit();
              }}
              placeholder="owner/repo"
              className="flex-1 min-w-0 bg-[#17122b] border border-[#382b63] rounded px-2 py-1 text-[11px] text-slate-200 font-mono focus:outline-none focus:border-purple-400"
            />
            <button
              onClick={handleLoadRepoSubmit}
              disabled={isLoadingTree}
              className="px-2 py-1 bg-purple-600 hover:bg-purple-500 disabled:opacity-50 text-white text-[10px] font-semibold rounded transition-colors shrink-0"
              title="Load GitHub repository tree"
            >
              {isLoadingTree ? <Loader2 className="w-3 h-3 animate-spin" /> : 'Load'}
            </button>
          </div>

          <div className="flex items-center space-x-1">
            <div className="flex-1 flex items-center bg-[#17122b] border border-[#382b63] rounded px-1.5 py-0.5 space-x-1 min-w-0">
              <GitBranch className="w-3 h-3 text-purple-400 shrink-0" />
              {githubRepo && githubRepo.branches.length > 0 ? (
                <select
                  value={githubRepo.branch}
                  onChange={(e) => onChangeGitHubBranch(e.target.value)}
                  className="w-full bg-transparent text-[11px] text-slate-200 focus:outline-none truncate"
                >
                  {githubRepo.branches.map((b) => (
                    <option key={b} value={b} className="bg-[#0d0a1a] text-slate-200">
                      {b}
                    </option>
                  ))}
                </select>
              ) : (
                <span className="text-[11px] text-slate-500 truncate">No branch loaded</span>
              )}
            </div>
            <button
              onClick={() => setShowPatInput(!showPatInput)}
              className={`p-1 rounded border transition-colors ${
                githubToken
                  ? 'border-emerald-500/40 bg-emerald-500/10 text-emerald-300'
                  : 'border-[#382b63] bg-[#17122b] text-slate-400 hover:text-purple-300'
              }`}
              title={githubToken ? 'GitHub PAT configured (click to edit)' : 'Add GitHub PAT for private repos & commits'}
            >
              <Key className="w-3 h-3" />
            </button>
          </div>

          {showPatInput && (
            <div className="pt-1 space-y-1">
              <input
                type="password"
                value={githubToken}
                onChange={(e) => onUpdateGitHubToken(e.target.value)}
                placeholder="ghp_... (optional for public)"
                className="w-full bg-[#17122b] border border-[#382b63] rounded px-2 py-1 text-[10px] text-slate-200 font-mono focus:outline-none focus:border-purple-400"
              />
              <p className="text-[9px] text-slate-500">
                Stored locally. Required for private repos &amp; direct GitHub commits.
              </p>
            </div>
          )}

          {treeError && (
            <div className="text-[10px] text-rose-300 bg-rose-500/10 border border-rose-500/30 rounded px-2 py-1">
              {treeError}
            </div>
          )}
        </div>
      )}

      {/* Search / Filter Bar */}
      {tree.length > 0 && (
        <div className="px-2 py-1.5 border-b border-[#261e42] bg-[#090714]">
          <div className="flex items-center bg-[#17122b] border border-[#382b63] rounded px-2 py-1 space-x-1.5">
            <Search className="w-3 h-3 text-slate-400 shrink-0" />
            <input
              type="text"
              value={searchQuery}
              onChange={(e) => setSearchQuery(e.target.value)}
              placeholder="Filter files..."
              className="w-full bg-transparent text-[11px] text-slate-200 placeholder-slate-500 focus:outline-none"
            />
            {searchQuery && (
              <button
                onClick={() => setSearchQuery('')}
                className="text-slate-400 hover:text-slate-200"
              >
                <X className="w-3 h-3" />
              </button>
            )}
          </div>
        </div>
      )}

      {/* Inline New File Creator */}
      {isCreatingFile && (
        <div className="p-2 border-b border-purple-500/35 bg-[#17122b] space-y-1">
          <div className="text-[10px] text-purple-300 font-semibold">New File Name:</div>
          <div className="flex items-center space-x-1">
            <input
              type="text"
              autoFocus
              value={newFileName}
              onChange={(e) => setNewFileName(e.target.value)}
              onKeyDown={(e) => {
                if (e.key === 'Enter') handleConfirmNewFile();
                if (e.key === 'Escape') setIsCreatingFile(false);
              }}
              placeholder="e.g. main.ts"
              className="flex-1 bg-[#090714] border border-[#382b63] rounded px-2 py-1 text-xs text-slate-100 font-mono focus:outline-none focus:border-purple-400"
            />
            <button
              onClick={handleConfirmNewFile}
              className="px-2 py-1 bg-purple-600 text-white font-bold text-[10px] rounded hover:bg-purple-500 transition-colors"
            >
              Add
            </button>
          </div>
        </div>
      )}

      <div className="flex-1 overflow-y-auto p-1.5 space-y-0.5">
        {tree.length === 0 ? (
          workspaceSource === 'github' ? (
            <div className="p-4 text-center text-xs text-slate-400 space-y-2">
              {isLoadingTree ? (
                <div className="flex flex-col items-center space-y-2 py-4 text-purple-300">
                  <Loader2 className="w-5 h-5 animate-spin" />
                  <span>Loading GitHub tree...</span>
                </div>
              ) : (
                <>
                  <p>Enter <span className="font-mono text-purple-300">owner/repo</span> above and click <span className="font-semibold text-slate-200">Load</span>.</p>
                  <p className="text-[11px] text-slate-500">
                    Works directly against GitHub branches with zero local clone.
                  </p>
                </>
              )}
            </div>
          ) : (
            <div className="p-4 text-center text-xs text-slate-500 space-y-3.5">
              <p className="text-slate-400">No project folder opened.</p>
              <button
                onClick={onOpenFolder}
                className="w-full py-2 px-3 bg-purple-500/15 hover:bg-purple-500/25 text-purple-300 border border-purple-500/40 rounded font-medium transition-colors flex items-center justify-center space-x-1.5 shadow-sm"
              >
                <FolderOpen className="w-3.5 h-3.5" />
                <span>Open Local Folder</span>
              </button>

              <div className="pt-2 border-t border-[#261e42] text-left space-y-1.5">
                <span className="text-[10px] uppercase font-semibold text-slate-400 tracking-wider">
                  Or enter local directory:
                </span>
                <div className="flex items-center space-x-1">
                  <input
                    type="text"
                    placeholder="e.g. C:\Projects\my-app"
                    value={manualPath}
                    onChange={(e) => setManualPath(e.target.value)}
                    onKeyDown={(e) => {
                      if (e.key === 'Enter') handleOpenManualPath();
                    }}
                    className="flex-1 bg-[#17122b] border border-[#382b63] rounded px-2 py-1 text-[11px] text-slate-200 font-mono focus:outline-none focus:border-purple-400"
                  />
                  <button
                    onClick={handleOpenManualPath}
                    className="px-2 py-1 bg-purple-600 text-white font-bold text-[10px] rounded hover:bg-purple-500 transition-colors"
                    title="Open directory"
                  >
                    <ArrowRight className="w-3 h-3" />
                  </button>
                </div>
              </div>
            </div>
          )
        ) : visibleTree.length === 0 ? (
          <div className="p-3 text-center text-xs text-slate-500">
            No files matching "{searchQuery}"
          </div>
        ) : (
          visibleTree.map((node) => (
            <TreeItem
              key={node.id}
              node={node}
              activeFilePath={activeFilePath}
              forceExpand={searchQuery.trim().length > 0}
              onSelectFile={onSelectFile}
              onContextMenuNode={handleContextMenuNode}
              renamingPath={renamingPath}
              renameDraft={renameDraft}
              onChangeRenameDraft={setRenameDraft}
              onConfirmRename={handleConfirmRename}
              onCancelRename={() => setRenamingPath(null)}
              depth={0}
            />
          ))
        )}
      </div>

      {/* Right-click File / Folder Context Menu */}
      {contextMenu && (
        <div
          style={{ top: contextMenu.y, left: contextMenu.x }}
          onClick={(e) => e.stopPropagation()}
          className="fixed z-50 w-48 rounded-lg border border-purple-500/40 bg-[#130f24] shadow-2xl py-1 text-xs text-slate-200"
        >
          {!contextMenu.node.github && (
            <>
              <button
                onClick={() => {
                  const target = contextMenu.node;
                  setContextMenu(null);
                  const lastSep = Math.max(target.path.lastIndexOf('\\'), target.path.lastIndexOf('/'));
                  const targetDir = target.isFolder ? target.path : (lastSep >= 0 ? target.path.slice(0, lastSep) : '');
                  const name = window.prompt('New file name:', 'new-file.php')?.trim();
                  if (name) onCreateNewFile(name, targetDir || undefined);
                }}
                className="w-full px-3 py-1.5 text-left hover:bg-purple-600/25 hover:text-purple-200 flex items-center space-x-2 transition-colors"
              >
                <FilePlus className="w-3.5 h-3.5 text-purple-400" />
                <span>New File Here</span>
              </button>
              {onCreateNewFolder && (
                <button
                  onClick={() => {
                    const target = contextMenu.node;
                    setContextMenu(null);
                    const lastSep = Math.max(target.path.lastIndexOf('\\'), target.path.lastIndexOf('/'));
                    const targetDir = target.isFolder ? target.path : (lastSep >= 0 ? target.path.slice(0, lastSep) : '');
                    const name = window.prompt('New folder name:', 'new-folder')?.trim();
                    if (name) onCreateNewFolder(name, targetDir || undefined);
                  }}
                  className="w-full px-3 py-1.5 text-left hover:bg-purple-600/25 hover:text-purple-200 flex items-center space-x-2 transition-colors"
                >
                  <FolderPlus className="w-3.5 h-3.5 text-purple-400" />
                  <span>New Folder Here</span>
                </button>
              )}
            </>
          )}
          {!contextMenu.node.github && onRenameNode && (
            <button
              onClick={() => handleStartRename(contextMenu.node)}
              className="w-full px-3 py-1.5 text-left hover:bg-purple-600/25 hover:text-purple-200 flex items-center space-x-2 transition-colors"
            >
              <Pencil className="w-3.5 h-3.5 text-purple-400" />
              <span>Rename</span>
            </button>
          )}
          <button
            onClick={() => {
              navigator.clipboard.writeText(contextMenu.node.path);
              setContextMenu(null);
            }}
            className="w-full px-3 py-1.5 text-left hover:bg-purple-600/25 hover:text-purple-200 flex items-center space-x-2 transition-colors"
          >
            <Copy className="w-3.5 h-3.5 text-slate-400" />
            <span>Copy Path</span>
          </button>
          {!contextMenu.node.github && onDeleteNode && (
            <button
              onClick={() => {
                const target = contextMenu.node;
                setContextMenu(null);
                onDeleteNode(target);
              }}
              className="w-full px-3 py-1.5 text-left hover:bg-rose-600/20 text-rose-300 flex items-center space-x-2 transition-colors border-t border-[#261e42] mt-1 pt-1.5"
            >
              <Trash2 className="w-3.5 h-3.5 text-rose-400" />
              <span>Delete</span>
            </button>
          )}
        </div>
      )}
    </div>
  );
};
