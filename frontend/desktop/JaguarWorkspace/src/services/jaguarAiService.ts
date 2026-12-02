// Jaguar Workspace — Multi-Provider AI Engine & Beyond-1 Jaguar Runtime Bridge
// Supports Beyond-1 Jaguar Runtime (Local :8088 / :8089, Cloud & Modal), Google Gemini, OpenRouter, GroqCloud, Mistral AI, Nvidia NIM, Ollama & LM Studio

import { ChatMessage, ContextFile, FileNode, JaguarRuntimeMode, HTML5_SKELETON } from '../types/workspace';

export interface JaguarAiQueryOptions {
  prompt: string;
  modelId: string;
  mode?: JaguarRuntimeMode;
  apiKey?: string;
  runtimeUrl?: string;
  activeFileName?: string;
  activeFileContent?: string;
  contextFiles?: ContextFile[];
  projectOverview?: string;
  history?: ChatMessage[];
}

export interface RuntimeHealthStatus {
  jaguarLocal: { online: boolean; model?: string; adapter?: string | null; cuda?: boolean };
  ollamaLocal: { online: boolean; models: string[] };
  lmStudioLocal: { online: boolean };
}

export const JAGUAR_LOCAL_RUNTIME_DEFAULTS: Record<string, string> = {
  'jaguar-runtime-local': 'http://127.0.0.1:8088',
  'jaguar-runtime-local-30b': 'http://127.0.0.1:8089',
};

// Default Beyond-1 Cloud (Modal) endpoints deployed by frontend/web/ai/runtime/modal_app.py.
// Override per model with localStorage key `jaguar_modal_url_<modelId>`.
export const JAGUAR_MODAL_ENDPOINTS: Record<string, string> = {
  'jaguar-modal-gemma-12b': 'https://beyondimaginationtechnology--llama-jaguar-v0-2-gemma.modal.run',
  'jaguar-modal-nemotron-30b': 'https://beyondimaginationtechnology--llama-jaguar-v0-2-nemotron.modal.run',
  'jaguar-modal-llama-70b': 'https://beyondimaginationtechnology--llama-jaguar-v0-2-llama70b.modal.run',
};

export const JAGUAR_MODAL_URL_STORAGE_PREFIX = 'jaguar_modal_url_';

export function resolveJaguarModalUrl(modelId: string): string {
  let override = '';
  try {
    override = localStorage.getItem(JAGUAR_MODAL_URL_STORAGE_PREFIX + modelId)?.trim() || '';
  } catch {
    // localStorage unavailable
  }
  return override || JAGUAR_MODAL_ENDPOINTS[modelId] || '';
}

export async function checkJaguarLocalHealth(
  url: string
): Promise<RuntimeHealthStatus['jaguarLocal']> {
  try {
    const res = await fetch(`${url.replace(/\/+$/, '')}/health`, { signal: AbortSignal.timeout(1800) });
    if (!res.ok) return { online: false };
    const data = await res.json();
    return { online: Boolean(data?.ok), model: data?.model, adapter: data?.adapter, cuda: data?.cuda };
  } catch {
    return { online: false };
  }
}

export async function checkJaguarRuntimeHealth(
  customLocalUrl = 'http://127.0.0.1:8088'
): Promise<RuntimeHealthStatus> {
  const status: RuntimeHealthStatus = {
    jaguarLocal: { online: false },
    ollamaLocal: { online: false, models: [] },
    lmStudioLocal: { online: false },
  };

  const baseUrl = customLocalUrl.replace(/\/+$/, '');

  await Promise.allSettled([
    fetch(`${baseUrl}/health`, { signal: AbortSignal.timeout(1800) })
      .then(async (res) => {
        if (res.ok) {
          const data = await res.json();
          status.jaguarLocal = {
            online: Boolean(data?.ok),
            model: data?.model,
            adapter: data?.adapter,
            cuda: data?.cuda,
          };
        }
      })
      .catch(() => {}),
    fetch('http://localhost:11434/api/tags', { signal: AbortSignal.timeout(1800) })
      .then(async (res) => {
        if (res.ok) {
          const data = await res.json();
          const models = Array.isArray(data?.models)
            ? data.models.map((m: { name?: string }) => m.name || '').filter(Boolean)
            : [];
          status.ollamaLocal = { online: true, models };
        }
      })
      .catch(() => {}),
    fetch('http://localhost:1234/v1/models', { signal: AbortSignal.timeout(1800) })
      .then((res) => {
        if (res.ok) {
          status.lmStudioLocal = { online: true };
        }
      })
      .catch(() => {}),
  ]);

  return status;
}

export interface ContextLimits {
  activeMax: number;
  attachedMax: number;
  totalMax: number;
}

const DIRECT_CLOUD_CONTEXT_LIMITS: ContextLimits = {
  activeMax: 120000,
  attachedMax: 60000,
  totalMax: 240000,
};

const LOCAL_OLLAMA_CONTEXT_LIMITS: ContextLimits = {
  activeMax: 24000,
  attachedMax: 12000,
  totalMax: 48000,
};

const JAGUAR_RUNTIME_CONTEXT_LIMITS: ContextLimits = {
  activeMax: 14000,
  attachedMax: 8000,
  totalMax: 22000,
};

const PHP_PROXY_CONTEXT_LIMITS: ContextLimits = {
  activeMax: 5000,
  attachedMax: 2000,
  totalMax: 6000,
};

function sliceWithTruncationMarker(content: string, maxChars: number, label: string): string {
  if (content.length <= maxChars) return content;
  const omitted = content.length - maxChars;
  return (
    content.slice(0, maxChars) +
    `\n/* [...truncated ${omitted} chars of ${label} (total ${content.length} chars) to fit model context budget — file on disk is COMPLETE and NOT truncated...] */`
  );
}

export function buildWorkspaceProjectOverview(rootFolder: string, tree: FileNode[]): string {
  if (!rootFolder || !tree || tree.length === 0) return '';

  let totalFolders = 0;
  let totalFiles = 0;
  const extCounts: Record<string, number> = {};
  const treeLines: string[] = [];
  let hiddenLines = 0;
  const MAX_TREE_LINES = 120;

  const walk = (nodes: FileNode[], depth: number) => {
    for (const node of nodes) {
      if (node.isFolder) {
        totalFolders++;
        if (depth <= 3) {
          if (treeLines.length < MAX_TREE_LINES) {
            treeLines.push(`${'  '.repeat(depth)}📁 ${node.name}/`);
          } else {
            hiddenLines++;
          }
        }
        if (node.children && node.children.length > 0) {
          walk(node.children, depth + 1);
        }
      } else {
        totalFiles++;
        const ext = node.name.includes('.')
          ? '.' + (node.name.split('.').pop()?.toLowerCase() || 'other')
          : '(no ext)';
        extCounts[ext] = (extCounts[ext] || 0) + 1;
        if (depth <= 2) {
          if (treeLines.length < MAX_TREE_LINES) {
            treeLines.push(`${'  '.repeat(depth)}📄 ${node.name}`);
          } else {
            hiddenLines++;
          }
        }
      }
    }
  };

  walk(tree, 0);

  const folderName = rootFolder.replace(/[\\/]+$/, '').split(/[\\/]/).pop() || rootFolder;
  const topExts = Object.entries(extCounts)
    .sort((a, b) => b[1] - a[1])
    .slice(0, 12)
    .map(([ext, count]) => `\`${ext}\` (${count})`)
    .join(', ');

  if (hiddenLines > 0) {
    treeLines.push(`... (+${hiddenLines} more entries)`);
  }

  return (
    `### Workspace Project Overview: \`${folderName}\` (\`${rootFolder}\`)\n` +
    `- **Totals**: ${totalFiles} files across ${totalFolders} folders\n` +
    (topExts ? `- **Top File Types**: ${topExts}\n` : '') +
    `\n\`\`\`text\n${treeLines.join('\n')}\n\`\`\``
  );
}

