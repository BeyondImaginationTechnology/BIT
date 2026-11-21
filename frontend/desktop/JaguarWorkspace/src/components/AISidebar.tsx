import React, { useState, useEffect, useRef } from 'react';
import {
  Send,
  Square,
  Sparkles,
  FileCode2,
  Key,
  Globe,
  Plus,
  Trash2,
  Check,
  Copy,
  Play,
  FilePlus2,
  Wand2,
  Layers,
  History,
  X,
} from 'lucide-react';
import {
  ChatMessage,
  ChatSession,
  ContextFile,
  JaguarModelMeta,
  JaguarRuntimeMode,
} from '../types/workspace';
import { sendJaguarAiQuery } from '../services/jaguarAiService';

interface AISidebarProps {
  activeFileName?: string;
  activeFileContent?: string;
  availableFiles: ContextFile[];
  onApplyCodeToEditor: (code: string) => void;
  onCreateFileFromCode: (code: string, language?: string) => void;
  onRunCommandInTerminal: (command: string) => void;
  isOpen: boolean;
  onClose: () => void;
}

export const FREE_LLM_MODELS: JaguarModelMeta[] = [
  {
    id: 'gemini-3.8-flash',
    vendor: 'Google',
    provider: 'Gemini Cloud API',
    modelFamily: 'Gemini',
    modelName: 'Google Gemini 3.8 Flash (Primary)',
    version: '3.8.0',
    size: 'Ultra-Fast / High-Intelligence API',
    license: 'Google AI Terms',
    capability: 'Cloud / API Key',
    status: 'Ready',
  },
  {
    id: 'gemini-4-argon',
    vendor: 'Google',
    provider: 'Gemini Cloud API',
    modelFamily: 'Gemini',
    modelName: 'Google Gemini 4 Argon (Frontier Reasoning)',
    version: '4.0.0',
    size: 'Frontier Flagship API',
    license: 'Google AI Terms',
    capability: 'Cloud / API Key',
    status: 'Ready',
  },
  {
    id: 'gemini-3.5-flash-lite',
    vendor: 'Google',
    provider: 'Gemini Cloud API',
    modelFamily: 'Gemini',
    modelName: 'Google Gemini 3.5 Flash-Lite (Speed)',
    version: '3.5.0',
    size: 'Lightweight Fast API',
    license: 'Google AI Terms',
    capability: 'Cloud / API Key',
    status: 'Ready',
  },
  {
    id: 'gemini-2.5-flash',
    vendor: 'Google',
    provider: 'Gemini Cloud API',
    modelFamily: 'Gemini',
    modelName: 'Google Gemini 2.5 Flash',
    version: '2.5.0',
    size: 'Fast API (Transition)',
    license: 'Google AI Terms',
    capability: 'Cloud / API Key',
    status: 'Ready',
  },
  {
    id: 'jaguar-runtime-cloud',
    vendor: 'Beyond-1',
    provider: 'Jaguar Runtime',
    modelFamily: 'Jaguar',
    modelName: 'Beyond-1 Cloud Runtime',
    version: '0.5.2',
    size: 'Cloud Direct',
    license: 'Beyond-1 Terms',
    capability: 'Beyond-1 Cloud / Instant',
    status: 'Ready',
  },
  {
    id: 'jaguar-offline-assistant',
    vendor: 'Beyond-1',
    provider: 'Jaguar Offline Engine',
    modelFamily: 'Jaguar',
    modelName: 'Jaguar Adapter (Offline Ecosystem Engine)',
    version: '0.5.2',
    size: 'Zero Latency',
    license: 'Beyond-1 Terms',
    capability: '100% Offline / Zero Network',
    status: 'Local',
  },
  {
    id: 'openrouter-deepseek/deepseek-r1:free',
    vendor: 'DeepSeek',
    provider: 'Cloud',
    modelFamily: 'DeepSeek',
    modelName: 'DeepSeek R1',
    version: '1.0.0',
    size: 'Reasoning',
    license: 'MIT',
    capability: 'Cloud / Free Tier',
    status: 'Ready',
  },
  {
    id: 'openrouter-meta-llama/llama-3.3-70b-instruct:free',
    vendor: 'Meta',
    provider: 'Cloud',
    modelFamily: 'Llama',
    modelName: 'Meta Llama 3.3 70B',
    version: '3.3.0',
    size: '70B',
    license: 'Meta Llama 3.3',
    capability: 'Cloud / Free Tier',
    status: 'Ready',
  },
  {
    id: 'openrouter-qwen/qwen-2.5-coder-32b-instruct:free',
    vendor: 'Alibaba',
    provider: 'Cloud',
    modelFamily: 'Qwen',
    modelName: 'Qwen 2.5 Coder 32B',
    version: '2.5.0',
    size: '32B',
    license: 'Apache 2.0',
    capability: 'Cloud / Free Tier',
    status: 'Ready',
  },
  {
    id: 'groq-llama-3.3-70b-versatile',
    vendor: 'GroqCloud',
    provider: 'Cloud',
    modelFamily: 'Llama',
    modelName: 'Groq Llama 3.3',
    version: '3.3.0',
    size: '70B Ultra-Fast',
    license: 'Meta Llama 3.3',
    capability: 'Cloud / API Key',
    status: 'Ready',
  },
  {
    id: 'groq-deepseek-r1-distill-llama-70b',
    vendor: 'GroqCloud',
    provider: 'Cloud',
    modelFamily: 'DeepSeek',
    modelName: 'Groq DeepSeek R1',
    version: '1.0.0',
    size: '70B Reasoning',
    license: 'MIT',
    capability: 'Cloud / API Key',
    status: 'Ready',
  },
  {
    id: 'mistral-mistral-small-latest',
    vendor: 'Mistral AI',
    provider: 'Cloud',
    modelFamily: 'Phi',
    modelName: 'Mistral Small 3',
    version: '3.0.0',
    size: '24B',
    license: 'Apache 2.0',
    capability: 'Cloud / API Key',
    status: 'Ready',
  },
  {
    id: 'nvidia-meta/llama-3.1-70b-instruct',
    vendor: 'Nvidia NIM',
    provider: 'Cloud',
    modelFamily: 'Llama',
    modelName: 'Nvidia Llama 3.1 70B',
    version: '3.1.0',
    size: '70B GPU',
    license: 'Nvidia License',
    capability: 'Cloud / API Key',
    status: 'Ready',
  },
  {
    id: 'ollama-llama3.1',
    vendor: 'Meta',
    provider: 'Ollama Local',
    modelFamily: 'Llama',
    modelName: 'Ollama Local (Llama 3.1)',
    version: '3.1.0',
    size: '8B',
    license: 'Meta Llama 3.1',
    capability: '100% Local On-Device',
    status: 'Local',
  },
  {
    id: 'ollama-gemma2',
    vendor: 'Google',
    provider: 'Ollama Local',
    modelFamily: 'Gemma',
    modelName: 'Ollama Local (Gemma 2)',
    version: '2.0.0',
    size: '2B',
    license: 'Gemma Terms of Use',
    capability: '100% Local On-Device',
    status: 'Local',
  },
  {
    id: 'lm-studio-local',
    vendor: 'LM Studio',
    provider: 'LM Studio Server',
    modelFamily: 'OpenAI Format',
    modelName: 'LM Studio Local Server',
    version: '1.0.0',
    size: 'Custom Local',
    license: 'Local',
    capability: 'Local Server',
    status: 'Ready',
  },
  {
    id: 'jaguar-runtime-local',
    vendor: 'Beyond-1',
    provider: 'Jaguar Runtime',
    modelFamily: 'Jaguar',
    modelName: 'Jaguar Local (:8088)',
    version: '0.5.2',
    size: 'Llama 3.1 8B + LoRA',
    license: 'Beyond-1 Runtime',
    capability: '100% Local GPU (:8088)',
    status: 'Local',
  },
];

