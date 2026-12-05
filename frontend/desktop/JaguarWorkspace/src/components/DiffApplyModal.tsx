import React, { useMemo } from 'react';
import { AlertTriangle, Check, GitCompare, X } from 'lucide-react';

interface DiffApplyModalProps {
  isOpen: boolean;
  fileName: string;
  originalContent: string;
  proposedContent: string;
  isStale: boolean;
  onConfirm: () => void;
  onCancel: () => void;
}

interface DiffLine {
  type: 'same' | 'add' | 'remove';
  text: string;
  oldLine?: number;
  newLine?: number;
}

function computeLineDiff(before: string[], after: string[]): {
  lines: DiffLine[];
  added: number;
  removed: number;
} {
  // Cap LCS matrix on very large files to keep UI instantaneous
  if (before.length * after.length > 250000) {
    const lines: DiffLine[] = [
      ...before.map((text, idx) => ({ type: 'remove' as const, text, oldLine: idx + 1 })),
      ...after.map((text, idx) => ({ type: 'add' as const, text, newLine: idx + 1 })),
    ];
    return { lines, added: after.length, removed: before.length };
  }

  const m = before.length;
  const n = after.length;
  const dp: number[][] = Array.from({ length: m + 1 }, () => new Array(n + 1).fill(0));

  for (let i = m - 1; i >= 0; i--) {
    for (let j = n - 1; j >= 0; j--) {
      if (before[i] === after[j]) {
        dp[i][j] = dp[i + 1][j + 1] + 1;
      } else {
        dp[i][j] = Math.max(dp[i + 1][j], dp[i][j + 1]);
      }
    }
  }

  const lines: DiffLine[] = [];
  let i = 0;
  let j = 0;
  let added = 0;
  let removed = 0;

  while (i < m && j < n) {
    if (before[i] === after[j]) {
      lines.push({ type: 'same', text: before[i], oldLine: i + 1, newLine: j + 1 });
      i++;
      j++;
    } else if (dp[i + 1][j] >= dp[i][j + 1]) {
      lines.push({ type: 'remove', text: before[i], oldLine: i + 1 });
      removed++;
      i++;
    } else {
      lines.push({ type: 'add', text: after[j], newLine: j + 1 });
      added++;
      j++;
    }
  }
  while (i < m) {
    lines.push({ type: 'remove', text: before[i], oldLine: i + 1 });
    removed++;
    i++;
  }
  while (j < n) {
    lines.push({ type: 'add', text: after[j], newLine: j + 1 });
    added++;
    j++;
  }

  return { lines, added, removed };
}

export const DiffApplyModal: React.FC<DiffApplyModalProps> = ({
  isOpen,
  fileName,
  originalContent,
  proposedContent,
  isStale,
  onConfirm,
  onCancel,
}) => {
  const { lines, added, removed } = useMemo(() => {
    const before = originalContent.split(/\r?\n/);
    const after = proposedContent.split(/\r?\n/);
    let start = 0;
    let oldEnd = before.length;
    let newEnd = after.length;
    while (start < oldEnd && start < newEnd && before[start] === after[start]) start++;
    while (oldEnd > start && newEnd > start && before[oldEnd - 1] === after[newEnd - 1]) {
      oldEnd--;
      newEnd--;
    }
    const contextStart = Math.max(0, start - 3);
    const diff = computeLineDiff(before.slice(contextStart, oldEnd + 3), after.slice(contextStart, newEnd + 3));
    for (const line of diff.lines) {
      if (line.oldLine !== undefined) line.oldLine += contextStart;
      if (line.newLine !== undefined) line.newLine += contextStart;
    }
    return diff;
  }, [originalContent, proposedContent]);

  if (!isOpen) return null;

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/75 backdrop-blur-sm p-4">
      <div className="w-full max-w-4xl max-h-[85vh] flex flex-col rounded-xl border border-purple-500/40 bg-[#0d0a1a] shadow-2xl overflow-hidden">
        <div className="px-4 py-3 border-b border-[#261e42] bg-[#130f24] flex items-center justify-between">
          <div className="flex items-center space-x-2.5">
            <GitCompare className="w-4 h-4 text-purple-400" />
            <span className="text-sm font-semibold text-slate-100">
              Review Changes Before Applying to <span className="text-purple-300 font-mono">{fileName}</span>
            </span>
          </div>
          <div className="flex items-center space-x-3 text-xs font-mono">
            <span className="text-emerald-400">+{added}</span>
            <span className="text-rose-400">-{removed}</span>
            <button
              onClick={onCancel}
              className="p-1 text-slate-400 hover:text-slate-100 rounded hover:bg-[#221a3f]"
              title="Close"
            >
              <X className="w-4 h-4" />
            </button>
          </div>
        </div>

        <div role="alert" className="px-4 py-2 bg-amber-500/10 border-b border-amber-500/30 flex items-center space-x-2 text-xs text-amber-300">
          <AlertTriangle className="w-4 h-4 shrink-0" />
          <span>{isStale
            ? 'The file changed during review. Close this preview and review the patch again.'
            : 'Check the proposed additions and removals before applying AI changes to the editor.'}</span>
        </div>

        <div className="flex-1 overflow-auto bg-[#07060e] font-mono text-[11px] leading-relaxed p-2">
          {lines.map((line, idx) => (
            <div
              key={idx}
              className={`flex px-2 py-0.5 whitespace-pre-wrap break-all ${
                line.type === 'add'
                  ? 'bg-emerald-500/15 text-emerald-200'
                  : line.type === 'remove'
                  ? 'bg-rose-500/15 text-rose-200'
                  : 'text-slate-400'
              }`}
            >
              <span className="w-10 shrink-0 text-right pr-2 text-slate-600 select-none">
                {line.oldLine ?? ''}
              </span>
              <span className="w-10 shrink-0 text-right pr-2 text-slate-600 select-none">
                {line.newLine ?? ''}
              </span>
              <span className="w-4 shrink-0 select-none font-bold">
                {line.type === 'add' ? '+' : line.type === 'remove' ? '-' : ' '}
              </span>
              <span className="flex-1">{line.text || ' '}</span>
            </div>
          ))}
        </div>

        <div className="px-4 py-3 border-t border-[#261e42] bg-[#130f24] flex items-center justify-end space-x-2">
          <button
            onClick={onCancel}
            className="px-3 py-1.5 rounded border border-[#382b63] text-xs text-slate-300 hover:bg-[#1e1738] transition-colors"
          >
            Cancel
          </button>
          <button
            onClick={onConfirm}
            disabled={isStale}
            className="px-3.5 py-1.5 rounded bg-purple-600 hover:bg-purple-500 text-xs font-semibold text-white flex items-center space-x-1.5 transition-colors disabled:opacity-50"
          >
            <Check className="w-3.5 h-3.5" />
            <span>Confirm & Apply to Editor</span>
          </button>
        </div>
      </div>
    </div>
  );
};
