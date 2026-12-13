import React, { useState, useRef, useEffect } from 'react';
import {
  Terminal as TerminalIcon,
  Trash2,
  Square,
  ChevronDown,
  ChevronUp,
} from 'lucide-react';
import { TerminalEntry } from '../types/workspace';
import { executeCmd, isTauriAvailable } from '../services/tauriFs';

interface TerminalPanelProps {
  workingDir: string;
  isOpen: boolean;
  onToggle: () => void;
  pendingCommand?: { id: string; command: string } | null;
  onCommandConsumed?: () => void;
}

export const TerminalPanel: React.FC<TerminalPanelProps> = ({
  workingDir,
  isOpen,
  onToggle,
  pendingCommand,
  onCommandConsumed,
}) => {
  const [entries, setEntries] = useState<TerminalEntry[]>([
    {
      id: '1',
      type: 'info',
      text: `Jaguar Terminal Shell Initialized.${workingDir ? ` Active Directory: ${workingDir}` : ' Ready.'}`,
      timestamp: new Date().toLocaleTimeString(),
    },
  ]);
  const [inputCommand, setInputCommand] = useState('');
  const [history, setHistory] = useState<string[]>([]);
  const [historyIndex, setHistoryIndex] = useState<number>(-1);
  const [isRunning, setIsRunning] = useState(false);
  const bottomRef = useRef<HTMLDivElement>(null);

  useEffect(() => {
    if (isOpen) {
      bottomRef.current?.scrollIntoView({ behavior: 'smooth' });
    }
  }, [entries, isOpen]);

  const handleRunCommand = async (cmdToRun?: string) => {
    const cmd = (cmdToRun || inputCommand).trim();
    if (!cmd || isRunning) return;

    if (cmd === 'clear' || cmd === 'cls') {
      setEntries([]);
      setInputCommand('');
      return;
    }

    const cmdEntry: TerminalEntry = {
      id: Date.now().toString(),
      type: 'cmd',
      text: `$ ${cmd}`,
      timestamp: new Date().toLocaleTimeString(),
    };

    setEntries((prev) => [...prev, cmdEntry]);
    setHistory((prev) => [cmd, ...prev]);
    setHistoryIndex(-1);
    if (!cmdToRun) setInputCommand('');
    setIsRunning(true);

    if (isTauriAvailable()) {
      const outputText = await executeCmd(cmd, workingDir);
      setEntries((prev) => [
        ...prev,
        {
          id: (Date.now() + 1).toString(),
          type: outputText.toLowerCase().includes('error') ? 'stderr' : 'stdout',
          text: outputText,
          timestamp: new Date().toLocaleTimeString(),
        },
      ]);
      setIsRunning(false);
      return;
    }

    // Simulated local fallback when running in web browser
    setTimeout(() => {
      let outputText = `Executed: ${cmd}`;
      let type: 'stdout' | 'stderr' = 'stdout';

      if (cmd.startsWith('npm') || cmd.startsWith('node')) {
        outputText = `[Jaguar CLI Node v24.19.0]\nRunning: ${cmd}\nTask completed successfully.`;
      } else if (cmd.startsWith('git')) {
        outputText = `[git] On branch main. Workspace clean.`;
      } else if (cmd.startsWith('uvicorn') || cmd.includes('8088')) {
        outputText = `[Llama-Jaguar Runtime v0.2.0] Starting FastAPI on http://127.0.0.1:8088 (4-bit NF4 ready)`;
      } else if (cmd.startsWith('error')) {
        outputText = `[Error] Command failed with exit status 1`;
        type = 'stderr';
      } else {
        outputText = `[Jaguar Output] Running in ${workingDir || 'workspace'}:\n> ${cmd}\nDone.`;
      }

      setEntries((prev) => [
        ...prev,
        {
          id: (Date.now() + 1).toString(),
          type,
          text: outputText,
          timestamp: new Date().toLocaleTimeString(),
        },
      ]);
      setIsRunning(false);
    }, 400);
  };

  useEffect(() => {
    if (pendingCommand && pendingCommand.command) {
      handleRunCommand(pendingCommand.command);
      onCommandConsumed?.();
    }
  }, [pendingCommand?.id]);

  if (!isOpen) return null;

  const handleKeyDown = (e: React.KeyboardEvent<HTMLInputElement>) => {
    if (e.key === 'Enter') {
      handleRunCommand();
    } else if (e.key === 'ArrowUp') {
      e.preventDefault();
      if (history.length > 0 && historyIndex < history.length - 1) {
        const nextIdx = historyIndex + 1;
        setHistoryIndex(nextIdx);
        setInputCommand(history[nextIdx]);
      }
    } else if (e.key === 'ArrowDown') {
      e.preventDefault();
      if (historyIndex > 0) {
        const nextIdx = historyIndex - 1;
        setHistoryIndex(nextIdx);
        setInputCommand(history[nextIdx]);
      } else if (historyIndex === 0) {
        setHistoryIndex(-1);
        setInputCommand('');
      }
    }
  };

  const handleClear = () => {
    setEntries([]);
  };

  const handleStop = () => {
    setIsRunning(false);
    setEntries((prev) => [
      ...prev,
      {
        id: Date.now().toString(),
        type: 'stderr',
        text: '^C Process terminated by user.',
        timestamp: new Date().toLocaleTimeString(),
      },
    ]);
  };

  return (
    <div className="h-52 bg-[#07060e] border-t border-[#261e42] flex flex-col select-none font-mono text-xs z-10 shrink-0">
      {/* Terminal Header */}
      <div className="h-8 px-3 bg-[#0d0a1a] border-b border-[#261e42] flex items-center justify-between text-slate-400">
        <div className="flex items-center space-x-2">
          <TerminalIcon className="w-3.5 h-3.5 text-purple-400" />
          <span className="font-semibold text-slate-300">Terminal</span>
          {workingDir && (
            <span className="text-[10px] text-slate-500 bg-[#07060e] px-2 py-0.5 rounded border border-[#261e42] truncate max-w-xs">
              📁 {workingDir}
            </span>
          )}
          <div className="hidden sm:flex items-center space-x-1 pl-2">
            {['git status', 'npm run build'].map((preset) => (
              <button
                key={preset}
                onClick={() => handleRunCommand(preset)}
                className="px-1.5 py-0.5 bg-[#17122b] hover:bg-[#221a3f] text-slate-300 border border-[#382b63] rounded text-[10px] transition-colors"
                title={`Run ${preset}`}
              >
                {preset}
              </button>
            ))}
            <span className="text-slate-600 mx-1">|</span>
            {[
              { label: 'Codex CLI', bin: 'codex' },
              { label: 'Antigravity', bin: 'agy' },
              { label: 'Gemini CLI', bin: 'gemini' },
            ].map((agent) => (
              <button
                key={agent.bin}
                onClick={() => handleRunCommand(agent.bin)}
                className="px-2 py-0.5 bg-purple-500/15 hover:bg-purple-500/30 text-purple-200 border border-purple-500/40 rounded text-[10px] font-medium transition-colors"
                title={`cd into project and launch ${agent.label} (${agent.bin})`}
              >
                ⚡ {agent.label}
              </button>
            ))}
          </div>
        </div>

        <div className="flex items-center space-x-2">
          {isRunning && (
            <button
              onClick={handleStop}
              className="flex items-center space-x-1 px-2 py-0.5 bg-rose-500/20 hover:bg-rose-500/30 text-rose-300 border border-rose-500/40 rounded text-[11px] transition-colors"
              title="Stop Command"
            >
              <Square className="w-3 h-3" />
              <span>Stop</span>
            </button>
          )}

          <button
            onClick={handleClear}
            className="p-1 hover:bg-[#221a3f] hover:text-slate-200 rounded transition-colors"
            title="Clear Terminal"
          >
            <Trash2 className="w-3.5 h-3.5" />
          </button>

          <button
            onClick={onToggle}
            className="p-1 hover:bg-[#221a3f] hover:text-slate-200 rounded transition-colors"
            title="Collapse Terminal"
          >
            {isOpen ? <ChevronDown className="w-3.5 h-3.5" /> : <ChevronUp className="w-3.5 h-3.5" />}
          </button>
        </div>
      </div>

      {/* Output Console */}
      <div className="flex-1 overflow-y-auto p-3 space-y-1 font-mono text-[11px] leading-relaxed">
        {entries.map((entry) => (
          <div
            key={entry.id}
            className={`whitespace-pre-wrap ${
              entry.type === 'cmd'
                ? 'text-purple-300 font-semibold'
                : entry.type === 'stderr'
                ? 'text-rose-400'
                : entry.type === 'info'
                ? 'text-violet-400 italic'
                : 'text-slate-300'
            }`}
          >
            {entry.text}
          </div>
        ))}
        <div ref={bottomRef} />
      </div>

      {/* Command Input Prompt */}
      <div className="p-1.5 bg-[#0d0a1a] border-t border-[#261e42] flex items-center space-x-2 px-3">
        <span className="text-purple-400 font-bold">$</span>
        <input
          type="text"
          value={inputCommand}
          onChange={(e) => setInputCommand(e.target.value)}
          onKeyDown={handleKeyDown}
          placeholder="Type terminal command (e.g. npm run build, git status, clear)..."
          className="flex-1 bg-transparent border-none text-slate-200 text-xs focus:outline-none font-mono placeholder-slate-600"
        />
      </div>
    </div>
  );
};
