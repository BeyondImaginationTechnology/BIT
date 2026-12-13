import { FileNode } from '../types/workspace';
import { invoke } from '@tauri-apps/api/core';
import { open } from '@tauri-apps/plugin-dialog';

// Check if running inside Tauri runtime (Desktop app)
export function isTauriAvailable(): boolean {
  return (
    typeof window !== 'undefined' &&
    ('__TAURI_INTERNALS__' in window ||
      '__TAURI__' in window ||
      '__TAURI_METADATA__' in window)
  );
}

/**
 * Opens the native operating system folder picker dialog.
 * 1. Invokes the native Rust command `pick_folder` (Windows FolderBrowserDialog in STA mode, macOS osascript, Linux zenity).
 * 2. Falls back to `@tauri-apps/plugin-dialog` if available.
 * 3. Falls back to the web File System Access API `showDirectoryPicker()`.
 */
export async function pickFolderDialog(): Promise<string | null> {
  if (isTauriAvailable()) {
    // 1. Native Rust command
    try {
      const selected = await invoke<string | null>('pick_folder');
      if (selected && selected.trim().length > 0) {
        return selected.trim();
      }
    } catch (e) {
      console.warn('Native pick_folder invoke failed, trying plugin dialog:', e);
    }

    // 2. Tauri plugin dialog fallback
    try {
      const selected = await open({
        directory: true,
        multiple: false,
        title: 'Select Project Folder for Beyond-1 Workspace',
      });
      if (typeof selected === 'string' && selected.trim().length > 0) {
        return selected.trim();
      }
    } catch (e) {
      console.warn('Tauri open dialog error:', e);
    }
  }

  // 3. Web browser environment fallback
  if (typeof window !== 'undefined' && 'showDirectoryPicker' in window) {
    try {
      // @ts-ignore
      const dirHandle = await (window as any).showDirectoryPicker();
      if (dirHandle && dirHandle.name) {
        return dirHandle.name;
      }
    } catch (e) {
      console.warn('showDirectoryPicker cancelled or error:', e);
    }
  }

  return null;
}

export async function readDirectoryTree(path: string): Promise<FileNode[]> {
  const cleanPath = path.trim();
  if (!cleanPath) return [];

  if (isTauriAvailable()) {
    try {
      return await invoke<FileNode[]>('read_directory_tree', { path: cleanPath });
    } catch (e) {
      console.error('Error reading directory tree:', e);
      return [];
    }
  }

  return [];
}

export async function executeCmd(command: string, cwd?: string): Promise<string> {
  if (isTauriAvailable()) {
    try {
      return await invoke<string>('execute_cmd', { command, cwd: cwd || undefined });
    } catch (e) {
      return `Error executing command: ${String(e)}`;
    }
  }
  return `[Workspace Notice]: Shell command execution requires the Beyond-1 Workspace desktop application.`;
}

export async function readTextFile(path: string): Promise<string> {
  if (isTauriAvailable()) {
    try {
      return await invoke<string>('read_text_file', { path });
    } catch (e) {
      throw new Error(String(e));
    }
  }
  return '';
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

export async function readFileDataUrl(path: string): Promise<string> {
  if (isTauriAvailable()) {
    return await invoke<string>('read_file_data_url', { path });
  }
  return '';
}

export async function createFolder(path: string): Promise<boolean> {
  if (isTauriAvailable()) {
    return await invoke<boolean>('create_folder', { path });
  }
  return true;
}

export async function renamePath(oldPath: string, newPath: string): Promise<boolean> {
  if (isTauriAvailable()) {
    try {
      return await invoke<boolean>('rename_path', { oldPath, newPath });
    } catch (e) {
      throw new Error(String(e));
    }
  }
  return true;
}

export async function deletePath(path: string): Promise<boolean> {
  if (isTauriAvailable()) {
    try {
      return await invoke<boolean>('delete_path', { path });
    } catch (e) {
      throw new Error(String(e));
    }
  }
  return true;
}

export async function startBrowserProxy(): Promise<number | null> {
  if (isTauriAvailable()) {
    try {
      return await invoke<number>('start_browser_proxy');
    } catch {
      return null;
    }
  }
  return null;
}

export async function openBeyondWebview(url: string): Promise<boolean> {
  if (isTauriAvailable()) {
    return await invoke<boolean>('open_beyond_webview', { url });
  }
  window.open(url, '_blank', 'noopener,noreferrer');
  return true;
}

export async function openInBrowser(path: string): Promise<boolean> {
  if (isTauriAvailable()) {
    try {
      return await invoke<boolean>('open_in_browser', { path });
    } catch (e) {
      throw new Error(String(e));
    }
  }
  if (typeof window !== 'undefined' && /^https?:\/\//i.test(path)) {
    window.open(path, '_blank', 'noopener,noreferrer');
  }
  return true;
}

export async function startPhpServer(
  docRoot: string,
  port: number,
  sqlitePath?: string
): Promise<string> {
  if (isTauriAvailable()) {
    return await invoke<string>('start_php_server', {
      docRoot,
      port,
      sqlitePath: sqlitePath || undefined,
    });
  }
  return `http://127.0.0.1:${port}`;
}

export async function stopPhpServer(): Promise<boolean> {
  if (isTauriAvailable()) {
    return await invoke<boolean>('stop_php_server');
  }
  return true;
}

export async function getPhpServerStatus(): Promise<string | null> {
  if (isTauriAvailable()) {
    return await invoke<string | null>('get_php_server_status');
  }
  return null;
}