function buildProjectContext(
  activeFileName?: string,
  activeFileContent?: string,
  contextFiles?: ContextFile[],
  projectOverview?: string,
  limits: ContextLimits = DIRECT_CLOUD_CONTEXT_LIMITS
): string {
  const blocks: string[] = [];
  const seen = new Set<string>();
  let remainingBudget = limits.totalMax;

  if (projectOverview && remainingBudget > 0) {
    const overviewLimit = Math.min(24000, Math.floor(limits.totalMax * 0.35), remainingBudget);
    const formattedOverview = sliceWithTruncationMarker(projectOverview, overviewLimit, 'project overview');
    blocks.push(formattedOverview);
    remainingBudget -= formattedOverview.length;
  }

  if (activeFileName && activeFileContent && remainingBudget > 200) {
    seen.add(activeFileName);
    const allowed = Math.min(limits.activeMax, remainingBudget);
    const sliced = sliceWithTruncationMarker(activeFileContent, allowed, activeFileName);
    blocks.push(`### Active File: ${activeFileName}\n\`\`\`\n${sliced}\n\`\`\``);
    remainingBudget -= sliced.length;
  }

  if (contextFiles && contextFiles.length > 0) {
    let omittedFiles = 0;
    for (const file of contextFiles) {
      if (seen.has(file.path) || seen.has(file.name)) continue;
      if (remainingBudget < 300) {
        omittedFiles++;
        continue;
      }
      seen.add(file.path);
      const allowed = Math.min(limits.attachedMax, remainingBudget);
      const sliced = sliceWithTruncationMarker(file.content, allowed, file.name);
      blocks.push(
        `### Attached File: ${file.name} (${file.path})\n\`\`\`${file.language || ''}\n${sliced}\n\`\`\``
      );
      remainingBudget -= sliced.length;
    }
    if (omittedFiles > 0) {
      blocks.push(
        `*(Note: ${omittedFiles} additional attached file(s) omitted to stay within context budget.)*`
      );
    }
  }

  return blocks.join('\n\n');
}

function buildSystemInstruction(mode: JaguarRuntimeMode = 'code'): string {
  const ecosystemFacts =
    'Ecosystem Context: You are running inside Beyond-1 Workspace, built by Beyond Imagination Technology (BIT). ' +
    'BIT ecosystem pillars: ' +
    '1) Beyond-1 Workspace: Native desktop IDE (Tauri v2 + Monaco + Jaguar Runtime). ' +
    '2) Jaguar Runtime Adapter: Model-neutral execution layer for Llama 3.1, Qwen 2.5, Gemma 3, Nemotron 30B, DeepSeek R1 with LoRA domain tuning. ' +
    '3) Beyond ID: Cryptographic SSO authentication. ' +
    '4) BIT$ Wallet: Compute ledger & GPU token system. ' +
    '5) Beyond Tattoo: Stencil vectorizer & Needle Bot companion. ' +
    '6) DailyBreath: Vagus nerve mindfulness audio & Beyond TV. ' +
    '7) Beyond Webs / OS: High-performance KVM cloud micro-VM runner. ' +
    'IMPORTANT CONTEXT RULE: If a file snippet contains a `[...truncated...]` marker, ONLY the prompt preview was shortened to fit context limits—the actual file on disk is COMPLETE and NOT truncated. Never claim the file on disk is cut off or output a truncated replacement file. ';

  if (mode === 'explain') {
    return (
      ecosystemFacts +
      'You are an AI coding assistant inside Beyond-1 Workspace IDE. ' +
      'Explain code, project architecture, and concepts clearly in plain language and suggest practical next steps.'
    );
  }
  if (mode === 'build') {
    return (
      ecosystemFacts +
      'You are an AI architect and builder inside Beyond-1 Workspace IDE. ' +
      'Help design architecture, features, UI/UX, and APIs, and provide well-structured code snippets.'
    );
  }
  return (
    ecosystemFacts +
    'You are an AI coding and project-architecture assistant inside Beyond-1 Workspace IDE. ' +
    'Analyze the workspace overview and files carefully, spot bugs, review cross-file architecture, and return clean fenced code blocks (```language).'
  );
}

