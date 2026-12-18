import { useQuery } from '@tanstack/react-query';

import { useAuth } from '../core/auth/useAuth';
import { api } from '../core/http/api';

/**
 * Page d'accueil technique : état de l'API et utilisateur connecté.
 * Point de départ à remplacer par vos fonctionnalités.
 */
export function HomePage() {
  const { isAuthenticated } = useAuth();
  const health = useQuery({
    queryKey: ['health'],
    queryFn: () => api<{ status: string }>('/health'),
  });
  const me = useQuery({
    queryKey: ['me'],
    queryFn: () => api<{ id: string; email: string }>('/me'),
    enabled: isAuthenticated,
  });

  return (
    <>
      <h1>Bienvenue</h1>
      <p>
        API :{' '}
        {health.isPending ? (
          <span>vérification…</span>
        ) : health.data?.status === 'ok' ? (
          <strong className="ok">disponible</strong>
        ) : (
          <strong className="down">injoignable</strong>
        )}
      </p>
      {me.data && (
        <p className="welcome">
          Connecté en tant que <strong>{me.data.email}</strong>.
        </p>
      )}
      <p className="hint">
        Ajoutez vos fonctionnalités dans <code>src/</code> et déclarez leurs routes dans{' '}
        <code>src/router.tsx</code>.
      </p>
    </>
  );
}
