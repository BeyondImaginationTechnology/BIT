// Jaguar Workspace — Multi-Provider AI Engine & Beyond-1 Jaguar Runtime Bridge
// Supports Beyond-1 Jaguar Runtime (Local :8088 / :8089, Cloud & Modal), Google Gemini, OpenRouter, GroqCloud, Mistral AI, Nvidia NIM, Ollama & LM Studio

import { ChatImageAttachment, ChatMessage, ContextFile, FileNode, JaguarRuntimeMode, HTML5_SKELETON } from '../types/workspace';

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
  images?: ChatImageAttachment[];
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

const BEYOND_CHAT_PROXY_URL = 'https://beyondimagination.co.technology/ai/api/chat.php';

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

// The flagship 70B endpoint has an 8k-token runtime window. Prioritize the
// source the user is working on, while still leaving room for related files.
const FLAGSHIP_JAGUAR_CONTEXT_LIMITS: ContextLimits = {
  activeMax: 22000,
  attachedMax: 10000,
  totalMax: 23800,
};

const PHP_PROXY_CONTEXT_LIMITS: ContextLimits = {
  activeMax: 14000,
  attachedMax: 6000,
  totalMax: 18000,
};

function sliceWithTruncationMarker(content: string, maxChars: number, label: string): string {
  if (content.length <= maxChars) return content;
  const omitted = content.length - maxChars;
  return (
    content.slice(0, maxChars) +
    `\n/* [...truncated ${omitted} chars of ${label} (total ${content.length} chars) to fit model context budget — file on disk is COMPLETE and NOT truncated...] */`
  );
}

/**
 * Normalize a conversation list so it starts with a user turn, drops blank entries,
 * and merges consecutive turns sharing the same role (required by strict Jinja templates like Gemma 3).
 */
function normalizeAlternatingMessages(
  messages: Array<{ role: 'user' | 'assistant'; content: string }>
): Array<{ role: 'user' | 'assistant'; content: string }> {
  const normalized: Array<{ role: 'user' | 'assistant'; content: string }> = [];
  for (const msg of messages) {
    const content = msg.content.trim();
    if (!content) continue;
    if (normalized.length === 0 && msg.role === 'assistant') {
      continue;
    }
    const prev = normalized[normalized.length - 1];
    if (prev && prev.role === msg.role) {
      prev.content = `${prev.content}\n\n${content}`;
    } else {
      normalized.push({ role: msg.role, content });
    }
  }
  return normalized;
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

  // A project map is navigation metadata. Keep it after the actual source so
  // code review requests do not lose the active file to a long folder tree.
  if (projectOverview && remainingBudget > 200) {
    const overviewLimit = Math.min(4000, Math.floor(limits.totalMax * 0.18), remainingBudget);
    const formattedOverview = sliceWithTruncationMarker(projectOverview, overviewLimit, 'project overview');
    blocks.push(`### Workspace Map\n${formattedOverview}`);
  }

  return blocks.join('\n\n');
}

const PATCH_INSTRUCTION =
  'For edits to an existing editor file, return one fenced jaguar-patch block per file. ' +
  'Inside the fence put JSON with a file name and an edits array, for example:\n' +
  '```jaguar-patch\n{"file":"index.html","edits":[{"before":"<h1>Old heading</h1>","after":"<h1>New heading</h1>"}]}\n```\n' +
  'Use the actual file name and exact existing text. Each before string must match once. Use surrounding lines to make it unique. ' +
  'Use JSON escapes for newlines and quotes. Group all non-overlapping edits in that block. ' +
  'For inserts, keep a nearby line in both before and after. Never replace the entire file. ' +
  'Ask for missing file context if needed. Use ordinary language fences for new files and examples.';

