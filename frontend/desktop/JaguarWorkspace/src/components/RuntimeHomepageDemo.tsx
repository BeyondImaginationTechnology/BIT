import React, { useState, useEffect } from 'react';
import {
  Cpu,
  HardDrive,
  Cloud,
  ArrowRight,
  CheckCircle2,
  Send,
  Sparkles,
  ShieldCheck,
  Code2,
  RefreshCw,
} from 'lucide-react';
import { JaguarModelMeta } from '../types/workspace';
import { checkJaguarRuntimeHealth, RuntimeHealthStatus, sendJaguarAiQuery } from '../services/jaguarAiService';

interface RuntimeHomepageDemoProps {
  onStartCoding: () => void;
}

const MODEL_FAMILIES: JaguarModelMeta[] = [
  {
    id: 'llama-8b',
    vendor: 'Meta + GGOG LoRA',
    provider: 'Jaguar Runtime',
    modelFamily: 'Llama',
    modelName: 'Llama 3.1 8B + Jaguar Adapter',
    version: '3.1 / v0.5.2',
    size: '8B (4-bit NF4)',
    license: 'Meta Llama 3.1 + Beyond-1',
    capability: 'Local / Cloud',
    status: 'Connected',
  },
  {
    id: 'gemma-4b',
    vendor: 'Google',
    provider: 'Local',
    modelFamily: 'Gemma',
    modelName: 'Gemma 4B Instruct',
    version: '2.0',
    size: '4B',
    license: 'Gemma Terms of Use',
    capability: 'Local / Cloud',
    status: 'Ready',
  },
  {
    id: 'qwen-7b',
    vendor: 'Alibaba',
    provider: 'Ollama',
    modelFamily: 'Qwen',
    modelName: 'Qwen 2.5 Coder 7B',
    version: '2.5',
    size: '7B',
    license: 'Apache 2.0',
    capability: 'Local / Cloud',
    status: 'Ready',
  },
  {
    id: 'deepseek-16b',
    vendor: 'DeepSeek',
    provider: 'OpenAI-compatible',
    modelFamily: 'DeepSeek',
    modelName: 'DeepSeek Coder V2 16B',
    version: '2.0',
    size: '16B',
    license: 'MIT',
    capability: 'Local / Cloud',
    status: 'Ready',
  },
  {
    id: 'phi-3b',
    provider: 'Local',
    vendor: 'Microsoft',
    modelFamily: 'Phi',
    modelName: 'Phi-3 Mini 3.8B',
    version: '3.0',
    size: '3.8B',
    license: 'MIT',
    capability: 'Local',
    status: 'Ready',
  },
];

