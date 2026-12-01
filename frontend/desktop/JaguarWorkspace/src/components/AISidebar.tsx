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
  Code2,
  Hammer,
  HelpCircle,
  Zap,
  Cpu,
  MoreVertical,
  Terminal,
} from 'lucide-react';
import {
  ChatMessage,
  ChatSession,
  ContextFile,
  JaguarModelMeta,
  JaguarRuntimeMode,
} from '../types/workspace';
import {
  sendJaguarAiQuery,
  checkJaguarRuntimeHealth,
  checkJaguarLocalHealth,
  resolveJaguarModalUrl,
  JAGUAR_LOCAL_RUNTIME_DEFAULTS,
  JAGUAR_MODAL_ENDPOINTS,
  JAGUAR_MODAL_URL_STORAGE_PREFIX,
  RuntimeHealthStatus,
} from '../services/jaguarAiService';

interface AISidebarProps {
  activeFileName?: string;
  activeFileContent?: string;
  availableFiles: ContextFile[];
  onApplyCodeToEditor: (code: string) => void;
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
    modelName: 'Beyond-1 Cloud Runtime',
    version: '0.5.2',
    size: 'Cloud Direct',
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

function createInitialWelcomeMessage(): ChatMessage {
  return {
    id: 'welcome-1',
    role: 'assistant',
    content:
      '👋 **Jaguar Adapter & Gemini Workspace Engine** ready.\n\n' +
      '• **Offline Ecosystem Ready**: Ask about the **BIT Ecosystem**, **Jaguar Adapter**, **Beyond ID**, **BIT$ Wallet**, or generate code.\n' +
      '• **Live Google Cloud AI**: Select **Google Gemini 3.8 Flash** and connect your free [Google AI Studio API Key](https://aistudio.google.com/app/apikey) for cloud multi-turn reasoning.\n' +
      '• **Available Models**: All ready engines appear at the top of the model selector. Greyed models automatically prompt for keys when chosen.',
    timestamp: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
  };
}

function createDefaultSession(modelId = 'gemini-3.8-flash', mode: JaguarRuntimeMode = 'code'): ChatSession {
  return {
    id: `session-${Date.now()}`,
    title: 'New Jaguar Session',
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
  onClose: _onClose,
}) => {
  const [selectedModelId, setSelectedModelId] = useState<string>('gemini-3.8-flash');
  const [runtimeMode, setRuntimeMode] = useState<JaguarRuntimeMode>('code');

  // Multi-provider API Keys state
  const [keys, setKeys] = useState({
    gemini: '',
    openrouter: '',
    groq: '',
    mistral: '',
    nvidia: '',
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
  const [isModeDropdownOpen, setIsModeDropdownOpen] = useState(false);
  const [isQuickPromptsOpen, setIsQuickPromptsOpen] = useState(false);
  const [isSettingsMenuOpen, setIsSettingsMenuOpen] = useState(false);
  const [showKeyRequestDrawer, setShowKeyRequestDrawer] = useState(false);
  const [keyRequestMessage, setKeyRequestMessage] = useState<string | null>(null);

  const modelDropdownRef = useRef<HTMLDivElement>(null);
  const modeDropdownRef = useRef<HTMLDivElement>(null);
  const quickPromptsRef = useRef<HTMLDivElement>(null);
  const settingsMenuRef = useRef<HTMLDivElement>(null);
  const keyInputRef = useRef<HTMLInputElement>(null);

  const [sessions, setSessions] = useState<ChatSession[]>(() => {
    try {
      const saved = localStorage.getItem(STORAGE_SESSIONS_KEY);
      if (saved) {
        const parsed = JSON.parse(saved);
        if (Array.isArray(parsed) && parsed.length > 0) {
          return parsed.map((s: ChatSession) => {
            if (s.modelId === 'gemini-2.0-flash' || s.modelId === 'gemini-1.5-flash' || s.modelId === 'gemini-1.5-pro') {
              return { ...s, modelId: 'gemini-3.8-flash' };
            }
            return s;
          });
        }
      }
    } catch {
      // ignore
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

  // Load saved API keys from localStorage
  useEffect(() => {
    const gemini = localStorage.getItem('gemini_api_key') || localStorage.getItem('jaguar_ai_api_key') || '';
    const openrouter = localStorage.getItem('openrouter_api_key') || '';
    const groq = localStorage.getItem('groq_api_key') || '';
    const mistral = localStorage.getItem('mistral_api_key') || '';
    const nvidia = localStorage.getItem('nvidia_api_key') || '';
    const jaguarToken = localStorage.getItem('jaguar_runtime_token') || '';
    const savedUrl = localStorage.getItem('jaguar_runtime_url') || 'http://127.0.0.1:8088';

    const savedUrl30b =
      localStorage.getItem('jaguar_runtime_url_30b') || JAGUAR_LOCAL_RUNTIME_DEFAULTS['jaguar-runtime-local-30b'];

    setKeys({ gemini, openrouter, groq, mistral, nvidia, jaguarToken });
    setRuntimeUrl(savedUrl);
    setRuntimeUrl30b(savedUrl30b);

    // Initial check of local daemon health
    checkJaguarRuntimeHealth(savedUrl).then(setLocalHealth).catch(() => {});
    refreshLocal30bHealth(savedUrl30b);
  }, []);

  // Close menus on click outside
  useEffect(() => {
    const handleClickOutside = (e: MouseEvent) => {
      const target = e.target as Node;
      if (modelDropdownRef.current && !modelDropdownRef.current.contains(target)) {
        setIsModelDropdownOpen(false);
      }
      if (modeDropdownRef.current && !modeDropdownRef.current.contains(target)) {
        setIsModeDropdownOpen(false);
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
      localStorage.setItem(STORAGE_SESSIONS_KEY, JSON.stringify(sessions.slice(0, 20)));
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
        const hasKey = Boolean(keys.jaguarToken && keys.jaguarToken.trim().length > 0);
        return {
          ...model,
          availability: hasKey ? 'ready' : 'needs_key',
          statusBadge: hasKey ? 'Ready' : 'Key Required',
          keyLabel: 'JAGUAR_RUNTIME_TOKEN (Beyond-1 Cloud)',
          storageKey: 'jaguarToken',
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

    // Determine appropriate API key for the selected model
    let effectiveKey = keys.gemini;
    if (selectedModelId.startsWith('openrouter-')) effectiveKey = keys.openrouter || keys.gemini;
    else if (selectedModelId.startsWith('groq-')) effectiveKey = keys.groq;
    else if (selectedModelId.startsWith('mistral-')) effectiveKey = keys.mistral;
    else if (selectedModelId.startsWith('nvidia-')) effectiveKey = keys.nvidia;
    else if (
      selectedModelId === 'jaguar-runtime-local' ||
      selectedModelId === 'jaguar-runtime-local-30b' ||
      selectedModelId.startsWith('jaguar-modal-')
    )
      effectiveKey = keys.jaguarToken;

    const responseText = await sendJaguarAiQuery({
      prompt: textToSend,
      modelId: selectedModelId,
      mode: runtimeMode,
      apiKey: effectiveKey,
      runtimeUrl: selectedModelId === 'jaguar-runtime-local-30b' ? runtimeUrl30b : runtimeUrl,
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

  const quickPromptsList = [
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
    <div className="w-96 bg-[#0d1322] border-l border-[#1e293b] flex flex-col h-full select-none shrink-0 z-10 font-sans">
      {/* 1. Header with Mode Selector, History & Overflow Hamburger Menu */}
      <div className="h-11 px-3 border-b border-[#1e293b] flex items-center justify-between bg-[#0b0f19]">
        <div className="flex items-center space-x-2">
          <Cpu className="w-4 h-4 text-amber-400" />
          <span className="text-xs font-bold tracking-wider text-slate-100 uppercase">
            Jaguar Runtime
          </span>
        </div>

        <div className="flex items-center space-x-1.5">
          {/* Mode Dropdown Menu (Replaces bulky full-width mode tabs) */}
          <div className="relative" ref={modeDropdownRef}>
            <button
              onClick={() => setIsModeDropdownOpen(!isModeDropdownOpen)}
              className="flex items-center space-x-1 px-2 py-1 rounded bg-[#162032] hover:bg-[#1e2d47] text-amber-400 border border-[#2d3f5e] text-[11px] font-semibold uppercase tracking-wider transition-colors"
              title="Change Thinking Mode"
            >
              {runtimeMode === 'code' && <Code2 className="w-3 h-3 text-amber-400" />}
              {runtimeMode === 'build' && <Hammer className="w-3 h-3 text-sky-400" />}
              {runtimeMode === 'explain' && <HelpCircle className="w-3 h-3 text-emerald-400" />}
              <span>{runtimeMode}</span>
              <ChevronDown className="w-3 h-3 text-slate-400" />
            </button>

            {isModeDropdownOpen && (
              <div className="absolute right-0 top-8 w-44 bg-[#0d1322] border border-[#2d3f5e] rounded-lg shadow-2xl py-1 text-xs text-slate-200 z-50">
                <div className="px-2.5 py-1 text-[10px] uppercase font-bold text-slate-500">
                  Select Mode
                </div>
                {(['code', 'build', 'explain'] as JaguarRuntimeMode[]).map((mode) => (
                  <button
                    key={mode}
                    onClick={() => {
                      setRuntimeMode(mode);
                      setIsModeDropdownOpen(false);
                    }}
                    className={`w-full px-2.5 py-1.5 flex items-center justify-between text-left hover:bg-[#1e2d47] transition-colors ${
                      runtimeMode === mode ? 'text-amber-400 font-bold bg-[#162032]' : 'text-slate-300'
                    }`}
                  >
                    <span className="capitalize">{mode} Mode</span>
                    {runtimeMode === mode && <Check className="w-3 h-3 text-amber-400" />}
                  </button>
                ))}
              </div>
            )}
          </div>

          {/* Chat History Dropdown Toggle */}
          <button
            onClick={() => setShowHistoryDropdown(!showHistoryDropdown)}
            className="flex items-center space-x-1 px-1.5 py-1 rounded bg-[#162032] hover:bg-[#1e2d47] text-slate-300 border border-[#2d3f5e] text-[11px]"
            title="Chat Sessions History"
          >
            <History className="w-3 h-3 text-amber-400" />
            <span>{sessions.length}</span>
          </button>

          {/* New Chat Session */}
          <button
            onClick={handleNewSession}
            className="p-1 rounded bg-[#162032] hover:bg-[#1e2d47] text-amber-400 border border-[#2d3f5e]"
            title="New Chat Session"
          >
            <Plus className="w-3.5 h-3.5" />
          </button>

          {/* Settings & Keys Overflow Menu */}
          <div className="relative" ref={settingsMenuRef}>
            <button
              onClick={() => setIsSettingsMenuOpen(!isSettingsMenuOpen)}
              className="p-1 rounded bg-[#162032] hover:bg-[#1e2d47] text-slate-300 border border-[#2d3f5e]"
              title="More Actions & API Keys"
            >
              <MoreVertical className="w-3.5 h-3.5" />
            </button>

            {isSettingsMenuOpen && (
              <div className="absolute right-0 top-8 w-56 bg-[#0d1322] border border-[#2d3f5e] rounded-lg shadow-2xl py-1 text-xs text-slate-200 z-50">
                <button
                  onClick={() => {
                    setIsSettingsMenuOpen(false);
                    setShowKeyRequestDrawer(true);
                  }}
                  className="w-full px-3 py-1.5 flex items-center space-x-2 text-left hover:bg-[#1e2d47] text-amber-300"
                >
                  <Key className="w-3.5 h-3.5 text-amber-400" />
                  <span>Configure API Keys...</span>
                </button>
                <button
                  onClick={() => {
                    setIsSettingsMenuOpen(false);
                    setShowModalEndpointsPanel(true);
                  }}
                  className="w-full px-3 py-1.5 flex items-center space-x-2 text-left hover:bg-[#1e2d47] text-sky-300"
                >
                  <Globe className="w-3.5 h-3.5 text-sky-400" />
                  <span>Beyond-1 Cloud Endpoints...</span>
                </button>
                <button
                  onClick={() => {
                    setIsSettingsMenuOpen(false);
                    handleNewSession();
                  }}
                  className="w-full px-3 py-1.5 flex items-center space-x-2 text-left hover:bg-[#1e2d47] text-slate-300"
                >
                  <Plus className="w-3.5 h-3.5 text-sky-400" />
                  <span>New Chat Thread</span>
                </button>
                <button
                  onClick={() => {
                    setIsSettingsMenuOpen(false);
                    updateActiveSessionMessages(() => [createInitialWelcomeMessage()]);
                  }}
                  className="w-full px-3 py-1.5 flex items-center space-x-2 text-left hover:bg-[#1e2d47] text-rose-300"
                >
                  <Trash2 className="w-3.5 h-3.5 text-rose-400" />
                  <span>Clear Current Conversation</span>
                </button>
              </div>
            )}
          </div>
        </div>
      </div>

      {/* 2. Chat Sessions Dropdown Panel */}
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

      {/* 3. Model Selector (Ordered by Availability + Custom Dropdown with Grey/Request Key) */}
      <div className="p-2.5 border-b border-[#1e293b] bg-[#0b0f19] space-y-2">
        <div className="flex items-center justify-between text-slate-400 text-[11px]">
          <span className="flex items-center space-x-1.5">
            <Globe className="w-3.5 h-3.5 text-sky-400" />
            <span className="font-semibold text-slate-300">Model Selector</span>
          </span>

          <button
            onClick={() => setShowKeyRequestDrawer(!showKeyRequestDrawer)}
            className="flex items-center space-x-1 text-amber-400 hover:text-amber-300 transition-colors"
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
            className="w-full bg-[#162032] hover:bg-[#1a263c] border border-[#2d3f5e] rounded-md px-2.5 py-1.5 text-xs text-left flex items-center justify-between transition-colors focus:outline-none focus:border-amber-400"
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
                    ? 'bg-amber-500/15 text-amber-300 border border-amber-500/30'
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
            <div className="absolute left-0 top-9 w-full bg-[#0d1322] border border-[#2d3f5e] rounded-lg shadow-2xl py-1 text-xs text-slate-200 z-50 max-h-72 overflow-y-auto">
              {/* Ready / Available Models Section */}
              <div className="px-2.5 py-1 text-[10px] uppercase font-bold text-emerald-400 bg-emerald-950/20 flex items-center justify-between">
                <span>● Available Now (Ready)</span>
                <span className="text-[9px] font-mono">Instant Use</span>
              </div>
              {sortedModels
                .filter((m) => m.availability === 'ready')
                .map((m) => (
                  <button
                    key={m.id}
                    onClick={() => handleSelectModel(m)}
                    className={`w-full px-2.5 py-1.5 flex items-center justify-between text-left hover:bg-[#1e2d47] transition-colors ${
                      m.id === selectedModelId ? 'bg-amber-500/15 text-amber-300 font-medium' : 'text-slate-200'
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
              <div className="px-2.5 py-1 text-[10px] uppercase font-bold text-amber-400 bg-amber-950/20 flex items-center justify-between mt-1 border-t border-[#1e293b]">
                <span>🔑 Requires API Key (Click to Connect)</span>
                <span className="text-[9px] font-mono">Free Tier Available</span>
              </div>
              {sortedModels
                .filter((m) => m.availability === 'needs_key')
                .map((m) => (
                  <button
                    key={m.id}
                    onClick={() => handleSelectModel(m)}
                    className={`w-full px-2.5 py-1.5 flex items-center justify-between text-left hover:bg-[#1a253a] transition-colors ${
                      m.id === selectedModelId
                        ? 'bg-amber-500/10 text-amber-300'
                        : 'text-slate-400 opacity-75 hover:opacity-100 hover:text-slate-200'
                    }`}
                  >
                    <div className="truncate pr-1">
                      <div className="truncate text-[11px] flex items-center space-x-1">
                        <Key className="w-2.5 h-2.5 text-amber-400 shrink-0" />
                        <span>{m.modelName}</span>
                      </div>
                      <div className="text-[9px] text-slate-500 font-mono">
                        {m.provider} · {m.keyLabel || 'API Key'}
                      </div>
                    </div>
                    <span className="text-[9px] bg-amber-500/15 text-amber-300 border border-amber-500/30 px-1.5 py-0.5 rounded font-mono shrink-0">
                      Request Key
                    </span>
                  </button>
                ))}

              {/* Local Daemons Section (Greyed out if offline) */}
              <div className="px-2.5 py-1 text-[10px] uppercase font-bold text-slate-400 bg-[#162032] flex items-center justify-between mt-1 border-t border-[#1e293b]">
                <span>🖥️ Local Daemons (Requires Server)</span>
                <span className="text-[9px] font-mono">Local Host</span>
              </div>
              {sortedModels
                .filter((m) => m.availability === 'needs_local')
                .map((m) => (
                  <button
                    key={m.id}
                    onClick={() => handleSelectModel(m)}
                    className={`w-full px-2.5 py-1.5 flex items-center justify-between text-left hover:bg-[#162032] transition-colors ${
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
          <div className="p-2 bg-amber-500/10 border border-amber-500/30 rounded text-xs text-amber-300 flex items-start justify-between space-x-2">
            <div className="flex items-start space-x-1.5">
              <AlertCircle className="w-3.5 h-3.5 text-amber-400 mt-0.5 shrink-0" />
              <div className="text-[11px] leading-snug">{keyRequestMessage}</div>
            </div>
            {currentModelMeta.availability === 'needs_key' && (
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
          <div className="p-2.5 bg-[#162032] border border-amber-500/40 rounded-lg space-y-2 text-xs">
            <div className="flex items-center justify-between">
              <span className="font-semibold text-amber-300 flex items-center space-x-1.5">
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
                  className="text-sky-400 hover:underline text-[10px] flex items-center space-x-0.5"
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
                className="w-full bg-[#0b0f19] border border-[#2d3f5e] rounded px-2 py-1 text-xs text-slate-100 font-mono focus:outline-none focus:border-amber-400"
              />
            ) : currentModelMeta.storageKey === 'groq' ? (
              <input
                ref={keyInputRef}
                type="password"
                value={keys.groq}
                onChange={(e) => handleUpdateKey('groq', e.target.value)}
                placeholder="Paste Groq API Key (gsk_...)"
                className="w-full bg-[#0b0f19] border border-[#2d3f5e] rounded px-2 py-1 text-xs text-slate-100 font-mono focus:outline-none focus:border-amber-400"
              />
            ) : currentModelMeta.id === 'jaguar-runtime-local' ? (
              <>
                <input
                  type="text"
                  value={runtimeUrl}
                  onChange={(e) => handleSaveRuntimeUrl(e.target.value)}
                  placeholder="http://127.0.0.1:8088"
                  className="w-full bg-[#0b0f19] border border-[#2d3f5e] rounded px-2 py-1 text-xs text-slate-100 font-mono focus:outline-none focus:border-amber-400 mb-1"
                />
                <input
                  ref={keyInputRef}
                  type="password"
                  value={keys.jaguarToken}
                  onChange={(e) => handleUpdateKey('jaguarToken', e.target.value)}
                  placeholder="Paste JAGUAR_RUNTIME_TOKEN..."
                  className="w-full bg-[#0b0f19] border border-[#2d3f5e] rounded px-2 py-1 text-xs text-slate-100 font-mono focus:outline-none focus:border-amber-400"
                />
              </>
            ) : currentModelMeta.id === 'jaguar-runtime-local-30b' ? (
              <>
                <input
                  type="text"
                  value={runtimeUrl30b}
                  onChange={(e) => handleSaveRuntimeUrl30b(e.target.value)}
                  placeholder={JAGUAR_LOCAL_RUNTIME_DEFAULTS['jaguar-runtime-local-30b']}
                  className="w-full bg-[#0b0f19] border border-[#2d3f5e] rounded px-2 py-1 text-xs text-slate-100 font-mono focus:outline-none focus:border-amber-400 mb-1"
                />
                <input
                  ref={keyInputRef}
                  type="password"
                  value={keys.jaguarToken}
                  onChange={(e) => handleUpdateKey('jaguarToken', e.target.value)}
                  placeholder="Paste JAGUAR_RUNTIME_TOKEN..."
                  className="w-full bg-[#0b0f19] border border-[#2d3f5e] rounded px-2 py-1 text-xs text-slate-100 font-mono focus:outline-none focus:border-amber-400"
                />
              </>
            ) : currentModelMeta.id.startsWith('jaguar-modal-') ? (
              <>
                <input
                  type="text"
                  value={modalUrls[currentModelMeta.id] || ''}
                  onChange={(e) => handleSaveModalUrl(currentModelMeta.id, e.target.value)}
                  placeholder={JAGUAR_MODAL_ENDPOINTS[currentModelMeta.id] || 'https://<workspace>--<app>-<function>.modal.run'}
                  className="w-full bg-[#0b0f19] border border-[#2d3f5e] rounded px-2 py-1 text-xs text-slate-100 font-mono focus:outline-none focus:border-amber-400 mb-1"
                />
                <input
                  ref={keyInputRef}
                  type="password"
                  value={keys.jaguarToken}
                  onChange={(e) => handleUpdateKey('jaguarToken', e.target.value)}
                  placeholder="Paste JAGUAR_RUNTIME_TOKEN..."
                  className="w-full bg-[#0b0f19] border border-[#2d3f5e] rounded px-2 py-1 text-xs text-slate-100 font-mono focus:outline-none focus:border-amber-400"
                />
              </>
            ) : (
              <input
                ref={keyInputRef}
                type="password"
                value={keys.gemini}
                onChange={(e) => handleUpdateKey('gemini', e.target.value)}
                placeholder="Paste Google Gemini Key (AIzaSy...)"
                className="w-full bg-[#0b0f19] border border-[#2d3f5e] rounded px-2 py-1 text-xs text-slate-100 font-mono focus:outline-none focus:border-amber-400"
              />
            )}

            <div className="flex items-center justify-between pt-1">
              <span className="text-[10px] text-slate-400 font-mono">
                Saved securely in local storage
              </span>
              <button
                onClick={() => {
                  setShowKeyRequestDrawer(false);
                  setKeyRequestMessage(null);
                }}
                className="px-2.5 py-1 bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold rounded text-[10px] transition-colors"
              >
                Done
              </button>
            </div>
          </div>
        )}

        {/* 5B. Beyond-1 Cloud (Modal) Endpoint Settings */}
        {showModalEndpointsPanel && (
          <div className="p-2.5 bg-[#162032] border border-sky-500/40 rounded-lg space-y-2 text-xs">
            <span className="font-semibold text-sky-300 flex items-center space-x-1.5">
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
                  className="w-full bg-[#0b0f19] border border-[#2d3f5e] rounded px-2 py-1 text-xs text-slate-100 font-mono focus:outline-none focus:border-sky-400"
                />
              </label>
            ))}
            <div className="flex items-center justify-between pt-1">
              <span className="text-[10px] text-slate-400 font-mono">Empty = default endpoint</span>
              <button
                onClick={() => setShowModalEndpointsPanel(false)}
                className="px-2.5 py-1 bg-sky-500 hover:bg-sky-400 text-slate-950 font-bold rounded text-[10px] transition-colors"
              >
                Done
              </button>
            </div>
          </div>
        )}

        {/* 6. Context Attachment Bar */}
        <div className="flex items-center justify-between pt-0.5">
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
            title="Attach additional files to prompt context"
          >
            <Layers className="w-3 h-3" />
            <span>+ Files ({attachedContextFiles.length})</span>
          </button>
        </div>

        {/* Multi-file context chips */}
        {attachedContextFiles.length > 0 && (
          <div className="flex flex-wrap gap-1 pt-1">
            {attachedContextFiles.map((f) => (
              <span
                key={f.path}
                className="inline-flex items-center space-x-1 px-1.5 py-0.5 bg-amber-500/15 border border-amber-500/30 rounded text-[10px] text-amber-200 font-mono"
              >
                <span className="truncate max-w-[120px]">{f.name}</span>
                <button
                  onClick={() => toggleContextFile(f.path)}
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
          <div className="p-2 bg-[#080c14] border border-[#2d3f5e] rounded-md max-h-32 overflow-y-auto space-y-1 text-xs">
            <div className="text-[10px] text-slate-400 font-semibold flex items-center justify-between">
              <span>Select files for prompt context:</span>
              <span className="font-mono text-amber-400">
                {(totalContextChars / 1000).toFixed(1)}k chars
              </span>
            </div>
            {availableFiles.length === 0 ? (
              <div className="text-[10px] text-slate-500 py-1">
                Open workspace files to attach.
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

      {/* 7. Chat Message Stream */}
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
                  {msg.role === 'user' ? 'You' : 'Beyond-1 Engine'}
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
                    <div
                      key={idx}
                      className="whitespace-pre-wrap leading-relaxed break-words font-sans text-slate-200 text-xs"
                    >
                      {seg.content}
                    </div>
                  );
                }

                const blockKey = `${msg.id}-${idx}`;
                const isCopied = copiedBlockKey === blockKey;
                const isApplied = appliedBlockKey === blockKey;
                const isShell = SHELL_LANGS.has((seg.language || '').toLowerCase());

                return (
                  <div
                    key={idx}
                    className="my-2 rounded-md bg-[#080c14] border border-[#2d3f5e] overflow-hidden"
                  >
                    <div className="h-7 px-2.5 bg-[#121927] border-b border-[#2d3f5e] flex items-center justify-between text-[10px]">
                      <span className="text-amber-400 font-mono uppercase font-semibold">
                        {seg.language || 'code'}
                      </span>
                      <div className="flex items-center space-x-1.5">
                        <button
                          onClick={() => handleCopyCode(seg.content, blockKey)}
                          className="flex items-center space-x-1 px-1.5 py-0.5 rounded hover:bg-[#1e2d47] text-slate-300 transition-colors"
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

                        {isShell ? (
                          <button
                            onClick={() => onRunCommandInTerminal(seg.content)}
                            className="flex items-center space-x-1 px-1.5 py-0.5 rounded bg-amber-500/20 hover:bg-amber-500/30 text-amber-300 border border-amber-500/40 transition-colors"
                            title="Run in Terminal"
                          >
                            <Terminal className="w-3 h-3" />
                            <span>Run</span>
                          </button>
                        ) : (
                          <>
                            <button
                              onClick={() => handleApplyCode(seg.content, blockKey)}
                              className="flex items-center space-x-1 px-1.5 py-0.5 rounded bg-emerald-500/20 hover:bg-emerald-500/30 text-emerald-300 border border-emerald-500/40 transition-colors"
                              title="Apply to Editor"
                            >
                              {isApplied ? (
                                <>
                                  <Check className="w-3 h-3 text-emerald-400" />
                                  <span>Applied!</span>
                                </>
                              ) : (
                                <>
                                  <Sparkles className="w-3 h-3" />
                                  <span>Apply</span>
                                </>
                              )}
                            </button>
                            <button
                              onClick={() => onCreateFileFromCode(seg.content, seg.language)}
                              className="flex items-center space-x-1 px-1.5 py-0.5 rounded bg-[#1e2d47] hover:bg-[#283d60] text-sky-300 border border-[#3b537d] transition-colors"
                              title="New File from Code"
                            >
                              <Plus className="w-3 h-3" />
                              <span>New File</span>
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
              Querying {currentModelMeta.modelName} ({runtimeMode.toUpperCase()})...
            </span>
          </div>
        )}
        <div ref={messagesEndRef} />
      </div>

      {/* 8. Decluttered Composer with Quick Prompts Dropdown */}
      <div className="p-2.5 bg-[#0b0f19] border-t border-[#1e293b] space-y-1.5">
        <div className="flex items-center justify-between">
          {/* Quick Prompts Dropdown Menu (Replaces the large 5-button block) */}
          <div className="relative" ref={quickPromptsRef}>
            <button
              onClick={() => setIsQuickPromptsOpen(!isQuickPromptsOpen)}
              className="flex items-center space-x-1 px-2 py-0.5 rounded bg-[#162032] hover:bg-[#1e2d47] border border-[#2d3f5e] text-[10px] text-amber-300 transition-colors"
              title="Quick Action Prompts"
            >
              <Zap className="w-3 h-3 text-amber-400" />
              <span>⚡ Quick Prompts</span>
              <ChevronDown className="w-2.5 h-2.5 text-slate-400" />
            </button>

            {isQuickPromptsOpen && (
              <div className="absolute left-0 bottom-7 w-64 bg-[#0d1322] border border-[#2d3f5e] rounded-lg shadow-2xl py-1 text-xs text-slate-200 z-50">
                <div className="px-3 py-1 text-[10px] uppercase font-bold text-slate-500">
                  1-Click Workspace Prompts
                </div>
                {quickPromptsList.map((item) => (
                  <button
                    key={item.label}
                    onClick={() => {
                      setIsQuickPromptsOpen(false);
                      handleSend(item.prompt);
                    }}
                    className="w-full px-3 py-1.5 text-left hover:bg-[#1e2d47] text-slate-200 hover:text-amber-300 transition-colors text-[11px] flex items-center justify-between"
                  >
                    <span>{item.label}</span>
                    <Send className="w-2.5 h-2.5 text-slate-500" />
                  </button>
                ))}
              </div>
            )}
          </div>

          <span className="text-[10px] text-slate-500 font-mono">
            {runtimeMode.toUpperCase()} Mode
          </span>
        </div>

        <div className="flex items-center space-x-2">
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
            placeholder={`Ask ${currentModelMeta.modelFamily} (${runtimeMode}) or workspace assistant...`}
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
    </div>
  );
};
