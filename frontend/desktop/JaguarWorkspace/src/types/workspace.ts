export interface FileNode {
  id: string;
  name: string;
  path: string;
  isFolder: boolean;
  children?: FileNode[];
  extension?: string;
  content?: string;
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
}

export type JaguarRuntimeMode = 'explain' | 'build' | 'code';

export interface JaguarModelMeta {
  id: string;
  vendor: string;
  provider:
    | 'Jaguar Runtime'
    | 'Local'
    | 'Ollama'
    | 'LM Studio'
    | 'OpenAI-compatible'
    | 'Cloud'
    | 'Gemini Cloud API'
    | 'Ollama Local'
    | 'LM Studio Server'
    | 'Mock Local Engine';
  modelFamily: 'Jaguar' | 'Gemma' | 'Qwen' | 'Llama' | 'DeepSeek' | 'Phi' | 'Gemini' | 'OpenAI Format';
  modelName: string;
  version: string;
  size: string;
  license: string;
  licenseUrl?: string;
  capability:
    | 'Beyond-1 Cloud / Local'
    | '100% Local GPU (:8088)'
    | 'Local'
    | 'Cloud'
    | 'Local / Cloud'
    | 'Cloud / API Key'
    | 'Cloud / Free Tier'
    | '100% Local On-Device'
    | 'Local Server'
    | 'Offline Simulation';
  status: 'Ready' | 'Connected' | 'Download Available' | 'Local';
}

export interface ChatMessage {
  id: string;
  role: 'user' | 'assistant' | 'system';
  content: string;
  timestamp: string;
  modelUsed?: string;
  mode?: JaguarRuntimeMode;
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
