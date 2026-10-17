import { FileNode } from '../types/workspace';
import { invoke } from '@tauri-apps/api/core';
import { open } from '@tauri-apps/plugin-dialog';

// Check if running inside Tauri runtime
export function isTauriAvailable(): boolean {
  return typeof window !== 'undefined' && '__TAURI_INTERNALS__' in window;
}

export async function pickFolderDialog(): Promise<string | null> {
  if (isTauriAvailable()) {
    try {
      const selected = await open({
        directory: true,
        multiple: false,
        title: 'Select Project Folder for Beyond-1 Workspace',
      });
      return typeof selected === 'string' ? selected : null;
    } catch (e) {
      console.warn('Folder picker dialog cancelled or error:', e);
      return null;
    }
  }
  return null;
}

export async function readDirectoryTree(path: string): Promise<FileNode[]> {
  if (isTauriAvailable()) {
    try {
      return await invoke<FileNode[]>('read_directory_tree', { path });
    } catch (e) {
      console.error('Error reading directory tree:', e);
      return [];
    }
  }
  return createSampleProject().tree;
}

export async function executeCmd(command: string, cwd?: string): Promise<string> {
  if (isTauriAvailable()) {
    try {
      return await invoke<string>('execute_cmd', { command, cwd });
    } catch (e) {
      return `Error executing command: ${String(e)}`;
    }
  }
  return `[Mock Command Output]: Executed '${command}' in ${cwd || 'root'}`;
}

export async function readTextFile(path: string): Promise<string> {
  if (isTauriAvailable()) {
    try {
      return await invoke<string>('read_text_file', { path });
    } catch (e) {
      throw new Error(String(e));
    }
  }
  return `// Mock content for ${path}`;
}

export async function writeTextFile(path: string, content: string): Promise<boolean> {
  if (isTauriAvailable()) {
    try {
      return await invoke<boolean>('write_text_file', { path, content });
    } catch (e) {
      throw new Error(String(e));
    }
  }
  return true;
}

export function createSampleProject(): { rootPath: string; tree: FileNode[] } {
  const rootPath = 'C:\\Projects\\beyond-1-workspace';
  const tree: FileNode[] = [
    {
      id: '1',
      name: 'src',
      path: `${rootPath}\\src`,
      isFolder: true,
      children: [
        {
          id: '1-1',
          name: 'index.ts',
          path: `${rootPath}\\src\\index.ts`,
          isFolder: false,
          extension: '.ts',
          content: `// Beyond-1 Workspace — Sample TypeScript Entry\nimport { JaguarRuntimeAdapter } from './agent';\n\nconsole.log('Initializing Beyond-1 Workspace...');\nconst adapter = new JaguarRuntimeAdapter({ model: 'llama-3.1-8b-jaguar-lora', endpoint: 'http://127.0.0.1:8088' });\nadapter.connect();\n`,
        },
        {
          id: '1-2',
          name: 'agent.ts',
          path: `${rootPath}\\src\\agent.ts`,
          isFolder: false,
          extension: '.ts',
          content: `export interface AdapterConfig {\n  model: string;\n  endpoint: string;\n}\n\nexport class JaguarRuntimeAdapter {\n  constructor(private config: AdapterConfig) {}\n\n  public connect(): void {\n    console.log(\`Jaguar Runtime Adapter active: \${this.config.model} @ \${this.config.endpoint}\`);\n  }\n}\n`,
        },
        {
          id: '1-3',
          name: 'App.tsx',
          path: `${rootPath}\\src\\App.tsx`,
          isFolder: false,
          extension: '.tsx',
          content: `import React from 'react';\n\nexport const App: React.FC = () => {\n  return (\n    <div className="workspace">\n      <h1>Welcome to Beyond-1 Workspace</h1>\n      <p>Powered by the Jaguar Runtime Adapter</p>\n    </div>\n  );\n};\n`,
        },
        {
          id: '1-4',
          name: 'styles.css',
          path: `${rootPath}\\src\\styles.css`,
          isFolder: false,
          extension: '.css',
          content: `/* Beyond-1 Workspace Tokens */\n:root {\n  --beyond1-bg: #0b0f19;\n  --jaguar-amber: #f59e0b;\n}\n\nbody {\n  background-color: var(--beyond1-bg);\n  color: #e2e8f0;\n}\n`,
        },
      ],
    },
    {
      id: '2',
      name: 'api',
      path: `${rootPath}\\api`,
      isFolder: true,
      children: [
        {
          id: '2-1',
          name: 'jaguar.php',
          path: `${rootPath}\\api\\jaguar.php`,
          isFolder: false,
          extension: '.php',
          content: `<?php\ndeclare(strict_types=1);\nheader('Content-Type: application/json; charset=utf-8');\n\n$payload = json_decode((string)file_get_contents('php://input'), true);\n$input = trim((string)($payload['input'] ?? ''));\n\necho json_encode([\n    'ok' => true,\n    'workspace' => 'Beyond-1',\n    'adapter' => 'Jaguar Runtime',\n    'response' => "Analysis complete for input: " . $input\n]);\n`,
        },
        {
          id: '2-2',
          name: 'model.py',
          path: `${rootPath}\\api\\model.py`,
          isFolder: false,
          extension: '.py',
          content: `# Jaguar Runtime Adapter — Python Inference Bridge\nimport json\nimport sys\n\ndef run_inference(prompt: str) -> str:\n    return f"Jaguar Runtime Adapter Output: {prompt[::-1]}"\n\nif __name__ == "__main__":\n    prompt = sys.argv[1] if len(sys.argv) > 1 else "Hello Beyond-1"\n    print(run_inference(prompt))\n`,
        },
      ],
    },
    {
      id: '3',
      name: 'scripts',
      path: `${rootPath}\\scripts`,
      isFolder: true,
      children: [
        {
          id: '3-1',
          name: 'build.sh',
          path: `${rootPath}\\scripts\\build.sh`,
          isFolder: false,
          extension: '.sh',
          content: `#!/bin/bash\necho "Building Beyond-1 Workspace Standalone Executable..."\nnpm run build\necho "Build complete."\n`,
        },
      ],
    },
    {
      id: '4',
      name: 'package.json',
      path: `${rootPath}\\package.json`,
      isFolder: false,
      extension: '.json',
      content: `{\n  "name": "beyond-1-workspace-sample",\n  "version": "1.0.0",\n  "private": true\n}\n`,
    },
    {
      id: '5',
      name: 'README.md',
      path: `${rootPath}\\README.md`,
      isFolder: false,
      extension: '.md',
      content: `# Beyond-1 Workspace\n\nBeyond-1 is the AI Workspace IDE built with Tauri, React, TypeScript, and Monaco Editor, powered by the **Jaguar Runtime Adapter** for local and cloud models.\n\n## Architecture\n- **Beyond-1**: The Workspace (Editor, Explorer, Terminal, AI Sidebar)\n- **Jaguar Runtime**: The Runtime Adapter connecting Beyond-1 to Llama 3.1 + LoRA, Ollama, LM Studio, and Cloud APIs\n`,
    },
  ];

  return { rootPath, tree };
}
