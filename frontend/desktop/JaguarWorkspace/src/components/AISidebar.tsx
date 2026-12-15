import React, { useState, useEffect, useRef, useMemo } from 'react';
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
  Layers,
  History,
  X,
  ChevronDown,
  AlertCircle,
  ExternalLink,
  Zap,
  MoreVertical,
  Terminal,
  ImagePlus,
} from 'lucide-react';
import {
  ChatImageAttachment,
  ChatMessage,
  ChatSession,
  ContextFile,
  FileNode,
  JaguarModelMeta,
  JaguarRuntimeMode,
  getLanguageFromPath,
} from '../types/workspace';

const DIAMOND_SNOW_FLAKES = [
  { left: '6%', size: 10, duration: '13s', delay: '-2s', opacity: 0.16, sway: '12px' },
  { left: '14%', size: 8, duration: '16s', delay: '-8s', opacity: 0.12, sway: '-10px' },
  { left: '23%', size: 12, duration: '12s', delay: '-4s', opacity: 0.18, sway: '14px' },
  { left: '32%', size: 9, duration: '17s', delay: '-11s', opacity: 0.11, sway: '-12px' },
  { left: '41%', size: 11, duration: '14s', delay: '-6s', opacity: 0.15, sway: '8px' },
  { left: '52%', size: 8, duration: '15s', delay: '-13s', opacity: 0.13, sway: '-9px' },
  { left: '61%', size: 13, duration: '11.5s', delay: '-3s', opacity: 0.19, sway: '13px' },
  { left: '70%', size: 9, duration: '16.5s', delay: '-9s', opacity: 0.12, sway: '-11px' },
  { left: '79%', size: 11, duration: '13.5s', delay: '-5s', opacity: 0.16, sway: '10px' },
  { left: '88%', size: 8, duration: '15.5s', delay: '-12s', opacity: 0.13, sway: '-8px' },
  { left: '94%', size: 10, duration: '12.5s', delay: '-7s', opacity: 0.15, sway: '9px' },
];

const DiamondSnowBackdrop: React.FC = () => (
  <div aria-hidden="true" className="pointer-events-none absolute inset-0 overflow-hidden z-0">
    {DIAMOND_SNOW_FLAKES.map((flake, idx) => (
      <svg
        key={idx}
        viewBox="0 0 24 24"
        width={flake.size}
        height={flake.size}
        className="diamond-snow-flake text-purple-300"
        style={
          {
            left: flake.left,
            '--diamond-duration': flake.duration,
            '--diamond-delay': flake.delay,
            '--diamond-opacity': flake.opacity,
            '--diamond-sway': flake.sway,
          } as React.CSSProperties
        }
      >
        <path
          d="M12 2L14.4 9.6L22 12L14.4 14.4L12 22L9.6 14.4L2 12L9.6 9.6L12 2Z"
          fill="currentColor"
        />
      </svg>
    ))}
  </div>
);

const AtomLoadingIcon: React.FC = () => (
  <svg
    viewBox="0 0 32 32"
    className="w-5 h-5 text-purple-400 shrink-0"
    aria-hidden="true"
  >
    <g className="atom-spin" fill="none" stroke="currentColor" strokeWidth="1.5">
      <ellipse cx="16" cy="16" rx="12" ry="4.5" transform="rotate(0 16 16)" opacity="0.9" />
      <ellipse cx="16" cy="16" rx="12" ry="4.5" transform="rotate(60 16 16)" opacity="0.75" />
      <ellipse cx="16" cy="16" rx="12" ry="4.5" transform="rotate(120 16 16)" opacity="0.6" />
    </g>
    <circle cx="16" cy="16" r="2.6" fill="currentColor" />
  </svg>
);
import {
  sendJaguarAiQuery,
  prewarmJaguarCloudEndpoint,
  buildWorkspaceProjectOverview,
  checkJaguarRuntimeHealth,
  checkJaguarLocalHealth,
  resolveJaguarModalUrl,
  JAGUAR_LOCAL_RUNTIME_DEFAULTS,
  JAGUAR_MODAL_ENDPOINTS,
  JAGUAR_MODAL_URL_STORAGE_PREFIX,
  RuntimeHealthStatus,
} from '../services/jaguarAiService';
import { readTextFile } from '../services/tauriFs';
import { BEYOND_ADMIN_KEYS_EVENT, BeyondAdminKeys } from '../services/beyondAdminAuthService';
import { BeyondBrowserCommand, BeyondBrowserState } from './BeyondBrowserPanel';
import { fetchGitHubFileContent } from '../services/githubService';

async function readWorkspaceOrGitHubFile(filePath: string, githubToken?: string): Promise<string> {
  const ghMatch = filePath.match(/^github:\/\/([^/]+)\/([^@]+)@([^/]+)\/(.+)$/);
  if (ghMatch) {
    const [, owner, repo, branch, innerPath] = ghMatch;
    const res = await fetchGitHubFileContent(owner, repo, branch, innerPath, githubToken);
    return res.content;
  }
  return readTextFile(filePath);
}

const SENSITIVE_FILE_RE = /(live\.php|\.env|secret|credential|private|\.pem$|\.key$|\.pfx$)/i;
const ROOT_MANIFEST_NAMES = new Set([
  'readme.md',
  'package.json',
  'composer.json',
  'cargo.toml',
  'codemagic.yaml',
  'content_rights.md',
  'deploy-production.sh',
]);

function flattenWorkspaceFiles(nodes: FileNode[] = [], limit = 150): FileNode[] {
  const files: FileNode[] = [];
  const walk = (list: FileNode[]) => {
    for (const node of list) {
      if (files.length >= limit) return;
      if (node.isFolder) {
        if (node.children) walk(node.children);
      } else {
        files.push(node);
      }
    }
  };
  walk(nodes);
  return files;
}

interface AISidebarProps {
  currentFolder?: string;
  fileTree?: FileNode[];
  activeFileName?: string;
  activeFileContent?: string;
  availableFiles: ContextFile[];
  githubToken?: string;
  isFullChatMode?: boolean;
  isBrowserMode?: boolean;
  browserState?: BeyondBrowserState | null;
  onRunBrowserAction?: (cmd: Omit<BeyondBrowserCommand, 'id'>) => void;
  onApplyCodeToEditor: (code: string, language: string) => string | null;
  onCreateFileFromCode: (code: string, language?: string) => void;
  onRunCommandInTerminal: (command: string) => void;
  isOpen: boolean;
  onClose?: () => void;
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
    capability: 'Cloud / Free Tier',
    status: 'Ready',
  },
  {
    id: 'jaguar-modal-gpt-oss-20b',
    vendor: 'OpenAI (Open-Weight)',
    provider: 'Beyond-1 Modal GPU',
    modelFamily: 'GPT-OSS 20B',
    modelName: 'GPT-OSS 20B (Beyond-1 Modal)',
    version: '20b',
    size: '20B Open-Weight / Fast Reasoning',
    license: 'Apache 2.0',
    capability: 'Cloud / Free Tier',
    status: 'Ready',
  },
  {
    id: 'jaguar-modal-gpt-oss-120b',
    vendor: 'OpenAI (Open-Weight)',
    provider: 'Beyond-1 Modal GPU',
    modelFamily: 'GPT-OSS 120B',
    modelName: 'GPT-OSS 120B (Beyond-1 Modal Flagship)',
    version: '120b',
    size: '120B Open-Weight / Deep Reasoning',
    license: 'Apache 2.0',
    capability: 'Cloud / Free Tier',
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
    id: 'jaguar-runtime-cloud',
    vendor: 'Beyond-1',
    provider: 'Jaguar Runtime',
    modelFamily: 'Jaguar',
    modelName: 'Beyond-1 Cloud Runtime (8B)',
    version: '0.5.2',
    size: 'Llama 3.1 8B + LoRA / L4',
    license: 'Beyond-1 Terms',
    capability: 'Beyond-1 Cloud / Instant',
    status: 'Ready',
  },
  {
    id: 'openrouter-deepseek/deepseek-r1:free',
    vendor: 'DeepSeek',
    provider: 'OpenRouter',
    modelFamily: 'DeepSeek',
    modelName: 'DeepSeek R1',
    version: '1.0.0',
    size: 'Reasoning',
    license: 'MIT',
    capability: 'Cloud / API Key',
    status: 'Ready',
  },
  {
    id: 'openrouter-meta-llama/llama-3.3-70b-instruct:free',
    vendor: 'Meta',
    provider: 'OpenRouter',
    modelFamily: 'Llama',
    modelName: 'Meta Llama 3.3 70B',
    version: '3.3.0',
    size: '70B Instruct',
    license: 'Meta Llama 3.3',
    capability: 'Cloud / API Key',
    status: 'Ready',
  },
  {
    id: 'openrouter-qwen/qwen-2.5-coder-32b-instruct:free',
    vendor: 'Alibaba',
    provider: 'OpenRouter',
    modelFamily: 'Qwen',
    modelName: 'Qwen 2.5 Coder 32B',
    version: '2.5.0',
    size: '32B Coder',
    license: 'Apache 2.0',
    capability: 'Cloud / API Key',
    status: 'Ready',
  },
  {
    id: 'groq-llama-3.3-70b-versatile',
    vendor: 'GroqCloud',
    provider: 'Groq API',
    modelFamily: 'Llama',
    modelName: 'Groq Llama 3.3',
    version: '3.3.0',
    size: '70B Ultra-Fast LPU',
    license: 'Meta Llama 3.3',
    capability: 'Cloud / API Key',
    status: 'Ready',
  },
  {
    id: 'groq-deepseek-r1-distill-llama-70b',
    vendor: 'GroqCloud',
    provider: 'Groq API',
    modelFamily: 'DeepSeek',
    modelName: 'Groq DeepSeek R1',
    version: '1.0.0',
    size: '70B Reasoning LPU',
    license: 'MIT',
    capability: 'Cloud / API Key',
    status: 'Ready',
  },
  {
    id: 'mistral-mistral-small-latest',
    vendor: 'Mistral AI',
    provider: 'Mistral API',
    modelFamily: 'Phi',
    modelName: 'Mistral Small 3',
    version: '3.0.0',
    size: '24B Reasoning',
    license: 'Apache 2.0',
    capability: 'Cloud / API Key',
    status: 'Ready',
  },
  {
    id: 'nvidia-meta/llama-3.1-70b-instruct',
    vendor: 'Nvidia NIM',
    provider: 'Nvidia Cloud',
    modelFamily: 'Llama',
    modelName: 'Nvidia Llama 3.1 70B',
    version: '3.1.0',
    size: '70B TensorRT',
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
    size: '8B Local GGUF',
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
    size: '2B Local GGUF',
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
    size: 'Custom Local Port 1234',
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
  {
    id: 'jaguar-runtime-local-30b',
    vendor: 'Beyond-1',
    provider: 'Jaguar Runtime',
    modelFamily: 'Nemotron',
    modelName: 'Nemotron 3 30B Local (:8089)',
    version: '3.0',
    size: 'Nemotron 3 Nano 30B-A3B',
    license: 'NVIDIA Open Model License',
    capability: '100% Local GPU (:8089)',
    status: 'Local',
  },
  {
    id: 'jaguar-modal-gemma-12b',
    vendor: 'Beyond-1',
    provider: 'Jaguar Runtime',
    modelFamily: 'Gemma',
    modelName: 'Gemma 3 12B (Beyond-1 Cloud)',
    version: '3.0',
    size: 'Gemma 3 12B IT / L4',
    license: 'Gemma Terms of Use',
    capability: 'Beyond-1 Cloud / Modal',
    status: 'Ready',
  },
  {
    id: 'jaguar-modal-nemotron-30b',
    vendor: 'Beyond-1',
    provider: 'Jaguar Runtime',
    modelFamily: 'Nemotron',
    modelName: 'Nemotron 3 30B (Beyond-1 Cloud)',
    version: '3.0',
    size: 'Nemotron 3 Nano 30B-A3B / A100',
    license: 'NVIDIA Open Model License',
    capability: 'Beyond-1 Cloud / Modal',
    status: 'Ready',
  },
  {
    id: 'jaguar-modal-llama-70b',
    vendor: 'Beyond-1',
    provider: 'Jaguar Runtime',
    modelFamily: 'Llama',
    modelName: 'Llama 3.3 70B (Beyond-1 Cloud Flagship)',
    version: '3.3',
    size: 'Llama 3.3 70B Instruct / A100-80GB',
    license: 'Llama 3.3 Community License',
    capability: 'Beyond-1 Cloud / Modal',
    status: 'Ready',
  },
];

