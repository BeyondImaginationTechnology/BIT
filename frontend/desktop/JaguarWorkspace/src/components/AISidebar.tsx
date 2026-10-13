import React, { useState, useEffect } from 'react';
import {
  Bot,
  Send,
  Square,
  Sparkles,
  FileCode2,
  Cpu,
  ShieldCheck,
  Key,
  Globe,
} from 'lucide-react';
import { ChatMessage, JaguarModelMeta } from '../types/workspace';
import { sendJaguarAiQuery } from '../services/jaguarAiService';

interface AISidebarProps {
  activeFileName?: string;
  isOpen: boolean;
  onClose: () => void;
}

const FREE_LLM_MODELS: JaguarModelMeta[] = [
  {
    id: 'gemini-1.5-flash',
    vendor: 'Google',
    provider: 'Gemini Cloud API',
    modelFamily: 'Gemini',
    modelName: 'Google Gemini 1.5 Flash (Free Tier)',
    version: '1.5.0',
    size: 'Fast API',
    license: 'Google AI Terms',
    capability: 'Cloud / API Key',
    status: 'Ready',
  },
  {
    id: 'openrouter-deepseek/deepseek-r1:free',
    vendor: 'DeepSeek',
    provider: 'Cloud',
    modelFamily: 'DeepSeek',
    modelName: 'OpenRouter: DeepSeek R1 (:free)',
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
    modelName: 'OpenRouter: Llama 3.3 70B (:free)',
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
    modelName: 'OpenRouter: Qwen 2.5 Coder 32B (:free)',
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
    modelName: 'GroqCloud: Llama 3.3 70B (High-Speed)',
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
    modelName: 'GroqCloud: DeepSeek R1 Distill 70B',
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
    modelName: 'Mistral AI: Mistral Small 3 (Free Tier)',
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
    modelName: 'Nvidia NIM: Llama 3.1 70B (Accelerated)',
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
    modelName: 'Ollama Local: Llama 3.1 8B (On-Device)',
    version: '3.1.0',
    size: '8B (4.7 GB)',
    license: 'Meta Llama 3.1',
    capability: '100% Local On-Device',
    status: 'Local',
  },
  {
    id: 'ollama-gemma2',
    vendor: 'Google',
    provider: 'Ollama Local',
    modelFamily: 'Gemma',
    modelName: 'Ollama Local: Gemma 2 2B (On-Device)',
    version: '2.0.0',
    size: '2B (1.6 GB)',
    license: 'Gemma Terms of Use',
    capability: '100% Local On-Device',
    status: 'Local',
  },
  {
    id: 'lm-studio-local',
    vendor: 'LM Studio',
    provider: 'LM Studio Server',
    modelFamily: 'OpenAI Format',
    modelName: 'LM Studio Local Server (http://localhost:1234)',
    version: '1.0.0',
    size: 'Custom Local',
    license: 'Local',
    capability: 'Local Server',
    status: 'Ready',
  },
];