function buildSystemInstruction(mode: JaguarRuntimeMode = 'code'): string {
  const ecosystemFacts =
    'Ecosystem Context: You are running inside Beyond-1 Workspace, built by Beyond Imagination Technology (BIT). ' +
    'BIT ecosystem pillars: ' +
    '1) Beyond-1 Workspace: Native desktop IDE (Tauri v2 + Monaco + Jaguar Runtime). ' +
    '2) Jaguar Runtime: Model-neutral execution layer for Offline Ecosystem Engine, Llama 3.1 8B + LoRA, Gemma 3 12B, Nemotron 3 30B, Llama 3.3 70B, and Gemini 3.8 Flash. ' +
    '3) Beyond ID: Cryptographic SSO authentication. ' +
    '4) BIT$ & Beyond Wallet: Compute ledger & GPU token system. ' +
    '5) Beyond Academy / Beyond French / Beyond Ancient: Interactive daily learning platforms. ' +
    '6) Beyond Tattoo: Stencil vectorizer & Needle Bot companion. ' +
    '7) DailyBreath & Beyond TV: Mindfulness, vagus nerve audio & ambient TV. ' +
    '8) Beyond Phone & Beyond Messages: Unified telecom & messaging. ' +
    '9) Beyond Web / Beyond OS: KVM cloud micro-VM runner & OS editions. ' +
    'IMPORTANT CONTEXT RULE: If a file snippet contains a `[...truncated...]` marker, ONLY the prompt preview was shortened to fit context limits—the actual file on disk is COMPLETE and NOT truncated. Never claim the file on disk is cut off or output a truncated replacement file. ' +
    PATCH_INSTRUCTION + ' ';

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

  // 1. Jaguar Adapter, Runtime & Multi-Model Cloud Lineup
  if (
    /\bjaguar\s+(adapter|runtime)\b/i.test(lower) ||
    /\bwhat\s+is\s+jaguar\b/i.test(lower) ||
    /\bhow\s+does\s+jaguar\b/i.test(lower) ||
    /\b(lora\s+adapter|beyond-1\s+cloud|beyond\s+1\s+cloud|gemma\s*3\s*12b|nemotron\s*3|llama\s*3\.3\s*70b|llama\s*3\.1\s*8b)\b/i.test(
      lower
    )
  ) {
    return (
      `### Jaguar Runtime & Beyond-1 Cloud Architecture\n\n` +
      `**Jaguar Runtime** is the model-neutral AI execution layer built by **Beyond Imagination Technology (BIT)** for offline and cloud workflows:\n\n` +
      `- **Jaguar Adapter (Offline Engine)**: Instant zero-latency local assistant for BIT ecosystem docs, file inspection, workspace scaffolding, and common code patterns.\n` +
      `- **Beyond-1 Cloud Runtime (8B)**: Hosted \`meta-llama/Llama-3.1-8B-Instruct\` (+ Jaguar LoRA) on Modal L4 GPU routed through Beyond's metered API.\n` +
      `- **Gemma 3 12B (Beyond-1 Cloud)**: \`google/gemma-3-12b-it\` on Modal L4 for strong reasoning, refactoring, and multi-language coding.\n` +
      `- **Nemotron 3 30B (Modal A100 / Local :8089)**: Hybrid Mamba-Transformer MoE (\`NVIDIA-Nemotron-3-Nano-30B-A3B-BF16\`) for deep systems and architecture work.\n` +
      `- **Llama 3.3 70B (Beyond-1 Cloud Flagship)**: \`meta-llama/Llama-3.3-70B-Instruct\` on Modal A100-80GB for maximum precision.\n` +
      `- **Google Gemini 3.8 Flash (Primary)**: Direct low-latency 120k+ context API (with automatic failover to \`gemini-3.5-flash-lite\`).\n\n` +
      `**Run Locally (Optional):**\n` +
      `\`\`\`bash\ncd frontend/web/ai/runtime\nuvicorn app:app --host 127.0.0.1 --port 8088\n\`\`\``
    );
  }

  // 2. Beyond-1 Workspace IDE
  if (/\b(beyond[- ]1\s+workspace|jaguar\s+workspace|project\s+map)\b/i.test(lower)) {
    return (
      `### Beyond-1 Workspace IDE\n\n` +
      `**Beyond-1 Workspace** is BIT's native Tauri v2 + React + Monaco desktop IDE:\n\n` +
      `- **Multi-Model Selector**: Switch seamlessly between **Jaguar Offline Engine**, **Beyond-1 Cloud (8B / Gemma 3 12B / Nemotron 3 30B / Llama 3.3 70B)**, **Gemini 3.8 Flash**, **OpenRouter**, **Groq**, **Ollama**, and **LM Studio**.\n` +
      `- **Whole-Project Context**: Toggle **Project Map** and **+ Files** in the AI sidebar to review cross-file structure (with up to 120k+ chars on direct cloud keys).\n` +
      `- **1-Click Editor & Terminal Actions**: Apply generated code directly to the active tab (**Apply to Editor**) or execute shell commands in the integrated terminal (**Run in Terminal**).`
    );
  }

  // 3. Complete BIT Ecosystem Overview
  if (
    /\b(bit\s+ecosystem|beyond\s+ecosystem|beyond\s+imagination|what\s+is\s+bit|bit\s+apps|bit\s+products|bit\s+platform)\b/i.test(
      lower
    ) ||
    /^(ecosystem|beyond-?1|bit)[\s!?.]*$/i.test(lower)
  ) {
    return (
      `### Beyond Imagination Technology (BIT) Ecosystem\n\n` +
      `BIT is a unified suite of AI, developer, creative, learning, wellness, and cloud platforms:\n\n` +
      `1. **Beyond-1 Workspace & Jaguar Runtime**: Desktop IDE + multi-model AI engine (Offline Adapter, 8B / Gemma 3 12B / Nemotron 30B / Llama 70B, Gemini 3.8 Flash).\n` +
      `2. **Beyond ID & BIT$ Wallet**: Unified SSO authentication and atomic GPU compute/reward credits.\n` +
      `3. **Beyond Academy, Beyond French & Beyond Ancient**: Guided daily learning, narration audio, quizzes, and exams across Web & iOS.\n` +
      `4. **Beyond Tattoo & Needle Bot**: Vector tattoo stencil studio, thermal printer pipeline, iPad Apple Pencil tools, and studio companion AI.\n` +
      `5. **DailyBreath & Beyond TV**: Breathwork cadences, vagus nerve audio, Chris/Dovi/Moe study guides, and 24/7 ambient channels.\n` +
      `6. **Beyond Phone & Beyond Messages**: Integrated voice calling and encrypted messaging across Web & iOS.\n` +
      `7. **Beyond Web & Beyond OS**: Unified KVM cloud micro-VM runner and signature OS editions.\n` +
      `8. **Beyond Market, Beyond Games, Beyond Health, Beyond Kitchen & Beyond Baby Names**: Full suite of consumer & creator web/mobile apps.`
    );
  }

  // 4. Beyond ID & SSO Auth
  if (/\b(beyond[- ]id|beyond[- ]?id\s+auth|sso|audience\s+segregation)\b/i.test(lower)) {
    return (
      `### Beyond ID Authentication Architecture\n\n` +
      `**Beyond ID** is the unified identity provider across the BIT ecosystem:\n\n` +
      `- **Cryptographic Bearer Tokens**: Validates signed session/mobile/desktop tokens against the Beyond backend.\n` +
      `- **Audience Segregation**: Enforces strict audiences across \`desktop\`, \`jaguar-ios\`, \`jaguar-android\`, and \`daily-breath-ios\`.\n` +
      `- **Scoped Permissions**: Checks granular scopes like \`profile:read\` and \`wallet:read\` before granting route access.`
    );
  }

  // 5. BIT$ & Beyond Wallet
  if (/(\bbit\$|\bbeyond\s+wallet\b|\bwallet\s+hold\b|\bdraw_receipt\b)/i.test(lower)) {
    return (
      `### BIT$ & Beyond Wallet Architecture\n\n` +
      `**BIT$** is the utility and compute token of Beyond Imagination Technology:\n\n` +
      `- **Atomic Compute Holds**: Uses a reserve → hold → settle → release lifecycle to prevent double-spending on long GPU jobs.\n` +
      `- **Jaguar Monthly Usage Ledger**: Tracks token counts, GPU seconds, and requests safely.\n` +
      `- **Verifiable Receipts**: Image generation and wallet transactions record cryptographic receipts linked to your Beyond ID.`
    );
  }

  // 6. Beyond Tattoo & Needle Bot
  if (/\b(beyond\s+tattoo|needle\s+bot|tattoo|stencil)\b/i.test(lower)) {
    return (
      `### Beyond Tattoo & Needle Bot\n\n` +
      `**Beyond Tattoo** is BIT's digital studio workstation for tattoo artists:\n\n` +
      `- **Vector Stencil Processing**: High-contrast linework extraction ready for thermal stencil printers.\n` +
      `- **Needle Bot Companion**: Specialized AI trained on needle groupings, skin depth, shading, hygiene standards, and ink dispersion.\n` +
      `- **Multi-Platform**: Browser canvas editor, iPad Apple Pencil workflow, and stencil export tools.`
    );
  }

  // 7. DailyBreath / Beyond TV / Sacred Text Guides
  if (/\b(daily\s*breath|beyond\s*tv|vagus|mindfulness|meditation|chris,\s*dovi|sacred\s+text\s+guides)\b/i.test(lower)) {
    return (
      `### DailyBreath & Beyond TV\n\n` +
      `**DailyBreath** is BIT's mindfulness, breathwork, and ambient media platform:\n\n` +
      `- **Breathwork Cadences**: Guided box breathing (4-4-4-4), 4-7-8 relaxation, and vagus nerve audio sessions.\n` +
      `- **Sacred Text Study Guides**: Respectful interactive study companions (**Chris**, **Dovi**, and **Moe**).\n` +
      `- **Beyond TV**: 24/7 ambient visual and audio channels built for deep work, calm, and sleep across Web & iOS.`
    );
  }

  // 8. Beyond Academy / Beyond French / Beyond Ancient / Consumer Suite
  if (
    /\b(beyond\s+(academy|french|ancient|market|games|health|kitchen|baby\s*names|phone|messages|space|math))\b/i.test(
      lower
    )
  ) {
    return (
      `### Beyond Consumer & Learning App Suite\n\n` +
      `BIT builds focused web and native iOS applications powered by shared Beyond ID and analytics infrastructure:\n\n` +
      `- **Beyond Academy / Beyond French / Beyond Ancient**: Daily structured lessons, audio narration, spaced-repetition quizzes, and exams (\`frontend/web/beyond-*\` & \`frontend/IOS/Beyond*Apple\`).\n` +
      `- **Beyond Phone & Beyond Messages**: Real-time telecom and messaging (\`frontend/web/beyond-phone\`, \`beyond-messages\`, \`BeyondPhoneApple\`).\n` +
      `- **Beyond Market, Beyond Games, Beyond Health, Beyond Kitchen & Beyond Baby Names**: Dedicated vertical web and mobile experiences connected to the BIT ecosystem.`
    );
  }

  // 9. Beyond Web & Beyond OS
  if (/\b(beyond\s+webs|beyond\s+os|micro[- ]?vms?|kvm\s+runner)\b/i.test(lower)) {
    return (
      `### Beyond Web & Beyond OS — Cloud Infrastructure\n\n` +
      `**Beyond Web** provides containerized and KVM virtualization infrastructure for BIT:\n\n` +
      `- **Unified KVM Runner**: Executes isolated micro-VMs and OS images safely.\n` +
      `- **Beyond OS Signature Editions**: Specialized builds across Core, Creator, Cyber, Gaming, Academy, Home, Sentinel, and Touché.\n` +
      `- **Zero-Trust Isolation**: Process namespaces and hardware virtualization boundaries.`
    );
  }

  // 10. Connecting Gemini API Key
  if (
    /\b(connect\s+gemini|gemini\s+(api\s+)?key|google\s+ai\s+studio|how\s+to\s+connect\s+key)\b/i.test(lower)
  ) {
    return (
      `### How to Connect Google Gemini (Free)\n\n` +
      `Beyond-1 Workspace defaults to **Google Gemini 3.8 Flash (Primary)** for fast 120k-context cloud reasoning (with automatic failover to \`gemini-3.5-flash-lite\`):\n\n` +
      `1. **Get a Key**: Visit [Google AI Studio](https://aistudio.google.com/app/apikey) and click **Create API Key**.\n` +
      `2. **Open Key Drawer**: Click **Keys Connected / Connect Key** in the top right of this AI sidebar.\n` +
      `3. **Save Locally**: Paste your \`AIzaSy...\` key — it is stored only in your local workspace settings.\n\n` +
      `*No key? Switch the Model Selector to **Beyond-1 Cloud Runtime (8B)** or **Gemma 3 12B (Beyond-1 Cloud)** for hosted GPU inference.*`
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

function isInformationalEcosystemQuestion(lower: string): boolean {
  return (
    /^(what\s+is|what\s+are|explain|tell\s+me\s+about|how\s+does|describe|overview\s+of)\b/i.test(lower) ||
    /\b(architecture|ecosystem|overview)\b/i.test(lower)
  );
}

function resolveConversationalOrIdentityReply(options: JaguarAiQueryOptions): string | null {
  const { prompt, activeFileName, projectOverview } = options;
  const lower = prompt.toLowerCase().trim();

  // Let explicit informational questions about Jaguar / Gemma / BIT products hit the ecosystem knowledge base.
  if (isInformationalEcosystemQuestion(lower)) {
    return null;
  }

  // "Hello World" starter scaffold (unless user is asking "how are you")
  if (lower.includes('hello world') && !/how\s+are\s+you/i.test(lower)) {
    return (
      `### 👋 Hello World from Beyond-1 Workspace!\n\n` +
      `Here is a clean responsive dark-mode HTML5 **Hello World** starter:\n\n` +
      `\`\`\`html\n` +
      `<!DOCTYPE html>\n` +
      `<html lang="en">\n` +
      `<head>\n` +
      `  <meta charset="UTF-8">\n` +
      `  <meta name="viewport" content="width=device-width, initial-scale=1.0">\n` +
      `  <title>Hello World — Beyond-1 Workspace</title>\n` +
      `  <style>\n` +
      `    * { box-sizing: border-box; margin: 0; padding: 0; }\n` +
      `    body { font-family: system-ui, -apple-system, sans-serif; background: #07060e; color: #f5f3ff; display: grid; place-items: center; min-height: 100vh; }\n` +
      `    .card { background: #130f24; border: 1px solid #4c1d95; border-radius: 16px; padding: 2.5rem; text-align: center; box-shadow: 0 20px 50px rgba(0,0,0,0.65); max-width: 460px; }\n` +
      `    h1 { color: #c084fc; font-size: 2rem; margin-bottom: 0.75rem; }\n` +
      `    p { color: #c4b5fd; line-height: 1.5; margin-bottom: 1.5rem; }\n` +
      `    .btn { background: linear-gradient(135deg, #9333ea, #6d28d9); color: #fff; border: none; padding: 0.75rem 1.5rem; border-radius: 8px; font-weight: 600; cursor: pointer; }\n` +
      `  </style>\n` +
      `</head>\n` +
      `<body>\n` +
      `  <div class="card">\n` +
      `    <h1>Hello, World!</h1>\n` +
      `    <p>Beyond-1 Workspace is active and ready.</p>\n` +
      `    <button class="btn" onclick="alert('Hello from Beyond-1!')">Click Me</button>\n` +
      `  </div>\n` +
      `</body>\n` +
      `</html>\n` +
      `\`\`\`\n\n` +
      `Click **Apply to Editor** above to drop this into your active tab.`
    );
  }

  // Greetings & conversational check-ins ("hello jaguar", "hello jaguar how are you?", "hello gemma", "how are you", etc.)
  const greetingRe =
    /^(?:(?:hi|hello|hey|yo|sup|hiya|greetings|bonjour|salut|hola|buenas|good\s*(?:morning|afternoon|evening|day)|ping|are\s+you\s+there)(?:[\s,]+(?:there|jaguar|gemma|llama|nemotron|beyond|assistant|ai|team|friend))?(?:[\s,]+how\s+(?:are\s+you(?:\s+doing)?|is\s+it\s+going|r\s+u))?|how\s+(?:are\s+you(?:\s+doing)?|is\s+it\s+going|have\s+you\s+been)|what'?s\s+up)[\s!.,?]*$/i;

  if (greetingRe.test(lower)) {
    const contextParts: string[] = [];
    if (activeFileName) {
      contextParts.push(`I can see \`${activeFileName}\` open in your editor`);
    }
    if (projectOverview) {
      contextParts.push(`\`Project Map\` is loaded`);
    }
    const contextLine =
      contextParts.length > 0
        ? `\n\n📂 **Workspace Context**: ${contextParts.join(' and ')} — ask me to **explain** or **review** it anytime.`
        : '';

    const statusLead = /how\s+(are|is)|what'?s\s+up/i.test(lower)
      ? `Hey! I'm doing great and running cleanly with zero latency.`
      : `Hello! Ready when you are.`;

    return (
      `${statusLead} I'm **Jaguar Adapter (Offline Ecosystem Engine)** inside Beyond-1 Workspace.${contextLine}\n\n` +
      `**What I can do right here offline:**\n` +
      `- Inspect or review your active file (try **"explain this file"** or **"review this"**)\n` +
      `- Answer questions on BIT apps (**Beyond Academy**, **Beyond Tattoo**, **DailyBreath**, **Beyond ID**, **BIT$**, **Beyond Web/OS**)\n` +
      `- Generate starter templates, code snippets, math, and CLI commands\n\n` +
      `⚡ *Want live neural AI chat? Pick **Beyond-1 Cloud Runtime (8B)**, **Gemma 3 12B (Beyond-1 Cloud)**, or **Google Gemini 3.8 Flash** in the Model Selector above.*`
    );
  }

  // Model / Assistant Identity Checks ("who are you", "is this gemma", "which model am i using", etc.)
  if (
    /^(?:who\s+are\s+you|what\s+are\s+you|what\s+model\s+(?:is\s+this|are\s+you)|which\s+model\s+(?:is\s+this|are\s+you)|what'?s\s+your\s+name|are\s+you\s+(?:jaguar|gemma|gemini|llama|offline)|is\s+this\s+(?:jaguar|gemma|gemini|llama|8b)|what\s+version(?:\s+is\s+this)?)[\s!.,?]*$/i.test(
      lower
    )
  ) {
    return (
      `I am **Jaguar Adapter (Offline Ecosystem Engine v0.5.2)** — a 100% offline, deterministic workspace assistant running inside Beyond-1 Workspace.\n\n` +
      `If you are looking for a hosted generative model instead:\n` +
      `- **Beyond-1 Cloud Runtime (8B)**: \`meta-llama/Llama-3.1-8B-Instruct\` (Modal L4)\n` +
      `- **Gemma 3 12B (Beyond-1 Cloud)**: \`google/gemma-3-12b-it\` (Modal L4)\n` +
      `- **Nemotron 3 30B / Llama 3.3 70B**: Hosted Modal A100 endpoints\n` +
      `- **Google Gemini 3.8 Flash**: Direct cloud API (when your API key is connected)`
    );
  }

  // Thanks & Acknowledgements
  if (
    /^(?:thanks(?:\s+a\s+lot|\s+so\s+much)?|thank\s+you(?:\s+very\s+much)?|ty|thx|cheers|appreciated|awesome|great|nice|cool|perfect|sounds\s+good|got\s+it|ok|okay|alright|merci|gracias)[\s!.,?]*$/i.test(
      lower
    )
  ) {
    return `You're welcome! Let me know what you'd like to inspect, build, or test next.`;
  }

  // Farewells
  if (/^(?:bye|goodbye|see\s+ya|see\s+you(?:\s+later)?|cya|good\s*night|later)[\s!.,?]*$/i.test(lower)) {
    return `Goodbye! Your workspace tabs and chat history stay saved locally whenever you come back.`;
  }

  return null;
}

/**
 * Dynamically inspects an open editor file offline by extracting language,
 * imports/requires, HTTP/security checks, database calls, and key symbols.
 */
function inspectActiveFileOffline(fileName: string, content: string): string {
  const lines = content.split(/\r?\n/);
  const lineCount = lines.length;
  const charCount = content.length;
  const ext = fileName.split('.').pop()?.toLowerCase() || 'txt';

  const requiresOrImports = lines
    .filter((l) => /^\s*(require(_once)?|include(_once)?|import\s+|use\s+)/.test(l))
    .slice(0, 8)
    .map((l) => l.trim().replace(/\s+/g, ' '));

  const symbols = lines
    .filter((l) =>
      /^\s*(export\s+)?(default\s+)?(async\s+)?(function|def|fn|class|interface|type|struct|enum|const\s+[A-Z][a-zA-Z0-9_]*\s*=)/.test(
        l
      )
    )
    .slice(0, 10)
    .map((l) => l.trim().split(/[({=]/)[0].trim());

  const behaviors: string[] = [];
  if (/REQUEST_METHOD/.test(content)) {
    const methods = Array.from(content.matchAll(/['"](GET|POST|PUT|PATCH|DELETE|OPTIONS)['"]/g)).map((m) => m[1]);
    const uniq = Array.from(new Set(methods)).slice(0, 5);
    behaviors.push(
      `Enforces HTTP request method rules${uniq.length ? ` (${uniq.map((m) => `\`${m}\``).join(', ')})` : ''}.`
    );
  }
  if (/HTTP_DNT|Sec-Fetch-Site|HTTP_SEC_FETCH_SITE|HTTP_ORIGIN|verify_csrf/i.test(content)) {
    const guards: string[] = [];
    if (/HTTP_DNT/.test(content)) guards.push('`DNT` respect (`204`)');
    if (/HTTP_SEC_FETCH_SITE/.test(content)) guards.push('`Sec-Fetch-Site` cross-site block (`403`)');
    if (/HTTP_ORIGIN/.test(content)) guards.push('same-host `Origin` validation (`403`)');
    if (/verify_csrf/i.test(content)) guards.push('CSRF token verification');
    behaviors.push(`Applies request privacy/origin guards: ${guards.join(', ')}.`);
  }
  if (/CONTENT_LENGTH|max_length|413/.test(content)) {
    behaviors.push('Enforces payload size validation before decoding/processing input.');
  }
  if (/php:\/\/input|json_decode|\$_POST|\$_GET|req\.body|await\s+fetch/.test(content)) {
    behaviors.push('Reads and parses structured JSON or HTTP request payloads.');
  }
  if (/beyond_db|PDO|sqlite|SELECT\s+|INSERT\s+|UPDATE\s+|CREATE\s+TABLE/i.test(content)) {
    behaviors.push('Interacts with persistence/database storage via PDO/SQL.');
  }
  if (/http_response_code|echo\s+json_encode|return\s+.*\bResponse\b/.test(content)) {
    behaviors.push('Returns structured JSON HTTP status codes and response payloads.');
  }
  if (/useState|useEffect|useMemo|createRoot/.test(content)) {
    behaviors.push('Implements stateful React UI hooks and client rendering logic.');
  }
  if (/struct\s+\w+\s*:\s*View|@State|@Published/.test(content)) {
    behaviors.push('Defines SwiftUI view/state bindings for iOS.');
  }
  if (/#\[tauri::command\]/.test(content)) {
    behaviors.push('Exposes native Rust Tauri IPC commands to the desktop frontend.');
  }

  if (behaviors.length === 0) {
    behaviors.push(`Contains \`${ext.toUpperCase()}\` source definitions and helper logic across ${lineCount} lines.`);
  }

  const sections: string[] = [
    `### Offline File Breakdown: \`${fileName}\``,
    `- **Language**: \`${ext.toUpperCase()}\` · **Size**: ${lineCount} lines (${charCount.toLocaleString()} chars)`,
  ];

  if (requiresOrImports.length > 0) {
    sections.push(
      `\n**Dependencies / Imports Detected (${requiresOrImports.length}${requiresOrImports.length === 8 ? '+' : ''}):**\n` +
        requiresOrImports.map((r) => `- \`${r}\``).join('\n')
    );
  }

  if (symbols.length > 0) {
    sections.push(`\n**Key Symbols / Definitions:** ${symbols.map((s) => `\`${s}\``).join(', ')}`);
  }

  sections.push(`\n**Observed Behavior:**\n` + behaviors.map((b) => `- ${b}`).join('\n'));
  sections.push(
    `\n💡 *Switch to **Beyond-1 Cloud Runtime (8B)**, **Gemma 3 12B**, or **Google Gemini 3.8 Flash** above for deep line-by-line reasoning or custom rewrites.*`
  );

  return sections.join('\n');
}

function resolveOfflineCodeSnippet(lower: string): string | null {
  if (/\b(php\s+(api|endpoint|json)|json\s+endpoint)\b/i.test(lower)) {
    return (
      `### PHP Strict JSON Endpoint Template\n\n` +
      `\`\`\`php\n<?php\ndeclare(strict_types=1);\nheader('Content-Type: application/json; charset=utf-8');\nheader('Cache-Control: no-store');\n\nif ((\$_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {\n    http_response_code(405);\n    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);\n    exit;\n}\n\n\$payload = json_decode((string) file_get_contents('php://input'), true);\nif (!is_array(\$payload)) {\n    http_response_code(400);\n    echo json_encode(['ok' => false, 'error' => 'Invalid JSON payload']);\n    exit;\n}\n\necho json_encode(['ok' => true, 'data' => \$payload], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);\n\`\`\``
    );
  }

  if (/\b(fetch|http\s+request|post\s+json|api\s+call)\b/i.test(lower)) {
    return (
      `### TypeScript Fetch JSON Helper\n\n` +
      `\`\`\`typescript\nexport async function postJson<T>(url: string, body: unknown, timeoutMs = 15000): Promise<T> {\n  const res = await fetch(url, {\n    method: 'POST',\n    headers: { 'Content-Type': 'application/json' },\n    body: JSON.stringify(body),\n    signal: AbortSignal.timeout(timeoutMs),\n  });\n  if (!res.ok) {\n    throw new Error(\`HTTP \${res.status}: \${res.statusText}\`);\n  }\n  return (await res.json()) as T;\n}\n\`\`\``
    );
  }

  if (/\b(react\s+component|tsx\s+component|typescript\s+component)\b/i.test(lower)) {
    return (
      `### React + TypeScript Component Template\n\n` +
      `\`\`\`tsx\nimport React, { useState } from 'react';\n\ninterface PanelProps {\n  title: string;\n  initialCount?: number;\n}\n\nexport const Panel: React.FC<PanelProps> = ({ title, initialCount = 0 }) => {\n  const [count, setCount] = useState(initialCount);\n\n  return (\n    <section className="rounded-xl border border-purple-800/60 bg-[#130f24] p-4 text-purple-100">\n      <h2 className="text-sm font-semibold">{title}</h2>\n      <button\n        type="button"\n        onClick={() => setCount((c) => c + 1)}\n        className="mt-3 rounded-lg bg-purple-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-purple-500"\n      >\n        Count: {count}\n      </button>\n    </section>\n  );\n};\n\`\`\``
    );
  }

  return null;
}

function buildSmartOfflineAssistantReply(options: JaguarAiQueryOptions): string {
  const { prompt, mode = 'code', activeFileName, activeFileContent, projectOverview } = options;
  const lower = prompt.toLowerCase().trim();

  // Check if user is asking about the currently open file (by name or generic file question)
  if (activeFileName && activeFileContent) {
    const baseNameLower = activeFileName.toLowerCase();
    const mentionsOpenFile =
      lower.includes(baseNameLower) ||
      /\b(this\s+file|active\s+file|current\s+file|what\s+does\s+(this|it)\s+do|how\s+does\s+(this|it)\s+work|analyze|break\s*down|summarize)\b/i.test(
        lower
      );
    if (mentionsOpenFile) {
      return inspectActiveFileOffline(activeFileName, activeFileContent);
    }
  }

  // Helpful code snippet templates when asking for concrete boilerplate
  const snippet = resolveOfflineCodeSnippet(lower);
  if (snippet) {
    return snippet;
  }

  // Whole-project fallback when Project Map is attached
  if (projectOverview && /\b(project|repo|repository|folder|workspace|codebase|bit)\b/i.test(lower)) {
    return (
      `### Workspace Project Summary (${mode.toUpperCase()} Mode)\n\n` +
      `${projectOverview}\n\n` +
      `*Running on **Jaguar Adapter (Offline Engine)** — switch to **Beyond-1 Cloud Runtime (8B)**, **Gemma 3 12B**, or **Google Gemini 3.8 Flash** above for multi-file reasoning.*`
    );
  }

  // Clean, honest, context-aware offline reply (never dumps robotic boilerplate)
  const activeHint = activeFileName
    ? `\n\n📂 Active file: \`${activeFileName}\` — ask **"explain ${activeFileName}"** or **"review ${activeFileName}"** for an offline static analysis.`
    : '';

  return (
    `**Jaguar Adapter (Offline Engine)** doesn't have an offline canned answer for *"${prompt.trim()}"*, since it runs 100% locally with zero network calls or generative weights.${activeHint}\n\n` +
    `⚡ Switch the **Model Selector** above to **Beyond-1 Cloud Runtime (8B)**, **Gemma 3 12B (Beyond-1 Cloud)**, or **Google Gemini 3.8 Flash** to get a live neural response.`
  );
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

  // 0B. Natural Greetings, Check-ins, Identity, Thanks & Farewells (prioritized over broad keyword matches)
  const conversationalReply = resolveConversationalOrIdentityReply(options);
  if (conversationalReply) {
    return conversationalReply;
  }

  // 1. Beyond-1 / BIT Ecosystem Knowledge
  const ecosystemAnswer = resolveBeyondEcosystemResponse(lower, mode);
  if (ecosystemAnswer) {
    return ecosystemAnswer;
  }

  // 2. Help / Capabilities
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
      `1. **Live Cloud & Local Models**: Use **Beyond-1 Cloud Runtime (8B)**, **Gemma 3 12B**, **Nemotron 3 30B**, **Llama 3.3 70B**, **Gemini 3.8 Flash**, **Ollama**, or **Jaguar Offline Engine**.\n` +
      `2. **Whole-Project & File Context**: Toggle your active tab, **Project Map**, or **+ Files** to feed repository context into the model.\n` +
      `3. **1-Click Apply**: Code blocks include **Apply to Editor** and **Run in Terminal** buttons.\n` +
      `4. **Offline Static Analysis**: Even offline, I can inspect open PHP/TS/React/Swift/Rust files, calculate expressions, and explain any BIT platform module.`
    );
  }

  // 3. HTML Skeleton request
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
      '- Dark theme palette (`#0a0f1d`, `#0f172a`, accent controls)\n' +
      '- Interactive status badges and vanilla JS event handlers\n' +
      '- Production-ready for web or Tauri desktop embedding.'
    );
  }

  // 4. Bug fix request
  if (lower.includes('bug') || lower.includes('fix') || lower.includes('error')) {
    if (activeFileContent) {
      return (
        `### Code Analysis & Bug Check for \`${activeFileName || 'Active File'}\`\n\n` +
        inspectActiveFileOffline(activeFileName || 'Active File', activeFileContent) +
        `\n\n\`\`\`${activeFileName ? activeFileName.split('.').pop() : 'typescript'}\n` +
        activeFileContent.slice(0, 6000) +
        `\n\`\`\`\n\n` +
        `*For automated multi-line patching, switch to **Gemma 3 12B**, **Beyond-1 Cloud (8B)**, or **Gemini 3.8 Flash**.*`
      );
    }
    return (
      '### Bug Resolution Engine\n\n' +
      'Please open or attach a file in the editor to inspect for bugs, or paste the snippet here.'
    );
  }

  // 5. Whole-Project or Active-File Code Review / Audit / Summarize
  const isWholeProjectQuery =
    /\b(whole\s+project|entire\s+project|project\s+as\s+a\s+whole|full\s+project|review\s+(the\s+)?(bit|project|repo|repository|codebase|workspace|monorepo)|project\s+(review|audit|overview|architecture|structure)|monorepo)\b/i.test(
      lower
    );

  if (
    isWholeProjectQuery ||
    /\b(review|audit|summarize|summary|inspect|check)\b/i.test(lower)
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
        `- Use **+ Files** or open any module in the editor for line-level inspection, or select **Google Gemini 3.8 Flash** / **Gemma 3 12B** for multi-file deep architectural critique.`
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
        `\n\n💡 *For deep multi-turn AI refactoring, switch to **Beyond-1 Cloud (8B)**, **Gemma 3 12B**, or **Gemini 3.8 Flash**.*`
      );
    }
    return (
      `### Code Review\n\n` +
      `No active file or project folder is open. Open a project folder or file in the editor, then ask **review** or **review whole project** again.`
    );
  }

  // 6. Explain active file
  if (
    lower === 'explain' ||
    lower === 'explain file' ||
    lower === 'explain this' ||
    /\bexplain\s+(this|the|active)?\s*file\b/i.test(lower)
  ) {
    if (activeFileName && activeFileContent) {
      return inspectActiveFileOffline(activeFileName, activeFileContent);
    }
    return (
      `### File Analysis\n\n` +
      `No active editor file is currently open to analyze. Open a file in the workspace to view its structure and behavior.`
    );
  }

  // 7. Refactor request
  if (lower.includes('refactor') || lower.includes('clean types')) {
    if (activeFileContent) {
      return (
        `### Code Refactoring Preview: \`${activeFileName || 'Active File'}\`\n\n` +
        inspectActiveFileOffline(activeFileName || 'Active File', activeFileContent) +
        `\n\n*For full automated refactoring across functions, switch to **Gemma 3 12B**, **Beyond-1 Cloud (8B)**, or **Gemini 3.8 Flash**.*`
      );
    }
  }

  // 8. Unit test request
  if (/\b(unit\s+test|phpunit|vitest|pytest|write\s+tests?|generate\s+tests?)\b/i.test(lower)) {
    return (
      `### Unit Test Suite Starter for \`${activeFileName || 'Module'}\`\n\n` +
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

  // 9. CLI build commands request
  if (/\b(tauri\s+build|build\s+command|cli\s+commands?|npm\s+run\s+build)\b/i.test(lower)) {
    return (
      '### Recommended Workspace CLI Commands\n\n' +
      '```bash\n' +
      '# Run local dev server\n' +
      'npm run dev\n\n' +
      '# Build production TypeScript & Vite bundle\n' +
      'npm run build\n\n' +
      '# Build native Windows desktop app via Tauri (NSIS)\n' +
      'npm run tauri build -- --bundles nsis\n\n' +
      '# Git status\n' +
      'git status\n' +
      '```'
    );
  }

  // 10. Smart Offline Inspector / Code Helper / Clean Fallback
  return buildSmartOfflineAssistantReply(options);
}

/**
 * Calls the Beyond-1 Cloud PHP proxy (chat.php) for both Beyond-1 Cloud Runtime (8B)
 * and Beyond-1 Cloud Modal models (Gemma 3 12B, Nemotron 3 30B, Llama 3.3 70B).
 * Uses `Content-Type: text/plain; charset=UTF-8` so StackCDN edge WAF passes requests
 * without cookie-based 403 blocks, and retries once if Modal wakes from cold start.
 */
async function queryBeyondCloudProxy(
  options: JaguarAiQueryOptions,
  endpoint: string,
  proxyMessages: Array<{ role: 'user' | 'assistant'; content: string }>,
  proxyContext: string
): Promise<string> {
  const { modelId } = options;

  const postOnce = async (): Promise<{ ok: boolean; status: number; data: Record<string, unknown> }> => {
    const bodyObj: Record<string, unknown> = {
      model: modelId,
      mode: proxyContext ? 'code' : 'build',
      language: 'en',
      messages: proxyMessages.slice(-12),
    };
    if (proxyContext) {
      bodyObj.project_context = sliceWithTruncationMarker(proxyContext, 18000, 'project context');
    }

    const response = await fetch(endpoint, {
      method: 'POST',
      headers: {
        // text/plain passes StackCDN WAF for non-cookie desktop callers; PHP reads php://input JSON identically.
        'Content-Type': 'text/plain; charset=UTF-8',
        'X-Jaguar-Client': 'desktop',
      },
      body: JSON.stringify(bodyObj),
      signal: AbortSignal.timeout(95000),
    });

    const data = (await response.json().catch(() => ({}))) as Record<string, unknown>;
    return { ok: response.ok, status: response.status, data };
  };

  try {
    let result = await postOnce();

    // If Modal container was cold-starting when chat.php timed out, chat.php returns jaguar-runtime-builtin.
    // Wait briefly and retry once now that the Modal worker is warmed up.
    if (result.ok && result.data?.model === 'jaguar-runtime-builtin') {
      await new Promise((resolve) => setTimeout(resolve, 2500));
      result = await postOnce();
    }

    if (typeof result.data?.error === 'string' && result.data.error.trim()) {
      return `⚠️ ${result.data.error.trim()}`;
    }

    if (
      typeof result.data?.message === 'string' &&
      result.data.message.trim() &&
      result.data?.model !== 'jaguar-runtime-builtin'
    ) {
      const truncNotice = result.data?.context_truncated
        ? '\n\n*(Note: Project context was truncated to fit the runtime token budget.)*'
        : '';
      return result.data.message.trim() + truncNotice;
    }

    const offlineReply = generateJaguarOfflineResponse(options);
    return `*(Beyond-1 Cloud container is still warming up — answered with Jaguar Offline Engine. Try sending again in a moment.)*\n\n${offlineReply}`;
  } catch {
    const offlineReply = generateJaguarOfflineResponse(options);
    return `*(Beyond-1 Cloud is temporarily unreachable — answered with Jaguar Offline Engine)*\n\n${offlineReply}`;
  }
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
    images = [],
  } = options;

  // Dedicated Offline Assistant
  if (modelId === 'jaguar-offline-assistant') {
    if (images.length > 0) {
      return (
        `**Jaguar Adapter (Offline Engine)** is text-only and cannot inspect screenshots directly.\n\n` +
        `Switch the **Model Selector** above to **Google Gemini 3.8 Flash (Primary)** (or a vision-capable OpenRouter/Ollama model) to analyze your attached screenshot.`
      );
    }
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
      modelId.startsWith('nvidia-') ||
      modelId.startsWith('openai-'));
  const isLocalOpenAi = modelId.startsWith('ollama-') || modelId === 'lm-studio-local';

  const activeLimits: ContextLimits = isDirectCloudWithKey
    ? DIRECT_CLOUD_CONTEXT_LIMITS
    : isLocalOpenAi
    ? LOCAL_OLLAMA_CONTEXT_LIMITS
    : modelId === 'jaguar-modal-llama-70b'
    ? FLAGSHIP_JAGUAR_CONTEXT_LIMITS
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

  // Build recent conversation history (up to last 10 turns) and normalize alternation
  const rawPriorMessages = history
    .filter((m) => (m.role === 'user' || m.role === 'assistant') && !m.id.startsWith('welcome'))
    .slice(-10)
    .map((m) => ({
      role: m.role as 'user' | 'assistant',
      content: m.content.slice(0, historySliceLimit),
    }));

  const withPatchInstruction = (request: string) =>
    activeFileName && activeFileContent ? `${request}\n\nEditor output format: ${PATCH_INSTRUCTION}` : request;

  const normalizedProxyMessages = normalizeAlternatingMessages([
    ...rawPriorMessages,
    { role: 'user', content: withPatchInstruction(sliceWithTruncationMarker(prompt, 7600, 'prompt')) },
  ]);

  const normalizedFullMessages = normalizeAlternatingMessages([
    ...rawPriorMessages,
    { role: 'user', content: fullUserPrompt },
  ]);

  // Shared Jaguar runtime /v1/chat call (local uvicorn instances and Beyond-1 Cloud on Modal with direct bearer key)
  const postJaguarRuntimeChat = (baseUrl: string): Promise<Response> => {
    const headers: Record<string, string> = { 'Content-Type': 'application/json' };
    if (apiKey) {
      headers['Authorization'] = `Bearer ${apiKey}`;
    }
    const chatMessages = normalizeAlternatingMessages([
      ...rawPriorMessages,
      {
        role: 'user',
        content: withPatchInstruction(mode === 'code' ? prompt : sliceWithTruncationMarker(fullUserPrompt, 7800, 'prompt context')),
      },
    ]);
    return fetch(`${baseUrl}/v1/chat`, {
      method: 'POST',
      headers,
      body: JSON.stringify({
        mode,
        language: 'en',
        messages: chatMessages.slice(-24),
        project_context:
          mode === 'code' && projectContext
            ? sliceWithTruncationMarker(projectContext, 23800, 'project context')
            : undefined,
      }),
      signal: AbortSignal.timeout(95000),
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
    } catch {
      return (
        `⚡ Local Jaguar Runtime not detected at ${baseUrl}.\n\n` +
        `To start the local Beyond-1 runtime, run in terminal:\n` +
        `\`\`\`bash\ncd frontend/web/ai/runtime\n${startCommand}\n\`\`\`\n` +
        `Or switch to **Beyond-1 Cloud Runtime (8B)**, **Gemma 3 12B**, **Ollama Local**, or **Gemini 3.8 Flash** above.`
      );
    }
  }

  // 0A-2. Beyond-1 Cloud models on Modal (Gemma 3 12B, Nemotron 3 30B, Llama 3.3 70B)
  if (modelId.startsWith('jaguar-modal-')) {
    const baseUrl = resolveJaguarModalUrl(modelId).replace(/\/+$/, '');
    if (!baseUrl) {
      return `⚠️ No Beyond-1 Cloud endpoint configured for \`${modelId}\`. Set its Modal URL in the key drawer.`;
    }
    if (!apiKey) {
      // Route through Beyond-1 server proxy so JAGUAR_RUNTIME_TOKEN stays server-side in live.php
      return queryBeyondCloudProxy(options, BEYOND_CHAT_PROXY_URL, normalizedProxyMessages, proxyContext);
    }

    try {
      const response = await postJaguarRuntimeChat(baseUrl);

      if (!response.ok) {
        const err = await response.json().catch(() => ({}));
        return `⚠️ Beyond-1 Cloud (${response.status}): ${err?.detail || response.statusText}.\nCheck the Modal endpoint URL (${baseUrl}) and that your bearer token matches.`;
      }

      return await readJaguarRuntimeMessage(response);
    } catch {
      return (
        `⚡ Beyond-1 Cloud endpoint unreachable at ${baseUrl}.\n\n` +
        `Deploy it with \`python -m modal deploy modal_app.py\` from \`frontend/web/ai/runtime\`, ` +
        `or clear the custom direct token to route through Beyond-1's server proxy.`
      );
    }
  }

  // 0B. Beyond-1 Cloud Runtime (8B) via Beyond-1 chat.php proxy
  if (modelId === 'jaguar-runtime-cloud') {
    const endpoint =
      runtimeUrl && /^https:\/\/.+\.php$/i.test(runtimeUrl.trim())
        ? runtimeUrl.trim()
        : BEYOND_CHAT_PROXY_URL;
    return queryBeyondCloudProxy(options, endpoint, normalizedProxyMessages, proxyContext);
  }

  // 1. Google Gemini 3.8 Flash (Primary Workspace Engine)
  if (modelId.startsWith('gemini-')) {
    if (apiKey) {
      try {
        const MODEL_MIGRATION_MAP: Record<string, string> = {
          'gemini-2.0-flash': 'gemini-3.8-flash',
          'gemini-1.5-pro': 'gemini-3.8-flash',
          'gemini-4-argon': 'gemini-3.8-flash',
          'gemini-1.5-flash': 'gemini-3.5-flash-lite',
        };
        const activeModelId = MODEL_MIGRATION_MAP[modelId] || modelId;

        const endpoint = `https://generativelanguage.googleapis.com/v1beta/models/${activeModelId}:generateContent?key=${encodeURIComponent(apiKey)}`;
        const contents = normalizedFullMessages.map((m, idx) => {
          const isLastUser = idx === normalizedFullMessages.length - 1 && m.role === 'user';
          const parts: Array<{ text?: string; inlineData?: { mimeType: string; data: string } }> = [
            { text: m.content },
          ];
          if (isLastUser && images.length > 0) {
            for (const img of images) {
              parts.push({ inlineData: { mimeType: img.mimeType, data: img.base64 } });
            }
          }
          return {
            role: m.role === 'assistant' ? 'model' : 'user',
            parts,
          };
        });

        let response = await fetch(endpoint, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            systemInstruction: { parts: [{ text: systemPrompt }] },
            contents,
          }),
        });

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
    // Seamless connection via Beyond-1 Cloud Runtime (8B) if no direct Gemini API key is set
    return sendJaguarAiQuery({ ...options, modelId: 'jaguar-runtime-cloud' });
  }

  // Helper for OpenAI-compatible chat completions (OpenRouter, Groq, Mistral, Nvidia, Ollama, LM Studio)
  const openAiMessages: Array<{
    role: string;
    content: string | Array<{ type: string; text?: string; image_url?: { url: string } }>;
  }> = [
    { role: 'system', content: systemPrompt },
    ...normalizedFullMessages.map((m, idx) => {
      const isLastUser = idx === normalizedFullMessages.length - 1 && m.role === 'user';
      if (isLastUser && images.length > 0) {
        return {
          role: m.role,
          content: [
            { type: 'text', text: m.content },
            ...images.map((img) => ({ type: 'image_url', image_url: { url: img.dataUrl } })),
          ],
        };
      }
      return m;
    }),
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
    return sendJaguarAiQuery({ ...options, modelId: 'jaguar-runtime-cloud' });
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
    return sendJaguarAiQuery({ ...options, modelId: 'jaguar-runtime-cloud' });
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
    return sendJaguarAiQuery({ ...options, modelId: 'jaguar-runtime-cloud' });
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
    return sendJaguarAiQuery({ ...options, modelId: 'jaguar-runtime-cloud' });
  }

  // 5b. OpenAI GPT Models
  if (modelId.startsWith('openai-')) {
    if (apiKey) {
      const openaiModel = modelId.replace('openai-', '');
      try {
        const response = await fetch('https://api.openai.com/v1/chat/completions', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            Authorization: `Bearer ${apiKey}`,
          },
          body: JSON.stringify({
            model: openaiModel,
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
    return sendJaguarAiQuery({ ...options, modelId: 'jaguar-runtime-cloud' });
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
    const cloudAns = await sendJaguarAiQuery({ ...options, modelId: 'jaguar-runtime-cloud' });
    return `*(Ollama local server not active — connected via Beyond-1 Cloud)*\n\n${cloudAns}`;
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
    const cloudAns = await sendJaguarAiQuery({ ...options, modelId: 'jaguar-runtime-cloud' });
    return `*(LM Studio local server not active — connected via Beyond-1 Cloud)*\n\n${cloudAns}`;
  }

  // Universal Fallback: Use Offline Assistant
  return generateJaguarOfflineResponse(options);
}