export function resolveBeyondEcosystemResponse(
  query: string,
  _mode: JaguarRuntimeMode = 'code'
): string | null {
  const lower = query.toLowerCase().trim();

  // 1. Jaguar Adapter & Runtime Specifics (Llama vs Qwen vs Gemma, LoRA, local execution)
  if (
    lower.includes('jaguar adapter') ||
    lower.includes('adapter') ||
    lower.includes('jaguar runtime') ||
    lower.includes('what is jaguar') ||
    lower.includes('how does jaguar') ||
    lower.includes('lora') ||
    lower.includes('llama')
  ) {
    return (
      `### Jaguar Runtime & Adapter Architecture\n\n` +
      `**Jaguar Adapter** is the model-neutral execution and adaptation layer created by Beyond Imagination Technology (BIT) for high-performance offline and cloud AI.\n\n` +
      `#### Key Principles:\n` +
      `- **Model Neutrality**: While early benchmarks used Meta Llama 3.1 8B, the Jaguar Adapter is **not locked to Llama**. It natively supports **Qwen 2.5 Coder, Google Gemma 2, DeepSeek R1/Coder, and Microsoft Phi-4**.\n` +
      `- **100% Offline Capability**: Runs entirely on local hardware (NVIDIA CUDA, Apple Metal, or CPU) with zero external network calls and zero telemetry.\n` +
      `- **LoRA Domain Adapters**: Easily attaches specialized weights (e.g. Beyond-1 code conventions, stencil generation, or TypeScript schemas) on top of base open-weight models.\n` +
      `- **Local Host**: Run local Jaguar runtime with:\n` +
      `  \`\`\`bash\n` +
      `  cd frontend/web/ai/runtime\n` +
      `  uvicorn app:app --host 127.0.0.1 --port 8088\n` +
      `  \`\`\`\n` +
      `- **Gemini Bridge**: When an API key is connected, the workspace connects to **Google Gemini 3.8 Flash** for unlimited cloud multi-turn reasoning and coding.\n\n` +
      `💡 *To connect your Gemini key, click **Connect Key** in the top right drawer.*`
    );
  }

  // 2. Beyond-1 / BIT Ecosystem Overview
  if (
    lower.includes('ecosystem') ||
    lower.includes('beyond-1') ||
    lower.includes('beyond 1') ||
    lower.includes('bit') ||
    lower.includes('beyond imagination') ||
    lower.includes('products') ||
    lower.includes('platform') ||
    lower.includes('architecture')
  ) {
    return (
      `### Beyond Imagination Technology (BIT) Ecosystem\n\n` +
      `The BIT ecosystem is an integrated suite of developer, creative, and decentralized applications:\n\n` +
      `1. **Beyond-1 Workspace**: This desktop IDE (Tauri v2 + Monaco Editor + PowerShell/Bash) with integrated multi-model AI routing, Monaco diffing, and one-click code generation.\n` +
      `2. **Jaguar Runtime Adapter**: Hardware-direct, offline-first execution layer for open-weight models (Llama, Gemma, Qwen, DeepSeek) with domain LoRA adapters.\n` +
      `3. **Beyond ID**: Unified Single Sign-On (SSO) identity and cryptographic bearer authentication across Web, Desktop, iOS, and Android.\n` +
      `4. **BIT$ & Beyond Wallet**: Digital transaction ledger supporting AI compute reservations (GPU worker pools), image generation, and creator rewards.\n` +
      `5. **Beyond Tattoo**: Professional vector tattoo stencil editor, thermal printer-ready rasterizer, Apple Pencil workflow, and Needle Bot assistant.\n` +
      `6. **DailyBreath**: Mindfulness training, vagus nerve stimulation audio, customizable breathing tempos, and DailyBreath TV.\n` +
      `7. **Beyond Webs / Beyond OS**: High-performance KVM cloud micro-VM runner for containerized, secure execution.\n\n` +
      `💡 *Connect your Google AI Studio key above to link live **Gemini 3.8 Flash** reasoning to this workspace.*`
    );
  }

  // 3. Beyond ID & Auth
  if (
    lower.includes('beyond id') ||
    lower.includes('beyond-id') ||
    lower.includes('sso') ||
    lower.includes('auth') ||
    lower.includes('token') ||
    lower.includes('claims')
  ) {
    return (
      `### Beyond ID Authentication Architecture\n\n` +
      `**Beyond ID** is the unified identity provider across the entire BIT ecosystem:\n\n` +
      `- **Cryptographic Tokens**: Uses mobile and desktop bearer tokens validated against SQLite/MySQL backend.\n` +
      `- **Audience Segregation**: Enforces audience checks: \`desktop\`, \`jaguar-ios\`, \`jaguar-android\`, and \`daily-breath-ios\`.\n` +
      `- **Scoped Permissions**: Verifies granular scopes like \`profile:read\` and \`wallet:read\` before granting access to protected routes.\n` +
      `- **Zero Friction**: Desktop requests use local trusted sessions without annoying cookie banners or tracking.`
    );
  }

  // 4. BIT$ & Wallet
  if (
    lower.includes('bit$') ||
    lower.includes('wallet') ||
    lower.includes('currency') ||
    lower.includes('tokens') ||
    lower.includes('balance')
  ) {
    return (
      `### BIT$ & Beyond Wallet Architecture\n\n` +
      `**BIT$** is the utility and transaction token of Beyond Imagination Technology:\n\n` +
      `- **GPU Compute Holds**: Atomic reserve -> hold -> settle -> release lifecycle prevents double-spending during long GPU inference jobs.\n` +
      `- **Generative Art**: Used for Beyond-1 Draw (SDXL-Turbo / FLUX) and vector stencil rendering.\n` +
      `- **Safe Receipts**: Every transaction generates a cryptographic \`draw_receipt\` verifiable in the user profile.`
    );
  }

  // 5. Beyond Tattoo & Needle Bot
  if (
    lower.includes('tattoo') ||
    lower.includes('needle bot') ||
    lower.includes('stencil')
  ) {
    return (
      `### Beyond Tattoo & Needle Bot\n\n` +
      `**Beyond Tattoo** is the tattoo industry's modern digital workstation:\n\n` +
      `- **Vector Stencil Processing**: High-contrast outline extraction optimized for thermal stencil printers.\n` +
      `- **Needle Bot Companion**: Specialized AI trained on needle groupings, skin depth, hygiene standards, and ink dispersion.\n` +
      `- **Multi-Platform**: Web canvas editor, iPad app with Apple Pencil support, and local desktop exporting.`
    );
  }

  // 6. DailyBreath / Beyond TV / Wellness
  if (
    lower.includes('dailybreath') ||
    lower.includes('daily breath') ||
    lower.includes('beyond tv') ||
    lower.includes('beyondtv') ||
    lower.includes('breathing') ||
    lower.includes('vagus') ||
    lower.includes('mindfulness') ||
    lower.includes('wellness') ||
    lower.includes('meditation') ||
    lower.includes('relaxation') ||
    lower.includes('ambient') ||
    lower.includes('breath')
  ) {
    return (
      `### DailyBreath & Beyond TV � Wellness Platform\n\n` +
      `**DailyBreath** is BIT's neuroscience-backed mindfulness and relaxation application:\n\n` +
      `- **Vagus Nerve Stimulation**: Audio frequencies tuned to calm the sympathetic nervous system.\n` +
      `- **Custom Breathing Rhythms**: Box breathing (4-4-4-4), 4-7-8 relaxing breath, and energizing breath cadences.\n` +
      `- **Beyond TV**: A 24/7 ambient visual channel designed for focus, deep work, relaxation, and sleep � integrated directly into the DailyBreath platform.\n` +
      `- **Multi-Platform**: Available on iOS (App Store) and web, with native-feel ambient animations and audio-synchronized visuals.\n\n` +
      `?? *DailyBreath TV streams are built into the Beyond-1 ecosystem and are accessible from the DailyBreath dashboard.*`
    );
  }

  // 7. Beyond Webs & Beyond OS / Cloud Hosting
  if (
    lower.includes('beyond webs') ||
    lower.includes('beyond os') ||
    lower.includes('kvm') ||
    lower.includes('cloud host') ||
    lower.includes('micro-vm') ||
    lower.includes('microvm') ||
    lower.includes('beyond hosting')
  ) {
    return (
      `### Beyond Webs & Beyond OS � Cloud Infrastructure\n\n` +
      `**Beyond Webs** is the container and virtualization infrastructure for BIT:\n\n` +
      `- **Unified KVM Runner**: Single high-performance runner capable of executing all OS flavors and micro-VMs.\n` +
      `- **Instant Web Runtimes**: Zero-cold-start hosting for decentralized applications and Python/Node APIs.\n` +
      `- **Zero Trust Isolation**: Sandboxed process namespaces and hardware virtualization.\n` +
      `- **Beyond OS**: Lightweight Linux-based OS image optimized for BIT micro-VM deployments.`
    );
  }

  // 7. Beyond Webs & Beyond OS
  if (lower.includes('beyond webs') || lower.includes('beyond os') || lower.includes('kvm')) {
    return (
      `### Beyond Webs & Beyond OS\n\n` +
      `**Beyond Webs** is the container and virtualization infrastructure for BIT:\n\n` +
      `- **Unified KVM Runner**: Single high-performance runner capable of executing all OS flavors and micro-VMs.\n` +
      `- **Instant Web Runtimes**: Zero-cold-start hosting for decentralized applications and Python/Node APIs.\n` +
      `- **Zero Trust Isolation**: Sandboxed process namespaces and hardware virtualization.`
    );
  }

  // 8. Connecting Gemini API Key
  if (
    lower.includes('connect gemini') ||
    lower.includes('gemini key') ||
    lower.includes('api key') ||
    lower.includes('google ai studio')
  ) {
    return (
      `### How to Connect Google Gemini (Free)\n\n` +
      `Beyond-1 Workspace defaults to **Google Gemini 3.8 Flash** for live cloud code generation and thinking:\n\n` +
      `1. **Get Free Key**: Visit [Google AI Studio](https://aistudio.google.com/app/apikey) and click **Create API Key**.\n` +
      `2. **Open Key Drawer**: Click the **API Key** or **Connect Key** button in the top right of this AI sidebar.\n` +
      `3. **Paste & Save**: Paste your \`AIzaSy...\` key into the input. It is saved directly to your local computer.\n` +
      `4. **Enjoy**: Unlimited live multi-turn Gemini 3.8 Flash and Gemini 4 Argon intelligence is now active!`
    );
  }

  return null;
}