export const RuntimeHomepageDemo: React.FC<RuntimeHomepageDemoProps> = ({
  onStartCoding,
}) => {
  const [selectedProvider, setSelectedProvider] = useState<
    'Local' | 'Ollama' | 'LM Studio' | 'OpenAI-compatible' | 'Cloud'
  >('Local');
  const [selectedModelId, setSelectedModelId] = useState<string>('llama-8b');
  const [promptText, setInputText] = useState('Explain how to optimize this routine and provide clean code');
  const [demoOutput, setDemoOutput] = useState<string | null>(null);
  const [isProcessing, setIsProcessing] = useState(false);
  const [health, setHealth] = useState<RuntimeHealthStatus | null>(null);
  const [isCheckingHealth, setIsCheckingHealth] = useState(false);

  const probeHealth = async () => {
    setIsCheckingHealth(true);
    try {
      const status = await checkJaguarRuntimeHealth();
      setHealth(status);
    } catch {
      // Keep existing status
    } finally {
      setIsCheckingHealth(false);
    }
  };

  useEffect(() => {
    probeHealth();
  }, []);

  const activeModel =
    MODEL_FAMILIES.find((m) => m.id === selectedModelId) || MODEL_FAMILIES[0];

  const handleRunQuery = async () => {
    const text = promptText.trim();
    if (!text || isProcessing) return;
    setIsProcessing(true);
    setDemoOutput(null);

    try {
      const response = await sendJaguarAiQuery({
        prompt: text,
        modelId: selectedModelId === 'llama-8b' ? 'beyond-cloud-core' : selectedModelId,
        mode: 'explain',
      });
      setDemoOutput(response);
    } catch (err) {
      setDemoOutput(`Runtime Adapter Error: ${String(err)}`);
    } finally {
      setIsProcessing(false);
    }
  };

  return (
    <div className="flex-1 overflow-y-auto bg-[#0b0f19] text-slate-200 select-none p-4 sm:p-8 space-y-10 max-w-6xl mx-auto">
      {/* Hero Section */}
      <section className="text-center space-y-4 pt-2 sm:pt-6">
        <div className="inline-flex items-center space-x-2 px-3 py-1 rounded-full bg-amber-500/10 border border-amber-500/30 text-amber-400 text-xs font-mono">
          <Cpu className="w-3.5 h-3.5 text-amber-400" />
          <span>BEYOND-1 WORKSPACE · JAGUAR RUNTIME ADAPTER</span>
        </div>

        <h1 className="text-3xl sm:text-5xl font-extrabold tracking-tight text-white max-w-3xl mx-auto leading-tight">
          Beyond-1 is your <span className="text-amber-400">Workspace.</span>
          <br />
          Jaguar is your <span className="text-amber-400">Runtime Adapter.</span>
        </h1>

        <p className="text-sm sm:text-base text-slate-400 max-w-2xl mx-auto leading-relaxed">
          Write, refactor, and ship inside <strong className="text-slate-200">Beyond-1 Workspace</strong> while the{' '}
          <strong className="text-slate-200">Jaguar Runtime Adapter</strong> connects your editor, files, and terminal to local GPUs (`:8088`), Ollama, LM Studio, or Cloud LLM APIs.
        </p>

        <div className="flex flex-col sm:flex-row items-center justify-center gap-3 pt-2">
          <button
            onClick={onStartCoding}
            className="w-full sm:w-auto px-6 py-2.5 bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs rounded-lg transition-colors shadow-lg shadow-amber-950/40 flex items-center justify-center space-x-2"
          >
            <Code2 className="w-4 h-4" />
            <span>Open Code Editor</span>
          </button>
          <a
            href="#runtime-tester"
            className="w-full sm:w-auto px-6 py-2.5 bg-[#162032] hover:bg-[#1e2d47] text-slate-200 border border-[#2d3f5e] font-semibold text-xs rounded-lg transition-colors flex items-center justify-center space-x-2"
          >
            <span>Test Runtime Adapter</span>
            <ArrowRight className="w-4 h-4 text-amber-400" />
          </a>
        </div>
      </section>

      {/* Architecture Visualization */}
      <section className="bg-[#0d1322] border border-[#1e293b] rounded-2xl p-6 text-center space-y-4">
        <div className="flex items-center justify-between flex-wrap gap-2">
          <h2 className="text-xs font-mono text-amber-400 uppercase tracking-widest">
            Beyond-1 &amp; Jaguar Runtime Adapter Pipeline
          </h2>
          <button
            onClick={probeHealth}
            className="inline-flex items-center space-x-1.5 text-[11px] font-mono text-slate-300 bg-[#162032] hover:bg-[#1e2d47] px-2.5 py-1 rounded border border-[#2d3f5e]"
          >
            <RefreshCw className={`w-3 h-3 text-amber-400 ${isCheckingHealth ? 'animate-spin' : ''}`} />
            <span>Probe Local Endpoints</span>
          </button>
        </div>

        <div className="flex flex-col md:flex-row items-center justify-center gap-3 font-mono text-xs font-bold text-slate-200 pt-1">
          <div className="px-4 py-2.5 bg-[#162032] border border-[#2d3f5e] rounded-lg w-full md:w-auto">
            Beyond-1 Workspace
          </div>
          <ArrowRight className="w-4 h-4 text-amber-400 rotate-90 md:rotate-0" />
          <div className="px-4 py-2.5 bg-amber-500/20 border border-amber-500/40 text-amber-300 rounded-lg w-full md:w-auto">
            Jaguar Runtime Adapter
          </div>
          <ArrowRight className="w-4 h-4 text-amber-400 rotate-90 md:rotate-0" />
          <div className="px-4 py-2.5 bg-[#162032] border border-[#2d3f5e] rounded-lg w-full md:w-auto">
            Provider (Local / Cloud)
          </div>
          <ArrowRight className="w-4 h-4 text-amber-400 rotate-90 md:rotate-0" />
          <div className="px-4 py-2.5 bg-[#162032] border border-[#2d3f5e] rounded-lg w-full md:w-auto">
            Model Weights + LoRA
          </div>
        </div>

        {/* Live Local Adapter Health Pills */}
        <div className="grid grid-cols-1 sm:grid-cols-3 gap-2.5 pt-2 text-left font-mono text-[11px]">
          <div className="p-2.5 rounded-lg bg-[#0b0f19] border border-[#1e293b] flex items-center justify-between">
            <div>
              <div className="text-slate-300 font-semibold">Jaguar Local (:8088)</div>
              <div className="text-[10px] text-slate-500">Llama 3.1 + Jaguar LoRA</div>
            </div>
            <span
              className={`px-2 py-0.5 rounded text-[10px] border ${
                health?.jaguarLocal.online
                  ? 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30'
                  : 'bg-slate-800 text-slate-400 border-slate-700'
              }`}
            >
              {health?.jaguarLocal.online ? '● Online' : '○ Standby'}
            </span>
          </div>

          <div className="p-2.5 rounded-lg bg-[#0b0f19] border border-[#1e293b] flex items-center justify-between">
            <div>
              <div className="text-slate-300 font-semibold">Ollama (:11434)</div>
              <div className="text-[10px] text-slate-500">
                {health?.ollamaLocal.online
                  ? `${health.ollamaLocal.models.length} model(s) loaded`
                  : 'Local Ollama daemon'}
              </div>
            </div>
            <span
              className={`px-2 py-0.5 rounded text-[10px] border ${
                health?.ollamaLocal.online
                  ? 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30'
                  : 'bg-slate-800 text-slate-400 border-slate-700'
              }`}
            >
              {health?.ollamaLocal.online ? '● Online' : '○ Standby'}
            </span>
          </div>

          <div className="p-2.5 rounded-lg bg-[#0b0f19] border border-[#1e293b] flex items-center justify-between">
            <div>
              <div className="text-slate-300 font-semibold">LM Studio (:1234)</div>
              <div className="text-[10px] text-slate-500">OpenAI-compatible server</div>
            </div>
            <span
              className={`px-2 py-0.5 rounded text-[10px] border ${
                health?.lmStudioLocal.online
                  ? 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30'
                  : 'bg-slate-800 text-slate-400 border-slate-700'
              }`}
            >
              {health?.lmStudioLocal.online ? '● Online' : '○ Standby'}
            </span>
          </div>
        </div>
      </section>

      {/* Interactive Runtime Adapter Live Tester */}
      <section
        id="runtime-tester"
        className="bg-[#0d1322] border border-[#1e293b] rounded-2xl p-4 sm:p-6 shadow-2xl space-y-6"
      >
        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-[#1e293b] pb-4">
          <div>
            <div className="flex items-center space-x-2">
              <Cpu className="w-5 h-5 text-amber-400" />
              <h2 className="text-base font-bold text-white uppercase tracking-wider">
                Jaguar Runtime Adapter Live Tester
              </h2>
            </div>
            <p className="text-xs text-slate-400 mt-1">
              Select a target provider and model family to test queries through the live Jaguar Runtime Adapter.
            </p>
          </div>
          <div className="inline-flex items-center space-x-2 px-3 py-1 bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 rounded-full text-xs font-mono self-start sm:self-auto">
            <CheckCircle2 className="w-3.5 h-3.5" />
            <span>Adapter Active</span>
          </div>
        </div>

        {/* Controls */}
        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div className="space-y-1.5">
            <label className="text-xs font-semibold text-slate-300">Adapter Target Provider</label>
            <select
              value={selectedProvider}
              onChange={(e) =>
                setSelectedProvider(
                  e.target.value as 'Local' | 'Ollama' | 'LM Studio' | 'OpenAI-compatible' | 'Cloud'
                )
              }
              aria-label="Select AI Provider"
              className="w-full bg-[#162032] border border-[#2d3f5e] rounded-lg p-2.5 text-xs text-slate-200 focus:outline-none focus:border-amber-400 font-sans"
            >
              <option value="Local">Jaguar Local Runtime (127.0.0.1:8088)</option>
              <option value="Ollama">Ollama (Local server :11434)</option>
              <option value="LM Studio">LM Studio (Local port :1234)</option>
              <option value="OpenAI-compatible">OpenAI-compatible API</option>
              <option value="Cloud">Beyond-1 / Cloud Provider</option>
            </select>
          </div>

          <div className="space-y-1.5">
            <label className="text-xs font-semibold text-slate-300">Model Family</label>
            <select
              value={selectedModelId}
              onChange={(e) => setSelectedModelId(e.target.value)}
              aria-label="Select AI Model Family"
              className="w-full bg-[#162032] border border-[#2d3f5e] rounded-lg p-2.5 text-xs text-slate-200 focus:outline-none focus:border-amber-400 font-sans"
            >
              {MODEL_FAMILIES.map((m) => (
                <option key={m.id} value={m.id}>
                  {m.modelFamily} — {m.modelName} ({m.vendor})
                </option>
              ))}
            </select>
          </div>
        </div>

        {/* Selected Model Status Badge */}
        <div className="p-3 bg-[#121b2d] border border-[#23334d] rounded-xl flex flex-wrap items-center justify-between gap-2 text-xs font-mono">
          <div className="flex items-center space-x-3">
            <span className="text-amber-400 font-bold">JAGUAR ADAPTER</span>
            <span className="text-slate-500">|</span>
            <span className="text-slate-300">
              Route: <strong className="text-white">{selectedProvider}</strong>
            </span>
            <span className="text-slate-500">|</span>
            <span className="text-slate-300">
              Model: <strong className="text-white">{activeModel.modelName}</strong>
            </span>
          </div>
          <span className="px-2 py-0.5 bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 rounded text-[11px]">
            ● {activeModel.status}
          </span>
        </div>

        {/* Interactive Prompt */}
        <div className="space-y-2">
          <label className="text-xs font-semibold text-slate-300">Prompt</label>
          <div className="flex items-center space-x-2">
            <input
              type="text"
              value={promptText}
              onChange={(e) => setInputText(e.target.value)}
              aria-label="Runtime prompt input"
              placeholder="Ask Jaguar Runtime to explain, refactor, or generate code..."
              className="flex-1 bg-[#162032] border border-[#2d3f5e] rounded-lg px-3 py-2 text-xs text-slate-200 focus:outline-none focus:border-amber-400 font-mono"
            />
            <button
              onClick={handleRunQuery}
              disabled={isProcessing}
              className="px-4 py-2 bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs rounded-lg transition-colors flex items-center space-x-1.5 shrink-0"
            >
              <Send className="w-3.5 h-3.5" />
              <span>{isProcessing ? 'Processing...' : 'Run Query'}</span>
            </button>
          </div>
        </div>

        {/* Response Console */}
        <div className="bg-[#080c14] border border-[#1e293b] rounded-xl p-4 font-mono text-xs text-slate-300 space-y-2 min-h-[100px]">
          <div className="text-slate-500 text-[11px] flex items-center justify-between border-b border-[#1e293b] pb-2">
            <span>Jaguar Runtime Adapter Response</span>
            <span className="text-amber-400">Live</span>
          </div>
          {isProcessing ? (
            <div className="text-amber-300 flex items-center space-x-2 animate-pulse pt-2">
              <Sparkles className="w-4 h-4 text-amber-400 animate-spin" />
              <span>Querying {activeModel.modelName} via Jaguar Runtime Adapter...</span>
            </div>
          ) : demoOutput ? (
            <p className="whitespace-pre-wrap leading-relaxed pt-1 text-emerald-300/90">
              {demoOutput}
            </p>
          ) : (
            <p className="text-slate-500 pt-1 italic">
              Click "Run Query" to send your prompt to the Jaguar Runtime Adapter.
            </p>
          )}
        </div>
      </section>

      {/* Local vs Cloud Distinction */}
      <section className="space-y-4">
        <h2 className="text-lg font-bold text-white text-center">Local vs Cloud Adapter Routes</h2>
        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div className="bg-[#0d1322] border border-[#1e293b] rounded-xl p-5 space-y-3">
            <div className="flex items-center space-x-2 text-amber-400 font-bold text-sm">
              <HardDrive className="w-5 h-5" />
              <span>Local Hardware &amp; LoRA Adapter</span>
            </div>
            <ul className="text-xs text-slate-400 space-y-2 list-disc list-inside">
              <li>Runs Llama 3.1 8B + Beyond-1 Jaguar LoRA adapter on local GPU (`:8088`)</li>
              <li>Also connects directly to local Ollama (`:11434`) and LM Studio (`:1234`)</li>
              <li>Source files remain on your machine with zero cloud round-trip</li>
            </ul>
          </div>

          <div className="bg-[#0d1322] border border-[#1e293b] rounded-xl p-5 space-y-3">
            <div className="flex items-center space-x-2 text-sky-400 font-bold text-sm">
              <Cloud className="w-5 h-5" />
              <span>Cloud Adapter Bridges</span>
            </div>
            <ul className="text-xs text-slate-400 space-y-2 list-disc list-inside">
              <li>Connects Beyond-1 Workspace to Beyond-1 Cloud Runtime or third-party APIs</li>
              <li>Supports Gemini, OpenRouter, GroqCloud, Mistral AI, and Nvidia NIM</li>
              <li>Same Explain, Build, and Code modes with one-click editor apply</li>
            </ul>
          </div>
        </div>
      </section>

      {/* Model Family Cards */}
      <section className="space-y-4">
        <h2 className="text-lg font-bold text-white text-center">
          Model Families Supported by Jaguar Runtime Adapter
        </h2>
        <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-3">
          {MODEL_FAMILIES.map((model) => (
            <div
              key={model.id}
              className="bg-[#0d1322] border border-[#1e293b] rounded-xl p-3.5 space-y-2 text-xs hover:border-amber-500/40 transition-colors"
            >
              <div className="flex items-center justify-between font-bold text-white">
                <span>{model.modelFamily}</span>
                <span className="text-[10px] text-amber-400 font-mono">{model.size}</span>
              </div>
              <div className="text-[11px] text-slate-400">{model.vendor}</div>
              <div className="text-[10px] text-slate-400 bg-[#0b0f19] px-2 py-0.5 rounded border border-[#1e293b] font-mono truncate">
                {model.capability}
              </div>
              <div className="pt-1 border-t border-[#1e293b] flex items-center justify-between text-[10px] text-slate-400">
                <span className="flex items-center space-x-1">
                  <ShieldCheck className="w-3 h-3 text-emerald-400" />
                  <span className="truncate max-w-[110px]">{model.license}</span>
                </span>
              </div>
            </div>
          ))}
        </div>
      </section>
    </div>
  );
};