const SHELL_LANGS = new Set(['sh', 'bash', 'zsh', 'shell', 'cmd', 'bat', 'powershell', 'ps1', 'console']);

interface ParsedSegment {
  type: 'text' | 'code';
  content: string;
  language?: string;
}

function parseMessageSegments(raw: string): ParsedSegment[] {
  const segments: ParsedSegment[] = [];
  const regex = /```([a-zA-Z0-9_-]*)\n([\s\S]*?)```/g;
  let lastIndex = 0;
  let match: RegExpExecArray | null;

  while ((match = regex.exec(raw)) !== null) {
    if (match.index > lastIndex) {
      segments.push({
        type: 'text',
        content: raw.slice(lastIndex, match.index),
      });
    }
    segments.push({
      type: 'code',
      language: (match[1] || 'plaintext').toLowerCase(),
      content: match[2].replace(/\n$/, ''),
    });
    lastIndex = regex.lastIndex;
  }

  if (lastIndex < raw.length) {
    segments.push({
      type: 'text',
      content: raw.slice(lastIndex),
    });
  }

  return segments.length > 0 ? segments : [{ type: 'text', content: raw }];
}

function createInitialWelcomeMessage(): ChatMessage {
  return {
    id: 'welcome-1',
    role: 'assistant',
    content:
      '👋 **Jaguar Adapter & Gemini Workspace Engine** ready.\n\n' +
      '• **Offline Ecosystem Ready**: Ask about the **BIT Ecosystem**, **Jaguar Adapter**, **Beyond ID**, **BIT$ Wallet**, or generate code.\n' +
      '• **Live Google Cloud AI**: Click **Connect Key** above to link your free [Google AI Studio API Key](https://aistudio.google.com/app/apikey) for live Google Gemini 3.8 Flash & Gemini 4 Argon reasoning.',
    timestamp: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
  };
}

