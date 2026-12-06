import React, { useState } from 'react';
import { ShieldCheck, LogIn, LogOut, RefreshCw, X, Key } from 'lucide-react';
import { BeyondAdminUser, isBeyondAdminProfile } from '../services/beyondAdminAuthService';

interface AdminAuthModalProps {
  isOpen: boolean;
  adminUser: BeyondAdminUser | null;
  isBusy: boolean;
  error: string | null;
  statusMessage: string | null;
  onSignIn: (email: string, password: string) => Promise<void>;
  onSyncKeys: () => Promise<void>;
  onSignOut: () => void;
  onClose: () => void;
}

export const AdminAuthModal: React.FC<AdminAuthModalProps> = ({
  isOpen,
  adminUser,
  isBusy,
  error,
  statusMessage,
  onSignIn,
  onSyncKeys,
  onSignOut,
  onClose,
}) => {
  const [email, setEmail] = useState(adminUser?.email || '');
  const [password, setPassword] = useState('');

  if (!isOpen) return null;

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!email.trim() || !password) return;
    await onSignIn(email.trim(), password);
    setPassword('');
  };

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-xs p-4">
      <div className="w-full max-w-md bg-[#0d0a1a] border border-[#382b63] rounded-xl shadow-2xl shadow-black/80 overflow-hidden text-slate-200">
        <div className="flex items-center justify-between px-4 py-3 border-b border-[#261e42] bg-[#130e24]">
          <div className="flex items-center space-x-2">
            {adminUser ? (
              <ShieldCheck className="w-4 h-4 text-emerald-400" />
            ) : (
              <LogIn className="w-4 h-4 text-purple-400" />
            )}
            <h2 className="text-sm font-semibold text-slate-100">
              {adminUser ? 'Beyond ID Connected' : 'Sign In with Beyond ID'}
            </h2>
          </div>
          <button
            onClick={onClose}
            className="p-1 rounded hover:bg-[#221a3f] text-slate-400 hover:text-slate-200 transition-colors"
            aria-label="Close"
          >
            <X className="w-4 h-4" />
          </button>
        </div>

        <div className="p-4 space-y-3 text-xs">
          {adminUser ? (
            <>
              <div className="p-3 rounded-lg bg-[#17122b] border border-emerald-500/30 space-y-1">
                <div className="flex items-center justify-between">
                  <span className="font-semibold text-emerald-300">{adminUser.name}</span>
                  <span className="px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300 text-[10px] font-mono uppercase">
                    {isBeyondAdminProfile(adminUser) ? `Admin · ${adminUser.role}` : adminUser.role || 'Beyond ID'}
                  </span>
                </div>
                <div className="text-slate-400 font-mono">{adminUser.email}</div>
                <div className="pt-1.5 flex items-center space-x-1.5 text-[11px] text-slate-300">
                  <Key className="w-3.5 h-3.5 text-purple-400" />
                  <span>
                    {isBeyondAdminProfile(adminUser)
                      ? 'Admin profile detected — Gemini, Nvidia NIM, and Jaguar Runtime keys auto-loaded.'
                      : 'Signed in with Beyond ID. Add your own API keys in the AI sidebar if needed.'}
                  </span>
                </div>
              </div>

              {error && (
                <div className="p-2.5 rounded bg-red-500/15 border border-red-500/40 text-red-200">
                  {error}
                </div>
              )}
              {statusMessage && (
                <div className="p-2.5 rounded bg-emerald-500/15 border border-emerald-500/40 text-emerald-200">
                  {statusMessage}
                </div>
              )}

              <div className="flex items-center justify-between pt-1">
                <button
                  type="button"
                  onClick={onSignOut}
                  disabled={isBusy}
                  className="flex items-center space-x-1.5 px-3 py-1.5 rounded bg-[#17122b] hover:bg-red-500/20 border border-[#382b63] hover:border-red-500/40 text-slate-300 hover:text-red-200 transition-colors"
                >
                  <LogOut className="w-3.5 h-3.5" />
                  <span>Sign Out</span>
                </button>
                {isBeyondAdminProfile(adminUser) && (
                  <button
                    type="button"
                    onClick={onSyncKeys}
                    disabled={isBusy}
                    className="flex items-center space-x-1.5 px-3 py-1.5 rounded bg-purple-600 hover:bg-purple-500 disabled:opacity-50 text-white font-semibold transition-colors"
                  >
                    <RefreshCw className={`w-3.5 h-3.5 ${isBusy ? 'animate-spin' : ''}`} />
                    <span>{isBusy ? 'Syncing...' : 'Sync Keys Now'}</span>
                  </button>
                )}
              </div>
            </>
          ) : (
            <form onSubmit={handleSubmit} className="space-y-3">
              <p className="text-slate-400 leading-relaxed">
                Sign in with your Beyond ID account. Administrator profiles are detected automatically and load your Gemini, Nvidia NIM, and Jaguar Runtime keys.
              </p>

              <div className="space-y-1">
                <label className="block text-[11px] font-medium text-slate-300">Beyond ID Email</label>
                <input
                  type="email"
                  required
                  value={email}
                  onChange={(e) => setEmail(e.target.value)}
                  placeholder="you@beyondimagination.co.technology"
                  className="w-full bg-[#090714] border border-[#382b63] rounded-lg px-3 py-2 text-xs text-slate-100 focus:outline-none focus:border-purple-400"
                />
              </div>

              <div className="space-y-1">
                <label className="block text-[11px] font-medium text-slate-300">Password</label>
                <input
                  type="password"
                  required
                  value={password}
                  onChange={(e) => setPassword(e.target.value)}
                  placeholder="Enter your Beyond ID password"
                  className="w-full bg-[#090714] border border-[#382b63] rounded-lg px-3 py-2 text-xs text-slate-100 focus:outline-none focus:border-purple-400"
                />
              </div>

              {error && (
                <div className="p-2.5 rounded bg-red-500/15 border border-red-500/40 text-red-200">
                  {error}
                </div>
              )}

              <div className="flex items-center justify-end space-x-2 pt-1">
                <button
                  type="button"
                  onClick={onClose}
                  className="px-3 py-1.5 rounded bg-[#17122b] hover:bg-[#221a3f] border border-[#382b63] text-slate-300 transition-colors"
                >
                  Cancel
                </button>
                <button
                  type="submit"
                  disabled={isBusy}
                  className="flex items-center space-x-1.5 px-3.5 py-1.5 rounded bg-purple-600 hover:bg-purple-500 disabled:opacity-50 text-white font-semibold transition-colors"
                >
                  <LogIn className="w-3.5 h-3.5" />
                  <span>{isBusy ? 'Signing In...' : 'Sign In with Beyond ID'}</span>
                </button>
              </div>
            </form>
          )}
        </div>
      </div>
    </div>
  );
};
