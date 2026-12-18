import { useQueryClient } from '@tanstack/react-query';
import { type ReactNode, useCallback, useMemo, useState } from 'react';

import { api, tokenStorage } from '../http/api';
import { AuthContext, type AuthState } from './AuthContext';

/**
 * Jeton d'API obtenu par POST /auth/token, conservé pour la session de l'onglet (sessionStorage).
 */
export function AuthProvider({ children }: { children: ReactNode }) {
  const [token, setToken] = useState<string | null>(() => tokenStorage.get());
  const queryClient = useQueryClient();

  const store = useCallback(
    (value: string | null) => {
      tokenStorage.set(value);
      setToken(value);
      queryClient.clear();
    },
    [queryClient],
  );

  const login = useCallback(
    async (email: string, password: string) => {
      const response = await api<{ token: string }>('/auth/token', {
        method: 'POST',
        body: JSON.stringify({ email, password }),
      });
      store(response.token);
    },
    [store],
  );

  const logout = useCallback(async () => {
    await api<void>('/auth/token', { method: 'DELETE' }).catch(() => undefined);
    store(null);
  }, [store]);

  const value = useMemo<AuthState>(
    () => ({ isAuthenticated: token !== null, login, logout }),
    [token, login, logout],
  );

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}