function createDefaultSession(modelId = 'gemini-3.8-flash', mode: JaguarRuntimeMode = 'code'): ChatSession {
  return {
    id: `session-${Date.now()}`,
    title: 'New Gemini Session',
    updatedAt: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
    mode,
    modelId,
    messages: [createInitialWelcomeMessage()],
  };
}

const STORAGE_SESSIONS_KEY = 'jaguar_workspace_chat_sessions_v2';

export const AISidebar: React.FC<AISidebarProps> = ({
  activeFileName,
  activeFileContent,
  availableFiles,
  onApplyCodeToEditor,
  onCreateFileFromCode,
  onRunCommandInTerminal,
  isOpen,
}) => {
  const [selectedModelId, setSelectedModelId] = useState<string>('gemini-3.8-flash');
  const [runtimeMode, setRuntimeMode] = useState<JaguarRuntimeMode>('code');
  const [apiKey, setApiKey] = useState<string>('');
  const [runtimeUrl, setRuntimeUrl] = useState<string>('http://127.0.0.1:8088');
  const [showApiKeyInput, setShowApiKeyInput] = useState<boolean>(false);

  const [sessions, setSessions] = useState<ChatSession[]>(() => {
    try {
      const saved = localStorage.getItem(STORAGE_SESSIONS_KEY);
      if (saved) {
        const parsed = JSON.parse(saved);
        if (Array.isArray(parsed) && parsed.length > 0) {
          // Auto-migrate legacy deprecated Gemini model IDs if present in saved sessions
          return parsed.map((s: ChatSession) => {
            if (s.modelId === 'gemini-2.0-flash' || s.modelId === 'gemini-1.5-flash' || s.modelId === 'gemini-1.5-pro') {
              return { ...s, modelId: 'gemini-3.8-flash' };
            }
            return s;
          });
        }
      }
    } catch {
      // ignore parse errors
    }
    return [createDefaultSession()];
  });
  const [activeSessionId, setActiveSessionId] = useState<string>(() => sessions[0]?.id || '');
  const [showHistoryDropdown, setShowHistoryDropdown] = useState<boolean>(false);

  const [inputText, setInputText] = useState('');
  const [isGenerating, setIsGenerating] = useState(false);
  const [includeActiveFile, setIncludeActiveFile] = useState(true);
  const [selectedContextPaths, setSelectedContextPaths] = useState<string[]>([]);
  const [showContextPicker, setShowContextPicker] = useState(false);
  const [copiedBlockKey, setCopiedBlockKey] = useState<string | null>(null);
  const [appliedBlockKey, setAppliedBlockKey] = useState<string | null>(null);

  const messagesEndRef = useRef<HTMLDivElement>(null);

  const activeSession =
    sessions.find((s) => s.id === activeSessionId) || sessions[0] || createDefaultSession();
  const messages = activeSession.messages;

  useEffect(() => {
    const savedKey =
      localStorage.getItem('gemini_api_key') || localStorage.getItem('jaguar_ai_api_key');
    if (savedKey) setApiKey(savedKey);
    const savedUrl = localStorage.getItem('jaguar_runtime_url');
    if (savedUrl) setRuntimeUrl(savedUrl);
  }, []);

  useEffect(() => {
    try {
      localStorage.setItem(STORAGE_SESSIONS_KEY, JSON.stringify(sessions.slice(0, 20)));
    } catch {
      // ignore storage quota errors
    }
  }, [sessions]);

  useEffect(() => {
    messagesEndRef.current?.scrollIntoView({ behavior: 'smooth' });
  }, [messages.length, isGenerating]);

  const handleSaveApiKey = (key: string) => {
    setApiKey(key);
    localStorage.setItem('gemini_api_key', key);
    localStorage.setItem('jaguar_ai_api_key', key);
  };

  const handleSaveRuntimeUrl = (url: string) => {
    setRuntimeUrl(url);
    localStorage.setItem('jaguar_runtime_url', url);
  };

  if (!isOpen) return null;

  const currentModelMeta =
    FREE_LLM_MODELS.find((m) => m.id === selectedModelId) || FREE_LLM_MODELS[0];

  const attachedContextFiles = availableFiles.filter((f) =>
    selectedContextPaths.includes(f.path)
  );

  const updateActiveSessionMessages = (
    updater: (prev: ChatMessage[]) => ChatMessage[],
    newTitleCandidate?: string
  ) => {
    setSessions((prev) =>
      prev.map((s) => {
        if (s.id !== activeSession.id) return s;
        const nextMessages = updater(s.messages);
        const title =
          s.title === 'New Jaguar Session' && newTitleCandidate
            ? newTitleCandidate.slice(0, 38)
            : s.title;
        return {
          ...s,
          title,
          mode: runtimeMode,
          modelId: selectedModelId,
          updatedAt: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
          messages: nextMessages,
        };
      })
    );
  };

  const handleNewSession = () => {
    const fresh = createDefaultSession(selectedModelId, runtimeMode);
    setSessions((prev) => [fresh, ...prev]);
    setActiveSessionId(fresh.id);
    setShowHistoryDropdown(false);
  };

  const handleDeleteSession = (id: string, e: React.MouseEvent) => {
    e.stopPropagation();
    setSessions((prev) => {
      const remaining = prev.filter((s) => s.id !== id);
      if (remaining.length === 0) {
        const fresh = createDefaultSession(selectedModelId, runtimeMode);
        setActiveSessionId(fresh.id);
        return [fresh];
      }
      if (activeSession.id === id) {
        setActiveSessionId(remaining[0].id);
      }
      return remaining;
    });
  };

  const toggleContextFile = (path: string) => {
    setSelectedContextPaths((prev) =>
      prev.includes(path) ? prev.filter((p) => p !== path) : [...prev, path]
    );
  };

  const handleCopyCode = (code: string, key: string) => {
    navigator.clipboard.writeText(code);
    setCopiedBlockKey(key);
    setTimeout(() => setCopiedBlockKey(null), 1600);
  };

  const handleApplyCode = (code: string, key: string) => {
    onApplyCodeToEditor(code);
    setAppliedBlockKey(key);
    setTimeout(() => setAppliedBlockKey(null), 1800);
  };

  const handleSend = async (overrideText?: string) => {
    const textToSend = overrideText || inputText;
    if (!textToSend.trim() || isGenerating) return;

    const userMsg: ChatMessage = {
      id: Date.now().toString(),
      role: 'user',
      content: textToSend,
      timestamp: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
      mode: runtimeMode,
    };

    const currentHistory = [...messages];
    updateActiveSessionMessages((prev) => [...prev, userMsg], textToSend);
    if (!overrideText) setInputText('');
    setIsGenerating(true);

    const responseText = await sendJaguarAiQuery({
      prompt: textToSend,
      modelId: selectedModelId,
      mode: runtimeMode,
      apiKey,
      runtimeUrl,
      activeFileName: includeActiveFile ? activeFileName : undefined,
      activeFileContent: includeActiveFile ? activeFileContent : undefined,
      contextFiles: attachedContextFiles,
      history: currentHistory,
    });

    const assistantMsg: ChatMessage = {
      id: (Date.now() + 1).toString(),
      role: 'assistant',
      content: responseText,
      timestamp: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
      modelUsed: currentModelMeta.modelName,
      mode: runtimeMode,
    };

    updateActiveSessionMessages((prev) => [...prev, assistantMsg]);
    setIsGenerating(false);
  };

  const handleStop = () => {
    setIsGenerating(false);
  };

  const quickPrompts = [
    'HTML5 Skeleton',
    'BIT Ecosystem',
    'Jaguar Adapter',
    'Fix Bugs',
    'Explain File',
  ];

  const totalContextChars =
    (includeActiveFile && activeFileContent ? activeFileContent.length : 0) +
    attachedContextFiles.reduce((acc, f) => acc + f.content.length, 0);

  return (
    <div className="w-96 bg-[#0d1322] border-l border-[#1e293b] flex flex-col h-full select-none shrink-0 z-10">
      {/* Header */}
      <div className="h-10 px-3 border-b border-[#1e293b] flex items-center justify-between">
        <div className="flex items-center space-x-2">
          <Sparkles className="w-4 h-4 text-amber-400" />
          <span className="text-xs font-bold tracking-wider text-slate-100 uppercase">
            Gemini AI Workspace
          </span>
        </div>

        <div className="flex items-center space-x-1.5">
          <button
            onClick={() => setShowHistoryDropdown(!showHistoryDropdown)}
            className="flex items-center space-x-1 px-1.5 py-0.5 rounded bg-[#162032] hover:bg-[#1e2d47] text-slate-300 border border-[#2d3f5e] text-[10px]"
            title="Chat Sessions History"
          >
            <History className="w-3 h-3 text-amber-400" />
            <span>{sessions.length}</span>
          </button>

          <button
            onClick={handleNewSession}
            className="p-1 rounded bg-[#162032] hover:bg-[#1e2d47] text-amber-400 border border-[#2d3f5e]"
            title="New Chat Session"
          >
            <Plus className="w-3 h-3" />
          </button>

          <div className="flex items-center space-x-1 text-[10px] bg-gradient-to-r from-amber-500/15 to-sky-500/15 text-amber-300 border border-amber-500/30 px-2 py-0.5 rounded font-mono font-medium">
            <Sparkles className="w-3 h-3 text-amber-400" />
            <span>{currentModelMeta.modelName.includes('Gemini') ? currentModelMeta.modelName.replace('Google ', '') : currentModelMeta.modelFamily}</span>
          </div>
        </div>
      </div>

      {/* Chat Sessions Dropdown */}
      {showHistoryDropdown && (
        <div className="bg-[#080c14] border-b border-[#1e293b] p-2 space-y-1 max-h-44 overflow-y-auto text-xs">
          <div className="flex items-center justify-between text-[10px] text-slate-400 uppercase font-semibold px-1 pb-1">
            <span>Saved Chat Threads</span>
            <button
              onClick={handleNewSession}
              className="text-amber-400 hover:underline flex items-center space-x-0.5"
            >
              <Plus className="w-3 h-3" />
              <span>New</span>
            </button>
          </div>
          {sessions.map((s) => (
            <div
              key={s.id}
              onClick={() => {
                setActiveSessionId(s.id);
                setShowHistoryDropdown(false);
              }}
              className={`flex items-center justify-between px-2 py-1.5 rounded cursor-pointer ${
                s.id === activeSession.id
                  ? 'bg-amber-500/20 text-amber-300 border border-amber-500/30'
                  : 'hover:bg-[#162032] text-slate-300'
              }`}
            >
              <div className="truncate pr-2">
                <div className="font-medium truncate text-[11px]">{s.title}</div>
                <div className="text-[9px] text-slate-500 font-mono">
                  {s.mode.toUpperCase()} · {s.messages.length} msgs · {s.updatedAt}
                </div>
              </div>
              <button
                onClick={(e) => handleDeleteSession(s.id, e)}
                className="p-1 text-slate-500 hover:text-rose-400 rounded"
                title="Delete Thread"
              >
                <Trash2 className="w-3 h-3" />
              </button>
            </div>
          ))}
        </div>
      )}

      {/* Mode, Model Selector & Context Controls */}
      <div className="p-2.5 border-b border-[#1e293b] bg-[#0b0f19] space-y-2 text-xs">
        {/* Jaguar Thinking Mode Tabs (Explain / Build / Code) */}
        <div className="grid grid-cols-3 gap-1 p-0.5 bg-[#121b2d] border border-[#23334d] rounded-lg">
          {(['explain', 'build', 'code'] as JaguarRuntimeMode[]).map((mode) => (
            <button
              key={mode}
              onClick={() => setRuntimeMode(mode)}
              className={`py-1 rounded-md text-[11px] font-semibold uppercase tracking-wider transition-colors ${
                runtimeMode === mode
                  ? 'bg-amber-500 text-slate-950 shadow-sm'
                  : 'text-slate-400 hover:text-slate-200'
              }`}
            >
              {mode}
            </button>
          ))}
        </div>

        <div className="flex items-center justify-between text-slate-400">
          <span className="flex items-center space-x-1 text-[11px]">
            <Globe className="w-3.5 h-3.5 text-sky-400" />
            <span>Active Model</span>
          </span>
          <button
            onClick={() => setShowApiKeyInput(!showApiKeyInput)}
            className="flex items-center space-x-1 text-amber-400 text-[11px] hover:text-amber-300"
            title="Configure Gemini API Key"
          >
            <Key className="w-3 h-3" />
            <span>
              {selectedModelId.startsWith('gemini')
                ? apiKey
                  ? 'Gemini Connected'
                  : 'Connect Key'
                : 'API Key'}
            </span>
          </button>
        </div>

        {/* Runtime Token / API Key Input Bar */}
        {showApiKeyInput && (
          <div className="p-2 bg-[#162032] border border-amber-500/40 rounded space-y-1.5">
            {selectedModelId === 'jaguar-runtime-local' && (
              <>
                <div className="text-[10px] text-amber-300 font-semibold">
                  Local Jaguar Runtime URL:
                </div>
                <input
                  type="text"
                  value={runtimeUrl}
                  onChange={(e) => handleSaveRuntimeUrl(e.target.value)}
                  placeholder="http://127.0.0.1:8088"
                  className="w-full bg-[#0b0f19] border border-[#2d3f5e] rounded px-2 py-1 text-xs text-slate-100 font-mono focus:outline-none focus:border-amber-400"
                />
              </>
            )}
            <div className="text-[10px] text-amber-300 font-semibold flex items-center justify-between">
              <span>
                {selectedModelId.startsWith('gemini')
                  ? 'Google Gemini API Key:'
                  : selectedModelId === 'jaguar-runtime-local'
                  ? 'JAGUAR_RUNTIME_TOKEN:'
                  : 'Provider API Key:'}
              </span>
              {selectedModelId.startsWith('gemini') ? (
                <a
                  href="https://aistudio.google.com/app/apikey"
                  target="_blank"
                  rel="noreferrer"
                  className="text-sky-400 hover:underline text-[9px]"
                  title="Get free API key at Google AI Studio"
                >
                  Get Free Key ↗
                </a>
              ) : (
                <span className="text-slate-400 text-[9px]">Saved locally</span>
              )}
            </div>
            <input
              type="password"
              value={apiKey}
              onChange={(e) => handleSaveApiKey(e.target.value)}
              placeholder={
                selectedModelId.startsWith('gemini')
                  ? 'Paste AIzaSy... (Gemini key)'
                  : selectedModelId === 'jaguar-runtime-local'
                  ? 'Paste JAGUAR_RUNTIME_TOKEN...'
                  : 'Paste API Key here...'
              }
              className="w-full bg-[#0b0f19] border border-[#2d3f5e] rounded px-2 py-1 text-xs text-slate-100 font-mono focus:outline-none focus:border-amber-400"
            />
          </div>
        )}

        <select
          value={selectedModelId}
          onChange={(e) => setSelectedModelId(e.target.value)}
          aria-label="Select Active Model"
          className="w-full bg-[#162032] border border-[#2d3f5e] rounded px-2 py-1 text-xs text-slate-200 focus:outline-none focus:border-amber-400 font-sans"
        >
          {FREE_LLM_MODELS.map((m) => (
            <option key={m.id} value={m.id}>
              {m.modelName}
            </option>
          ))}
        </select>

        {selectedModelId.startsWith('gemini') && !apiKey && (
          <div className="flex items-center justify-between px-2 py-1.5 bg-amber-500/10 border border-amber-500/30 rounded text-[10px] text-amber-300">
            <span className="truncate pr-1">⚡ Jaguar Adapter: Offline & Ecosystem Ready</span>
            <button
              onClick={() => setShowApiKeyInput(true)}
              className="px-2 py-0.5 bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold rounded text-[9px] transition-colors shrink-0"
              title="Connect free Google Gemini API Key"
            >
              Connect Gemini Key
            </button>
          </div>
        )}
        {selectedModelId.startsWith('gemini') && apiKey && (
          <div className="flex items-center justify-between px-2 py-1 bg-emerald-500/10 border border-emerald-500/30 rounded text-[10px] text-emerald-300">
            <span>✨ {currentModelMeta.modelName.replace('Google ', '')} Connected</span>
            <span className="text-[9px] text-emerald-400 font-mono">Live Google Cloud API</span>
          </div>
        )}

        {/* Active File + Multi-file Context Bar */}
        <div className="space-y-1.5 pt-0.5">
          <div className="flex items-center justify-between">
            {activeFileName ? (
              <label className="flex items-center space-x-1.5 text-slate-300 cursor-pointer truncate">
                <input
                  type="checkbox"
                  checked={includeActiveFile}
                  onChange={(e) => setIncludeActiveFile(e.target.checked)}
                  className="rounded bg-[#162032] border-[#2d3f5e] text-amber-500 focus:ring-0"
                />
                <FileCode2 className="w-3.5 h-3.5 text-amber-400 shrink-0" />
                <span className="truncate text-[11px]" title={activeFileName}>
                  {activeFileName}
                </span>
              </label>
            ) : (
              <span className="text-[11px] text-slate-500">No active editor file</span>
            )}

            <button
              onClick={() => setShowContextPicker(!showContextPicker)}
              className="flex items-center space-x-1 px-1.5 py-0.5 rounded bg-[#162032] hover:bg-[#1e2d47] border border-[#2d3f5e] text-[10px] text-amber-300 shrink-0"
              title="Attach additional workspace files to prompt context"
            >
              <Layers className="w-3 h-3" />
              <span>+ Files ({attachedContextFiles.length})</span>
            </button>
          </div>

          {/* Attached extra file chips */}
          {attachedContextFiles.length > 0 && (
            <div className="flex flex-wrap gap-1">
              {attachedContextFiles.map((f) => (
                <span
                  key={f.path}
                  className="inline-flex items-center space-x-1 px-1.5 py-0.5 bg-amber-500/15 border border-amber-500/30 rounded text-[10px] text-amber-200 font-mono"
                >
                  <span className="truncate max-w-[120px]">{f.name}</span>
                  <button
                    onClick={() => toggleContextFile(f.path)}
                    className="hover:text-rose-300"
                    title="Remove file from context"
                  >
                    <X className="w-2.5 h-2.5" />
                  </button>
                </span>
              ))}
            </div>
          )}

          {/* Multi-file picker list */}
          {showContextPicker && (
            <div className="p-2 bg-[#080c14] border border-[#2d3f5e] rounded max-h-32 overflow-y-auto space-y-1">
              <div className="text-[10px] text-slate-400 font-semibold flex items-center justify-between">
                <span>Select workspace files for context:</span>
                <span className="font-mono text-amber-400">
                  {(totalContextChars / 1000).toFixed(1)}k chars
                </span>
              </div>
              {availableFiles.length === 0 ? (
                <div className="text-[10px] text-slate-500 py-1">
                  Open files in the workspace to attach context.
                </div>
              ) : (
                availableFiles.map((file) => {
                  const checked = selectedContextPaths.includes(file.path);
                  return (
                    <label
                      key={file.path}
                      className="flex items-center justify-between px-1.5 py-1 hover:bg-[#162032] rounded cursor-pointer text-[11px]"
                    >
                      <div className="flex items-center space-x-1.5 truncate">
                        <input
                          type="checkbox"
                          checked={checked}
                          onChange={() => toggleContextFile(file.path)}
                          className="rounded bg-[#162032] border-[#2d3f5e] text-amber-500"
                        />
                        <span className="text-slate-200 truncate">{file.name}</span>
                      </div>
                      <span className="text-[9px] text-slate-500 font-mono">
                        {file.content.length}c
                      </span>
                    </label>
                  );
                })
              )}
            </div>
          )}
        </div>
      </div>

      {/* Chat Messages */}
      <div className="flex-1 overflow-y-auto p-3 space-y-3">
        {messages.map((msg) => {
          const segments =
            msg.role === 'assistant'
              ? parseMessageSegments(msg.content)
              : [{ type: 'text' as const, content: msg.content }];

          return (
            <div
              key={msg.id}
              className={`p-2.5 rounded-lg text-xs space-y-2 ${
                msg.role === 'user'
                  ? 'bg-amber-500/15 border border-amber-500/30 text-amber-100 ml-4'
                  : 'bg-[#162032] border border-[#2d3f5e] text-slate-200 mr-1'
              }`}
            >
              <div className="flex items-center justify-between text-[10px] text-slate-400 font-mono">
                <span className="font-semibold text-slate-300">
                  {msg.role === 'user' ? 'You' : 'Jaguar Runtime'}
                  {msg.mode && (
                    <span className="ml-1.5 px-1 py-0.2 bg-amber-500/10 text-amber-300 border border-amber-500/20 rounded uppercase text-[9px]">
                      {msg.mode}
                    </span>
                  )}
                </span>
                <span>{msg.timestamp}</span>
              </div>

              {segments.map((seg, idx) => {
                if (seg.type === 'text') {
                  return (
                    <p
                      key={idx}
                      className="whitespace-pre-wrap leading-relaxed font-sans text-xs"
                    >
                      {seg.content.trim()}
                    </p>
                  );
                }

                const blockKey = `${msg.id}-${idx}`;
                const isShell = SHELL_LANGS.has(seg.language || '');
                const isCopied = copiedBlockKey === blockKey;
                const isApplied = appliedBlockKey === blockKey;

                return (
                  <div
                    key={idx}
                    className="rounded-md overflow-hidden border border-[#2d3f5e] bg-[#080c14] my-1.5"
                  >
                    <div className="px-2 py-1 bg-[#0d1322] border-b border-[#1e293b] flex items-center justify-between gap-1 flex-wrap">
                      <span className="text-[10px] font-mono text-amber-400 uppercase">
                        {seg.language || 'code'}
                      </span>
                      <div className="flex items-center space-x-1">
                        <button
                          onClick={() => handleCopyCode(seg.content, blockKey)}
                          className="flex items-center space-x-1 px-1.5 py-0.5 rounded bg-[#162032] hover:bg-[#23334d] text-slate-300 text-[10px] transition-colors"
                          title="Copy snippet"
                        >
                          {isCopied ? (
                            <Check className="w-3 h-3 text-emerald-400" />
                          ) : (
                            <Copy className="w-3 h-3" />
                          )}
                          <span>{isCopied ? 'Copied' : 'Copy'}</span>
                        </button>

                        {isShell ? (
                          <button
                            onClick={() => onRunCommandInTerminal(seg.content)}
                            className="flex items-center space-x-1 px-1.5 py-0.5 rounded bg-emerald-500/20 hover:bg-emerald-500/30 text-emerald-300 border border-emerald-500/30 text-[10px] transition-colors"
                            title="Run command in Jaguar Terminal"
                          >
                            <Play className="w-3 h-3" />
                            <span>Run</span>
                          </button>
                        ) : (
                          <>
                            <button
                              onClick={() => handleApplyCode(seg.content, blockKey)}
                              disabled={!activeFileName}
                              className="flex items-center space-x-1 px-1.5 py-0.5 rounded bg-amber-500/20 hover:bg-amber-500/30 disabled:opacity-40 text-amber-300 border border-amber-500/30 text-[10px] transition-colors"
                              title={
                                activeFileName
                                  ? `Apply code to ${activeFileName}`
                                  : 'Open a file tab to apply code'
                              }
                            >
                              {isApplied ? (
                                <Check className="w-3 h-3 text-emerald-400" />
                              ) : (
                                <Wand2 className="w-3 h-3" />
                              )}
                              <span>{isApplied ? 'Applied!' : 'Apply'}</span>
                            </button>

                            <button
                              onClick={() => onCreateFileFromCode(seg.content, seg.language)}
                              className="flex items-center space-x-1 px-1.5 py-0.5 rounded bg-[#162032] hover:bg-[#23334d] text-sky-300 border border-sky-500/30 text-[10px] transition-colors"
                              title="Open snippet in new editor tab"
                            >
                              <FilePlus2 className="w-3 h-3" />
                              <span>New Tab</span>
                            </button>
                          </>
                        )}
                      </div>
                    </div>
                    <pre className="p-2.5 text-[11px] font-mono text-slate-200 overflow-x-auto leading-relaxed">
                      <code>{seg.content}</code>
                    </pre>
                  </div>
                );
              })}
            </div>
          );
        })}

        {isGenerating && (
          <div className="p-2.5 rounded-lg text-xs bg-[#162032] border border-amber-500/30 text-amber-300 flex items-center space-x-2 animate-pulse">
            <Sparkles className="w-4 h-4 text-amber-400 animate-spin" />
            <span>
              Gemini ({runtimeMode.toUpperCase()}) is querying {currentModelMeta.modelName}...
            </span>
          </div>
        )}
        <div ref={messagesEndRef} />
      </div>

      {/* Quick Prompts */}
      <div className="p-2 border-t border-[#1e293b] bg-[#0b0f19]">
        <div className="text-[10px] uppercase font-semibold text-slate-400 mb-1.5 flex items-center justify-between">
          <span>Quick Actions ({runtimeMode})</span>
          <Sparkles className="w-3 h-3 text-amber-400" />
        </div>
        <div className="flex flex-wrap gap-1">
          {quickPrompts.map((prompt) => (
            <button
              key={prompt}
              onClick={() => handleSend(prompt)}
              className="px-2 py-1 bg-[#162032] hover:bg-[#23334d] border border-[#2d3f5e] rounded text-[10px] text-slate-300 font-sans transition-colors"
            >
              {prompt}
            </button>
          ))}
        </div>
      </div>

      {/* Composer Input */}
      <div className="p-2.5 bg-[#0b0f19] border-t border-[#1e293b] flex items-center space-x-2">
        <textarea
          rows={2}
          value={inputText}
          onChange={(e) => setInputText(e.target.value)}
          onKeyDown={(e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
              e.preventDefault();
              handleSend();
            }
          }}
          placeholder={`Ask Gemini (${runtimeMode}) or workspace assistant...`}
          className="flex-1 bg-[#162032] border border-[#2d3f5e] rounded p-2 text-xs text-slate-100 placeholder-slate-500 focus:outline-none focus:border-amber-400 resize-none font-sans"
        />

        {isGenerating ? (
          <button
            onClick={handleStop}
            className="p-2.5 bg-rose-500/20 hover:bg-rose-500/30 text-rose-300 border border-rose-500/40 rounded transition-colors"
            title="Stop Generation"
          >
            <Square className="w-4 h-4" />
          </button>
        ) : (
          <button
            onClick={() => handleSend()}
            disabled={!inputText.trim()}
            className="p-2.5 bg-amber-500 hover:bg-amber-400 disabled:opacity-40 text-slate-950 font-bold rounded transition-colors"
            title="Send Prompt"
          >
            <Send className="w-4 h-4" />
          </button>
        )}
      </div>
    </div>
  );
};