export type ModelAvailabilityStatus = 'ready' | 'needs_key' | 'needs_local';

interface ModelWithAvailability extends JaguarModelMeta {
  availability: ModelAvailabilityStatus;
  statusBadge: string;
  keyLabel?: string;
  keyHelpUrl?: string;
  storageKey?: string;
}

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

function renderInlineTokens(line: string, keyPrefix: string): React.ReactNode[] {
  const tokens: React.ReactNode[] = [];
  const tokenRe = /(\*\*[^*]+\*\*|`[^`]+`|\[([^\]]+)\]\((https?:\/\/[^\s)]+)\))/g;
  let last = 0;
  let m: RegExpExecArray | null;
  let idx = 0;

  while ((m = tokenRe.exec(line)) !== null) {
    if (m.index > last) {
      tokens.push(line.slice(last, m.index));
    }
    const full = m[0];
    if (full.startsWith('**') && full.endsWith('**')) {
      tokens.push(
        <strong key={`${keyPrefix}-b-${idx++}`} className="font-semibold text-slate-100">
          {full.slice(2, -2)}
        </strong>
      );
    } else if (full.startsWith('`') && full.endsWith('`')) {
      tokens.push(
        <code
          key={`${keyPrefix}-c-${idx++}`}
          className="px-1 py-0.5 rounded bg-[#090714] border border-[#382b63] text-purple-300 font-mono text-[11px]"
        >
          {full.slice(1, -1)}
        </code>
      );
    } else if (m[2] && m[3]) {
      tokens.push(
        <a
          key={`${keyPrefix}-a-${idx++}`}
          href={m[3]}
          target="_blank"
          rel="noreferrer"
          className="text-purple-300 underline hover:text-purple-200"
        >
          {m[2]}
        </a>
      );
    }
    last = tokenRe.lastIndex;
  }
  if (last < line.length) {
    tokens.push(line.slice(last));
  }
  return tokens;
}

function renderFormattedText(text: string): React.ReactNode {
  const lines = text.split('\n');
  return lines.map((line, i) => {
    const headingMatch = line.match(/^(#{1,4})\s+(.+)$/);
    if (headingMatch) {
      return (
        <div key={i} className="font-semibold text-purple-200 text-[13px] pt-1">
          {renderInlineTokens(headingMatch[2], `h-${i}`)}
        </div>
      );
    }
    return (
      <React.Fragment key={i}>
        {renderInlineTokens(line, `l-${i}`)}
        {i < lines.length - 1 ? '\n' : null}
      </React.Fragment>
    );
  });
}

function createDefaultSession(modelId = 'gemini-3.8-flash', mode: JaguarRuntimeMode = 'code'): ChatSession {
  return {
    id: `session-${Date.now()}`,
    title: 'New Jaguar Session',
    updatedAt: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
    mode,
    modelId,
    messages: [],
  };
}

const STORAGE_SESSIONS_KEY = 'jaguar_workspace_chat_sessions_v2';

function parseBrowserCommand(raw: string): Omit<BeyondBrowserCommand, 'id'> | null {
  try {
    const parsed = JSON.parse(raw.trim());
    if (!parsed || typeof parsed.action !== 'string') return null;
    const action = parsed.action.toLowerCase();
    if (!['navigate', 'new_tab', 'reload', 'back', 'forward', 'close_tab', 'vpn'].includes(action)) {
      return null;
    }
    return {
      action: action as BeyondBrowserCommand['action'],
      url: typeof parsed.url === 'string' ? parsed.url : undefined,
      enabled: typeof parsed.enabled === 'boolean' ? parsed.enabled : undefined,
    };
  } catch {
    return null;
  }
}

export const AISidebar: React.FC<AISidebarProps> = ({
  currentFolder,
  fileTree,
  activeFileName,
  activeFileContent,
  availableFiles,
  githubToken,
  isFullChatMode = false,
  isBrowserMode = false,
  browserState = null,
  onRunBrowserAction,
  onApplyCodeToEditor,
  onCreateFileFromCode,
  onRunCommandInTerminal,
  isOpen,
  onClose,
}) => {
  const [selectedModelId, setSelectedModelId] = useState<string>('jaguar-modal-llama-70b');
  useEffect(() => {
    prewarmJaguarCloudEndpoint(selectedModelId);
    const keepWarm = window.setInterval(() => {
      if (!document.hidden) prewarmJaguarCloudEndpoint(selectedModelId);
    }, 60_000);
    return () => window.clearInterval(keepWarm);
  }, [selectedModelId]);
  const runtimeMode: JaguarRuntimeMode = 'code';

  // Multi-provider API Keys state
  const [keys, setKeys] = useState({
    gemini: '',
    openrouter: '',
    groq: '',
    mistral: '',
    nvidia: '',
    openai: '',
    jaguarToken: '',
  });

  const [runtimeUrl, setRuntimeUrl] = useState<string>('http://127.0.0.1:8088');
  const [runtimeUrl30b, setRuntimeUrl30b] = useState<string>(JAGUAR_LOCAL_RUNTIME_DEFAULTS['jaguar-runtime-local-30b']);
  const [local30bHealth, setLocal30bHealth] = useState<RuntimeHealthStatus['jaguarLocal']>({ online: false });
  const [modalUrls, setModalUrls] = useState<Record<string, string>>(() =>
    Object.fromEntries(Object.keys(JAGUAR_MODAL_ENDPOINTS).map((id) => [id, resolveJaguarModalUrl(id)]))
  );
  const [showModalEndpointsPanel, setShowModalEndpointsPanel] = useState(false);
  const [localHealth, setLocalHealth] = useState<RuntimeHealthStatus>({
    jaguarLocal: { online: false },
    ollamaLocal: { online: false, models: [] },
    lmStudioLocal: { online: false },
  });

  // UI Dropdowns & Drawers
  const [isModelDropdownOpen, setIsModelDropdownOpen] = useState(false);
  const [isQuickPromptsOpen, setIsQuickPromptsOpen] = useState(false);
  const [isSettingsMenuOpen, setIsSettingsMenuOpen] = useState(false);
  const [showKeyRequestDrawer, setShowKeyRequestDrawer] = useState(false);
  const [keyRequestMessage, setKeyRequestMessage] = useState<string | null>(null);

  const modelDropdownRef = useRef<HTMLDivElement>(null);
  const quickPromptsRef = useRef<HTMLDivElement>(null);
  const settingsMenuRef = useRef<HTMLDivElement>(null);
  const keyInputRef = useRef<HTMLInputElement>(null);

  const [sessions, setSessions] = useState<ChatSession[]>(() => {
    const freshSession = createDefaultSession();
    try {
      const saved = localStorage.getItem(STORAGE_SESSIONS_KEY);
      if (saved) {
        const parsed = JSON.parse(saved);
        if (Array.isArray(parsed) && parsed.length > 0) {
          const priorSessions = parsed
            .filter((s: ChatSession) => Array.isArray(s?.messages) && s.messages.some((m) => m.role === 'user'))
            .map((s: ChatSession) => {
              if (s.modelId === 'gemini-2.0-flash' || s.modelId === 'gemini-1.5-flash' || s.modelId === 'gemini-1.5-pro') {
                return { ...s, modelId: 'gemini-3.8-flash' };
              }
              return s;
            })
            .slice(0, 19);
          return [freshSession, ...priorSessions];
        }
      }
    } catch {
      // ignore
    }
    return [freshSession];
  });
  const [activeSessionId, setActiveSessionId] = useState<string>(() => sessions[0]?.id || '');
  const [showHistoryDropdown, setShowHistoryDropdown] = useState<boolean>(false);

  const [inputText, setInputText] = useState('');
  const [isGenerating, setIsGenerating] = useState(false);
  const [elapsedSeconds, setElapsedSeconds] = useState(0);

  useEffect(() => {
    if (!isGenerating) {
      setElapsedSeconds(0);
      return;
    }
    setElapsedSeconds(0);
    const timer = window.setInterval(() => {
      setElapsedSeconds((s) => s + 1);
    }, 1000);
    return () => window.clearInterval(timer);
  }, [isGenerating]);
  const [includeActiveFile, setIncludeActiveFile] = useState(true);
  const [includeProjectOverview, setIncludeProjectOverview] = useState(false);
  const [useWebGrounding, setUseWebGrounding] = useState(false);
  const [selectedContextPaths, setSelectedContextPaths] = useState<string[]>([]);
  const [loadedContextCache, setLoadedContextCache] = useState<Record<string, ContextFile>>({});
  const [contextFilter, setContextFilter] = useState('');
  const [showContextPicker, setShowContextPicker] = useState(false);
  const [copiedBlockKey, setCopiedBlockKey] = useState<string | null>(null);
  const [applyError, setApplyError] = useState<{ key: string; message: string } | null>(null);
  const [attachedImages, setAttachedImages] = useState<ChatImageAttachment[]>([]);
  const [previewImage, setPreviewImage] = useState<ChatImageAttachment | null>(null);
  const imageInputRef = useRef<HTMLInputElement>(null);

  const handleAttachImageFiles = (files: FileList | File[]) => {
    const list = Array.from(files).filter((f) => f.type.startsWith('image/')).slice(0, 4);
    for (const file of list) {
      const reader = new FileReader();
      reader.onload = () => {
        const dataUrl = String(reader.result || '');
        const commaIdx = dataUrl.indexOf(',');
        if (commaIdx < 0) return;
        const base64 = dataUrl.slice(commaIdx + 1);
        setAttachedImages((prev) =>
          prev.length >= 4
            ? prev
            : [
                ...prev,
                {
                  id: `${Date.now()}-${Math.random().toString(36).slice(2, 7)}`,
                  name: file.name || 'screenshot.png',
                  mimeType: file.type || 'image/png',
                  base64,
                  dataUrl,
                },
              ]
        );
      };
      reader.readAsDataURL(file);
    }
  };

  const messagesEndRef = useRef<HTMLDivElement>(null);

  const activeSession =
    sessions.find((s) => s.id === activeSessionId) || sessions[0] || createDefaultSession();
  const messages = activeSession.messages;

  // Load saved API keys from localStorage
  useEffect(() => {
    const gemini = localStorage.getItem('gemini_api_key') || localStorage.getItem('jaguar_ai_api_key') || '';
    const openrouter = localStorage.getItem('openrouter_api_key') || '';
    const groq = localStorage.getItem('groq_api_key') || '';
    const mistral = localStorage.getItem('mistral_api_key') || '';
    const nvidia = localStorage.getItem('nvidia_api_key') || '';
    const openai = localStorage.getItem('openai_api_key') || '';
    const jaguarToken = localStorage.getItem('jaguar_runtime_token') || '';
    const savedUrl = localStorage.getItem('jaguar_runtime_url') || 'http://127.0.0.1:8088';

    const savedUrl30b =
      localStorage.getItem('jaguar_runtime_url_30b') || JAGUAR_LOCAL_RUNTIME_DEFAULTS['jaguar-runtime-local-30b'];

    setKeys({ gemini, openrouter, groq, mistral, nvidia, openai, jaguarToken });
    setRuntimeUrl(savedUrl);
    setRuntimeUrl30b(savedUrl30b);

    // Initial check of local daemon health
    checkJaguarRuntimeHealth(savedUrl).then(setLocalHealth).catch(() => {});
    refreshLocal30bHealth(savedUrl30b);

    const handleAdminKeysUpdated = (event: Event) => {
      const detail = (event as CustomEvent<Partial<BeyondAdminKeys>>).detail || {};
      setKeys((prev) => ({
        ...prev,
        gemini: detail.gemini?.trim() || localStorage.getItem('gemini_api_key') || prev.gemini,
        nvidia: detail.nvidia?.trim() || localStorage.getItem('nvidia_api_key') || prev.nvidia,
        jaguarToken: detail.jaguarToken?.trim() || localStorage.getItem('jaguar_runtime_token') || prev.jaguarToken,
      }));
    };

    window.addEventListener(BEYOND_ADMIN_KEYS_EVENT, handleAdminKeysUpdated);
    return () => window.removeEventListener(BEYOND_ADMIN_KEYS_EVENT, handleAdminKeysUpdated);
  }, []);

  // Close menus on click outside
  useEffect(() => {
    const handleClickOutside = (e: MouseEvent) => {
      const target = e.target as Node;
      if (modelDropdownRef.current && !modelDropdownRef.current.contains(target)) {
        setIsModelDropdownOpen(false);
      }
      if (quickPromptsRef.current && !quickPromptsRef.current.contains(target)) {
        setIsQuickPromptsOpen(false);
      }
      if (settingsMenuRef.current && !settingsMenuRef.current.contains(target)) {
        setIsSettingsMenuOpen(false);
      }
    };
    document.addEventListener('mousedown', handleClickOutside);
    return () => document.removeEventListener('mousedown', handleClickOutside);
  }, []);

  useEffect(() => {
    try {
      const nonEmpty = sessions.filter((s) => s.messages.some((m) => m.role === 'user')).slice(0, 20);
      localStorage.setItem(STORAGE_SESSIONS_KEY, JSON.stringify(nonEmpty));
    } catch {
      // ignore
    }
  }, [sessions]);

  useEffect(() => {
    messagesEndRef.current?.scrollIntoView({ behavior: 'smooth' });
  }, [messages.length, isGenerating]);

  // Save single key handler
  const handleUpdateKey = (field: keyof typeof keys, val: string) => {
    setKeys((prev) => ({ ...prev, [field]: val }));
    const storageMap: Record<string, string> = {
      gemini: 'gemini_api_key',
      openrouter: 'openrouter_api_key',
      groq: 'groq_api_key',
      mistral: 'mistral_api_key',
      nvidia: 'nvidia_api_key',
      openai: 'openai_api_key',
      jaguarToken: 'jaguar_runtime_token',
    };
    if (storageMap[field]) {
      localStorage.setItem(storageMap[field], val);
    }
    if (field === 'gemini') {
      localStorage.setItem('jaguar_ai_api_key', val);
    }
  };

  const handleSaveRuntimeUrl = (url: string) => {
    setRuntimeUrl(url);
    localStorage.setItem('jaguar_runtime_url', url);
    checkJaguarRuntimeHealth(url).then(setLocalHealth).catch(() => {});
  };

  const local30bHealthRequestRef = useRef(0);
  const refreshLocal30bHealth = (url: string) => {
    const requestId = ++local30bHealthRequestRef.current;
    checkJaguarLocalHealth(url)
      .then((health) => {
        // Ignore slower probes for URLs typed before the latest one.
        if (requestId === local30bHealthRequestRef.current) setLocal30bHealth(health);
      })
      .catch(() => {});
  };

  const handleSaveRuntimeUrl30b = (url: string) => {
    setRuntimeUrl30b(url);
    localStorage.setItem('jaguar_runtime_url_30b', url);
    refreshLocal30bHealth(url);
  };

  const handleSaveModalUrl = (modelId: string, url: string) => {
    setModalUrls((prev) => ({ ...prev, [modelId]: url }));
    const storageKey = JAGUAR_MODAL_URL_STORAGE_PREFIX + modelId;
    if (url.trim()) localStorage.setItem(storageKey, url.trim());
    else localStorage.removeItem(storageKey);
  };

  // Compute model availability metadata
  const modelsWithAvailability = useMemo<ModelWithAvailability[]>(() => {
    return FREE_LLM_MODELS.map((model) => {
      if (model.id === 'jaguar-offline-assistant') {
        return {
          ...model,
          availability: 'ready',
          statusBadge: 'Ready',
        };
      }
      if (model.id === 'jaguar-runtime-cloud') {
        return {
          ...model,
          availability: 'ready',
          statusBadge: 'Ready',
        };
      }
      if (model.id.startsWith('gemini-')) {
        const hasKey = Boolean(keys.gemini && keys.gemini.trim().length > 0);
        return {
          ...model,
          availability: hasKey ? 'ready' : 'needs_key',
          statusBadge: hasKey ? 'Ready' : 'Key Required',
          keyLabel: 'Google Gemini API Key',
          keyHelpUrl: 'https://aistudio.google.com/app/apikey',
          storageKey: 'gemini',
        };
      }
      if (model.id.startsWith('openrouter-')) {
        const hasKey = Boolean(keys.openrouter && keys.openrouter.trim().length > 0);
        return {
          ...model,
          availability: hasKey ? 'ready' : 'needs_key',
          statusBadge: hasKey ? 'Ready' : 'Key Required',
          keyLabel: 'OpenRouter API Key',
          keyHelpUrl: 'https://openrouter.ai/keys',
          storageKey: 'openrouter',
        };
      }
      if (model.id.startsWith('groq-')) {
        const hasKey = Boolean(keys.groq && keys.groq.trim().length > 0);
        return {
          ...model,
          availability: hasKey ? 'ready' : 'needs_key',
          statusBadge: hasKey ? 'Ready' : 'Key Required',
          keyLabel: 'Groq API Key',
          keyHelpUrl: 'https://console.groq.com/keys',
          storageKey: 'groq',
        };
      }
      if (model.id.startsWith('mistral-')) {
        const hasKey = Boolean(keys.mistral && keys.mistral.trim().length > 0);
        return {
          ...model,
          availability: hasKey ? 'ready' : 'needs_key',
          statusBadge: hasKey ? 'Ready' : 'Key Required',
          keyLabel: 'Mistral API Key',
          keyHelpUrl: 'https://console.mistral.ai/api-keys/',
          storageKey: 'mistral',
        };
      }
      if (model.id.startsWith('nvidia-')) {
        const hasKey = Boolean(keys.nvidia && keys.nvidia.trim().length > 0);
        return {
          ...model,
          availability: hasKey ? 'ready' : 'needs_key',
          statusBadge: hasKey ? 'Ready' : 'Key Required',
          keyLabel: 'Nvidia NIM API Key',
          keyHelpUrl: 'https://build.nvidia.com',
          storageKey: 'nvidia',
        };
      }
      if (model.id.startsWith('ollama-')) {
        const isOnline = Boolean(localHealth.ollamaLocal.online);
        return {
          ...model,
          availability: isOnline ? 'ready' : 'needs_local',
          statusBadge: isOnline ? 'Ready' : 'Offline Daemon',
        };
      }
      if (model.id === 'lm-studio-local') {
        const isOnline = Boolean(localHealth.lmStudioLocal.online);
        return {
          ...model,
          availability: isOnline ? 'ready' : 'needs_local',
          statusBadge: isOnline ? 'Ready' : 'Offline Port 1234',
        };
      }
      if (model.id === 'jaguar-runtime-local') {
        const isOnline = Boolean(localHealth.jaguarLocal.online);
        return {
          ...model,
          availability: isOnline ? 'ready' : 'needs_local',
          statusBadge: isOnline ? 'Ready' : 'Offline Port 8088',
          keyLabel: 'JAGUAR_RUNTIME_TOKEN',
          storageKey: 'jaguarToken',
        };
      }
      if (model.id === 'jaguar-runtime-local-30b') {
        const isOnline = Boolean(local30bHealth.online);
        return {
          ...model,
          availability: isOnline ? 'ready' : 'needs_local',
          statusBadge: isOnline ? 'Ready' : 'Offline Port 8089',
          keyLabel: 'JAGUAR_RUNTIME_TOKEN',
          storageKey: 'jaguarToken',
        };
      }
      if (model.id.startsWith('jaguar-modal-')) {
        return {
          ...model,
          availability: 'ready',
          statusBadge: 'Ready',
        };
      }
      return {
        ...model,
        availability: 'ready',
        statusBadge: 'Ready',
      };
    });
  }, [keys, localHealth, local30bHealth]);

  // Order models by availability: Ready first, then Key Required, then Local Daemons
  const sortedModels = useMemo<ModelWithAvailability[]>(() => {
    const readyGroup = modelsWithAvailability.filter((m) => m.availability === 'ready');
    const keyGroup = modelsWithAvailability.filter((m) => m.availability === 'needs_key');
    const localGroup = modelsWithAvailability.filter((m) => m.availability === 'needs_local');
    return [...readyGroup, ...keyGroup, ...localGroup];
  }, [modelsWithAvailability]);

  const currentModelMeta =
    sortedModels.find((m) => m.id === selectedModelId) ||
    sortedModels.find((m) => m.availability === 'ready') ||
    sortedModels[0];

  // Select model and open key request prompt if unavailable
  const handleSelectModel = (model: ModelWithAvailability) => {
    setSelectedModelId(model.id);
    setIsModelDropdownOpen(false);

    if (model.availability === 'needs_key') {
      setShowKeyRequestDrawer(true);
      setKeyRequestMessage(
        `🔑 ${model.modelName} requires an API key to generate completions.`
      );
      setTimeout(() => keyInputRef.current?.focus(), 150);
    } else if (model.availability === 'needs_local') {
      setShowKeyRequestDrawer(false);
      setKeyRequestMessage(
        `🖥️ ${model.modelName} is not detected locally. Please verify your local daemon (Ollama / LM Studio / Jaguar :8088 / :8089) is running.`
      );
    } else {
      setShowKeyRequestDrawer(false);
      setKeyRequestMessage(null);
    }
  };

  const workspaceFileNodes = useMemo(
    () => flattenWorkspaceFiles(fileTree, 150),
    [fileTree]
  );

  const attachedContextFiles = useMemo(() => {
    const byPath = new Map<string, ContextFile>();
    for (const f of availableFiles) byPath.set(f.path, f);
    for (const f of Object.values(loadedContextCache)) {
      if (!byPath.has(f.path)) byPath.set(f.path, f);
    }
    return selectedContextPaths
      .map((p) => byPath.get(p))
      .filter((f): f is ContextFile => Boolean(f));
  }, [availableFiles, loadedContextCache, selectedContextPaths]);

  const selectableWorkspaceFiles = useMemo(() => {
    const q = contextFilter.trim().toLowerCase();
    const map = new Map<string, { path: string; name: string; loadedChars?: number }>();
    for (const f of availableFiles) {
      map.set(f.path, { path: f.path, name: f.name, loadedChars: f.content.length });
    }
    for (const node of workspaceFileNodes) {
      if (!map.has(node.path)) {
        const cached = loadedContextCache[node.path];
        map.set(node.path, {
          path: node.path,
          name: node.name,
          loadedChars: cached?.content.length,
        });
      }
    }
    const items = Array.from(map.values());
    if (!q) return items;
    return items.filter(
      (i) => i.name.toLowerCase().includes(q) || i.path.toLowerCase().includes(q)
    );
  }, [availableFiles, workspaceFileNodes, loadedContextCache, contextFilter]);

  const updateActiveSessionMessages = (
    updater: (prev: ChatMessage[]) => ChatMessage[],
    newTitleCandidate?: string
  ) => {
    setSessions((prev) =>
      prev.map((s) => {
        if (s.id !== activeSession.id) return s;
        const nextMessages = updater(s.messages);
        const title =
          s.title === 'New Gemini Session' && newTitleCandidate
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

  const toggleContextFile = async (path: string, fallbackName?: string) => {
    const isRemoving = selectedContextPaths.includes(path);
    setSelectedContextPaths((prev) =>
      prev.includes(path) ? prev.filter((p) => p !== path) : [...prev, path]
    );
    if (!isRemoving) {
      const alreadyLoaded =
        availableFiles.some((f) => f.path === path) || Boolean(loadedContextCache[path]);
      if (!alreadyLoaded) {
        try {
          const content = await readWorkspaceOrGitHubFile(path, githubToken);
          const name = fallbackName || path.split(/[\\/]/).pop() || path;
          setLoadedContextCache((prev) => ({
            ...prev,
            [path]: { path, name, content, language: getLanguageFromPath(path) },
          }));
        } catch {
          // ignore unreadable/binary file
        }
      }
    }
  };

  const handleCopyCode = (code: string, key: string) => {
    navigator.clipboard.writeText(code);
    setCopiedBlockKey(key);
    setTimeout(() => setCopiedBlockKey(null), 1600);
  };

  const handleApplyCode = (code: string, language: string, key: string) => {
    const message = onApplyCodeToEditor(code, language);
    setApplyError(message ? { key, message } : null);
  };

  const handleSend = async (overrideText?: string) => {
    const imagesToSend = overrideText ? [] : attachedImages;
    const rawText = overrideText || inputText;
    const textToSend = rawText.trim() || (imagesToSend.length > 0 ? 'Analyze this screenshot.' : '');
    if (!textToSend || isGenerating) return;

    const userMsg: ChatMessage = {
      id: Date.now().toString(),
      role: 'user',
      content: textToSend,
      timestamp: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
      mode: runtimeMode,
      images: imagesToSend.length > 0 ? imagesToSend : undefined,
    };

    const currentHistory = [...messages];
    updateActiveSessionMessages((prev) => [...prev, userMsg], textToSend);
    if (!overrideText) {
      setInputText('');
      setAttachedImages([]);
    }
    setIsGenerating(true);

    // Determine appropriate API key for the selected model
    let effectiveKey = keys.gemini;
    if (selectedModelId.startsWith('openrouter-')) effectiveKey = keys.openrouter || keys.gemini;
    else if (selectedModelId.startsWith('groq-')) effectiveKey = keys.groq;
    else if (selectedModelId.startsWith('mistral-')) effectiveKey = keys.mistral;
    else if (selectedModelId.startsWith('nvidia-')) effectiveKey = keys.nvidia;
    else if (selectedModelId.startsWith('openai-')) effectiveKey = keys.openai;
    else if (
      selectedModelId === 'jaguar-runtime-local' ||
      selectedModelId === 'jaguar-runtime-local-30b' ||
      selectedModelId.startsWith('jaguar-modal-')
    )
      effectiveKey = keys.jaguarToken;

    const isWholeProjectQuery =
      !isFullChatMode &&
      /\b(whole\s+project|entire\s+project|project\s+as\s+a\s+whole|full\s+project|review\s+(the\s+)?(bit|project|repo|repository|codebase|workspace|monorepo)|project\s+(review|audit|overview|architecture|structure)|monorepo)\b/i.test(
        textToSend
      );

    const baseOverview =
      !isFullChatMode && currentFolder && fileTree && fileTree.length > 0 && (includeProjectOverview || isWholeProjectQuery)
        ? buildWorkspaceProjectOverview(currentFolder, fileTree)
        : undefined;

    const browserOverview =
      onRunBrowserAction && (isBrowserMode || browserState || /\b(browser|navigate|open url|webpage|website|vpn|reload tab|new tab)\b/i.test(textToSend))
        ? [
            '[BEYOND BROWSER CONTROL — IN-APP]',
            browserState
              ? `Current URL: ${browserState.activeUrl}\nTab Title: ${browserState.activeTitle}\nBeyond VPN: ${browserState.vpnEnabled ? 'ON' : 'OFF'}\nOpen Tabs (${browserState.tabCount}): ${browserState.tabs.map((t) => `${t.title} (${t.url})`).join(' | ')}`
              : 'Beyond Browser is available inside the app.',
            'To control Beyond Browser directly, include a fenced code block with language `jaguar-browser` containing a single JSON object:',
            '{"action":"navigate","url":"https://..."} | {"action":"new_tab","url":"https://..."} | {"action":"reload"} | {"action":"back"} | {"action":"forward"} | {"action":"close_tab"} | {"action":"vpn","enabled":true}',
          ].join('\n')
        : undefined;

    const projectOverview = [baseOverview, browserOverview].filter(Boolean).join('\n\n') || undefined;

    let effectiveContextFiles = isFullChatMode ? [] : attachedContextFiles;
    if (isWholeProjectQuery && fileTree && fileTree.length > 0) {
      const candidates = flattenWorkspaceFiles(fileTree, 300).filter(
        (node) =>
          ROOT_MANIFEST_NAMES.has(node.name.toLowerCase()) &&
          !SENSITIVE_FILE_RE.test(node.path) &&
          !effectiveContextFiles.some((c) => c.path === node.path)
      );
      const sampled: ContextFile[] = [];
      for (const node of candidates.slice(0, 6)) {
        try {
          const cached = loadedContextCache[node.path];
          if (cached) {
            sampled.push(cached);
          } else {
            const content = await readWorkspaceOrGitHubFile(node.path, githubToken);
            if (content) {
              sampled.push({
                path: node.path,
                name: node.name,
                content,
                language: getLanguageFromPath(node.path),
              });
            }
          }
        } catch {
          // ignore unreadable manifest
        }
      }
      if (sampled.length > 0) {
        effectiveContextFiles = [...effectiveContextFiles, ...sampled];
      }
    }

    const responseText = await sendJaguarAiQuery({
      prompt: textToSend,
      modelId: selectedModelId,
      mode: runtimeMode,
      apiKey: effectiveKey,
      runtimeUrl:
        selectedModelId === 'jaguar-runtime-local-30b'
          ? runtimeUrl30b
          : selectedModelId === 'jaguar-runtime-local'
          ? runtimeUrl
          : undefined,
      activeFileName: !isFullChatMode && includeActiveFile ? activeFileName : undefined,
      activeFileContent: !isFullChatMode && includeActiveFile ? activeFileContent : undefined,
      contextFiles: effectiveContextFiles,
      projectOverview,
      history: currentHistory,
      images: imagesToSend,
      useWebGrounding,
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
    if (onRunBrowserAction) {
      const browserSegments = parseMessageSegments(responseText).filter(
        (s) => s.type === 'code' && (s.language || '').toLowerCase() === 'jaguar-browser'
      );
      for (const seg of browserSegments) {
        const cmd = parseBrowserCommand(seg.content);
        if (cmd) {
          onRunBrowserAction(cmd);
        }
      }
    }
    setIsGenerating(false);
  };

  const handleStop = () => {
    setIsGenerating(false);
  };

  const quickPromptsList = [
    { label: '🏗️ Review Whole Project', prompt: 'Review the entire project architecture, modules, tech stack, and key recommendations' },
    { label: '📄 HTML5 Skeleton', prompt: 'Generate an HTML5 Skeleton with responsive styling and dark theme' },
    { label: '🌐 BIT Ecosystem', prompt: 'Explain the BIT Ecosystem architecture, products, and services' },
    { label: '⚡ Jaguar Adapter', prompt: 'Explain the Jaguar Adapter offline architecture and LoRA support' },
    { label: '🐛 Fix Bugs', prompt: 'Analyze active file and fix potential bugs, edge cases, and typing' },
    { label: '💡 Explain File', prompt: 'Explain the structure, role, and architecture of the active file' },
    { label: '🧪 Unit Tests', prompt: 'Write a comprehensive unit test suite for the active module' },
    { label: '🔄 Refactor Code', prompt: 'Refactor this code with clean types, modular structure, and guard clauses' },
  ];

  const totalContextChars =
    (includeActiveFile && activeFileContent ? activeFileContent.length : 0) +
    attachedContextFiles.reduce((acc, f) => acc + f.content.length, 0);

  if (!isOpen) return null;

  return (
    <div
      className={
        isFullChatMode
          ? 'flex-1 bg-[#07060e] flex flex-col h-full select-none min-w-0 z-10 font-sans'
          : 'w-96 bg-[#0d0a1a] border-l border-[#261e42] flex flex-col h-full select-none shrink-0 z-10 font-sans'
      }
    >
      {/* 1. Header with Mode Selector, History & Overflow Hamburger Menu */}
      <div className="h-11 px-3 border-b border-[#261e42] flex items-center justify-between bg-[#090714]">
        <div className="flex items-center space-x-2">
          <img
            src="/beyond-ai-logo.png"
            alt="Jaguar Runtime"
            className="w-4 h-4 rounded-sm object-cover border border-purple-500/40"
          />
          <span className="text-xs font-bold tracking-wider text-slate-100 uppercase">
            Jaguar Runtime
          </span>
        </div>

        <div className="flex items-center space-x-1.5">
          {/* Chat History Dropdown Toggle */}
          <button
            onClick={() => setShowHistoryDropdown(!showHistoryDropdown)}
            className="flex items-center space-x-1 px-1.5 py-1 rounded bg-[#17122b] hover:bg-[#221a3f] text-slate-300 border border-[#382b63] text-[11px]"
            title="Chat Sessions History"
          >
            <History className="w-3 h-3 text-purple-400" />
            <span>{sessions.length}</span>
          </button>

          {/* New Chat Session */}
          <button
            onClick={handleNewSession}
            className="p-1 rounded bg-[#17122b] hover:bg-[#221a3f] text-purple-400 border border-[#382b63]"
            title="New Chat Session"
          >
            <Plus className="w-3.5 h-3.5" />
          </button>

          {/* Settings & Keys Overflow Menu */}
          <div className="relative" ref={settingsMenuRef}>
            <label
              className="flex items-center space-x-1 cursor-pointer hover:text-slate-200 shrink-0"
              title="Enable Google Search Grounding for live web answers (Gemini models)"
            >
              <input
                type="checkbox"
                checked={useWebGrounding}
                onChange={(e) => setUseWebGrounding(e.target.checked)}
                className="rounded bg-[#17122b] border-[#382b63] text-purple-500"
              />
              <Globe className="w-3 h-3 text-purple-400" />
              <span>Web</span>
            </label>

            <button
              onClick={() => setIsSettingsMenuOpen(!isSettingsMenuOpen)}
              className="p-1 rounded bg-[#17122b] hover:bg-[#221a3f] text-slate-300 border border-[#382b63]"
              title="More Actions & API Keys"
            >
              <MoreVertical className="w-3.5 h-3.5" />
            </button>

            {isSettingsMenuOpen && (
              <div className="absolute right-0 top-8 w-56 bg-[#0d0a1a] border border-[#382b63] rounded-lg shadow-2xl py-1 text-xs text-slate-200 z-50">
                <label
              className="flex items-center space-x-1 cursor-pointer hover:text-slate-200 shrink-0"
              title="Enable Google Search Grounding for live web answers (Gemini models)"
            >
              <input
                type="checkbox"
                checked={useWebGrounding}
                onChange={(e) => setUseWebGrounding(e.target.checked)}
                className="rounded bg-[#17122b] border-[#382b63] text-purple-500"
              />
              <Globe className="w-3 h-3 text-purple-400" />
              <span>Web</span>
            </label>

            <button
                  onClick={() => {
                    setIsSettingsMenuOpen(false);
                    setShowKeyRequestDrawer(true);
                  }}
                  className="w-full px-3 py-1.5 flex items-center space-x-2 text-left hover:bg-[#221a3f] text-purple-300"
                >
                  <Key className="w-3.5 h-3.5 text-purple-400" />
                  <span>Configure API Keys...</span>
                </button>
                <label
              className="flex items-center space-x-1 cursor-pointer hover:text-slate-200 shrink-0"
              title="Enable Google Search Grounding for live web answers (Gemini models)"
            >
              <input
                type="checkbox"
                checked={useWebGrounding}
                onChange={(e) => setUseWebGrounding(e.target.checked)}
                className="rounded bg-[#17122b] border-[#382b63] text-purple-500"
              />
              <Globe className="w-3 h-3 text-purple-400" />
              <span>Web</span>
            </label>

            <button
                  onClick={() => {
                    setIsSettingsMenuOpen(false);
                    setShowModalEndpointsPanel(true);
                  }}
                  className="w-full px-3 py-1.5 flex items-center space-x-2 text-left hover:bg-[#221a3f] text-purple-300"
                >
                  <Globe className="w-3.5 h-3.5 text-purple-400" />
                  <span>Beyond-1 Cloud Endpoints...</span>
                </button>
                <label
              className="flex items-center space-x-1 cursor-pointer hover:text-slate-200 shrink-0"
              title="Enable Google Search Grounding for live web answers (Gemini models)"
            >
              <input
                type="checkbox"
                checked={useWebGrounding}
                onChange={(e) => setUseWebGrounding(e.target.checked)}
                className="rounded bg-[#17122b] border-[#382b63] text-purple-500"
              />
              <Globe className="w-3 h-3 text-purple-400" />
              <span>Web</span>
            </label>

            <button
                  onClick={() => {
                    setIsSettingsMenuOpen(false);
                    handleNewSession();
                  }}
                  className="w-full px-3 py-1.5 flex items-center space-x-2 text-left hover:bg-[#221a3f] text-slate-300"
                >
                  <Plus className="w-3.5 h-3.5 text-purple-400" />
                  <span>New Chat Thread</span>
                </button>
                <label
              className="flex items-center space-x-1 cursor-pointer hover:text-slate-200 shrink-0"
              title="Enable Google Search Grounding for live web answers (Gemini models)"
            >
              <input
                type="checkbox"
                checked={useWebGrounding}
                onChange={(e) => setUseWebGrounding(e.target.checked)}
                className="rounded bg-[#17122b] border-[#382b63] text-purple-500"
              />
              <Globe className="w-3 h-3 text-purple-400" />
              <span>Web</span>
            </label>

            <button
                  onClick={() => {
                    setIsSettingsMenuOpen(false);
                    updateActiveSessionMessages(() => []);
                  }}
                  className="w-full px-3 py-1.5 flex items-center space-x-2 text-left hover:bg-[#221a3f] text-rose-300"
                >
                  <Trash2 className="w-3.5 h-3.5 text-rose-400" />
                  <span>Clear Current Conversation</span>
                </button>
              </div>
            )}
          </div>

          {!isFullChatMode && onClose && (
            <label
              className="flex items-center space-x-1 cursor-pointer hover:text-slate-200 shrink-0"
              title="Enable Google Search Grounding for live web answers (Gemini models)"
            >
              <input
                type="checkbox"
                checked={useWebGrounding}
                onChange={(e) => setUseWebGrounding(e.target.checked)}
                className="rounded bg-[#17122b] border-[#382b63] text-purple-500"
              />
              <Globe className="w-3 h-3 text-purple-400" />
              <span>Web</span>
            </label>

            <button
              onClick={onClose}
              className="p-1 rounded bg-[#17122b] hover:bg-[#221a3f] text-slate-400 hover:text-slate-100 border border-[#382b63]"
              title="Hide Jaguar Assistant"
            >
              <X className="w-3.5 h-3.5" />
            </button>
          )}
        </div>
      </div>

      {/* 2. Chat Sessions Dropdown Panel */}
      {showHistoryDropdown && (
        <div className="bg-[#07060e] border-b border-[#261e42] p-2 space-y-1 max-h-44 overflow-y-auto text-xs">
          <div className="flex items-center justify-between text-[10px] text-slate-400 uppercase font-semibold px-1 pb-1">
            <span>Saved Chat Threads</span>
            <label
              className="flex items-center space-x-1 cursor-pointer hover:text-slate-200 shrink-0"
              title="Enable Google Search Grounding for live web answers (Gemini models)"
            >
              <input
                type="checkbox"
                checked={useWebGrounding}
                onChange={(e) => setUseWebGrounding(e.target.checked)}
                className="rounded bg-[#17122b] border-[#382b63] text-purple-500"
              />
              <Globe className="w-3 h-3 text-purple-400" />
              <span>Web</span>
            </label>

            <button
              onClick={handleNewSession}
              className="text-purple-400 hover:underline flex items-center space-x-0.5"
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
                  ? 'bg-purple-500/20 text-purple-200 border border-purple-500/35'
                  : 'hover:bg-[#17122b] text-slate-300'
              }`}
            >
              <div className="truncate pr-2">
                <div className="font-medium truncate text-[11px]">{s.title}</div>
                <div className="text-[9px] text-slate-500 font-mono">
                  {s.messages.length} msgs · {s.updatedAt}
                </div>
              </div>
              <label
              className="flex items-center space-x-1 cursor-pointer hover:text-slate-200 shrink-0"
              title="Enable Google Search Grounding for live web answers (Gemini models)"
            >
              <input
                type="checkbox"
                checked={useWebGrounding}
                onChange={(e) => setUseWebGrounding(e.target.checked)}
                className="rounded bg-[#17122b] border-[#382b63] text-purple-500"
              />
              <Globe className="w-3 h-3 text-purple-400" />
              <span>Web</span>
            </label>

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

      {/* 3. Model Selector (Ordered by Availability + Custom Dropdown with Grey/Request Key) */}
      <div className="p-2.5 border-b border-[#261e42] bg-[#090714] space-y-2">
        <div className="flex items-center justify-between text-slate-400 text-[11px]">
          <span className="flex items-center space-x-1.5">
            <Globe className="w-3.5 h-3.5 text-purple-400" />
            <span className="font-semibold text-slate-300">Model Selector</span>
          </span>

          <button
            onClick={() => setShowKeyRequestDrawer(!showKeyRequestDrawer)}
            className="flex items-center space-x-1 text-purple-400 hover:text-purple-300 transition-colors"
            title="Configure API Keys"
          >
            <Key className="w-3 h-3" />
            <span>{currentModelMeta.availability === 'ready' ? 'Keys Connected' : 'Request Key'}</span>
          </button>
        </div>

        {/* Custom Sleek Dropdown for Model Selection */}
        <div className="relative" ref={modelDropdownRef}>
          <button
            onClick={() => setIsModelDropdownOpen(!isModelDropdownOpen)}
            className="w-full bg-[#17122b] hover:bg-[#1e1738] border border-[#382b63] rounded-md px-2.5 py-1.5 text-xs text-left flex items-center justify-between transition-colors focus:outline-none focus:border-purple-400"
          >
            <div className="flex items-center space-x-2 truncate">
              <span
                className={`w-2 h-2 rounded-full shrink-0 ${
                  currentModelMeta.availability === 'ready'
                    ? 'bg-emerald-400 shadow-[0_0_6px_rgba(52,211,153,0.8)]'
                    : currentModelMeta.availability === 'needs_key'
                    ? 'bg-amber-400 shadow-[0_0_6px_rgba(251,191,36,0.8)]'
                    : 'bg-slate-500'
                }`}
              />
              <span className="truncate font-medium text-slate-200">
                {currentModelMeta.modelName}
              </span>
            </div>
            <div className="flex items-center space-x-1.5 shrink-0 pl-1">
              <span
                className={`text-[9px] px-1.5 py-0.2 rounded font-mono ${
                  currentModelMeta.availability === 'ready'
                    ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30'
                    : currentModelMeta.availability === 'needs_key'
                    ? 'bg-amber-500/15 text-purple-300 border border-amber-500/30'
                    : 'bg-slate-700 text-slate-400'
                }`}
              >
                {currentModelMeta.statusBadge}
              </span>
              <ChevronDown className="w-3.5 h-3.5 text-slate-400" />
            </div>
          </button>

          {/* Dropdown Menu Ordered by Availability */}
          {isModelDropdownOpen && (
            <div className="absolute left-0 top-9 w-full bg-[#0d0a1a] border border-[#382b63] rounded-lg shadow-2xl py-1 text-xs text-slate-200 z-50 max-h-72 overflow-y-auto">
              {/* Ready / Available Models Section */}
              <div className="px-2.5 py-1 text-[10px] uppercase font-bold text-emerald-400 bg-emerald-950/20 flex items-center justify-between">
                <span>● Available Now (Ready)</span>
                <span className="text-[9px] font-mono">Instant Use</span>
              </div>
              {sortedModels
                .filter((m) => m.availability === 'ready')
                .map((m) => (
                  <label
              className="flex items-center space-x-1 cursor-pointer hover:text-slate-200 shrink-0"
              title="Enable Google Search Grounding for live web answers (Gemini models)"
            >
              <input
                type="checkbox"
                checked={useWebGrounding}
                onChange={(e) => setUseWebGrounding(e.target.checked)}
                className="rounded bg-[#17122b] border-[#382b63] text-purple-500"
              />
              <Globe className="w-3 h-3 text-purple-400" />
              <span>Web</span>
            </label>

            <button
                    key={m.id}
                    onClick={() => handleSelectModel(m)}
                    className={`w-full px-2.5 py-1.5 flex items-center justify-between text-left hover:bg-[#221a3f] transition-colors ${
                      m.id === selectedModelId ? 'bg-purple-500/20 text-purple-200 font-medium' : 'text-slate-200'
                    }`}
                  >
                    <div className="truncate pr-1">
                      <div className="truncate text-[11px] font-medium">{m.modelName}</div>
                      <div className="text-[9px] text-slate-400 font-mono">
                        {m.provider} · {m.size}
                      </div>
                    </div>
                    <span className="text-[9px] bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 px-1.5 py-0.5 rounded font-mono shrink-0">
                      Ready
                    </span>
                  </button>
                ))}

              {/* Requires API Key Section (Greyed out until key entered) */}
              <div className="px-2.5 py-1 text-[10px] uppercase font-bold text-purple-400 bg-amber-950/20 flex items-center justify-between mt-1 border-t border-[#261e42]">
                <span>🔑 Requires API Key (Click to Connect)</span>
                <span className="text-[9px] font-mono">Free Tier Available</span>
              </div>
              {sortedModels
                .filter((m) => m.availability === 'needs_key')
                .map((m) => (
                  <label
              className="flex items-center space-x-1 cursor-pointer hover:text-slate-200 shrink-0"
              title="Enable Google Search Grounding for live web answers (Gemini models)"
            >
              <input
                type="checkbox"
                checked={useWebGrounding}
                onChange={(e) => setUseWebGrounding(e.target.checked)}
                className="rounded bg-[#17122b] border-[#382b63] text-purple-500"
              />
              <Globe className="w-3 h-3 text-purple-400" />
              <span>Web</span>
            </label>

            <button
                    key={m.id}
                    onClick={() => handleSelectModel(m)}
                    className={`w-full px-2.5 py-1.5 flex items-center justify-between text-left hover:bg-[#1a253a] transition-colors ${
                      m.id === selectedModelId
                        ? 'bg-amber-500/10 text-purple-300'
                        : 'text-slate-400 opacity-75 hover:opacity-100 hover:text-slate-200'
                    }`}
                  >
                    <div className="truncate pr-1">
                      <div className="truncate text-[11px] flex items-center space-x-1">
                        <Key className="w-2.5 h-2.5 text-purple-400 shrink-0" />
                        <span>{m.modelName}</span>
                      </div>
                      <div className="text-[9px] text-slate-500 font-mono">
                        {m.provider} · {m.keyLabel || 'API Key'}
                      </div>
                    </div>
                    <span className="text-[9px] bg-amber-500/15 text-purple-300 border border-amber-500/30 px-1.5 py-0.5 rounded font-mono shrink-0">
                      Request Key
                    </span>
                  </button>
                ))}

              {/* Local Daemons Section (Greyed out if offline) */}
              <div className="px-2.5 py-1 text-[10px] uppercase font-bold text-slate-400 bg-[#17122b] flex items-center justify-between mt-1 border-t border-[#261e42]">
                <span>🖥️ Local Daemons (Requires Server)</span>
                <span className="text-[9px] font-mono">Local Host</span>
              </div>
              {sortedModels
                .filter((m) => m.availability === 'needs_local')
                .map((m) => (
                  <label
              className="flex items-center space-x-1 cursor-pointer hover:text-slate-200 shrink-0"
              title="Enable Google Search Grounding for live web answers (Gemini models)"
            >
              <input
                type="checkbox"
                checked={useWebGrounding}
                onChange={(e) => setUseWebGrounding(e.target.checked)}
                className="rounded bg-[#17122b] border-[#382b63] text-purple-500"
              />
              <Globe className="w-3 h-3 text-purple-400" />
              <span>Web</span>
            </label>

            <button
                    key={m.id}
                    onClick={() => handleSelectModel(m)}
                    className={`w-full px-2.5 py-1.5 flex items-center justify-between text-left hover:bg-[#17122b] transition-colors ${
                      m.id === selectedModelId
                        ? 'bg-slate-800 text-slate-300'
                        : 'text-slate-500 opacity-60 hover:opacity-90 hover:text-slate-300'
                    }`}
                  >
                    <div className="truncate pr-1">
                      <div className="truncate text-[11px]">{m.modelName}</div>
                      <div className="text-[9px] text-slate-500 font-mono">{m.size}</div>
                    </div>
                    <span className="text-[9px] bg-slate-800 text-slate-400 border border-slate-700 px-1.5 py-0.5 rounded font-mono shrink-0">
                      Needs Setup
                    </span>
                  </button>
                ))}
            </div>
          )}
        </div>

        {/* 4. Request Key / Setup Notification Box */}
        {keyRequestMessage && !showKeyRequestDrawer && (
          <div className="p-2 bg-amber-500/10 border border-amber-500/30 rounded text-xs text-purple-300 flex items-start justify-between space-x-2">
            <div className="flex items-start space-x-1.5">
              <AlertCircle className="w-3.5 h-3.5 text-purple-400 mt-0.5 shrink-0" />
              <div className="text-[11px] leading-snug">{keyRequestMessage}</div>
            </div>
            {currentModelMeta.availability === 'needs_key' && (
              <label
              className="flex items-center space-x-1 cursor-pointer hover:text-slate-200 shrink-0"
              title="Enable Google Search Grounding for live web answers (Gemini models)"
            >
              <input
                type="checkbox"
                checked={useWebGrounding}
                onChange={(e) => setUseWebGrounding(e.target.checked)}
                className="rounded bg-[#17122b] border-[#382b63] text-purple-500"
              />
              <Globe className="w-3 h-3 text-purple-400" />
              <span>Web</span>
            </label>

            <button
                onClick={() => setShowKeyRequestDrawer(true)}
                className="px-2 py-0.5 bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold rounded text-[9px] shrink-0"
              >
                Enter Key
              </button>
            )}
          </div>
        )}

        {/* 5. Key Input Drawer (Collapsible) */}
        {showKeyRequestDrawer && (
          <div className="p-2.5 bg-[#17122b] border border-purple-500/45 rounded-lg space-y-2 text-xs">
            <div className="flex items-center justify-between">
              <span className="font-semibold text-purple-300 flex items-center space-x-1.5">
                <Key className="w-3.5 h-3.5" />
                <span>
                  {currentModelMeta.keyLabel || 'Google Gemini API Key'}
                </span>
              </span>
              {currentModelMeta.keyHelpUrl && (
                <a
                  href={currentModelMeta.keyHelpUrl}
                  target="_blank"
                  rel="noreferrer"
                  className="text-purple-400 hover:underline text-[10px] flex items-center space-x-0.5"
                >
                  <span>Get Free Key</span>
                  <ExternalLink className="w-2.5 h-2.5" />
                </a>
              )}
            </div>

            {/* Input for the active key */}
            {currentModelMeta.storageKey === 'openrouter' ? (
              <input
                ref={keyInputRef}
                type="password"
                value={keys.openrouter}
                onChange={(e) => handleUpdateKey('openrouter', e.target.value)}
                placeholder="Paste OpenRouter API Key (sk-or-...)"
                className="w-full bg-[#090714] border border-[#382b63] rounded px-2 py-1 text-xs text-slate-100 font-mono focus:outline-none focus:border-purple-400"
              />
            ) : currentModelMeta.storageKey === 'groq' ? (
              <input
                ref={keyInputRef}
                type="password"
                value={keys.groq}
                onChange={(e) => handleUpdateKey('groq', e.target.value)}
                placeholder="Paste Groq API Key (gsk_...)"
                className="w-full bg-[#090714] border border-[#382b63] rounded px-2 py-1 text-xs text-slate-100 font-mono focus:outline-none focus:border-purple-400"
              />
            ) : currentModelMeta.storageKey === 'nvidia' ? (
              <input
                ref={keyInputRef}
                type="password"
                value={keys.nvidia}
                onChange={(e) => handleUpdateKey('nvidia', e.target.value)}
                placeholder="Paste Nvidia NIM API Key (nvapi-...)"
                className="w-full bg-[#090714] border border-[#382b63] rounded px-2 py-1 text-xs text-slate-100 font-mono focus:outline-none focus:border-purple-400"
              />
            ) : currentModelMeta.storageKey === 'mistral' ? (
              <input
                ref={keyInputRef}
                type="password"
                value={keys.mistral}
                onChange={(e) => handleUpdateKey('mistral', e.target.value)}
                placeholder="Paste Mistral API Key..."
                className="w-full bg-[#090714] border border-[#382b63] rounded px-2 py-1 text-xs text-slate-100 font-mono focus:outline-none focus:border-purple-400"
              />
            ) : currentModelMeta.id === 'jaguar-runtime-local' ? (
              <>
                <input
                  type="text"
                  value={runtimeUrl}
                  onChange={(e) => handleSaveRuntimeUrl(e.target.value)}
                  placeholder="http://127.0.0.1:8088"
                  className="w-full bg-[#090714] border border-[#382b63] rounded px-2 py-1 text-xs text-slate-100 font-mono focus:outline-none focus:border-purple-400 mb-1"
                />
                <input
                  ref={keyInputRef}
                  type="password"
                  value={keys.jaguarToken}
                  onChange={(e) => handleUpdateKey('jaguarToken', e.target.value)}
                  placeholder="Paste JAGUAR_RUNTIME_TOKEN..."
                  className="w-full bg-[#090714] border border-[#382b63] rounded px-2 py-1 text-xs text-slate-100 font-mono focus:outline-none focus:border-purple-400"
                />
              </>
            ) : currentModelMeta.id === 'jaguar-runtime-local-30b' ? (
              <>
                <input
                  type="text"
                  value={runtimeUrl30b}
                  onChange={(e) => handleSaveRuntimeUrl30b(e.target.value)}
                  placeholder={JAGUAR_LOCAL_RUNTIME_DEFAULTS['jaguar-runtime-local-30b']}
                  className="w-full bg-[#090714] border border-[#382b63] rounded px-2 py-1 text-xs text-slate-100 font-mono focus:outline-none focus:border-purple-400 mb-1"
                />
                <input
                  ref={keyInputRef}
                  type="password"
                  value={keys.jaguarToken}
                  onChange={(e) => handleUpdateKey('jaguarToken', e.target.value)}
                  placeholder="Paste JAGUAR_RUNTIME_TOKEN..."
                  className="w-full bg-[#090714] border border-[#382b63] rounded px-2 py-1 text-xs text-slate-100 font-mono focus:outline-none focus:border-purple-400"
                />
              </>
            ) : currentModelMeta.id.startsWith('jaguar-modal-') ? (
              <>
                <input
                  type="text"
                  value={modalUrls[currentModelMeta.id] || ''}
                  onChange={(e) => handleSaveModalUrl(currentModelMeta.id, e.target.value)}
                  placeholder={JAGUAR_MODAL_ENDPOINTS[currentModelMeta.id] || 'https://<workspace>--<app>-<function>.modal.run'}
                  className="w-full bg-[#090714] border border-[#382b63] rounded px-2 py-1 text-xs text-slate-100 font-mono focus:outline-none focus:border-purple-400 mb-1"
                />
                <input
                  ref={keyInputRef}
                  type="password"
                  value={keys.jaguarToken}
                  onChange={(e) => handleUpdateKey('jaguarToken', e.target.value)}
                  placeholder="Paste JAGUAR_RUNTIME_TOKEN..."
                  className="w-full bg-[#090714] border border-[#382b63] rounded px-2 py-1 text-xs text-slate-100 font-mono focus:outline-none focus:border-purple-400"
                />
              </>
            ) : (
              <input
                ref={keyInputRef}
                type="password"
                value={keys.gemini}
                onChange={(e) => handleUpdateKey('gemini', e.target.value)}
                placeholder="Paste Google Gemini Key (AIzaSy...)"
                className="w-full bg-[#090714] border border-[#382b63] rounded px-2 py-1 text-xs text-slate-100 font-mono focus:outline-none focus:border-purple-400"
              />
            )}

            <div className="flex items-center justify-between pt-1">
              <span className="text-[10px] text-slate-400 font-mono">
                Saved securely in local storage
              </span>
              <label
              className="flex items-center space-x-1 cursor-pointer hover:text-slate-200 shrink-0"
              title="Enable Google Search Grounding for live web answers (Gemini models)"
            >
              <input
                type="checkbox"
                checked={useWebGrounding}
                onChange={(e) => setUseWebGrounding(e.target.checked)}
                className="rounded bg-[#17122b] border-[#382b63] text-purple-500"
              />
              <Globe className="w-3 h-3 text-purple-400" />
              <span>Web</span>
            </label>

            <button
                onClick={() => {
                  setShowKeyRequestDrawer(false);
                  setKeyRequestMessage(null);
                }}
                className="px-2.5 py-1 bg-purple-600 hover:bg-purple-500 text-white font-bold rounded text-[10px] transition-colors"
              >
                Done
              </button>
            </div>
          </div>
        )}

        {/* 5B. Beyond-1 Cloud (Modal) Endpoint Settings */}
        {showModalEndpointsPanel && (
          <div className="p-2.5 bg-[#17122b] border border-purple-500/40 rounded-lg space-y-2 text-xs">
            <span className="font-semibold text-purple-300 flex items-center space-x-1.5">
              <Globe className="w-3.5 h-3.5" />
              <span>Beyond-1 Cloud Endpoints (Modal)</span>
            </span>
            {FREE_LLM_MODELS.filter((m) => m.id.startsWith('jaguar-modal-')).map((m) => (
              <label key={m.id} className="block space-y-0.5">
                <span className="text-[10px] text-slate-400">{m.modelName}</span>
                <input
                  type="text"
                  value={modalUrls[m.id] || ''}
                  onChange={(e) => handleSaveModalUrl(m.id, e.target.value)}
                  placeholder={JAGUAR_MODAL_ENDPOINTS[m.id]}
                  className="w-full bg-[#090714] border border-[#382b63] rounded px-2 py-1 text-xs text-slate-100 font-mono focus:outline-none focus:border-purple-400"
                />
              </label>
            ))}
            <div className="flex items-center justify-between pt-1">
              <span className="text-[10px] text-slate-400 font-mono">Empty = default endpoint</span>
              <label
              className="flex items-center space-x-1 cursor-pointer hover:text-slate-200 shrink-0"
              title="Enable Google Search Grounding for live web answers (Gemini models)"
            >
              <input
                type="checkbox"
                checked={useWebGrounding}
                onChange={(e) => setUseWebGrounding(e.target.checked)}
                className="rounded bg-[#17122b] border-[#382b63] text-purple-500"
              />
              <Globe className="w-3 h-3 text-purple-400" />
              <span>Web</span>
            </label>

            <button
                onClick={() => setShowModalEndpointsPanel(false)}
                className="px-2.5 py-1 bg-purple-600 hover:bg-purple-500 text-white font-bold rounded text-[10px] transition-colors"
              >
                Done
              </button>
            </div>
          </div>
        )}

        {/* 6. Context Attachment Bar (Workspace mode only) */}
        {!isFullChatMode && (
          <div className="flex items-center justify-between pt-0.5 space-x-1.5">
          <div className="flex items-center space-x-2 min-w-0 truncate">
            {activeFileName ? (
              <label className="flex items-center space-x-1.5 text-slate-300 cursor-pointer truncate">
                <input
                  type="checkbox"
                  checked={includeActiveFile}
                  onChange={(e) => setIncludeActiveFile(e.target.checked)}
                  className="rounded bg-[#17122b] border-[#382b63] text-purple-500 focus:ring-0"
                />
                <FileCode2 className="w-3.5 h-3.5 text-purple-400 shrink-0" />
                <span className="truncate text-[11px]" title={activeFileName}>
                  {activeFileName}
                </span>
              </label>
            ) : (
              <span className="text-[11px] text-slate-500">No active file</span>
            )}

            {currentFolder && (
              <label
                className="flex items-center space-x-1 px-1.5 py-0.5 rounded bg-[#17122b] border border-[#382b63] text-[10px] text-purple-300 cursor-pointer shrink-0"
                title="Include workspace folder tree & file counts (file names only, not contents)"
              >
                <input
                  type="checkbox"
                  checked={includeProjectOverview}
                  onChange={(e) => setIncludeProjectOverview(e.target.checked)}
                  className="rounded bg-[#0d0a1a] border-[#382b63] text-purple-500 focus:ring-0 w-2.5 h-2.5"
                />
                <span>Folder Tree</span>
              </label>
            )}
          </div>

          <button
            onClick={() => setShowContextPicker(!showContextPicker)}
            className="flex items-center space-x-1 px-1.5 py-0.5 rounded bg-[#17122b] hover:bg-[#221a3f] border border-[#382b63] text-[10px] text-purple-300 shrink-0"
            title="Attach additional workspace files to prompt context"
          >
            <Layers className="w-3 h-3" />
            <span>+ Files ({attachedContextFiles.length})</span>
          </button>
          </div>
        )}

        {/* Multi-file context chips */}
        {attachedContextFiles.length > 0 && (
          <div className="flex flex-wrap gap-1 pt-1">
            {attachedContextFiles.map((f) => (
              <span
                key={f.path}
                className="inline-flex items-center space-x-1 px-1.5 py-0.5 bg-purple-500/15 border border-purple-500/35 rounded text-[10px] text-purple-200 font-mono"
              >
                <span className="truncate max-w-[120px]">{f.name}</span>
                <label
              className="flex items-center space-x-1 cursor-pointer hover:text-slate-200 shrink-0"
              title="Enable Google Search Grounding for live web answers (Gemini models)"
            >
              <input
                type="checkbox"
                checked={useWebGrounding}
                onChange={(e) => setUseWebGrounding(e.target.checked)}
                className="rounded bg-[#17122b] border-[#382b63] text-purple-500"
              />
              <Globe className="w-3 h-3 text-purple-400" />
              <span>Web</span>
            </label>

            <button
                  onClick={() => toggleContextFile(f.path, f.name)}
                  className="hover:text-rose-300"
                  title="Remove file"
                >
                  <X className="w-2.5 h-2.5" />
                </button>
              </span>
            ))}
          </div>
        )}

        {/* Multi-file context picker popup */}
        {showContextPicker && (
          <div className="p-2 bg-[#07060e] border border-[#382b63] rounded-md max-h-44 overflow-y-auto space-y-1.5 text-xs">
            <div className="text-[10px] text-slate-400 font-semibold flex items-center justify-between">
              <span>Attach files from workspace:</span>
              <span className="font-mono text-purple-400">
                {(totalContextChars / 1000).toFixed(1)}k chars
              </span>
            </div>
            <input
              type="text"
              value={contextFilter}
              onChange={(e) => setContextFilter(e.target.value)}
              placeholder="Filter workspace files..."
              className="w-full bg-[#17122b] border border-[#382b63] rounded px-2 py-1 text-[11px] text-slate-100 placeholder-slate-500 focus:outline-none focus:border-purple-400"
            />
            {selectableWorkspaceFiles.length === 0 ? (
              <div className="text-[10px] text-slate-500 py-1">
                Open a workspace folder or files to attach.
              </div>
            ) : (
              selectableWorkspaceFiles.map((file) => {
                const checked = selectedContextPaths.includes(file.path);
                return (
                  <label
                    key={file.path}
                    className="flex items-center justify-between px-1.5 py-1 hover:bg-[#17122b] rounded cursor-pointer text-[11px]"
                  >
                    <div className="flex items-center space-x-1.5 truncate">
                      <input
                        type="checkbox"
                        checked={checked}
                        onChange={() => toggleContextFile(file.path, file.name)}
                        className="rounded bg-[#17122b] border-[#382b63] text-purple-500"
                      />
                      <span className="text-slate-200 truncate" title={file.path}>
                        {file.name}
                      </span>
                    </div>
                    <span className="text-[9px] text-slate-500 font-mono">
                      {file.loadedChars !== undefined ? `${file.loadedChars}c` : 'disk'}
                    </span>
                  </label>
                );
              })
            )}
          </div>
        )}
      </div>

      {/* 7. Chat Message Stream + 8. Composer (with subtle diamond snow background theme) */}
      <div className="relative flex-1 flex flex-col min-h-0 overflow-hidden">
        <DiamondSnowBackdrop />
        <div className="relative z-10 flex-1 overflow-y-auto p-3">
        <div className={isFullChatMode ? 'max-w-3xl mx-auto w-full space-y-3 py-4' : 'space-y-3'}>
        {messages.length === 0 && isFullChatMode && (
          <div className="text-center py-16 space-y-2 text-slate-400">
            <div className="text-base font-semibold text-purple-200">Jaguar AI</div>
            <p className="text-xs text-slate-500">
              {currentModelMeta.modelName} — Ask anything. Switch back to Workspace above anytime for code &amp; files.
            </p>
          </div>
        )}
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
                  ? 'bg-purple-500/15 border border-purple-500/35 text-purple-100 ml-4'
                  : 'bg-[#17122b] border border-[#382b63] text-slate-200 mr-1'
              }`}
            >
              <div className="flex items-center justify-between text-[10px] text-slate-400 font-mono">
                <span className="font-semibold text-slate-300">
                  {msg.role === 'user' ? 'You' : 'Beyond-1 Engine'}
                </span>
                <span>{msg.timestamp}</span>
              </div>

              {msg.images && msg.images.length > 0 && (
                <div className="flex flex-wrap gap-1.5 pt-1">
                  {msg.images.map((img) => (
                    <label
              className="flex items-center space-x-1 cursor-pointer hover:text-slate-200 shrink-0"
              title="Enable Google Search Grounding for live web answers (Gemini models)"
            >
              <input
                type="checkbox"
                checked={useWebGrounding}
                onChange={(e) => setUseWebGrounding(e.target.checked)}
                className="rounded bg-[#17122b] border-[#382b63] text-purple-500"
              />
              <Globe className="w-3 h-3 text-purple-400" />
              <span>Web</span>
            </label>

            <button
                      key={img.id}
                      type="button"
                      onClick={() => setPreviewImage(img)}
                      className="group relative rounded border border-purple-500/40 overflow-hidden bg-[#090714] hover:border-purple-300 transition-colors cursor-zoom-in"
                      title="Click to open full-size image"
                    >
                      <img
                        src={img.dataUrl}
                        alt={img.name}
                        className="max-h-36 object-contain"
                      />
                    </button>
                  ))}
                </div>
              )}

              {segments.map((seg, idx) => {
                if (seg.type === 'text') {
                  return (
                    <div
                      key={idx}
                      className="whitespace-pre-wrap leading-relaxed break-words font-sans text-slate-200 text-xs"
                    >
                      {renderFormattedText(seg.content)}
                    </div>
                  );
                }

                const blockKey = `${msg.id}-${idx}`;
                const isCopied = copiedBlockKey === blockKey;
                const isPatch = seg.language === 'jaguar-patch';
                const isBrowserCmd = (seg.language || '').toLowerCase() === 'jaguar-browser';
                const browserCmd = isBrowserCmd ? parseBrowserCommand(seg.content) : null;
                const isShell = SHELL_LANGS.has((seg.language || '').toLowerCase());

                return (
                  <div
                    key={idx}
                    className="my-2 rounded-md bg-[#07060e] border border-[#382b63] overflow-hidden"
                  >
                    <div className="h-7 px-2.5 bg-[#120e24] border-b border-[#382b63] flex items-center justify-between text-[10px]">
                      <span className="text-purple-400 font-mono uppercase font-semibold">
                        {seg.language || 'code'}
                      </span>
                      <div className="flex items-center space-x-1.5">
                        <label
              className="flex items-center space-x-1 cursor-pointer hover:text-slate-200 shrink-0"
              title="Enable Google Search Grounding for live web answers (Gemini models)"
            >
              <input
                type="checkbox"
                checked={useWebGrounding}
                onChange={(e) => setUseWebGrounding(e.target.checked)}
                className="rounded bg-[#17122b] border-[#382b63] text-purple-500"
              />
              <Globe className="w-3 h-3 text-purple-400" />
              <span>Web</span>
            </label>

            <button
                          onClick={() => handleCopyCode(seg.content, blockKey)}
                          className="flex items-center space-x-1 px-1.5 py-0.5 rounded hover:bg-[#221a3f] text-slate-300 transition-colors"
                          title="Copy Code"
                        >
                          {isCopied ? (
                            <>
                              <Check className="w-3 h-3 text-emerald-400" />
                              <span className="text-emerald-400">Copied</span>
                            </>
                          ) : (
                            <>
                              <Copy className="w-3 h-3" />
                              <span>Copy</span>
                            </>
                          )}
                        </button>

                        {isBrowserCmd && browserCmd && onRunBrowserAction ? (
                          <label
              className="flex items-center space-x-1 cursor-pointer hover:text-slate-200 shrink-0"
              title="Enable Google Search Grounding for live web answers (Gemini models)"
            >
              <input
                type="checkbox"
                checked={useWebGrounding}
                onChange={(e) => setUseWebGrounding(e.target.checked)}
                className="rounded bg-[#17122b] border-[#382b63] text-purple-500"
              />
              <Globe className="w-3 h-3 text-purple-400" />
              <span>Web</span>
            </label>

            <button
                            onClick={() => onRunBrowserAction(browserCmd)}
                            className="flex items-center space-x-1 px-1.5 py-0.5 rounded bg-emerald-500/20 hover:bg-emerald-500/30 text-emerald-300 border border-emerald-500/40 transition-colors"
                            title="Execute in Beyond Browser"
                          >
                            <Globe className="w-3 h-3" />
                            <span>Run in Browser</span>
                          </button>
                        ) : isShell ? (
                          <label
              className="flex items-center space-x-1 cursor-pointer hover:text-slate-200 shrink-0"
              title="Enable Google Search Grounding for live web answers (Gemini models)"
            >
              <input
                type="checkbox"
                checked={useWebGrounding}
                onChange={(e) => setUseWebGrounding(e.target.checked)}
                className="rounded bg-[#17122b] border-[#382b63] text-purple-500"
              />
              <Globe className="w-3 h-3 text-purple-400" />
              <span>Web</span>
            </label>

            <button
                            onClick={() => onRunCommandInTerminal(seg.content)}
                            className="flex items-center space-x-1 px-1.5 py-0.5 rounded bg-purple-500/20 hover:bg-purple-500/30 text-purple-200 border border-purple-500/40 transition-colors"
                            title="Run in Terminal"
                          >
                            <Terminal className="w-3 h-3" />
                            <span>Run</span>
                          </button>
                        ) : (
                          <>
                            <label
              className="flex items-center space-x-1 cursor-pointer hover:text-slate-200 shrink-0"
              title="Enable Google Search Grounding for live web answers (Gemini models)"
            >
              <input
                type="checkbox"
                checked={useWebGrounding}
                onChange={(e) => setUseWebGrounding(e.target.checked)}
                className="rounded bg-[#17122b] border-[#382b63] text-purple-500"
              />
              <Globe className="w-3 h-3 text-purple-400" />
              <span>Web</span>
            </label>

            <button
                              onClick={() => handleApplyCode(seg.content, seg.language || '', blockKey)}
                              className="flex items-center space-x-1 px-1.5 py-0.5 rounded bg-emerald-500/20 hover:bg-emerald-500/30 text-emerald-300 border border-emerald-500/40 transition-colors"
                              title="Review changes to the active file"
                            >
                              <Sparkles className="w-3 h-3" />
                              <span>Review &amp; Apply</span>
                            </button>
                            {!isPatch && <button
                              onClick={() => onCreateFileFromCode(seg.content, seg.language)}
                              className="flex items-center space-x-1 px-1.5 py-0.5 rounded bg-[#221a3f] hover:bg-[#2b214d] text-purple-300 border border-[#4c3a85] transition-colors"
                              title="New File from Code"
                            >
                              <Plus className="w-3 h-3" />
                              <span>New File</span>
                            </button>}
                          </>
                        )}
                      </div>
                    </div>
                    <pre className="p-2.5 text-[11px] font-mono text-slate-200 overflow-x-auto leading-relaxed">
                      <code>{seg.content}</code>
                    </pre>
                    {applyError?.key === blockKey && (
                      <p role="alert" className="border-t border-amber-500/30 bg-amber-500/10 px-2.5 py-2 text-[11px] text-amber-300">
                        {applyError.message}
                      </p>
                    )}
                  </div>
                );
              })}
            </div>
          );
        })}

        {isGenerating && (
          <div className="p-2.5 rounded-lg text-xs bg-[#17122b] border border-purple-500/35 text-purple-300 flex items-center space-x-2.5">
            <AtomLoadingIcon />
            <div className="flex-1 min-w-0">
              <div className="flex items-center justify-between gap-2 font-medium">
                <span className="truncate">
                  {elapsedSeconds < 4
                    ? 'Preparing context & prompt...'
                    : elapsedSeconds < 13
                    ? `Connecting to ${currentModelMeta.modelName}...`
                    : elapsedSeconds < 30
                    ? 'Thinking & reasoning...'
                    : 'Warming up / generating response...'}
                </span>
                <span className="font-mono text-[11px] opacity-80 shrink-0">{elapsedSeconds}s</span>
              </div>
            </div>
          </div>
        )}
        <div ref={messagesEndRef} />
        </div>
      </div>

      {/* 8. Composer */}
      <div className="relative z-10 p-2.5 bg-[#090714]/90 backdrop-blur-sm border-t border-[#261e42]">
        <div className={isFullChatMode ? 'max-w-3xl mx-auto w-full space-y-1.5' : 'space-y-1.5'}>
        <input
          ref={imageInputRef}
          type="file"
          accept="image/*"
          multiple
          className="hidden"
          onChange={(e) => {
            if (e.target.files) handleAttachImageFiles(e.target.files);
            e.target.value = '';
          }}
        />

        {attachedImages.length > 0 && (
          <div className="flex flex-wrap gap-1.5 pb-1">
            {attachedImages.map((img) => (
              <div
                key={img.id}
                className="relative group rounded border border-purple-500/40 bg-[#17122b] p-0.5"
              >
                <img
                  src={img.dataUrl}
                  alt={img.name}
                  className="h-12 w-16 object-cover rounded-xs"
                />
                <label
              className="flex items-center space-x-1 cursor-pointer hover:text-slate-200 shrink-0"
              title="Enable Google Search Grounding for live web answers (Gemini models)"
            >
              <input
                type="checkbox"
                checked={useWebGrounding}
                onChange={(e) => setUseWebGrounding(e.target.checked)}
                className="rounded bg-[#17122b] border-[#382b63] text-purple-500"
              />
              <Globe className="w-3 h-3 text-purple-400" />
              <span>Web</span>
            </label>

            <button
                  type="button"
                  onClick={() =>
                    setAttachedImages((prev) => prev.filter((item) => item.id !== img.id))
                  }
                  className="absolute -top-1.5 -right-1.5 w-4 h-4 rounded-full bg-rose-600 text-white text-[10px] flex items-center justify-center shadow"
                  title="Remove screenshot"
                >
                  ×
                </button>
              </div>
            ))}
          </div>
        )}

        <div className="flex items-center justify-between">
          {!isFullChatMode ? (
          <div className="relative" ref={quickPromptsRef}>
            <label
              className="flex items-center space-x-1 cursor-pointer hover:text-slate-200 shrink-0"
              title="Enable Google Search Grounding for live web answers (Gemini models)"
            >
              <input
                type="checkbox"
                checked={useWebGrounding}
                onChange={(e) => setUseWebGrounding(e.target.checked)}
                className="rounded bg-[#17122b] border-[#382b63] text-purple-500"
              />
              <Globe className="w-3 h-3 text-purple-400" />
              <span>Web</span>
            </label>

            <button
              onClick={() => setIsQuickPromptsOpen(!isQuickPromptsOpen)}
              className="flex items-center space-x-1 px-2 py-0.5 rounded bg-[#17122b] hover:bg-[#221a3f] border border-[#382b63] text-[10px] text-purple-300 transition-colors"
              title="Quick Action Prompts"
            >
              <Zap className="w-3 h-3 text-purple-400" />
              <span>⚡ Quick Prompts</span>
              <ChevronDown className="w-2.5 h-2.5 text-slate-400" />
            </button>

            {isQuickPromptsOpen && (
              <div className="absolute left-0 bottom-7 w-64 bg-[#0d0a1a] border border-[#382b63] rounded-lg shadow-2xl py-1 text-xs text-slate-200 z-50">
                <div className="px-3 py-1 text-[10px] uppercase font-bold text-slate-500">
                  1-Click Workspace Prompts
                </div>
                {quickPromptsList.map((item) => (
                  <label
              className="flex items-center space-x-1 cursor-pointer hover:text-slate-200 shrink-0"
              title="Enable Google Search Grounding for live web answers (Gemini models)"
            >
              <input
                type="checkbox"
                checked={useWebGrounding}
                onChange={(e) => setUseWebGrounding(e.target.checked)}
                className="rounded bg-[#17122b] border-[#382b63] text-purple-500"
              />
              <Globe className="w-3 h-3 text-purple-400" />
              <span>Web</span>
            </label>

            <button
                    key={item.label}
                    onClick={() => {
                      setIsQuickPromptsOpen(false);
                      handleSend(item.prompt);
                    }}
                    className="w-full px-3 py-1.5 text-left hover:bg-[#221a3f] text-slate-200 hover:text-purple-300 transition-colors text-[11px] flex items-center justify-between"
                  >
                    <span>{item.label}</span>
                    <Send className="w-2.5 h-2.5 text-slate-500" />
                  </button>
                ))}
              </div>
            )}
          </div>
          ) : (
            <span className="text-[10px] text-slate-500">Paste (`Ctrl+V`) or attach a screenshot</span>
          )}

          <button
            type="button"
            onClick={() => imageInputRef.current?.click()}
            className="flex items-center space-x-1 px-2 py-0.5 rounded bg-[#17122b] hover:bg-[#221a3f] border border-[#382b63] text-[10px] text-purple-300 transition-colors"
            title="Attach screenshot or image (or paste with Ctrl+V)"
          >
            <ImagePlus className="w-3 h-3 text-purple-400" />
            <span>Screenshot</span>
          </button>
        </div>

        <div className="flex items-center space-x-2">
          <textarea
            rows={isFullChatMode ? 3 : 2}
            value={inputText}
            onChange={(e) => setInputText(e.target.value)}
            onPaste={(e) => {
              const items = e.clipboardData?.files;
              if (items && items.length > 0) {
                const hasImage = Array.from(items).some((f) => f.type.startsWith('image/'));
                if (hasImage) {
                  e.preventDefault();
                  handleAttachImageFiles(items);
                }
              }
            }}
            onKeyDown={(e) => {
              if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                handleSend();
              }
            }}
            placeholder={
              isFullChatMode
                ? `Message ${currentModelMeta.modelFamily} (or paste screenshot)...`
                : `Ask ${currentModelMeta.modelFamily} or paste screenshot...`
            }
            className="flex-1 bg-[#17122b] border border-[#382b63] rounded p-2 text-xs text-slate-100 placeholder-slate-500 focus:outline-none focus:border-purple-400 resize-none font-sans"
          />

          {isGenerating ? (
            <label
              className="flex items-center space-x-1 cursor-pointer hover:text-slate-200 shrink-0"
              title="Enable Google Search Grounding for live web answers (Gemini models)"
            >
              <input
                type="checkbox"
                checked={useWebGrounding}
                onChange={(e) => setUseWebGrounding(e.target.checked)}
                className="rounded bg-[#17122b] border-[#382b63] text-purple-500"
              />
              <Globe className="w-3 h-3 text-purple-400" />
              <span>Web</span>
            </label>

            <button
              onClick={handleStop}
              className="p-2.5 bg-rose-500/20 hover:bg-rose-500/30 text-rose-300 border border-rose-500/40 rounded transition-colors"
              title="Stop Generation"
            >
              <Square className="w-4 h-4" />
            </button>
          ) : (
            <label
              className="flex items-center space-x-1 cursor-pointer hover:text-slate-200 shrink-0"
              title="Enable Google Search Grounding for live web answers (Gemini models)"
            >
              <input
                type="checkbox"
                checked={useWebGrounding}
                onChange={(e) => setUseWebGrounding(e.target.checked)}
                className="rounded bg-[#17122b] border-[#382b63] text-purple-500"
              />
              <Globe className="w-3 h-3 text-purple-400" />
              <span>Web</span>
            </label>

            <button
              onClick={() => handleSend()}
              disabled={!inputText.trim() && attachedImages.length === 0}
              className="p-2.5 bg-purple-600 hover:bg-purple-500 disabled:opacity-40 text-white font-bold rounded transition-colors"
              title="Send Prompt"
            >
              <Send className="w-4 h-4" />
            </button>
          )}
        </div>
        </div>
      </div>
      </div>

      {/* Full-size Image Preview Lightbox */}
      {previewImage && (
        <div
          onClick={() => setPreviewImage(null)}
          className="fixed inset-0 z-50 flex items-center justify-center bg-black/80 backdrop-blur-sm p-6"
        >
          <div
            onClick={(e) => e.stopPropagation()}
            className="max-w-5xl max-h-[90vh] flex flex-col rounded-xl border border-purple-500/40 bg-[#0d0a1a] shadow-2xl overflow-hidden"
          >
            <div className="px-4 py-2.5 border-b border-[#261e42] bg-[#130f24] flex items-center justify-between text-xs">
              <span className="font-mono text-purple-200 truncate">{previewImage.name}</span>
              <div className="flex items-center space-x-2">
                <label
              className="flex items-center space-x-1 cursor-pointer hover:text-slate-200 shrink-0"
              title="Enable Google Search Grounding for live web answers (Gemini models)"
            >
              <input
                type="checkbox"
                checked={useWebGrounding}
                onChange={(e) => setUseWebGrounding(e.target.checked)}
                className="rounded bg-[#17122b] border-[#382b63] text-purple-500"
              />
              <Globe className="w-3 h-3 text-purple-400" />
              <span>Web</span>
            </label>

            <button
                  type="button"
                  onClick={() => {
                    setAttachedImages((prev) =>
                      prev.length >= 4 ? prev : [...prev, { ...previewImage, id: `${Date.now()}` }]
                    );
                    setPreviewImage(null);
                  }}
                  className="px-2.5 py-1 rounded bg-purple-600 hover:bg-purple-500 text-white text-[11px] font-semibold"
                >
                  Re-attach to Prompt
                </button>
                <label
              className="flex items-center space-x-1 cursor-pointer hover:text-slate-200 shrink-0"
              title="Enable Google Search Grounding for live web answers (Gemini models)"
            >
              <input
                type="checkbox"
                checked={useWebGrounding}
                onChange={(e) => setUseWebGrounding(e.target.checked)}
                className="rounded bg-[#17122b] border-[#382b63] text-purple-500"
              />
              <Globe className="w-3 h-3 text-purple-400" />
              <span>Web</span>
            </label>

            <button
                  type="button"
                  onClick={() => setPreviewImage(null)}
                  className="p-1 text-slate-400 hover:text-slate-100 rounded hover:bg-[#221a3f]"
                >
                  <X className="w-4 h-4" />
                </button>
              </div>
            </div>
            <div className="p-4 overflow-auto flex items-center justify-center bg-[#07060e]">
              <img
                src={previewImage.dataUrl}
                alt={previewImage.name}
                className="max-w-full max-h-[78vh] object-contain rounded"
              />
            </div>
          </div>
        </div>
      )}
    </div>
  );
};
