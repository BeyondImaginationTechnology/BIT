import { FileNode } from '../types/workspace';

const GITHUB_API_BASE = 'https://api.github.com';
const IGNORED_GITHUB_SEGMENTS = new Set(['node_modules', '.git', 'target', 'dist', 'build', '.venv', '__pycache__']);

export interface ParsedGitHubRepo {
  owner: string;
  repo: string;
  branch?: string;
}

export function parseGitHubRepoInput(input: string): ParsedGitHubRepo | null {
  const trimmed = input.trim().replace(/\.git$/i, '');
  if (!trimmed) return null;

  // Handle full URLs like https://github.com/owner/repo or https://github.com/owner/repo/tree/branch
  const urlMatch = trimmed.match(/^https?:\/\/github\.com\/([^/\s]+)\/([^/\s#@]+)(?:\/tree\/([^\s#]+))?/i);
  if (urlMatch) {
    return {
      owner: urlMatch[1],
      repo: urlMatch[2],
      branch: urlMatch[3] || undefined,
    };
  }

  // Handle owner/repo@branch or owner/repo
  const slugMatch = trimmed.match(/^([A-Za-z0-9_.-]+)\/([A-Za-z0-9_.-]+?)(?:@([^\s]+))?$/);
  if (slugMatch) {
    return {
      owner: slugMatch[1],
      repo: slugMatch[2],
      branch: slugMatch[3] || undefined,
    };
  }

  return null;
}

function buildGitHubHeaders(token?: string): Record<string, string> {
  const headers: Record<string, string> = {
    Accept: 'application/vnd.github+json',
    'X-GitHub-Api-Version': '2022-11-28',
  };
  if (token && token.trim()) {
    headers.Authorization = `Bearer ${token.trim()}`;
  }
  return headers;
}

async function readGitHubError(res: Response): Promise<string> {
  const data = await res.json().catch(() => ({}));
  const msg = typeof data?.message === 'string' ? data.message : res.statusText;
  if (res.status === 403 && /rate limit/i.test(msg)) {
    return 'GitHub API rate limit reached. Add a GitHub Personal Access Token (PAT) for higher limits.';
  }
  if (res.status === 404) {
    return 'Repository or branch not found (if private, add a GitHub PAT).';
  }
  return `GitHub API (${res.status}): ${msg}`;
}

export async function fetchGitHubRepoDetails(
  owner: string,
  repo: string,
  token?: string
): Promise<{ defaultBranch: string; isPrivate: boolean }> {
  const res = await fetch(`${GITHUB_API_BASE}/repos/${encodeURIComponent(owner)}/${encodeURIComponent(repo)}`, {
    headers: buildGitHubHeaders(token),
    signal: AbortSignal.timeout(15000),
  });
  if (!res.ok) {
    throw new Error(await readGitHubError(res));
  }
  const data = await res.json();
  return {
    defaultBranch: String(data?.default_branch || 'main'),
    isPrivate: Boolean(data?.private),
  };
}

export async function fetchGitHubBranches(
  owner: string,
  repo: string,
  token?: string
): Promise<string[]> {
  const res = await fetch(
    `${GITHUB_API_BASE}/repos/${encodeURIComponent(owner)}/${encodeURIComponent(repo)}/branches?per_page=100`,
    {
      headers: buildGitHubHeaders(token),
      signal: AbortSignal.timeout(15000),
    }
  );
  if (!res.ok) {
    throw new Error(await readGitHubError(res));
  }
  const data = await res.json();
  if (!Array.isArray(data)) return ['main'];
  return data.map((b: { name?: string }) => String(b?.name || '')).filter(Boolean);
}

interface RawGitTreeEntry {
  path: string;
  type: 'blob' | 'tree' | string;
  sha: string;
}

function sortTreeNodes(nodes: FileNode[]): FileNode[] {
  nodes.sort((a, b) => {
    if (a.isFolder !== b.isFolder) return a.isFolder ? -1 : 1;
    return a.name.localeCompare(b.name);
  });
  for (const node of nodes) {
    if (node.isFolder && node.children) {
      sortTreeNodes(node.children);
    }
  }
  return nodes;
}

export async function fetchGitHubTree(
  owner: string,
  repo: string,
  branch: string,
  token?: string
): Promise<{ tree: FileNode[]; truncated: boolean }> {
  const res = await fetch(
    `${GITHUB_API_BASE}/repos/${encodeURIComponent(owner)}/${encodeURIComponent(repo)}/git/trees/${encodeURIComponent(
      branch
    )}?recursive=1`,
    {
      headers: buildGitHubHeaders(token),
      signal: AbortSignal.timeout(25000),
    }
  );
  if (!res.ok) {
    throw new Error(await readGitHubError(res));
  }
  const data = await res.json();
  const entries: RawGitTreeEntry[] = Array.isArray(data?.tree) ? data.tree : [];

  const rootNodes: FileNode[] = [];
  const folderMap = new Map<string, FileNode>();

  const ensureFolder = (folderPath: string): FileNode => {
    const existing = folderMap.get(folderPath);
    if (existing) return existing;

    const parts = folderPath.split('/');
    const name = parts[parts.length - 1];
    const node: FileNode = {
      id: `gh-dir:${owner}/${repo}@${branch}/${folderPath}`,
      name,
      path: `github://${owner}/${repo}@${branch}/${folderPath}`,
      isFolder: true,
      children: [],
    };
    folderMap.set(folderPath, node);

    if (parts.length === 1) {
      rootNodes.push(node);
    } else {
      const parentPath = parts.slice(0, -1).join('/');
      const parent = ensureFolder(parentPath);
      parent.children = parent.children || [];
      parent.children.push(node);
    }
    return node;
  };

  for (const entry of entries) {
    if (!entry.path || entry.type !== 'blob') continue;
    const segments = entry.path.split('/');
    if (segments.some((seg) => IGNORED_GITHUB_SEGMENTS.has(seg))) continue;

    const fileName = segments[segments.length - 1];
    const ext = fileName.includes('.') ? `.${fileName.split('.').pop()?.toLowerCase()}` : undefined;
    const fileNode: FileNode = {
      id: `gh:${owner}/${repo}@${branch}/${entry.path}`,
      name: fileName,
      path: `github://${owner}/${repo}@${branch}/${entry.path}`,
      isFolder: false,
      extension: ext,
      github: {
        owner,
        repo,
        branch,
        filePath: entry.path,
        sha: entry.sha,
      },
    };

    if (segments.length === 1) {
      rootNodes.push(fileNode);
    } else {
      const parentPath = segments.slice(0, -1).join('/');
      const parent = ensureFolder(parentPath);
      parent.children = parent.children || [];
      parent.children.push(fileNode);
    }
  }

  return {
    tree: sortTreeNodes(rootNodes),
    truncated: Boolean(data?.truncated),
  };
}

function decodeBase64Utf8(base64: string): string {
  const clean = base64.replace(/\s+/g, '');
  const binary = atob(clean);
  const bytes = new Uint8Array(binary.length);
  for (let i = 0; i < binary.length; i++) {
    bytes[i] = binary.charCodeAt(i);
  }
  return new TextDecoder('utf-8').decode(bytes);
}

function encodeBase64Utf8(text: string): string {
  const bytes = new TextEncoder().encode(text);
  let binary = '';
  for (let i = 0; i < bytes.length; i++) {
    binary += String.fromCharCode(bytes[i]);
  }
  return btoa(binary);
}

export async function fetchGitHubFileContent(
  owner: string,
  repo: string,
  branch: string,
  filePath: string,
  token?: string
): Promise<{ content: string; sha?: string }> {
  const encodedPath = filePath.split('/').map(encodeURIComponent).join('/');
  const res = await fetch(
    `${GITHUB_API_BASE}/repos/${encodeURIComponent(owner)}/${encodeURIComponent(repo)}/contents/${encodedPath}?ref=${encodeURIComponent(
      branch
    )}`,
    {
      headers: buildGitHubHeaders(token),
      signal: AbortSignal.timeout(20000),
    }
  );
  if (!res.ok) {
    throw new Error(await readGitHubError(res));
  }
  const data = await res.json();
  if (typeof data?.content === 'string') {
    return {
      content: decodeBase64Utf8(data.content),
      sha: typeof data?.sha === 'string' ? data.sha : undefined,
    };
  }
  if (typeof data?.download_url === 'string') {
    const rawRes = await fetch(data.download_url, { signal: AbortSignal.timeout(20000) });
    if (rawRes.ok) {
      return {
        content: await rawRes.text(),
        sha: typeof data?.sha === 'string' ? data.sha : undefined,
      };
    }
  }
  throw new Error('Could not decode remote GitHub file content.');
}

export async function commitGitHubFile(
  owner: string,
  repo: string,
  branch: string,
  filePath: string,
  content: string,
  message: string,
  sha: string | undefined,
  token: string
): Promise<{ sha?: string; commitUrl?: string }> {
  if (!token.trim()) {
    throw new Error('Add a GitHub Personal Access Token (PAT) in the GitHub panel to commit changes.');
  }
  const encodedPath = filePath.split('/').map(encodeURIComponent).join('/');
  const res = await fetch(
    `${GITHUB_API_BASE}/repos/${encodeURIComponent(owner)}/${encodeURIComponent(repo)}/contents/${encodedPath}`,
    {
      method: 'PUT',
      headers: {
        ...buildGitHubHeaders(token),
        'Content-Type': 'application/json',
      },
      body: JSON.stringify({
        message: message.trim() || `Update ${filePath} via Beyond-1 Workspace`,
        content: encodeBase64Utf8(content),
        branch,
        ...(sha ? { sha } : {}),
      }),
      signal: AbortSignal.timeout(20000),
    }
  );
  if (!res.ok) {
    throw new Error(await readGitHubError(res));
  }
  const data = await res.json();
  return {
    sha: data?.content?.sha,
    commitUrl: data?.commit?.html_url,
  };
}
