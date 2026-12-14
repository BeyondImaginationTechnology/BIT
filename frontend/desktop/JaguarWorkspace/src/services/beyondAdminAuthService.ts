export interface BeyondAdminUser {
  id: number;
  email: string;
  name: string;
  role: string;
}

export interface BeyondAdminKeys {
  gemini: string;
  nvidia: string;
  jaguarToken: string;
}

export interface BeyondAdminAuthState {
  token: string;
  user: BeyondAdminUser | null;
}

const DEFAULT_API_URL = 'https://beyondimagination.co.technology/beyond-id/api/workspace-admin-keys.php';
const STORAGE_ADMIN_TOKEN_KEY = 'beyond_workspace_admin_token';
const STORAGE_ADMIN_USER_KEY = 'beyond_workspace_admin_user';

export const BEYOND_ADMIN_KEYS_EVENT = 'beyond-admin-keys-updated';

export function getSavedBeyondAdminAuth(): BeyondAdminAuthState {
  try {
    const token = localStorage.getItem(STORAGE_ADMIN_TOKEN_KEY) || '';
    const rawUser = localStorage.getItem(STORAGE_ADMIN_USER_KEY);
    const user = rawUser ? (JSON.parse(rawUser) as BeyondAdminUser) : null;
    return { token, user };
  } catch {
    return { token: '', user: null };
  }
}

export function applyWorkspaceAdminKeys(keys: Partial<BeyondAdminKeys>): void {
  if (typeof keys.gemini === 'string' && keys.gemini.trim()) {
    const val = keys.gemini.trim();
    localStorage.setItem('gemini_api_key', val);
    localStorage.setItem('jaguar_ai_api_key', val);
  }
  if (typeof keys.nvidia === 'string' && keys.nvidia.trim()) {
    localStorage.setItem('nvidia_api_key', keys.nvidia.trim());
  }
  if (typeof keys.jaguarToken === 'string' && keys.jaguarToken.trim()) {
    localStorage.setItem('jaguar_runtime_token', keys.jaguarToken.trim());
  }
  window.dispatchEvent(new CustomEvent(BEYOND_ADMIN_KEYS_EVENT, { detail: keys }));
}

export function isBeyondAdminProfile(user: BeyondAdminUser | null | undefined): boolean {
  const role = (user?.role || '').toLowerCase();
  return role === 'admin' || role === 'super_admin';
}

export async function signInBeyondAdmin(
  email: string,
  password: string,
  endpointUrl: string = DEFAULT_API_URL
): Promise<{ user: BeyondAdminUser; isAdmin: boolean; keys: BeyondAdminKeys | null }> {
  const res = await fetch(endpointUrl, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ email: email.trim(), password }),
  });

  const data = await res.json().catch(() => ({}));
  if (!res.ok || !data?.ok) {
    throw new Error(data?.error || `Sign-in failed (HTTP ${res.status})`);
  }

  const token = String(data.token || '');
  const user = data.user as BeyondAdminUser;
  const isAdmin = Boolean(data.is_admin ?? isBeyondAdminProfile(user));
  const keys = (data.keys || null) as BeyondAdminKeys | null;

  if (token) {
    localStorage.setItem(STORAGE_ADMIN_TOKEN_KEY, token);
  }
  if (user) {
    localStorage.setItem(STORAGE_ADMIN_USER_KEY, JSON.stringify(user));
  }
  if (isAdmin && keys) {
    applyWorkspaceAdminKeys(keys);
  }

  return { user, isAdmin, keys };
}

export async function refreshBeyondAdminKeys(
  endpointUrl: string = DEFAULT_API_URL
): Promise<{ user: BeyondAdminUser; isAdmin: boolean; keys: BeyondAdminKeys | null } | null> {
  const { token } = getSavedBeyondAdminAuth();
  if (!token) return null;

  const res = await fetch(endpointUrl, {
    method: 'GET',
    headers: { Authorization: `Bearer ${token}` },
  });

  if (res.status === 401 || res.status === 403) {
    signOutBeyondAdmin();
    return null;
  }

  const data = await res.json().catch(() => ({}));
  if (!res.ok || !data?.ok) {
    return null;
  }

  const user = data.user as BeyondAdminUser;
  const isAdmin = Boolean(data.is_admin ?? isBeyondAdminProfile(user));
  const keys = (data.keys || null) as BeyondAdminKeys | null;
  if (user) {
    localStorage.setItem(STORAGE_ADMIN_USER_KEY, JSON.stringify(user));
  }
  if (isAdmin && keys) {
    applyWorkspaceAdminKeys(keys);
  }

  return { user, isAdmin, keys };
}

export function signOutBeyondAdmin(): void {
  localStorage.removeItem(STORAGE_ADMIN_TOKEN_KEY);
  localStorage.removeItem(STORAGE_ADMIN_USER_KEY);
  localStorage.removeItem('gemini_api_key');
  localStorage.removeItem('jaguar_ai_api_key');
  localStorage.removeItem('nvidia_api_key');
  localStorage.removeItem('jaguar_runtime_token');
  window.dispatchEvent(
    new CustomEvent(BEYOND_ADMIN_KEYS_EVENT, {
      detail: { gemini: '', nvidia: '', jaguarToken: '' },
    })
  );
}
