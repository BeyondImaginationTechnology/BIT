export interface GitHubFileRef {
  owner: string;
  repo: string;
  branch: string;
  filePath: string;
  sha?: string;
}

export interface GitHubRepoSource {
  owner: string;
  repo: string;
  branch: string;
  branches: string[];
}

export interface FileNode {
  id: string;
  name: string;
  path: string;
  isFolder: boolean;
  children?: FileNode[];
  extension?: string;
  content?: string;
  github?: GitHubFileRef;
}

export interface EditorTab {
  id: string;
  path: string;
  name: string;
  content: string;
  savedContent: string;
  language: string;
  isDirty: boolean;
  cursorLine: number;
  cursorColumn: number;
  isOverview?: boolean;
  imageUrl?: string;
  isBinary?: boolean;
  github?: GitHubFileRef;
}

export type JaguarRuntimeMode = 'explain' | 'build' | 'code';

export interface JaguarModelMeta {
  id: string;
  vendor: string;
  provider:
    | 'Jaguar Runtime'
    | 'Jaguar Offline Engine'
    | 'Local'
    | 'Ollama'
    | 'LM Studio'
    | 'OpenAI-compatible'
    | 'Cloud'
    | 'Gemini Cloud API'
    | 'Ollama Local'
    | 'LM Studio Server'
    | 'Mock Local Engine'
    | string;
  modelFamily: 'Jaguar' | 'Gemma' | 'Qwen' | 'Llama' | 'DeepSeek' | 'Phi' | 'Gemini' | 'OpenAI Format' | string;
  modelName: string;
  version: string;
  size: string;
  license: string;
  licenseUrl?: string;
  capability:
    | 'Beyond-1 Cloud / Local'
    | 'Beyond-1 Cloud / Instant'
    | '100% Offline / Zero Network'
    | '100% Local GPU (:8088)'
    | 'Local'
    | 'Cloud'
    | 'Local / Cloud'
    | 'Cloud / API Key'
    | 'Cloud / Free Tier'
    | '100% Local On-Device'
    | 'Local Server'
    | 'Offline Simulation'
    | string;
  status: 'Ready' | 'Connected' | 'Download Available' | 'Local';
}

export interface ChatImageAttachment {
  id: string;
  name: string;
  mimeType: string;
  base64: string;
  dataUrl: string;
}

export interface ChatMessage {
  id: string;
  role: 'user' | 'assistant' | 'system';
  content: string;
  timestamp: string;
  modelUsed?: string;
  mode?: JaguarRuntimeMode;
  images?: ChatImageAttachment[];
}

export interface ChatSession {
  id: string;
  title: string;
  updatedAt: string;
  mode: JaguarRuntimeMode;
  modelId: string;
  messages: ChatMessage[];
}

export interface ContextFile {
  path: string;
  name: string;
  content: string;
  language: string;
}

export interface TerminalEntry {
  id: string;
  type: 'stdout' | 'stderr' | 'info' | 'cmd';
  text: string;
  timestamp: string;
}

export type SupportedExtension =
  | '.php'
  | '.js'
  | '.ts'
  | '.tsx'
  | '.jsx'
  | '.html'
  | '.css'
  | '.json'
  | '.md'
  | '.py'
  | '.java'
  | '.kt'
  | '.rs'
  | '.swift'
  | '.go'
  | '.sql'
  | '.toml'
  | '.xml'
  | '.yaml'
  | '.yml'
  | '.sh';

export const LANGUAGE_MAP: Record<string, string> = {
  php: 'php',
  js: 'javascript',
  jsx: 'javascript',
  ts: 'typescript',
  tsx: 'typescript',
  html: 'html',
  css: 'css',
  json: 'json',
  md: 'markdown',
  py: 'python',
  java: 'java',
  kt: 'kotlin',
  rs: 'rust',
  swift: 'swift',
  go: 'go',
  sql: 'sql',
  toml: 'ini',
  xml: 'xml',
  yaml: 'yaml',
  yml: 'yaml',
  sh: 'shell',
  ps1: 'powershell',
  bat: 'bat',
};

export function getLanguageFromPath(filePath: string): string {
  const ext = filePath.split('.').pop()?.toLowerCase() || '';
  return LANGUAGE_MAP[ext] || 'plaintext';
}

export const HTML5_SKELETON = `<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Beyond-1 Project</title>
  <style>
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }
    body {
      font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
      background-color: #0b0f19;
      color: #e2e8f0;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 2rem;
    }
    .container {
      max-width: 640px;
      width: 100%;
      text-align: center;
      background: #111827;
      padding: 2.5rem;
      border-radius: 1rem;
      border: 1px solid #1e293b;
      box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.5);
    }
    h1 {
      color: #f59e0b;
      margin-bottom: 0.75rem;
      font-size: 2rem;
    }
    p {
      color: #94a3b8;
      line-height: 1.6;
      margin-bottom: 1.5rem;
    }
    .btn {
      display: inline-block;
      padding: 0.75rem 1.5rem;
      background: #f59e0b;
      color: #0b0f19;
      font-weight: 700;
      text-decoration: none;
      border-radius: 0.5rem;
      transition: background 0.2s, transform 0.1s;
    }
    .btn:hover {
      background: #d97706;
      transform: translateY(-1px);
    }
  </style>
</head>
<body>
  <div class="container">
    <h1>Beyond-1 Workspace</h1>
    <p>Your HTML5 skeleton is loaded and ready. Edit this markup, style it with CSS, or connect local scripts.</p>
    <a href="#" class="btn" onclick="alert('Beyond-1 Workspace is active!')">Explore Project</a>
  </div>

  <script>
    console.log('Beyond-1 Workspace HTML5 document initialized.');
  </script>
</body>
</html>
`;
