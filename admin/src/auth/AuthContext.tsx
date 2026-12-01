import { useQueryClient } from '@tanstack/react-query';
import type { ReactNode } from 'react';
import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import { ApiError, api, onUnauthorized, tokenStore } from '../lib/api';
import type { User } from '../lib/types';

export const NOT_ADMIN_MESSAGE = 'هذا الحساب لا يملك صلاحية الدخول إلى لوحة التحكم.';

/** Step one of the sign-in: the password was right and a code was texted to the staff member. */
export interface CodeSent {
  challenge: string;
  /** "091****001" */
  phoneHint: string;
  /** Seconds before another code can be asked for. */
  resendAfter: number;
}

interface Session {
  token: string;
  user: User;
}

interface TwoFactorRequired {
  two_factor_required: true;
  challenge: string;
  phone_hint: string;
  expires_in: number;
  resend_after: number;
}

interface AuthState {
  user: User | null;
  ready: boolean;
  /** Phone + password. Returns the code step, or null when signed in directly (two-step sign-in off). */
  login: (phone: string, password: string) => Promise<CodeSent | null>;
  /** Step two: the texted code. */
  verifyCode: (challenge: string, code: string) => Promise<void>;
  logout: () => Promise<void>;
}

const AuthContext = createContext<AuthState | null>(null);

export function AuthProvider({ children }: { children: ReactNode }) {
  const queryClient = useQueryClient();
  const [user, setUser] = useState<User | null>(null);
  const [ready, setReady] = useState(false);

  const signOutLocally = useCallback(() => {
    tokenStore.clear();
    setUser(null);
    queryClient.clear();
  }, [queryClient]);

  useEffect(() => {
    onUnauthorized(signOutLocally);

    if (!tokenStore.get()) {
      setReady(true);
      return;
    }

    api<User>('/auth/me')
      .then(({ data }) => (data.role.value === 'admin' ? setUser(data) : signOutLocally()))
      .catch(signOutLocally)
      .finally(() => setReady(true));
  }, [signOutLocally]);

  const start = useCallback(async ({ token, user: signedIn }: Session) => {
    if (signedIn.role.value !== 'admin') {
      tokenStore.set(token);
      await api('/auth/logout', { method: 'POST' }).catch(() => undefined);
      tokenStore.clear();
      throw new ApiError(NOT_ADMIN_MESSAGE, 403);
    }

    tokenStore.set(token);
    setUser(signedIn);
  }, []);

  const login = useCallback(
    async (phone: string, password: string): Promise<CodeSent | null> => {
      const { data } = await api<Session | TwoFactorRequired>('/auth/staff/login', {
        method: 'POST',
        body: { phone, password, device_name: 'admin-dashboard' },
      });

      if ('two_factor_required' in data) {
        return { challenge: data.challenge, phoneHint: data.phone_hint, resendAfter: data.resend_after };
      }

      await start(data);
      return null;
    },
    [start],
  );

  const verifyCode = useCallback(
    async (challenge: string, code: string) => {
      const { data } = await api<Session>('/auth/staff/login/verify', { method: 'POST', body: { challenge, code } });
      await start(data);
    },
    [start],
  );

  const logout = useCallback(async () => {
    await api('/auth/logout', { method: 'POST' }).catch(() => undefined);
    signOutLocally();
  }, [signOutLocally]);

  const value = useMemo(() => ({ user, ready, login, verifyCode, logout }), [user, ready, login, verifyCode, logout]);

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth(): AuthState {
  const ctx = useContext(AuthContext);
  if (!ctx) throw new Error('useAuth must be used inside <AuthProvider>');
  return ctx;
}