export const AISidebar: React.FC<AISidebarProps> = ({
  activeFileName,
  isOpen,
}) => {
  const [selectedModelId, setSelectedModelId] = useState<string>('gemini-1.5-flash');
  const [apiKey, setApiKey] = useState<string>('');
  const [showApiKeyInput, setShowApiKeyInput] = useState<boolean>(false);
  const [messages, setMessages] = useState<ChatMessage[]>([
    {
      id: '1',
      role: 'assistant',
      content:
        '👋 Welcome to Jaguar Runtime. Choose from 10+ Free LLM API Providers & Local Models (Gemini, OpenRouter :free, GroqCloud, Mistral, Nvidia NIM, Ollama, LM Studio).',
      timestamp: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
    },
  ]);
  const [inputText, setInputText] = useState('');
  const [isGenerating, setIsGenerating] = useState(false);
  const [includeActiveFile, setIncludeActiveFile] = useState(true);

  useEffect(() => {
    const savedKey = localStorage.getItem('jaguar_ai_api_key');
    if (savedKey) setApiKey(savedKey);
  }, []);

  const handleSaveApiKey = (key: string) => {
    setApiKey(key);
    localStorage.setItem('jaguar_ai_api_key', key);
  };

  if (!isOpen) return null;

  const currentModelMeta =
    FREE_LLM_MODELS.find((m) => m.id === selectedModelId) || FREE_LLM_MODELS[0];

  const handleSend = async (overrideText?: string) => {
    const textToSend = overrideText || inputText;
    if (!textToSend.trim() || isGenerating) return;

    const userMsg: ChatMessage = {
      id: Date.now().toString(),
      role: 'user',
      content: textToSend,
      timestamp: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
    };

    setMessages((prev) => [...prev, userMsg]);
    if (!overrideText) setInputText('');
    setIsGenerating(true);

    const responseText = await sendJaguarAiQuery({
      prompt: textToSend,
      modelId: selectedModelId,
      apiKey: apiKey,
      activeFileName: includeActiveFile ? activeFileName : undefined,
    });

    const assistantMsg: ChatMessage = {
      id: (Date.now() + 1).toString(),
      role: 'assistant',
      content: responseText,
      timestamp: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
    };

    setMessages((prev) => [...prev, assistantMsg]);
    setIsGenerating(false);
  };

  const handleStop = () => {
    setIsGenerating(false);
  };

  const quickPrompts = [
    'Explain this file',
    'Find the bug',
    'Refactor the selected code',
    'Write tests for this',
    'Implement this feature',
    'Review this project',
  ];

  return (
    <div className="w-80 bg-[#0d1322] border-l border-[#1e293b] flex flex-col h-full select-none shrink-0 z-10">
      {/* Header */}
      <div className="h-10 px-3 border-b border-[#1e293b] flex items-center justify-between">
        <div className="flex items-center space-x-2">
          <Bot className="w-4 h-4 text-amber-400" />
          <span className="text-xs font-semibold tracking-wider text-slate-200 uppercase">
            Jaguar Runtime
          </span>
        </div>
        <div className="flex items-center space-x-1.5 text-[10px] bg-amber-500/10 text-amber-300 border border-amber-500/30 px-2 py-0.5 rounded font-mono">
          <Cpu className="w-3 h-3 text-amber-400" />
          <span>{currentModelMeta.modelFamily}</span>
        </div>
      </div>

      {/* Model Selector & Metadata */}
      <div className="p-2.5 border-b border-[#1e293b] bg-[#0b0f19] space-y-2 text-xs">
        <div className="flex items-center justify-between text-slate-400">
          <span className="flex items-center space-x-1">
            <Globe className="w-3.5 h-3.5 text-sky-400" />
            <span>Select LLM Model</span>
          </span>
          <button
            onClick={() => setShowApiKeyInput(!showApiKeyInput)}
            className="flex items-center space-x-1 text-amber-400 text-[11px] hover:text-amber-300"
            title="Configure Cloud Provider API Key"
          >
            <Key className="w-3 h-3" />
            <span>API Key</span>
          </button>
        </div>

        {/* API Key Input Bar */}
        {(showApiKeyInput || (!selectedModelId.startsWith('ollama') && !selectedModelId.includes('lm-studio') && !apiKey)) && (
          <div className="p-2 bg-[#162032] border border-amber-500/40 rounded space-y-1.5">
            <div className="text-[10px] text-amber-300 font-semibold flex items-center justify-between">
              <span>Cloud Provider API Key:</span>
              <span className="text-slate-400 text-[9px]">(Gemini / OpenRouter / Groq / Mistral)</span>
            </div>
            <input
              type="password"
              value={apiKey}
              onChange={(e) => handleSaveApiKey(e.target.value)}
              placeholder="Paste API Key here..."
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

        {/* Model License / Provider Badge */}
        <div className="p-2 bg-[#121b2d] border border-[#23334d] rounded space-y-1 text-[11px] font-mono">
          <div className="flex items-center justify-between text-amber-300">
            <span>Vendor: {currentModelMeta.vendor}</span>
            <span className="text-[10px] text-slate-400">{currentModelMeta.size}</span>
          </div>
          <div className="text-slate-400 flex items-center space-x-1">
            <ShieldCheck className="w-3 h-3 text-teal-400 shrink-0" />
            <span className="truncate">Cap: {currentModelMeta.capability}</span>
          </div>
        </div>

        {activeFileName && (
          <label className="flex items-center space-x-2 text-slate-300 cursor-pointer pt-0.5">
            <input
              type="checkbox"
              checked={includeActiveFile}
              onChange={(e) => setIncludeActiveFile(e.target.checked)}
              className="rounded bg-[#162032] border-[#2d3f5e] text-amber-500 focus:ring-0"
            />
            <FileCode2 className="w-3.5 h-3.5 text-amber-400" />
            <span className="truncate text-[11px]">Attach active file ({activeFileName})</span>
          </label>
        )}
      </div>

      {/* Chat Messages */}
      <div className="flex-1 overflow-y-auto p-3 space-y-3">
        {messages.map((msg) => (
          <div
            key={msg.id}
            className={`p-2.5 rounded-lg text-xs space-y-1 ${
              msg.role === 'user'
                ? 'bg-amber-500/15 border border-amber-500/30 text-amber-100 ml-4'
                : 'bg-[#162032] border border-[#2d3f5e] text-slate-200 mr-2'
            }`}
          >
            <div className="flex items-center justify-between text-[10px] text-slate-400 font-mono mb-1">
              <span className="font-semibold text-slate-300">
                {msg.role === 'user' ? 'You' : 'Jaguar Runtime'}
              </span>
              <span>{msg.timestamp}</span>
            </div>
            <p className="whitespace-pre-wrap leading-relaxed font-sans">{msg.content}</p>
          </div>
        ))}

        {isGenerating && (
          <div className="p-2.5 rounded-lg text-xs bg-[#162032] border border-amber-500/30 text-amber-300 flex items-center space-x-2 animate-pulse">
            <Sparkles className="w-4 h-4 text-amber-400 animate-spin" />
            <span>Jaguar AI is querying {currentModelMeta.modelName}...</span>
          </div>
        )}
      </div>

      {/* Quick Prompts */}
      <div className="p-2 border-t border-[#1e293b] bg-[#0b0f19]">
        <div className="text-[10px] uppercase font-semibold text-slate-400 mb-1.5 flex items-center justify-between">
          <span>Quick Prompts</span>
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
          placeholder="Ask Jaguar AI about code, refactoring..."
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