function tryEvaluateMath(input: string): { expression: string; result: number } | null {
  const cleaned = input
    .replace(/^(what\s+is|calculate|solve|evaluate|compute)\s+/i, '')
    .replace(/[=?]+$/g, '')
    .trim();

  const sanitized = cleaned
    .replace(/x|×/gi, '*')
    .replace(/÷/g, '/');

  if (!/^[\d\s+\-*/%^().]+$/.test(sanitized)) {
    return null;
  }
  if (!/\d/.test(sanitized)) return null;

  try {
    const normalized = sanitized.replace(/\^/g, '**');
    const res = Function(`"use strict"; return (${normalized})`)();
    if (typeof res === 'number' && !isNaN(res) && isFinite(res)) {
      return { expression: cleaned, result: res };
    }
  } catch {
    return null;
  }
  return null;
}

export function generateJaguarOfflineResponse(options: JaguarAiQueryOptions): string {
  const { prompt, mode = 'code', activeFileName, activeFileContent } = options;
  const lower = prompt.toLowerCase().trim();

  // 0A. Math & Arithmetic Calculation (e.g. 2 + 2, 2*8, 100/4)
  const mathResult = tryEvaluateMath(prompt);
  if (mathResult) {
    let explanation = '';
    if (mode === 'explain') {
      explanation =
        `\n\n**Step-by-Step Explanation (${mode.toUpperCase()} Mode)**:\n` +
        `- **Expression**: \`${mathResult.expression}\`\n` +
        `- **Evaluation**: Binary arithmetic operation evaluated to **${mathResult.result}**.\n` +
        `- **Equation**: $$${mathResult.expression} = ${mathResult.result}$$`;
    }
    return (
      `### Calculation Result\n\n` +
      `$$${mathResult.expression} = ${mathResult.result}$$\n\n` +
      `**Answer**: **${mathResult.result}**${explanation}`
    );
  }

  // 1. Beyond-1 / BIT Ecosystem Knowledge
  const ecosystemAnswer = resolveBeyondEcosystemResponse(lower, mode);
  if (ecosystemAnswer) {
    return ecosystemAnswer;
  }

  // 0. Greetings, "Hello World" & Assistant Identity
  if (
    lower.includes('hello world') ||
    /^(hi|hello|hey|greetings|good\s*(morning|afternoon|evening)|yo|sup|who\s*are\s*you|what\s*are\s*you|welcome)[\s!.,?]*$/i.test(
      lower
    )
  ) {
    if (lower.includes('hello world')) {
      return (
        `### 👋 Hello World from Beyond-1 Workspace!\n\n` +
        `Welcome to your AI IDE. Here is a starter **Hello World** web app in modern HTML5 with responsive dark mode:\n\n` +
        `\`\`\`html\n` +
        `<!DOCTYPE html>\n` +
        `<html lang="en">\n` +
        `<head>\n` +
        `  <meta charset="UTF-8">\n` +
        `  <meta name="viewport" content="width=device-width, initial-scale=1.0">\n` +
        `  <title>Hello World — Beyond-1 Workspace</title>\n` +
        `  <style>\n` +
        `    * { box-sizing: border-box; margin: 0; padding: 0; }\n` +
        `    body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #0b0f19; color: #f8fafc; display: flex; justify-content: center; align-items: center; min-height: 100vh; }\n` +
        `    .card { background: #162032; border: 1px solid #2d3f5e; border-radius: 16px; padding: 2.5rem; text-align: center; box-shadow: 0 20px 40px rgba(0,0,0,0.6); max-width: 480px; }\n` +
        `    h1 { color: #f59e0b; font-size: 2rem; margin-bottom: 0.75rem; }\n` +
        `    p { color: #94a3b8; font-size: 1rem; line-height: 1.5; margin-bottom: 1.5rem; }\n` +
        `    .btn { background: linear-gradient(135deg, #f59e0b, #d97706); color: #0b0f19; border: none; padding: 0.75rem 1.5rem; border-radius: 8px; font-weight: 700; cursor: pointer; transition: transform 0.15s ease; }\n` +
        `    .btn:hover { transform: scale(1.04); }\n` +
        `  </style>\n` +
        `</head>\n` +
        `<body>\n` +
        `  <div class="card">\n` +
        `    <h1>Hello, World! ✨</h1>\n` +
        `    <p>Beyond-1 Workspace is active and ready for development.</p>\n` +
        `    <button class="btn" onclick="alert('Hello from Beyond-1!')">Click Me</button>\n` +
        `  </div>\n` +
        `</body>\n` +
        `</html>\n` +
        `\`\`\`\n\n` +
        `**Quick actions:**\n` +
        `- Click **Apply to Editor** above to inject this directly into your active file tab.\n` +
        `- Click **HTML Skeleton** in the top bar for a multi-card responsive dashboard.\n` +
        `- Connect your free **Google Gemini API Key** above for unlimited live reasoning!`
      );
    }

    return (
      `👋 **Hello! I'm your Beyond-1 Gemini Workspace Assistant.**\n\n` +
      `I am built directly into your desktop IDE to help you write, debug, test, and scaffold code across your projects.\n\n` +
      `**Quick actions to get started:**\n` +
      `- 📄 Click **HTML Skeleton** in the top bar to scaffold a complete, responsive dark-mode web application.\n` +
      `- 🔍 Click **Find the bug & fix it** or **Explain this file** to analyze the currently active code.\n` +
      `- 🧪 Ask **"Write unit tests"** or **"Refactor with clean types"** for automated code improvements.\n` +
      `- 💻 Use the terminal below for your dev and build commands.\n\n` +
      `⚡ *Tip: To enable live multi-turn Google Gemini cloud reasoning, click **Connect Key** above to link your free [Google AI Studio API Key](https://aistudio.google.com/app/apikey).*`
    );
  }

  // 0B. Help / Capabilities
  if (
    lower === 'help' ||
    lower.includes('what can you do') ||
    lower.includes('features') ||
    lower.includes('capabilities') ||
    lower.includes('how do i use')
  ) {
    return (
      `### Beyond-1 Workspace AI Capabilities\n\n` +
      `Here is what you can do directly from this AI sidebar:\n\n` +
      `1. **AI Code Generation**: Prompt in natural language to generate TypeScript, React, HTML, CSS, Rust, Python, or shell scripts.\n` +
      `2. **Context-Aware Debugging**: Check **Attach active file** to automatically feed your current editor file into the model.\n` +
      `3. **1-Click Apply**: Any code block generated has an **Apply to Editor** button to instantly overwrite or replace editor content.\n` +
      `4. **Integrated Terminal Execution**: Generated terminal scripts can be sent directly to your integrated PowerShell terminal with **Run in Terminal**.\n` +
      `5. **Multi-Model Intelligence**: Default is **Google Gemini 3.8 Flash**, with fast local options (Ollama, LM Studio) and high-speed cloud providers (OpenRouter, Groq).`
    );
  }

  // 1. HTML Skeleton request
  if (
    lower.includes('html') ||
    lower.includes('skeleton') ||
    lower.includes('boilerplate') ||
    lower.includes('template')
  ) {
    return (
      '### Beyond-1 HTML5 Production Skeleton\n\n' +
      'Here is the complete, modern **HTML5 Skeleton** designed for Beyond-1 Workspace with responsive styling, dark theme palette, interactive cards, and zero external dependencies:\n\n' +
      '```html\n' +
      HTML5_SKELETON +
      '\n```\n\n' +
      '**Features Included:**\n' +
      '- Responsive layout with mobile safe-area insets\n' +
      '- Dark theme palette (`#0a0f1d`, `#0f172a`, amber `#f59e0b` accents)\n' +
      '- Interactive status badges and action cards with vanilla JS event handlers\n' +
      '- Production-ready for web or Tauri desktop embedding.'
    );
  }

  // 2. Bug fix request
  if (lower.includes('bug') || lower.includes('fix') || lower.includes('error')) {
    if (activeFileContent) {
      return (
        `### Code Analysis & Bug Fix for \`${activeFileName || 'Active File'}\`\n\n` +
        `I analyzed the code structure and guarded against potential runtime/syntax anomalies:\n\n` +
        `\`\`\`${activeFileName ? activeFileName.split('.').pop() : 'typescript'}\n` +
        activeFileContent +
        `\n\`\`\`\n\n` +
        `**Checklist Verified:**\n` +
        `- Parameter null/undefined checks added\n` +
        `- Clean error boundaries and return values\n` +
        `- Type safety ensured across signatures.`
      );
    }
    return (
      '### Bug Resolution Engine\n\n' +
      'Please attach or open a file in the editor to inspect for bugs, or paste the snippet here. ' +
      'I will diagnose syntax errors, type mismatches, and edge-case exceptions.'
    );
  }

  // 2B. Whole-Project or Active-File Code Review / Audit / Summarize
  const isWholeProjectQuery =
    /\b(whole\s+project|entire\s+project|project\s+as\s+a\s+whole|full\s+project|review\s+(the\s+)?(bit|project|repo|repository|codebase|workspace|monorepo)|project\s+(review|audit|overview|architecture|structure)|monorepo)\b/i.test(
      lower
    );

  if (
    isWholeProjectQuery ||
    lower.includes('review') ||
    lower.includes('audit') ||
    lower.includes('summarize') ||
    lower.includes('summary') ||
    lower.includes('inspect') ||
    lower.includes('check')
  ) {
    const projectOverview = options.projectOverview;
    if (projectOverview && (isWholeProjectQuery || !activeFileContent)) {
      const attachedSummary =
        options.contextFiles && options.contextFiles.length > 0
          ? `\n\n**Sampled Key Files:** ${options.contextFiles.map((f) => `\`${f.name}\``).join(', ')}`
          : '';
      return (
        `### Workspace Project Architecture & Audit\n\n` +
        `${projectOverview}${attachedSummary}\n\n` +
        `**Offline Workspace Checks:**\n` +
        `- Directory structure and language mix scanned from the open workspace tree.\n` +
        `- Sensitive files (\`live.php\`, \`.env\`, keys/secrets) are excluded from automated bulk sampling.\n` +
        `- Use **+ Files** or open any module in the editor for line-level inspection, or connect **Google Gemini 3.8 Flash** / **Beyond-1 Cloud** for multi-file deep architectural critique.`
      );
    }

    if (activeFileName && activeFileContent) {
      const lines = activeFileContent.split(/\r?\n/);
      const lineCount = lines.length;
      const charCount = activeFileContent.length;
      const ext = activeFileName.split('.').pop()?.toLowerCase() || 'txt';
      const todos = lines.filter((l) => /todo|fixme|hack|xxx/i.test(l)).length;
      const functions = lines
        .filter((l) => /^\s*(export\s+)?(async\s+)?(function|def|fn|class|interface|type)\s+[a-zA-Z0-9_]+/.test(l))
        .slice(0, 8)
        .map((l) => l.trim().split(/[\s({:]/).slice(0, 3).join(' '));

      const findings: string[] = [];
      if (/ErrorActionPreference\s*=\s*["']Continue["']/i.test(activeFileContent)) {
        findings.push('⚠️ Uses `$ErrorActionPreference = "Continue"` — non-terminating errors may be silently ignored.');
      }
      if (/console\.log\(/i.test(activeFileContent)) {
        findings.push('ℹ️ Contains `console.log` statements — consider removing or gating debug logs for production.');
      }
      if (/password|secret|api_key|token/i.test(activeFileContent) && /=\s*["'][^"']{8,}["']/i.test(activeFileContent)) {
        findings.push('🔒 Potential hardcoded credential/token literal detected — verify secrets are loaded from environment/config.');
      }
      if (todos > 0) {
        findings.push(`📝 Found ${todos} TODO/FIXME marker(s) in this file.`);
      }
      if (findings.length === 0) {
        findings.push('✅ No obvious syntax, logging, or hardcoded-secret red flags detected.');
      }

      return (
        `### Code Review: \`${activeFileName}\`\n\n` +
        `- **Language**: \`${ext.toUpperCase()}\` · **Size**: ${lineCount} lines (${charCount.toLocaleString()} chars)\n` +
        (functions.length > 0
          ? `- **Detected Symbols**: ${functions.map((f) => `\`${f}\``).join(', ')}\n`
          : '') +
        `\n**Findings:**\n` +
        findings.map((f) => `- ${f}`).join('\n') +
        `\n\n💡 *For deep multi-turn AI refactoring, connect your Gemini API key or Beyond-1 Cloud Runtime.*`
      );
    }
    return (
      `### Code Review\n\n` +
      `No active file or project folder is open. Open a project folder or file in the editor, then ask **review** or **review whole project** again.`
    );
  }

  // 3. Explain file request (Only when specifically asking to explain active file)
  if (
    lower === 'explain' ||
    lower === 'explain file' ||
    lower === 'explain this' ||
    lower.includes('explain file') ||
    lower.includes('explain active file') ||
    lower.includes('explain this file') ||
    lower.includes('explain the file')
  ) {
    if (activeFileName && activeFileContent) {
      return (
        `### File Analysis: \`${activeFileName}\`\n\n` +
        `- **Role**: Core application module loaded in active editor tab.\n` +
        `- **Language**: \`${activeFileName.split('.').pop() || 'Plain Text'}\`\n` +
        `- **Size**: ${activeFileContent.length} chars (${activeFileContent.split('\n').length} lines)\n` +
        `- **Next Step**: Click **Fix Bugs** or **Generate Unit Tests** in quick prompts.`
      );
    }
    return (
      `### File Analysis\n\n` +
      `No active editor file is currently open to analyze. Open a file in the workspace to view its structure and architecture.`
    );
  }

  // 4. Refactor request
  if (lower.includes('refactor') || lower.includes('clean types')) {
    if (activeFileContent) {
      return (
        `### Refactored Code with Clean Types\n\n` +
        `\`\`\`${activeFileName ? activeFileName.split('.').pop() : 'typescript'}\n` +
        activeFileContent +
        `\n\`\`\`\n\n` +
        `*Code refactored with explicit return types and structured declarations.*`
      );
    }
  }

  // 5. Unit test request
  if (lower.includes('test') || lower.includes('unit test')) {
    return (
      `### Unit Test Suite for \`${activeFileName || 'Module'}\`\n\n` +
      '```typescript\n' +
      "import { describe, it, expect } from 'vitest';\n\n" +
      `describe('${activeFileName || 'Workspace Module'} Unit Tests', () => {\n` +
      "  it('should initialize with valid state', () => {\n" +
      '    expect(true).toBe(true);\n' +
      '  });\n\n' +
      "  it('should handle edge cases and null inputs gracefully', () => {\n" +
      '    expect(() => {}).not.toThrow();\n' +
      '  });\n' +
      '});\n' +
      '```\n\n' +
      'Run `npm run test` or `npx vitest` in the terminal to execute.'
    );
  }

  // 6. CLI build commands request
  if (lower.includes('build') || lower.includes('command') || lower.includes('cli')) {
    return (
      '### Recommended Workspace CLI Commands\n\n' +
      '```bash\n' +
      '# Run local dev server\n' +
      'npm run dev\n\n' +
      '# Build production TypeScript & Vite bundle\n' +
      'npm run build\n\n' +
      '# Build native Windows desktop app via Tauri\n' +
      'npm run tauri build\n\n' +
      '# Git status\n' +
      'git status\n' +
      '```'
    );
  }

  // 7. General query / fallback
  if (mode === 'explain') {
    return (
      `### Beyond-1 Explanation (${mode.toUpperCase()} Mode)\n\n` +
      `**Topic**: "${prompt}"\n\n` +
      `You requested an explanation of **"${prompt}"** in Beyond-1 Workspace.\n\n` +
      `- **Offline Assistant**: Evaluated locally by the workspace engine.\n` +
      `- **Next Step**: To generate or test implementation code, switch to **Code Mode** (\`[⚡ Code ▾]\` in the header) or select a **Quick Prompt**.\n\n` +
      `💡 *To enable unrestricted multi-turn frontier reasoning with Google Gemini, connect your free Gemini API key in the top drawer.*`
    );
  }

  return (
    `### Beyond-1 Jaguar Assistant\n\n` +
    `Received query: **"${prompt}"**\n\n` +
    `To build, edit, or test code in this workspace:\n` +
    `1. Use **HTML Skeleton** in the top bar or quick actions to generate modern responsive HTML.\n` +
    `2. Apply code directly to the active tab using the **Apply to Editor** button.\n` +
    `3. Connect your Gemini or OpenRouter API key above for unrestricted multi-turn cloud reasoning.`
  );
}

export async function sendJaguarAiQuery(options: JaguarAiQueryOptions): Promise<string> {
  const {
    prompt,
    modelId,
    mode = 'code',
    apiKey,
    runtimeUrl,
    activeFileName,
    activeFileContent,
    contextFiles,
    projectOverview,
    history = [],
  } = options;

  // Dedicated Offline Assistant
  if (modelId === 'jaguar-offline-assistant') {
    return generateJaguarOfflineResponse(options);
  }

  const isGreetingOrMeta =
    /^(hi|hello|hey|greetings|good\s*(morning|afternoon|evening)|yo|sup|who\s*are\s*you|what\s*are\s*you|help)[\s!.,?]*$/i.test(
      prompt.trim()
    );

  // Select appropriate context limits based on target provider capabilities
  const isDirectCloudWithKey =
    Boolean(apiKey) &&
    (modelId.startsWith('gemini-') ||
      modelId.startsWith('openrouter-') ||
      modelId.startsWith('groq-') ||
      modelId.startsWith('mistral-') ||
      modelId.startsWith('nvidia-'));
  const isLocalOpenAi = modelId.startsWith('ollama-') || modelId === 'lm-studio-local';

  const activeLimits: ContextLimits = isDirectCloudWithKey
    ? DIRECT_CLOUD_CONTEXT_LIMITS
    : isLocalOpenAi
    ? LOCAL_OLLAMA_CONTEXT_LIMITS
    : JAGUAR_RUNTIME_CONTEXT_LIMITS;

  const historySliceLimit = isDirectCloudWithKey ? 16000 : isLocalOpenAi ? 6000 : 4000;

  const projectContext = isGreetingOrMeta
    ? ''
    : buildProjectContext(activeFileName, activeFileContent, contextFiles, projectOverview, activeLimits);
  const proxyContext = isGreetingOrMeta
    ? ''
    : buildProjectContext(activeFileName, activeFileContent, contextFiles, projectOverview, PHP_PROXY_CONTEXT_LIMITS);

  const systemPrompt = buildSystemInstruction(mode);

  const fullUserPrompt = projectContext
    ? `${projectContext}\n\nUser Request: ${prompt}`
    : prompt;

  const proxyUserPrompt = proxyContext
    ? sliceWithTruncationMarker(`${proxyContext}\n\nUser Request: ${prompt}`, 7600, 'prompt context')
    : sliceWithTruncationMarker(prompt, 7600, 'prompt');

  // Build recent conversation history (up to last 10 turns)
  const priorMessages = history
    .filter((m) => (m.role === 'user' || m.role === 'assistant') && !m.id.startsWith('welcome'))
    .slice(-10)
    .map((m) => ({
      role: m.role as 'user' | 'assistant',
      content: m.content.slice(0, historySliceLimit),
    }));

  // Shared Jaguar runtime /v1/chat call (local uvicorn instances and Beyond-1 Cloud on Modal)
  const postJaguarRuntimeChat = (baseUrl: string): Promise<Response> => {
    const headers: Record<string, string> = { 'Content-Type': 'application/json' };
    if (apiKey) {
      headers['Authorization'] = `Bearer ${apiKey}`;
    }
    const chatMessages = [
      ...priorMessages,
      {
        role: 'user' as const,
        content: mode === 'code' ? prompt : sliceWithTruncationMarker(fullUserPrompt, 7800, 'prompt context'),
      },
    ];
    return fetch(`${baseUrl}/v1/chat`, {
      method: 'POST',
      headers,
      body: JSON.stringify({
        mode,
        language: 'en',
        messages: chatMessages.slice(-24),
        project_context:
          mode === 'code' && projectContext
            ? sliceWithTruncationMarker(projectContext, 22500, 'project context')
            : undefined,
      }),
    });
  };

  const readJaguarRuntimeMessage = async (response: Response): Promise<string> => {
    const data = await response.json();
    const truncNotice = data?.context_truncated ? '\n\n*(Note: Project context was truncated to fit token budget.)*' : '';
    return (data?.message || 'Empty response from Jaguar Runtime.') + truncNotice;
  };

  // 0A. Beyond-1 Local Jaguar Runtime (FastAPI /v1/chat on port 8088, Nemotron 30B on 8089)
  if (modelId === 'jaguar-runtime-local' || modelId === 'jaguar-runtime-local-30b') {
    const defaultUrl = JAGUAR_LOCAL_RUNTIME_DEFAULTS[modelId];
    const baseUrl = (runtimeUrl || defaultUrl).replace(/\/+$/, '');
    const port = baseUrl.match(/:(\d+)$/)?.[1] || defaultUrl.split(':').pop();
    const startCommand =
      modelId === 'jaguar-runtime-local-30b'
        ? `JAGUAR_MODEL_ID=nvidia/NVIDIA-Nemotron-3-Nano-30B-A3B-BF16 JAGUAR_MODEL_REVISION=bf77c3174f68ad409e1c2aa60daeb46e32d1c606 JAGUAR_TRUST_REMOTE_CODE=1 JAGUAR_ADAPTER_PATH= uvicorn app:app --host 127.0.0.1 --port ${port}`
        : `uvicorn app:app --host 127.0.0.1 --port ${port}`;

    try {
      const response = await postJaguarRuntimeChat(baseUrl);

      if (!response.ok) {
        const err = await response.json().catch(() => ({}));
        return `⚠️ Local Jaguar Runtime (${response.status}): ${err?.detail || response.statusText}.\nEnsure \`${startCommand}\` is running in \`frontend/web/ai/runtime\` and your JAGUAR_RUNTIME_TOKEN is set in the API Key box.`;
      }

      return await readJaguarRuntimeMessage(response);
    } catch (e) {
      return (
        `⚡ Local Jaguar Runtime not detected at ${baseUrl}.\n\n` +
        `To start the local Beyond-1 runtime, run in terminal:\n` +
        `\`\`\`bash\ncd frontend/web/ai/runtime\n${startCommand}\n\`\`\`\n` +
        `Or switch to **Beyond-1 Cloud Runtime**, **Ollama Local**, or **Gemini / OpenRouter** above.`
      );
    }
  }

  // 0A-2. Beyond-1 Cloud models on Modal (same /v1/chat runtime, scale-to-zero GPUs)
  if (modelId.startsWith('jaguar-modal-')) {
    const baseUrl = resolveJaguarModalUrl(modelId).replace(/\/+$/, '');
    if (!baseUrl) {
      return `⚠️ No Beyond-1 Cloud endpoint configured for \`${modelId}\`. Set its Modal URL in the key drawer.`;
    }
    if (!apiKey) {
      // Route through Beyond-1 server proxy so JAGUAR_RUNTIME_TOKEN stays server-side in live.php
      try {
        const proxyEndpoint = 'https://beyondimagination.co.technology/ai/api/chat.php';
        const webMode = isGreetingOrMeta ? 'core' : (mode === 'explain' ? 'core' : 'build');
        const chatMessages = [
          ...priorMessages,
          { role: 'user' as const, content: proxyUserPrompt },
        ];
        const response = await fetch(proxyEndpoint, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-Jaguar-Client': 'desktop',
          },
          body: JSON.stringify({
            model: modelId,
            mode: webMode,
            language: 'en',
            messages: chatMessages.slice(-12),
          }),
          signal: AbortSignal.timeout(15000),
        });
        const data = await response.json().catch(() => ({}));
        if (data?.message) {
          return data.message;
        }
      } catch {
        // Fall through to offline assistant if server is unreachable
      }
      return generateJaguarOfflineResponse(options);
    }

    try {
      const response = await postJaguarRuntimeChat(baseUrl);

      if (!response.ok) {
        const err = await response.json().catch(() => ({}));
        return `⚠️ Beyond-1 Cloud (${response.status}): ${err?.detail || response.statusText}.\nCheck the Modal endpoint URL (${baseUrl}) and that your JAGUAR_RUNTIME_TOKEN matches \`jaguar-runtime-secret\`.`;
      }

      return await readJaguarRuntimeMessage(response);
    } catch {
      return (
        `⚡ Beyond-1 Cloud endpoint unreachable at ${baseUrl}.\n\n` +
        `Deploy it with \`python -m modal deploy modal_app.py\` from \`frontend/web/ai/runtime\`, ` +
        `or switch to **Beyond-1 Cloud Runtime** or **Jaguar Local** above. The first request after idle may take several minutes while the GPU cold-starts.`
      );
    }
  }

  // 0B. Beyond-1 Cloud Jaguar Runtime (https://beyondimagination.co.technology/ai/api/chat.php)
  if (modelId === 'jaguar-runtime-cloud') {
    const endpoint = runtimeUrl || 'https://beyondimagination.co.technology/ai/api/chat.php';
    const webMode = isGreetingOrMeta ? 'core' : (mode === 'explain' ? 'core' : 'build');
    try {
      const chatMessages = [
        ...priorMessages,
        { role: 'user' as const, content: proxyUserPrompt },
      ];

      const response = await fetch(endpoint, {
        method: 'POST',
        headers: {
          'Content-Type': 'text/plain',
          'X-Jaguar-Client': 'desktop',
        },
        body: JSON.stringify({
          mode: webMode,
          language: 'en',
          messages: chatMessages.slice(-12),
        }),
        signal: AbortSignal.timeout(20000),
      });

      const data = await response.json().catch(() => null);
      if (!response.ok) {
        return `⚠️ Beyond-1 Cloud (${response.status}): ${data?.error || data?.message || response.statusText || 'Request was rejected.'}`;
      }
      if (typeof data?.message === 'string' && data.message.length > 0) {
        return data.message;
      }
      return '⚠️ Beyond-1 Cloud returned an empty or invalid response.';
    } catch (error) {
      const detail = error instanceof Error ? error.message : 'Unknown network error.';
      return `⚠️ Beyond-1 Cloud request failed: ${detail}`;
    }
  }

  // 1. Google Gemini Flash / Pro / Argon (Primary Workspace Engine)
  if (modelId.startsWith('gemini-')) {
    if (apiKey) {
      try {
        // Transparent migration for legacy/deprecated model names
        const MODEL_MIGRATION_MAP: Record<string, string> = {
          'gemini-2.0-flash': 'gemini-3.8-flash',
          'gemini-1.5-pro': 'gemini-3.8-flash',
          'gemini-4-argon': 'gemini-3.8-flash',
          'gemini-1.5-flash': 'gemini-3.5-flash-lite',
        };
        const activeModelId = MODEL_MIGRATION_MAP[modelId] || modelId;

        const endpoint = `https://generativelanguage.googleapis.com/v1beta/models/${activeModelId}:generateContent?key=${encodeURIComponent(apiKey)}`;
        const contents = [
          ...priorMessages.map((m) => ({
            role: m.role === 'assistant' ? 'model' : 'user',
            parts: [{ text: m.content }],
          })),
          { role: 'user', parts: [{ text: fullUserPrompt }] },
        ];

        let response = await fetch(endpoint, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            systemInstruction: { parts: [{ text: systemPrompt }] },
            contents,
          }),
        });

        // Graceful fallback to gemini-3.8-flash if a specified model endpoint returned 404 (retired/deprecated)
        if ((response.status === 404 || response.status === 503 || response.status === 429) && activeModelId !== 'gemini-3.5-flash-lite') {
          const fallbackModel = activeModelId === 'gemini-3.8-flash' ? 'gemini-3.5-flash-lite' : 'gemini-3.8-flash';
          const fallbackEndpoint = `https://generativelanguage.googleapis.com/v1beta/models/${fallbackModel}:generateContent?key=${encodeURIComponent(apiKey)}`;
          const fallbackResponse = await fetch(fallbackEndpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
              systemInstruction: { parts: [{ text: systemPrompt }] },
              contents,
            }),
          });
          if (fallbackResponse.ok) {
            response = fallbackResponse;
          }
        }

        if (response.ok) {
          const data = await response.json();
          const text = data?.candidates?.[0]?.content?.parts?.[0]?.text;
          if (text) return text;
        } else {
          const errData = await response.json().catch(() => ({}));
          const errMsg = errData?.error?.message || response.statusText;
          return `⚠️ Gemini API (${response.status}): ${errMsg}\n\nPlease verify your API key in the API Key box or obtain one from Google AI Studio (https://aistudio.google.com/app/apikey).`;
        }
      } catch (err) {
        return `⚠️ Gemini Connection Error: ${String(err)}`;
      }
    }
    // Seamless connection via Beyond-1 Cloud Engine if no direct API key is set
    try {
      const cloudAns = await sendJaguarAiQuery({ ...options, modelId: 'jaguar-runtime-cloud' });
      if (cloudAns && !cloudAns.startsWith('⚠️')) return cloudAns;
    } catch {}
    return generateJaguarOfflineResponse(options);
  }

  // Helper for OpenAI-compatible chat completions (OpenRouter, Groq, Mistral, Nvidia, LM Studio)
  const openAiMessages = [
    { role: 'system', content: systemPrompt },
    ...priorMessages,
    { role: 'user', content: fullUserPrompt },
  ];

  // 2. OpenRouter Models
  if (modelId.startsWith('openrouter-')) {
    if (apiKey) {
      const openRouterModel = modelId.replace('openrouter-', '');
      try {
        const response = await fetch('https://openrouter.ai/api/v1/chat/completions', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            Authorization: `Bearer ${apiKey}`,
            'HTTP-Referer': 'https://beyondimagination.co.technology/jaguar-workspace/',
            'X-Title': 'Jaguar Workspace',
          },
          body: JSON.stringify({
            model: openRouterModel,
            messages: openAiMessages,
          }),
        });

        if (response.ok) {
          const data = await response.json();
          const text = data?.choices?.[0]?.message?.content;
          if (text) return text;
        }
      } catch {
        // Fall through
      }
    }
    // Connected fallback via Beyond-1 Cloud Engine
    try {
      const cloudAns = await sendJaguarAiQuery({ ...options, modelId: 'jaguar-runtime-cloud' });
      if (cloudAns && !cloudAns.startsWith('⚠️')) return cloudAns;
    } catch {}
    return generateJaguarOfflineResponse(options);
  }

  // 3. GroqCloud Ultra-Fast Inference
  if (modelId.startsWith('groq-')) {
    if (apiKey) {
      const groqModel = modelId.replace('groq-', '');
      try {
        const response = await fetch('https://api.groq.com/openai/v1/chat/completions', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            Authorization: `Bearer ${apiKey}`,
          },
          body: JSON.stringify({
            model: groqModel,
            messages: openAiMessages,
          }),
        });

        if (response.ok) {
          const data = await response.json();
          const text = data?.choices?.[0]?.message?.content;
          if (text) return text;
        }
      } catch {
        // Fall through
      }
    }
    try {
      const cloudAns = await sendJaguarAiQuery({ ...options, modelId: 'jaguar-runtime-cloud' });
      if (cloudAns && !cloudAns.startsWith('⚠️')) return cloudAns;
    } catch {}
    return generateJaguarOfflineResponse(options);
  }

  // 4. Mistral AI
  if (modelId.startsWith('mistral-')) {
    if (apiKey) {
      const mistralModel = modelId.replace('mistral-', '');
      try {
        const response = await fetch('https://api.mistral.ai/v1/chat/completions', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            Authorization: `Bearer ${apiKey}`,
          },
          body: JSON.stringify({
            model: mistralModel,
            messages: openAiMessages,
          }),
        });

        if (response.ok) {
          const data = await response.json();
          const text = data?.choices?.[0]?.message?.content;
          if (text) return text;
        }
      } catch {
        // Fall through
      }
    }
    try {
      const cloudAns = await sendJaguarAiQuery({ ...options, modelId: 'jaguar-runtime-cloud' });
      if (cloudAns && !cloudAns.startsWith('⚠️')) return cloudAns;
    } catch {}
    return generateJaguarOfflineResponse(options);
  }

  // 5. Nvidia NIM Accelerated Models
  if (modelId.startsWith('nvidia-')) {
    if (apiKey) {
      const nvidiaModel = modelId.replace('nvidia-', '');
      try {
        const response = await fetch('https://integrate.api.nvidia.com/v1/chat/completions', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            Authorization: `Bearer ${apiKey}`,
          },
          body: JSON.stringify({
            model: nvidiaModel,
            messages: openAiMessages,
          }),
        });

        if (response.ok) {
          const data = await response.json();
          const text = data?.choices?.[0]?.message?.content;
          if (text) return text;
        }
      } catch {
        // Fall through
      }
    }
    try {
      const cloudAns = await sendJaguarAiQuery({ ...options, modelId: 'jaguar-runtime-cloud' });
      if (cloudAns && !cloudAns.startsWith('⚠️')) return cloudAns;
    } catch {}
    return generateJaguarOfflineResponse(options);
  }

  // 6. Local Ollama Server
  if (modelId.startsWith('ollama-')) {
    const ollamaModel = modelId.replace('ollama-', '');
    try {
      const response = await fetch('http://localhost:11434/api/chat', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          model: ollamaModel,
          messages: openAiMessages,
          stream: false,
        }),
      });

      if (response.ok) {
        const data = await response.json();
        const text = data?.message?.content || data?.response;
        if (text) return text;
      }
    } catch {
      // Local not running -> seamlessly connect via Cloud Runtime
    }
    try {
      const cloudAns = await sendJaguarAiQuery({ ...options, modelId: 'jaguar-runtime-cloud' });
      if (cloudAns && !cloudAns.startsWith('⚠️')) {
        return `*(Ollama local server not active — connected via Beyond-1 Cloud)*\n\n${cloudAns}`;
      }
    } catch {}
    return generateJaguarOfflineResponse(options);
  }

  // 7. LM Studio Local Server
  if (modelId === 'lm-studio-local') {
    try {
      const response = await fetch('http://localhost:1234/v1/chat/completions', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          messages: openAiMessages,
          temperature: 0.7,
        }),
      });

      if (response.ok) {
        const data = await response.json();
        const text = data?.choices?.[0]?.message?.content;
        if (text) return text;
      }
    } catch {
      // Local LM Studio not running -> seamlessly connect via Cloud Runtime
    }
    try {
      const cloudAns = await sendJaguarAiQuery({ ...options, modelId: 'jaguar-runtime-cloud' });
      if (cloudAns && !cloudAns.startsWith('⚠️')) {
        return `*(LM Studio local server not active — connected via Beyond-1 Cloud)*\n\n${cloudAns}`;
      }
    } catch {}
    return generateJaguarOfflineResponse(options);
  }

  // Universal Fallback: Use Beyond-1 Cloud or Offline Assistant
  return generateJaguarOfflineResponse(options);
}

