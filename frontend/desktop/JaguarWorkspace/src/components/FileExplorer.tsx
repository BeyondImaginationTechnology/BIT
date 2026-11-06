import React, { useState } from 'react';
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
} from 'lucide-react';
import { FileNode } from '../types/workspace';

interface FileExplorerProps {
  tree: FileNode[];
  activeFilePath?: string;
  onSelectFile: (file: FileNode) => void;
  onOpenFolder: () => void;
  onOpenFolderPath?: (path: string) => void;
  onRefreshTree: () => void;
  onCreateNewFile: (fileName: string) => void;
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
  onSelectFile: (file: FileNode) => void;
  depth: number;
}

const TreeItem: React.FC<TreeItemProps> = ({
  node,
  activeFilePath,
  onSelectFile,
  depth,
}) => {
  const [isOpen, setIsOpen] = useState(true);

  if (node.isFolder) {
    return (
      <div>
        <div
          onClick={() => setIsOpen(!isOpen)}
          className="flex items-center space-x-1.5 px-2 py-1 hover:bg-[#162032] cursor-pointer text-slate-300 text-xs rounded transition-colors group"
          style={{ paddingLeft: `${depth * 12 + 8}px` }}
        >
          {isOpen ? (
            <ChevronDown className="w-3.5 h-3.5 text-slate-400 shrink-0" />
          ) : (
            <ChevronRight className="w-3.5 h-3.5 text-slate-400 shrink-0" />
          )}
          {isOpen ? (
            <FolderOpen className="w-4 h-4 text-amber-400 shrink-0" />
          ) : (
            <Folder className="w-4 h-4 text-amber-500/80 shrink-0" />
          )}
          <span className="truncate font-medium">{node.name}</span>
        </div>

        {isOpen && node.children && (
          <div>
            {node.children.map((child) => (
              <TreeItem
                key={child.id}
                node={child}
                activeFilePath={activeFilePath}
                onSelectFile={onSelectFile}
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
      onClick={() => onSelectFile(node)}
      className={`flex items-center space-x-2 px-2 py-1 cursor-pointer text-xs rounded transition-colors ${
        isActive
          ? 'bg-amber-500/20 text-amber-300 font-medium border-l-2 border-amber-400'
          : 'text-slate-300 hover:bg-[#162032]'
      }`}
      style={{ paddingLeft: `${depth * 12 + 20}px` }}
    >
      {getFileIcon(node.name)}
      <span className="truncate">{node.name}</span>
    </div>
  );
};

export const FileExplorer: React.FC<FileExplorerProps> = ({
  tree,
  activeFilePath,
  onSelectFile,
  onOpenFolder,
  onOpenFolderPath,
  onRefreshTree,
  onCreateNewFile,
}) => {
  const [searchQuery, setSearchQuery] = useState('');
  const [isCreatingFile, setIsCreatingFile] = useState(false);
  const [newFileName, setNewFileName] = useState('');
  const [manualPath, setManualPath] = useState('');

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

  return (
    <div className="w-64 bg-[#0d1322] border-r border-[#1e293b] flex flex-col h-full select-none shrink-0">
      <div className="h-9 px-3 border-b border-[#1e293b] flex items-center justify-between text-xs text-slate-400 font-semibold tracking-wider uppercase">
        <span>Explorer</span>
        <div className="flex items-center space-x-1">
          <button
            onClick={() => setIsCreatingFile(!isCreatingFile)}
            className="p-1 hover:bg-[#1e2d47] hover:text-amber-400 rounded transition-colors"
            title="New File (Ctrl+N)"
          >
            <FilePlus className="w-3.5 h-3.5" />
          </button>
          <button
            onClick={onOpenFolder}
            className="p-1 hover:bg-[#1e2d47] hover:text-amber-400 rounded transition-colors"
            title="Open Folder (Ctrl+O)"
          >
            <FolderPlus className="w-3.5 h-3.5" />
          </button>
          <button
            onClick={onRefreshTree}
            className="p-1 hover:bg-[#1e2d47] hover:text-slate-200 rounded transition-colors"
            title="Refresh Tree"
          >
            <RefreshCw className="w-3.5 h-3.5" />
          </button>
        </div>
      </div>

      {/* Search / Filter Bar */}
      {tree.length > 0 && (
        <div className="px-2 py-1.5 border-b border-[#1e293b] bg-[#0b0f19]">
          <div className="flex items-center bg-[#162032] border border-[#2d3f5e] rounded px-2 py-1 space-x-1.5">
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
        <div className="p-2 border-b border-amber-500/30 bg-[#162032] space-y-1">
          <div className="text-[10px] text-amber-300 font-semibold">New File Name:</div>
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
              className="flex-1 bg-[#0b0f19] border border-[#2d3f5e] rounded px-2 py-1 text-xs text-slate-100 font-mono focus:outline-none focus:border-amber-400"
            />
            <button
              onClick={handleConfirmNewFile}
              className="px-2 py-1 bg-amber-500 text-slate-950 font-bold text-[10px] rounded hover:bg-amber-400 transition-colors"
            >
              Add
            </button>
          </div>
        </div>
      )}

      <div className="flex-1 overflow-y-auto p-1.5 space-y-0.5">
        {tree.length === 0 ? (
          <div className="p-4 text-center text-xs text-slate-500 space-y-3.5">
            <p className="text-slate-400">No project folder opened.</p>
            <button
              onClick={onOpenFolder}
              className="w-full py-2 px-3 bg-amber-500/10 hover:bg-amber-500/20 text-amber-400 border border-amber-500/30 rounded font-medium transition-colors flex items-center justify-center space-x-1.5 shadow-sm"
            >
              <FolderOpen className="w-3.5 h-3.5" />
              <span>Open Local Folder</span>
            </button>

            <div className="pt-2 border-t border-[#1e293b] text-left space-y-1.5">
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
                  className="flex-1 bg-[#162032] border border-[#2d3f5e] rounded px-2 py-1 text-[11px] text-slate-200 font-mono focus:outline-none focus:border-amber-400"
                />
                <button
                  onClick={handleOpenManualPath}
                  className="px-2 py-1 bg-amber-500 text-slate-950 font-bold text-[10px] rounded hover:bg-amber-400 transition-colors"
                  title="Open directory"
                >
                  <ArrowRight className="w-3 h-3" />
                </button>
              </div>
            </div>
          </div>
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
              onSelectFile={onSelectFile}
              depth={0}
            />
          ))
        )}
      </div>
    </div>
  );
};
